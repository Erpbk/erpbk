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
  $printCompanyLogo = trim((string) ($companyLogoUrl ?? ''));
  if ($printCompanyLogo === '' && !empty($companyModel?->logo)) {
    $printCompanyLogo = \App\Support\PublicStorageDisk::url($companyModel->logo) ?: storage_url($companyModel->logo);
  }
  $printCompanyBrand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
  if ($printCompanyBrand === '') {
    $printCompanyBrand = explode(' ', $printCompanyName)[0] ?: 'Company';
  }
  $invoicePrintMeta = [
    'company' => [
      'name' => $printCompanyName,
      'brand' => $printCompanyBrand,
      'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
      'logo' => $printCompanyLogo,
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
      var globalMeta = (window.RiderProfileUI && window.RiderProfileUI.getPrintMeta)
        ? (window.RiderProfileUI.getPrintMeta() || {})
        : {};
      var company = Object.assign({}, cfg.company || {}, globalMeta.company || {});
      var rider = Object.assign({}, globalMeta.rider || {}, cfg.rider || {});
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

      var printMeta = Object.assign({}, globalMeta, cfg, {
        company: company,
        rider: rider,
        issued: cfg.issued || globalMeta.issued || '',
        reportType: 'RIDER INVOICES'
      });
      var leftExtras = [
        { label: 'Invoices', value: String(stats.total || 0) + ' · Paid ' + String(stats.paid || 0) + ' · Unpaid ' + String(stats.unpaid || 0) },
        { label: 'Balance Due', value: Number(stats.balance || 0).toFixed(2) }
      ];
      var rightExtras = cfg.month ? [{ label: 'Billing Month:', value: cfg.month }] : [];
      var html = (window.RiderProfileUI && window.RiderProfileUI.buildModulePrintHtml)
        ? window.RiderProfileUI.buildModulePrintHtml('Rider Invoices Statement', tableHtml, printMeta, leftExtras, rightExtras)
        : tableHtml;
      var css = (window.RiderProfileUI && window.RiderProfileUI.modulePrintCss)
        ? (window.RiderProfileUI.modulePrintCss
          + '.rider-inv-bal{color:#2563EB;font-weight:800}.invoice-status-badge{display:inline-block;border-radius:20px;padding:4px 12px;font-weight:700;font-size:11px}'
          + '.invoice-status-paid{background:#DCFCE7;color:#15803D}.invoice-status-unpaid{background:#FEE2E2;color:#B91C1C}')
        : '';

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
