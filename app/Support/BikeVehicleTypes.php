<?php

namespace App\Support;

use App\Models\VehicleModels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Canonical bike vehicle categories + shared/company vehicle model catalog helpers.
 */
final class BikeVehicleTypes
{
    public const CYCLE = 'Cycle';

    public const MOTORCYCLE = 'Motorcycle';

    public const CAR_VAN = 'Car/Van';

    public const TRUCK = 'Truck';

    /**
     * @return array<string, string> key => label
     */
    public static function types(): array
    {
        return [
            self::CYCLE => 'Cycle',
            self::MOTORCYCLE => 'Motorcycle',
            self::CAR_VAN => 'Car/Van',
            self::TRUCK => 'Truck',
        ];
    }

    public static function keys(): array
    {
        return array_keys(self::types());
    }

    public static function isValid(?string $type): bool
    {
        $type = trim((string) $type);

        return $type !== '' && array_key_exists($type, self::types());
    }

    public static function isCycle(?string $type): bool
    {
        return strcasecmp(trim((string) $type), self::CYCLE) === 0;
    }

    public static function designationFor(?string $type): ?string
    {
        $type = trim((string) $type);
        if ($type === '') {
            return null;
        }

        return match (true) {
            strcasecmp($type, self::CYCLE) === 0 => 'Cyclist',
            strcasecmp($type, self::MOTORCYCLE) === 0 => 'Rider',
            strcasecmp($type, self::CAR_VAN) === 0,
            strcasecmp($type, self::TRUCK) === 0,
            strcasecmp($type, 'Car') === 0 => 'Driver',
            default => null,
        };
    }

    /**
     * True when the value is itself a category label (not a model name).
     * Includes legacy labels like Cyclist / Van / Bike used as vehicle_models names.
     */
    public static function isCategoryLabel(?string $raw): bool
    {
        $lower = strtolower(trim((string) $raw));

        return in_array($lower, [
            'cycle',
            'cyclist',
            'motorcycle',
            'car',
            'van',
            'car/van',
            'truck',
            'bike',
        ], true);
    }

    /**
     * Normalize legacy / free-text labels to a canonical type key.
     */
    public static function normalizeType(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        foreach (self::keys() as $key) {
            if (strcasecmp($raw, $key) === 0) {
                return $key;
            }
        }

        $lower = strtolower($raw);
        if ($lower === 'car' || $lower === 'van' || $lower === 'car/van' || str_contains($lower, 'van')) {
            return self::CAR_VAN;
        }
        if ($lower === 'cyclist' || str_contains($lower, 'cycl') || str_contains($lower, 'walk')) {
            return self::CYCLE;
        }
        if (str_contains($lower, 'truck') || str_contains($lower, 'lorry')) {
            return self::TRUCK;
        }
        if ($lower === 'bike' || str_contains($lower, 'motor')) {
            return self::MOTORCYCLE;
        }

        return null;
    }

    /**
     * Shared catalog seed rows: [vehicle_type => list of model names].
     *
     * @return array<string, list<string>>
     */
    public static function seedCatalog(): array
    {
        return [
            self::CYCLE => [
                'Generic Cycle',
                'Electric Cycle',
            ],
            self::MOTORCYCLE => [
                // Production
                'Bajaj Pulsar',
                'Honda CBF 160F',
                'Honda Unicorn',
                'Honda Unicorn 160',
                // Majors
                'Honda CG 125',
                'Honda CD 70',
                'Yamaha YBR 125',
                'Suzuki GD 110',
                'Suzuki GS 150',
                'Bajaj Boxer',
                'TVS Apache 160',
                'TVS HLX',
                'Hero HF Deluxe',
            ],
            self::CAR_VAN => [
                // Production
                'MG MG3',
                // Majors
                'Toyota Yaris',
                'Toyota Corolla',
                'Suzuki Alto',
                'Suzuki Cultus',
                'Kia Picanto',
                'Hyundai i10',
                'Changan Alsvin',
                'Toyota Hiace',
                'Suzuki Every',
                'Daihatsu Hijet',
            ],
            self::TRUCK => [
                'Isuzu NPR',
                'Hino 300',
                'Mitsubishi Canter',
            ],
        ];
    }

    /**
     * Map messy production labels → canonical model name.
     *
     * @return array<string, string> lowercase source => canonical name
     */
    public static function modelNameAliases(): array
    {
        return [
            'bajaj pulsar' => 'Bajaj Pulsar',
            'honda cbf 160f' => 'Honda CBF 160F',
            'honda unicorn' => 'Honda Unicorn',
            'honda unucorn 160' => 'Honda Unicorn 160',
            'honda unicorn 160' => 'Honda Unicorn 160',
            'mg mg3' => 'MG MG3',
        ];
    }

    public static function normalizeModelName(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || strcasecmp($raw, 'NULL') === 0) {
            return null;
        }

        if (self::isCategoryLabel($raw)) {
            return null;
        }

        $alias = self::modelNameAliases()[strtolower($raw)] ?? null;
        if ($alias !== null) {
            return $alias;
        }

        foreach (self::seedCatalog() as $models) {
            foreach ($models as $name) {
                if (strcasecmp($name, $raw) === 0) {
                    return $name;
                }
            }
        }

