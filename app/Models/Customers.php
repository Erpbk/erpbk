<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\HasActiveStatus;
use App\Traits\BranchScope;

use App\Traits\TracksUserAttribution;

class Customers extends BaseModel
{
  use LogsActivity, HasActiveStatus, SoftDeletes, BranchScope, TracksUserAttribution;

  public $table = 'customers';

  public const DEFAULT_CUSTOMER_NOTE_LABEL = 'Customer Note';

  public const DEFAULT_TERMS_AND_CONDITIONS_LABEL = 'Terms & Conditions';

  public const DUTY_REQ_MODE_BOTH = 'both';

  public const DUTY_REQ_MODE_EITHER = 'either';

  public $fillable = [
    'branch_id',
    'name',
    'company_name',
    'company_email',
    'contact_number',
    'address',
    'tax_number',
    'status',
    'duty_req_orders',
    'duty_req_hours',
    'duty_req_mode',
    'tax_percentage',
    'customer_note',
    'customer_note_label',
    'terms_and_conditions',
    'terms_and_conditions_label',
    'created_by',
    'updated_by',
    'deleted_by'
    ];

  protected $casts = [
    'name' => 'string',
    'company_name' => 'string',
    'company_email' => 'string',
    'contact_number' => 'string',
    'address' => 'string',
    'tax_number' => 'string',
    'tax_percentage' => 'decimal:2',
    'duty_req_orders' => 'integer',
    'duty_req_hours' => 'decimal:2',
    'duty_req_mode' => 'string',
    'customer_note' => 'string',
    'customer_note_label' => 'string',
    'terms_and_conditions' => 'string',
    'terms_and_conditions_label' => 'string',
  ];

  protected $dates = ['deleted_at'];

  public static array $rules = [
    'name' => 'required|string|max:255',
    'company_name' => 'nullable|string|max:255',
    'company_email' => 'nullable|string|max:100',
    'contact_number' => 'required|string|max:100',
    'address' => 'nullable|string|max:200',
    'tax_number' => 'required|string|max:100',

    'created_at' => 'nullable',
    'updated_at' => 'nullable',
    'tax_percentage' => 'required|numeric',
    'duty_req_orders' => 'nullable|integer|min:0',
    'duty_req_hours' => 'nullable|numeric|min:0',
    'duty_req_mode' => 'nullable|in:both,either',
    'customer_note' => 'nullable|string',
    'customer_note_label' => 'nullable|string|max:100',
    'terms_and_conditions' => 'nullable|string',
    'terms_and_conditions_label' => 'nullable|string|max:100',
  ];

  /**
   * @return array<string, string>
   */
  public static function dutyReqModeOptions(): array
  {
    return [
      self::DUTY_REQ_MODE_EITHER => 'Either Orders-Hours',
      self::DUTY_REQ_MODE_BOTH => 'Both Orders-Hours',
    ];
  }

  public function dutyReqModeLabel(): ?string
  {
    $mode = strtolower(trim((string) ($this->duty_req_mode ?? '')));
    if ($mode === '') {
      return null;
    }

    return self::dutyReqModeOptions()[$mode] ?? null;
  }

  public function dutyReqOrdersDisplay(): ?string
  {
    if ($this->duty_req_orders === null || $this->duty_req_orders === '') {
      return null;
    }

    return (string) (int) $this->duty_req_orders;
  }

  public function dutyReqHoursDisplay(): ?string
  {
    if ($this->duty_req_hours === null || $this->duty_req_hours === '') {
      return null;
    }

    return rtrim(rtrim(number_format((float) $this->duty_req_hours, 2, '.', ''), '0'), '.');
  }

  /**
   * Lines for profile / information cards: Orders / Hours / Valid Day.
   *
   * @return list<string>
   */
  public function dutyRequirementsLines(bool $includeEmpty = true): array
  {
    $lines = [];
    $orders = $this->dutyReqOrdersDisplay();
    $hours = $this->dutyReqHoursDisplay();
    $mode = $this->dutyReqModeLabel();

    if ($includeEmpty || $orders !== null) {
      $lines[] = 'Orders: '.($orders ?? '—');
    }
    if ($includeEmpty || $hours !== null) {
      $lines[] = 'Hours: '.($hours ?? '—');
    }
    if ($includeEmpty || $mode !== null) {
      $lines[] = 'Valid Day: '.($mode ?? '—');
    }

    return $lines;
  }

  public function dutyRequirementsHtml(bool $includeEmpty = true): string
  {
    return implode('<br>', array_map('e', $this->dutyRequirementsLines($includeEmpty)));
  }

  public function dutyReqModeNormalized(): string
  {
    $mode = strtolower(trim((string) ($this->duty_req_mode ?? '')));

    return in_array($mode, [self::DUTY_REQ_MODE_BOTH, self::DUTY_REQ_MODE_EITHER], true)
      ? $mode
      : self::DUTY_REQ_MODE_BOTH;
  }

