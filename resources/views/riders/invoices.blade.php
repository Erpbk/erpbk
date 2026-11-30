@extends('riders.view')

@section('page_content')

@php
  $invoiceStats = $invoiceStats ?? [
    'total' => 0,
    'paid' => 0,
    'unpaid' => 0,
    'balance' => 0,
  ];
  $companyModel = view()->shared('currentCompany') ?? null;
  $printCompanyName = trim((string) (
    $companyModel->name
    ?? \App\Helpers\Common::getSetting('company_name')
    ?? config('app.name')
    ?? 'Company'
  ));
  $invoicePrintMeta = [
    'company' => [
      'name' => $printCompanyName,
      'trn' => trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? $companyModel->ntn_number ?? '')),
      'tel' => trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? '')),
      'email' => trim((string) (\App\Helpers\Common::getSetting('company_email') ?? '')),
      'address' => trim((string) (\App\Helpers\Common::getSetting('company_address') ?? '')),
    ],
    'rider' => [
      'name' => trim((string) ($riders->name ?? '')),
      'id' => trim((string) ($riders->rider_id ?? $riders->id ?? '')),
      'project' => trim((string) (optional($riders->customer)->name ?? '—')),
    ],
    'stats' => $invoiceStats,
    'issued' => now()->format('d-M-Y'),
    'month' => request('month'),
  ];
@endphp

