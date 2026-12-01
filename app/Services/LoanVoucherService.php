<?php

namespace App\Services;

use App\Helpers\Account;
use App\Models\Accounts;
use App\Models\Banks;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Transactions;
use App\Models\Vouchers;
use App\Support\CompanyQuery;
use Carbon\Carbon;
use App\Support\GlobalAccounts;
use Illuminate\Support\Facades\DB;

class LoanVoucherService
{
    public function __construct(
        protected TransactionService $transactionService
    ) {}

    public function disburse(Loan $loan, ?Carbon $disbursementDate = null): Vouchers
    {
        if ($loan->status !== Loan::STATUS_DRAFT) {
            throw new \RuntimeException('Only draft loans can be disbursed.');
        }

        $this->ensureLoanPayableAccount($loan);
        $loan->refresh();

        $receivingBank = Banks::findOrFail($loan->receiving_bank_id);
        if (! $receivingBank->account_id) {
            throw new \RuntimeException('Receiving bank has no linked GL account.');
        }

        $disbursementDate = $disbursementDate ?? Carbon::today();
        $principal = (float) $loan->principal_amount;
        $processingFee = (float) ($loan->processing_fee ?? 0);
        $disbursedAmount = round($principal - $processingFee, 2);

        $transCode = Account::trans_code();
        $billingMonth = $disbursementDate->copy()->startOfMonth()->format('Y-m-d');
        $interestParent = GlobalAccounts::account('LOAN_INTEREST_EXPENSE');

        $voucher = Vouchers::create([
            'trans_date' => $disbursementDate->format('Y-m-d'),
            'trans_code' => $transCode,
            'billing_month' => $billingMonth,
            'payment_type' => 1,
            'voucher_type' => 'BL',
            'remarks' => 'Bank loan disbursement — '.$loan->loan_number,
            'amount' => $principal,
            'reference_number' => $loan->loan_number,
            'Created_By' => auth()->id(),
            'ref_id' => $loan->id,
            'branch_id' => $loan->branch_id,
        ]);

        $narration = 'Loan disbursement '.$loan->loan_number;

        $this->transactionService->recordTransaction([
            'account_id' => $receivingBank->account_id,
            'reference_id' => $loan->id,
            'reference_type' => 'BL',
            'trans_code' => $transCode,
            'trans_date' => $disbursementDate->format('Y-m-d'),
            'narration' => $narration,
            'debit' => $disbursedAmount,
            'branch_id' => $loan->branch_id,
            'billing_month' => $billingMonth,
        ], true);

        $this->transactionService->recordTransaction([
            'account_id' => $loan->account_id,
            'reference_id' => $loan->id,
            'reference_type' => 'BL',
            'trans_code' => $transCode,
            'trans_date' => $disbursementDate->format('Y-m-d'),
            'narration' => $narration,
            'credit' => $principal,
            'branch_id' => $loan->branch_id,
            'billing_month' => $billingMonth,
        ], true);

        if ($processingFee > 0) {
            $this->transactionService->recordTransaction([
                'account_id' => $interestParent->id,
                'reference_id' => $loan->id,
                'reference_type' => 'BL',
                'trans_code' => $transCode,
                'trans_date' => $disbursementDate->format('Y-m-d'),
                'narration' => 'Loan processing fee — '.$loan->loan_number,
                'debit' => $processingFee,
                'branch_id' => $loan->branch_id,
                'billing_month' => $billingMonth,
            ], true);
        }

        $this->updateLedgerEntry($loan->account_id, $billingMonth, 0, $principal, $loan->branch_id);

        $loan->disbursed_amount = $disbursedAmount;
        $loan->disbursement_date = $disbursementDate->format('Y-m-d');
        $loan->outstanding_principal = $principal;
        $loan->status = Loan::STATUS_ACTIVE;
        $loan->save();

        return $voucher;
    }

