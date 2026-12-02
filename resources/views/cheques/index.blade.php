@extends('layouts.app')
@section('title', 'Cheques')
@php
  $hideModuleTopBarSlider = true;
  $filter = $filter ?? request('filter', 'all');
  $totals = $totals ?? [];
  $nextDueId = $nextDueId ?? null;
  $money = static fn ($n) => number_format((float) $n, 2);
  $cardOn = static fn (string $key) => $filter === $key;
@endphp
@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/cheques-list.css') }}?v={{ @filemtime(public_path('css/cheques-list.css')) ?: time() }}">
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
@endpush

@section('content')
@can('cash_&_banks_cheques_view')
<div class="module-list cheques-list" id="chequesList"
     data-index-url="{{ route('cheques.index') }}"
     data-filter-ajax="{{ route('cheques.filterAjax') }}"
     data-csrf="{{ csrf_token() }}"
     data-filter="{{ $filter }}">
  <div class="rl-wrap">
    @include('flash::message')

    @php
      $icoOpen = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>';
      $icoOk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>';
      $icoRisk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 3 2 21h20L12 3z"/><path d="M12 9v5M12 17h.01"/></svg>';
      $icoCal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
      $tickerCards = [
        [
          'filter' => 'payable',
          'name' => 'Payable',
          'category' => 'Outgoing',
          'a_label' => 'OPEN',
          'a_value' => (int) ($totals['payable_open_count'] ?? 0),
          'a_ico' => $icoOpen,
          'b_label' => 'CLEARED',
          'b_value' => (int) ($totals['payable_cleared_count'] ?? 0),
          'b_ico' => $icoOk,
        ],
        [
          'filter' => 'receivable',
          'name' => 'Receivable',
          'category' => 'Incoming',
          'a_label' => 'OPEN',
          'a_value' => (int) ($totals['receivable_open_count'] ?? 0),
          'a_ico' => $icoOpen,
          'b_label' => 'CLEARED',
          'b_value' => (int) ($totals['receivable_cleared_count'] ?? 0),
          'b_ico' => $icoOk,
        ],
        [
          'filter' => 'security',
          'name' => 'Security',
          'category' => 'Deposit',
          'a_label' => 'HELD',
          'a_value' => (int) ($totals['security_held_count'] ?? 0),
          'a_ico' => $icoOk,
          'b_label' => 'CLEARED',
          'b_value' => (int) ($totals['security_cleared_count'] ?? 0),
          'b_ico' => $icoOpen,
        ],
        [
          'filter' => 'cleared',
          'name' => 'Cleared',
          'category' => 'Settled',
          'a_label' => 'PAYABLE',
          'a_value' => (int) ($totals['cleared_payable_count'] ?? 0),
          'a_ico' => $icoOk,
          'b_label' => 'RECEIVABLE',
          'b_value' => (int) ($totals['cleared_receivable_count'] ?? 0),
          'b_ico' => $icoOk,
        ],
        [
          'filter' => 'overdue',
          'name' => 'Overdue',
          'category' => 'Past due',
          'a_label' => 'PAYABLE',
          'a_value' => (int) ($totals['overdue_payable_count'] ?? 0),
          'a_ico' => $icoRisk,
          'b_label' => 'RECEIVABLE',
          'b_value' => (int) ($totals['overdue_receivable_count'] ?? 0),
          'b_ico' => $icoRisk,
        ],
        [
          'filter' => 'due7',
          'name' => 'Upcoming',
          'category' => 'Payable due',
          'a_label' => '7 DAYS',
          'a_value' => (int) ($totals['due7_count'] ?? 0),
          'a_filter' => 'due7',
          'a_ico' => $icoCal,
          'b_label' => '30 DAYS',
          'b_value' => (int) ($totals['due30_count'] ?? 0),
          'b_filter' => 'due30',
          'b_ico' => $icoCal,
          'sel_filters' => ['due7', 'due30'],
        ],
        [
          'filter' => 'returned',
          'name' => 'Returned',
          'category' => 'Bounced',
          'a_label' => 'BOUNCED',
          'a_value' => (int) ($totals['returned_count'] ?? 0),
          'a_ico' => $icoRisk,
          'b_label' => 'ALL',
          'b_value' => (int) ($totals['count'] ?? 0),
          'b_ico' => $icoOpen,
        ],
      ];
    @endphp

    <div class="rl-ticker" id="rlTicker" aria-label="Cheque summary cards">
      <div class="rl-track" id="rlTrack">
        @foreach([$tickerCards, $tickerCards] as $loopIdx => $cardSet)
        @foreach($cardSet as $c)
        @php
          $selFilters = $c['sel_filters'] ?? [$c['filter']];
          $isSel = in_array($filter, $selFilters, true);
        @endphp
        <div class="rl-card{{ $isSel ? ' sel' : '' }}" data-filter="{{ $c['filter'] }}" title="{{ $c['name'] }}" @if($loopIdx === 1) aria-hidden="true" @endif>
          <div class="rl-card-hd">
            <h4>{{ $c['name'] }}</h4>
            <small>{{ $c['category'] }}</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a" @if(!empty($c['a_filter'])) data-filter="{{ $c['a_filter'] }}" @endif>{!! $c['a_ico'] !!}<span>{{ $c['a_label'] }}</span><b>{{ $c['a_value'] }}</b></div>
            <div class="rl-box i" @if(!empty($c['b_filter'])) data-filter="{{ $c['b_filter'] }}" @endif>{!! $c['b_ico'] !!}<span>{{ $c['b_label'] }}</span><b>{{ $c['b_value'] }}</b></div>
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
              <b>Cheque Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $chqActCount = 0; @endphp
              @can('cash_&_banks_cheques_create')
              @php $chqActCount++; @endphp
              <a role="menuitem" href="javascript:void(0);" class="mi show-modal" data-size="xl" data-title="Add New Cheque" data-action="{{ route('cheques.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="6" width="18" height="12" rx="2"/>
                  <path d="M3 10h18M7 14h4"/>
                </svg>
                <span><b>New Cheque</b><small>Add a new cheque</small></span>
              </a>
              @endcan
              @php $chqActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="chqExportBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                  <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3"/>
                </svg>
                <span><b>Export Cheques</b><small>Download the current page as CSV</small></span>
              </button>
              @php $chqActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="chqPrintBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M6 9V3h12v6"/>
                  <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/>
                  <path d="M6 13h12v8H6z"/>
                </svg>
                <span><b>Print List</b><small>Print the current cheque list</small></span>
              </button>
              @php $chqActCount++; @endphp
              <button type="button" role="menuitem" class="mi openColumnControlSidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span><b>Column Control</b><small>Show, hide &amp; reorder list columns</small></span>
              </button>
            </div>
            <div class="rl-menu-ft">Cheques · {{ $chqActCount }} actions</div>
          </div>
        </div>
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="q" name="quick_search" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
      </div>
    </div>

    <div class="nb-wave-banner" aria-label="Cheque summary stats" id="chqTrack">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-cash"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Cheques</h2>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <button type="button" class="nb-wave-banner__stat{{ $cardOn('all') ? ' is-on' : '' }}" data-filter="all" title="Payable + Receivable">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($totals['count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Total</div>
        </button>
        <button type="button" class="nb-wave-banner__stat{{ $cardOn('security') ? ' is-on' : '' }}" data-filter="security" title="Held as security deposit">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($totals['security_count'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Security</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-danger{{ $cardOn('payable') ? ' is-on' : '' }}" data-filter="payable" title="Payable (excl. security)">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['payable_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Payable</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-success{{ $cardOn('receivable') ? ' is-on' : '' }}" data-filter="receivable" title="Receivable (excl. security)">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['receivable_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Receivable</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-warning{{ $cardOn('due7') ? ' is-on' : '' }}" data-filter="due7" title="Payable due in 7 days">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['due7_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Due 7 Days</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-info{{ $cardOn('due30') ? ' is-on' : '' }}" data-filter="due30" title="Payable due in 30 days">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['due30_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Due 30 Days</div>
        </button>
        <button type="button" class="nb-wave-banner__stat is-danger{{ $cardOn('overdue') ? ' is-on' : '' }}" data-filter="overdue" title="Overdue (excl. security)">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['overdue_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Overdue</div>
        </button>
        <button type="button" class="nb-wave-banner__stat{{ $cardOn('returned') ? ' is-on' : '' }}" data-filter="returned" title="Returned / bounced">
          <div class="nb-wave-banner__stat-value">{{ $money($totals['returned_amount'] ?? 0) }}</div>
          <div class="nb-wave-banner__stat-label">Returned</div>
        </button>
      </div>
    </div>

    <div class="chq-results" id="chqResults">
      <div class="chq-table-loading" id="chqTableLoading" hidden aria-hidden="true">
        <div class="spinner-border text-primary" role="status"></div>
      </div>
      <div class="rl-tbox" id="tbox">
        @include('cheques.table', [
          'data' => $data,
          'nextDueId' => $nextDueId,
          'listTable' => true,
          'tableColumns' => $tableColumns ?? [],
        ])
      </div>

      <div id="rlPagerWrap">
        @if(method_exists($data, 'links'))
          @include('components.list-pagination', [
            'paginator' => $data,
            'entityLabel' => 'cheques',
          ])
        @endif
      </div>
    </div>
  </div>
</div>

@include('riders.partials.column_control_modal', [
  'tableColumns' => $tableColumns ?? [],
  'exportRoute' => null,
  'showExportOptions' => false,
  'tableIdentifier' => 'cheques_index_table',
  'fixedColumnsCount' => 1,
  'moduleKey' => null,
])
<div class="rl-toast" id="rlToast" hidden></div>
@else
  <div class="text-center mt-5">
    <h3>You do not have permission to view Cheques.</h3>
  </div>
@endcan
@endsection

@section('page-script')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Cheque',
  'confirmText' => 'This will submit a delete request or move the cheque to the Recycle Bin.',
])
<script>
(function () {
  const root = document.getElementById('chequesList');
  if (!root) return;

  const cfg = {
    filterAjax: root.dataset.filterAjax,
    csrf: root.dataset.csrf,
    indexUrl: root.dataset.indexUrl,
  };

  let searchTimer = null;
  let ajaxSeq = 0;
  let activeFilter = root.dataset.filter || 'all';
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

  function chqSkipColumnIndexes(table) {
    const skip = new Set();
    const headers = table.querySelectorAll('thead th');
    headers.forEach(function (th, idx) {
      const key = th.getAttribute('data-k');
      if (!key || key === 'attachment') skip.add(idx);
    });
    if (headers.length) skip.add(headers.length - 1); // Actions
    return skip;
  }

  function chqRemoveSkippedColumns(table, skip) {
    const indexes = Array.from(skip).sort(function (a, b) { return b - a; });
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      indexes.forEach(function (idx) {
        if (tr.children[idx]) tr.children[idx].remove();
      });
    });
  }

  document.getElementById('chqPrintBtn')?.addEventListener('click', function () {
    const source = document.querySelector('#tbox table');
    if (!source) {
      toast('Nothing to print');
      return;
    }

    const table = source.cloneNode(true);
    table.querySelectorAll('.column-hidden').forEach(function (el) { el.remove(); });
    chqRemoveSkippedColumns(table, chqSkipColumnIndexes(table));
    table.querySelectorAll('.ar, .dropdown, .pending-deletion-lock').forEach(function (el) { el.remove(); });
    // Currency icons are <img> marks; without app CSS they render full-size in the print window.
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
      document.querySelector('#chqTrack .nb-wave-banner__stat.is-on .nb-wave-banner__stat-label')?.textContent
      || activeFilter
      || 'All'
    ).replace(/\s+/g, ' ').trim();
    const rowCount = table.querySelectorAll('tbody tr').length;
    const printedAt = new Date().toLocaleString();
    const search = (document.getElementById('q')?.value || '').trim();

    const html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Cheques</title><style>'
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
      + '<div class="hd"><h1>Cheques</h1><div class="meta">'
      + '<strong>Filter:</strong> ' + filterLabel
      + (search ? ' | <strong>Search:</strong> ' + search.replace(/</g, '&lt;') : '')
      + ' | <strong>Rows:</strong> ' + rowCount
      + ' | <strong>Printed:</strong> ' + printedAt
      + '</div></div>'
      + table.outerHTML
      + '<div class="ft">Generated from Cheques list</div>'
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

  document.getElementById('chqExportBtn')?.addEventListener('click', function () {
    const table = document.querySelector('#tbox table');
    if (!table) return;
    const skip = chqSkipColumnIndexes(table);
    const rows = [];
    table.querySelectorAll('tr').forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      const cells = [...tr.querySelectorAll('th,td')].filter(function (td, idx) {
        if (td.classList.contains('column-hidden')) return false;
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
    a.download = 'cheques.csv';
    a.click();
    URL.revokeObjectURL(a.href);
  });

  function setActiveFilter(filter) {
    activeFilter = filter || 'all';
    root.dataset.filter = activeFilter;
    document.querySelectorAll('#chqTrack .nb-wave-banner__stat').forEach(function (card) {
      card.classList.toggle('is-on', card.dataset.filter === activeFilter);
    });
    document.querySelectorAll('#rlTicker .rl-card').forEach(function (card) {
      const boxFilters = [...card.querySelectorAll('.rl-box[data-filter]')].map(function (b) { return b.dataset.filter; });
      const match = card.dataset.filter === activeFilter || boxFilters.indexOf(activeFilter) !== -1;
      card.classList.toggle('sel', match);
      card.querySelectorAll('.rl-box[data-filter]').forEach(function (box) {
        box.classList.toggle('on', box.dataset.filter === activeFilter);
      });
    });
  }

  function currentParams(extra) {
    const url = new URL(window.location.href);
    const params = new URLSearchParams(url.search);
    params.set('filter', activeFilter);
    if (extra) {
      Object.keys(extra).forEach(function (k) {
        if (extra[k] === null || extra[k] === undefined || extra[k] === '') params.delete(k);
        else params.set(k, extra[k]);
      });
    }
    return params;
  }

  function refreshTable(extra) {
    if (!cfg.filterAjax) return;
    const seq = ++ajaxSeq;
    const params = currentParams(extra);
    const qEl = document.getElementById('q');
    if (qEl) {
      if (qEl.value) params.set('quick_search', qEl.value);
      else params.delete('quick_search');
    }
    const loading = document.getElementById('chqTableLoading');
    const results = document.getElementById('chqResults');
    if (loading) {
      loading.hidden = false;
      loading.setAttribute('aria-hidden', 'false');
    }
    if (results) results.classList.add('is-loading');

    fetch(cfg.filterAjax, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-CSRF-TOKEN': cfg.csrf,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: params.toString() + '&_token=' + encodeURIComponent(cfg.csrf),
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (seq !== ajaxSeq) return;
        if (!data.success) return;
        const tbox = document.getElementById('tbox');
        const pagerWrap = document.getElementById('rlPagerWrap');
        if (tbox && data.html !== undefined) tbox.innerHTML = data.html;
        if (pagerWrap && data.pagination !== undefined) pagerWrap.innerHTML = data.pagination;
        if (data.filter) setActiveFilter(data.filter);
        if (window.ColumnController && typeof window.ColumnController.reapplySettings === 'function') {
          window.ColumnController.reapplySettings();
        }

        const newUrl = new URL(window.location.href);
        params.forEach(function (v, k) { newUrl.searchParams.set(k, v); });
        ['quick_search', 'page', 'per_page', 'filter'].forEach(function (k) {
          if (!params.has(k)) newUrl.searchParams.delete(k);
        });
        history.replaceState({}, '', newUrl.toString());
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

  document.getElementById('chqTrack')?.addEventListener('click', function (e) {
    const card = e.target.closest('.nb-wave-banner__stat[data-filter]');
    if (!card) return;
    e.preventDefault();
    setActiveFilter(card.dataset.filter);
    refreshTable({ page: 1 });
  });

  // Static topbar carousel (same interaction as riders ticker)
  (function initChequeTicker() {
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
      // Toggle off when clicking the already-active filter
      setActiveFilter(activeFilter === next ? 'all' : next);
      refreshTable({ page: 1 });
    }, true);
  })();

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

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.delete-cheque');
    if (!btn) return;
    e.preventDefault();
    if (typeof confirmDelete === 'function') confirmDelete(btn.getAttribute('data-url'));
  });
})();
</script>
@endsection
