<?php

namespace App\Services\Rider;

use App\Helpers\Account;
use App\Models\Accounts;
use App\Models\Transactions;
use App\Models\VoucherType;
use App\Models\Vouchers;
use App\Support\GlobalAccounts;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RiderIncentiveVoucherService
{
    /**
     * Create an Incentive (INC) voucher: debit incentive account, credit rider account.
     *
     * @param  array{
     *     rider_account_id:int,
     *     amount:float|int|string,
     *     trans_date?:string|null,
     *     billing_month?:string|null,
     *     reference_number?:string|null,
     *     payment_type?:int|null,
     *     branch_id?:int|null,
     *     debit_narration?:string|null,
     *     credit_narration?:string|null,
     *     remarks?:string|null,
     *     custom_field_values?:array|null,
     *     attach_file?:string|null,
     *     incentive_account_id?:int|null,
     * }  $data
     * @return array{voucher: Vouchers, trans_code: int}
     */
    public function create(array $data): array
    {
        if (! VoucherType::isCodeAllowedForModule('INC', 'riders')) {
            throw new InvalidArgumentException(
                'Incentive voucher type (INC) is not assigned to the Riders module. Please assign it in Voucher Settings.'
            );
        }

        $riderAccountId = (int) ($data['rider_account_id'] ?? 0);
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $incentiveAccountId = (int) ($data['incentive_account_id'] ?? 0);
        if ($incentiveAccountId <= 0) {
            $incentiveAccountId = (int) GlobalAccounts::id('INCENTIVE_ACCOUNT');
        }

        if ($riderAccountId <= 0) {
            throw new InvalidArgumentException('Rider account ID is required.');
        }
        if ($incentiveAccountId <= 0) {
            throw new InvalidArgumentException('Incentive account is not configured.');
        }
        if ($amount < 0.01) {
            throw new InvalidArgumentException('Incentive amount must be greater than zero.');
        }

        $riderAccount = Accounts::find($riderAccountId);
        if (! $riderAccount) {
            throw new InvalidArgumentException('Rider account not found with ID: '.$riderAccountId);
        }

        $billingMonth = $this->normalizeBillingMonth($data['billing_month'] ?? null);
        $transDate = $data['trans_date'] ?? date('Y-m-d');
        $transCode = Account::trans_code();
        $branchId = isset($data['branch_id']) && $data['branch_id'] !== '' && $data['branch_id'] !== null
            ? (int) $data['branch_id']
            : null;
        $debitNarration = $data['debit_narration'] ?? 'Incentive Amount Received';
        $creditNarration = $data['credit_narration']
            ?? ('Incentive Amount Given to '.($riderAccount->name ?? 'Rider'));

        return DB::transaction(function () use (
            $data,
            $riderAccount,
            $riderAccountId,
            $incentiveAccountId,
            $amount,
            $billingMonth,
            $transDate,
            $transCode,
            $branchId,
            $debitNarration,
            $creditNarration
        ) {
            $voucherData = [
                'trans_date' => $transDate,
                'posting_date' => $transDate,
                'voucher_type' => 'INC',
                'payment_type' => $data['payment_type'] ?? 1,
                'payment_from' => GlobalAccounts::id('INCENTIVE_ACCOUNT'),
                'payment_to' => $riderAccountId,
                'billing_month' => $billingMonth,
                'amount' => $amount,
                'remarks' => $data['remarks'] ?? 'Incentive Amount to Rider',
                'ref_id' => $riderAccount->ref_id,
                'rider_id' => $riderAccount->ref_id,
                'trans_code' => $transCode,
                'Created_By' => auth()->id(),
                'status' => 1,
                'branch_id' => $branchId,
                'custom_field_values' => $data['custom_field_values'] ?? [],
                'attach_file' => $data['attach_file'] ?? null,
            ];

            if (! empty($data['reference_number'])) {
                $voucherData['reference_number'] = (string) $data['reference_number'];
            }

            $voucher = Vouchers::create($voucherData);

            // Debit incentive / counter account
            Transactions::create([
                'account_id' => $incentiveAccountId,
                'reference_id' => $voucher->id,
                'reference_type' => 'INC',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => $debitNarration,
                'branch_id' => $branchId,
                'debit' => $amount,
                'billing_month' => $billingMonth,
                'Created_By' => auth()->id(),
            ]);

            // Credit rider account
            Transactions::create([
                'account_id' => $riderAccountId,
                'reference_id' => $voucher->id,
                'reference_type' => 'INC',
                'trans_code' => $transCode,
                'trans_date' => $transDate,
                'narration' => $creditNarration,
                'credit' => $amount,
                'branch_id' => $branchId,
                'billing_month' => $billingMonth,
                'Created_By' => auth()->id(),
            ]);

            return [
                'voucher' => $voucher,
                'trans_code' => $transCode,
            ];
        });
    }

    public function normalizeBillingMonth($input): string
    {
        if (empty($input)) {
            return date('Y-m-01');
        }
        if (preg_match('/^\d{4}-\d{2}$/', (string) $input)) {
            return $input.'-01';
        }
        $ts = strtotime((string) $input);
        if ($ts !== false) {
            return date('Y-m-01', $ts);
        }

        return date('Y-m-01');
    }
}