    /**
     * Create the loan payable COA sub-account on first disbursement.
     */
    public function ensureLoanPayableAccount(Loan $loan): Accounts
    {
        if ($loan->account_id) {
            $existing = Accounts::find($loan->account_id);
            if ($existing) {
                return $existing;
            }
        }

        $parentAccount = GlobalAccounts::account('LOANS_PAYABLE_PARENT_NAME');
        $lenderName = trim((string) ($loan->bank_name ?? '')) ?: 'Bank';

        $account = new Accounts;
        $account->account_code = 'LN'.str_pad($loan->id, 4, '0', STR_PAD_LEFT);
        $account->account_type = 'Liability';
        $account->name = $lenderName.' — '.$loan->loan_number;
        $account->parent_id = $parentAccount->id;
        $account->ref_name = 'Loan';
        $account->ref_id = $loan->id;
        $account->status = 1;
        $account->branch_id = $loan->branch_id;
        $account->is_locked = true;
        $account->save();

        $loan->account_id = $account->id;
        $loan->save();

        return $account;
    }

    public function repayInstallment(
        LoanInstallment $installment,
        ?int $payingBankId = null,
        ?Carbon $paymentDate = null,
        ?string $narration = null,
        ?float $principal = null,
        ?float $interest = null,
        ?float $total = null,
        ?string $loanPayableNarration = null,
        ?string $interestNarration = null,
        ?string $bankNarration = null,
        ?float $lateCharges = null,
        ?string $lateChargesNarration = null
    ): Vouchers {
        $loan = $installment->loan;
        if (! $loan || $loan->status !== Loan::STATUS_ACTIVE) {
            throw new \RuntimeException('Loan is not active.');
        }

        if ($installment->status === LoanInstallment::STATUS_PAID) {
            throw new \RuntimeException('Installment is already paid.');
        }

        $payingBankId = $payingBankId ?? $loan->paying_bank_id ?? $loan->receiving_bank_id;
        $payingBank = Banks::findOrFail($payingBankId);
        if (! $payingBank->account_id) {
            throw new \RuntimeException('Paying bank has no linked GL account.');
        }

        $paymentDate = $paymentDate ?? Carbon::today();
        $remainingPrincipal = $installment->remainingPrincipal();
        $remainingInterest = $installment->remainingInterest();
        $principal = round($principal ?? $remainingPrincipal, 2);
        $interest = round($interest ?? $remainingInterest, 2);
        $lateCharges = round($lateCharges ?? (float) ($installment->late_payment_charges ?? 0), 2);
        $emiTotal = round($principal + $interest, 2);
        $total = round($total ?? ($emiTotal + $lateCharges), 2);

        if ($lateCharges < 0) {
            throw new \RuntimeException('Late payment charges cannot be negative.');
        }

        if ($principal < 0 || $interest < 0) {
            throw new \RuntimeException('Payment amounts cannot be negative.');
        }

        if ($principal - $remainingPrincipal > 0.01 || $interest - $remainingInterest > 0.01) {
            throw new \RuntimeException('Payment exceeds remaining principal/interest for this installment.');
        }

        if ($emiTotal <= 0 && $lateCharges <= 0) {
            throw new \RuntimeException('Enter a payment amount.');
        }

        if (abs($total - ($emiTotal + $lateCharges)) > 0.01) {
            throw new \RuntimeException('Total amount must equal principal plus interest plus late payment charges.');
        }

        $defaultNarration = $narration ?? ('Loan EMI #'.$installment->installment_no.' — '.$loan->loan_number);
        $loanPayableNarration = $loanPayableNarration ?: $defaultNarration;
        $interestNarration = $interestNarration ?: $defaultNarration;
        $bankNarration = $bankNarration ?: $defaultNarration;
        $lateChargesNarration = $lateChargesNarration ?: ('Late payment charges — '.$defaultNarration);
        $interestParent = GlobalAccounts::account('LOAN_INTEREST_EXPENSE');
        $lateChargesAccount = $lateCharges > 0
            ? GlobalAccounts::account('LATE_LOAN_PAYMENT_CHARGES')
            : null;

        $transCode = Account::trans_code();
        $billingMonth = $paymentDate->copy()->startOfMonth()->format('Y-m-d');

        $voucher = Vouchers::create([
            'trans_date' => $paymentDate->format('Y-m-d'),
            'trans_code' => $transCode,
            'billing_month' => $billingMonth,
            'payment_type' => 1,
            'voucher_type' => 'BL',
            'remarks' => $defaultNarration,
            'amount' => $total,
            'reference_number' => $loan->loan_number,
            'Created_By' => auth()->id(),
            'ref_id' => $installment->id,
            'branch_id' => $loan->branch_id,
        ]);

        $this->transactionService->recordTransaction([
            'account_id' => $loan->account_id,
            'reference_id' => $installment->id,
            'reference_type' => 'BL',
            'trans_code' => $transCode,
            'trans_date' => $paymentDate->format('Y-m-d'),
            'narration' => $loanPayableNarration,
            'debit' => $principal,
            'branch_id' => $loan->branch_id,
            'billing_month' => $billingMonth,
        ], true);

        if ($interest > 0) {
            $this->transactionService->recordTransaction([
                'account_id' => $interestParent->id,
                'reference_id' => $installment->id,
                'reference_type' => 'BL',
                'trans_code' => $transCode,
                'trans_date' => $paymentDate->format('Y-m-d'),
                'narration' => $interestNarration,
                'debit' => $interest,
                'branch_id' => $loan->branch_id,
                'billing_month' => $billingMonth,
            ], true);
        }

        if ($lateCharges > 0 && $lateChargesAccount) {
            $this->transactionService->recordTransaction([
                'account_id' => $lateChargesAccount->id,
                'reference_id' => $installment->id,
                'reference_type' => 'BL',
                'trans_code' => $transCode,
                'trans_date' => $paymentDate->format('Y-m-d'),
                'narration' => $lateChargesNarration,
                'debit' => $lateCharges,
                'branch_id' => $loan->branch_id,
                'billing_month' => $billingMonth,
            ], true);
        }

        $this->transactionService->recordTransaction([
            'account_id' => $payingBank->account_id,
            'reference_id' => $installment->id,
            'reference_type' => 'BL',
            'trans_code' => $transCode,
            'trans_date' => $paymentDate->format('Y-m-d'),
            'narration' => $bankNarration,
            'credit' => $total,
            'branch_id' => $loan->branch_id,
            'billing_month' => $billingMonth,
        ], true);

        $this->updateLedgerEntry($loan->account_id, $billingMonth, $principal, 0, $loan->branch_id);

        $paidPrincipal = round((float) ($installment->paid_principal ?? 0) + $principal, 2);
        $paidInterest = round((float) ($installment->paid_interest ?? 0) + $interest, 2);
        $paidAmount = round((float) ($installment->paid_amount ?? 0) + $total, 2);

        $installment->paid_principal = $paidPrincipal;
        $installment->paid_interest = $paidInterest;
        $installment->paid_amount = $paidAmount;
        $installment->late_payment_charges = round((float) ($installment->late_payment_charges ?? 0) + $lateCharges, 2);
        $installment->paid_date = $paymentDate->format('Y-m-d');
        $installment->voucher_id = $voucher->id;

        $remainingAfter = max(
            0,
            round(
                ((float) $installment->principal_amount - $paidPrincipal)
                + ((float) $installment->interest_amount - $paidInterest),
                2
            )
        );
        $installment->status = $remainingAfter <= 0.004
            ? LoanInstallment::STATUS_PAID
            : LoanInstallment::STATUS_PARTIAL;
        $installment->save();

        $loan->outstanding_principal = max(0, round((float) $loan->outstanding_principal - $principal, 2));
        if ($loan->outstanding_principal <= 0 && ! $loan->pendingInstallments()->exists()) {
            $loan->status = Loan::STATUS_CLOSED;
        }
        $loan->save();

        return $voucher;
    }

