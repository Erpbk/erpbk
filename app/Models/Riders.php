<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Traits\LogsActivity;
use App\Traits\HasActiveStatus;
use App\Traits\BranchScope;
use App\Traits\HasInvoiceNoteLabels;

use App\Traits\TracksUserAttribution;
use App\Services\Attendance\RiderRosterService;
use App\Services\RiderHistoryLogger;
use App\Support\AppTimezone;

class Riders extends BaseModel
{
  use SoftDeletes, LogsActivity, HasActiveStatus, BranchScope, HasInvoiceNoteLabels, TracksUserAttribution;

  public $table = 'riders';

  public $fillable = [
    'branch_id',
    'company_id',
    'name',
    'rider_id',
    'personal_contact',
    'company_contact',
    'account_id',
    'email',
    'nationality',
    'doj',
    'designation',
    'emirate_hub',
    'rider_status_option',
    'emirate_id',
    'emirate_exp',
    'passport',
    'passport_expiry',
    'ethnicity',
    'academic_qualification',
    'dob',
    'license_no',
    'license_expiry',
    'road_permit',
    'road_permit_expiry',
    'created_by',
    'updated_by',
    'status',
    'rider_status',
    'display_status',
    'fleet_supervisor',
    'wps',
    'wps_salary',
    'image_name',
        'terms_and_conditions_label',
        'terms_and_conditions',
        'invoice_note_label',
        'invoice_note',
    'person_code',
    'labor_card_number',
    'labor_card_expiry',
    'residency_number',
    'residency_expiry',
    'attendance',
    'customer_id',
    'rider_top_option_id',
    'recuriter',
    'recruiter_id',
    'deleted_by',
    'custom_field_values'
  ];

  protected $casts = [
    'custom_field_values' => 'array',
    'company_id' => 'integer',
    'name' => 'string',
    'personal_contact' => 'string',
    'company_contact' => 'string',
    'email' => 'string',
    'doj' => 'string',
    'emirate_id' => 'string',
    'emirate_exp' => 'string',
    'passport' => 'string',
    'passport_expiry' => 'string',
    'ethnicity' => 'string',
    'academic_qualification' => 'string',
    'dob' => 'string',
    'license_no' => 'string',
    'license_expiry' => 'string',
    'road_permit' => 'string',
    'road_permit_expiry' => 'string',
    'fleet_supervisor' => 'string',
    'wps' => 'string',
    'wps_salary' => 'decimal:2',
    'image_name' => 'string',
    'rider_status' => 'string',
    'display_status' => 'string',

    'person_code' => 'string',
    'labor_card_number' => 'string',
    'labor_card_expiry' => 'string',
    'residency_number' => 'string',
    'residency_expiry' => 'string',
    'attendance' => 'string',
    'rider_top_option_id' => 'integer',
    'recuriter' => 'string',
    'recruiter_id' => 'integer',
    'deleted_at' => 'datetime'
  ];

  /**
   * The attributes that should be included in the model's array form.
   *
   * @var array
   */
  protected $dates = ['deleted_at'];

  protected static function booted(): void
  {
    static::updated(function (self $rider) {
      if ($rider->wasChanged('rider_id')) {
        RiderHistoryLogger::profileFieldChange(
          $rider,
          'rider_id',
          $rider->getOriginal('rider_id'),
          $rider->rider_id,
          'Rider ID',
          now()->toDateString(),
          'rider_model'
        );
      }

      $roster = app(RiderRosterService::class);
      $from = AppTimezone::nowForCompany((int) ($rider->company_id ?? 0) ?: null)->toDateString();
      $wasActive = strtolower(self::historyStatusLabel(
        $rider->getOriginal('status'),
        $rider->getOriginal('display_status')
      )) === 'active';
      $isActive = strtolower(self::historyStatusLabel($rider)) === 'active';

      if ($wasActive && ! $isActive) {
        $roster->clearFutureRoster(null, (int) $rider->id, $from);

        return;
      }

      if ($rider->wasChanged('customer_id')) {
        $oldProjectId = (int) ($rider->getOriginal('customer_id') ?? 0);
        if ($oldProjectId > 0) {
          $roster->clearFutureRoster($oldProjectId, (int) $rider->id, $from);
        }
      }
    });
  }

