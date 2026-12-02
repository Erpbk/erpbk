@if(empty($deleteRequestPreview))
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>RiderID: {{ $riderInvoice->rider?->rider_id ?? $riderInvoice->id }} Month: {{ date('M-Y', strtotime($riderInvoice->billing_month)) }}</title>
</head>

<body>
@endif
    @include('invoices.partials.tax_invoice_styles')
    @php
        $riBrand = $brand ?? ($companyBrand ?? []);
        $riBlue = $riBrand['primary_color'] ?? '#004aad';
        $riSoft = $riBrand['primary_soft'] ?? ($riBrand['primary_light'] ?? '#eef4fc');
    @endphp
    <style>
        /* Rider template item tables (legacy class names inside items area)
           Use literal colors — DomPDF does not support CSS variables. */
        .invoice-box .rider-template-items {
            width: 100%;
        }

        .invoice-box .rider-template-items .tbl-wrap {
            width: 100%;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .invoice-box table.items-table,
        .invoice-box table.invoice-description-summary,
        .invoice-box table.summary-table,
        .invoice-box .rider-template-items table,
        .invoice-box .tbl-wrap+table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .invoice-box .rider-template-items .tbl-wrap>table {
            margin-bottom: 0;
        }

        .invoice-box table.items-table th,
        .invoice-box table.items-table td,
        .invoice-box table.summary-table td,
        .invoice-box .rider-template-items table th,
        .invoice-box .rider-template-items table td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            font-size: 12px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .invoice-box table.items-table tr,
        .invoice-box .rider-template-items table tr {
            vertical-align: middle;
        }

        .invoice-box table.items-table th,
        .invoice-box .secondary-header,
        .invoice-box .light-header,
        .invoice-box .success-highlight,
        .invoice-box .amount-highlight,
        .invoice-box .primary-header {
            background: #2F5FCF !important;
            background-image: none !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
        }

        .invoice-box .accent-total,
        .invoice-box tr.accent-total td {
            background-color: #2F5FCF !important;
            background-image: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
            color: #ffffff !important;
            font-weight: 700;
        }

        .invoice-box .light-header {
            background: #2F5FCF !important;
            background-image: none !important;
            color: #ffffff !important;
        }

        .invoice-box td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .invoice-box .label-cell {
            font-weight: 600;
            background: #f8fafc;
            width: 20%;
        }

        .invoice-box .value-cell {
            width: 30%;
        }

        .invoice-box .red {
            color: #c00;
            font-weight: 600;
        }

        .invoice-box .status-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.3px;
            line-height: 1.4;
            border: 1px solid transparent;
            animation: status-blink 1.2s ease-in-out infinite;
        }

        .invoice-box .status-badge.status-green {
            color: #15803d;
            background: #dcfce7;
            border-color: #86efac;
        }

        .invoice-box .status-badge.red {
            color: #b91c1c;
            background: #fee2e2;
            border-color: #fca5a5;
        }

        @@keyframes status-blink {

            0%,
            100% {
                opacity: 1;
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.45);
            }

            50% {
                opacity: 0.55;
                box-shadow: 0 0 0 4px rgba(34, 197, 94, 0);
            }
        }

        .invoice-box .status-badge.red {
            animation-name: status-blink-red;
        }

        @@keyframes status-blink-red {

            0%,
            100% {
                opacity: 1;
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.45);
            }

            50% {
                opacity: 0.55;
                box-shadow: 0 0 0 4px rgba(239, 68, 68, 0);
            }
        }

        @@media print {
            .invoice-box .status-badge {
                animation: none !important;
                opacity: 1 !important;
                box-shadow: none !important;
            }

            .invoice-box .sheet {
                display: block !important;
                height: auto !important;
                min-height: 0 !important;
                padding: 2px 0 !important;
                box-sizing: border-box !important;
                overflow: visible !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .invoice-box .tbl-wrap-card {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }

            .invoice-box .tbl-wrap-items {
                page-break-inside: auto !important;
                break-inside: auto !important;
                overflow: visible !important;
            }

            .invoice-box table.items-table {
                table-layout: fixed !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            .invoice-box table.items-table thead {
                display: table-header-group !important;
            }

            .invoice-box table.items-table th,
            .invoice-box table.items-table td,
            .invoice-box .rider-template-items table th,
            .invoice-box .rider-template-items table td {
                padding: 2px 3px !important;
                font-size: 9.5px !important;
                line-height: 1.25 !important;
                white-space: nowrap !important;
            }

            .invoice-box .ri-ss-signs .cell {
                padding-top: 0 !important;
                border-top: 0 !important;
            }

            .invoice-box .ri-ss-signs .ri-ss-stamp {
                display: block !important;
                height: 40px !important;
            }

            .invoice-box .ri-ss-signs .ri-ss-line {
                display: block !important;
                border-top: 1px solid #94a3b8 !important;
                margin: 0 0 3px !important;
            }
        }

        .invoice-box .footer-note,
        .invoice-box .inv-footer-note {
            display: none;
        }

    </style>
    @include('invoices.partials.tax_invoice_pdf_styles')
    @include('rider_invoices.partials.salary_slip_styles')
    @php
    $settings = $settings ?? company_table('settings')->pluck('value', 'name')->toArray();
    $currency = \App\Helpers\Currency::code();
    $defaults = \App\Support\InvoiceModuleDefaults::all('rider_invoices');
    $party = $riderInvoice->rider;
    $invoiceTitle = $defaults['title'] ?: 'RIDER INVOICE';
    $partyNote = $riderInvoice->customer_note
    ?: ($party->invoice_note ?? null)
    ?: ($defaults['notes'] ?: null);
    $termsAndConditions = $riderInvoice->terms_and_conditions
    ?: ($party->terms_and_conditions ?? null)
    ?: ($defaults['terms_and_conditions'] ?: null);
    $partyNoteLabel = $party
    ? $party->resolvedInvoiceNoteLabel()
    : 'Invoice Note';
    $termsAndConditionsLabel = $party
    ? $party->resolvedTermsAndConditionsLabel()
    : 'Terms & Conditions';
    $invoiceNumber = $invoiceNumber
    ?? \App\Helpers\General::inv_sch($riderInvoice->id, $riderInvoice->created_at);
    $subtotalAmount = $totalBeforeTax ?? $riderInvoice->subtotal ?? 0;
    $vatAmt = $vatAmount ?? $riderInvoice->vat ?? 0;
    $totalAmt = $finalAmount ?? $riderInvoice->total_amount ?? 0;
    // Note left of totals (like customer invoice); fall back to internal notes when party note empty
    if (!$partyNote && $riderInvoice->notes) {
    $partyNote = $riderInvoice->notes;
    $partyNoteLabel = 'Internal Notes';
    }
    // Terms & Conditions only — full width under balance
    $noteCards = collect([
    $termsAndConditions ? ['title' => $termsAndConditionsLabel, 'body' => $termsAndConditions] : null,
    ])->filter()->values();
    $noteGridClass = 'one';
    $serviceFrom = $riderInvoice->service_period_from
    ? $riderInvoice->service_period_from->format('d M Y')
    : date('d M Y', strtotime($riderInvoice->billing_month));
    $serviceTo = $riderInvoice->service_period_to
    ? $riderInvoice->service_period_to->format('d M Y')
    : date('t M Y', strtotime($riderInvoice->billing_month));
    $branch = $party->branch ?? null;
    $branchLabel = $branch
    ? trim($branch->name . ($branch->code ? ' (' . $branch->code . ')' : ''))
    : '—';
    $bikePlate = $party->bikes?->plate ?? $riderInvoice->bike?->plate ?? '—';
    $invoiceDateLabel = optional($riderInvoice->inv_date)->format('d M Y')
    ?? optional($riderInvoice->created_at)->format('d M Y')
    ?? '';
    $billingLabel = date('M-Y', strtotime($riderInvoice->billing_month));
    $hasTemplateItems = View::exists($templateView ?? '')
    || ($riderInvoice->items && $riderInvoice->items->count() > 0);
    @endphp

    @if(empty($isPdf) && empty($deleteRequestPreview))
    <div class="controls no-print">
        @include('rider_invoices.partials.action_buttons')
    </div>
    @include('delete_requests._confirm_delete_script', [
    'entityName' => 'Rider Invoice',
    'confirmText' => 'This will submit a delete request or move the invoice to the Recycle Bin.',
    'method' => 'GET',
    ])
    @endif

    <div class="invoice-box invoice-layout-{{ $activeTemplate?->layout_key ?? 'modern' }}"@if(!empty($invPdf['box'])) style="{{ $invPdf['box'] }}"@endif>
        <div class="band"></div>
        <div class="sheet"@if(!empty($invPdf['sheet'])) style="{{ $invPdf['sheet'] }}"@endif>
            @include('rider_invoices.partials.salary_slip_header', [
            'settings' => $settings,
            'invoiceTitle' => $invoiceTitle,
            'invoiceSubtitle' => 'Riders - Invoice',
            'invoiceNumber' => $invoiceNumber,
            'invoiceDateLabel' => $invoiceDateLabel,
            'billingLabel' => $billingLabel,
            ])

            {{-- DomPDF-safe: 49|2|49 columns, borders on inner .party (not cells), no border-spacing --}}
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
                                        <td class="v" width="68%"><div class="party-val">@if(empty($isPdf) && !empty($party?->id))<a href="{{ route('rider.ledger', $party->id) }}" target="_blank">{{ $party->name ?? 'N/A' }}</a>@else{{ $party->name ?? 'N/A' }}@endif</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Rider ID</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->rider_id ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Person Code</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party->person_code ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Mobile</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $party?->sim?->number ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Project</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $riderInvoice->customer?->name ?? $party?->customer?->name ?? '—' }}</div></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                    <td class="parties-gap" width="2%" style="width:2%;padding:0;border:none;font-size:1px;line-height:1px;">&nbsp;</td>
                    <td class="parties-cell" width="49%" valign="top" style="width:49%;padding:0;vertical-align:top;border:none;">
                        <div class="party alt">
                            <div class="party-title">Service Period</div>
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
                                        <td class="k" width="32%">Working</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $riderInvoice->working_days ?? '—' }} | Off: {{ $riderInvoice->off ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Zone</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $riderInvoice->zone ?? '—' }}</div></td>
                                    </tr>
                                </table>
                                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td class="k" width="32%">Bike</td>
                                        <td class="v" width="68%"><div class="party-val">{{ $bikePlate }}</div></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            @if($riderInvoice->descriptions)
            <div class="desc"@if(!empty($invPdf['desc'])) style="{{ $invPdf['desc'] }}"@endif>
                <span class="t"@if(!empty($invPdf['descTitle'])) style="{{ $invPdf['descTitle'] }}"@endif>Description</span>
                <p @if(!empty($invPdf['descBody'])) style="{{ $invPdf['descBody'] }}"@endif>{{ $riderInvoice->descriptions }}</p>
            </div>
            @endif

            @if($hasTemplateItems)
            <div class="rider-template-items">
                @if(View::exists($templateView ?? ''))
                @include($templateView)
                @elseif($riderInvoice->items && $riderInvoice->items->count() > 0)
                @include('rider_invoices.partials.invoice_items_and_totals')
                @endif
            </div>

            @include('rider_invoices.partials.salary_slip_totals_notes', [
            'partyNote' => $partyNote,
            'partyNoteLabel' => $partyNoteLabel,
            'subtotalAmount' => $subtotalAmount,
            'vatAmount' => $vatAmt,
            'totalAmount' => $totalAmt,
            'currency' => $currency,
            'paidAmount' => $paid_amount ?? 0,
            'balanceAmount' => $rider_balance_final ?? 0,
            ])

            @include('rider_invoices.partials.payment_vouchers', [
            'paymentVouchers' => $paymentVouchers ?? collect(),
            'finalAmount' => $finalAmount ?? $totalAmt ?? 0,
            'rider_balance_final' => $rider_balance_final ?? 0,
            'isPdf' => $isPdf ?? null,
            ])
            @else
            <div class="empty">No line items on this invoice.</div>
            @endif

            {{-- DomPDF: fixed mm spacer pushes signatures/terms to the bottom of a short 1-page invoice --}}
            @if(!empty($isPdf) && (float) ($pdfFillSpacerMm ?? 0) > 0)
            <div class="pdf-fill-spacer" style="height: {{ rtrim(rtrim(number_format((float) $pdfFillSpacerMm, 2, '.', ''), '0'), '.') }}mm; line-height: {{ rtrim(rtrim(number_format((float) $pdfFillSpacerMm, 2, '.', ''), '0'), '.') }}mm; font-size: 1px; width: 100%;">&nbsp;</div>
            @endif

            <div class="invoice-print-foot">
                @include('rider_invoices.partials.salary_slip_signatures')

                @include('invoices.partials.tax_invoice_footnotes', [
                'noteCards' => $noteCards,
                'noteGridClass' => $noteGridClass,
                ])
            </div>

            @include('invoices.partials.tax_invoice_footer', ['settings' => $settings])
        </div>
    </div>

    @include('invoices.partials.tax_invoice_print_script', ['isPdf' => $isPdf ?? null])

    @if(empty($isPdf) && empty($deleteRequestPreview))
    <script>
        (function() {
            document.querySelectorAll('.num').forEach(function(el) {
                var raw = el.innerText.trim();
                var num = parseFloat(raw.replace(/,/g, ''));
                if (!isNaN(num) && raw !== '') {
                    var formatted = num.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                    if (el.innerText !== formatted) el.innerText = formatted;
                }
            });

            var templateForm = document.getElementById('riderInvoiceTemplateForm');
            var templateSelect = document.getElementById('template_id');
            if (templateForm && templateSelect) {
                templateSelect.addEventListener('change', function(e) {
                    e.preventDefault();
                    fetch(templateForm.action, {
                            method: 'POST',
                            body: new FormData(templateForm),
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        }).then(function(res) {
                            return res.json();
                        })
                        .then(function(data) {
                            if (data.reload) window.location.reload();
                        }).catch(function() {
                            templateForm.submit();
                        });
                });
            }
        })();
    </script>
    @endif
@if(empty($deleteRequestPreview))
</body>

</html>
@endif
