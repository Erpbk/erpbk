@extends('layouts.app')
@section('title', 'Supplier Invoices')
@php
  $hideModuleTopBarSlider = false;
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
@endpush

@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
  <div class="spinner-border text-primary" role="status"></div>
</div>

@can('suppliers_invoices_view')
@php
  $invIndexUrl = route('supplier_invoices.index');
  $invCreateUrl = route('supplier_invoices.create');
  $invImportUrl = route('supplier_invoices.import');
@endphp
<div class="module-list" id="supplierInvoicesListDemo"
  data-filter-ajax="{{ $invIndexUrl }}"
  data-csrf="{{ csrf_token() }}"
  data-index-url="{{ $invIndexUrl }}">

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
              <b>Invoice Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $rlActCount = 0; @endphp
              @can('suppliers_invoices_create')
              @php $rlActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
                data-size="xl" data-title="Add New Invoice" data-action="{{ $invCreateUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 5v14M5 12h14" />
                </svg>
                <span><b>Create New</b><small>Add a new supplier invoice</small></span>
              </a>
              @php $rlActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ $invImportUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 3v12M8 11l4 4 4-4M5 19h14" />
                </svg>
                <span><b>Import Invoice</b><small>Preview &amp; validate Excel / CSV</small></span>
              </a>
              @endcan
            </div>
            <div class="rl-menu-ft">Supplier Invoices · {{ $rlActCount }} actions</div>
          </div>
        </div>
        <a class="rl-btn" id="allBtn" href="{{ $invIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 6h16M4 12h16M4 18h10" />
          </svg>
          All
        </a>
      </div>
      <div class="rl-tb-right">
        <button type="button" class="rl-btn icon" id="copyBtn" title="Copy table to clipboard" aria-label="Copy table">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" id="copyIco">
            <rect x="8" y="8" width="12" height="12" rx="2" />
            <path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" />
          </svg>
        </button>
        <input class="rl-search" id="q" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
        <button type="button" class="rl-btn" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
        </button>
      </div>
    </div>

    <div class="rl-tbox" id="tbox">
      @include('supplier_invoices.invoice_table', ['data' => $data])
    </div>

    <div id="rlPagerWrap">
      @if(method_exists($data, 'links'))
        @include('components.riders-demo-pagination', ['paginator' => $data])
      @endif
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the supplier invoices list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" action="{{ $invIndexUrl }}" method="GET" data-rfp-skip-lock="1">
      @if(request()->filled('quick_search'))
      <input type="hidden" name="quick_search" id="filterQuickSearch" value="{{ request('quick_search') }}">
      @endif
      <div class="row">
        <div class="form-group col-md-12">
          <label for="supplier_id">Supplier</label>
          <select class="form-control" id="supplier_id" name="supplier_id">
            @php
              $suppliers = \App\Models\Supplier::query()->orderBy('name')->get(['id', 'name']);
            @endphp
            <option value="">Select</option>
            @foreach($suppliers as $company)
            <option value="{{ $company->id }}" {{ (string) request('supplier_id') === (string) $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-12">
          <label for="billing_month">Billing Month</label>
          <input type="month" name="billing_month" id="billing_month" class="form-control" value="{{ request('billing_month') }}">
        </div>
        <div class="form-group col-md-12">
          <label for="garage_id">Garage</label>
          <select class="form-control" id="garage_id" name="garage_id">
            <option value="">All</option>
            @foreach(\App\Models\Garages::query()->where('status', 1)->where('garage_type', 'internal')->orderBy('name')->get() as $g)
            <option value="{{ $g->id }}" {{ (string) request('garage_id') === (string) $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-12">
          <label for="inv_id">Invoice ID</label>
          <input type="text" name="inv_id" id="inv_id" class="form-control" placeholder="Filter by Invoice ID" value="{{ request('inv_id') }}">
        </div>
        <div class="form-group col-md-12">
          <label for="inv_date_from">Invoice Date From</label>
          <input type="date" name="inv_date_from" id="inv_date_from" class="form-control" value="{{ request('inv_date_from') }}">
        </div>
        <div class="form-group col-md-12">
          <label for="inv_date_to">Invoice Date To</label>
          <input type="date" name="inv_date_to" id="inv_date_to" class="form-control" value="{{ request('inv_date_to') }}">
        </div>
        <div class="col-md-12 form-group text-center">
          <button type="submit" class="btn btn-primary pull-right mt-3"><i class="fa fa-filter mx-2"></i> Filter Data</button>
        </div>
      </div>
    </form>
  </div>
</div>
<div class="rl-toast" id="rlToast" hidden></div>
@else
<div class="alert alert-danger mt-4" role="alert">
  You do not have permission to view supplier invoices.
</div>
@endcan
@endsection

@section('page-script')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Supplier Invoice',
  'confirmText' => 'This will submit a delete request or move the invoice to the Recycle Bin.',
  'method' => 'GET',
])
<script>
(function () {
  const root = document.getElementById('supplierInvoicesListDemo');
  if (!root) return;

  const cfg = {
    filterAjax: root.dataset.filterAjax,
    csrf: root.dataset.csrf,
    indexUrl: root.dataset.indexUrl,
  };

  let toastTimer;
  function toast(msg) {
    const el = document.getElementById('rlToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 2400);
  }

  function setMenu(open) {
    const menu = document.getElementById('actMenu');
    const btn = document.getElementById('actBtn');
    const chev = document.getElementById('chev');
    if (!menu || !btn) return;
    menu.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (chev) chev.innerHTML = open ? '<path d="m6 15 6-6 6 6"/>' : '<path d="m6 9 6 6 6-6"/>';
  }

  document.getElementById('actBtn')?.addEventListener('click', function (e) {
    e.stopPropagation();
    const menu = document.getElementById('actMenu');
    setMenu(menu.hidden);
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.rl-dd')) setMenu(false);
  });
  document.getElementById('actMenu')?.addEventListener('click', function () { setMenu(false); });

  function openFilter(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    document.getElementById('filterSidebar')?.classList.add('open');
    document.getElementById('filterOverlay')?.classList.add('show');
  }
  function closeFilter() {
    document.getElementById('filterSidebar')?.classList.remove('open');
    document.getElementById('filterOverlay')?.classList.remove('show');
  }
  document.getElementById('filterBtn')?.addEventListener('click', openFilter);
  document.getElementById('closeSidebar')?.addEventListener('click', closeFilter);
  document.getElementById('filterOverlay')?.addEventListener('click', closeFilter);
  document.getElementById('filterForm')?.addEventListener('submit', function () {
    const q = document.getElementById('q');
    let hidden = document.getElementById('filterQuickSearch');
    if (q && q.value) {
      if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'quick_search';
        hidden.id = 'filterQuickSearch';
        this.appendChild(hidden);
      }
      hidden.value = q.value;
    } else if (hidden) {
      hidden.remove();
    }
    closeFilter();
  });

  if (window.jQuery) {
    jQuery(function ($) {
      $('#supplier_id,#garage_id').each(function () {
        if ($(this).length) {
          $(this).select2({ dropdownParent: $('#searchTopbody'), allowClear: true, placeholder: 'Select' });
        }
      });
    });
  }

  let ajaxSeq = 0;
  function currentParams(extra) {
    const params = new URLSearchParams(new URL(window.location.href).search);
    if (extra) {
      Object.keys(extra).forEach(k => {
        if (extra[k] === null || extra[k] === undefined || extra[k] === '') params.delete(k);
        else params.set(k, extra[k]);
      });
    }
    return params;
  }

  function refreshTable(extra) {
    const seq = ++ajaxSeq;
    const params = currentParams(extra);
    const qEl = document.getElementById('q');
    if (qEl) {
      if (qEl.value) params.set('quick_search', qEl.value);
      else params.delete('quick_search');
    }
    const overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.style.display = 'flex';

    const url = new URL(cfg.filterAjax, window.location.origin);
    params.forEach((v, k) => url.searchParams.set(k, v));

    fetch(url.toString(), {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
    })
      .then(r => r.json())
      .then(data => {
        if (seq !== ajaxSeq) return;
        if (!data.success) { toast(data.message || 'Search failed'); return; }
        const tbox = document.getElementById('tbox');
        const pagerWrap = document.getElementById('rlPagerWrap');
        if (tbox && data.html) tbox.innerHTML = data.html;
        if (pagerWrap && data.pagination !== undefined) pagerWrap.innerHTML = data.pagination;
        const newUrl = new URL(window.location.href);
        Array.from(newUrl.searchParams.keys()).forEach(k => newUrl.searchParams.delete(k));
        params.forEach((v, k) => newUrl.searchParams.set(k, v));
        history.replaceState({}, '', newUrl.toString());
        bindTableEvents();
      })
      .catch(() => toast('Could not refresh supplier invoices'))
      .finally(() => { if (overlay) overlay.style.display = 'none'; });
  }

  const qInput = document.getElementById('q');
  qInput?.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    refreshTable({ page: 1 });
  });
  qInput?.addEventListener('search', function () {
    if (!this.value) refreshTable({ page: 1 });
  });

  document.getElementById('rlPagerWrap')?.addEventListener('click', function (e) {
    const a = e.target.closest('a.rl-pg[data-page]');
    if (!a) return;
    e.preventDefault();
    refreshTable({ page: a.dataset.page });
    const tbox = document.getElementById('tbox');
    if (tbox) tbox.scrollTop = 0;
  });
  document.getElementById('rlPagerWrap')?.addEventListener('change', function (e) {
    if (e.target.id !== 'rlPerPage') return;
    refreshTable({ per_page: e.target.value, page: 1 });
  });

  function bindTableEvents() {
    const head = document.getElementById('rlHead');
    const body = document.getElementById('rlBody');
    if (head && body) {
      head.querySelectorAll('th.sorting').forEach((th, colIndex) => {
        th.onclick = () => {
          const rows = Array.from(body.querySelectorAll('tr'));
          const isAsc = th.classList.contains('sorted-asc');
          head.querySelectorAll('th').forEach(h => {
            h.classList.remove('sorted-asc', 'sorted-desc', 'on');
            const ar = h.querySelector('.ar');
            if (ar) ar.textContent = '⇅';
          });
          th.classList.add(isAsc ? 'sorted-desc' : 'sorted-asc', 'on');
          const ar = th.querySelector('.ar');
          if (ar) ar.textContent = isAsc ? '↓' : '↑';
          rows.sort((a, b) => {
            let aText = (a.children[colIndex]?.textContent || '').trim().toLowerCase();
            let bText = (b.children[colIndex]?.textContent || '').trim().toLowerCase();
            const aVal = isNaN(aText) ? aText : parseFloat(aText);
            const bVal = isNaN(bText) ? bText : parseFloat(bText);
            if (aVal < bVal) return isAsc ? 1 : -1;
            if (aVal > bVal) return isAsc ? -1 : 1;
            return 0;
          });
          rows.forEach(row => body.appendChild(row));
        };
      });
    }
  }
  bindTableEvents();

  document.getElementById('copyBtn')?.addEventListener('click', async function () {
    const table = document.getElementById('dataTableBuilder');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tbody tr')).filter(tr => !tr.querySelector('.rl-empty'));
    const headers = Array.from(table.querySelectorAll('thead th')).filter(th => !th.classList.contains('nosort'));
    const txt = [headers.map(h => (h.textContent || '').replace(/[⇅↑↓]/g, '').trim()).join('\t')]
      .concat(rows.map(tr => Array.from(tr.children).slice(0, headers.length).map(td => {
        const clone = td.cloneNode(true);
        clone.querySelectorAll('.dropdown').forEach(n => n.remove());
        return clone.innerText.replace(/\s+/g, ' ').trim() || '-';
      }).join('\t'))).join('\n');
    try {
      await navigator.clipboard.writeText(txt);
      toast('Copied ' + rows.length + ' row' + (rows.length === 1 ? '' : 's'));
    } catch (_) {
      toast('Could not copy to clipboard');
    }
  });
})();
</script>
@endsection
