@extends('layouts.app')

@section('title', 'Rider Inventory Reports')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-report-demo.css') }}?v={{ @filemtime(public_path('css/rider-report-demo.css')) ?: time() }}">
<style>
  #riderInventoryReportsDemo .ri-module-toolbar { margin-bottom: 0; }
  #riderInventoryReportsDemo .rr-tabs-row { margin: 20px 0 12px; padding: 0; background: transparent; }
  #riderInventoryReportsDemo .nb-wave-stack > .nb-wave-banner {
    margin: 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  #riderInventoryReportsDemo .nb-wave-banner__stat {
    cursor: pointer;
    color: #fff;
    border: 0;
    background: transparent;
    font: inherit;
  }
  #riderInventoryReportsDemo .nb-wave-banner__stat.is-on {
    outline: 2px solid rgba(255, 255, 255, 0.85);
    outline-offset: 1px;
  }
  #riderInventoryReportsDemo .rir-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
    margin: 0;
    padding: 12px 0 14px;
    background: transparent;
    border-left: 1px solid #dbe5f1;
    border-right: 1px solid #dbe5f1;
  }
  #riderInventoryReportsDemo .rir-filters > div {
    flex: 1 1 180px;
    min-width: 150px;
  }
  #riderInventoryReportsDemo .rir-filters > .rir-date {
    flex: 0 1 170px;
    max-width: 190px;
  }
  #riderInventoryReportsDemo .rir-filters > .rir-load-col {
    flex: 0 0 auto;
    min-width: 0;
  }
  #riderInventoryReportsDemo .rir-filters label {
    display: block;
    margin-bottom: 6px;
    color: #1e3a8a;
    font-size: 12px;
    font-weight: 700;
  }
  #riderInventoryReportsDemo .rir-filters .form-control,
  #riderInventoryReportsDemo .rir-filters .form-select,
  #riderInventoryReportsDemo .rir-filters .select2-container .select2-selection--single {
    height: 38px;
    border: 1.5px solid #bfdbfe;
    border-radius: 10px;
    background: #fff;
  }
  #riderInventoryReportsDemo .rir-filters .select2-container { width: 100% !important; }
  #riderInventoryReportsDemo .rir-filters .select2-container .select2-selection--single .select2-selection__rendered {
    line-height: 36px;
    padding-left: 10px;
    color: #1e293b;
  }
  #riderInventoryReportsDemo .rir-filters .select2-container .select2-selection--single .select2-selection__arrow {
    height: 36px;
  }
  #riderInventoryReportsDemo .rir-load {
    height: 38px;
    padding: 0 18px;
    border: 0;
    border-radius: 10px;
    background: #1e3a8a;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
  }
  #riderInventoryReportsDemo .rir-load:hover { background: #1e40af; }
  #riderInventoryReportsDemo .nb-wave-stack > .rr-wrap {
    margin-top: 0 !important;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }
  #riderInventoryReportsDemo .rr-wrap table {
    width: 100%;
    margin: 0;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12.5px;
  }
  #riderInventoryReportsDemo .rr-wrap thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: 12px;
    background: #dbeafe !important;
    color: #1e3a8a !important;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    white-space: nowrap;
    border-bottom: 1px solid #D5DEEC;
    border-right: 1px solid #D5DEEC;
    text-align: center;
  }
  #riderInventoryReportsDemo .rr-wrap tbody td {
    padding: 10px 12px;
    border-bottom: 1px solid #eef2f7;
    border-right: 1px solid #eef2f7;
    text-align: center;
    vertical-align: middle;
    color: #1e293b;
  }
  #riderInventoryReportsDemo .rr-wrap tbody tr:nth-child(even) td { background: #f8fbff; }
  #riderInventoryReportsDemo .rir-note {
    margin: 0 0 10px;
    color: #1e3a8a;
    font-weight: 700;
  }
  #riderInventoryReportsDemo .rir-status {
    display: none;
    margin: 0;
    padding: 0 16px 12px;
    background: #fff;
    border-left: 1px solid #dbe5f1;
    border-right: 1px solid #dbe5f1;
    color: #b91c1c;
    font-weight: 600;
  }
  #riderInventoryReportsDemo .rir-status.is-on { display: block; }
  #riderInventoryReportsDemo .rr-wrap .rir-nowrap { white-space: nowrap; }
  #riderInventoryReportsDemo .ri-pager { margin: 0; }
  @media (max-width: 820px) {
    #riderInventoryReportsDemo .rir-filters > div,
    #riderInventoryReportsDemo .rir-filters > .rir-date { flex: 1 1 calc(50% - 12px); max-width: none; }
  }
  @media (max-width: 560px) {
    #riderInventoryReportsDemo .rir-filters > div,
    #riderInventoryReportsDemo .rir-filters > .rir-date,
    #riderInventoryReportsDemo .rir-filters > .rir-load-col { flex: 1 1 100%; max-width: none; }
  }
