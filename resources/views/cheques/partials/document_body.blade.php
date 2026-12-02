@php
    $isPdf = !empty($isPdf);
    $brand = $brand ?? [];
    $settings = $settings ?? [];
    $allocations = collect($allocations ?? []);
    $clearVouchers = collect($clearVouchers ?? []);
    $paymentVouchers = collect($paymentVouchers ?? $clearVouchers);
    $currency = $currency ?? \App\Helpers\Currency::code();
    $totalAmount = (float) ($amount ?? $allocations->sum('amount'));
    $mergedSettings = array_merge($settings, array_filter([
        'company_name' => $companyName ?? ($settings['company_name'] ?? null),
        'company_phone' => $companyPhone ?? ($settings['company_phone'] ?? null),
        'company_email' => $companyEmail ?? ($settings['company_email'] ?? null),
        'company_address' => $companyAddress ?? ($settings['company_address'] ?? null),
        'vat_number' => $companyTrn ?? ($settings['vat_number'] ?? null),
        'company_logo' => $settings['company_logo'] ?? ($brand['logo_path'] ?? ($brand['company_logo'] ?? null)),
    ], static fn ($v) => $v !== null && $v !== ''));
@endphp

{{-- Same chrome stack as rider invoices: soft shell base + bold salary-slip skin --}}
@include('invoices.partials.tax_invoice_styles')
@include('rider_invoices.partials.salary_slip_styles')

{{-- Force rider blue/gold over any soft tax leftovers inside the cheque modal --}}
<style>
    .invoice-box.cheque-doc .party-title,
    .invoice-box.cheque-doc .desc .t,
    .invoice-box.cheque-doc .inv-note-title {
        color: #ffffff !important;
        background-color: #2F5FCF !important;
        background-image: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
        border: none !important;
        border-left: 4px solid #F2A900 !important;
        border-radius: 6px 6px 0 0 !important;
        padding: 9px 14px 9px 16px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
    }
    .invoice-box.cheque-doc .party-title::after,
    .invoice-box.cheque-doc .desc .t::after {
        display: none !important;
        content: none !important;
    }
    .invoice-box.cheque-doc table.parties-table .party,
    .invoice-box.cheque-doc table.parties-table .party.alt,
    .invoice-box.cheque-doc .desc,
    .invoice-box.cheque-doc .inv-note-box,
    .invoice-box.cheque-doc .tbl-wrap {
        background: #ffffff !important;
        border: 1px solid #d7e0ef !important;
        border-top: none !important;
        border-radius: 6px !important;
    }
    .invoice-box.cheque-doc .tbl-wrap-items {
        border-top: 1px solid #d7e0ef !important;
    }
    .invoice-box.cheque-doc table.items-table th {
        background: #2F5FCF !important;
        background-color: #2F5FCF !important;
        background-image: none !important;
        color: #ffffff !important;
        border: none !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
    }
    .invoice-box.cheque-doc .cheque-doc-links {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 12px 14px;
        margin: 0;
    }
    .invoice-box.cheque-doc .cheque-doc-links .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        color: #2F5FCF;
        border: 1px solid #2F5FCF;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.3;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s, color 0.15s, border-color 0.15s;
        font-family: inherit;
    }
    .invoice-box.cheque-doc .cheque-doc-links .action-btn i {
        font-size: 15px;
        line-height: 1;
    }
    .invoice-box.cheque-doc .cheque-doc-links .action-btn:hover {
        background: #eef4fc;
        color: #2F5FCF;
        border-color: #2F5FCF;
        text-decoration: none;
    }
    .invoice-box.cheque-doc .cheque-doc-links .cheque-doc-empty {
        color: #64748b;
        font-size: 12.5px;
        margin: 0;
    }
</style>