  public static array $rules = [
    'company_id' => 'nullable|integer|exists:companies,id',
    'name' => 'nullable|string|max:191|unique:riders,name',
    'rider_id' => 'nullable|unique:riders,rider_id',
    'personal_contact' => 'nullable|string|max:191',
    'company_contact' => 'nullable|string|max:191',
    'email' => 'nullable|string|max:191',
    'nationality' => 'nullable',
    'doj' => 'nullable',
    'emirate_id' => 'nullable|string|max:191',
    'emirate_exp' => 'nullable',
    'passport' => 'nullable|string|max:191|unique:riders,passport',
    'passport_expiry' => 'nullable',
    'ethnicity' => 'nullable|string|max:191',
    'dob' => 'nullable',
    'license_no' => 'nullable|string|max:191',
    'license_expiry' => 'nullable',
    'road_permit' => 'nullable|string|max:191',
    'road_permit_expiry' => 'nullable',
    'created_by' => 'nullable',
    'updated_by' => 'nullable',
    'created_at' => 'nullable',
    'updated_at' => 'nullable',
    'customer_id' => '',
    'rider_top_option_id' => 'nullable|integer|exists:rider_top_options,id',
    'status' => 'nullable',
    'fleet_supervisor' => 'nullable|string|max:50',
    'wps' => 'nullable|string|max:100',
    'image_name' => 'nullable|string|max:255',
    'person_code' => 'nullable|string|max:50',
    'labor_card_number' => 'nullable|string|max:100',
    'labor_card_expiry' => 'nullable',
    'residency_number' => 'nullable|string|max:100',
    'residency_expiry' => 'nullable',
    'recuriter' => 'nullable|string|max:255',
    'recruiter_id' => 'nullable|integer|exists:recruiters,id'
  ];

  /**
   * Human label + Bootstrap badge class for riders.status (bike assign/return lifecycle).
   * 1 = active on fleet, 0/2/3 = inactive/off bike, 4 = vacation hold, 5 = absconded (see BikesController::assignrider).
   *
   * @param  int|string|null  $status
   * @return array{label: string, badge: string}
   */
  public static function employmentStatusDisplay($status): array
  {
    $code = $status === null || $status === '' ? null : (int) $status;

    return match ($code) {
      1 => ['label' => 'Active', 'badge' => 'bg-label-success'],
      0, 2, 3 => ['label' => 'Inactive', 'badge' => 'bg-label-secondary'],
      4 => ['label' => 'Vacation', 'badge' => 'bg-label-warning'],
      5 => ['label' => 'Absconder', 'badge' => 'bg-label-danger'],
      default => [
        'label' => $code === null ? 'Not set' : 'Status ' . $code,
        'badge' => 'bg-label-secondary',
      ],
    };
  }

  /**
   * Built-in employment/lifecycle labels used by status filters (Active, Inactive, Vacation, Absconder).
   *
   * @return list<string>
   */
  public static function employmentStatusFilterLabels(): array
  {
    $labels = [];
    $seen = [];

    foreach ([1, 3, 4, 5] as $code) {
      $label = trim((string) (self::employmentStatusDisplay($code)['label'] ?? ''));
      $key = strtolower($label);
      if ($label === '' || in_array($key, $seen, true)) {
        continue;
      }
      $seen[] = $key;
      $labels[] = $label;
    }

    return $labels;
  }

