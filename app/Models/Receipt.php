<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use App\Traits\LogsActivity;
use App\Traits\BranchScope;
use App\Traits\TracksUserAttribution;
use Carbon\Carbon;

class Receipt extends BaseModel
{
    use LogsActivity, BranchScope, SoftDeletes, TracksUserAttribution;

    public $table = 'receipts';

    public $fillable = [
        'branch_id',
        'reference',
        'resource_links',
        'account_id',
        'bank_id',
        'payer_account_id',
        'amount',
        'amount_type',
        'voucher_id',
        'attachment',
        'date_of_receipt',
        'billing_month',
        'description',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'resource_links' => 'array',
        'deleted_at' => 'datetime',
    ];

    public static array $rules = [
        'reference' => 'nullable|string|max:255',
        'amount_type' => 'nullable|string|max:255',
        'account_id' => 'required|numeric|exists:accounts,id',
        'bank_id' => 'required|numeric|exists:banks,id',
        'payer_account_id'=> 'required|numeric',
        'amount' => 'required|numeric',
        'voucher_id'=> 'numeric',
        'date_of_receipt' => 'required|date',
        'billing_month' => 'required|date',
        'description' => 'nullable|string|max:255',
        'status' => 'nullable|numeric',
        'created_by' => 'nullable|string|max:255',
        'updated_by' => 'nullable|string|max:255',
    ];

    public function voucher(){
        return $this->hasOne(Vouchers::class,'id','voucher_id');
    }

    public function bank(){
        return $this->belongsTo(Banks::class,'bank_id','id');
    }

    public function payerAccount(){
        return $this->belongsTo(Accounts::class, 'payer_account_id', 'id');
    }

    public function payeeAccount(){
        return $this->belongsTo(Accounts::class, 'account_id', 'id');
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

    public function scopeApplyListFilters(Builder $query, Request $request): Builder
    {
        if ($request->filled('date_of_receipt')) {
            $query->whereDate('date_of_receipt', $request->input('date_of_receipt'));
        }

        if ($request->filled('billing_month')) {
            try {
                $rawMonth = (string) $request->input('billing_month');
                $billingMonth = Carbon::parse(strlen($rawMonth) === 7 ? $rawMonth . '-01' : $rawMonth);
                $query->whereYear('billing_month', $billingMonth->year)
                    ->whereMonth('billing_month', $billingMonth->month);
            } catch (\Throwable $e) {
                // ignore invalid month
            }
        }

        if ($request->filled('amount_type')) {
            $query->where('amount_type', $request->input('amount_type'));
        }

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->input('bank_id'));
        }

        if ($request->filled('reference')) {
            $query->where('reference', 'like', '%' . $request->input('reference') . '%');
        }

        if ($request->filled('voucher_id')) {
            $voucherId = trim((string) $request->input('voucher_id'));
            $numericId = preg_replace('/\D+/', '', $voucherId);
            $query->where(function ($q) use ($voucherId, $numericId) {
                $q->where('voucher_id', 'like', '%' . $voucherId . '%');
                if ($numericId !== '') {
                    $q->orWhere('voucher_id', $numericId);
                }
            });
        }

        if ($request->filled('quick_search')) {
            $search = trim((string) $request->input('quick_search'));
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%")
                    ->orWhere('amount_type', 'like', "%{$search}%")
                    ->orWhere('voucher_id', 'like', "%{$search}%")
                    ->orWhereHas('payerAccount', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('account_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('payeeAccount', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('account_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('bank.account', function ($aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('account_code', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }
}

