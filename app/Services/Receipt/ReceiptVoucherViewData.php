<?php

namespace App\Services\Receipt;

use App\Helpers\Account;
use App\Helpers\Common;
use App\Helpers\Currency;
use App\Models\CustomerInvoices;
use App\Models\LeasingCompanyBillingInvoice;
use App\Models\Receipt;
use App\Models\Transactions;
use App\Models\User;
use App\Services\Agreements\AgreementPdfBranding;
use App\Services\Voucher\VoucherSignatureResolver;
use App\Support\CompanyContext;
use Illuminate\Support\Collection;

class ReceiptVoucherViewData
{
    public function __construct(
        protected AgreementPdfBranding $branding,
        protected VoucherSignatureResolver $signatureResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Receipt $receipt): array
    {
        $receipt->loadMissing([
            'payerAccount',
            'payeeAccount',
            'bank.account',
            'voucher.transactions.account',
            'voucher.approvalEvents',
            'voucher.approvedByUser',
            'voucher.rejectedByUser',
        ]);

        $brand = $this->branding->forCompany(CompanyContext::id() ?? $receipt->company_id);
        $totalAmount = round((float) ($receipt->amount ?? 0), 2);
        $allocations = $this->allocationRows($receipt);
        $allocatedTotal = round($allocations->sum('payment'), 2);
        if ($allocatedTotal <= 0) {
            $allocatedTotal = $totalAmount;
            if ($allocations->isEmpty()) {
                $allocations = collect([[
                    'invoice_number' => $receipt->reference ?: '—',
                    'billing_month' => $receipt->billing_month ? Common::MonthFormat($receipt->billing_month) : '—',
                    'payment' => $totalAmount,
                ]]);
            }
        }

        $voucherId = $receipt->voucher_id ?: $receipt->id;
        $voucherType = $receipt->voucher->voucher_type ?? 'RV';
        $voucherNo = $voucherType . '-' . $voucherId;
        $payerName = $receipt->payerAccount->name ?? '—';
        $payerCode = $receipt->payerAccount->account_code ?? '—';
        $receivingAccount = $this->receivingAccountLabel($receipt);

        return [
            // Reuse payment voucher document body (expects $payment for voucher relation).
            'payment' => $receipt,
            'receipt' => $receipt,
            'settings' => [
                'show_internal_notes' => false,
                'show_signature' => true,
                'title' => 'Receipt Voucher',
                'payer_signature_label' => 'Received By',
                'rider_signature_label' => 'Authorized By',
            ],
            'brand' => $brand,
            'documentTitle' => 'Receipt Voucher',
            'companyName' => $brand['name'] ?? ($brand['company_name'] ?? '—'),
            'logoSrc' => $brand['logo_src'] ?? ($brand['logo_url'] ?? null),
            'voucherNo' => $voucherNo,
            'referenceNo' => $receipt->reference ?: $voucherNo,
            'paymentDate' => $receipt->date_of_receipt
                ? Common::DateFormat($receipt->date_of_receipt)
                : '—',
            'payeeName' => $payerName,
            'riderCode' => $payerCode,
            'billingMonth' => $receipt->billing_month
                ? Common::MonthFormat($receipt->billing_month)
                : '—',
            'paidBy' => $receivingAccount,
            'createdBy' => $this->userName($receipt->created_by) ?: '—',
            'paymentMode' => $receipt->amount_type ?: '—',
            'paymentType' => 'Receipt',
            'paymentAmount' => $totalAmount,
            'bankCharges' => 0,
            'totalPayment' => $totalAmount,
            'allocatedTotal' => $allocatedTotal,
            'difference' => round($totalAmount - $allocatedTotal, 2),
            'currencyCode' => Currency::code(),
            'narration' => trim((string) ($receipt->description ?? '')) ?: '—',
            'internalNotes' => '',
            'allocations' => $allocations,
            'postedTransactions' => $this->postedTransactions($receipt),
            'amountInWords' => $this->amountInWords($totalAmount),
            'attachmentUrl' => $receipt->attachment
                ? url('storage/vouchers/' . ltrim((string) $receipt->attachment, '/'))
                : null,
            'attachmentName' => $receipt->attachment ? basename((string) $receipt->attachment) : null,
            'formatMoney' => static fn (float $amount) => Currency::format($amount),
            'voucherTypeCode' => $voucherType,
            'partyCardTitle' => 'Received From',
            'detailCardTitle' => 'Receipt Detail',
            'modeLabel' => 'Receipt Mode',
            'typeLabel' => 'Receipt Type',
            'paidByLabel' => 'Received In',
            'totalPaidLabel' => 'Total Received Amount',
            'signatureSlots' => $this->signatureResolver->slotsFor(
                $voucherType,
                CompanyContext::id() ?? $receipt->company_id,
                VoucherSignatureResolver::MODULE_VOUCHERS,
                VoucherSignatureResolver::DOC_KIND_VOUCHER
            ),
        ];
    }