  /**
   * Status filter dropdown options from display_status vocabulary + employment labels.
   * Absconder is the canonical label; legacy "Absconded" is not listed separately.
   *
   * @return list<array{value: string, label: string}>
   */
  public static function statusFilterOptions(): array
  {
    $options = [];
    $seen = [];

    $labels = array_merge(self::employmentStatusFilterLabels(), [
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_ACTIVE,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_INACTIVE,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_VACATION,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_ABSCONDER,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_ACCIDENT,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_VISA_CANCELED,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_LEARNER_LICENSE,
      \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_TRAVEL_BAN,
    ]);

    foreach ($labels as $label) {
      $label = trim((string) $label);
      $key = strtolower($label);
      if ($label === '' || in_array($key, $seen, true)) {
        continue;
      }
      // Collapse legacy Absconded into Absconder.
      if ($key === 'absconded') {
        $label = \App\Services\Rider\RiderEmploymentStatusService::DISPLAY_ABSCONDER;
        $key = strtolower($label);
        if (in_array($key, $seen, true)) {
          continue;
        }
      }
      $seen[] = $key;
      $options[] = ['value' => $label, 'label' => $label];
    }

    return $options;
  }

  /**
   * Whether a view-card option should update riders.status (bike assignment column).
   */
  public static function topOptionAffectsEmploymentStatus(?string $optionName): bool
  {
    $name = strtolower(trim((string) $optionName));

    return in_array($name, ['active', 'vacation', 'absconder', 'absconded', 'cancel', 'inactive'], true);
  }

  /**
   * Map rider view-card option to riders.status (bike assign / return lifecycle).
   */
  public static function employmentStatusCodeForTopOption(?string $optionName, ?Bikes $bike = null, bool $cleared = false): int
  {
    if ($cleared || $optionName === null || trim($optionName) === '') {
      $hasActiveBike = $bike && strcasecmp((string) ($bike->warehouse ?? ''), 'Active') === 0;

      return $hasActiveBike ? 1 : 3;
    }

    $name = strtolower(trim($optionName));

    return match ($name) {
      'active' => 1,
      'vacation' => 4,
      'absconder', 'absconded' => 5,
      'cancel', 'inactive' => 3,
      default => ($bike && strcasecmp((string) ($bike->warehouse ?? ''), 'Active') === 0) ? 1 : 3,
    };
  }

  /**
   * Rider option / flag badge (matches riders/table.blade.php).
   */
  public static function riderOptionStatusBadge(?string $optionText): ?array
  {
    $optionText = trim((string) $optionText);
    if ($optionText === '') {
      return null;
    }
    $normalized = strtolower($optionText);

    $badge = in_array($normalized, ['active', 'follow up', 'pro', 'walker', 'learning license'], true)
      ? 'bg-label-success'
      : (in_array($normalized, ['absconder', 'absconded'], true)
        ? 'bg-label-danger'
        : ($normalized === 'vacation'
          ? 'bg-label-warning'
          : 'bg-label-info'));

    return ['label' => $optionText, 'badge' => $badge];
  }

  /**
   * Single current rider status for UI (prefer display_status, else employment/lifecycle status).
   *
   * @param  int|string|null|self  $riderOrEmploymentStatus
   * @return array{label: string, badge: string}
   */
  public static function currentStatusDisplay($riderOrEmploymentStatus, ?string $riderStatus = null): array
  {
    $employmentCode = $riderOrEmploymentStatus instanceof self
      ? $riderOrEmploymentStatus->status
      : $riderOrEmploymentStatus;
    $displayStatus = $riderOrEmploymentStatus instanceof self
      ? trim((string) ($riderOrEmploymentStatus->display_status ?? ''))
      : trim((string) ($riderStatus ?? ''));

    return \App\Services\Rider\RiderEmploymentStatusService::displayBadge(
      $displayStatus !== '' ? $displayStatus : null,
      $employmentCode
    );
  }

