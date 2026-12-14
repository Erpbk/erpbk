@if(empty($deleteRequestPreview))
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Supplier Invoice #{{ $supplierInvoice->inv_id }}</title>
</head>

<body>
@endif

    @include('invoices.partials.tax_invoice_styles')
    @include('invoices.partials.tax_invoice_pdf_styles')
    @include('rider_invoices.partials.salary_slip_styles')

    @php
    $settings = company_table('settings')->pluck('value', 'name')->toArray();
    $currency = \App\Helpers\Currency::code();
    $defaults = \App\Support\InvoiceModuleDefaults::all('supplier_invoices');
    $party = $supplierInvoice->supplier;
    $invoiceTitle = $defaults['title'] ?: 'SUPPLIER INVOICE';
    $partyNote = $supplierInvoice->customer_note
        ?: ($party->invoice_note ?? null)
        ?: ($defaults['notes'] ?: null);
    $termsAndConditions = $supplierInvoice->terms_and_conditions
        ?: ($party->terms_and_conditions ?? null)
        ?: ($defaults['terms_and_conditions'] ?: null);
    $partyNoteLabel = $party
        ? $party->resolvedInvoiceNoteLabel()
        : 'Invoice Note';
    $termsAndConditionsLabel = $party
        ? $party->resolvedTermsAndConditionsLabel()
        : 'Terms & Conditions';
    $invoiceNumber = $supplierInvoice->inv_id ?? ('SUP-' . str_pad((string) $supplierInvoice->id, 6, '0', STR_PAD_LEFT));
    $itemsTotal = $supplierInvoice->items ? $supplierInvoice->items->sum('total_amount') : 0;
    $itemsVat = $supplierInvoice->items ? $supplierInvoice->items->sum('tax_amount') : 0;
    $subtotalAmount = $supplierInvoice->subtotal ?? max(0, $itemsTotal - $itemsVat);
    $vatAmt = $supplierInvoice->vat ?? $itemsVat;
    $totalAmt = $supplierInvoice->total_amount ?? $itemsTotal;
    $paidAmount = (float) ($supplierInvoice->paid_amount ?? 0);
    $balanceAmount = (float) ($supplierInvoice->balance ?? (($totalAmt ?? 0) - $paidAmount));
    if (!$partyNote && $supplierInvoice->notes) {
        $partyNote = $supplierInvoice->notes;
        $partyNoteLabel = 'Internal Notes';
    }
    $noteCards = collect([
        $termsAndConditions ? ['title' => $termsAndConditionsLabel, 'body' => $termsAndConditions] : null,
        ($supplierInvoice->notes && $partyNote !== $supplierInvoice->notes)
            ? ['title' => 'Internal Notes', 'body' => $supplierInvoice->notes]
            : null,
    ])->filter()->values();
    $noteGridClass = match ($noteCards->count()) {
        1 => 'one',
        3 => 'three',
        default => '',
    };
    $invoiceDateLabel = $supplierInvoice->inv_date
        ? $supplierInvoice->inv_date->format('d M Y')
        : ($supplierInvoice->created_at?->format('d M Y') ?? '');
    $billingLabel = $supplierInvoice->billing_month
        ? date('M-Y', strtotime($supplierInvoice->billing_month))
        : '';
    $billingPeriodLabel = $supplierInvoice->billing_month
        ? strtoupper(date("M'y", strtotime($supplierInvoice->billing_month)))
        : '';
    $createdByLabel = $supplierInvoice->createdBy?->name
        ?? $supplierInvoice->updatedBy?->name
        ?? '—';
    $garageLabel = $supplierInvoice->garage?->name ?? '—';
    @endphp

    @if(empty($isPdf) && empty($deleteRequestPreview))
    <div class="controls no-print">
        @php
            $siStatus = $supplierInvoice->status ?? null;
            $siIsPaid = $siStatus === 'paid' || (int) $siStatus === 1;
            $siIsPartial = $siStatus === 'partially_paid' || (int) $siStatus === 3
                || (! $siIsPaid && $paidAmount > 0);
            $siPaymentId = \App\Support\InvoicePaymentLink::latestId(
                $supplierInvoice,
                $supplierInvoice->supplier?->account_id ? (int) $supplierInvoice->supplier->account_id : null
            );
        @endphp
        @include('invoices.partials.action_toolbar', [
            'isPaid' => $siIsPaid,
            'isPartial' => $siIsPartial && ! $siIsPaid,
            'editUrl' => route('supplierInvoices.edit', $supplierInvoice->id),
            'editTitle' => 'Edit Supplier Invoice',
            'editCan' => ['suppliers_invoices_edit', 'suppliers_purchase_order_edit'],
            'editPaymentUrl' => $siPaymentId ? route('payments.edit', $siPaymentId) : null,
            'editPaymentTitle' => 'Edit Payment',
            'editPaymentCan' => ['suppliers_payments_edit', 'cash_&_banks_payments_edit'],
            'emailUrl' => Route::has('supplier_invoices.send_email')
                ? route('supplier_invoices.send_email', $supplierInvoice->id)
                : null,
            'emailTitle' => 'Send Email',
            'downloadUrl' => route('supplierInvoices.download', $supplierInvoice->id),
            'showPayment' => ! $siIsPaid,
            'paymentUrl' => route('payments.create')
                . '?supplier_payment=1&supplier_id=' . ($supplierInvoice->supplier_id ?? '')
                . '&invoice_id=' . $supplierInvoice->id,
            'paymentTitle' => 'Record Payment',
            'paymentCan' => ['suppliers_payments_create', 'suppliers_invoices_edit'],
            'deleteUrl' => route('supplierInvoices.delete', $supplierInvoice->id),
            'deleteCan' => ['suppliers_invoices_delete', 'suppliers_purchase_order_delete'],
        ])
    </div>
    @include('delete_requests._confirm_delete_script', [
        'entityName' => 'Supplier Invoice',
        'confirmText' => 'This will submit a delete request or move the invoice to the Recycle Bin.',
        'method' => 'GET',
    ])
    @endif

    <div class="invoice-box"@if(!empty($invPdf['box'])) style="{{ $invPdf['box'] }}"@endif>
        <div class="band"></div>
        <div class="sheet"@if(!empty($invPdf['sheet'])) style="{{ $invPdf['sheet'] }}"@endif>
            @include('rider_invoices.partials.salary_slip_header', [
                'settings' => $settings,
                'invoiceTitle' => $invoiceTitle,
                'invoiceSubtitle' => 'Suppliers - Invoice',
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
                            <div class="party-title">Supplier</div>
                            <div class="party-grid">
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Name</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->name ?? 'N/A' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Company</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->company_name ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Contact</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->phone ?? '—' }}</div></td>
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
                                        <td class="k" width="32%">Garage</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $garageLabel }}</div></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                    <td class="parties-gap" width="2%" style="width:2%;padding:0;border:none;font-size:1px;line-height:1px;">&nbsp;</td>
                    <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                        <div class="party alt">
                            <div class="party-title">Invoice Info</div>
                            <div class="party-grid">
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Invoice #</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $invoiceNumber }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Invoice Date</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $invoiceDateLabel !== '' ? $invoiceDateLabel : '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Month</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $billingLabel !== '' ? $billingLabel : '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Created By</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $createdByLabel }}</div></td>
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

            @if($supplierInvoice->descriptions)
            <div class="desc"@if(!empty($invPdf['desc'])) style="{{ $invPdf['desc'] }}"@endif>
                <span class="t"@if(!empty($invPdf['descTitle'])) style="{{ $invPdf['descTitle'] }}"@endif>Description</span>
                <p @if(!empty($invPdf['descBody'])) style="{{ $invPdf['descBody'] }}"@endif>{{ $supplierInvoice->descriptions }}</p>
            </div>
            @endif

            @if($supplierInvoice->items && $supplierInvoice->items->count() > 0)
            <div class="rider-template-items">
                <div class="tbl-wrap tbl-wrap-items">
                    <table class="items-table items-table-main">
                        <colgroup>
                            <col style="width:4%">
                            <col style="width:36%">
                            <col style="width:8%">
                            <col style="width:8%">
                            <col style="width:10%">
                            <col style="width:12%">
                            <col style="width:7%">
                            <col style="width:10%">
                            <col style="width:12%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th rowspan="2" class="secondary-header">Sr.</th>
                                <th rowspan="2" class="secondary-header">Product / Service Description</th>
                                <th rowspan="2" class="secondary-header">Period</th>
                                <th rowspan="2" class="secondary-header">Qty</th>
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
                            @foreach($supplierInvoice->items as $key => $item)
                            @php
                                $qty = (float) ($item->qty ?? 0);
                                $rate = (float) ($item->rate ?? 0);
                                $rowAmount = round($qty * $rate, 2);
                                if ($rowAmount == 0.0 && isset($item->amount)) {
                                    $rowAmount = round((float) $item->amount, 2);
                                }
                                $vatRatePct = (float) ($item->tax ?? 0);
                                $vatAmtRow = round((float) ($item->tax_amount ?? 0), 2);
                                $rowTotal = round((float) ($item->total_amount ?? ($rowAmount + $vatAmtRow)), 2);
                                $itemLabel = $item->item_des ?: ($item->item?->name ?? '—');
                            @endphp
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $itemLabel }}</td>
                                <td>{{ $billingPeriodLabel !== '' ? $billingPeriodLabel : '—' }}</td>
                                <td class="num">{{ number_format($qty, 2) }}</td>
                                <td class="num">{{ number_format($rate, 2) }}</td>
                                <td class="num" style="text-align:center;">{{ number_format($rowAmount, 2) }}</td>
                                <td>{{ number_format($vatRatePct, 0) }}%</td>
                                <td class="num" style="text-align:center;">{{ number_format($vatAmtRow, 2) }}</td>
                                <td class="num" style="font-weight:700;text-align:center;">{{ number_format($rowTotal, 2) }}</td>
                            </tr>
                            @endforeach
                            <tr class="accent-total">
                                <td colspan="8" style="text-align:right;padding:8px 10px;">ITEMS TOTAL</td>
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
                @include('invoices.partials.tax_invoice_footnotes', [
                    'noteCards' => $noteCards,
                    'noteGridClass' => $noteGridClass,
                ])
            </div>

            @include('invoices.partials.tax_invoice_footer', ['settings' => $settings])
        </div>
    </div>

    @include('invoices.partials.tax_invoice_print_script', ['isPdf' => $isPdf ?? null])
@if(empty($deleteRequestPreview))
</body>

</html>
@endif
