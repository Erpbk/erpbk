{{-- Bike registration expenses page, styled like rider visa expenses. --}}
@php
$totalUnpaid = $expenseTotals['totalUnpaid'] ?? 0;
$totalPaid = $expenseTotals['totalPaid'] ?? 0;
$unpaidCount = $expenseTotals['unpaidCount'] ?? 0;
$paidCount = $expenseTotals['paidCount'] ?? 0;
$plate = optional($account->bike)->plate;
$subtitle = $plate
    ? 'Registration expenses for vehicle ' . $plate . '.'
    : 'Registration expenses for ' . ($account->name ?: 'this account') . '.';
$printCompany = view()->shared('currentCompany') ?? null;
$printLogo = trim((string) ($companyLogoUrl ?? ''));
if ($printLogo === '' && !empty($printCompany?->logo)) {
    $printLogo = \App\Support\PublicStorageDisk::url($printCompany->logo) ?: storage_url($printCompany->logo);
}
$printBrand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
if ($printBrand === '') {
    $printBrand = trim((string) ($printCompany->name ?? 'Company'));
    $printBrand = explode(' ', $printBrand)[0] ?: 'Company';
}
$ticketPrintMeta = [
    'company' => [
        'name' => trim((string) ($printCompany->name ?? \App\Helpers\Common::getSetting('company_name') ?? config('app.name') ?? 'Company')),
        'brand' => $printBrand,
        'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
        'logo' => $printLogo,
        'trn' => trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? $printCompany->ntn_number ?? '')),
        'tel' => trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? '')),
        'email' => trim((string) (\App\Helpers\Common::getSetting('company_email') ?? '')),
        'address' => trim((string) (\App\Helpers\Common::getSetting('company_address') ?? '')),
    ],
    'plate' => $plate ?: ($account->name ?: ''),
    'bikeCode' => in_array(trim((string) (optional($account->bike)->bike_code ?? '')), ['', '0'], true) ? '' : trim((string) optional($account->bike)->bike_code),
    'model' => trim((string) (optional($account->bike)->model ?? '')),
    'issued' => now()->format('d M Y'),
];
@endphp