    /**
     * Break a BL installment payment voucher into principal / interest / late / bank lines.
     *
     * @return array{
     *   voucher: Vouchers,
     *   principal: float,
     *   interest: float,
     *   late_charges: float,
     *   total: float,
     *   paying_bank_id: int|null,
     *   loan_payable_narration: string,
     *   interest_narration: string,
     *   late_charges_narration: string,
     *   bank_narration: string,
     *   payment_date: string,
     *   default_narration: string
     * }
     */
    public function paymentBreakdown(Vouchers $voucher, LoanInstallment $installment): array
    {
        $loan = $installment->loan;
        if (! $loan || (int) $voucher->ref_id !== (int) $installment->id || $voucher->voucher_type !== 'BL') {
            throw new \RuntimeException('Payment does not belong to this installment.');
        }

        $interestAccountId = (int) (GlobalAccounts::account('LOAN_INTEREST_EXPENSE')?->id ?? 0);
        $lateAccountId = (int) (GlobalAccounts::account('LATE_LOAN_PAYMENT_CHARGES')?->id ?? 0);
        $loanAccountId = (int) $loan->account_id;

        $rows = Transactions::query()
            ->where('trans_code', $voucher->trans_code)
            ->where('reference_type', 'BL')
            ->where('reference_id', $installment->id)
            ->orderBy('id')
            ->get();

        $principal = 0.0;
        $interest = 0.0;
        $lateCharges = 0.0;
        $total = 0.0;
        $payingBankId = null;
        $loanPayableNarration = (string) ($voucher->remarks ?? '');
        $interestNarration = $loanPayableNarration;
        $lateChargesNarration = $loanPayableNarration;
        $bankNarration = $loanPayableNarration;

        foreach ($rows as $row) {
            $accountId = (int) $row->account_id;
            $debit = round((float) $row->debit, 2);
            $credit = round((float) $row->credit, 2);

            if ($debit > 0 && $accountId === $loanAccountId) {
                $principal = $debit;
                $loanPayableNarration = (string) ($row->narration ?: $loanPayableNarration);
            } elseif ($debit > 0 && $interestAccountId && $accountId === $interestAccountId) {
                $interest = $debit;
                $interestNarration = (string) ($row->narration ?: $interestNarration);
            } elseif ($debit > 0 && $lateAccountId && $accountId === $lateAccountId) {
                $lateCharges = $debit;
                $lateChargesNarration = (string) ($row->narration ?: $lateChargesNarration);
            } elseif ($credit > 0) {
                $total = $credit;
                $bankNarration = (string) ($row->narration ?: $bankNarration);
                $payingBankId = Banks::query()->where('account_id', $accountId)->value('id');
                $payingBankId = $payingBankId ? (int) $payingBankId : null;
            }
        }

        if ($total <= 0) {
            $total = round($principal + $interest + $lateCharges, 2);
        }

        return [
            'voucher' => $voucher,
            'principal' => $principal,
            'interest' => $interest,
            'late_charges' => $lateCharges,
            'total' => $total,
            'paying_bank_id' => $payingBankId,
            'loan_payable_narration' => $loanPayableNarration,
            'interest_narration' => $interestNarration,
            'late_charges_narration' => $lateChargesNarration,
            'bank_narration' => $bankNarration,
            'payment_date' => Carbon::parse($voucher->trans_date)->format('Y-m-d'),
            'default_narration' => (string) ($voucher->remarks ?: $loanPayableNarration),
        ];
    }