        return $raw;
    }

    /**
     * Resolve swapped/legacy bike vehicle_type + model_type into category + model name.
     *
     * @return array{0: ?string, 1: ?string} [vehicle_type category key, model_type name]
     */
    public static function resolveBikeVehicleFields(?string $vehicleType, ?string $modelType): array
    {
        $vt = trim((string) $vehicleType);
        $mt = trim((string) $modelType);

        // Legacy numeric vehicle_models.id stored in vehicle_type
        if ($vt !== '' && ctype_digit($vt)) {
            $row = VehicleModels::query()->withoutGlobalScope('company')->find((int) $vt);
            if ($row) {
                $rowName = trim((string) ($row->name ?? ''));
                $category = self::normalizeType($row->vehicle_type)
                    ?? (self::isCategoryLabel($rowName) ? self::normalizeType($rowName) : null)
                    ?? self::inferTypeFromModelName($rowName);
                $model = self::isCategoryLabel($rowName) ? null : self::normalizeModelName($rowName);

                // Prefer an existing free-text model_type when the legacy id only encodes category.
                if ($model === null) {
                    $model = self::isCategoryLabel($mt) ? null : self::normalizeModelName($mt);
                }

                return [$category, $model];
            }
        }

        $vtCat = self::isCategoryLabel($vt) ? self::normalizeType($vt) : null;
        $mtCat = self::isCategoryLabel($mt) ? self::normalizeType($mt) : null;
        $vtModel = $vtCat === null ? self::normalizeModelName($vt) : null;
        $mtModel = $mtCat === null ? self::normalizeModelName($mt) : null;

        $category = $vtCat ?? $mtCat;
        $model = $mtModel ?? $vtModel;

        // Prefer model sitting in vehicle_type when swapped (model_type is category).
        if ($vtModel !== null && $mtCat !== null) {
            $model = $vtModel;
            $category = $mtCat;
        }

        // Legacy: model_type stored designation-like category (Cyclist) while vehicle_type is Motorcycle.
        if ($mtCat === self::CYCLE && $category !== self::CYCLE) {
            $category = self::CYCLE;
            $model = $vtModel; // keep a real model from vehicle_type if present
        }

        if ($category === null && $model !== null) {
            $category = self::inferTypeFromModelName($model);
        }

        // Leave already-correct category alone when model empty.
        if ($category === null && $vtCat !== null) {
            $category = $vtCat;
        }

        // Category labels must never remain stored as model_type.
        if ($model !== null && self::isCategoryLabel($model)) {
            $model = null;
        }

        return [$category, $model];
    }

    /**
     * Infer category from a model name when vehicle_type is missing/swapped.
     */
    public static function inferTypeFromModelName(?string $modelName): ?string
    {
        $modelName = self::normalizeModelName($modelName);
        if ($modelName === null) {
            return null;
        }

        foreach (self::seedCatalog() as $type => $models) {
            foreach ($models as $name) {
                if (strcasecmp($name, $modelName) === 0) {
                    return $type;
                }
            }
        }

        $lower = strtolower($modelName);
        if (str_contains($lower, 'mg') || str_contains($lower, 'toyota') || str_contains($lower, 'suzuki alto')
            || str_contains($lower, 'hiace') || str_contains($lower, 'van') || str_contains($lower, 'car')) {
            return self::CAR_VAN;
        }
        if (str_contains($lower, 'truck') || str_contains($lower, 'isuzu') || str_contains($lower, 'hino') || str_contains($lower, 'canter')) {
            return self::TRUCK;
        }
        if (str_contains($lower, 'cycle') && ! str_contains($lower, 'motor')) {
            return self::CYCLE;
        }

        return self::MOTORCYCLE;
    }

    /**
     * Query visible models: current company OR shared (company_id null).
     */
    public static function modelsQuery(?string $vehicleType = null, bool $activeOnly = true): Builder
    {
        $companyId = CompanyContext::id();

        $query = VehicleModels::query()->withoutGlobalScope('company');

        $query->where(function (Builder $q) use ($companyId) {
            if ($companyId !== null) {
                $q->where('company_id', $companyId)->orWhereNull('company_id');
            } else {
                $q->whereNull('company_id');
            }
        });

        if ($activeOnly && Schema::hasColumn('vehicle_models', 'status')) {
            $query->where(function (Builder $q) {
                $q->where('status', 1)
                    ->orWhere('status', '1')
                    ->orWhere('status', 'active');
            });
        }

        if ($vehicleType !== null && $vehicleType !== '' && Schema::hasColumn('vehicle_models', 'vehicle_type')) {
            $query->where('vehicle_type', $vehicleType);
        }

        return $query->orderBy('name');
    }

    /**
     * @return list<array{id:int,name:string,vehicle_type:?string}>
     */
    public static function modelsForSelect(?string $vehicleType = null): array
    {
        if (! Schema::hasTable('vehicle_models')) {
            return [];
        }

        $columns = ['id', 'name'];
        if (Schema::hasColumn('vehicle_models', 'vehicle_type')) {
            $columns[] = 'vehicle_type';
        }

        return self::modelsQuery($vehicleType, true)
            ->get($columns)
            ->map(static fn ($row) => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'vehicle_type' => isset($row->vehicle_type) && $row->vehicle_type !== null ? (string) $row->vehicle_type : null,
            ])
            ->values()
            ->all();
    }

    public static function modelExistsForType(string $modelName, string $vehicleType): bool
    {
        $modelName = trim($modelName);
        if ($modelName === '' || ! self::isValid($vehicleType)) {
            return false;
        }

        return self::modelsQuery($vehicleType, true)
            ->whereRaw('LOWER(name) = ?', [strtolower($modelName)])
            ->exists();
    }
}
