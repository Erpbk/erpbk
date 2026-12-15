<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiderLabourContract extends BaseModel
{
    use SoftDeletes;

    protected $table = 'rider_labour_contracts';

    protected $fillable = [
        'company_id',
        'rider_id',
        'expense_account_id',
        'contract_type',
        'work_permit_type',
        'work_style',
        'transaction_no',
        'job_offer_no',
        'contract_date',
        'profession',
        'work_locations',
        'working_hours',
        'probation_months',
        'annual_leave',
        'weekly_rest_days',
        'term_years',
        'start_date',
        'end_date',
        'notice_months',
        'renewal_text',
        'basic_salary',
        'housing_allowance',
        'transport_allowance',
        'total_salary',
        'noncompete_period',
        'noncompete_area',
        'training_cost',
        'refund_period_text',
        'employer_snapshot',
        'employee_snapshot',
        'mohre_pdf_file',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'contract_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'work_locations' => 'array',
        'weekly_rest_days' => 'array',
        'noncompete_area' => 'array',
        'employer_snapshot' => 'array',
        'employee_snapshot' => 'array',
        'basic_salary' => 'decimal:2',
        'housing_allowance' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'total_salary' => 'decimal:2',
        'training_cost' => 'decimal:2',
        'probation_months' => 'integer',
        'term_years' => 'integer',
        'notice_months' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(ExpenseAccount::class, 'expense_account_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
