<?php

namespace App\Models;

use Eloquent as Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasApprovalWorkflow;
use App\Traits\LogsActivity;
use App\Traits\BranchScope;

use App\Traits\TracksUserAttribution;

/**
 * Class Vouchers
 * @package App\Models
 * @version January 23, 2024, 9:03 pm UTC
 *
 * @property string $trans_date
 * @property integer $trans_code
 * @property string $posting_date
 * @property string $billing_month
 * @property integer $payment_to
 * @property integer $payment_from
 * @property boolean $payment_type
 * @  boolean $voucher_type
 * @property string $reason
 * @property number $amount
 * @property string $remarks
 * @property integer $ref_id
 * @property integer $rider_id
 * @property integer $vendor_id
 * @property boolean $status
 */
class Vouchers extends BaseModel
{
  use HasFactory, LogsActivity, SoftDeletes, BranchScope, HasApprovalWorkflow, TracksUserAttribution;

  public $table = 'vouchers';

  const CREATED_AT = 'created_at';
  const UPDATED_AT = 'updated_at';




  public $fillable = [
    'company_id',
    'branch_id',
    'trans_date',
    'trans_code',
    'posting_date',
    'billing_month',
    'payment_to',
    'payment_from',
    'payment_type',
    'voucher_type',
    'Created_By',
    'invoice_voucher_type',
    'reason',
    'amount',
    'remarks',
    'reference_number',
    'ref_id',
    'rider_id',
    'invoice_id',
    'vendor_id',
    'toll_gate',
    'trip_date',
    'direction',
    'lease_company',
    'attach_file',
    'Updated_By',
    'status',
    'is_flagged',
    'flagged_by',
    'flagged_at',
    'flag_note',
    'unflagged_by',
    'unflagged_at',
    'unflag_note',
    'custom_field_values',
    'deleted_by'
  ];

  /**
   * The attributes that should be casted to native types.
   *
   * @var array
   */
  protected $casts = [
    'deleted_at' => 'datetime',
    'custom_field_values' => 'array',
    'is_flagged' => 'boolean',
    'flagged_at' => 'datetime',
    'unflagged_at' => 'datetime',
  ];

  protected $dates = ['deleted_at'];

  /**
   * Validation rules
   *
   * @var array
   */
  public static $rules = [
    'branch_id' => 'required|exists:branches,id',
    'trans_date' => 'nullable',
    'trans_code' => 'nullable',
    'posting_date' => 'nullable',
    'billing_month' => 'nullable',
    'payment_to' => 'nullable',
    'payment_from' => 'nullable',
    'payment_type' => 'nullable|numeric',
    'voucher_type' => 'nullable|numeric',
    'reason' => 'nullable|string|max:255',
    'amount' => 'nullable|numeric',
    'remarks' => 'nullable|string|max:255',
    'ref_id' => 'nullable',
    'rider_id' => 'nullable',
    'vendor_id' => 'nullable',
    'status' => 'nullable|numeric',
    'created_at' => 'nullable',
    'updated_at' => 'nullable'
  ];

  public function transactions()
  {
    return $this->hasMany(Transactions::class, 'trans_code', 'trans_code');
  }

  public function getFormattedIdAttribute()
  {
    $prefix = $this->voucher_type ?: 'V';
    $number = str_pad($this->id, 4, '0', STR_PAD_LEFT);
    return "{$prefix}-{$number}";
  }

  public function branch()
  {
    return $this->belongsTo(Branch::class,'branch_id', 'id');
  }

  public function salikPayments()
  {
    return $this->hasMany(salik::class, 'payment_voucher_id');
  }

  public function flaggedByUser()
  {
    return $this->belongsTo(User::class, 'flagged_by');
  }

  public function unflaggedByUser()
  {
    return $this->belongsTo(User::class, 'unflagged_by');
  }

  public function scopeFlagged($query)
  {
    return $query->where('is_flagged', true);
  }

  public function canUnflagBy(?User $user): bool
  {
    if (! $user) {
      return false;
    }

    if ($user->isAdmin()) {
      return true;
    }

    if ((int) $this->flagged_by === (int) $user->id) {
      return true;
    }

    // Full vouchers-module access (view + create + edit + delete).
    $hasView = user_can('vouchers_view', $user) || user_can('voucher_view', $user);
    $hasCreate = user_can('vouchers_create', $user) || user_can('voucher_create', $user);
    $hasEdit = user_can('vouchers_edit', $user) || user_can('voucher_edit', $user);
    $hasDelete = user_can('vouchers_delete', $user) || user_can('voucher_delete', $user);

    return $hasView && $hasCreate && $hasEdit && $hasDelete;
  }

    protected function attributionCreatedByColumn(): string
    {
        return 'Created_By';
    }

    protected function attributionUpdatedByColumn(): string
    {
        return 'Updated_By';
    }

}