  public function hasDutyRequirements(): bool
  {
    return ($this->duty_req_hours !== null && $this->duty_req_hours !== '')
      || ($this->duty_req_orders !== null && $this->duty_req_orders !== '');
  }

  /**
   * Minimum login hours for roster under-min / day validity.
   * Prefers customer Hours; falls back to roster import default.
   */
  public function effectiveDutyReqHours(?float $fallback = 11.0): float
  {
    if ($this->duty_req_hours !== null && $this->duty_req_hours !== '') {
      return max(0.0, (float) $this->duty_req_hours);
    }

    return max(0.0, (float) ($fallback ?? 11.0));
  }

  public function effectiveDutyReqOrders(): ?int
  {
    if ($this->duty_req_orders === null || $this->duty_req_orders === '') {
      return null;
    }

    return max(0, (int) $this->duty_req_orders);
  }

  /**
   * Decide if a rider day meets this customer's Orders / Hours / Valid Day rules.
   * Callers still treat 0h+0 orders as Absent separately.
   */
  public function meetsDutyRequirements(float $hours, float $orders, ?float $hoursFallback = 11.0): bool
  {
    $hasHours = $this->duty_req_hours !== null && $this->duty_req_hours !== '';
    $hasOrders = $this->duty_req_orders !== null && $this->duty_req_orders !== '';

    if (! $hasHours && ! $hasOrders) {
      return $hours >= (float) ($hoursFallback ?? 11.0);
    }

    $hoursOk = ! $hasHours || $hours >= (float) $this->duty_req_hours;
    $ordersOk = ! $hasOrders || $orders >= (int) $this->duty_req_orders;

    if ($hasHours && $hasOrders && $this->dutyReqModeNormalized() === self::DUTY_REQ_MODE_EITHER) {
      return $hoursOk || $ordersOk;
    }

    return $hoursOk && $ordersOk;
  }

  /**
   * Compact status for past activities: absent | present | invalid.
   */
  public function resolveActivityDayStatus(float $hours, float $orders, ?float $hoursFallback = 11.0): string
  {
    if ($hours <= 0 && $orders <= 0) {
      return 'absent';
    }

    return $this->meetsDutyRequirements($hours, $orders, $hoursFallback)
      ? 'present'
      : 'invalid';
  }

  /**
   * Activities Valid Day badge: Off | Valid | Invalid.
   * Uses this project's Orders / Hours targets and Both/Either mode.
   */
  public function resolveValidDayLabel(float $hours, float $orders, ?float $hoursFallback = 11.0): string
  {
    if ($hours <= 0 && $orders <= 0) {
      return 'Off';
    }

    return $this->meetsDutyRequirements($hours, $orders, $hoursFallback)
      ? 'Valid'
      : 'Invalid';
  }

  /**
   * Same as resolveValidDayLabel when a project is known; hours-only fallback otherwise.
   */
  public static function validDayLabel(?self $customer, float $hours, float $orders, ?float $hoursFallback = 11.0): string
  {
    if ($hours <= 0 && $orders <= 0) {
      return 'Off';
    }

    if ($customer) {
      return $customer->resolveValidDayLabel($hours, $orders, $hoursFallback);
    }

    return $hours >= (float) ($hoursFallback ?? 11.0) ? 'Valid' : 'Invalid';
  }

  /**
   * Persistable Valid Day for rider_activities.delivery_rating: Yes | No | -
   */
  public static function deliveryRatingValue(?self $customer, float $hours, float $orders, ?float $hoursFallback = 11.0): string
  {
    return match (self::validDayLabel($customer, $hours, $orders, $hoursFallback)) {
      'Valid' => 'Yes',
      'Invalid' => 'No',
      default => '-',
    };
  }

  public function resolvedCustomerNoteLabel(): string
  {
    $label = trim((string) ($this->customer_note_label ?? ''));

    return $label !== '' ? $label : self::DEFAULT_CUSTOMER_NOTE_LABEL;
  }

  public function resolvedTermsAndConditionsLabel(): string
  {
    $label = trim((string) ($this->terms_and_conditions_label ?? ''));

    return $label !== '' ? $label : self::DEFAULT_TERMS_AND_CONDITIONS_LABEL;
  }


  function account()
  {
    return $this->hasOne(Accounts::class, 'id', 'account_id');
  }

  function transactions()
  {
    return $this->hasMany(Transactions::class, 'account_id', 'account_id');
  }

  public static function dropdown()
  {
    $query = self::select('id', 'name')->pluck('name', 'id')->prepend('Select', '');
    return $query;
  }

  public function scopeActive($query)
  {
    return $query->where('status', 1);
  }

  public function invoices()
  {
    return $this->hasMany(CustomerInvoices::class, 'customer_id', 'id');
  }

  public function branch()
  {
      return $this->belongsTo(Branch::class, 'branch_id' , 'id');
  }

  public function getBranchNameAttribute()
  {
      $branch = $this->branch_id ? $this->branch->name .' ( '. $this->branch->code .' )' : 'All' ; 
      return $branch;
  }
}