@push('third_party_stylesheets')
@include('layouts.datatables_css')
<style>
  .rider-prof .rider-invoices-table-wrap.rider-tw,
  .rider-prof .rider-invoices-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto !important;
    overflow-y: visible !important;
    -webkit-overflow-scrolling: touch;
  }
  .rider-invoices-table-wrap .dataTables_wrapper { width: 100%; }
  .rider-invoices-table-wrap table.dataTable {
    width: 100% !important;
    min-width: 1100px;
    margin: 0 !important;
    table-layout: auto !important;
  }
  .rider-invoices-table-wrap table.dataTable th,
  .rider-invoices-table-wrap table.dataTable td {
    vertical-align: middle !important;
  }
  .rider-prof .rider-invoices-table-wrap table.dataTable th.col-descriptions,
  .rider-prof .rider-invoices-table-wrap table.dataTable td.col-descriptions {
    white-space: normal !important;
    word-break: normal !important;
    overflow-wrap: anywhere !important;
    text-align: left !important;
    min-width: 280px !important;
    max-width: none !important;
    width: 32% !important;
  }
  .rider-prof .rider-invoices-table-wrap table.dataTable th.col-amount,
  .rider-prof .rider-invoices-table-wrap table.dataTable td.col-amount,
  .rider-prof .rider-invoices-table-wrap table.dataTable th.col-status,
  .rider-prof .rider-invoices-table-wrap table.dataTable td.col-status {
    white-space: nowrap !important;
    text-align: center !important;
  }
  .rider-prof .rider-inv-bal {
    color: #2563EB;
    font-weight: 800;
  }
  .rider-prof #rider-invoices-table a.show-modal-right,
  .rider-prof .rider-invoices-table-wrap a {
    color: #2563EB !important;
    font-weight: 700;
    text-decoration: none;
  }
  .rider-prof .invoice-status-badge {
    display: inline-block;
    min-width: 72px;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0;
    line-height: 1.35;
    border: 0;
    animation: none !important;
    text-align: center;
  }
  .rider-prof .invoice-status-paid {
    color: #15803D;
    background: #DCFCE7;
  }
  .rider-prof .invoice-status-unpaid {
    color: #B91C1C;
    background: #FEE2E2;
  }
  .rider-prof .invoice-status-partial {
    color: #C2410C;
    background: #FFEDD5;
  }
  .rider-prof .rider-inv-search-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    height: 34px;
  }
  .rider-prof .rider-inv-search-wrap .rider-field {
    padding-right: 36px;
    width: 210px;
    height: 34px;
    min-height: 34px;
    max-height: 34px;
  }
  .rider-prof .rider-inv-search-wrap i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748B;
    pointer-events: none;
  }
  .rider-prof .rider-mbar > form .rider-field {
    height: 34px;
    min-height: 34px;
    max-height: 34px;
  }
  .rider-prof .rider-inv-pager .dataTables_length,
  .rider-prof .rider-inv-pager .dataTables_info {
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
</style>
@endpush

<div class="card card-action rider-mcard mb-1" id="rider-invoices-card" data-print-meta='@json($invoicePrintMeta)'>
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-file-invoice"></i></div>
    <div class="rider-htt">
      <b>Invoices</b>
      <span>Monthly rider order invoices and payments</span>
    </div>
    <div class="rider-stats">
      <span class="rider-stat" style="--c:#3B82F6"><b>{{ (int) $invoiceStats['total'] }}</b><em>Invoices</em></span>
      <span class="rider-stat" style="--c:#16A34A"><b>{{ (int) $invoiceStats['paid'] }}</b><em>Paid</em></span>
      <span class="rider-stat" style="--c:#DC2626"><b>{{ (int) $invoiceStats['unpaid'] }}</b><em>Unpaid</em></span>
      <span class="rider-stat" style="--c:#D97706"><b>{{ number_format((float) $invoiceStats['balance'], 2) }}</b><em>Balance</em></span>
    </div>
  </div>

  <div class="rider-mbar">
    <div class="d-flex align-items-center gap-2 flex-wrap mb-0">
      <div class="rider-inv-search-wrap">
        <input type="search" id="rider-inv-search" class="rider-field" placeholder="Quick Search..." autocomplete="off">
        <i class="ti ti-search"></i>
      </div>
      <form action="" method="get" class="d-flex align-items-center gap-2 mb-0">
        <input
          type="month"
          name="month"
          value="{{ request('month') }}"
          class="rider-field"
          placeholder="Billing Month"
          style="width:190px"
          onchange="this.form.submit();"
          title="Billing Month"
        />
      </form>
    </div>
    <div class="rider-acts">
      <button type="button" class="rider-btn" id="rider-inv-print"><i class="ti ti-printer"></i>Print</button>
      <button type="button" class="rider-btn" id="rider-inv-pdf"><i class="fas fa-file-pdf"></i>PDF</button>
    </div>
  </div>

  <div class="card-body rider-mbody pt-0 px-0">
    <div class="rider-tw rider-invoices-table-wrap rider-table-loading-host table-responsive">
      {!! $dataTable->table(['width' => '100%', 'class' => 'table table-striped table-sm dataTable nowrap w-100', 'id' => 'rider-invoices-table']) !!}
    </div>
  </div>
</div>
<div class="rl-pager-host" id="rider-inv-pager-host" aria-live="polite"></div>

@push('third_party_scripts')
@include('layouts.datatables_js')
{!! $dataTable->scripts() !!}
<script>
(function () {
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function getDt() {
    if (window.LaravelDataTables) {
      var keys = Object.keys(window.LaravelDataTables);
      for (var i = 0; i < keys.length; i++) {
        if (keys[i].indexOf('rider') !== -1 || keys[i].indexOf('invoice') !== -1) {
          return window.LaravelDataTables[keys[i]];
        }
      }
      if (keys.length) return window.LaravelDataTables[keys[0]];
    }
    if (window.jQuery && jQuery.fn.dataTable) {
      var $t = jQuery('#rider-invoices-table');
      if ($t.length && jQuery.fn.dataTable.isDataTable($t)) {
        return $t.DataTable();
      }
    }
    return null;
  }

  function mountInvPager() {
    var host = document.getElementById('rider-inv-pager-host');
    if (!host) return;
    var row = document.querySelector('#rider-invoices-card .rider-inv-pager')
      || document.querySelector('.dataTables_wrapper .rider-inv-pager');
    if (!row) return;
    if (row.parentElement !== host) {
      host.appendChild(row);
    }
    row.classList.add('rl-pager-ready');
  }

  function tableLoadingHost() {
    return document.querySelector('#rider-invoices-card .rider-table-loading-host')
      || document.querySelector('.rider-invoices-table-wrap');
  }

  function setTableLoading(on) {
    var host = tableLoadingHost();
    if (!host) return;
    host.classList.toggle('is-loading', !!on);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var search = document.getElementById('rider-inv-search');
    if (search) {
      search.addEventListener('input', function () {
        var dt = getDt();
        if (dt) dt.search(search.value).draw();
      });
    }

    mountInvPager();
    if (window.jQuery) {
      var $table = jQuery('#rider-invoices-table');
      // Show spinner only on the table wrap (never full-page .loading-overlay / bodyblock)
      $table.on('preXhr.dt', function () { setTableLoading(true); });
      $table.on('xhr.dt draw.dt', function () { setTableLoading(false); mountInvPager(); });
      jQuery(document).on('preXhr.dt', '#rider-invoices-table', function () { setTableLoading(true); });
      jQuery(document).on('xhr.dt draw.dt', '#rider-invoices-table', function () {
        setTableLoading(false);
        mountInvPager();
      });
      setTableLoading(true);
      setTimeout(mountInvPager, 400);
      setTimeout(function () { setTableLoading(false); mountInvPager(); }, 1200);
    }

    function openInvoicePrint(mode) {
      var card = document.getElementById('rider-invoices-card');
      var cfg = {};
      try { cfg = JSON.parse(card.getAttribute('data-print-meta') || '{}'); } catch (e) {}
      var company = cfg.company || {};
      var rider = cfg.rider || {};
      var stats = cfg.stats || {};
      var table = document.querySelector('#rider-invoices-table');
      var clone = table ? table.cloneNode(true) : null;
      if (clone) {
        clone.querySelectorAll('a').forEach(function (a) {
          var span = document.createElement('span');
          span.innerHTML = a.innerHTML;
          a.replaceWith(span);
        });
      }
      var tableHtml = clone
        ? '<table class="tbl">' + clone.innerHTML + '</table>'
        : '<p style="text-align:center;color:#6B7280">No invoices found</p>';

      var coBits = [];
      if (company.trn) coBits.push('TRN: ' + company.trn);
      if (company.tel) coBits.push('Tel: ' + company.tel);
      if (company.email) coBits.push(company.email);

      var html = ''
        + '<div class="doc">'
        + '<div class="head"><div class="lg"><b>EXPRESS</b><small>FAST DELIVERY</small></div>'
        + '<div class="co"><h1>' + esc(company.name || 'Company') + '</h1>'
        + '<div>' + esc(coBits.join(' · ')) + (company.address ? '<br>' + esc(company.address) : '') + '</div></div><div></div></div>'
        + '<div class="top"><table class="sum">'
        + '<tr><td>Rider Name</td><td>' + esc(rider.name || '—') + '</td></tr>'
        + '<tr><td>Rider ID</td><td>' + esc(rider.id || '—') + '</td></tr>'
        + '<tr><td>Project / Client</td><td>' + esc(rider.project || '—') + '</td></tr>'
        + '<tr><td>Invoices</td><td>' + esc(String(stats.total || 0)) + ' · Paid <b>' + esc(String(stats.paid || 0)) + '</b> · Unpaid <b>' + esc(String(stats.unpaid || 0)) + '</b></td></tr>'
        + '<tr class="tot"><td>Balance Due</td><td>' + esc(Number(stats.balance || 0).toFixed(2)) + '</td></tr>'
        + '</table><table>'
        + '<tr><td>Date Issued:</td><td>' + esc(cfg.issued || '') + '</td></tr>'
        + '<tr><td>Report Type:</td><td>RIDER INVOICES</td></tr>'
        + (cfg.month ? '<tr><td>Billing Month:</td><td>' + esc(cfg.month) + '</td></tr>' : '')
        + '</table></div>'
        + '<div class="title"><span></span><h2>Rider Invoices Statement</h2><span></span></div>'
        + tableHtml
        + '<div class="foot">Generated from FleetValue · ' + esc(rider.name || '') + ' (' + esc(rider.id || '') + ')</div>'
        + '</div>';

      var css = ''
        + '*{box-sizing:border-box}body{margin:0;font-family:Public Sans,Inter,Arial,sans-serif;color:#1F2937;background:#fff}'
        + '.lg b{display:block;font-weight:900;font-style:italic;color:#1E3A8A;font-size:24px;line-height:1}'
        + '.lg small{display:block;font-size:8px;letter-spacing:3px;font-weight:700;color:#111;margin-top:2px}'
        + '.doc{padding:14px 12px}.head{display:grid;grid-template-columns:180px 1fr 180px;align-items:center;padding-bottom:14px;border-bottom:3px solid #2563EB}'
        + '.co{text-align:center}.co h1{margin:0 0 6px;color:#2563EB;font-size:24px}.co div{color:#4B5563;font-size:13px;line-height:1.7}'
        + '.top{display:grid;grid-template-columns:1fr 1fr;gap:28px;margin:18px 0 20px}.top table{width:100%;border-collapse:collapse;font-size:13px}'
        + '.top td{padding:5px 12px;border-bottom:1px solid #E5E7EB}.top td:last-child{text-align:right;font-weight:600}.top tr:last-child td,.sum tr.tot td{border-bottom:2px solid #111;font-weight:700}'
        + '.title{display:flex;align-items:center;gap:20px;margin:4px 0 14px}.title span{width:80px;height:5px;background:#F2C200}.title h2{margin:0;font-size:22px;font-weight:600}'
        + '.tbl{width:100%;border-collapse:collapse;font-size:12px}.tbl th{padding:9px 7px;border-bottom:2px solid #111;text-align:left;white-space:nowrap}'
        + '.tbl td{padding:8px 7px;border-bottom:1px solid #E5E7EB;vertical-align:top}'
        + '.rider-inv-bal{color:#2563EB;font-weight:800}.invoice-status-badge{display:inline-block;border-radius:20px;padding:4px 12px;font-weight:700;font-size:11px}'
        + '.invoice-status-paid{background:#DCFCE7;color:#15803D}.invoice-status-unpaid{background:#FEE2E2;color:#B91C1C}'
        + '.foot{margin-top:16px;color:#6B7280;font-size:10.5px;text-align:center}'
        + '@page{size:A4 landscape;margin:10mm}@media print{.doc{padding:0}}';

      if (window.RiderProfileUI && window.RiderProfileUI.openPrintPreview) {
        window.RiderProfileUI.openPrintPreview({ mode: mode, title: 'Rider Invoices Statement', html: html, css: css });
      } else {
        window.print();
      }
    }

    var printBtn = document.getElementById('rider-inv-print');
    var pdfBtn = document.getElementById('rider-inv-pdf');
    if (printBtn) printBtn.addEventListener('click', function () { openInvoicePrint('print'); });
    if (pdfBtn) pdfBtn.addEventListener('click', function () { openInvoicePrint('pdf'); });
  });
})();
</script>
@endpush

@endsection
