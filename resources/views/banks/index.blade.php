@extends('layouts.app')
@section('title', 'Cash & Banks')
@php
  $hideModuleTopBarSlider = true;
  $totals = $totals ?? [];
  $money = static fn ($n) => \App\Helpers\Currency::format((float) $n, 2);
  $statusFilter = (string) request('status', '');
  $balanceFilter = (string) request('balance', '');
  $kindFilter = (string) request('kind', '');
  $setupFilter = (string) request('setup', '');
  $activeTicker = match (true) {
    $statusFilter === '1' => 'active',
    $statusFilter === '3' => 'inactive',
    $balanceFilter === 'credit' => 'credit',
    $balanceFilter === 'debit' => 'debit',
    $balanceFilter === 'zero' => 'zero',
    $kindFilter === 'cash' => 'cash',
    $kindFilter === 'bank' => 'bank',
    $setupFilter === 'iban' => 'iban',
    $setupFilter === 'no_iban' => 'no_iban',
    $setupFilter === 'swift' => 'swift',
    $setupFilter === 'no_swift' => 'no_swift',
    default => 'all',
  };
@endphp
@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/cheques-list.css') }}?v={{ @filemtime(public_path('css/cheques-list.css')) ?: time() }}">
<style>
  .module-list.banks-list .nb-wave-banner__stat[data-status]:not([data-status="__noop"]) { cursor: pointer; }
  .module-list.banks-list .nb-wave-banner__stat[data-status="__noop"] { cursor: default; pointer-events: none; }
  .module-list.banks-list .chq-st.bank-active { background: #dcfce7; color: #15803d; }
  .module-list.banks-list .chq-st.bank-inactive { background: #fee2e2; color: #b91c1c; }
  .module-list.banks-list .rl-tbox td.desc {
    white-space: normal;
    min-width: 220px;
    max-width: 360px;
    font-size: 12px;
    color: #64748b;
    text-align: left;
    word-break: break-word;
  }

</style>
@endpush

@section('content')
@canany(['cash_&_banks_banks_view', 'bank_view'])
<div class="module-list cheques-list banks-list" id="banksList"
     data-index-url="{{ route('banks.index') }}"
     data-csrf="{{ csrf_token() }}"
     data-filter="{{ $activeTicker }}">
  <div class="rl-wrap">
    @include('flash::message')

    @php
      $icoOpen = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>';
      $icoOk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>';
      $icoRisk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 3 2 21h20L12 3z"/><path d="M12 9v5M12 17h.01"/></svg>';
      $icoCash = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>';
      $icoBank = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M3 10h18L12 3 3 10z"/><path d="M5 10v8M9 10v8M15 10v8M19 10v8M3 18h18"/></svg>';
      $icoCal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
      $tickerCards = [
        [
          'filter' => 'active',
          'name' => 'Accounts',
          'category' => 'Status',
          'a_label' => 'ACTIVE',
          'a_value' => (int) ($totals['active_count'] ?? 0),
          'a_stat' => 'active_count',
          'a_filter' => 'active',
          'a_ico' => $icoOk,
          'b_label' => 'INACTIVE',
          'b_value' => (int) ($totals['inactive_count'] ?? 0),
          'b_stat' => 'inactive_count',
          'b_filter' => 'inactive',
          'b_ico' => $icoOpen,
          'sel_filters' => ['active', 'inactive'],
        ],
        [
          'filter' => 'credit',
          'name' => 'Balances',
          'category' => 'Position',
          'a_label' => 'CREDIT',
          'a_value' => (int) ($totals['credit_count'] ?? 0),
          'a_stat' => 'credit_count',
          'a_filter' => 'credit',
          'a_ico' => $icoOk,
          'b_label' => 'DEBIT',
          'b_value' => (int) ($totals['debit_count'] ?? 0),
          'b_stat' => 'debit_count',
          'b_filter' => 'debit',
          'b_ico' => $icoRisk,
          'sel_filters' => ['credit', 'debit', 'zero'],
        ],
        [
          'filter' => 'cash',
          'name' => 'Types',
          'category' => 'Account kind',
          'a_label' => 'CASH',
          'a_value' => (int) ($totals['cash_count'] ?? 0),
          'a_stat' => 'cash_count',
          'a_filter' => 'cash',
          'a_ico' => $icoCash,
          'b_label' => 'BANK',
          'b_value' => (int) ($totals['bank_kind_count'] ?? 0),
          'b_stat' => 'bank_kind_count',
          'b_filter' => 'bank',
          'b_ico' => $icoBank,
          'sel_filters' => ['cash', 'bank'],
        ],
        [
          'filter' => 'iban',
          'name' => 'IBAN',
          'category' => 'Setup',
          'a_label' => 'SET',
          'a_value' => (int) ($totals['iban_count'] ?? 0),
          'a_stat' => 'iban_count',
          'a_filter' => 'iban',
          'a_ico' => $icoOk,
          'b_label' => 'MISSING',
          'b_value' => (int) ($totals['missing_iban_count'] ?? 0),
          'b_stat' => 'missing_iban_count',
          'b_filter' => 'no_iban',
          'b_ico' => $icoRisk,
          'sel_filters' => ['iban', 'no_iban'],
        ],
        [
          'filter' => 'swift',
          'name' => 'SWIFT',
          'category' => 'Setup',
          'a_label' => 'SET',
          'a_value' => (int) ($totals['swift_count'] ?? 0),
          'a_stat' => 'swift_count',
          'a_filter' => 'swift',
          'a_ico' => $icoOk,
          'b_label' => 'MISSING',
          'b_value' => (int) ($totals['missing_swift_count'] ?? 0),
          'b_stat' => 'missing_swift_count',
          'b_filter' => 'no_swift',
          'b_ico' => $icoRisk,
          'sel_filters' => ['swift', 'no_swift'],
        ],
        [
          'filter' => 'activity',
          'name' => 'This Month',
          'category' => 'Cash movement',
          'a_label' => 'RECEIPTS',
          'a_value' => (int) ($totals['receipts_mtd'] ?? 0),
          'a_stat' => 'receipts_mtd',
          'a_ico' => $icoCal,
          'b_label' => 'PAYMENTS',
          'b_value' => (int) ($totals['payments_mtd'] ?? 0),
          'b_stat' => 'payments_mtd',
          'b_ico' => $icoCal,
          'sel_filters' => [],
          'noop' => true,
        ],
        [
          'filter' => 'cheques',
          'name' => 'Open Cheques',
          'category' => 'Issued',
          'a_label' => 'PAYABLE',
          'a_value' => (int) ($totals['cheques_payable_open'] ?? 0),
          'a_stat' => 'cheques_payable_open',
          'a_ico' => $icoRisk,
          'b_label' => 'RECEIVABLE',
          'b_value' => (int) ($totals['cheques_receivable_open'] ?? 0),
          'b_stat' => 'cheques_receivable_open',
          'b_ico' => $icoOk,
          'sel_filters' => [],
          'noop' => true,
        ],
      ];
    @endphp

    <div class="rl-ticker" id="rlTicker" aria-label="Bank summary cards">
      <div class="rl-track" id="rlTrack">
        @foreach([$tickerCards, $tickerCards] as $loopIdx => $cardSet)
        @foreach($cardSet as $c)
        @php
          $selFilters = $c['sel_filters'] ?? [$c['filter']];
          $isSel = $selFilters !== [] && in_array($activeTicker, $selFilters, true);
        @endphp
        <div class="rl-card{{ $isSel ? ' sel' : '' }}{{ !empty($c['noop']) ? ' is-noop' : '' }}"
             data-filter="{{ $c['filter'] }}"
             title="{{ $c['name'] }}"
             @if($loopIdx === 1) aria-hidden="true" @endif>
          <div class="rl-card-hd">
            <h4>{{ $c['name'] }}</h4>
            <small>{{ $c['category'] }}</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a" @if(!empty($c['a_filter'])) data-filter="{{ $c['a_filter'] }}" @endif>
              {!! $c['a_ico'] !!}<span>{{ $c['a_label'] }}</span><b data-stat="{{ $c['a_stat'] }}">{{ $c['a_value'] }}</b>
            </div>
            <div class="rl-box i" @if(!empty($c['b_filter'])) data-filter="{{ $c['b_filter'] }}" @endif>
              {!! $c['b_ico'] !!}<span>{{ $c['b_label'] }}</span><b data-stat="{{ $c['b_stat'] }}">{{ $c['b_value'] }}</b>
            </div>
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
              <b>Bank Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $bankActCount = 0; @endphp
              @can('cash_&_banks_banks_create')
              @php $bankActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ route('banks.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="8" width="18" height="12" rx="2"/>
                  <path d="M7 8V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2M12 12v4M10 14h4"/>
                </svg>
                <span><b>New Bank Account</b><small>Add a new bank account</small></span>
              </a>
              @endcan
              @can('vouchers_create')
              @php $bankActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="xl" data-title="Funds Transfer" data-action="{{ route('vouchers.create', ['vt' => 'TRF']) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M7 16V4m0 0L3 8m4-4 4 4M17 8v12m0 0 4-4m-4 4-4-4"/>
                </svg>
                <span><b>Funds Transfer</b><small>Transfer funds between bank accounts</small></span>
              </a>
              @endcan
              @php $bankActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="bankExportBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                  <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3"/>
                </svg>
                <span><b>Export Banks</b><small>Download the current page as CSV</small></span>
              </button>
              @php $bankActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="bankPrintBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M6 9V3h12v6"/>
                  <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/>
                  <path d="M6 13h12v8H6z"/>
                </svg>
                <span><b>Print List</b><small>Print the current banks list</small></span>
              </button>
            </div>
            <div class="rl-menu-ft">Cash &amp; Banks · {{ $bankActCount }} actions</div>
          </div>
        </div>
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="q" name="quick_search" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
      </div>
    </div>

    <div class="nb-wave-banner" aria-label="Cash & Banks summary stats" id="bankTrack">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-building-bank"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Cash &amp; Banks</h2>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <button type="button" class="nb-wave-banner__stat{{ $statusFilter === '' ? ' is-on' : '' }}" data-status="" title="All banks">
          <div class="nb-wave-banner__stat-value" id="stat_banks_count">{{ number_format((int) ($totals['banks_count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Total</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-success{{ $statusFilter === '1' ? ' is-on' : '' }}" data-status="1" title="Active banks">
          <div class="nb-wave-banner__stat-value" id="stat_active_count">{{ number_format((int) ($totals['active_count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Active</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-danger{{ $statusFilter === '3' ? ' is-on' : '' }}" data-status="3" title="Inactive banks">
          <div class="nb-wave-banner__stat-value" id="stat_inactive_count">{{ number_format((int) ($totals['inactive_count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Inactive</div>
        </button>
        <div class="nb-wave-banner__stat is-info" data-status="__noop" title="Funds in">
          <div class="nb-wave-banner__stat-value" id="stat_funds_in">{!! $money($totals['funds_in'] ?? 0) !!}</div>
          <div class="nb-wave-banner__stat-label">Funds In</div>
        </div>
        <div class="nb-wave-banner__stat is-warning" data-status="__noop" title="Funds out">
          <div class="nb-wave-banner__stat-value" id="stat_funds_out">{!! $money($totals['funds_out'] ?? 0) !!}</div>
          <div class="nb-wave-banner__stat-label">Funds Out</div>
        </div>
        <div class="nb-wave-banner__stat{{ (($totals['net_balance'] ?? 0) >= 0 ? ' is-success' : ' is-danger') }}" data-status="__noop" title="Net balance">
          <div class="nb-wave-banner__stat-value" id="stat_net_balance">{!! $money($totals['net_balance'] ?? 0) !!}</div>
          <div class="nb-wave-banner__stat-label">Net Balance</div>
        </div>
      </div>
    </div>

    <div class="chq-results" id="bankResults">
      <div class="chq-table-loading" id="bankTableLoading" hidden aria-hidden="true">
        <div class="spinner-border text-primary" role="status"></div>
      </div>
      <div class="rl-tbox" id="tbox">
        @include('banks.table', [
          'data' => $data,
          'listTable' => true,
        ])
      </div>

      <div id="rlPagerWrap">
        @if(method_exists($data, 'links'))
          @include('components.list-pagination', [
            'paginator' => $data,
            'entityLabel' => 'banks',
          ])
        @endif
      </div>
    </div>
  </div>
</div>

<div class="rl-toast" id="rlToast" hidden></div>
@else
  <div class="text-center mt-5">
    <h3>You do not have permission to view Cash &amp; Banks.</h3>
  </div>
@endcanany
@endsection

@section('page-script')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Bank',
  'confirmText' => 'This will submit a delete request or move the bank to the Recycle Bin.',
  'method' => 'GET',
])
<script>
(function () {
  const root = document.getElementById('banksList');
  if (!root) return;

  const cfg = {
    indexUrl: root.dataset.indexUrl,
    csrf: root.dataset.csrf,
  };

  let searchTimer = null;
  let ajaxSeq = 0;
  let toastTimer;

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

  function bankSkipColumnIndexes(table) {
    const skip = new Set();
    const headers = table.querySelectorAll('thead th');
    if (headers.length) skip.add(headers.length - 1);
    return skip;
  }

  function bankRemoveSkippedColumns(table, skip) {
    const indexes = Array.from(skip).sort(function (a, b) { return b - a; });
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      indexes.forEach(function (idx) {
        if (tr.children[idx]) tr.children[idx].remove();
      });
    });
  }

  document.getElementById('bankPrintBtn')?.addEventListener('click', function () {
    const source = document.querySelector('#tbox table');
    if (!source) {
      toast('Nothing to print');
      return;
    }
    const table = source.cloneNode(true);
    bankRemoveSkippedColumns(table, bankSkipColumnIndexes(table));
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
      cell.removeAttribute('tabindex');
      cell.removeAttribute('title');
    });

    const filterLabel = (
      document.querySelector('#bankTrack .nb-wave-banner__stat.is-on .nb-wave-banner__stat-label')?.textContent
      || 'All'
    ).replace(/\s+/g, ' ').trim();
    const rowCount = table.querySelectorAll('tbody tr').length;
    const printedAt = new Date().toLocaleString();
    const search = (document.getElementById('q')?.value || '').trim();

    const html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Cash & Banks</title><style>'
      + '@page{margin:12mm}'
      + 'body{font-family:Arial,sans-serif;font-size:11px;color:#111;margin:0;padding:16px}'
      + '.hd{margin-bottom:14px;padding-bottom:8px;border-bottom:2px solid #111}'
      + '.hd h1{margin:0 0 4px;font-size:18px}'
      + '.hd .meta{color:#555;font-size:11px}'
      + 'table{width:100%;border-collapse:collapse;table-layout:auto}'
      + 'th,td{border:1px solid #333;padding:5px 6px;vertical-align:top;text-align:left;word-break:break-word}'
      + 'th{background:#f0f0f0;font-weight:700;text-align:center}'
      + 'td:empty::after{content:"-"}'
      + '.ft{margin-top:12px;font-size:10px;color:#666;text-align:center}'
      + '@media print{body{padding:0}.hd{page-break-after:avoid}tr{page-break-inside:avoid}thead{display:table-header-group}}'
      + '</style></head><body>'
      + '<div class="hd"><h1>Cash &amp; Banks</h1><div class="meta">'
      + '<strong>Filter:</strong> ' + filterLabel
      + (search ? ' | <strong>Search:</strong> ' + search.replace(/</g, '&lt;') : '')
      + ' | <strong>Rows:</strong> ' + rowCount
      + ' | <strong>Printed:</strong> ' + printedAt
      + '</div></div>'
      + table.outerHTML
      + '<div class="ft">Generated from Cash &amp; Banks list</div>'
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

  document.getElementById('bankExportBtn')?.addEventListener('click', function () {
    const table = document.querySelector('#tbox table');
    if (!table) return;
    const skip = bankSkipColumnIndexes(table);
    const rows = [];
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      const cells = [...tr.querySelectorAll('th,td')].filter(function (td, idx) {
        if (skip.has(idx)) return false;
        return true;
      }).map(function (td) {
        return '"' + String(td.innerText || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"';
      });
      if (cells.length) rows.push(cells.join(','));
    });
    const blob = new Blob(['\ufeff' + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'banks.csv';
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

  const FILTER_KEYS = ['status', 'balance', 'kind', 'setup'];

  function filterToParams(filter) {
    const clear = { status: null, balance: null, kind: null, setup: null, page: 1 };
    switch (filter) {
      case 'active': return Object.assign({}, clear, { status: '1' });
      case 'inactive': return Object.assign({}, clear, { status: '3' });
      case 'credit': return Object.assign({}, clear, { balance: 'credit' });
      case 'debit': return Object.assign({}, clear, { balance: 'debit' });
      case 'zero': return Object.assign({}, clear, { balance: 'zero' });
      case 'cash': return Object.assign({}, clear, { kind: 'cash' });
      case 'bank': return Object.assign({}, clear, { kind: 'bank' });
      case 'iban': return Object.assign({}, clear, { setup: 'iban' });
      case 'no_iban': return Object.assign({}, clear, { setup: 'no_iban' });
      case 'swift': return Object.assign({}, clear, { setup: 'swift' });
      case 'no_swift': return Object.assign({}, clear, { setup: 'no_swift' });
      default: return clear;
    }
  }

  function paramsToFilter(params) {
    if (params.get('status') === '1') return 'active';
    if (params.get('status') === '3') return 'inactive';
    if (params.get('balance') === 'credit') return 'credit';
    if (params.get('balance') === 'debit') return 'debit';
    if (params.get('balance') === 'zero') return 'zero';
    if (params.get('kind') === 'cash') return 'cash';
    if (params.get('kind') === 'bank') return 'bank';
    if (params.get('setup') === 'iban') return 'iban';
    if (params.get('setup') === 'no_iban') return 'no_iban';
    if (params.get('setup') === 'swift') return 'swift';
    if (params.get('setup') === 'no_swift') return 'no_swift';
    return 'all';
  }

  function setActiveFilter(filter) {
    const key = filter || 'all';
    root.dataset.filter = key;
    document.querySelectorAll('#bankTrack .nb-wave-banner__stat[data-status]').forEach(function (card) {
      if (card.dataset.status === '__noop') return;
      const status = card.dataset.status || '';
      const on = (key === 'all' && status === '')
        || (key === 'active' && status === '1')
        || (key === 'inactive' && status === '3');
      card.classList.toggle('is-on', on);
    });
    document.querySelectorAll('#rlTicker .rl-card').forEach(function (card) {
      if (card.classList.contains('is-noop')) {
        card.classList.remove('sel');
        return;
      }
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
    FILTER_KEYS.forEach(function (k) {
      if (extra && Object.prototype.hasOwnProperty.call(extra, k) && (extra[k] === null || extra[k] === '')) {
        params.delete(k);
      }
    });
    const qEl = document.getElementById('q');
    if (qEl) {
      if (qEl.value) params.set('quick_search', qEl.value);
      else params.delete('quick_search');
    }

    const loading = document.getElementById('bankTableLoading');
    const results = document.getElementById('bankResults');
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
          const map = {
            banks_count: 'stat_banks_count',
            active_count: 'stat_active_count',
            inactive_count: 'stat_inactive_count',
            funds_in: 'stat_funds_in',
            funds_out: 'stat_funds_out',
            net_balance: 'stat_net_balance',
          };
          Object.keys(map).forEach(function (k) {
            const el = document.getElementById(map[k]);
            if (!el || data.totals[k] === undefined) return;
            if (k === 'funds_in' || k === 'funds_out' || k === 'net_balance') {
              const html = data.totals[k + '_html'];
              if (typeof html === 'string' && html.length) {
                el.innerHTML = html;
              } else {
                el.textContent = data.totals[k + '_plain'] || String(data.totals[k] ?? '');
              }
            } else {
              el.textContent = Number(data.totals[k]).toLocaleString();
            }
          });
          document.querySelectorAll('#rlTicker [data-stat]').forEach(function (el) {
            const k = el.getAttribute('data-stat');
            if (!k || data.totals[k] === undefined) return;
            el.textContent = Number(data.totals[k]).toLocaleString();
          });
        }
        setActiveFilter(paramsToFilter(params));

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

  document.getElementById('bankTrack')?.addEventListener('click', function (e) {
    const card = e.target.closest('.nb-wave-banner__stat[data-status]');
    if (!card || card.dataset.status === '__noop' || card.disabled) return;
    e.preventDefault();
    const status = card.dataset.status || '';
    const next = status === '1' ? 'active' : (status === '3' ? 'inactive' : 'all');
    const active = root.dataset.filter || 'all';
    const filter = active === next ? 'all' : next;
    setActiveFilter(filter);
    refreshTable(filterToParams(filter));
  });

  (function initBankTicker() {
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
      if (card && card.classList.contains('is-noop') && !box) return;
      const next = (box && box.dataset.filter) || (card && !card.classList.contains('is-noop') && card.dataset.filter);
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
