<?php

namespace App\Models;

use App\Support\DocumentExpiry;

class CompanyDocumentType extends BaseModel
{
    protected $table = 'company_document_types';

    protected $fillable = [
        'company_id',
        'name',
        'key',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function defaultsForHeadOffice(): array
    {
        return [
            ['name' => 'Trade License', 'key' => 'tl', 'sort_order' => 1],
            ['name' => 'MOHRE Establishment', 'key' => 'mohre', 'sort_order' => 2],
            ['name' => 'Immigration Establishment Card', 'key' => 'imm', 'sort_order' => 3],
            ['name' => 'VAT Certificate', 'key' => null, 'sort_order' => 4],
            ['name' => 'Corporate Tax Certificate', 'key' => null, 'sort_order' => 5],
            ['name' => 'Tenancy Contract (Ejari)', 'key' => null, 'sort_order' => 6],
            ['name' => 'Chamber of Commerce', 'key' => null, 'sort_order' => 7],
            ['name' => 'Company Insurance', 'key' => null, 'sort_order' => 8],
        ];
    }

    public static function defaultsForBranch(): array
    {
        return [
            ['name' => 'Trade License', 'key' => 'tl', 'sort_order' => 1],
            ['name' => 'MOHRE Establishment', 'key' => 'mohre', 'sort_order' => 2],
            ['name' => 'Immigration Establishment Card', 'key' => 'imm', 'sort_order' => 3],
            ['name' => 'Tenancy Contract (Ejari)', 'key' => null, 'sort_order' => 4],
        ];
    }

    /**
     * Promote Company Documents settings rows (docs_meta) into company_document_types
     * so the Documents module checklist matches settings.
     *
     * @param  array<int, array<string, mixed>>  $docsMeta
     */
    public static function syncFromDocsMeta(int $companyId, array $docsMeta, bool $pruneMissingCustom = false): void
    {
        if ($companyId < 1) {
            return;
        }

        $existing = static::query()
            ->where('company_id', $companyId)
            ->get();

        $byId = $existing->keyBy('id');
        $byName = $existing->keyBy(static function (self $type) {
            return mb_strtolower(trim((string) $type->name));
        });
        $maxOrder = (int) $existing->max('sort_order');
        $seenTypeIds = [];

        foreach ($docsMeta as $extra) {
            if (! is_array($extra)) {
                continue;
            }

            $name = trim((string) ($extra['n'] ?? $extra['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $typeId = (int) ($extra['document_type_id'] ?? 0);
            $nameKey = mb_strtolower($name);

            if ($typeId > 0 && $byId->has($typeId)) {
                /** @var self $type */
                $type = $byId->get($typeId);
                if (! $type->is_active) {
                    $type->is_active = true;
                    $type->save();
                }
                if (trim((string) $type->name) !== $name && empty($type->key)) {
                    $type->name = $name;
                    $type->save();
                    $byName->forget($nameKey);
                    $byName->put(mb_strtolower($name), $type);
                }
                $seenTypeIds[$type->id] = true;
                continue;
            }

            if ($byName->has($nameKey)) {
                /** @var self $type */
                $type = $byName->get($nameKey);
                if (! $type->is_active) {
                    $type->is_active = true;
                    $type->save();
                }
                $seenTypeIds[$type->id] = true;
                continue;
            }

            $maxOrder++;
            $created = static::create([
                'company_id' => $companyId,
                'name' => $name,
                'key' => null,
                'sort_order' => $maxOrder,
                'is_active' => true,
            ]);
            $byId->put($created->id, $created);
            $byName->put($nameKey, $created);
            $seenTypeIds[$created->id] = true;
        }

        if (! $pruneMissingCustom) {
            return;
        }

        // Soft-hide custom (non-legal) types removed from Company Documents settings.
        foreach ($existing as $type) {
            if (! empty($type->key)) {
                continue;
            }
            if (isset($seenTypeIds[$type->id])) {
                continue;
            }
            if (! $type->is_active) {
                continue;
            }
            $type->is_active = false;
            $type->save();
        }
    }

    /**
     * Pull custom document names from every location profile's docs_meta into types.
     */
    public static function syncFromCompanyProfiles(int $companyId): void
    {
        if ($companyId < 1) {
            return;
        }

        $metas = CompanyLocationProfile::query()
            ->where('company_id', $companyId)
            ->get(['docs_meta']);

        $combined = [];
        foreach ($metas as $profile) {
            foreach ((array) $profile->docs_meta as $extra) {
                if (is_array($extra)) {
                    $combined[] = $extra;
                }
            }
        }

        if ($combined !== []) {
            self::syncFromDocsMeta($companyId, $combined, false);
        }
    }

    /**
     * Active document names from Company Details → Documents settings.
     * Seeds head-office defaults when the company has none yet.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function activeForCompany(int $companyId)
    {
        $query = static::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');

        if ((clone $query)->count() === 0) {
            $any = static::query()->where('company_id', $companyId)->exists();
            if (! $any) {
                foreach (self::defaultsForHeadOffice() as $row) {
                    static::create([
                        'company_id' => $companyId,
                        'name' => $row['name'],
                        'key' => $row['key'],
                        'sort_order' => $row['sort_order'],
                        'is_active' => true,
                    ]);
                }
            }
        }

        // Settings may store added rows only in docs_meta — promote them so Documents matches.
        self::syncFromCompanyProfiles($companyId);

        return static::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'key', 'sort_order']);
    }

    /**
     * Documents module checklist: every active company document type, with linked file if any.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public static function documentsModuleRows(int $companyId)
    {
        $types = self::activeForCompany($companyId);
        $files = Files::query()
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->where(function ($q) {
                $q->where('type', 'company')
                    ->orWhere(function ($inner) {
                        $inner->where(function ($t) {
                            $t->whereNull('type')->orWhere('type', '')->orWhere('type', 'documents');
                        })->where(function ($t) {
                            $t->whereNull('type_id')->orWhere('type_id', 0);
                        });
                    });
            })
            ->orderByDesc('id')
            ->get();

        $byDocTypeId = collect();
        $byName = collect();
        foreach ($files as $file) {
            $docTypeId = (int) ($file->document_type_id ?? 0);
            if ($docTypeId < 1) {
                $docTypeId = (int) data_get($file->field_values, 'company_document_type_id', 0);
            }
            if ($docTypeId > 0 && ! $byDocTypeId->has($docTypeId)) {
                $byDocTypeId->put($docTypeId, $file);
            }
            $nameKey = mb_strtolower(trim((string) ($file->name ?? '')));
            if ($nameKey !== '' && ! $byName->has($nameKey)) {
                $byName->put($nameKey, $file);
            }
        }

        $usedFileIds = [];
        $rows = $types->map(function (self $type) use ($byDocTypeId, $byName, &$usedFileIds) {
            $file = $byDocTypeId->get($type->id)
                ?: $byName->get(mb_strtolower(trim((string) $type->name)));

            if ($file) {
                $usedFileIds[(int) $file->id] = true;
            }

            return self::mapModuleRow($type->name, $type->id, $type->key, $file, true);
        });

        // Extra uploads not tied to a company document type setting.
        foreach ($files as $file) {
            if (isset($usedFileIds[(int) $file->id])) {
                continue;
            }
            $rows->push(self::mapModuleRow(
                (string) ($file->name ?: $file->file_name ?: __('Document')),
                null,
                null,
                $file,
                false
            ));
        }

        return $rows->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function mapModuleRow(string $name, ?int $documentTypeId, ?string $key, ?Files $file, bool $fromSettings): array
    {
        $expiry = $file?->expiry_date;
        $expiryIso = $expiry ? $expiry->format('Y-m-d') : null;
        $status = 'none';
        if ($expiryIso) {
            $days = (int) now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false);
            if ($days < 0) {
                $status = 'expired';
            } elseif ($days <= DocumentExpiry::windowDays()) {
                $status = 'expiring';
            } else {
                $status = 'ok';
            }
        } elseif ($file) {
            $status = 'uploaded';
        }

        $fileUrl = null;
        $displayFileName = null;
        $uploadedLabel = null;
        if ($file && ! empty($file->file_name)) {
            $fileUrl = storage_url(\App\Http\Controllers\FilesController::storageRelativePath($file));
            $displayFileName = (string) (
                data_get($file->field_values, 'original_name')
                ?: $file->file_name
            );
            if ($file->updated_at) {
                $uploadedLabel = 'uploaded '.$file->updated_at->format('d M Y');
            } elseif ($file->created_at) {
                $uploadedLabel = 'uploaded '.$file->created_at->format('d M Y');
            }
        }

        $moduleLabel = $file && trim((string) $file->type) === 'company'
            ? __('Company')
            : __('Documents');

        return [
            'document_type_id' => $documentTypeId,
            'name' => $name,
            'key' => $key,
            'from_settings' => $fromSettings,
            'module' => $moduleLabel,
            'file_id' => $file?->id,
            'file_name' => $file?->file_name,
            'display_file_name' => $displayFileName,
            'file_url' => $fileUrl,
            'uploaded_label' => $uploadedLabel,
            'expiry_date' => $expiry ? $expiry->format('d M Y') : null,
            'expiry_iso' => $expiryIso,
            'status' => $status,
            'has_file' => (bool) $file,
            'linked_legal' => in_array($key, ['tl', 'mohre', 'imm'], true),
        ];
    }
}
