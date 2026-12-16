<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill riders.designation when null/blank from the assigned bike vehicle_type,
 * using the same mapping as Riders::designationFromVehicleType().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riders')
            || ! Schema::hasColumn('riders', 'designation')
            || ! Schema::hasTable('bikes')
            || ! Schema::hasColumn('bikes', 'vehicle_type')
            || ! Schema::hasColumn('bikes', 'rider_id')) {
            return;
        }

        $vehicleModelNames = [];
        if (Schema::hasTable('vehicle_models')) {
            $vehicleModelNames = DB::table('vehicle_models')
                ->pluck('name', 'id')
                ->map(static fn ($name) => strtolower(trim((string) $name)))
                ->all();
        }

        $bikesHaveDeletedAt = Schema::hasColumn('bikes', 'deleted_at');
        $ridersHaveUpdatedAt = Schema::hasColumn('riders', 'updated_at');
        $now = now();

        DB::table('riders')
            ->where(function ($q) {
                $q->whereNull('designation')
                    ->orWhere('designation', '');
            })
            ->orderBy('id')
            ->select(['id'])
            ->chunkById(500, function ($riders) use ($vehicleModelNames, $bikesHaveDeletedAt, $ridersHaveUpdatedAt, $now) {
                $riderIds = $riders->pluck('id')->map(static fn ($id) => (int) $id)->all();
                if ($riderIds === []) {
                    return;
                }

                $bikesQuery = DB::table('bikes')
                    ->whereIn('rider_id', $riderIds)
                    ->whereNotNull('vehicle_type')
                    ->where('vehicle_type', '!=', '')
                    ->select(['rider_id', 'vehicle_type']);

                if ($bikesHaveDeletedAt) {
                    $bikesQuery->whereNull('deleted_at');
                }

                // hasOne semantics: keep the first bike row per rider.
                $vehicleTypeByRider = [];
                foreach ($bikesQuery->orderBy('id')->cursor() as $bike) {
                    $rid = (int) $bike->rider_id;
                    if (! array_key_exists($rid, $vehicleTypeByRider)) {
                        $vehicleTypeByRider[$rid] = $bike->vehicle_type;
                    }
                }

                foreach ($riderIds as $riderId) {
                    $vehicleType = $vehicleTypeByRider[$riderId] ?? null;
                    if ($vehicleType === null || $vehicleType === '') {
                        continue;
                    }

                    $designation = $this->designationFromVehicleType($vehicleType, $vehicleModelNames);
                    if ($designation === null || $designation === '') {
                        continue;
                    }

                    $payload = ['designation' => $designation];
                    if ($ridersHaveUpdatedAt) {
                        $payload['updated_at'] = $now;
                    }

                    DB::table('riders')
                        ->where('id', $riderId)
                        ->where(function ($q) {
                            $q->whereNull('designation')
                                ->orWhere('designation', '');
                        })
                        ->update($payload);
                }
            });
    }

    public function down(): void
    {
        // Irreversible data backfill.
    }

    /**
     * Same rules as Riders::designationFromVehicleType(), with a migration-safe
     * vehicle_models lookup (avoids CompanyQuery company scope in CLI).
     *
     * @param  array<int|string, string>  $vehicleModelNames  id => lowercase name
     */
    private function designationFromVehicleType(mixed $vehicleType, array $vehicleModelNames): ?string
    {
        if ($vehicleType === null || $vehicleType === '') {
            return null;
        }

        $name = strtolower(trim((string) $vehicleType));

        if (ctype_digit((string) $vehicleType) || is_numeric($vehicleType)) {
            $fromModel = $vehicleModelNames[(string) $vehicleType]
                ?? $vehicleModelNames[(int) $vehicleType]
                ?? '';
            if ($fromModel !== '') {
                $name = $fromModel;
            }
        }

        // Keep keyword mapping aligned with Riders::designationFromVehicleType().
        if (str_contains($name, 'cyclist')) {
            return 'Cyclist';
        }
        if (str_contains($name, 'car') || str_contains($name, 'van')) {
            return 'Driver';
        }
        if (str_contains($name, 'walk')) {
            return 'Walker';
        }
        if ($name !== '') {
            return 'Rider';
        }

        return null;
    }
};
