<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\BranchScope;

use App\Traits\TracksUserAttribution;

class Loan extends BaseModel
{
    use LogsActivity, SoftDeletes, BranchScope, TracksUserAttribution;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_DEFAULTED = 'defaulted';

    public const INTEREST_FLAT = 'flat';

    public const INTEREST_REDUCING = 'reducing_balance';

    public $table = 'loans';

    public $fillable = [
        'branch_id',
        'loan_number',
        'bank_name',
        'bank_id',
        'receiving_bank_id',
        'paying_bank_id',
        'account_id',
        'principal_amount',
        'disbursed_amount',
        'processing_fee',
        'interest_rate',
        'interest_calculation_method',
        'term_months',
        'repayment_frequency',
        'disbursement_date',
        'first_payment_date',
        'maturity_date',
        'status',
        'outstanding_principal',
        'emi_amount',
        'agreement_ref',
        'notes',
        'logo_path',
        'loan_account_no',
        'iban',
        'bank_branch_city',
        'relationship_manager',
        'rm_contact',
        'rm_email',
        'created_by',
        'deleted_by',
        'updated_by'
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'disbursed_amount' => 'decimal:2',
        'processing_fee' => 'decimal:2',
        'interest_rate' => 'decimal:4',
        'outstanding_principal' => 'decimal:2',
        'emi_amount' => 'decimal:2',
        'disbursement_date' => 'date',
        'first_payment_date' => 'date',
        'maturity_date' => 'date',
        'deleted_at' => 'datetime',
    ];

    public static array $rules = [
        'bank_name' => 'required|string|max:255',
        'bank_id' => 'nullable',
        'receiving_bank_id' => 'nullable|exists:banks,id',
        'paying_bank_id' => 'nullable|exists:banks,id',
        'principal_amount' => 'required|numeric|min:0.01',
        'processing_fee' => 'nullable|numeric|min:0',
        'interest_rate' => 'required|numeric|min:0',
        'interest_calculation_method' => 'required|in:flat,reducing_balance',
        'term_months' => 'required|integer|min:1|max:600',
        'first_payment_date' => 'required|date',
        'agreement_ref' => 'nullable|string|max:255',
        'notes' => 'nullable|string|max:65535',
        'logo_path' => 'nullable|string|max:255',
        'loan_account_no' => 'nullable|string|max:100',
        'iban' => 'nullable|string|max:64',
        'bank_branch_city' => 'nullable|string|max:120',
        'relationship_manager' => 'nullable|string|max:120',
        'rm_contact' => 'nullable|string|max:40',
        'rm_email' => 'nullable|email|max:120',
        'branch_id' => 'nullable|integer',
    ];

    /** Information-only save (bank account) — Plan tab can stay locked until these exist. */
    public static array $informationRules = [
        'bank_name' => 'required|string|max:255',
        'receiving_bank_id' => 'nullable|exists:banks,id',
        'paying_bank_id' => 'nullable|exists:banks,id',
        'branch_id' => 'nullable|integer',
        'loan_account_no' => 'nullable|string|max:100',
        'iban' => 'nullable|string|max:64',
        'bank_branch_city' => 'nullable|string|max:120',
        'relationship_manager' => 'nullable|string|max:120',
        'rm_contact' => 'nullable|string|max:40',
        'rm_email' => 'nullable|email|max:120',
        'notes' => 'nullable|string|max:65535',
    ];

    public function hasBankAccountSaved(): bool
    {
        return filled($this->bank_name) && (float) $this->principal_amount > 0;
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return url('storage/'.$this->logo_path);
    }

    public function statusChipClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'st-active',
            self::STATUS_CLOSED => 'st-closed',
            self::STATUS_DEFAULTED => 'st-defaulted',
            default => 'st-draft',
        };
    }

    public function getLmStatusBadgeAttribute(): string
    {
        $label = ucfirst((string) $this->status);
        $cls = match ($this->status) {
            self::STATUS_ACTIVE => 'ok',
            self::STATUS_CLOSED => 'muted',
            self::STATUS_DEFAULTED => 'bad',
            default => 'dr',
        };

        return '<span class="lm-badge '.$cls.'">'.$label.'</span>';
    }

    public function bank()
    {
        return $this->belongsTo(Banks::class, 'bank_id');
    }

    public function receivingBank()
    {
        return $this->belongsTo(Banks::class, 'receiving_bank_id');
    }

    public function payingBank()
    {
        return $this->belongsTo(Banks::class, 'paying_bank_id');
    }

    public function account()
    {
        return $this->hasOne(Accounts::class, 'id', 'account_id');
    }

    public function installments()
    {
        return $this->hasMany(LoanInstallment::class, 'loan_id')->orderBy('installment_no');
    }

    public function pendingInstallments()
    {
        return $this->hasMany(LoanInstallment::class, 'loan_id')
            ->whereIn('status', [LoanInstallment::STATUS_PENDING, LoanInstallment::STATUS_OVERDUE, LoanInstallment::STATUS_PARTIAL])
            ->orderBy('due_date');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => '<span class="badge bg-success">Active</span>',
            self::STATUS_CLOSED => '<span class="badge bg-secondary">Closed</span>',
            self::STATUS_DEFAULTED => '<span class="badge bg-danger">Defaulted</span>',
            default => '<span class="badge bg-warning">Draft</span>',
        };
    }

    public static function interestCalculationMethods(): array
    {
        return [
            self::INTEREST_REDUCING => 'Reducing Balance',
            self::INTEREST_FLAT => 'Flat Interest Rate',
        ];
    }

    public function getInterestCalculationMethodLabelAttribute(): string
    {
        return self::interestCalculationMethods()[$this->interest_calculation_method]
            ?? ucwords(str_replace('_', ' ', (string) $this->interest_calculation_method));
    }

    public function usesFlatInterest(): bool
    {
        return $this->interest_calculation_method === self::INTEREST_FLAT;
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT
            && ! $this->installments()->where('status', LoanInstallment::STATUS_PAID)->exists();
    }

    public static function generateLoanNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'LN-'.$year.'-';
        $last = static::withTrashed()
            ->where('loan_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('loan_number');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
