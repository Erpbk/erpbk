@extends('layouts.app')

@section('title','Monthly Invoices')
@php
$stats = $stats ?? [
    'billing_month_label' => 'All',
    'invoice_count' => 0,
    'transaction_count' => 0,
    'total_qty' => 0,
    'total_subtotal' => 0,
    'total_vat' => 0,
    'service_charges' => 0,
    'total_amount' => 0,
];
$sort = $sort ?? 'billing_month';
$dir = $dir ?? 'desc';
$billingMonth = $billingMonth ?? (request()->exists('billing_month') ? (string) request('billing_month') : now()->format('Y-m'));
$fuelActCount = 0;
@endphp
@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<style>
  .filter-sidebar .select2-container { width: 100% !important; }
  body > .select2-container { z-index: 12000 !important; }
  body > .select2-container .select2-dropdown { z-index: 12001 !important; }
  #fuelMonthlyInvoiceStats { margin-bottom: 0; border-radius: 16px 16px 0 0; border-bottom: 0; }
  #fuelMonthlyInvoiceStats .nb-wave-banner__stat { cursor: default; }
  #fuelMonthlyInvoicesList .rl-empty { text-align: left !important; }
  #fuelMonthlyInvoicesList .rl-empty-msg { display: inline-block; padding-left: 16px; }