<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<style>
  body:has(.br-expenses-page) .bike-view-layout {
    display: grid !important;
    grid-template-columns: 310px minmax(0, 1fr);
    gap: 22px;
    align-items: start;
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100%;
    zoom: 0.8;
  }
  body:has(.br-expenses-page) .content-wrapper .bike-info-section.card {
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    overflow: visible !important;
  }
  .br-expenses-page .dropdown {
    position: relative;
  }
  body:has(.br-expenses-page) .bike-view-layout > [class*="col-"] {
    width: auto !important;
    max-width: none !important;
    flex: none !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
  }
  body:has(.br-expenses-page) .bike-view-layout > .order-2 {
    min-width: 0;
  }
  @media (max-width: 999.98px) {
    body:has(.br-expenses-page) .bike-view-layout {
      grid-template-columns: 1fr;
    }
  }
  .br-expenses-page .br-expenses-card {
    background: transparent;
    border: 1px solid #E0ECFF;
    border-radius: 16px;
    overflow: visible;
    box-shadow: none;
  }
  .br-expenses-page .br-expenses-card > .nb-wave-banner {
    border-radius: 16px 16px 0 0;
  }
  .br-expenses-page .nb-wave-banner__title,
  .br-expenses-page .nb-wave-banner__sub {
    color: #fff !important;
  }
  .br-expenses-page .br-expenses-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    padding: 12px 0;
  }
  .br-expenses-page .br-expenses-search {
    position: relative;
    width: 210px;
  }
  .br-expenses-page .br-expenses-search input {
    width: 100%;
    height: 36px;
    border: 1px solid #C9DAFB;
    border-radius: 9px;
    padding: 0 34px 0 12px;
    background: #fff;
    color: #1E293B;
    font-size: 13px;
  }
  .br-expenses-page .br-expenses-search i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
  }
  .br-expenses-page .br-expenses-acts {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-left: auto;
  }
  .br-expenses-page .rider-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 7px 12px;
    border: 1px solid #93C5FD;
    border-radius: 9px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    color: #2563EB;
    font-weight: 700;
    font-size: 13.5px;
    line-height: 1.25;
    text-decoration: none;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    cursor: pointer;
  }
  .br-expenses-page .br-expenses-body {
    padding: 0 0 16px;
  }
  .br-expenses-page .br-expenses-table {
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    max-width: 100%;
  }
  .br-expenses-page .module-list,
  .br-expenses-page .module-list .rl-tbox {
    border: 0 !important;
    border-radius: 0 !important;
    overflow: visible !important;
    max-width: 100%;
    width: 100%;
    max-height: none;
  }
  .br-expenses-page #bikeRegistrationDataTable {
    width: 100% !important;
    max-width: 100%;
    table-layout: fixed;
  }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(1),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(1) { width: 12%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(2),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(2) { width: 12%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(3),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(3) { width: 22%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(4),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(4) { width: 9%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(5),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(5) { width: 13%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(6),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(6) { width: 12%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(7),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(7) { width: 12%; }
  .br-expenses-page #bikeRegistrationDataTable th:nth-child(8),
  .br-expenses-page #bikeRegistrationDataTable td:nth-child(8) { width: 8%; }
  .br-expenses-page .module-list .table thead th {
    background: #dbeafe !important;
    color: #1e3a8a !important;
    text-transform: uppercase;
    font-size: 11px !important;
    font-weight: 700 !important;
    letter-spacing: .02em;
    white-space: nowrap;
    border-bottom-color: #D5DEEC !important;
  }
  .br-expenses-page .module-list .table tbody td.visa-status-flow {
    position: relative;
    overflow: visible !important;
    white-space: normal;
    text-align: center;
    vertical-align: middle;
    padding-top: 10px !important;
    padding-bottom: 26px !important;
  }
  .br-expenses-page .module-list .table tbody td.visa-status-flow.is-last {
    padding-bottom: 10px !important;
  }
  .br-expenses-page .visa-status-bdg {
    position: relative;
    z-index: 2;
    display: inline-block;
    max-width: 100%;
    font-weight: 700;
    font-size: 11.5px;
    padding: 5px 8px;
    border-radius: 8px;
    background: #eef4ff !important;
    color: #1e3a8a !important;
    border: 1px solid #bfdbfe !important;
    line-height: 1.25;
    white-space: nowrap;
  }
  .br-expenses-page .visa-status-flow::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 10px;
    width: 0;
    height: 12px;
    border-left: 2px dashed #94a3b8;
    transform: translateX(-1px);
    z-index: 1;
    pointer-events: none;
  }
  .br-expenses-page .visa-status-flow::before {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 2px;
    transform: translateX(-6px);
    border: 6px solid transparent;
    border-top: 8px solid #94a3b8;
    border-bottom: 0;
    z-index: 1;
    pointer-events: none;
  }
  .br-expenses-page .visa-status-flow.is-last::after,
  .br-expenses-page .visa-status-flow.is-last::before {
    display: none !important;
  }
  .br-expenses-page .visa-status-flow.is-done::after {
    border-left: 2.5px solid #16a34a;
  }
  .br-expenses-page .visa-status-flow.is-done::before {
    border-top-color: #16a34a;
  }
  .br-expenses-page .visa-status-flow.is-done .visa-status-bdg {
    background: #dcfce7 !important;
    color: #15803d !important;
    border-color: #86efac !important;
  }
  .br-expenses-page .visa-status-flow.is-done .visa-status-bdg::before {
    content: "✓ ";
    font-weight: 700;
  }
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action .btn {
    border: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    border-radius: 999px !important;
  }
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action .btn::after,
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action .btn::before {
    display: none !important;
  }
  .br-expenses-page .module-list .table thead th .ar {
    opacity: 0.45;
    margin-left: 3px;
    font-size: 10px;
  }
  .br-expenses-page .module-list .table thead th,
  .br-expenses-page .module-list .table tbody td {
    padding-left: 4px !important;
    padding-right: 4px !important;
    white-space: nowrap;
  }
  .br-expenses-page .module-list .table thead th:nth-child(3) {
    white-space: nowrap;
  }
  .br-expenses-page .module-list .table tbody td {
    vertical-align: middle;
    padding-top: 10px !important;
    padding-bottom: 10px !important;
    background: #fff !important;
  }
  .br-expenses-page .module-list .rl-tbox tbody tr:nth-child(even) td,
  .br-expenses-page .module-list .rl-tbox tbody tr:hover td {
    background: #fff !important;
  }
  .br-expenses-page .module-list .table tbody td.visa-status-flow {
    padding-bottom: 26px !important;
  }
  .br-expenses-page .module-list .table tbody td.visa-status-flow.is-last {
    padding-bottom: 10px !important;
  }
  .br-expenses-page .badge-payment-paid,
  .br-expenses-page .badge-payment-unpaid {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
  }
  .br-expenses-page .badge-payment-paid {
    background: #DCFCE7;
    color: #15803D;
  }
  .br-expenses-page .badge-payment-unpaid {
    background: #FEE2E2;
    color: #B91C1C;
  }
  .br-expenses-page #bikeRegistrationDataTable th.rl-pin-action,
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action {
    position: sticky;
    right: 0;
    z-index: 4;
    background: #fff;
    min-width: 72px;
    width: 72px;
  }
  .br-expenses-page #bikeRegistrationDataTable thead th.rl-pin-action {
    z-index: 6;
    background: #dbeafe !important;
  }
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action {
    overflow: visible;
  }
  .br-expenses-page #bikeRegistrationDataTable td.rl-pin-action .dropdown-menu {
    z-index: 1085;
  }
  .br-expenses-page #bikeRegistrationDataTable tbody tr:has(.dropdown-menu.show) td.rl-pin-action {
    z-index: 30;
  }
  .br-expenses-page .rl-pager,
  .br-expenses-page .global-pagination-container {
    margin: 0;
    border-radius: 0;
  }
</style>

<div class="card br-expenses-card mb-4" id="br-registration-expenses-card">
  <div class="nb-wave-banner">
    <div class="nb-wave-banner__brand">
      <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-id"></i></div>
      <div>
        <h2 class="nb-wave-banner__title">Bike Registration</h2>
        <p class="nb-wave-banner__sub">{{ $subtitle }}</p>
      </div>
    </div>
    <div class="nb-wave-banner__stats">
      <div class="nb-wave-banner__stat is-danger">
        <div class="nb-wave-banner__stat-value" id="br-total-unpaid">{{ \App\Helpers\Number::format((float) $totalUnpaid, 2) }}</div>
        <div class="nb-wave-banner__stat-label">Unpaid Amount</div>
      </div>
      <div class="nb-wave-banner__stat is-success">
        <div class="nb-wave-banner__stat-value" id="br-total-paid">{!! \App\Helpers\Currency::format((float) $totalPaid, 2) !!}</div>
        <div class="nb-wave-banner__stat-label">Paid Amount</div>
      </div>
      <div class="nb-wave-banner__stat is-warning">
        <div class="nb-wave-banner__stat-value" id="br-count-unpaid">{{ (int) $unpaidCount }}</div>
        <div class="nb-wave-banner__stat-label">Unpaid Expenses</div>
      </div>
      <div class="nb-wave-banner__stat is-info">
        <div class="nb-wave-banner__stat-value" id="br-count-paid">{{ (int) $paidCount }}</div>
        <div class="nb-wave-banner__stat-label">Paid Expenses</div>
      </div>
    </div>
  </div>

  <div class="br-expenses-bar">
    <div class="br-expenses-search">
      <input type="search" id="br-expense-search" placeholder="Quick Search..." autocomplete="off" aria-label="Quick search expenses">
      <i class="ti ti-search"></i>
    </div>
    <div class="br-expenses-acts">
      <button type="button" class="rider-btn" id="br-expense-print">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" id="br-expense-pdf">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
      @can('bikes_registration_create')
      <a class="rider-btn show-modal"
        href="javascript:void(0);"
        data-action="{{ route('BikeRegistration.create', $account->id) }}"
        data-size="lg"
        data-title="New registration expense">
        <i class="ti ti-plus"></i>Expense
      </a>
      @endcan
    </div>
  </div>

  <div class="br-expenses-body">
    <div class="br-expenses-table">
      <div id="table-data">
        @include('bike_registration.table', ['data' => $data])
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    var plate = @json($plate ?: ($account->name ?: ''));
    var printMeta = @json($ticketPrintMeta);
    function esc(value) {
      return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }
    function ticketRowsHtml() {
      var table = document.getElementById('bikeRegistrationDataTable');
      if (!table) return '';
      var headers = Array.from(table.querySelectorAll('thead th'));
      var drop = [];
      headers.forEach(function (th, i) {
        var label = (th.textContent || '').replace(/[⇅↑↓]/g, '').replace(/\s+/g, ' ').trim().toLowerCase();
        if (label === 'action' || label === 'actions') drop.push(i);
      });
      var labels = headers.map(function (th) {
        return (th.textContent || '').replace(/[⇅↑↓]/g, '').replace(/\s+/g, ' ').trim();
      });
      var amountIdx = labels.findIndex(function (label) { return /^amount$/i.test(label); });
      var statusIdx = labels.findIndex(function (label) { return /registration status/i.test(label); });
      var payIdx = labels.findIndex(function (label) { return /payment status/i.test(label); });
      var head = labels.map(function (label, i) {
        if (drop.indexOf(i) !== -1) return '';
        var cls = i === amountIdx ? ' class="num"' : '';
        return '<th' + cls + '>' + esc(label) + '</th>';
      }).join('');
      var total = 0;
      var rows = Array.from(table.querySelectorAll('tbody tr')).filter(function (row) {
        return row.style.display !== 'none' && !row.classList.contains('dataTables_empty');
      }).map(function (row) {
        var paid = /paid/i.test(((row.children[payIdx] || {}).textContent || '')) && !/unpaid/i.test(((row.children[payIdx] || {}).textContent || ''));
        var cells = Array.from(row.children).map(function (td, i) {
          if (drop.indexOf(i) !== -1) return '';
          var clone = td.cloneNode(true);
          clone.querySelectorAll('a.js-edit-br-field, a.show-modal, i, input, button, .dropdown').forEach(function (el) { el.remove(); });
          var text = (clone.textContent || '').replace(/\s+/g, ' ').trim() || '-';
          if (i === amountIdx) {
            var amount = parseFloat(text.replace(/,/g, ''));
            if (!isNaN(amount)) total += amount;
            return '<td class="num">' + esc(text) + '</td>';
          }
          if (i === statusIdx) {
            return '<td><span class="ticket' + (paid ? ' is-paid' : '') + '">' + esc(text) + '</span></td>';
          }
          if (i === payIdx) {
            return '<td><span class="pay ' + (paid ? 'paid' : 'unpaid') + '">' + esc(text) + '</span></td>';
          }
          return '<td>' + esc(text) + '</td>';
        }).join('');
        return cells ? '<tr>' + cells + '</tr>' : '';
      }).filter(Boolean).join('');
      if (!rows) return '';
      var colCount = labels.filter(function (_, i) { return drop.indexOf(i) === -1; }).length;
      var totalCells = '';
      for (var c = 0; c < colCount; c++) {
        if (c === amountIdx) totalCells += '<td class="num">' + esc(total.toFixed(2)) + '</td>';
        else if (c === amountIdx - 1) totalCells += '<td class="total-label">Total</td>';
        else totalCells += '<td></td>';
      }
      return '<table><thead><tr>' + head + '</tr></thead><tbody>' + rows + '<tr class="total">' + totalCells + '</tr></tbody></table>';
    }
    function letterheadHtml() {
      var company = printMeta.company || {};
      var lines = [];
      if (company.trn) lines.push('TRN: ' + company.trn);
      if (company.tel) lines.push('Tel: ' + company.tel);
      if (company.email) lines.push('Email: ' + company.email);
      if (company.address) lines.push(company.address);
      var brand = '<b>' + esc(company.brand || 'COMPANY') + '</b><small>' + esc(company.tagline || '') + '</small>';
      var logo = company.logo
        ? '<img src="' + esc(company.logo) + '" alt="" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'block\'"><span style="display:none">' + brand + '</span>'
        : brand;
      return '<div class="head"><div class="lg">' + logo + '</div><div class="co"><h1>' + esc(company.name || 'Company') + '</h1><div class="co-meta">'
        + lines.map(function (line) { return '<div>' + esc(line) + '</div>'; }).join('')
        + '</div></div><div></div></div>';
    }
    function openTicketPrint(mode) {
      var body = ticketRowsHtml();
      if (!body) {
        window.alert('No registration tickets to print.');
        return;
      }
      var title = 'Bike Registration Tickets';
      var vehicleBits = [];
      if (printMeta.plate) vehicleBits.push('Vehicle ' + printMeta.plate);
      if (printMeta.bikeCode) vehicleBits.push('Code ' + printMeta.bikeCode);
      if (printMeta.model) vehicleBits.push(printMeta.model);
      var html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + esc(title + (plate ? ' — ' + plate : '')) + '</title><style>'
        + '@page{size:A4 landscape;margin:10mm}'
        + '*{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}'
        + 'body{margin:0;padding:18px 20px 24px;font:13px/1.45 "Segoe UI",Arial,sans-serif;color:#0F1E36;background:#fff}'
        + '.head{display:grid;grid-template-columns:180px 1fr 180px;align-items:center;gap:16px;padding-bottom:12px;border-bottom:4px solid #2563EB;margin-bottom:14px}'
        + '.lg{display:flex;align-items:center;min-height:56px}.lg img{max-width:160px;max-height:56px;object-fit:contain}'
        + '.lg b{display:block;font-weight:900;font-style:italic;color:#1E3A8A;font-size:28px;line-height:1}'
        + '.lg small{display:block;font-size:10px;letter-spacing:3px;font-weight:800;margin-top:3px}'
        + '.co{text-align:center}.co h1{margin:0 0 6px;color:#2563EB;font-size:24px;font-weight:800}'
        + '.co-meta{color:#4B5563;font-size:12px;line-height:1.6}'
        + '.meta{display:flex;justify-content:space-between;gap:16px;margin:0 0 12px;color:#374151;font-size:12px;font-weight:600}'
        + '.title{display:flex;align-items:center;gap:16px;margin:0 0 14px}'
        + '.title span{flex:0 0 72px;height:6px;background:#F2C200;border-radius:2px}'
        + '.title h2{margin:0;flex:1;text-align:center;font-size:22px;font-weight:800;color:#0F172A}'
        + 'table{width:100%;border-collapse:collapse}'
        + 'th{padding:9px 8px;background:#1E4B8E;color:#fff;font-size:11px;text-transform:uppercase;letter-spacing:.03em;text-align:left;border:0}'
        + 'td{padding:8px;border-bottom:1px solid #E5E7EB;vertical-align:middle;color:#1F2937}'
        + 'tbody tr:nth-child(even) td{background:#F8FAFC}'
        + '.num{text-align:right;font-variant-numeric:tabular-nums;font-weight:700;white-space:nowrap}'
        + '.ticket{display:inline-block;padding:3px 8px;border-radius:999px;background:#EEF4FF;color:#1E3A8A;border:1px solid #BFDBFE;font-weight:700;font-size:12px}'
        + '.ticket.is-paid{background:#ECFDF3;color:#166534;border-color:#BBF7D0}'
        + '.pay{display:inline-block;padding:2px 8px;border-radius:999px;font-weight:700;font-size:11px}'
        + '.pay.paid{background:#DCFCE7;color:#166534}.pay.unpaid{background:#FEE2E2;color:#B91C1C}'
        + 'tr.total td{background:#F1F5F9;font-weight:800;border-top:2px solid #111;border-bottom:0}'
        + '.total-label{text-align:right}'
        + '.foot{margin-top:14px;padding-top:8px;border-top:1px solid #E5E7EB;color:#6B7280;font-size:11px;text-align:center}'
        + 'tr{page-break-inside:avoid}'
        + '@media print{body{padding:0}}'
        + '</style></head><body>'
        + letterheadHtml()
        + '<div class="meta"><div>' + esc(vehicleBits.join('  ·  ') || 'Registration tickets') + '</div><div>Printed ' + esc(printMeta.issued || '') + '</div></div>'
        + '<div class="title"><span></span><h2>' + esc(title) + '</h2><span></span></div>'
        + body
        + '<div class="foot">Generated from FleetValue</div>'
        + '<script>window.onload=function(){window.focus();window.print();};<\/script>'
        + '</body></html>';
      var win = window.open('', '_blank', 'width=1200,height=800');
      if (!win) {
        window.alert('Allow pop-ups to print or save the tickets.');
        return;
      }
      win.document.open();
      win.document.write(html);
      win.document.close();
    }
    var printBtn = document.getElementById('br-expense-print');
    var pdfBtn = document.getElementById('br-expense-pdf');
    if (printBtn) printBtn.addEventListener('click', function () { openTicketPrint('print'); });
    if (pdfBtn) pdfBtn.addEventListener('click', function () { openTicketPrint('pdf'); });
  })();
  (function () {
    var search = document.getElementById('br-expense-search');
    if (!search) return;
    function filterRows() {
      var q = (search.value || '').toLowerCase().trim();
      var table = document.querySelector('#bikeRegistrationDataTable');
      if (!table) return;
      var visible = [];
      table.querySelectorAll('tbody tr').forEach(function (row) {
        var text = (row.textContent || '').toLowerCase();
        var show = !q || text.indexOf(q) !== -1;
        row.style.display = show ? '' : 'none';
        if (show) visible.push(row);
      });
      table.querySelectorAll('tbody td.visa-status-flow').forEach(function (cell) {
        cell.classList.remove('is-last');
      });
      if (visible.length) {
        var lastCell = visible[visible.length - 1].querySelector('td.visa-status-flow');
        if (lastCell) lastCell.classList.add('is-last');
      }
    }
    search.addEventListener('input', filterRows);
  })();
  document.addEventListener('shown.bs.dropdown', function (event) {
    var toggle = event.target.closest('.br-expenses-page [data-bs-toggle="dropdown"]');
    if (!toggle) return;
    var menu = toggle.parentElement && toggle.parentElement.querySelector('.dropdown-menu');
    if (!menu) return;
    menu._brHome = toggle.parentElement;
    document.body.appendChild(menu);
    var place = function () {
      var rect = toggle.getBoundingClientRect();
      var layout = document.querySelector('.bike-view-layout');
      var zoom = layout ? (parseFloat(getComputedStyle(layout).zoom) || 1) : 1;
      menu.style.position = 'fixed';
      menu.style.inset = 'auto';
      menu.style.transform = 'none';
      menu.style.margin = '0';
      menu.style.zIndex = '2000';
      var menuWidth = menu.getBoundingClientRect().width || menu.offsetWidth;
      menu.style.top = Math.round(rect.bottom * zoom + 2) + 'px';
      menu.style.left = Math.round(rect.right * zoom - menuWidth) + 'px';
      menu.style.right = 'auto';
    };
    place();
    requestAnimationFrame(place);
  });
  document.addEventListener('hide.bs.dropdown', function (event) {
    var toggle = event.target.closest('.br-expenses-page [data-bs-toggle="dropdown"]');
    if (!toggle) return;
    var menu = document.querySelector('.dropdown-menu.show[aria-labelledby="' + toggle.id + '"]');
    if (menu && menu._brHome) {
      menu._brHome.appendChild(menu);
    }
  });
</script>
