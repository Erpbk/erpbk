<?php

use App\Support\BikeVehicleTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicle_models') && ! Schema::hasColumn('vehicle_models', 'vehicle_type')) {
            Schema::table('vehicle_models', function (Blueprint $table) {
                $table->string('vehicle_type', 50)->nullable()->after('name');
                $table->index('vehicle_type', 'idx_vehicle_models_vehicle_type');
            });
        }

        $this->seedSharedCatalog();
        $this->deactivateLegacyCategoryNamedModels();
        $this->backfillBikes();
    }

    public function down(): void
    {
        // Keep seeded catalog and bike backfill; only drop the added column.
        if (Schema::hasTable('vehicle_models') && Schema::hasColumn('vehicle_models', 'vehicle_type')) {
            Schema::table('vehicle_models', function (Blueprint $table) {
                $table->dropIndex('idx_vehicle_models_vehicle_type');
                $table->dropColumn('vehicle_type');
            });
        }
    }

    private function seedSharedCatalog(): void
    {
        if (! Schema::hasTable('vehicle_models')) {
            return;
        }

        // Local dumps sometimes lack AUTO_INCREMENT on id.
        try {
            DB::statement('ALTER TABLE `vehicle_models` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        } catch (\Throwable $e) {
            // Keep going with manual ids if ALTER is blocked.
        }

        $now = now();
        $nextId = (int) (DB::table('vehicle_models')->max('id') ?? 0);

        foreach (BikeVehicleTypes::seedCatalog() as $vehicleType => $models) {
            foreach ($models as $name) {
                $existing = DB::table('vehicle_models')
                    ->whereNull('company_id')
                    ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->first();

                if ($existing) {
                    DB::table('vehicle_models')->where('id', $existing->id)->update([
                        'name' => $name,
                        'vehicle_type' => $vehicleType,
                        'status' => 1,
                        'updated_at' => $now,
                    ]);
                    continue;
                }

                // Also match any company-scoped duplicate name and retag type only (do not convert to shared).
                $anyExisting = DB::table('vehicle_models')
                    ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->first();
                if ($anyExisting) {
                    DB::table('vehicle_models')->where('id', $anyExisting->id)->update([
                        'name' => $name,
                        'vehicle_type' => $vehicleType,
                        'status' => 1,
                        'updated_at' => $now,
                    ]);
                    continue;
                }

                $nextId++;
                DB::table('vehicle_models')->insert([
                    'id' => $nextId,
                    'company_id' => null,
                    'name' => $name,
                    'vehicle_type' => $vehicleType,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Old installs stored category labels (Car, Cyclist, …) as vehicle_models rows.
     * Hide them from the new model dropdowns; shared catalog is the source of truth.
     */
    private function deactivateLegacyCategoryNamedModels(): void
    {
        if (! Schema::hasTable('vehicle_models')) {
            return;
        }

        $legacy = ['car', 'van', 'cyclist', 'cycle', 'motorcycle', 'truck', 'car/van', 'bike'];
        $rows = DB::table('vehicle_models')->get(['id', 'name', 'vehicle_type', 'company_id']);
        foreach ($rows as $row) {
            $lower = strtolower(trim((string) $row->name));
            if (! in_array($lower, $legacy, true)) {
                continue;
            }

            $type = match ($lower) {
                'car', 'van', 'car/van' => BikeVehicleTypes::CAR_VAN,
                'cyclist', 'cycle' => BikeVehicleTypes::CYCLE,
                'truck' => BikeVehicleTypes::TRUCK,
                default => BikeVehicleTypes::MOTORCYCLE,
            };

            // Do not deactivate shared seed rows.
            if ($row->company_id === null) {
                continue;
            }

            DB::table('vehicle_models')->where('id', $row->id)->update([
                'vehicle_type' => $row->vehicle_type ?: $type,
                'status' => 0,
                'updated_at' => now(),
            ]);
        }
    }

    private function backfillBikes(): void
    {
        if (! Schema::hasTable('bikes')) {
            return;
        }

        $hasVehicleType = Schema::hasColumn('bikes', 'vehicle_type');
        $hasModelType = Schema::hasColumn('bikes', 'model_type');
        if (! $hasVehicleType && ! $hasModelType) {
            return;
        }

        DB::table('bikes')->orderBy('id')->chunkById(200, function ($rows) use ($hasVehicleType, $hasModelType) {
            foreach ($rows as $row) {
                $vt = $hasVehicleType ? ($row->vehicle_type ?? null) : null;
                $mt = $hasModelType ? ($row->model_type ?? null) : null;

                if (($vt === null || trim((string) $vt) === '') && ($mt === null || trim((string) $mt) === '')) {
                    continue;
                }

                [$category, $model] = BikeVehicleTypes::resolveBikeVehicleFields(
                    $vt !== null ? (string) $vt : null,
                    $mt !== null ? (string) $mt : null
                );

                $update = [];
                if ($hasVehicleType && $category !== null && (string) $vt !== $category) {
                    $update['vehicle_type'] = $category;
                } elseif ($hasVehicleType && $category !== null && BikeVehicleTypes::isCategoryLabel((string) $vt)) {
                    // Normalize casing (e.g. motorcycle → Motorcycle, Car → Car/Van)
                    $normalized = BikeVehicleTypes::normalizeType((string) $vt);
                    if ($normalized !== null && (string) $vt !== $normalized) {
                        $update['vehicle_type'] = $normalized;
                    }
                }

                // Swapped: vehicle_type had model, model_type had category — always write both when resolved.
                if ($category !== null && $hasVehicleType) {
                    $update['vehicle_type'] = $category;
                }
                if ($hasModelType) {
                    if ($model !== null) {
                        $update['model_type'] = $model;
                    } elseif (BikeVehicleTypes::isCategoryLabel((string) $mt)) {
                        // Column may be NOT NULL — clear category labels with empty string.
                        $update['model_type'] = '';
                    }
                }

                if ($update === []) {
                    continue;
                }

                DB::table('bikes')->where('id', $row->id)->update($update);
            }
        });
    }
};