  /**
   * Restrict a riders query to rows whose display_status (or employment label fallback) matches.
   *
   * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
   */
  public static function applyCurrentStatusFilter($query, string $statusLabel, string $table = 'riders'): void
  {
    $wanted = trim($statusLabel);
    if ($wanted === '') {
      return;
    }

    $wantedLower = strtolower($wanted);
    $isAbscond = in_array($wantedLower, ['absconder', 'absconded'], true);
    // Absconder filter also matches legacy "Absconded" and compounds like "Absconded · Absconded".
    $displayMatches = $isAbscond ? ['absconder', 'absconded'] : [$wantedLower];
    if ($isAbscond) {
      $wantedLower = 'absconder';
    }

    $employmentCodes = [];
    foreach ([0, 1, 2, 3, 4, 5] as $code) {
      $labelLower = strtolower(self::employmentStatusDisplay($code)['label']);
      if ($labelLower === $wantedLower || (
        $isAbscond && in_array($labelLower, ['absconder', 'absconded'], true)
      )) {
        $employmentCodes[] = $code;
      }
    }
    if ($isAbscond) {
      $employmentCodes[] = 5;
      $employmentCodes = array_values(array_unique($employmentCodes));
    }

    $statusCol = $table . '.status';
    $displayCol = $table . '.display_status';

    $query->where(function ($q) use ($displayMatches, $employmentCodes, $statusCol, $displayCol, $isAbscond) {
      $q->where(function ($primary) use ($displayMatches, $displayCol, $isAbscond) {
        $primary->whereNotNull($displayCol)
          ->whereRaw("TRIM({$displayCol}) != ''");
        if ($isAbscond) {
          $primary->whereRaw('LOWER(' . $displayCol . ') LIKE ?', ['%abscond%']);
        } else {
          $primary->whereRaw('LOWER(TRIM(' . $displayCol . ')) in ('.implode(',', array_fill(0, count($displayMatches), '?')).')', $displayMatches);
        }
      });

      if ($employmentCodes !== []) {
        $q->orWhere(function ($fallback) use ($employmentCodes, $statusCol, $displayCol) {
          $fallback->where(function ($empty) use ($displayCol) {
            $empty->whereNull($displayCol)
              ->orWhereRaw("TRIM(COALESCE({$displayCol}, '')) = ''");
          })->whereIn($statusCol, $employmentCodes);
        });
      }
    });
  }

  /**
   * Status label for history / display_status (single current status only).
   */
  public static function historyStatusLabel($riderOrEmploymentStatus, ?string $riderStatus = null): string
  {
    return self::currentStatusDisplay($riderOrEmploymentStatus, $riderStatus)['label'];
  }

  /**
   * @return array{employment: array{label: string, badge: string}, option: ?array{label: string, badge: string}, current: array{label: string, badge: string}}
   */
  public static function tableStatusBadges($riderOrEmploymentStatus, ?string $riderStatus = null): array
  {
    $employmentCode = $riderOrEmploymentStatus instanceof self
      ? $riderOrEmploymentStatus->status
      : $riderOrEmploymentStatus;
    $cardId = $riderOrEmploymentStatus instanceof self
      ? trim((string) ($riderOrEmploymentStatus->rider_status_option ?? ''))
      : '';
    $current = self::currentStatusDisplay($riderOrEmploymentStatus, $riderStatus);
    $option = null;
    if ($cardId !== '') {
      $optionLabel = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId($cardId);
      $optionBadge = \App\Services\Rider\RiderEmploymentStatusService::displayBadge($optionLabel, $employmentCode);

      $option = [
        'label' => $optionBadge['label'],
        'badge' => $optionBadge['badge'],
        'card_id' => $cardId,
      ];
    }

    return [
      'employment' => self::employmentStatusDisplay($employmentCode),
      'option' => $option,
      'current' => $current,
    ];
  }

  /**
   * Persist display_status when column exists (no longer derives from rider_status).
   */
  public static function syncDisplayStatus(Riders $rider): void
  {
    if (!Schema::hasColumn('riders', 'display_status')) {
      return;
    }
    $label = trim((string) ($rider->display_status ?? ''));
    if ($label === '') {
      $label = self::employmentStatusDisplay($rider->status)['label'];
      if ((string) ($rider->display_status ?? '') !== $label) {
        $rider->display_status = $label;
        $rider->saveQuietly();
      }
    }
  }

