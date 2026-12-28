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
      <button type="button" class="rider-btn" onclick="window.print()">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" onclick="window.print()">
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
