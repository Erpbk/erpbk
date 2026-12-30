<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Leasing Company Billing Invoice #{{ $invoice->invoice_number ?? $invoice->id }} Month: {{ date('M-Y', strtotime($invoice->billing_month)) }}</title>
</head>

<body>
    @include('invoices.partials.tax_invoice_styles')
    @include('invoices.partials.tax_invoice_pdf_styles')
    @include('rider_invoices.partials.salary_slip_styles')
    @php
    $settings = company_table('settings')->pluck('value', 'name')->toArray();
    $currency = \App\Helpers\Currency::code();
    $defaults = \App\Support\InvoiceModuleDefaults::all('leasing_company_billing_invoices');
    $party = $invoice->customer;
    $invoiceTitle = $defaults['title'] ?: 'RENTAL BILL';
    $partyNote = $invoice->customer_note
        ?: ($party->invoice_note ?? null)
        ?: ($defaults['notes'] ?: null);
    $termsAndConditions = $invoice->terms_and_conditions
        ?: ($party->terms_and_conditions ?? null)
        ?: ($defaults['terms_and_conditions'] ?: null);
    $partyNoteLabel = $party
        ? $party->resolvedInvoiceNoteLabel()
        : 'Invoice Note';
    $termsAndConditionsLabel = $party
        ? $party->resolvedTermsAndConditionsLabel()
        : 'Terms & Conditions';
    $invoiceNumber = $invoice->invoice_number ?? ('LBI-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT));
    $subtotalAmount = $invoice->subtotal ?? 0;
    $vatAmt = $invoice->vat ?? 0;
    $totalAmt = $invoice->total_amount ?? ($subtotalAmount + $vatAmt);
    $paidAmount = (float) ($invoice->paid_amount ?? 0);
    $balanceAmount = (float) ($invoice->balance ?? (($totalAmt ?? 0) - $paidAmount));
    if (!$partyNote && $invoice->notes) {
        $partyNote = $invoice->notes;
        $partyNoteLabel = 'Internal Notes';
    }
    $noteCards = collect([
        $termsAndConditions ? ['title' => $termsAndConditionsLabel, 'body' => $termsAndConditions] : null,
        ($invoice->notes && $partyNote !== $invoice->notes) ? ['title' => 'Internal Notes', 'body' => $invoice->notes] : null,
    ])->filter()->values();
    $noteGridClass = match ($noteCards->count()) {
        1 => 'one',
        3 => 'three',
        default => '',
    };
    $invoiceDateLabel = $invoice->inv_date
        ? (is_object($invoice->inv_date) ? $invoice->inv_date->format('d M Y') : date('d M Y', strtotime($invoice->inv_date)))
        : '';
    $billingLabel = date('M-Y', strtotime($invoice->billing_month));
    $billingPeriodLabel = strtoupper(date("M'y", strtotime($invoice->billing_month)));
    $serviceFrom = date('d M Y', strtotime($invoice->billing_month));
    $serviceTo = date('t M Y', strtotime($invoice->billing_month));
    $bikeCount = $invoice->items ? $invoice->items->count() : 0;
    @endphp

    @if(empty($isPdf))
    <div class="controls no-print">
        @php
            $lbiStatus = (int) ($invoice->status ?? 0);
            $lbiIsPaid = $lbiStatus === 1;
            $lbiIsPartial = $lbiStatus === 3 || (! $lbiIsPaid && (float) ($invoice->paid_amount ?? 0) > 0);
            $lbiPaymentId = \App\Support\InvoicePaymentLink::latestId(
                $invoice,
                $invoice->customer?->account_id ? (int) $invoice->customer->account_id : null
            );
        @endphp
        @include('invoices.partials.action_toolbar', [
            'isPaid' => $lbiIsPaid,
            'isPartial' => $lbiIsPartial && ! $lbiIsPaid,
            'editUrl' => route('leasingCompanyBillingInvoices.edit', $invoice->id),
            'editTitle' => 'Edit Invoice',
            'editCan' => 'bike_on_rent_invoices_edit',
            'editPaymentUrl' => $lbiPaymentId ? route('payments.edit', $lbiPaymentId) : null,
            'editPaymentTitle' => 'Edit Payment',
            'editPaymentCan' => ['customers_payments_edit', 'cash_&_banks_payments_edit'],
            'downloadUrl' => route('leasingCompanyBillingInvoices.download', $invoice->id),
            'showPayment' => ! $lbiIsPaid,
            'paymentUrl' => route('payments.create')
                . '?customer_id=' . ($invoice->customer_id ?? '')
                . '&invoice_id=' . $invoice->id,
            'paymentTitle' => 'Record Payment',
            'paymentCan' => ['customers_payments_create', 'bike_on_rent_invoices_edit'],
            'cloneUrl' => route('leasingCompanyBillingInvoices.createFromClone', $invoice->id),
            'cloneTitle' => 'Clone Invoice',
            'cloneCan' => 'bike_on_rent_invoices_create',
            'deleteFormRoute' => ['leasingCompanyBillingInvoices.destroy', $invoice->id],
            'deleteCan' => 'bike_on_rent_invoices_delete',
        ])
    </div>
    @endif

    <div class="invoice-box"@if(!empty($invPdf['box'])) style="{{ $invPdf['box'] }}"@endif>
        <div class="band"></div>
        <div class="sheet"@if(!empty($invPdf['sheet'])) style="{{ $invPdf['sheet'] }}"@endif>
            @include('rider_invoices.partials.salary_slip_header', [
                'settings' => $settings,
                'invoiceTitle' => $invoiceTitle,
                'invoiceSubtitle' => 'Vehicle on Rent - Invoice',
                'invoiceNumber' => $invoiceNumber,
                'invoiceDateLabel' => $invoiceDateLabel,
                'billingLabel' => $billingLabel,
                'numberLabel' => 'Invoice No',
                'dateLabel' => 'Date',
                'billingStampLabel' => 'Billing',
            ])

            <table class="parties-table" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 {{ !empty($isPdf) ? '4px' : '14px' }} 0;">
                <colgroup>
                    <col style="width:49%">
                    <col style="width:2%">
                    <col style="width:49%">
                </colgroup>
                <tr>
                    <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                        <div class="party">
                            <div class="party-title">Bill To</div>
                            <div class="party-grid">
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Name</td>
                                        <td class="v" width="68%"><div class="party-val">@if(empty($isPdf) && !empty($party?->id))<a href="{{ route('bikeRentCompanies.ledger', $party->id) }}" target="_blank">{{ $party->name ?? 'N/A' }}</a>@else{{ $party->name ?? 'N/A' }}@endif</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Contact</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->company_contact ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Email</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->email ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Cust. Inv #</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $invoice->customer_invoice_number ?: '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Reference</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $invoice->reference_number ?: '—' }}</div></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                    <td class="parties-gap" width="2%" style="width:2%;padding:0;border:none;font-size:1px;line-height:1px;">&nbsp;</td>
                    <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                        <div class="party alt">
                            <div class="party-title">Billing Period</div>
                            <div class="party-grid">
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">From</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $serviceFrom }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">To</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $serviceTo }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Month</td>
                                        <td class="v" width="68%"><div class="party-val">{{ date('F Y', strtotime($invoice->billing_month)) }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Bikes</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $bikeCount }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Currency</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $currency }}</div></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            @if(!empty($invoice->descriptions))
            <div class="desc"@if(!empty($invPdf['desc'])) style="{{ $invPdf['desc'] }}"@endif>
                <span class="t"@if(!empty($invPdf['descTitle'])) style="{{ $invPdf['descTitle'] }}"@endif>Description</span>
                <p @if(!empty($invPdf['descBody'])) style="{{ $invPdf['descBody'] }}"@endif>{{ $invoice->descriptions }}</p>
            </div>
            @endif

            @if($invoice->items && $invoice->items->count() > 0)
            <div class="rider-template-items">
                <div class="tbl-wrap tbl-wrap-items">
                    <table class="items-table items-table-main">
                        <colgroup>
                            <col style="width:4%">
                            <col style="width:28%">
                            <col style="width:8%">
                            <col style="width:7%">
                            <col style="width:7%">
                            <col style="width:9%">
                            <col style="width:10%">
                            <col style="width:7%">
                            <col style="width:9%">
                            <col style="width:11%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th rowspan="2" class="secondary-header">Sr.</th>
                                <th rowspan="2" class="secondary-header">Product / Service Description</th>
                                <th rowspan="2" class="secondary-header">FMO</th>
                                <th rowspan="2" class="secondary-header">Qty</th>
                                <th rowspan="2" class="secondary-header">Days</th>
                                <th rowspan="2" class="secondary-header">Rate</th>
                                <th rowspan="2" class="secondary-header">Amount</th>
                                <th colspan="2" class="secondary-header">VAT</th>
                                <th rowspan="2" class="secondary-header">Total</th>
                            </tr>
                            <tr>
                                <th class="secondary-header">Rate</th>
                                <th class="secondary-header">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->items as $key => $item)
                            @php
                                $vatRate = $item->tax_rate ?? 0;
                                $vatAmtRow = $item->tax_amount ?? 0;
                                $rowTotal = $item->total_amount ?? (($item->rental_amount ?? 0) + $vatAmtRow);
                                $proratedAmount = $rowTotal - $vatAmtRow;
                                $bikePlate = $item->bike?->plate ?? 'N/A';
                                $bikeEmirates = $item->bike?->emirates ?? '';
                                $itemLabel = 'Bike # ' . $bikePlate . ($bikeEmirates ? ' (' . $bikeEmirates . ')' : '');
                            @endphp
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $itemLabel }}</td>
                                <td>{{ $billingPeriodLabel }}</td>
                                <td class="num">{{ number_format($item->qty ?? 1, 2) }}</td>
                                <td class="num">{{ number_format($item->days ?? 1, 2) }}</td>
                                <td class="num">{{ number_format($item->rental_amount ?? 0, 2) }}</td>
                                <td class="num" style="text-align:center;">{{ number_format($proratedAmount, 2) }}</td>
                                <td>{{ number_format($vatRate, 0) }}%</td>
                                <td class="num" style="text-align:center;">{{ number_format($vatAmtRow, 2) }}</td>
                                <td class="num" style="font-weight:700;text-align:center;">{{ number_format($rowTotal, 2) }}</td>
                            </tr>
                            @endforeach
                            <tr class="accent-total">
                                <td colspan="9" style="text-align:right;padding:8px 10px;">ITEMS TOTAL</td>
                                <td class="num" style="padding:8px 10px;font-size:13px;text-align:right !important;">{!! \App\Helpers\Currency::format($totalAmt, 2) !!}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @include('rider_invoices.partials.salary_slip_totals_notes', [
                'partyNote' => $partyNote,
                'partyNoteLabel' => $partyNoteLabel,
                'subtotalAmount' => $subtotalAmount,
                'vatAmount' => $vatAmt,
                'totalAmount' => $totalAmt,
                'currency' => $currency,
                'paidAmount' => $paidAmount,
                'balanceAmount' => $balanceAmount,
            ])
            @else
            <div class="empty">No line items on this invoice.</div>
            @endif

            <div class="invoice-print-foot">
                <div class="ri-ss-signs">
                    <div class="cell">
                        <span class="ri-ss-stamp" aria-hidden="true"></span>
                        <span class="ri-ss-line" aria-hidden="true"></span>
                        <span class="ri-ss-label">Prepared By</span>
                    </div>
                    <div class="cell">
                        <span class="ri-ss-stamp" aria-hidden="true"></span>
                        <span class="ri-ss-line" aria-hidden="true"></span>
                        <span class="ri-ss-label">Approved By</span>
                    </div>
                    <div class="cell">
                        <span class="ri-ss-stamp" aria-hidden="true"></span>
                        <span class="ri-ss-line" aria-hidden="true"></span>
                        <span class="ri-ss-label">Customer Signature</span>
                    </div>
                </div>

                @include('invoices.partials.tax_invoice_footnotes', [
                    'noteCards' => $noteCards,
                    'noteGridClass' => $noteGridClass,
                ])
            </div>

            @include('invoices.partials.tax_invoice_footer', ['settings' => $settings])
        </div>
    </div>

    @include('invoices.partials.tax_invoice_print_script', ['isPdf' => $isPdf ?? null])
</body>

</html>
