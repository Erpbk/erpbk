<?php

namespace App\Services\Cheque;

use App\Helpers\Account;
use App\Helpers\Common;
use App\Helpers\Currency;
use App\Models\Cheques;
use App\Services\Agreements\AgreementPdfBranding;
use App\Support\CompanyContext;
use Illuminate\Support\Collection;

class ChequeDocumentViewData
{
    public function __construct(
        protected AgreementPdfBranding $branding
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Cheques $cheque): array
    {
        $cheque->loadMissing(['payee', 'payer', 'bank', 'Created_by', 'Updated_by', 'chequeTopOption.category']);

        $brand = $this->branding->forCompany(CompanyContext::id());
        $settings = $this->companySettings();
        $amount = round((float) ($cheque->amount ?? 0), 2);
        $clearedAmount = round((float) ($cheque->cleared_amount ?? 0), 2);

        $typeKey = strtolower((string) ($cheque->type ?? ''));
        $typeLabel = $typeKey === 'payable' ? 'Payable' : ($typeKey === 'receiveable' || $typeKey === 'receivable' ? 'Receivable' : ucfirst((string) $cheque->type));
        $documentTitle = strtoupper($typeLabel).' CHEQUE';
        $moduleBadge = trim((string) (\App\Models\Settings::getMenuLabel('cheques') ?: 'Cheques')).' - '.$typeLabel;

        $payeeName = trim((string) ($cheque->payee->name ?? $cheque->payee_name ?? '')) ?: '—';
        $payerName = trim((string) ($cheque->payer->name ?? $cheque->payer_name ?? '')) ?: '—';
        $payeeAccount = $this->accountCode($cheque->payee, $cheque->payee_account);
        $payerAccount = $this->accountCode($cheque->payer, $cheque->payer_account);
        $bankName = trim((string) ($cheque->bank->name ?? $cheque->bank->title ?? '')) ?: '—';
        $bankAccountNo = trim((string) ($cheque->bank->account_no ?? ''));
        $bankLabel = $bankAccountNo !== '' && $bankName !== '—'
            ? $bankAccountNo.' - '.$bankName
            : $bankName;

        $issueDate = $cheque->issue_date ? Common::DateFormat($cheque->issue_date) : '—';
        $chequeDate = $cheque->cheque_date ? Common::DateFormat($cheque->cheque_date) : '—';
        $createdBy = trim((string) ($cheque->Created_by->name ?? '')) ?: '—';

        $narration = trim((string) ($cheque->description ?? ''));
        if ($narration === '') {
            $narration = trim((string) ($cheque->reference ?? ''));
        }

        $amountInWords = $this->amountInWords($amount);

        $clearHistory = collect($cheque->paymentReferenceEntries());
        $allocations = $this->allocationRows($cheque, $amount, $typeLabel);

        $attach = trim((string) ($cheque->attachment ?? ''));
        $attachmentUrl = $attach !== ''
            ? storage_url('vouchers/'.$attach)
            : null;

        $clearVouchers = $cheque->linkedClearVouchers();
        $paymentVouchers = $this->paymentVouchersForDisplay($cheque, $clearVouchers, $clearHistory);

        return [
            'cheque' => $cheque,
            'brand' => $brand,
            'settings' => $settings,
            'documentTitle' => $documentTitle,
            'moduleBadge' => $moduleBadge,
            'invoiceTitle' => $documentTitle,
            'invoiceSubtitle' => $moduleBadge,
            'invoiceNumber' => (string) ($cheque->cheque_number ?? '—'),
            'invoiceDateLabel' => $chequeDate !== '—' ? $chequeDate : $issueDate,
            'billingLabel' => (string) ($cheque->status ?? '—'),
            'companyName' => $brand['name'] ?? ($brand['company_name'] ?? ($settings['company_name'] ?? '—')),
            'logoSrc' => $brand['logo_src'] ?? ($brand['logo_url'] ?? null),
            'companyTrn' => (string) ($brand['trn'] ?? $brand['vat_number'] ?? ($settings['vat_number'] ?? '')),
            'companyPhone' => (string) ($brand['phone'] ?? ($settings['company_phone'] ?? '')),
            'companyEmail' => (string) ($brand['email'] ?? ($settings['company_email'] ?? '')),
            'companyAddress' => (string) ($brand['address'] ?? ($settings['company_address'] ?? '')),
            'chequeNo' => (string) ($cheque->cheque_number ?? '—'),
            'referenceNo' => trim((string) ($cheque->reference ?? '')) ?: '—',
            'issueDate' => $issueDate,
            'chequeDate' => $chequeDate,
            'status' => (string) ($cheque->status ?? '—'),
            'typeLabel' => $typeLabel,
            'payeeName' => $payeeName,
            'payeeAccount' => $payeeAccount,
            'payerName' => $payerName,
            'payerAccount' => $payerAccount,
            'bankLabel' => $bankLabel,
            'issuedBy' => trim((string) ($cheque->issued_by ?? '')) ?: '—',
            'createdBy' => $createdBy,
            'amount' => $amount,
            'clearedAmount' => $clearedAmount,
            'balanceAmount' => max(0, round($amount - $clearedAmount, 2)),
            'allocations' => $allocations,
            'narration' => $narration !== '' ? $narration : null,
            'amountInWords' => $amountInWords,
            'attachmentUrl' => $attachmentUrl,
            'attachmentName' => $attach !== '' ? basename($attach) : null,
            'clearVouchers' => $clearVouchers,
            'paymentVouchers' => $paymentVouchers,
            'clearHistory' => $clearHistory,
            'isSecurity' => (bool) ($cheque->is_security ?? false),
            'currency' => Currency::code(),
            'formatMoney' => static fn (float $n) => Currency::format($n),
            'isPdf' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function companySettings(): array
    {
        try {
            $raw = company_table('settings')->pluck('value', 'name')->toArray();
        } catch (\Throwable) {
            $raw = [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            $out[(string) $key] = is_string($value) ? $value : (string) $value;
        }

        return $out;
    }

    /**
     * @return Collection<int, array{line_label: string, detail: string, amount: float}>
     */
    private function allocationRows(Cheques $cheque, float $amount, string $typeLabel): Collection
    {
        return collect([[
            'line_label' => $typeLabel.' Cheque',
            'detail' => $cheque->cheque_date ? Common::DateFormat($cheque->cheque_date) : '—',
            'amount' => $amount,
        ]]);
    }

    /**
     * Vouchers for the payment table, with clear amounts/dates from payment_reference.
     *
     * @param  Collection<int, mixed>  $clearVouchers
     * @param  Collection<int, array<string, mixed>>  $clearHistory
     * @return Collection<int, mixed>
     */
    private function paymentVouchersForDisplay(Cheques $cheque, Collection $clearVouchers, Collection $clearHistory): Collection
    {
        if ($clearVouchers->isEmpty()) {
            return collect();
        }

        $entriesByVoucher = $clearHistory
            ->filter(fn ($entry) => is_array($entry) && (int) ($entry['voucher_id'] ?? 0) > 0)
            ->keyBy(fn (array $entry) => (int) $entry['voucher_id']);

        $docsByVoucher = $cheque->linkedClearDocumentsQuery()
            ->get()
            ->keyBy(fn ($doc) => (int) ($doc->voucher_id ?? 0));

        return $clearVouchers
            ->map(function ($voucher) use ($entriesByVoucher, $docsByVoucher) {
                $voucherId = (int) ($voucher->id ?? 0);
                $entry = $entriesByVoucher->get($voucherId);
                $clearAmount = null;
                if (is_array($entry)) {
                    $clearAmount = round((float) ($entry['amount'] ?? 0), 2);
                    if (! empty($entry['date']) && empty($voucher->trans_date)) {
                        $voucher->setAttribute('trans_date', $entry['date']);
                    }
                }

                if ($clearAmount === null || $clearAmount < 0.01) {
                    $doc = $docsByVoucher->get($voucherId);
                    $clearAmount = $doc
                        ? Cheques::clearAmountFromDocument($doc)
                        : round((float) ($voucher->amount ?? 0), 2);
                }

                $voucher->setAttribute('amount', $clearAmount);

                return $voucher;
            })
            ->values();
    }

    private function accountCode(?object $account, mixed $fallbackId = null): string
    {
        if ($account) {
            $code = trim((string) ($account->account_code ?? ''));
            if ($code !== '') {
                return $code;
            }
        }

        $fallback = trim((string) ($fallbackId ?? ''));

        return $fallback !== '' ? $fallback : '—';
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
                $text .= ' and '.ucwords(strtolower($fracWords));
            }
        }

        return $text.' Only';
    }
}