    public function updateInstallmentPayment(
        LoanInstallment $installment,
        Vouchers $voucher,
        ?int $payingBankId = null,
        ?Carbon $paymentDate = null,
        ?string $narration = null,
        ?float $principal = null,
        ?float $interest = null,
        ?float $total = null,
        ?string $loanPayableNarration = null,
        ?string $interestNarration = null,
        ?string $bankNarration = null,
        ?float $lateCharges = null,
        ?string $lateChargesNarration = null
    ): Vouchers {
        $loan = $installment->loan;
        if (! $loan || ! in_array($loan->status, [Loan::STATUS_ACTIVE, Loan::STATUS_CLOSED], true)) {
            throw new \RuntimeException('Loan is not editable for payments.');
        }

        $old = $this->paymentBreakdown($voucher, $installment);

        $payingBankId = $payingBankId ?? $old['paying_bank_id'] ?? $loan->paying_bank_id ?? $loan->receiving_bank_id;
        $payingBank = Banks::findOrFail($payingBankId);
        if (! $payingBank->account_id) {
            throw new \RuntimeException('Paying bank has no linked GL account.');
        }

        $paymentDate = $paymentDate ?? Carbon::parse($old['payment_date']);
        $principal = round($principal ?? $old['principal'], 2);
        $interest = round($interest ?? $old['interest'], 2);
        $lateCharges = round($lateCharges ?? $old['late_charges'], 2);
        $emiTotal = round($principal + $interest, 2);
        $total = round($total ?? ($emiTotal + $lateCharges), 2);

        if ($principal < 0 || $interest < 0 || $lateCharges < 0) {
            throw new \RuntimeException('Payment amounts cannot be negative.');
        }
        if ($emiTotal <= 0 && $lateCharges <= 0) {
            throw new \RuntimeException('Enter a payment amount.');
        }
        if (abs($total - ($emiTotal + $lateCharges)) > 0.01) {
            throw new \RuntimeException('Total amount must equal principal plus interest plus late payment charges.');
        }

        // Cap against remaining + this payment's old amounts (so edit can keep/reduce/reallocate).
        $maxPrincipal = round($installment->remainingPrincipal() + $old['principal'], 2);
        $maxInterest = round($installment->remainingInterest() + $old['interest'], 2);
        if ($principal - $maxPrincipal > 0.01 || $interest - $maxInterest > 0.01) {
            throw new \RuntimeException('Payment exceeds remaining principal/interest for this installment.');
        }

        $defaultNarration = $narration ?? ($old['default_narration'] ?: ('Loan EMI #'.$installment->installment_no.' — '.$loan->loan_number));
        $loanPayableNarration = $loanPayableNarration ?: $defaultNarration;
        $interestNarration = $interestNarration ?: $defaultNarration;
        $bankNarration = $bankNarration ?: $defaultNarration;
        $lateChargesNarration = $lateChargesNarration ?: ('Late payment charges — '.$defaultNarration);
        $interestParent = GlobalAccounts::account('LOAN_INTEREST_EXPENSE');
        $lateChargesAccount = $lateCharges > 0
            ? GlobalAccounts::account('LATE_LOAN_PAYMENT_CHARGES')
            : null;

        $billingMonth = $paymentDate->copy()->startOfMonth()->format('Y-m-d');
        $transCode = $voucher->trans_code;

        return DB::transaction(function () use (
            $installment,
            $loan,
            $voucher,
            $old,
            $payingBank,
            $paymentDate,
            $principal,
            $interest,
            $lateCharges,
            $total,
            $defaultNarration,
            $loanPayableNarration,
            $interestNarration,
            $bankNarration,
            $lateChargesNarration,
            $interestParent,
            $lateChargesAccount,
            $billingMonth,
            $transCode
        ) {
            // Roll back installment / loan counters from the old payment.
            $installment->paid_principal = max(0, round((float) ($installment->paid_principal ?? 0) - $old['principal'], 2));
            $installment->paid_interest = max(0, round((float) ($installment->paid_interest ?? 0) - $old['interest'], 2));
            $installment->paid_amount = max(0, round((float) ($installment->paid_amount ?? 0) - $old['total'], 2));
            $installment->late_payment_charges = max(0, round((float) ($installment->late_payment_charges ?? 0) - $old['late_charges'], 2));
            $loan->outstanding_principal = round((float) $loan->outstanding_principal + $old['principal'], 2);

            $this->transactionService->deleteTransaction($transCode);

            $voucher->trans_date = $paymentDate->format('Y-m-d');
            $voucher->billing_month = $billingMonth;
            $voucher->remarks = $defaultNarration;
            $voucher->amount = $total;
            $voucher->reference_number = $loan->loan_number;
            $voucher->branch_id = $loan->branch_id;
            $voucher->save();

            $this->transactionService->recordTransaction([
                'account_id' => $loan->account_id,
                'reference_id' => $installment->id,
                'reference_type' => 'BL',
                'trans_code' => $transCode,
                'trans_date' => $paymentDate->format('Y-m-d'),
                'narration' => $loanPayableNarration,
                'debit' => $principal,
                'branch_id' => $loan->branch_id,
                'billing_month' => $billingMonth,
            ], true);

            if ($interest > 0) {
                $this->transactionService->recordTransaction([
                    'account_id' => $interestParent->id,
                    'reference_id' => $installment->id,
                    'reference_type' => 'BL',
                    'trans_code' => $transCode,
                    'trans_date' => $paymentDate->format('Y-m-d'),
                    'narration' => $interestNarration,
                    'debit' => $interest,
                    'branch_id' => $loan->branch_id,
                    'billing_month' => $billingMonth,
                ], true);
            }

            if ($lateCharges > 0 && $lateChargesAccount) {
                $this->transactionService->recordTransaction([
                    'account_id' => $lateChargesAccount->id,
                    'reference_id' => $installment->id,
                    'reference_type' => 'BL',
                    'trans_code' => $transCode,
                    'trans_date' => $paymentDate->format('Y-m-d'),
                    'narration' => $lateChargesNarration,
                    'debit' => $lateCharges,
                    'branch_id' => $loan->branch_id,
                    'billing_month' => $billingMonth,
                ], true);
            }

            $this->transactionService->recordTransaction([
                'account_id' => $payingBank->account_id,
                'reference_id' => $installment->id,
                'reference_type' => 'BL',
                'trans_code' => $transCode,
                'trans_date' => $paymentDate->format('Y-m-d'),
                'narration' => $bankNarration,
                'credit' => $total,
                'branch_id' => $loan->branch_id,
                'billing_month' => $billingMonth,
            ], true);

            $principalDelta = round($principal - $old['principal'], 2);
            if (abs($principalDelta) > 0.004) {
                if ($principalDelta > 0) {
                    $this->updateLedgerEntry($loan->account_id, $billingMonth, $principalDelta, 0, $loan->branch_id);
                } else {
                    $this->updateLedgerEntry($loan->account_id, $billingMonth, 0, abs($principalDelta), $loan->branch_id);
                }
            }

            $paidPrincipal = round((float) ($installment->paid_principal ?? 0) + $principal, 2);
            $paidInterest = round((float) ($installment->paid_interest ?? 0) + $interest, 2);
            $paidAmount = round((float) ($installment->paid_amount ?? 0) + $total, 2);

            $installment->paid_principal = $paidPrincipal;
            $installment->paid_interest = $paidInterest;
            $installment->paid_amount = $paidAmount;
            $installment->late_payment_charges = round((float) ($installment->late_payment_charges ?? 0) + $lateCharges, 2);
            $installment->paid_date = $paymentDate->format('Y-m-d');
            $installment->voucher_id = $voucher->id;

            $remainingAfter = max(
                0,
                round(
                    ((float) $installment->principal_amount - $paidPrincipal)
                    + ((float) $installment->interest_amount - $paidInterest),
                    2
                )
            );
            if ($remainingAfter <= 0.004) {
                $installment->status = LoanInstallment::STATUS_PAID;
            } elseif ($paidAmount > 0.004) {
                $installment->status = LoanInstallment::STATUS_PARTIAL;
            } elseif ($installment->due_date && $installment->due_date->lt(now()->startOfDay())) {
                $installment->status = LoanInstallment::STATUS_OVERDUE;
            } else {
                $installment->status = LoanInstallment::STATUS_PENDING;
            }
            $installment->save();

            $loan->outstanding_principal = max(0, round((float) $loan->outstanding_principal - $principal, 2));
            if ($loan->outstanding_principal <= 0 && ! $loan->pendingInstallments()->exists()) {
                $loan->status = Loan::STATUS_CLOSED;
            } elseif ($loan->status === Loan::STATUS_CLOSED && $loan->outstanding_principal > 0.004) {
                $loan->status = Loan::STATUS_ACTIVE;
            }
            $loan->save();

            return $voucher->fresh();
        });
    }

    protected function updateLedgerEntry(
        int $accountId,
        string $billingMonth,
        float $debit,
        float $credit,
        ?int $branchId
    ): void {
        $lastLedger = CompanyQuery::table('ledger_entries')
            ->where('account_id', $accountId)
            ->orderByDesc('billing_month')
            ->first();

        $opening = $lastLedger ? (float) $lastLedger->closing_balance : 0.0;
        $closing = $opening + $debit - $credit;

        CompanyQuery::insert('ledger_entries', [
            'account_id' => $accountId,
            'billing_month' => $billingMonth,
            'opening_balance' => $opening,
            'debit_balance' => $debit,
            'credit_balance' => $credit,
            'closing_balance' => $closing,
            'branch_id' => $branchId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