  /**
   * Extra SELECT columns for riders index: last employment status change + day count.
   *
   * @return list<\Illuminate\Contracts\Database\Query\Expression|string>
   */
  public static function employmentStatusDaysSelectColumns(): array
  {
    if (!Schema::hasTable('rider_histories')) {
      return [
        DB::raw('NULL as last_employment_status_change_date'),
        DB::raw('NULL as employment_status_days'),
      ];
    }

    $matchedDate = "(SELECT MAX(rh.effective_date) FROM rider_histories rh
      WHERE rh.rider_id = riders.id
      AND rh.event_type = 'status_change'
      AND CAST(JSON_UNQUOTE(JSON_EXTRACT(rh.meta, '$.new_employment_status')) AS UNSIGNED) = riders.status)";

    $fallbackDate = "(SELECT MAX(rh.effective_date) FROM rider_histories rh
      WHERE rh.rider_id = riders.id
      AND rh.event_type = 'status_change')";

    $lastDate = "COALESCE({$matchedDate}, {$fallbackDate}, DATE(riders.updated_at))";

    return [
      DB::raw("{$lastDate} as last_employment_status_change_date"),
      DB::raw("DATEDIFF(CURDATE(), {$lastDate}) as employment_status_days"),
    ];
  }

  /**
   * Resolve days since the rider's current employment status last changed.
   *
   * @param  self|object|array|null  $rider
   * @return array{days: int|null, changed_at: string|null}
   */
  public static function resolveEmploymentStatusDays($rider): array
  {
    if ($rider === null) {
      return ['days' => null, 'changed_at' => null];
    }

    $attrs = $rider instanceof self
      ? $rider->getAttributes()
      : (array) $rider;

    if (array_key_exists('employment_status_days', $attrs)) {
      return [
        'days' => $attrs['employment_status_days'] !== null && $attrs['employment_status_days'] !== ''
          ? (int) $attrs['employment_status_days']
          : null,
        'changed_at' => $attrs['last_employment_status_change_date'] ?? null,
      ];
    }

    $id = $attrs['id'] ?? null;
    if (! $id) {
      return ['days' => null, 'changed_at' => null];
    }

    $row = static::withTrashed()
      ->where('riders.id', $id)
      ->select('riders.id')
      ->addSelect(static::employmentStatusDaysSelectColumns())
      ->first();

    if (! $row) {
      return ['days' => null, 'changed_at' => null];
    }

    return [
      'days' => $row->employment_status_days !== null ? (int) $row->employment_status_days : null,
      'changed_at' => $row->last_employment_status_change_date ?? null,
    ];
  }

  /**
   * Attach employment_status_days / last_employment_status_change_date onto rider models (batch).
   *
   * @param  iterable<int, self|null>  $riders
   */
  public static function hydrateEmploymentStatusDays(iterable $riders): void
  {
    $collection = collect($riders)->filter(fn ($rider) => $rider instanceof self);
    if ($collection->isEmpty()) {
      return;
    }

    $needsHydration = $collection->filter(
      fn (self $rider) => ! array_key_exists('employment_status_days', $rider->getAttributes())
    );
    if ($needsHydration->isEmpty()) {
      return;
    }

    $ids = $needsHydration->pluck('id')->unique()->values();
    $rows = static::withTrashed()
      ->whereIn('riders.id', $ids)
      ->select('riders.id')
      ->addSelect(static::employmentStatusDaysSelectColumns())
      ->get()
      ->keyBy('id');

    foreach ($needsHydration as $rider) {
      $row = $rows->get($rider->id);
      $rider->setAttribute('employment_status_days', $row?->employment_status_days);
      $rider->setAttribute('last_employment_status_change_date', $row?->last_employment_status_change_date);
    }
  }

  public function isAbsconded(): bool
  {
    if ((int) $this->status === 5) {
      return true;
    }

    if ((int) ($this->absconder ?? 0) === 1) {
      return true;
    }

    $option = strtolower(trim((string) ($this->rider_status ?? '')));

    return in_array($option, ['absconded', 'absconder'], true);
  }

  public function scopeWhereAbsconded($query)
  {
    return $query->where(function ($q) {
      $q->where('status', 5);

      $table = $this->getTable();
      if (Schema::hasColumn($table, 'absconder')) {
        $q->orWhere('absconder', 1);
      }
      if (Schema::hasColumn($table, 'rider_status')) {
        $q->orWhereRaw('LOWER(TRIM(COALESCE(rider_status, ""))) IN (?, ?)', ['absconded', 'absconder']);
      }
    });
  }

  public function scopeActive($query)
  {
    return $query->where('status', 1);
  }

  public function items()
  {
    return $this->hasMany(RiderItemPrice::class, 'RID', 'id');
  }

  public function branch()
  {
    return $this->belongsTo(Branch::class, 'branch_id', 'id');
  }
  public static function dropdown()
  {
    return self::dropdownForBranch(null);
  }

  /**
   * Riders eligible for bike assignment (active or inactive/off-bike; not vacation/absconded).
   *
   * @return array<int|string, string>
   */
  public static function dropdownForBikeAssign(?int $branchId = null): array
  {
    $query = self::query()->whereIn('status', [0, 1, 2, 3, 4]);

    if ($branchId !== null && $branchId > 0) {
      $query->where(function ($q) use ($branchId) {
        $q->where('branch_id', $branchId)->orWhereNull('branch_id');
      });
    }

    return $query
      ->select('id', DB::raw("CONCAT(COALESCE(rider_id, ''), '-', name) as full_name"))
      ->orderBy('name')
      ->pluck('full_name', 'id')
      ->prepend('Select', '')
      ->all();
  }

  /**
   * Active riders for SIM assignment (same branch as the SIM).
   */
  public static function dropdownForBranch(?int $branchId): array
  {
    $query = self::query();

    if ($branchId !== null && $branchId > 0) {
      $query->where(function ($q) use ($branchId) {
        $q->where('branch_id', $branchId)->orWhereNull('branch_id');
      });
    }

    return $query
      ->select('id', DB::raw("CONCAT(COALESCE(rider_id, ''), '-', name) as full_name"))
      ->orderBy('name')
      ->pluck('full_name', 'id')
      ->prepend('Select', '')
      ->all();
  }

  /**
   * All riders for SIM assignment (any status, all branches).
   *
   * @return array<int|string, string>
   */
  public static function dropdownForSimAssign(): array
  {
    $statusSuffix = Schema::hasColumn('riders', 'display_status')
      ? "CASE WHEN status = 1 THEN '' ELSE CONCAT(' (', COALESCE(NULLIF(display_status, ''), 'Inactive'), ')') END"
      : "CASE WHEN status = 1 THEN '' ELSE ' (Inactive)' END";

    return self::query()
      ->select('id', DB::raw("CONCAT(COALESCE(rider_id, ''), '-', name, {$statusSuffix}) as full_name"))
      ->orderBy('name')
      ->pluck('full_name', 'id')
      ->prepend('Select', '')
      ->all();
  }
  public function bikes()
  {
    return $this->hasOne(Bikes::class, 'rider_id', 'id');
  }

  /**
   * Map a bike vehicle type (model name or id) to the designation used on vehicle assign.
   */
  public static function designationFromVehicleType($vehicleType): ?string
  {
    if ($vehicleType === null || $vehicleType === '') {
      return null;
    }

    $raw = trim((string) $vehicleType);

    // 1) Known category key (Cycle / Motorcycle / Car/Van / Truck)
    $fromCategory = \App\Support\BikeVehicleTypes::designationFor($raw);
    if ($fromCategory !== null) {
      return $fromCategory;
    }

    // 2) Legacy numeric vehicle_models.id → use model's vehicle_type category, then name
    if (ctype_digit($raw) || is_numeric($raw)) {
      static $vehicleModelCache = [];
      $cacheKey = (string) ((int) $raw);
      if (! array_key_exists($cacheKey, $vehicleModelCache)) {
        $row = \App\Models\VehicleModels::query()->withoutGlobalScope('company')->find((int) $raw);
        $vehicleModelCache[$cacheKey] = $row
          ? [
            'vehicle_type' => (string) ($row->vehicle_type ?? ''),
            'name' => (string) ($row->name ?? ''),
          ]
          : ['vehicle_type' => '', 'name' => ''];
      }
      $cached = $vehicleModelCache[$cacheKey];
      if ($cached['vehicle_type'] !== '') {
        $fromModelType = \App\Support\BikeVehicleTypes::designationFor($cached['vehicle_type']);
        if ($fromModelType !== null) {
          return $fromModelType;
        }
      }
      if ($cached['name'] !== '') {
        $inferred = \App\Support\BikeVehicleTypes::inferTypeFromModelName($cached['name']);
        $fromInferred = \App\Support\BikeVehicleTypes::designationFor($inferred);
        if ($fromInferred !== null) {
          return $fromInferred;
        }
      }
    }

    // 3) Legacy free-text / model name keyword fallback
    $name = strtolower($raw);
    if (str_contains($name, 'cyclist') || str_contains($name, 'cycle')) {
      return 'Cyclist';
    }
    if (str_contains($name, 'car') || str_contains($name, 'van') || str_contains($name, 'truck')) {
      return 'Driver';
    }
    if (str_contains($name, 'walk')) {
      return 'Walker';
    }
    // Motorcycle brands / models (Honda, Bajaj, etc.) and any other assigned vehicle → Rider
    if ($name !== '') {
      return 'Rider';
    }

    return null;
  }

  /**
   * Latest designation from the rider's assigned bike vehicle type, else stored designation.
   */
  public function resolvedDesignation(): string
  {
    $bike = $this->relationLoaded('bikes')
      ? $this->bikes
      : $this->bikes()->first();

    if ($bike && ! empty($bike->vehicle_type)) {
      $fromVehicle = self::designationFromVehicleType($bike->vehicle_type);
      if ($fromVehicle !== null) {
        return $fromVehicle;
      }
    }

    $stored = trim((string) ($this->designation ?? ''));

    return $stored !== '' ? $stored : '-';
  }

  public function histories()
  {
    return $this->hasMany(RiderHistory::class, 'rider_id', 'id')->orderByDesc('effective_date')->orderByDesc('id');
  }

  public function jobstatus()
  {
    return $this->hasOne(JobStatus::class, 'RID', 'id')->orderByDesc('id');
  }
  public function vendor()
  {
    return $this->hasOne(Vendors::class, 'id', 'VID');
  }
  public function customer()
  {
    return $this->hasOne(Customers::class, 'id', 'customer_id');
  }
  function account()
  {
    return $this->hasOne(Accounts::class, 'id', 'account_id');
  }
  function sim()
  {
    return $this->hasOne(Sims::class, 'assign_to', 'id');
  }
  function country()
  {
    return $this->hasOne(Countries::class, 'id', 'nationality');
  }

  function transactions()
  {
    return $this->hasMany(Transactions::class, 'account_id', 'account_id');
  }
  function activity()
  {
    return $this->hasMany(RiderActivities::class, 'rider_id', 'id')->where(DB::raw('DATE_FORMAT(date, "%Y-%m")'), '=', date('Y-m'));
  }

  function recruiter()
  {
    return $this->belongsTo(Recruiters::class, 'recruiter_id', 'id');
  }

  public function inventoryAssignments()
  {
    return $this->hasMany(RiderInventoryAssignment::class, 'rider_id', 'id');
  }

  public function currentlyAssignedItemCount(): int
  {
    $count = 0;

    if ($this->bikes()->exists()) {
      $count++;
    }

    if (FuelCards::query()->where('assigned_to', $this->id)->exists()) {
      $count++;
    }

    $hasSim = Sims::query()
      ->where('assign_to', $this->id)
      ->where(function ($q) {
        $q->where('assign_type', 'rider')->orWhereNull('assign_type');
      })
      ->exists();
    if ($hasSim) {
      $count++;
    }

    $count += (int) $this->inventoryAssignments()
      ->where('status', RiderInventoryAssignment::STATUS_ASSIGNED)
      ->count();

    return $count;
  }
}
