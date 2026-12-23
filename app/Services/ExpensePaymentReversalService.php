<?php

namespace App\Services;

use App\Models\license_expenses;
use App\Models\license_installment_plan;
use App\Models\Transactions;
use App\Models\visa_expenses;
use App\Models\Vouchers;
use Illuminate\Database\Eloquent\Model;

/**
 * Reverse a posted visa (LV) or license (LE) expense payment voucher.
 * Installment LE vouchers are left alone.
 */
class ExpensePaymentReversalService
{
    public static function isExpensePaymentVoucher(?Vouchers $voucher): bool
    {
        if (! $voucher) {
            return false;
        }

        $type = (string) ($voucher->voucher_type ?? '');
        if ($type === 'LV') {
            return true;
        }

        if ($type !== 'LE') {
            return false;
        }

        return (string) ($voucher->reason ?? '') !== license_installment_plan::VOUCHER_REASON;
    }

    /**
     * Keep the expense row and mark it unpaid after its LV/LE voucher is deleted.
     */
    public static function unpayLinkedExpense(Vouchers $voucher): bool
    {
        if (! static::isExpensePaymentVoucher($voucher)) {
            return false;
        }

        $expense = static::linkedExpense($voucher, false);
        if (! $expense || ! DeleteRequestService::isPaidExpense($expense)) {
            return false;
        }

        DeleteRequestService::unpayExpenseInPlace($expense, static::referenceType($voucher));

        return true;
    }

    /**
     * Restore is allowed only when the linked expense still exists, is unpaid, and has no other live payment voucher.
     */
    public static function assertCanRestore(Vouchers $voucher): void
    {
        if (! static::isExpensePaymentVoucher($voucher)) {
            return;
        }

        $expense = static::linkedExpense($voucher, true);
        $label = static::expenseLabel($voucher);

        if (! $expense) {
            throw new \RuntimeException(
                "This {$label} payment cannot be restored because the linked expense no longer exists."
            );
        }

        if (method_exists($expense, 'trashed') && $expense->trashed()) {
            throw new \RuntimeException(
                "This {$label} payment cannot be restored because the linked expense is in the Recycle Bin. Restore the expense instead."
            );
        }

        if (DeleteRequestService::isPaidExpense($expense) || static::livePaymentVoucherExists($voucher, $expense)) {
            throw new \RuntimeException(
                "This {$label} payment cannot be restored because the linked expense is already paid or linked to another voucher."
            );
        }
    }

    /**
     * After the LV/LE voucher and its transactions are restored, mark the expense paid again.
     */
    public static function completeRestore(Vouchers $voucher): void
    {
        if (! static::isExpensePaymentVoucher($voucher)) {
            return;
        }

        static::assertCanRestore($voucher);

        $expense = static::linkedExpense($voucher, false);
        if (! $expense) {
            return;
        }

        $expense->payment_status = 'paid';
        $expense->save();
    }

    protected static function linkedExpense(Vouchers $voucher, bool $withTrashed): ?Model
    {
        $modelClass = static::expenseModelClass($voucher);
        if (! $modelClass) {
            return null;
        }

        $query = $withTrashed ? $modelClass::withTrashed() : $modelClass::query();

        if (! empty($voucher->ref_id)) {
            $expense = (clone $query)->find($voucher->ref_id);
            if ($expense) {
                return $expense;
            }
        }

        $referenceId = Transactions::withTrashed()
            ->withoutGlobalScope('branch')
            ->where('trans_code', $voucher->trans_code)
            ->where('reference_type', static::referenceType($voucher))
            ->whereNotNull('reference_id')
            ->value('reference_id');

        if (! $referenceId) {
            return null;
        }

        return (clone $query)->find($referenceId);
    }

    protected static function livePaymentVoucherExists(Vouchers $voucher, Model $expense): bool
    {
        $query = Vouchers::query()
            ->where('voucher_type', $voucher->voucher_type)
            ->where('ref_id', $expense->id)
            ->where('id', '!=', $voucher->id);

        if (($voucher->voucher_type ?? '') === 'LE') {
            $query->where(function ($inner) {
                $inner->whereNull('reason')
                    ->orWhere('reason', '!=', license_installment_plan::VOUCHER_REASON);
            });
        }

        return $query->exists();
    }

    /**
     * @return class-string<Model>|null
     */
    protected static function expenseModelClass(Vouchers $voucher): ?string
    {
        return match ((string) ($voucher->voucher_type ?? '')) {
            'LV' => visa_expenses::class,
            'LE' => license_expenses::class,
            default => null,
        };
    }

    protected static function referenceType(Vouchers $voucher): string
    {
        return (string) ($voucher->voucher_type ?? '') === 'LE' ? 'LE' : 'LV';
    }

    protected static function expenseLabel(Vouchers $voucher): string
    {
        return (string) ($voucher->voucher_type ?? '') === 'LE' ? 'license expense' : 'visa expense';
    }
}