</style>
@endpush

@section('content')
@php
  $reportType = $reportType ?? 'assigned';
  $reportSubs = [
    'assigned' => 'Assigned inventory',
    'returned' => 'Returned inventory',
    'lost' => 'Lost inventory',
    'rider_history' => 'Rider-wise history',
    'loss_vouchers' => 'Inventory loss vouchers',
  ];
@endphp

<div class="rr-demo ri-demo module-list" id="riderInventoryReportsDemo">
  <div class="module-list ri-module-toolbar">
    <div class="rl-toolbar">
      <div class="rl-tb-left"></div>
      <div class="rl-tb-right">
        <a class="rl-btn" href="{{ route('RiderInventory.index') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M15 18l-6-6 6-6"/>
          </svg>
          Back to Inventory
        </a>
      </div>
    </div>
  </div>

  <div class="rr-tabs-row">
    <div class="rr-tabs" id="inventoryReportTabs" role="tablist" aria-label="Inventory report views">
      <button type="button" class="rr-tab {{ $reportType === 'assigned' ? 'active' : '' }}" data-type="assigned" role="tab">Assigned Inventory</button>
      <button type="button" class="rr-tab {{ $reportType === 'returned' ? 'active' : '' }}" data-type="returned" role="tab">Returned Inventory</button>
      <button type="button" class="rr-tab {{ $reportType === 'lost' ? 'active' : '' }}" data-type="lost" role="tab">Lost Inventory</button>
      <button type="button" class="rr-tab {{ $reportType === 'rider_history' ? 'active' : '' }}" data-type="rider_history" role="tab">Rider-wise History</button>
      <button type="button" class="rr-tab {{ $reportType === 'loss_vouchers' ? 'active' : '' }}" data-type="loss_vouchers" role="tab">Inventory Loss Vouchers</button>
    </div>
  </div>

  <div class="nb-wave-stack" id="rirStack">
    <div class="nb-wave-banner" id="rirStatsBanner" aria-label="Rider inventory report stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-report"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Rider Inventory Reports</h2>
          <p class="nb-wave-banner__sub" id="rirBannerSub">{{ $reportSubs[$reportType] ?? 'Assigned inventory' }}</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <button type="button" class="nb-wave-banner__stat is-info {{ $reportType === 'assigned' ? 'is-on' : '' }}" data-type="assigned">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($assignedCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Assigned</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-success {{ $reportType === 'returned' ? 'is-on' : '' }}" data-type="returned">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($returnedCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Returned</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-danger {{ $reportType === 'lost' ? 'is-on' : '' }}" data-type="lost">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($lostCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Lost</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-warning {{ $reportType === 'loss_vouchers' ? 'is-on' : '' }}" data-type="loss_vouchers">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($lossVoucherCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Loss Vouchers</div>
        </button>
      </div>
    </div>

    <form id="reportFilterForm" class="rir-filters">
      <input type="hidden" name="type" id="report_type" value="{{ $reportType }}">
      <div class="rider-history-only assigned-filters returned-filters lost-filters" id="riderFilterCol">
        <label for="report_rider_id">Rider</label>
        <select name="rider_id" id="report_rider_id" class="form-control select2">
          <option value="">All Riders</option>
          @foreach(($riders ?? []) as $r)
          <option value="{{ $r->id }}">{{ $r->rider_id }} - {{ $r->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="assigned-filters returned-filters lost-filters">
        <label for="report_item_id">Inventory Item</label>
        <select name="inventory_item_id" id="report_item_id" class="form-control">
          <option value="">All Items</option>
          @foreach(($inventoryItems ?? []) as $item)
          <option value="{{ $item->id }}">{{ $item->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="rir-date">
        <label for="report_date_from">Date From</label>
        <input type="date" name="date_from" id="report_date_from" class="form-control">
      </div>
      <div class="rir-date">
        <label for="report_date_to">Date To</label>
        <input type="date" name="date_to" id="report_date_to" class="form-control">
      </div>
      <div class="rir-load-col">
        <button type="submit" class="rir-load">Load Report</button>
      </div>
    </form>

    <p class="rir-status" id="rirStatus" role="status"></p>

    <div class="rr-wrap" id="reportTableWrapper">
      <div class="text-center text-muted py-4">Loading report…</div>
    </div>
  </div>

  <div class="ri-pager" id="reportPaginationLinks"></div>
</div>
@endsection

@push('page-scripts')
<script>
let currentReportType = @json($reportType);
let currentPerPage = @json(request('per_page', 50));
const reportSubs = @json($reportSubs);

function setReportStatus(message) {
  const el = document.getElementById('rirStatus');
  if (!el) return;
  el.textContent = message || '';
  el.classList.toggle('is-on', !!message);
}

function syncReportChrome() {
  document.querySelectorAll('#inventoryReportTabs .rr-tab').forEach(function (tab) {
    tab.classList.toggle('active', tab.getAttribute('data-type') === currentReportType);
  });
  document.querySelectorAll('#rirStatsBanner .nb-wave-banner__stat').forEach(function (stat) {
    stat.classList.toggle('is-on', stat.getAttribute('data-type') === currentReportType);
  });
  const sub = document.getElementById('rirBannerSub');
  if (sub) sub.textContent = reportSubs[currentReportType] || 'Assigned inventory';
}

function toggleReportFilters() {
  const isRiderHistory = currentReportType === 'rider_history';
  const isLossVouchers = currentReportType === 'loss_vouchers';
  document.querySelectorAll('.assigned-filters, .returned-filters, .lost-filters').forEach(function (el) {
    el.style.display = isLossVouchers ? 'none' : '';
  });
  const riderCol = document.getElementById('riderFilterCol');
  if (riderCol) {
    riderCol.style.display = isLossVouchers ? 'none' : '';
    const label = riderCol.querySelector('label');
    if (label) label.textContent = isRiderHistory ? 'Rider (required)' : 'Rider';
  }
}

function selectReportType(type) {
  currentReportType = type;
  document.getElementById('report_type').value = currentReportType;
  syncReportChrome();
  toggleReportFilters();
  setReportStatus('');
  if (currentReportType === 'rider_history' && !document.getElementById('report_rider_id').value) {
    document.getElementById('reportTableWrapper').innerHTML = '<div class="text-center text-muted py-4">Select a rider, then load the report.</div>';
    document.getElementById('reportPaginationLinks').innerHTML = '';
    setReportStatus('Select a rider for rider-wise history.');
    return;
  }
  loadReport(1);
}

function loadReport(page) {
  const form = document.getElementById('reportFilterForm');
  const data = new FormData(form);
  if (page) data.set('page', page);
  data.set('type', currentReportType);
  data.set('per_page', currentPerPage);

  document.getElementById('reportTableWrapper').innerHTML = '<div class="text-center text-muted py-4">Loading report…</div>';

  fetch(@json(route('RiderInventory.reports.data')) + '?' + new URLSearchParams(data), {
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
  })
  .then(function (r) {
    if (!r.ok) throw new Error('Report could not be loaded.');
    return r.json();
  })
  .then(function (res) {
    document.getElementById('reportTableWrapper').innerHTML = res.tableData || '<div class="text-center text-muted py-4">No records found.</div>';
    document.getElementById('reportPaginationLinks').innerHTML = res.paginationLinks || '';
    setReportStatus('');
  })
  .catch(function () {
    document.getElementById('reportTableWrapper').innerHTML = '<div class="text-center text-muted py-4">Report could not be loaded.</div>';
    document.getElementById('reportPaginationLinks').innerHTML = '';
    setReportStatus('Report could not be loaded.');
  });
}

document.querySelectorAll('#inventoryReportTabs .rr-tab, #rirStatsBanner .nb-wave-banner__stat').forEach(function (tab) {
  tab.addEventListener('click', function () {
    selectReportType(this.getAttribute('data-type'));
  });
});

document.getElementById('reportFilterForm').addEventListener('submit', function (e) {
  e.preventDefault();
  if (currentReportType === 'rider_history' && !this.rider_id.value) {
    setReportStatus('Select a rider for rider-wise history.');
    return;
  }
  loadReport(1);
});

document.getElementById('reportPaginationLinks').addEventListener('click', function (e) {
  const link = e.target.closest('a.rl-pg, a.page-link');
  if (!link) return;
  e.preventDefault();
  const url = new URL(link.href, window.location.origin);
  loadReport(url.searchParams.get('page'));
});

document.getElementById('reportPaginationLinks').addEventListener('change', function (e) {
  const select = e.target.closest('.gp-per-page');
  if (!select) return;
  e.stopImmediatePropagation();
  currentPerPage = select.value;
  loadReport(1);
}, true);

if (window.jQuery && jQuery.fn.select2) {
  jQuery('#report_rider_id').select2({ width: '100%' });
}

toggleReportFilters();
syncReportChrome();
loadReport(1);
</script>
@endpush
