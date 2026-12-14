{{-- Bold blue salary-slip skin matching reference screenshot (screen + DomPDF). --}}
@php
$ssBrand = $brand ?? ($companyBrand ?? []);
$ssNavy = '#1E4B8E';
$ssBlue = '#2F5FCF';
$ssBlue2 = '#4A84E8';
$ssGrad = "linear-gradient(90deg, {$ssNavy} 0%, {$ssBlue} 55%, {$ssBlue2} 100%)";
$ssLine = '#d7e0ef';
$ssGold = '#F2A900';
$ssPdf = !empty($isPdf);
$ssRadius = '6px';
@endphp
<style>
    .invoice-box {
        --nb-navy: {{ $ssNavy }};
        --nb-blue: {{ $ssBlue }};
        --nb-blue2: {{ $ssBlue2 }};
        {{ $ssPdf ? 'overflow: visible !important;' : '' }}
    }

    /* ===== Party cards: 49|2|49 table, chrome on .party (DomPDF-safe) ===== */
    .invoice-box table.parties-table {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse !important;
        border-spacing: 0 !important;
        margin: 0 0 {{ $ssPdf ? '4px' : '14px' }} 0 !important;
        table-layout: fixed !important;
    }

    .invoice-box table.parties-table td.parties-cell,
    .invoice-box table.parties-table td.parties-gap {
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
        vertical-align: top !important;
        overflow: visible !important;
    }

    .invoice-box table.parties-table td.parties-gap {
        width: 2% !important;
        font-size: 1px !important;
        line-height: 1px !important;
    }

    .invoice-box table.parties-table td.parties-cell {
        width: 49% !important;
    }

    .invoice-box table.parties-table .party,
    .invoice-box table.parties-table .party.alt {
        display: block !important;
        background: #ffffff !important;
        border: 1px solid {{ $ssLine }} !important;
        border-radius: {{ $ssRadius }} !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        /* visible so inset gold on titles is not diagonally clipped */
        overflow: visible !important;
        box-sizing: border-box !important;
    }

    .invoice-box table.parties-table .party-grid {
        padding-top: {{ $ssPdf ? '4px' : '8px' }} !important;
        padding-left: {{ $ssPdf ? '6px' : '14px' }} !important;
        padding-right: {{ $ssPdf ? '6px' : '14px' }} !important;
        padding-bottom: {{ $ssPdf ? '6px' : '12px' }} !important;
        width: auto !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
    }

    .invoice-box .party-title,
    .invoice-box .desc .t,
    .invoice-box .inv-note-title,
    .invoice-box .card-section-title {
        display: block !important;
        width: auto !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: {{ $ssPdf ? '4px 8px 4px 12px' : '9px 14px 9px 16px' }} !important;
        font-size: {{ $ssPdf ? '9px' : '11px' }} !important;
        font-weight: 800 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: #ffffff !important;
        background-color: {{ $ssBlue }} !important;
        background-image: {{ $ssGrad }} !important;
        border: none !important;
        border-left: 4px solid {{ $ssGold }} !important;
        border-radius: {{ $ssRadius }} {{ $ssRadius }} 0 0 !important;
        text-align: left !important;
        box-sizing: border-box !important;
        overflow: visible !important;
        box-shadow: none !important;
    }

    .invoice-box .party-title::after {
        display: none !important;
        content: none !important;
    }

    .invoice-box .party-name {
        margin-top: {{ $ssPdf ? '4px' : '10px' }} !important;
        margin-bottom: {{ $ssPdf ? '2px' : '0' }} !important;
        padding-left: {{ $ssPdf ? '6px' : '14px' }} !important;
        padding-right: {{ $ssPdf ? '6px' : '14px' }} !important;
        font-size: {{ $ssPdf ? '12px' : 'inherit' }} !important;
        color: {{ $ssNavy }} !important;
        white-space: normal !important;
        word-break: break-word !important;
        box-sizing: border-box !important;
        max-width: 100% !important;
    }

    .invoice-box table.party-line {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse !important;
        table-layout: fixed !important;
        margin: 0 0 {{ $ssPdf ? '2px' : '6px' }} 0 !important;
        font-size: {{ $ssPdf ? '9.5px' : 'inherit' }} !important;
    }

    .invoice-box table.party-line td.k {
        width: 32% !important;
        color: #64748b !important;
        font-weight: 500 !important;
        text-align: left !important;
        vertical-align: top !important;
        padding: 0 4px 0 0 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
    }

    .invoice-box table.party-line td.v {
        width: 68% !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        text-align: right !important;
        vertical-align: top !important;
        padding: 0 !important;
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        overflow: hidden !important;
    }

    .invoice-box table.parties-table .party-val {
        display: block !important;
        max-width: 100% !important;
        text-align: right !important;
        white-space: normal !important;
        word-wrap: break-word !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        line-height: 1.3 !important;
    }

    .invoice-box table.parties-table .party-val-badge {
        display: block !important;
        margin-top: 2px !important;
        text-align: right !important;
        max-width: 100% !important;
    }

    .invoice-box table.parties-table .status-badge {
        display: inline-block !important;
        white-space: nowrap !important;
        padding: {{ $ssPdf ? '1px 5px' : '2px 10px' }} !important;
        font-size: {{ $ssPdf ? '8px' : '11px' }} !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }

    /* ===== Description / notes ===== */
    .invoice-box .desc,
    .invoice-box .inv-note-box {
        background: #ffffff !important;
        border: 1px solid {{ $ssLine }} !important;
        border-top: none !important;
        border-radius: {{ $ssRadius }} !important;
        padding: 0 !important;
        overflow: visible !important;
        box-sizing: border-box !important;
        max-width: 100% !important;
    }

    .invoice-box .desc p,
    .invoice-box .inv-note-body {
        padding: {{ $ssPdf ? '5px 8px' : '12px 14px' }} !important;
        color: #64748b !important;
        line-height: {{ $ssPdf ? '1.35' : '1.55' }} !important;
        font-size: {{ $ssPdf ? '10px' : '12.5px' }} !important;
    }

    /* ===== Tables / cards — same chrome as Description (title bar + wrap) ===== */
    .invoice-box .tbl-wrap,
    .invoice-box .rider-template-items .tbl-wrap {
        border: 1px solid {{ $ssLine }} !important;
        border-top: none !important;
        border-radius: {{ $ssRadius }} !important;
        overflow: visible !important;
        margin: 0 0 {{ $ssPdf ? '6px' : '14px' }} !important;
        background: #ffffff;
        box-sizing: border-box !important;
        padding: 0 !important;
    }

    /* Items table has no card-section-title — keep full border */
    .invoice-box .tbl-wrap-items {
        border-top: 1px solid {{ $ssLine }} !important;
        {{ $ssPdf ? 'page-break-inside: auto;' : '' }}
    }

    .invoice-box .tbl-wrap-card,
    .invoice-box .tbl-wrap-payments {
        {{ $ssPdf ? 'page-break-inside: avoid;' : '' }}
    }

    .invoice-box .tbl-wrap-card > table.items-table,
    .invoice-box .tbl-wrap-payments > table.items-table {
        margin: 0 !important;
        border: none !important;
        border-radius: 0 !important;
    }

    /* Column headers: solid blue, square (radius lives on wrap + card-section-title) */
    .invoice-box table.items-table th,
    .invoice-box table.items th,
    .invoice-box .rider-template-items table th,
    .invoice-box .primary-header,
    .invoice-box .secondary-header,
    .invoice-box .light-header,
    .invoice-box .success-highlight,
    .invoice-box .amount-highlight,
    .invoice-box.invoice-layout-modern table.items-table th,
    .invoice-box.invoice-layout-modern .secondary-header,
    .invoice-box.invoice-layout-modern .primary-header,
    .invoice-box.invoice-layout-modern .light-header,
    .invoice-box.invoice-layout-modern .success-highlight,
    .invoice-box.invoice-layout-modern .amount-highlight,
    .invoice-box th.secondary-header[colspan],
    .invoice-box.invoice-layout-modern th.secondary-header[colspan],
    .invoice-box .tbl-wrap-card table.items-table th.col-header,
    .invoice-box .tbl-wrap-payments table.items-table th.col-header,
    .invoice-box .tbl-wrap-items table.items-table th {
        background: {{ $ssBlue }} !important;
        background-color: {{ $ssBlue }} !important;
        background-image: none !important;
        color: #ffffff !important;
        border: none !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
        font-weight: 800 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        border-radius: 0 !important;
        border-left: none !important;
        box-shadow: none !important;
    }

    .invoice-box .tbl-wrap-card table.items-table th.col-header,
    .invoice-box .tbl-wrap-payments table.items-table th.col-header {
        text-align: center !important;
    }

    /* Footer total bars: navy→blue gradient */
    .invoice-box .accent-total,
    .invoice-box.invoice-layout-modern .accent-total,
    .invoice-box tr.accent-total td,
    .invoice-box .accent-total td,
    .invoice-box.invoice-layout-modern tr.accent-total td {
        background-color: {{ $ssBlue }} !important;
        background-image: {{ $ssGrad }} !important;
        color: #ffffff !important;
        border: none !important;
        font-weight: 800 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .invoice-box table.items-table th,
    .invoice-box table.items-table td,
    .invoice-box .rider-template-items table th,
    .invoice-box .rider-template-items table td {
        border-color: #e8eef7 !important;
        padding: {{ $ssPdf ? '2px 3px' : '9px 12px' }} !important;
        font-size: {{ $ssPdf ? '9.5px' : 'inherit' }} !important;
        line-height: {{ $ssPdf ? '1.25' : 'inherit' }} !important;
        white-space: nowrap !important;
    }
    /* Allow long Account / Narration cells to wrap onto a second line */
    .invoice-box table.items-table td.acc,
    .invoice-box table.items-table td.nar,
    .vd-ss-wrap .invoice-box table.items-table td.acc,
    .vd-ss-wrap .invoice-box table.items-table td.nar {
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        word-break: break-word !important;
        vertical-align: top !important;
    }

    /* ===== Totals column ===== */
    .invoice-box .app-currency-icon {
        display: inline-block !important;
        height: 1em !important;
        width: auto !important;
        max-height: 1em !important;
        max-width: 1.75em !important;
        vertical-align: -0.15em !important;
        object-fit: contain !important;
    }

    .invoice-box .inv-totals-area {
        margin-top: {{ $ssPdf ? '4px' : '8px' }} !important;
        align-items: stretch !important;
        {{ $ssPdf ? 'height: auto !important; min-height: 0 !important;' : '' }}
    }

    .invoice-box .inv-note-box {
        {{ $ssPdf ? 'height: auto !important; min-height: 0 !important;' : '' }}
    }

    .invoice-box .inv-totals-row {
        padding: {{ $ssPdf ? '3px 2px' : '8px 2px' }} !important;
        border-bottom: none !important;
    }

    .invoice-box .inv-totals-row .k {
        color: #64748b !important;
        font-weight: 500 !important;
    }

    .invoice-box .inv-totals-row .v {
        color: #0f172a !important;
        font-weight: 700 !important;
    }

    .invoice-box .inv-totals-row-grand {
        padding: {{ $ssPdf ? '6px 0' : '8px 0' }} !important;
    }

    .invoice-box .inv-grand {
        background-color: {{ $ssBlue }} !important;
        background-image: {{ $ssGrad }} !important;
        border-left: 4px solid {{ $ssGold }} !important;
        border-radius: {{ $ssRadius }} !important;
        padding: {{ $ssPdf ? '6px 8px 6px 12px' : '13px 16px 13px 18px' }} !important;
        box-shadow: none !important;
        overflow: visible !important;
        box-sizing: border-box !important;
    }

    .invoice-box .inv-grand .k {
        color: #ffffff !important;
        font-size: {{ $ssPdf ? '9px' : '12px' }} !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.06em;
    }

    .invoice-box .inv-grand .v {
        color: #ffffff !important;
        font-size: {{ $ssPdf ? '12px' : '18px' }} !important;
        font-weight: 800 !important;
    }

    /* Foot flows with content — avoid orphaning Terms via spacing, not forced breaks */
    .invoice-box .invoice-print-foot {
        margin-top: {{ $ssPdf ? '4px' : '0' }};
    }

    .invoice-box .invoice-print-foot .inv-footnotes {
        margin-top: {{ $ssPdf ? '4px' : '12px' }} !important;
        margin-bottom: 0 !important;
    }

    @if($ssPdf)
    .invoice-box .ri-ss-signs,
    .invoice-box .inv-footnotes,
    .invoice-box .invoice-print-foot {
        page-break-inside: auto !important;
        page-break-before: auto !important;
    }
    @endif

    /* ===== Signature row: [stamp space] → [line] → [label] ===== */
    .ri-ss-signs {
        display: table;
        width: 100%;
        table-layout: fixed;
        margin: {{ $ssPdf ? '6px' : '36px' }} 0 {{ $ssPdf ? '4px' : '16px' }};
        border-collapse: separate;
        border-spacing: {{ $ssPdf ? '12px' : '28px' }} 0;
    }

    .ri-ss-signs .cell {
        display: table-cell;
        width: 33.33%;
        text-align: center;
        vertical-align: bottom;
        padding-top: 0;
        border-top: 0;
        font-size: {{ $ssPdf ? '9px' : '12px' }};
        font-weight: 600;
        color: #475569;
    }

    .ri-ss-signs .ri-ss-stamp {
        display: block;
        height: {{ $ssPdf ? '28px' : '64px' }};
        width: 100%;
    }

    .ri-ss-signs .ri-ss-line {
        display: block;
        width: 100%;
        border-top: 1px solid #94a3b8;
        margin: 0 0 4px;
        height: 0;
        overflow: hidden;
    }

    .ri-ss-signs .ri-ss-label {
        display: block;
        line-height: 1.25;
    }

    /* Browser print: compact spacing; long invoices spill to next page */
    @if(!$ssPdf)
    @@media print {
        @@page {
            size: A4 portrait;
            margin: 3mm 5mm 5mm 5mm;
        }

        html, body {
            height: auto !important;
            min-height: 0 !important;
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 11px !important;
            line-height: 1.3 !important;
        }

        .invoice-box {
            max-width: 100% !important;
            width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
            box-shadow: none !important;
            margin: 0 !important;
            overflow: visible !important;
            box-sizing: border-box !important;
            font-size: 11px !important;
            line-height: 1.3 !important;
        }

        .invoice-box .sheet {
            display: block !important;
            min-height: 0 !important;
            height: auto !important;
            box-sizing: border-box !important;
            padding: 2px 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            overflow: visible !important;
        }

        .invoice-box .hdr {
            margin-bottom: 6px !important;
            padding-bottom: 6px !important;
        }

        .invoice-box .parties,
        .invoice-box table.parties-table {
            margin-bottom: 6px !important;
            border-collapse: collapse !important;
            border-spacing: 0 !important;
        }

        .invoice-box table.parties-table td.parties-cell,
        .invoice-box table.parties-table td.parties-gap {
            border: none !important;
            padding: 0 !important;
        }

        .invoice-box .party-title,
        .invoice-box .desc .t,
        .invoice-box .inv-note-title,
        .invoice-box .card-section-title {
            padding: 4px 8px 4px 12px !important;
            font-size: 9px !important;
            border-left: 4px solid {{ $ssGold }} !important;
            border-radius: {{ $ssRadius }} {{ $ssRadius }} 0 0 !important;
            background-image: {{ $ssGrad }} !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .invoice-box .tbl-wrap-payments table.items-table th.col-header,
        .invoice-box .tbl-wrap-items table.items-table th {
            border-radius: 0 !important;
            border-left: none !important;
        }

        .invoice-box .tbl-wrap-card,
        .invoice-box .tbl-wrap-payments {
            overflow: visible !important;
            border-radius: {{ $ssRadius }} !important;
            border-top: none !important;
        }

        .invoice-box .party-name,
        .invoice-box .party-grid,
        .invoice-box table.parties-table .party-grid {
            padding-left: 6px !important;
            padding-right: 6px !important;
            overflow: hidden !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }

        .invoice-box table.parties-table .party,
        .invoice-box table.parties-table .party.alt {
            overflow: hidden !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .invoice-box table.party-line td.v,
        .invoice-box table.parties-table .party-val {
            white-space: normal !important;
            word-wrap: break-word !important;
            word-break: break-word !important;
            overflow: hidden !important;
        }

        .invoice-box .party-name {
            margin-top: 4px !important;
            margin-bottom: 2px !important;
            font-size: 12px !important;
        }

        .invoice-box .party-grid {
            padding-bottom: 6px !important;
        }

        .invoice-box .party-line {
            margin-bottom: 2px !important;
            font-size: 10px !important;
        }

        .invoice-box .desc {
            margin-bottom: 6px !important;
        }

        .invoice-box .desc p,
        .invoice-box .inv-note-body {
            padding: 5px 8px !important;
            font-size: 10px !important;
            line-height: 1.35 !important;
        }

        .invoice-box .tbl-wrap-items,
        .invoice-box .rider-template-items .tbl-wrap-items {
            overflow: visible !important;
            max-width: 100% !important;
            margin-bottom: 6px !important;
        }

        .invoice-box .tbl-wrap-card,
        .invoice-box .tbl-wrap-payments {
            overflow: visible !important;
            border-radius: {{ $ssRadius }} !important;
            max-width: 100% !important;
            margin-bottom: 6px !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .invoice-box .tbl-wrap-items {
            page-break-inside: auto !important;
            break-inside: auto !important;
        }

        .invoice-box table.items-table {
            table-layout: fixed !important;
            width: 100% !important;
            max-width: 100% !important;
            margin-bottom: 0 !important;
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
            word-wrap: normal !important;
            overflow-wrap: normal !important;
        }
        .invoice-box table.items-table td.acc,
        .invoice-box table.items-table td.nar,
        .vd-ss-wrap .invoice-box table.items-table td.acc,
        .vd-ss-wrap .invoice-box table.items-table td.nar {
            white-space: normal !important;
            overflow-wrap: anywhere !important;
            word-break: break-word !important;
            word-wrap: break-word !important;
            vertical-align: top !important;
        }

        .invoice-box .inv-totals-area {
            margin-top: 4px !important;
        }

        .invoice-box .inv-totals-row {
            padding: 3px 2px !important;
        }

        .invoice-box .inv-grand {
            padding: 6px 8px !important;
        }

        .invoice-box .inv-grand .k {
            font-size: 9px !important;
        }

        .invoice-box .inv-grand .v {
            font-size: 12px !important;
        }

        .invoice-box .ri-ss-signs,
        .invoice-box .invoice-print-foot {
            margin-top: 14px !important;
            margin-bottom: 6px !important;
            width: 100% !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .invoice-box .invoice-print-foot .ri-ss-signs {
            margin-top: 0 !important;
        }

        .invoice-box .ri-ss-signs .cell {
            padding-top: 0 !important;
            border-top: 0 !important;
            font-size: 9px !important;
        }

        .invoice-box .ri-ss-signs .ri-ss-stamp {
            height: 40px !important;
        }

        .invoice-box .ri-ss-signs .ri-ss-line {
            margin-bottom: 3px !important;
        }

        .invoice-box .inv-footnotes {
            margin-top: 6px !important;
        }

        .controls, .no-print {
            display: none !important;
        }
    }
    @endif
</style>