    private function receivingAccountLabel(Receipt $receipt): string
    {
        $bank = $receipt->bank;
        $account = $bank?->account ?? $receipt->payeeAccount;
        if (! $account) {
            return $bank?->name ?: '—';
        }

        $code = trim((string) ($account->account_code ?? ''));
        $name = trim((string) ($account->name ?? ''));

        return trim(($code !== '' ? $code . ' - ' : '') . ($name !== '' ? $name : ($bank?->name ?: '—')));
    }

    /**
     * @return Collection<int, array{invoice_number: string, billing_month: string, payment: float}>
     */
    private function allocationRows(Receipt $receipt): Collection
    {
        $reference = trim((string) ($receipt->reference ?? ''));
        if ($reference === '') {
            return collect();
        }

        $tokens = preg_split('/\s+/', $reference) ?: [];
        $rows = collect();

        foreach ($tokens as $token) {
            $token = trim((string) $token);
            if ($token === '') {
                continue;
            }

            if (str_contains($token, 'CI-')) {
                $invoice = CustomerInvoices::query()
                    ->where('invoice_number', $token)
                    ->orWhere('id', CustomerInvoices::getIdFromInvoiceNumber($token) ?: 0)
                    ->first();
                if ($invoice) {
                    $amount = (float) (data_get($invoice->partial_paid_amount, (string) $receipt->id)
                        ?? data_get($invoice->partial_paid_amount, $receipt->id)
                        ?? 0);
                    $rows->push([
                        'invoice_number' => $invoice->invoice_number ?: $token,
                        'billing_month' => $invoice->billing_month ? Common::MonthFormat($invoice->billing_month) : '—',
                        'payment' => $amount > 0 ? $amount : (float) ($invoice->balance ?? 0),
                    ]);
                } else {
                    $rows->push([
                        'invoice_number' => $token,
                        'billing_month' => '—',
                        'payment' => 0.0,
                    ]);
                }
                continue;
            }

            if (str_contains($token, 'LBI-')) {
                $invoice = LeasingCompanyBillingInvoice::query()
                    ->where('invoice_number', $token)
                    ->first();
                if ($invoice) {
                    $amount = (float) (data_get($invoice->partial_paid_amount, (string) $receipt->id)
                        ?? data_get($invoice->partial_paid_amount, $receipt->id)
                        ?? 0);
                    $rows->push([
                        'invoice_number' => $invoice->invoice_number ?: $token,
                        'billing_month' => $invoice->billing_month ? Common::MonthFormat($invoice->billing_month) : '—',
                        'payment' => $amount > 0 ? $amount : (float) ($invoice->balance ?? 0),
                    ]);
                } else {
                    $rows->push([
                        'invoice_number' => $token,
                        'billing_month' => '—',
                        'payment' => 0.0,
                    ]);
                }
            }
        }

        return $rows->values();
    }

    /**
     * @return Collection<int, Transactions>
     */
    private function postedTransactions(Receipt $receipt): Collection
    {
        $receipt->loadMissing(['voucher.transactions.account']);

        $viaVoucher = $receipt->voucher?->transactions;
        if ($viaVoucher && $viaVoucher->isNotEmpty()) {
            return $viaVoucher->values();
        }

        $transCode = $receipt->voucher?->trans_code;
        if ($transCode) {
            $byCode = Transactions::with('account')
                ->where('trans_code', $transCode)
                ->orderBy('id')
                ->get();
            if ($byCode->isNotEmpty()) {
                return $byCode;
            }
        }

        return Transactions::with('account')
            ->where('reference_type', 'RV')
            ->where('reference_id', $receipt->id)
            ->orderBy('id')
            ->get();
    }

    private function amountInWords(float $amount): string
    {
        $normalized = number_format(abs($amount), 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '00');

        $wholeWords = Account::convertNumberToWord($whole);
        if (! is_string($wholeWords) || $wholeWords === '') {
            return '—';
        }

        $text = ucwords(strtolower($wholeWords));
        $fractionInt = (int) $fraction;
        if ($fractionInt > 0) {
            $fracWords = Account::convertNumberToWord((string) $fractionInt);
            if (is_string($fracWords) && $fracWords !== '') {
                $text .= ' and ' . ucwords(strtolower($fracWords));
            }
        }

        return $text . ' Only';
    }

    private function userName(mixed $userId): ?string
    {
        if (! $userId) {
            return null;
        }

        $user = User::query()->find($userId);

        return $user?->name;
    }
}