</style>
@endpush
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list" id="fuelMonthlyInvoicesList"
     data-index-url="{{ route('fuel_data.summary') }}"
     data-search-riders="{{ route('fuel_data.summary.search_riders') }}">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="actBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" id="chev">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="rl-menu" id="actMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Actions</b>
            </div>
            <div class="rl-menu-body">
              @can('fuel_cards_card_create')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add Fuel Card" data-action="{{ route('fuelCards.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                <span><b>Add Fuel Card</b><small>Add a new Fuel Card</small></span>
              </a>
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="md" data-title="Import Fuel Cards" data-action="{{ route('fuelCards.import') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
                <span><b>Import Fuel Cards</b><small>Upload fuel cards from a file</small></span>
              </a>
              @endcan
              @can('fuel_cards_card_edit')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Activate / Deactivate Fuel Cards" data-action="{{ route('fuelCards.activateDeactivate') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16"/><circle cx="8" cy="12" r="3"/></svg>
                <span><b>Activate/Deactivate</b><small>Activate or deactivate selected cards</small></span>
              </a>
              @endcan
              @can('fuel_cards_export_data_create')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ route('fuelCards.export') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 12v6M9 15l3 3 3-3"/></svg>
                <span><b>Export Fuel Cards</b><small>Download fuel cards</small></span>
              </a>
              @endcan
              @can('fuel_cards_companies_create')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add New Fuel Company" data-action="{{ route('fuelCompanies.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14"/></svg>
                <span><b>Add Fuel Company</b><small>Create a new fuel company</small></span>
              </a>
              @endcan
              @if(user_can('fuel_cards_companies_create') || user_can('fuel_cards_companies_edit'))
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Fuel Company Top-Up" data-action="{{ route('fuelCompanies.topUp.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="12" rx="2"/><path d="M3 11h18"/></svg>
                <span><b>Company Top-Up</b><small>Top-Up a fuel company account</small></span>
              </a>
              @endif
              @can('fuel_cards_transactions_create')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add Fuel Transaction" data-action="{{ route('fuel_data.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                <span><b>Add Transaction</b><small>Add a new Fuel Transaction</small></span>
              </a>
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="xl" data-title="Import Fuel Data" data-action="{{ route('fuel_data.import') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
                <span><b>Import Fuel Data</b><small>Import fuel transactions from file</small></span>
              </a>
              @endcan
              @can('fuel_cards_transactions_delete')
              @php $fuelActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="md" data-title="Delete Monthly Data" data-action="{{ route('fuel_data.deleteMonthlyForm') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V5h6v2M8 7v12h8V7"/></svg>
                <span><b>Delete Monthly Data</b><small>Remove fuel data for a billing month</small></span>
              </a>
              @endcan
            </div>
            <div class="rl-menu-ft">Fuel · {{ $fuelActCount }} actions</div>
          </div>
        </div>
        @include('fuel_cards.partials.nav_tabs')
      </div>
      <div class="rl-tb-right">
        <button type="button" class="rl-btn icon" id="copyBtn" title="Copy table to clipboard" aria-label="Copy table">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" id="copyIco"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
        </button>
        <button type="button" class="rl-btn icon" id="resetFiltersBtn" title="Reset filters" aria-label="Reset filters">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
        </button>
        <input class="rl-search" id="q" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
        <button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          Filter Invoices
        </button>
      </div>
    </div>

    <div class="nb-wave-banner" id="fuelMonthlyInvoiceStats" aria-label="Fuel monthly invoice stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-gas-station"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Monthly Invoices</h2>
          <p class="nb-wave-banner__sub">Fuel invoice totals, quantity and service charges</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <div class="nb-wave-banner__stat" title="Billing month">
          <div class="nb-wave-banner__stat-value" id="stat_billing_month_label">{{ $stats['billing_month_label'] }}</div>
          <div class="nb-wave-banner__stat-label">Billing Month</div>
        </div>
        <div class="nb-wave-banner__stat is-info" title="Invoice count">
          <div class="nb-wave-banner__stat-value" id="stat_invoice_count">{{ number_format((int) $stats['invoice_count']) }}</div>
          <div class="nb-wave-banner__stat-label">Invoices</div>
        </div>
        <div class="nb-wave-banner__stat is-info" title="Transaction count">
          <div class="nb-wave-banner__stat-value" id="stat_transaction_count">{{ number_format((int) $stats['transaction_count']) }}</div>
          <div class="nb-wave-banner__stat-label">Transactions</div>
        </div>
        <div class="nb-wave-banner__stat" title="Total quantity">
          <div class="nb-wave-banner__stat-value" id="stat_total_qty">{{ \App\Helpers\Number::format($stats['total_qty'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Quantity (L)</div>
        </div>
        <div class="nb-wave-banner__stat" title="Subtotal">
          <div class="nb-wave-banner__stat-value" id="stat_total_subtotal">{{ \App\Helpers\Number::format($stats['total_subtotal'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Subtotal</div>
        </div>
        <div class="nb-wave-banner__stat" title="VAT">
          <div class="nb-wave-banner__stat-value" id="stat_total_vat">{{ \App\Helpers\Number::format($stats['total_vat'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">VAT</div>
        </div>
        <div class="nb-wave-banner__stat is-warning" title="Service charges">
          <div class="nb-wave-banner__stat-value" id="stat_service_charges">{{ \App\Helpers\Number::format($stats['service_charges'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Srv. Charges</div>
        </div>
        <div class="nb-wave-banner__stat is-success" title="Total amount">
          <div class="nb-wave-banner__stat-value" id="stat_total_amount">{{ \App\Helpers\Number::format($stats['total_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Total Amount</div>
        </div>
      </div>
    </div>

    <div class="rl-tbox" id="tbox">
      @include('fuel_data.monthly_summary_table', ['data' => $data, 'stats' => $stats, 'sort' => $sort, 'dir' => $dir])
    </div>

    <div id="rlPagerWrap">
      @if(method_exists($data, 'links'))
        @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'invoices'])
      @endif
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the invoices list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('fuel_data.summary') }}" method="GET" data-rfp-skip-lock="1">
      @if(request()->filled('quick_search'))
      <input type="hidden" name="quick_search" value="{{ request('quick_search') }}">
      @endif
      @if(request()->filled('sort'))
      <input type="hidden" name="sort" value="{{ request('sort') }}">
      @endif
      @if(request()->filled('dir'))
      <input type="hidden" name="dir" value="{{ request('dir') }}">
      @endif
      @if(request()->filled('per_page'))
      <input type="hidden" name="per_page" value="{{ request('per_page') }}">
      @endif

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Invoice</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="billing_month">Billing Month</label>
                <input type="month" name="billing_month" id="billing_month" class="form-control" value="{{ $billingMonth }}">
              </div>
              <div class="rider-info-field">
                <label for="rider_id">Rider</label>
                @php
                  $selectedFilterRider = request()->filled('rider_id')
                    ? \App\Models\Riders::query()->select('id', 'rider_id', 'name')->find(request('rider_id'))
                    : null;
                @endphp
                <select name="rider_id" id="rider_id" class="form-control form-select" data-placeholder="Type rider ID or name…">
                  <option value=""></option>
                  @if($selectedFilterRider)
                    <option value="{{ $selectedFilterRider->id }}" selected>{{ trim(($selectedFilterRider->rider_id ?? '') . '-' . ($selectedFilterRider->name ?? ''), '-') }}</option>
                  @endif
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('fuel_data.summary') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-search"></i>Search
        </button>
      </div>
    </form>
  </div>
</div>
<div class="rl-toast" id="rlToast" hidden></div>

<div class="modal fade" id="serviceChargeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Service Charges</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="service_charge_amount" class="form-label">Srv. Charges ({{ \App\Helpers\Currency::code() }})</label>
                <input type="number" min="0" step="0.01" class="form-control" id="service_charge_amount">
                <input type="hidden" id="service_charge_rider_id">
                <input type="hidden" id="service_charge_billing_month">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveServiceChargeBtn">Save</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script type="text/javascript" data-fuel-page-script>
window.initFuelMonthlyInvoices = function () {
  const root = document.getElementById('fuelMonthlyInvoicesList');
  if (!root) return;
  const indexUrl = root.dataset.indexUrl;
  const searchRidersUrl = root.dataset.searchRiders;
  if (window.__fuelMonthlyAbort) window.__fuelMonthlyAbort.abort();
  window.__fuelMonthlyAbort = new AbortController();
  const signal = window.__fuelMonthlyAbort.signal;

  function openFilter(e) {
    if (e) {
      e.preventDefault();
      e.stopPropagation();
    }
    document.getElementById('filterSidebar')?.classList.add('open');
    document.getElementById('filterOverlay')?.classList.add('show');
    document.getElementById('filterBtn')?.classList.add('is-open');
  }
  function closeFilter() {
    document.getElementById('filterSidebar')?.classList.remove('open');
    document.getElementById('filterOverlay')?.classList.remove('show');
    document.getElementById('filterBtn')?.classList.remove('is-open');
  }

  document.getElementById('actBtn')?.addEventListener('click', function (e) {
    e.stopPropagation();
    const menu = document.getElementById('actMenu');
    const dd = this.closest('.rl-dd');
    const open = menu && menu.hidden;
    if (menu) menu.hidden = !open;
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
    this.classList.toggle('is-open', !!open);
    dd?.classList.toggle('is-open', !!open);
  }, { signal: signal });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.rl-dd')) {
      const menu = document.getElementById('actMenu');
      const btn = document.getElementById('actBtn');
      if (menu) menu.hidden = true;
      btn?.setAttribute('aria-expanded', 'false');
      btn?.classList.remove('is-open');
      btn?.closest('.rl-dd')?.classList.remove('is-open');
    }
  }, { signal: signal });

  document.getElementById('filterBtn')?.addEventListener('click', openFilter, { signal: signal });
  document.getElementById('closeSidebar')?.addEventListener('click', closeFilter, { signal: signal });
  document.getElementById('filterOverlay')?.addEventListener('click', closeFilter, { signal: signal });
  document.getElementById('resetFiltersBtn')?.addEventListener('click', function () {
    window.location.href = indexUrl;
  }, { signal: signal });

  if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
    window.jQuery(function ($) {
      const $rider = $('#rider_id');
      if ($rider.hasClass('select2-hidden-accessible')) {
        $rider.select2('destroy');
      }
      $rider.select2({
        dropdownParent: $(document.body),
        allowClear: true,
        width: '100%',
        placeholder: $rider.data('placeholder') || 'Type rider ID or name…',
        minimumInputLength: 1,
        ajax: {
          url: searchRidersUrl,
          dataType: 'json',
          delay: 250,
          data: function (params) {
            return { q: params.term || '' };
          },
          processResults: function (data) {
            return { results: data.results || [] };
          },
          cache: true
        }
      });
    });
  }

  let ajaxSeq = 0;

  function currentQueryParams() {
    return Object.fromEntries(new URL(window.location.href).searchParams.entries());
  }

  function buildFilterParams(extra) {
    const params = {};
    const form = document.getElementById('filterForm');
    if (form) {
      new FormData(form).forEach(function (value, key) {
        if (key === '_token') return;
        const v = String(value || '').trim();
        if (v !== '') params[key] = v;
      });
    }
    const q = (document.getElementById('q')?.value || '').trim();
    if (q) params.quick_search = q;
    else delete params.quick_search;

    const billingMonthInput = document.getElementById('billing_month');
    if (billingMonthInput) params.billing_month = billingMonthInput.value || '';

    const current = currentQueryParams();
    if (current.sort) params.sort = current.sort;
    if (current.dir) params.dir = current.dir;
    if (current.per_page) params.per_page = current.per_page;

    return Object.assign(params, extra || {});
  }

  function applyStats(stats) {
    if (!stats) return;
    const setText = function (id, text) {
      const el = document.getElementById(id);
      if (el) el.textContent = text;
    };
    setText('stat_billing_month_label', stats.billing_month_label ?? 'All');
    setText('stat_invoice_count', stats.invoice_count ?? '0');
    setText('stat_transaction_count', stats.transaction_count ?? '0');
    setText('stat_total_qty', stats.total_qty ?? '0');
    setText('stat_total_subtotal', stats.total_subtotal ?? '0');
    setText('stat_total_vat', stats.total_vat ?? '0');
    setText('stat_service_charges', stats.service_charges ?? '0');
    setText('stat_total_amount', stats.total_amount ?? '0');
    if (window.NbWaveBanner && typeof window.NbWaveBanner.sanitizeStats === 'function') {
      window.NbWaveBanner.sanitizeStats(document.getElementById('fuelMonthlyInvoiceStats') || document);
    }
  }

  function loadFuelMonthlyInvoices(params, pushHistory) {
    const seq = ++ajaxSeq;
    const overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.style.display = 'flex';
    const loaderStart = Date.now();
    const requestParams = Object.assign({}, params || {});
    delete requestParams._token;

    const query = new URLSearchParams(requestParams).toString();
    fetch(indexUrl + (query ? '?' + query : ''), {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (seq !== ajaxSeq) return;
        const tbox = document.getElementById('tbox');
        const pagerWrap = document.getElementById('rlPagerWrap');
        if (tbox) tbox.innerHTML = data.html || data.tableData || '';
        if (pagerWrap) pagerWrap.innerHTML = data.pagination || data.paginationLinks || '';
        applyStats(data.stats);
        if (pushHistory !== false) {
          history.pushState(null, '', indexUrl + (query ? '?' + query : ''));
        }
      })
      .catch(function (err) { console.error(err); })
      .finally(function () {
        const elapsed = Date.now() - loaderStart;
        const remaining = 1000 - elapsed;
        setTimeout(function () {
          if (overlay) overlay.style.display = 'none';
        }, remaining > 0 ? remaining : 0);
      });
  }

  document.getElementById('filterForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    closeFilter();
    loadFuelMonthlyInvoices(buildFilterParams({ page: 1 }));
  }, { signal: signal });

  document.getElementById('q')?.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    loadFuelMonthlyInvoices(buildFilterParams({ page: 1 }));
  }, { signal: signal });
  document.getElementById('q')?.addEventListener('search', function () {
    if (this.value) return;
    loadFuelMonthlyInvoices(buildFilterParams({ page: 1 }));
  }, { signal: signal });

  document.getElementById('tbox')?.addEventListener('click', function (e) {
    const header = e.target.closest('th.sorting');
    if (!header) return;
    const key = header.getAttribute('data-k');
    if (!key) return;
    const current = currentQueryParams();
    const currentSort = current.sort || 'billing_month';
    const currentDir = current.dir || 'desc';
    const nextDir = currentSort === key && currentDir === 'asc' ? 'desc' : 'asc';
    loadFuelMonthlyInvoices(buildFilterParams({ sort: key, dir: nextDir, page: 1 }));
  }, { signal: signal });

  document.getElementById('rlPagerWrap')?.addEventListener('click', function (e) {
    const link = e.target.closest('a[data-page]');
    if (!link) return;
    e.preventDefault();
    const page = link.getAttribute('data-page');
    if (!page) return;
    loadFuelMonthlyInvoices(buildFilterParams({ page: page }));
  }, { signal: signal });

  document.getElementById('rlPagerWrap')?.addEventListener('change', function (e) {
    if (!e.target || e.target.id !== 'rlPerPage') return;
    const params = buildFilterParams({ per_page: e.target.value });
    delete params.page;
    loadFuelMonthlyInvoices(params);
  }, { signal: signal });

  window.addEventListener('popstate', function () {
    if (!document.getElementById('fuelMonthlyInvoicesList')) return;
    const summaryPath = new URL(indexUrl, window.location.origin).pathname.replace(/\/+$/, '');
    if (window.location.pathname.replace(/\/+$/, '') !== summaryPath) return;
    loadFuelMonthlyInvoices(currentQueryParams(), false);
  }, { signal: signal });

  let toastTimer;
  function toast(msg) {
    const el = document.getElementById('rlToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 2400);
  }

  document.getElementById('copyBtn')?.addEventListener('click', async function () {
    const table = document.getElementById('dataTableBuilder');
    if (!table) return;
    const headers = Array.from(table.querySelectorAll('thead th')).map(function (th) {
      return (th.childNodes[0]?.textContent || th.textContent || '').replace(/[⇅↑↓]/g, '').trim();
    });
    const rows = Array.from(table.querySelectorAll('tbody tr')).filter(function (tr) {
      return !tr.querySelector('.rl-empty');
    });
    const lines = [headers.join('\t')];
    rows.forEach(function (tr) {
      lines.push(Array.from(tr.children).map(function (td) {
        return (td.innerText || '').replace(/\s+/g, ' ').trim();
      }).join('\t'));
    });
    try {
      await navigator.clipboard.writeText(lines.join('\n'));
      toast('Copied ' + rows.length + ' row' + (rows.length === 1 ? '' : 's') + ' to clipboard');
    } catch (_) {
      toast('Could not copy to clipboard');
    }
  }, { signal: signal });

  const serviceChargeModalEl = document.getElementById('serviceChargeModal');
  const serviceChargeModal = serviceChargeModalEl ? new bootstrap.Modal(serviceChargeModalEl) : null;

  $(document).off('click.fuelMonthly').on('click.fuelMonthly', '.edit-service-charge', function (e) {
    e.preventDefault();
    $('#service_charge_rider_id').val($(this).data('rider-id'));
    $('#service_charge_billing_month').val($(this).data('billing-month'));
    $('#service_charge_amount').val($(this).data('amount'));
    serviceChargeModal?.show();
  });

  $('#saveServiceChargeBtn').off('click.fuelMonthly').on('click.fuelMonthly', function () {
    const amount = $('#service_charge_amount').val();
    if (amount === '' || Number(amount) < 0) {
      alert('Enter a valid service charge amount.');
      return;
    }

    $('#loading-overlay').show();
    $.ajax({
      url: '{{ route('fuel_data.summary.service_charges') }}',
      method: 'POST',
      data: {
        _token: '{{ csrf_token() }}',
        rider_id: $('#service_charge_rider_id').val(),
        billing_month: $('#service_charge_billing_month').val(),
        service_charges: amount
      },
      success: function (response) {
        if (response.success) {
          serviceChargeModal?.hide();
          loadFuelMonthlyInvoices(buildFilterParams());
          return;
        }
        alert(response.message || 'Failed to update service charges.');
      },
      error: function (xhr) {
        alert(xhr.responseJSON?.message || 'Failed to update service charges.');
      },
      complete: function () {
        $('#loading-overlay').hide();
      }
    });
  });
};
window.initFuelMonthlyInvoices();
</script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>
@endsection
