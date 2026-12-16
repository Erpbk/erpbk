{{--
  Shared Fixed-Asset-style shell for voucher documents (PV / RV / JV / rider / visa).
  Pair with: invoices.partials.tax_invoice_styles + rider_invoices.partials.salary_slip_styles
--}}
@php
  $isPdfMode = !empty($isPdf) || request()->boolean('print');
@endphp
<style>
  .vd-ss-wrap { padding: {{ $isPdfMode ? '0' : '2px 0 8px' }}; }
  .vd-ss-wrap .invoice-box {
    max-width: {{ $isPdfMode ? 'none' : '920px' }};
    margin: 0 auto;
    box-shadow: {{ $isPdfMode ? 'none' : '0 1px 2px rgba(15,23,42,.04), 0 16px 40px rgba(15,23,42,.06)' }};
    border: {{ $isPdfMode ? 'none' : '1px solid #e5ebf5' }};
    border-radius: {{ $isPdfMode ? '0' : '10px' }};
    overflow: hidden;
    background: #fff;
  }
  .vd-ss-wrap .invoice-box .sheet { padding: {{ $isPdfMode ? '14px 16px 16px' : '18px 18px 16px' }}; }
  .vd-ss-wrap .items-table {
    table-layout: fixed !important;
    width: 100% !important;
  }
  .vd-ss-wrap .items-table .num {
    text-align: right;
    font-variant-numeric: tabular-nums;
    white-space: nowrap !important;
    width: 18%;
    min-width: 5.5rem;
    padding-left: 10px !important;
  }
  .vd-ss-wrap .items-table .ctr { text-align: center; width: 7%; }
  /* Billing Month needs more than .ctr (7%) or it collides with Amount Paid */
  .vd-ss-wrap .items-table th.bm,
  .vd-ss-wrap .items-table td.bm {
    text-align: center;
    width: 16%;
    min-width: 6.5rem;
    white-space: nowrap !important;
    padding-left: 8px !important;
    padding-right: 8px !important;
  }
  .vd-ss-wrap .items-table thead th {
    white-space: nowrap !important;
    letter-spacing: 0.02em;
  }
  /* Long account / narration wrap to next line (override salary_slip nowrap) */
  .vd-ss-wrap .invoice-box table.items-table td.acc,
  .vd-ss-wrap .invoice-box table.items-table .acc,
  .vd-ss-wrap .items-table td.acc,
  .vd-ss-wrap .items-table .acc {
    text-align: left !important;
    width: 36%;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: break-word !important;
    vertical-align: top !important;
    font-size: 11.5px;
    line-height: 1.35;
  }
  .vd-ss-wrap .invoice-box table.items-table td.nar,
  .vd-ss-wrap .invoice-box table.items-table .nar,
  .vd-ss-wrap .items-table td.nar,
  .vd-ss-wrap .items-table .nar {
    text-align: left !important;
    width: 39%;
    max-width: none;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: break-word !important;
    vertical-align: top !important;
    font-size: 11.5px;
    line-height: 1.35;
  }
  /* Compact narration — title bar + one short content row */
  .vd-ss-wrap .desc {
    margin: 0 0 10px !important;
  }
  .vd-ss-wrap .desc .t {
    padding: 6px 12px !important;
    font-size: 11px !important;
    line-height: 1.2 !important;
  }
  .vd-ss-wrap .desc p,
  .vd-ss-wrap .desc .inv-note-body {
    margin: 0 !important;
    padding: 6px 12px !important;
    font-size: 12px !important;
    line-height: 1.35 !important;
    min-height: 0 !important;
    max-height: none !important;
    white-space: normal !important;
    overflow-wrap: anywhere;
    word-break: break-word;
  }
  .vd-ss-wrap .vd-doc-link {
    color: #2F5FCF;
    font-weight: 700;
    text-decoration: none;
  }
  .vd-ss-wrap .vd-doc-link:hover { text-decoration: underline; }
  /* Amount in Words / Attachments — same blue header bar as Narration */
  .vd-ss-wrap .vd-words,
  .vd-ss-wrap .vd-attach {
    margin: 12px 0 0;
    padding: 0 !important;
    border: 1px solid #d7e0ef !important;
    border-top: none !important;
    border-radius: 6px !important;
    overflow: hidden;
    background: #fff !important;
    font-size: 12.5px;
    color: #334155;
  }
  .vd-ss-wrap .vd-attach { margin-top: 10px; }
  .vd-ss-wrap .vd-words .t,
  .vd-ss-wrap .vd-attach .t,
  .vd-ss-wrap .vd-words > strong,
  .vd-ss-wrap .vd-attach > strong {
    display: block !important;
    margin: 0 !important;
    padding: 6px 12px !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    letter-spacing: .08em !important;
    text-transform: uppercase !important;
    color: #ffffff !important;
    background-color: #2F5FCF !important;
    background-image: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border: none !important;
    border-left: 4px solid #F2A900 !important;
    border-radius: 6px 6px 0 0 !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  .vd-ss-wrap .vd-words > p,
  .vd-ss-wrap .vd-attach > p,
  .vd-ss-wrap .vd-words .vd-body,
  .vd-ss-wrap .vd-attach .vd-body {
    margin: 0 !important;
    padding: 8px 12px !important;
    font-size: 12.5px !important;
    line-height: 1.4 !important;
    color: #334155 !important;
    background: #fff !important;
  }
  .vd-ss-wrap .party-val-link {
    color: #2F5FCF;
    font-weight: 700;
  }
  @media print {
    .vd-ss-wrap .invoice-box {
      box-shadow: none !important;
      border: none !important;
      border-radius: 0 !important;
      max-width: none !important;
    }
    .vd-ss-wrap .invoice-box table.items-table td.acc,
    .vd-ss-wrap .invoice-box table.items-table td.nar,
    .vd-ss-wrap .items-table td.acc,
    .vd-ss-wrap .items-table td.nar {
      white-space: normal !important;
      overflow-wrap: anywhere !important;
      word-break: break-word !important;
    }
    .no-print { display: none !important; }
  }
</style>