<div class="invoice-box invoice-layout-modern cheque-doc">
    <div class="band"></div>
    <div class="sheet">
        @include('rider_invoices.partials.salary_slip_header', [
            'settings' => $mergedSettings,
            'brand' => $brand,
            'invoiceTitle' => $invoiceTitle ?? ($documentTitle ?? 'CHEQUE'),
            'invoiceSubtitle' => $invoiceSubtitle ?? ($moduleBadge ?? 'Cheques'),
            'invoiceNumber' => $invoiceNumber ?? ($chequeNo ?? '—'),
            'invoiceDateLabel' => $invoiceDateLabel ?? ($chequeDate ?? ($issueDate ?? '')),
            'billingLabel' => $billingLabel ?? ($status ?? ''),
            'numberLabel' => 'Cheque No',
            'dateLabel' => 'Date',
            'billingStampLabel' => 'Status',
            'isPdf' => $isPdf,
        ])

        <table class="parties-table" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 14px 0;">
            <colgroup>
                <col style="width:49%">
                <col style="width:2%">
                <col style="width:49%">
            </colgroup>
            <tr>
                <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                    <div class="party">
                        <div class="party-title">Paid To</div>
                        <div class="party-grid">
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Name</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $payeeName ?? '—' }}</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">ID</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $payeeAccount ?? '—' }}</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Security</td>
                                    <td class="v" width="68%"><div class="party-val">{{ !empty($isSecurity) ? 'Yes' : 'No' }}</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Created By</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $createdBy ?? '—' }}</div></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </td>
                <td class="parties-gap" width="2%" style="width:2%;padding:0;border:none;font-size:1px;line-height:1px;">&nbsp;</td>
                <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                    <div class="party alt">
                        <div class="party-title">Payment Detail</div>
                        <div class="party-grid">
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Payment Mode</td>
                                    <td class="v" width="68%"><div class="party-val">Cheque</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Payment Type</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $typeLabel ?? '—' }}</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Issue Date</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $issueDate ?? '—' }}</div></td>
                                </tr>
                            </table>
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Paid By</td>
                                    <td class="v" width="68%"><div class="party-val">{{ $bankLabel ?? ($payerName ?? '—') }}</div></td>
                                </tr>
                            </table>
                            @if(round((float) ($clearedAmount ?? 0), 2) > 0)
                            <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="k" width="32%">Cleared</td>
                                    <td class="v" width="68%"><div class="party-val">{{ number_format((float) $clearedAmount, 2) }}</div></td>
                                </tr>
                            </table>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        @if(!empty($narration) && $narration !== '—')
        <div class="desc">
            <span class="t">Narration / Description</span>
            <p>{{ $narration }}</p>
        </div>
        @endif

        <div class="tbl-wrap tbl-wrap-items">
            <table class="items-table" width="100%" cellpadding="0" cellspacing="0">
                <thead>
                    <tr>
                        <th style="width:64px;">#</th>
                        <th>Particulars</th>
                        <th>Date</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align:left;">{{ $row['line_label'] ?? '—' }}</td>
                        <td>{{ $row['detail'] ?? '—' }}</td>
                        <td class="num">{{ number_format((float) ($row['amount'] ?? 0), 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="empty">No line items</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php
            $paidCleared = round((float) ($clearedAmount ?? 0), 2);
            $balanceDue = round((float) ($balanceAmount ?? max(0, $totalAmount - $paidCleared)), 2);
            $totalsPayload = [
                'partyNote' => $amountInWords ?? null,
                'partyNoteLabel' => 'Amount in Words',
                'subtotalAmount' => $totalAmount,
                'vatAmount' => 0,
                'totalAmount' => $totalAmount,
                'currency' => $currency,
                'paidAmount' => $paidCleared,
                'balanceAmount' => $balanceDue,
            ];
        @endphp
        @include('rider_invoices.partials.salary_slip_totals_notes', $totalsPayload)

        @include('cheques.partials.payment_vouchers', [
            'paymentVouchers' => $paymentVouchers,
            'finalAmount' => $totalAmount,
            'balanceAmount' => $balanceDue,
            'cheque' => $cheque ?? null,
            'isPdf' => $isPdf,
        ])

        @if(!$isPdf)
        <div class="desc no-print">
            <span class="t">Attachments</span>
            <div class="cheque-doc-links">
                @if(!empty($attachmentUrl))
                    <a href="{{ $attachmentUrl }}"
                       class="action-btn"
                       target="_blank"
                       rel="noopener">
                        <i class="ti ti-paperclip"></i>
                        <span>{{ $attachmentName ?? 'View attachment' }}</span>
                    </a>
                @else
                    <p class="cheque-doc-empty">No attachment</p>
                @endif
            </div>
        </div>
        @endif

        <div class="ri-ss-signs">
            <div class="cell">
                <span class="ri-ss-stamp" aria-hidden="true"></span>
                <span class="ri-ss-line" aria-hidden="true"></span>
                <span class="ri-ss-label">Prepared By</span>
            </div>
            <div class="cell">
                <span class="ri-ss-stamp" aria-hidden="true"></span>
                <span class="ri-ss-line" aria-hidden="true"></span>
                <span class="ri-ss-label">Issued By</span>
            </div>
            <div class="cell">
                <span class="ri-ss-stamp" aria-hidden="true"></span>
                <span class="ri-ss-line" aria-hidden="true"></span>
                <span class="ri-ss-label">Paid By</span>
            </div>
        </div>
    </div>
</div>
