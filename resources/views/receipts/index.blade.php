@extends('layouts.app')
@section('title', 'Receipts')
@php
  $hideModuleTopBarSlider = true;
  $totals = $totals ?? [];
  $banks = $banks ?? \App\Models\Banks::active()->get();
  $activeFilter = $activeFilter ?? 'all';
  $money = static fn ($n) => \App\Helpers\Currency::format((float) $n, 2);
  $cardOn = static fn (string $key) => $activeFilter === $key;
@endphp
@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/cheques-list.css') }}?v={{ @filemtime(public_path('css/cheques-list.css')) ?: time() }}">
@endpush

@section('content')
@can('cash_&_banks_receipts_view')
<div class="module-list cheques-list receipts-list" id="receiptsList"
     data-index-url="{{ route('receipts.index') }}"
     data-csrf="{{ csrf_token() }}"
     data-filter="{{ $activeFilter }}">
  <div class="rl-wrap">
    @include('flash::message')

    @php
      $icoOpen = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>';
      $icoOk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>';
      $icoCash = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>';
      $icoCal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
      $tickerCards = [
        [
          'filter' => 'cash',
          'name' => 'Cash',
          'category' => 'Mode',
          'a_label' => 'COUNT',
          'a_value' => (int) ($totals['cash_count'] ?? 0),
          'a_stat' => 'cash_count',
          'a_filter' => 'cash',
          'a_ico' => $icoCash,
          'b_label' => 'ALL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_stat' => 'count',
          'b_filter' => 'all',
          'b_ico' => $icoOpen,
          'sel_filters' => ['cash'],
        ],
        [
          'filter' => 'online',
          'name' => 'Online',
          'category' => 'Mode',
          'a_label' => 'COUNT',
          'a_value' => (int) ($totals['online_count'] ?? 0),
          'a_stat' => 'online_count',
          'a_filter' => 'online',
          'a_ico' => $icoOk,
          'b_label' => 'ALL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_stat' => 'count',
          'b_filter' => 'all',
          'b_ico' => $icoOpen,
          'sel_filters' => ['online'],
        ],
        [
          'filter' => 'cheque',
          'name' => 'Cheque',
          'category' => 'Mode',
          'a_label' => 'COUNT',
          'a_value' => (int) ($totals['cheque_count'] ?? 0),
          'a_stat' => 'cheque_count',
          'a_filter' => 'cheque',
          'a_ico' => $icoOk,
          'b_label' => 'ALL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_stat' => 'count',
          'b_filter' => 'all',
          'b_ico' => $icoOpen,
          'sel_filters' => ['cheque'],
        ],
        [
          'filter' => 'credit',
          'name' => 'Credit',
          'category' => 'Mode',
          'a_label' => 'COUNT',
          'a_value' => (int) ($totals['credit_count'] ?? 0),
          'a_stat' => 'credit_count',
          'a_filter' => 'credit',
          'a_ico' => $icoOk,
          'b_label' => 'ALL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_stat' => 'count',
          'b_filter' => 'all',
          'b_ico' => $icoOpen,
          'sel_filters' => ['credit'],
        ],
        [
          'filter' => 'month',
          'name' => 'This Month',
          'category' => 'Period',
          'a_label' => 'COUNT',
          'a_value' => (int) ($totals['month_count'] ?? 0),
          'a_stat' => 'month_count',
          'a_filter' => 'month',
          'a_ico' => $icoCal,
          'b_label' => 'TOTAL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_stat' => 'count',
          'b_filter' => 'all',
          'b_ico' => $icoOpen,
          'sel_filters' => ['month'],
        ],
      ];
    @endphp

    <div class="rl-ticker" id="rlTicker" aria-label="Receipt summary cards">
      <div class="rl-track" id="rlTrack">
        @foreach([$tickerCards, $tickerCards] as $loopIdx => $cardSet)
        @foreach($cardSet as $c)
        @php
          $selFilters = $c['sel_filters'] ?? [$c['filter']];
          $isSel = in_array($activeFilter, $selFilters, true);
        @endphp
        <div class="rl-card{{ $isSel ? ' sel' : '' }}" data-filter="{{ $c['filter'] }}" title="{{ $c['name'] }}" @if($loopIdx === 1) aria-hidden="true" @endif>
          <div class="rl-card-hd">
            <h4>{{ $c['name'] }}</h4>
            <small>{{ $c['category'] }}</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a" @if(!empty($c['a_filter'])) data-filter="{{ $c['a_filter'] }}" @endif>{!! $c['a_ico'] !!}<span>{{ $c['a_label'] }}</span><b @if(!empty($c['a_stat'])) data-stat="{{ $c['a_stat'] }}" @endif>{{ $c['a_value'] }}</b></div>
            <div class="rl-box i" @if(!empty($c['b_filter'])) data-filter="{{ $c['b_filter'] }}" @endif>{!! $c['b_ico'] !!}<span>{{ $c['b_label'] }}</span><b @if(!empty($c['b_stat'])) data-stat="{{ $c['b_stat'] }}" @endif>{{ $c['b_value'] }}</b></div>
          </div>
        </div>
        @endforeach
        @endforeach
      </div>
    </div>

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="actBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" id="chev"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="rl-menu" id="actMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Receipt Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $rcpActCount = 0; @endphp
              @can('cash_&_banks_receipts_create')
              @php $rcpActCount++; @endphp
              <a role="menuitem" href="javascript:void(0);" class="mi show-modal" data-size="xl" data-title="Add New Receipt" data-action="{{ route('receipts.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 5v14M5 12h14"/>
                </svg>
                <span><b>New Receipt</b><small>Create a receipt voucher</small></span>
              </a>
              @endcan
              @php $rcpActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="rcpFilterBtn" data-bs-toggle="modal" data-bs-target="#rcpAdvancedFilterModal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 5h16M7 12h10M10 19h4"/>
                </svg>
                <span><b>Advanced Filter</b><small>Date, bank, voucher, reference</small></span>
              </button>
              @php $rcpActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="rcpExportBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                  <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3"/>
                </svg>
                <span><b>Export Receipts</b><small>Download the current page as CSV</small></span>
              </button>
              @php $rcpActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="rcpPrintBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M6 9V3h12v6"/>
                  <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/>
                  <path d="M6 13h12v8H6z"/>
                </svg>
                <span><b>Print List</b><small>Print the current receipt list</small></span>
              </button>
            </div>
            <div class="rl-menu-ft">Payments · {{ $rcpActCount }} actions</div>
          </div>
        </div>
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="q" name="quick_search" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
      </div>
    </div>

    <div class="nb-wave-banner" aria-label="Receipt summary stats" id="rcpTrack">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-receipt"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Receipts</h2>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <button type="button" class="nb-wave-banner__stat{{ $cardOn('all') ? ' is-on' : '' }}" data-filter="all" title="All payments">
          <div class="nb-wave-banner__stat-value" id="stat_count">{{ number_format((int) ($totals['count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Total</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-info" data-filter="__noop" title="Total amount" disabled>
          <div class="nb-wave-banner__stat-value" id="stat_amount">{!! $money($totals['amount'] ?? 0) !!}</div>
          <div class="nb-wave-banner__stat-label">Amount</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-warning{{ $cardOn('month') ? ' is-on' : '' }}" data-filter="month" title="This month">
          <div class="nb-wave-banner__stat-value" id="stat_month_count">{{ number_format((int) ($totals['month_count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">This Month</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-success" data-filter="__noop" title="Amount this month" disabled>
          <div class="nb-wave-banner__stat-value" id="stat_month_amount">{!! $money($totals['month_amount'] ?? 0) !!}</div>
          <div class="nb-wave-banner__stat-label">Month Amount</div>
        </button>
      </div>
    </div>

    <div class="chq-results" id="rcpResults">
      <div class="chq-table-loading" id="rcpTableLoading" hidden aria-hidden="true">
        <div class="spinner-border text-primary" role="status"></div>
      </div>
      <div class="rl-tbox" id="tbox">
        @include('receipts.table', [
          'data' => $data,
          'listTable' => true,
          'showPagination' => false,
        ])
      </div>

      <div id="rlPagerWrap">
        @if(method_exists($data, 'links'))
          @include('components.list-pagination', [
            'paginator' => $data,
            'entityLabel' => 'receipts',
          ])
        @endif
      </div>
    </div>
  </div>
</div>

{{-- Advanced filter modal --}}
<div class="modal fade" id="rcpAdvancedFilterModal" tabindex="-1" aria-labelledby="rcpAdvancedFilterLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rcpAdvancedFilterLabel">Filter Receipts</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="rcpAdvancedFilterForm">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label" for="filter_voucher_id">Voucher ID</label>
            <input type="text" name="voucher_id" id="filter_voucher_id" class="form-control" placeholder="e.g. PV-0001" value="{{ request('voucher_id') }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="filter_date_of_receipt">Date of Receipt</label>
            <input type="date" name="date_of_receipt" id="filter_date_of_receipt" class="form-control" value="{{ request('date_of_receipt') }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="filter_billing_month">Billing Month</label>
            <input type="month" name="billing_month" id="filter_billing_month" class="form-control" value="{{ request('billing_month') }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="filter_amount_type">Receipt Mode</label>
            <select class="form-control" id="filter_amount_type" name="amount_type">
              <option value="">Select</option>
              @foreach(['Cash', 'Online', 'Cheque', 'Credit'] as $mode)
              <option value="{{ $mode }}" {{ request('amount_type') == $mode ? 'selected' : '' }}>{{ $mode }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label" for="filter_bank_id">Bank / Cash</label>
            <select class="form-control" id="filter_bank_id" name="bank_id">
              <option value="">Select</option>
              @foreach($banks as $bank)
              <option value="{{ $bank->id }}" {{ (string) request('bank_id') === (string) $bank->id ? 'selected' : '' }}>
                {{ optional($bank->account)->account_code }} - {{ optional($bank->account)->name ?? $bank->name }}
              </option>
              @endforeach
            </select>
          </div>
          <div class="mb-0">
            <label class="form-label" for="filter_reference">Reference</label>
            <input type="text" name="reference" id="filter_reference" class="form-control" placeholder="Filter by reference" value="{{ request('reference') }}">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" id="rcpClearFiltersBtn">Clear</button>
          <button type="submit" class="btn btn-primary">Apply Filters</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="rl-toast" id="rlToast" hidden></div>
@else
  <div class="text-center mt-5">
    <h3>You do not have permission to view Receipts.</h3>
  </div>
@endcan
@endsection

@section('page-script')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Receipt',
  'confirmText' => 'This will submit a delete request or move the receipt to the Recycle Bin.',
])
<script>
(function () {
  const root = document.getElementById('receiptsList');
  if (!root) return;

  const cfg = {
    indexUrl: root.dataset.indexUrl,
    csrf: root.dataset.csrf,
  };

  let searchTimer = null;
  let ajaxSeq = 0;
  let toastTimer;
  const ADV_KEYS = ['voucher_id', 'date_of_receipt', 'billing_month', 'amount_type', 'bank_id', 'reference', 'period', 'filter'];

  function toast(msg) {
    const el = document.getElementById('rlToast');
    if (!el) return;
    el.textContent = msg;
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 2400);
  }
  window.rlToast = toast;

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
    setMenu(!!menu?.hidden);
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.rl-dd')) setMenu(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setMenu(false);
  });
  document.getElementById('actMenu')?.addEventListener('click', function () {
    setMenu(false);
  });

  function skipColumnIndexes(table) {
    const skip = new Set();
    const headers = table.querySelectorAll('thead th');
    if (headers.length) skip.add(headers.length - 1);
    return skip;
  }

  function removeSkippedColumns(table, skip) {
    const indexes = Array.from(skip).sort(function (a, b) { return b - a; });
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      indexes.forEach(function (idx) {
        if (tr.children[idx]) tr.children[idx].remove();
      });
    });
  }

  document.getElementById('rcpPrintBtn')?.addEventListener('click', function () {
    const source = document.querySelector('#tbox table');
    if (!source) {
      toast('Nothing to print');
      return;
    }
    const table = source.cloneNode(true);
    removeSkippedColumns(table, skipColumnIndexes(table));
    table.querySelectorAll('.ar, .dropdown, .pending-deletion-lock').forEach(function (el) { el.remove(); });
    table.querySelectorAll('img.app-currency-icon').forEach(function (img) {
      const mark = document.createTextNode((img.getAttribute('alt') || img.getAttribute('title') || '').trim() || 'AED');
      img.replaceWith(mark);
    });
    table.querySelectorAll('a').forEach(function (a) {
      const span = document.createElement('span');
      span.textContent = (a.textContent || '').replace(/\s+/g, ' ').trim();
      a.replaceWith(span);
    });
    table.querySelectorAll('th, td').forEach(function (cell) {
      cell.textContent = (cell.textContent || '').replace(/\s+/g, ' ').trim();
      cell.removeAttribute('style');
      cell.removeAttribute('class');
    });

    const filterLabel = (
      document.querySelector('#rcpTrack .nb-wave-banner__stat.is-on .nb-wave-banner__stat-label')?.textContent
      || 'All'
    ).replace(/\s+/g, ' ').trim();
    const rowCount = table.querySelectorAll('tbody tr').length;
    const printedAt = new Date().toLocaleString();
    const search = (document.getElementById('q')?.value || '').trim();

    const html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Payments</title><style>'
      + '@page{margin:12mm}'
      + 'body{font-family:Arial,sans-serif;font-size:11px;color:#111;margin:0;padding:16px}'
      + '.hd{margin-bottom:14px;padding-bottom:8px;border-bottom:2px solid #111}'
      + '.hd h1{margin:0 0 4px;font-size:18px}'
      + '.hd .meta{color:#555;font-size:11px}'
      + 'table{width:100%;border-collapse:collapse}'
      + 'th,td{border:1px solid #333;padding:5px 6px;vertical-align:top;text-align:left}'
      + 'th{background:#f0f0f0;font-weight:700;text-align:center}'
      + '@media print{body{padding:0}}</style></head><body>'
      + '<div class="hd"><h1>Payments</h1><div class="meta">'
      + '<strong>Filter:</strong> ' + filterLabel
      + (search ? ' | <strong>Search:</strong> ' + search.replace(/</g, '&lt;') : '')
      + ' | <strong>Rows:</strong> ' + rowCount
      + ' | <strong>Printed:</strong> ' + printedAt
      + '</div></div>'
      + table.outerHTML
      + '<script>window.onload=function(){window.focus();window.print();};<\/script>'
      + '</body></html>';

    const win = window.open('', '_blank', 'width=1200,height=800');
    if (!win) {
      toast('Allow pop-ups to print');
      return;
    }
    win.document.open();
    win.document.write(html);
    win.document.close();
  });

  document.getElementById('rcpExportBtn')?.addEventListener('click', function () {
    const table = document.querySelector('#tbox table');
    if (!table) return;
    const skip = skipColumnIndexes(table);
    const rows = [];
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      const cells = [...tr.querySelectorAll('th,td')].filter(function (td, idx) {
        return !skip.has(idx);
      }).map(function (td) {
        return '"' + String(td.innerText || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"';
      });
      if (cells.length) rows.push(cells.join(','));
    });
    const blob = new Blob(['\ufeff' + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'receipts.csv';
    a.click();
    URL.revokeObjectURL(a.href);
  });

  function currentParams(extra) {
    const url = new URL(window.location.href);
    const params = new URLSearchParams(url.search);
    if (extra) {
      Object.keys(extra).forEach(function (k) {
        if (extra[k] === null || extra[k] === undefined || extra[k] === '') params.delete(k);
        else params.set(k, extra[k]);
      });
    }
    return params;
  }

  function filterToParams(filter) {
    const clear = {
      filter: null,
      amount_type: null,
      period: null,
      page: 1,
    };
    switch (filter) {
      case 'cash': return Object.assign({}, clear, { filter: 'cash', amount_type: 'Cash' });
      case 'online': return Object.assign({}, clear, { filter: 'online', amount_type: 'Online' });
      case 'cheque': return Object.assign({}, clear, { filter: 'cheque', amount_type: 'Cheque' });
      case 'credit': return Object.assign({}, clear, { filter: 'credit', amount_type: 'Credit' });
      case 'month': return Object.assign({}, clear, { filter: 'month', period: 'month' });
      default: return clear;
    }
  }

  function paramsToFilter(params) {
    if (params.get('period') === 'month' || params.get('filter') === 'month') return 'month';
    const at = (params.get('amount_type') || '').toLowerCase();
    if (['cash', 'online', 'cheque', 'credit'].indexOf(at) !== -1) return at;
    const f = (params.get('filter') || '').toLowerCase();
    if (['cash', 'online', 'cheque', 'credit'].indexOf(f) !== -1) return f;
    return 'all';
  }

  function setActiveFilter(filter) {
    const key = filter || 'all';
    root.dataset.filter = key;
    document.querySelectorAll('#rcpTrack .nb-wave-banner__stat[data-filter]').forEach(function (card) {
      if (card.dataset.filter === '__noop') return;
      card.classList.toggle('is-on', (card.dataset.filter || '') === key);
    });
    document.querySelectorAll('#rlTicker .rl-card').forEach(function (card) {
      const boxes = card.querySelectorAll('.rl-box[data-filter]');
      let sel = false;
      boxes.forEach(function (box) {
        const match = (box.dataset.filter || '') === key;
        box.classList.toggle('is-on', match);
        if (match) sel = true;
      });
      if (!sel && (card.dataset.filter || '') === key) sel = true;
      card.classList.toggle('sel', sel);
    });
  }

  function refreshTable(extra) {
    const seq = ++ajaxSeq;
    const params = currentParams(extra);
    ADV_KEYS.forEach(function (k) {
      if (extra && Object.prototype.hasOwnProperty.call(extra, k) && (extra[k] === null || extra[k] === '')) {
        params.delete(k);
      }
    });
    const qEl = document.getElementById('q');
    if (qEl) {
      if (qEl.value) params.set('quick_search', qEl.value);
      else params.delete('quick_search');
    }

    const loading = document.getElementById('rcpTableLoading');
    const results = document.getElementById('rcpResults');
    if (loading) {
      loading.hidden = false;
      loading.setAttribute('aria-hidden', 'false');
    }
    if (results) results.classList.add('is-loading');

    fetch(cfg.indexUrl + '?' + params.toString(), {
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
        if (tbox && (data.html !== undefined || data.tableData !== undefined)) {
          tbox.innerHTML = data.html || data.tableData;
        }
        if (pagerWrap && data.pagination !== undefined) pagerWrap.innerHTML = data.pagination;
        if (data.totals) {
          const countEl = document.getElementById('stat_count');
          const monthCountEl = document.getElementById('stat_month_count');
          const amountEl = document.getElementById('stat_amount');
          const monthAmountEl = document.getElementById('stat_month_amount');
          if (countEl && data.totals.count !== undefined) countEl.textContent = Number(data.totals.count).toLocaleString();
          if (monthCountEl && data.totals.month_count !== undefined) monthCountEl.textContent = Number(data.totals.month_count).toLocaleString();
          if (amountEl) {
            if (data.totals.amount_html) amountEl.innerHTML = data.totals.amount_html;
            else if (data.totals.amount_plain) amountEl.textContent = data.totals.amount_plain;
          }
          if (monthAmountEl) {
            if (data.totals.month_amount_html) monthAmountEl.innerHTML = data.totals.month_amount_html;
            else if (data.totals.month_amount_plain) monthAmountEl.textContent = data.totals.month_amount_plain;
          }
          document.querySelectorAll('#rlTicker [data-stat]').forEach(function (el) {
            const k = el.getAttribute('data-stat');
            if (!k || data.totals[k] === undefined) return;
            el.textContent = Number(data.totals[k]).toLocaleString();
          });
        }
        setActiveFilter(data.filter || paramsToFilter(params));

        const newUrl = new URL(cfg.indexUrl, window.location.origin);
        params.forEach(function (v, k) { newUrl.searchParams.set(k, v); });
        history.replaceState({}, '', newUrl.toString());
        bindTableSort();
      })
      .catch(function () { /* keep current table */ })
      .finally(function () {
        if (seq !== ajaxSeq) return;
        if (loading) {
          loading.hidden = true;
          loading.setAttribute('aria-hidden', 'true');
        }
        if (results) results.classList.remove('is-loading');
      });
  }

  document.getElementById('rcpTrack')?.addEventListener('click', function (e) {
    const card = e.target.closest('.nb-wave-banner__stat[data-filter]');
    if (!card || card.dataset.filter === '__noop' || card.disabled) return;
    e.preventDefault();
    const next = card.dataset.filter || 'all';
    const active = root.dataset.filter || 'all';
    const filter = active === next ? 'all' : next;
    setActiveFilter(filter);
    refreshTable(filterToParams(filter));
  });

  (function initTicker() {
    const tk = document.getElementById('rlTicker');
    const track = document.getElementById('rlTrack');
    if (!tk || !track || !track.querySelector('.rl-card')) return;

    let down = false;
    let moved = false;
    let sx = 0;
    let baseX = 0;
    let half = 0;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const measure = function () { half = track.scrollWidth / 2; };
    measure();
    window.addEventListener('resize', measure);

    const readX = function () {
      const t = getComputedStyle(track).transform;
      if (!t || t === 'none') return 0;
      try { return new DOMMatrixReadOnly(t).m41; } catch (err) { return 0; }
    };
    const wrapX = function (x) {
      if (half <= 0) return x;
      while (x <= -half) x += half;
      while (x > 0) x -= half;
      return x;
    };
    const applyX = function (x) {
      track.style.transform = 'translate3d(' + wrapX(x) + 'px,0,0)';
    };
    const enterManual = function () {
      if (reduce) return;
      baseX = readX();
      tk.classList.add('is-manual');
      applyX(baseX);
    };
    const exitManual = function () {
      tk.classList.remove('is-manual', 'dragging');
      track.style.removeProperty('transform');
    };

    tk.addEventListener('mouseleave', function () {
      down = false;
      if (!reduce) exitManual();
    });
    tk.addEventListener('pointerdown', function (e) {
      down = true;
      moved = false;
      sx = e.clientX;
      enterManual();
      baseX = readX();
      tk.classList.add('dragging');
    });
    window.addEventListener('pointermove', function (e) {
      if (!down) return;
      const dx = e.clientX - sx;
      if (Math.abs(dx) > 4) moved = true;
      applyX(baseX + dx);
    });
    window.addEventListener('pointerup', function () {
      down = false;
      tk.classList.remove('dragging');
    });
    tk.addEventListener('wheel', function (e) {
      e.preventDefault();
      enterManual();
      baseX = wrapX(readX() - (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY));
      applyX(baseX);
    }, { passive: false });

    tk.addEventListener('click', function (e) {
      if (moved) {
        e.stopPropagation();
        e.preventDefault();
        moved = false;
        return;
      }
      const box = e.target.closest('.rl-box[data-filter]');
      const card = e.target.closest('.rl-card[data-filter]');
      const next = (box && box.dataset.filter) || (card && card.dataset.filter);
      if (!next) return;
      e.preventDefault();
      const active = root.dataset.filter || 'all';
      const filter = active === next ? 'all' : next;
      setActiveFilter(filter);
      refreshTable(filterToParams(filter));
    }, true);
  })();

  setActiveFilter(root.dataset.filter || 'all');

  const qInput = document.getElementById('q');
  qInput?.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      refreshTable({ page: 1 });
    }, 400);
  });
  qInput?.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    clearTimeout(searchTimer);
    refreshTable({ page: 1 });
  });
  qInput?.addEventListener('search', function () {
    if (!this.value) {
      clearTimeout(searchTimer);
      refreshTable({ page: 1 });
    }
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

  document.getElementById('rcpAdvancedFilterForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    const extra = { page: 1, filter: null, period: null };
    ['voucher_id', 'date_of_receipt', 'billing_month', 'amount_type', 'bank_id', 'reference'].forEach(function (k) {
      const v = String(fd.get(k) || '').trim();
      extra[k] = v || null;
    });
    if (extra.amount_type) {
      extra.filter = String(extra.amount_type).toLowerCase();
    }
    const modalEl = document.getElementById('rcpAdvancedFilterModal');
    if (modalEl && window.bootstrap?.Modal) {
      bootstrap.Modal.getInstance(modalEl)?.hide();
    }
    refreshTable(extra);
  });

  document.getElementById('rcpClearFiltersBtn')?.addEventListener('click', function () {
    const form = document.getElementById('rcpAdvancedFilterForm');
    if (form) form.reset();
    const extra = {
      page: 1,
      filter: null,
      period: null,
      voucher_id: null,
      date_of_receipt: null,
      billing_month: null,
      amount_type: null,
      bank_id: null,
      reference: null,
    };
    const modalEl = document.getElementById('rcpAdvancedFilterModal');
    if (modalEl && window.bootstrap?.Modal) {
      bootstrap.Modal.getInstance(modalEl)?.hide();
    }
    setActiveFilter('all');
    refreshTable(extra);
  });

  function bindTableSort() {
    const table = document.querySelector('#tbox #dataTableBuilder');
    if (!table) return;
    const headers = table.querySelectorAll('th.sorting');
    const tbody = table.querySelector('tbody');
    if (!tbody) return;
    headers.forEach(function (header, colIndex) {
      header.onclick = function () {
        const rows = Array.from(tbody.querySelectorAll('tr')).filter(function (tr) {
          return !tr.querySelector('td[colspan]');
        });
        const isAsc = header.classList.contains('sorted-asc');
        headers.forEach(function (h) { h.classList.remove('sorted-asc', 'sorted-desc'); });
        header.classList.add(isAsc ? 'sorted-desc' : 'sorted-asc');
        rows.sort(function (a, b) {
          let aText = (a.children[colIndex]?.textContent || '').trim().toLowerCase();
          let bText = (b.children[colIndex]?.textContent || '').trim().toLowerCase();
          const aVal = isNaN(aText.replace(/,/g, '')) ? aText : parseFloat(aText.replace(/,/g, ''));
          const bVal = isNaN(bText.replace(/,/g, '')) ? bText : parseFloat(bText.replace(/,/g, ''));
          if (aVal < bVal) return isAsc ? 1 : -1;
          if (aVal > bVal) return isAsc ? -1 : 1;
          return 0;
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
      };
    });
  }
  bindTableSort();
})();
</script>
@endsection
