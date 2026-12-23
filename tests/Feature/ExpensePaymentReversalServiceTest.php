<?php

namespace Tests\Feature;

use App\Models\license_expenses;
use App\Models\license_installment_plan;
use App\Models\visa_expenses;
use App\Models\Vouchers;
use App\Services\ExpensePaymentReversalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExpensePaymentReversalServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('visa_expenses') || ! Schema::hasTable('vouchers')) {
            $this->markTestSkipped('Expense/voucher tables are not available.');
        }
    }

    public function test_deleting_lv_voucher_marks_linked_visa_expense_unpaid(): void
    {
        $expense = visa_expenses::create([
            'date' => '2026-12-01',
            'billing_month' => '2026-12-01',
            'amount' => 150,
            'payment_status' => 'paid',
            'detail' => 'LV reversal test',
        ]);

        $voucher = Vouchers::create([
            'voucher_type' => 'LV',
            'trans_code' => 991001,
            'ref_id' => $expense->id,
            'amount' => 150,
            'billing_month' => '2026-12-01',
            'trans_date' => '2026-12-01',
        ]);

        $this->assertTrue(ExpensePaymentReversalService::unpayLinkedExpense($voucher));
        $this->assertSame('unpaid', $expense->fresh()->payment_status);
    }

    public function test_restoring_lv_voucher_marks_linked_visa_expense_paid(): void
    {
        $expense = visa_expenses::create([
            'date' => '2026-12-01',
            'billing_month' => '2026-12-01',
            'amount' => 150,
            'payment_status' => 'unpaid',
            'detail' => 'LV restore test',
        ]);

        $voucher = Vouchers::create([
            'voucher_type' => 'LV',
            'trans_code' => 991002,
            'ref_id' => $expense->id,
            'amount' => 150,
            'billing_month' => '2026-12-01',
            'trans_date' => '2026-12-01',
        ]);

        ExpensePaymentReversalService::completeRestore($voucher);

        $this->assertSame('paid', $expense->fresh()->payment_status);
    }

    public function test_license_installment_voucher_does_not_unpay_license_expense(): void
    {
        if (! Schema::hasTable('license_expenses')) {
            $this->markTestSkipped('license_expenses table is not available.');
        }

        $expense = license_expenses::create([
            'date' => '2026-12-01',
            'billing_month' => '2026-12-01',
            'amount' => 200,
            'payment_status' => 'paid',
            'detail' => 'LE installment skip test',
        ]);

        $voucher = Vouchers::create([
            'voucher_type' => 'LE',
            'reason' => license_installment_plan::VOUCHER_REASON,
            'trans_code' => 991003,
            'ref_id' => $expense->id,
            'amount' => 200,
            'billing_month' => '2026-12-01',
            'trans_date' => '2026-12-01',
        ]);

        $this->assertFalse(ExpensePaymentReversalService::isExpensePaymentVoucher($voucher));
        $this->assertFalse(ExpensePaymentReversalService::unpayLinkedExpense($voucher));
        $this->assertSame('paid', $expense->fresh()->payment_status);
    }
}
