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
$ssRadius = $ssPdf ? '0' : '10px';
@endphp
<style>
    .invoice-box {
        --nb-navy: {{ $ssNavy }};
        --nb-blue: {{ $ssBlue }};
        --nb-blue2: {{ $ssBlue2 }};
    }

    /* ===== Party cards ===== */
    .invoice-box .parties > .party,
    .invoice-box .parties > .party.alt {
        background: #ffffff !important;
        border: 1px solid {{ $ssLine }} !important;
        border-top: none !important;
        border-radius: {{ $ssRadius }} !important;
        padding: 0 !important;
        overflow: hidden;
    }

    .invoice-box .party-title,
    .invoice-box .desc .t,
    .invoice-box .inv-note-title {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: {{ $ssPdf ? '7px 12px' : '9px 14px' }} !important;
        font-size: {{ $ssPdf ? '8.5px' : '11px' }} !important;
        font-weight: 800 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: #ffffff !important;
        background-color: {{ $ssBlue }} !important;
        background-image: {{ $ssGrad }} !important;
        border: none !important;
        border-left: 4px solid {{ $ssGold }} !important;
        text-align: left !important;
        box-sizing: border-box;
    }

    .invoice-box .party-title::after {
        display: none !important;
        content: none !important;
    }

    .invoice-box .party-name,
    .invoice-box .party-grid {
        padding-left: {{ $ssPdf ? '10px' : '14px' }};
        padding-right: {{ $ssPdf ? '10px' : '14px' }};
    }

    .invoice-box .party-name {
        margin-top: {{ $ssPdf ? '8px' : '10px' }} !important;
        color: {{ $ssNavy }} !important;
    }

    .invoice-box .party-grid {
        padding-bottom: {{ $ssPdf ? '8px' : '12px' }};
    }

    /* ===== Description / notes ===== */
    .invoice-box .desc,
    .invoice-box .inv-note-box {
        background: #ffffff !important;
        border: 1px solid {{ $ssLine }} !important;
        border-top: none !important;
        border-radius: {{ $ssRadius }} !important;
        padding: 0 !important;
        overflow: hidden;
    }

    .invoice-box .desc p,
    .invoice-box .inv-note-body {
        padding: {{ $ssPdf ? '8px 12px' : '12px 14px' }} !important;
        color: #64748b !important;
        line-height: 1.55 !important;
        font-size: {{ $ssPdf ? '9.5px' : '12.5px' }} !important;
    }

    /* ===== Tables / cards ===== */
    .invoice-box .tbl-wrap,
    .invoice-box .rider-template-items .tbl-wrap {
        border: 1px solid {{ $ssLine }} !important;
        border-radius: {{ $ssRadius }} !important;
        overflow: hidden;
        margin: 0 0 {{ $ssPdf ? '10px' : '14px' }} !important;
        background: #ffffff;
    }

    /* Column headers + Deductions/Additions title row: solid blue */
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
    .invoice-box.invoice-layout-modern th.secondary-header[colspan] {
        background: {{ $ssBlue }} !important;
        background-color: {{ $ssBlue }} !important;
        background-image: none !important;
        color: #ffffff !important;
        border: none !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
        font-weight: 800 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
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

    .invoice-box table.items-table td,
    .invoice-box .rider-template-items table td {
        border-color: #e8eef7 !important;
        padding: {{ $ssPdf ? '6px 10px' : '9px 12px' }} !important;
    }

    /* ===== Totals column ===== */
    .invoice-box .inv-totals-area {
        margin-top: {{ $ssPdf ? '6px' : '8px' }} !important;
        align-items: stretch !important;
    }

    .invoice-box .inv-totals-row {
        padding: {{ $ssPdf ? '6px 4px' : '8px 2px' }} !important;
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
        border-radius: {{ $ssPdf ? '4px' : '10px' }} !important;
        padding: {{ $ssPdf ? '9px 12px' : '13px 16px' }} !important;
        box-shadow: none !important;
    }

    .invoice-box .inv-grand .k {
        color: #ffffff !important;
        font-size: {{ $ssPdf ? '9.5px' : '12px' }} !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.06em;
    }

    .invoice-box .inv-grand .v {
        color: #ffffff !important;
        font-size: {{ $ssPdf ? '13px' : '18px' }} !important;
        font-weight: 800 !important;
    }

    /* ===== Signature row: [stamp space] → [line] → [label] ===== */
    .ri-ss-signs {
        display: table;
        width: 100%;
        table-layout: fixed;
        margin: {{ $ssPdf ? '24px' : '36px' }} 0 {{ $ssPdf ? '12px' : '16px' }};
        border-collapse: separate;
        border-spacing: {{ $ssPdf ? '16px' : '28px' }} 0;
    }

    .ri-ss-signs .cell {
        display: table-cell;
        width: 33.33%;
        text-align: center;
        vertical-align: bottom;
        padding-top: 0;
        border-top: 0;
        font-size: {{ $ssPdf ? '7.5px' : '12px' }};
        font-weight: 600;
        color: #475569;
    }

    .ri-ss-signs .ri-ss-stamp {
        display: block;
        height: {{ $ssPdf ? '48px' : '64px' }};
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

    /* Browser print: always fill one full A4 page; signatures/terms at bottom */
    @if(!$ssPdf)
    @@media print {
        @@page {
            size: A4 portrait;
            margin: 6mm;
        }

        html, body {
            height: 100% !important;
            min-height: 100% !important;
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .invoice-box {
            max-width: none !important;
            width: 100% !important;
            min-height: 285mm !important;
            height: auto !important;
            box-shadow: none !important;
            margin: 0 !important;
        }

        .invoice-box .sheet {
            display: flex !important;
            flex-direction: column !important;
            min-height: 285mm !important;
            height: 285mm !important;
            box-sizing: border-box !important;
            padding: 8px 10px !important;
        }

        .invoice-box .ri-ss-signs,
        .invoice-box .invoice-print-foot {
            margin-top: auto !important;
            margin-bottom: 10px !important;
            width: 100% !important;
        }

        .invoice-box .invoice-print-foot .ri-ss-signs {
            margin-top: 0 !important;
        }

        .invoice-box .ri-ss-signs .cell {
            padding-top: 0 !important;
            border-top: 0 !important;
        }

        .invoice-box .ri-ss-signs .ri-ss-stamp {
            height: 56px !important;
        }

        .invoice-box .ri-ss-signs .ri-ss-line {
            margin-bottom: 4px !important;
        }

        .invoice-box .inv-footnotes {
            margin-top: 8px !important;
        }

        .controls, .no-print {
            display: none !important;
        }
    }
    @endif
</style>
