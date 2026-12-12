@extends('layouts.app')
@section('title', 'Ledger')
@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $hideModuleTopBarSlider = true;
  $selectedAccountId = request('account');
  $selectedAccount = $selectedAccountId
    ? \App\Models\Accounts::query()->find($selectedAccountId)
    : null;
  $accountLabel = $selectedAccount
    ? trim(($selectedAccount->account_code ? $selectedAccount->account_code . '-' : '') . $selectedAccount->name)
    : 'Select an account';
  $periodBits = array_filter([
    request('from_date') ? 'From ' . request('from_date') : null,
    request('to_date') ? 'To ' . request('to_date') : null,
    request('month') ? 'Month ' . request('month') : null,
  ]);
  $periodLabel = $periodBits ? implode(' · ', $periodBits) : 'All periods';
  $ledgerFilterCount = collect([request('from_date'), request('to_date'), request('month'), request('account')])
    ->filter(fn ($v) => $v !== null && $v !== '')
    ->count();
  $accounts = \App\Models\Accounts::query()->leafOnly()->orderBy('account_code')->get();
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@include('layouts.datatables_css')
@endpush

@push('page-styles')
<style>
  .ldg-demo.module-list .rl-wrap { gap: 12px; }
  .ldg-demo .rl-btn .cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    margin-left: 4px;
    border-radius: 999px;
    background: #1f4fbf;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
  }
  .ldg-demo .nb-wave-stack > .ldg-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .ldg-demo .nb-wave-banner__stat { cursor: default; }
  .ldg-demo .ldg-panel {
    padding: 0;
  }
  .ldg-demo .ldg-table-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .ldg-demo .ldg-empty {
    margin: 24px;
  }
  .ldg-filter-hint {
    margin: 8px 0 0;
    font: 500 12px/1.4 Inter, system-ui, sans-serif;
    color: #94a3b8;
  }
  /* Soften default DataTables buttons chrome; toolbar owns Export/Print */
  .ldg-demo .dt-buttons { display: none !important; }
  .ldg-demo div.dataTables_wrapper div.dataTables_filter {
    margin: 10px 12px 6px;
  }
  .ldg-demo div.dataTables_wrapper div.dataTables_filter input {
    height: 36px;
    border-radius: 9px;
    border: 1px solid #bfdbfe;
    padding: 0 12px;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .ldg-demo div.dataTables_wrapper div.dataTables_info,
  .ldg-demo div.dataTables_wrapper div.dataTables_paginate,
  .ldg-demo div.dataTables_wrapper div.dataTables_length {
    display: none !important;
  }
  .ldg-demo #rlPagerWrap {
    margin-top: 0;
    padding: 0 4px 4px;
  }

  @media print {
    .rl-toolbar,
    .filter-sidebar,
    .filter-overlay,
    .nb-wave-banner,
    .no-print,
    .layout-menu,
    .layout-navbar,
    .dataTables_filter,
    .dataTables_length,
    .dataTables_paginate,
    .dataTables_info,
    #rlPagerWrap {
      display: none !important;
    }
  }
</style>
@endpush

@section('content')
<div class="module-list ldg-demo" id="ledgerReport">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar no-print">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 1 0 9-9" />
            <path d="M3 4v5h5" />
          </svg>
          Reset
        </a>
      </div>
      <div class="rl-tb-right">
        <a class="rl-btn" id="ldgExportBtn" href="{{ route('ledger.export', request()->query()) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
            <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3" />
          </svg>
          Export Excel
        </a>
        <button type="button" class="rl-btn" id="ldgPrintBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 9V3h12v6" />
            <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2" />
            <path d="M6 13h12v8H6z" />
          </svg>
          Print
        </button>
        <button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
          <span class="cnt" @if($ledgerFilterCount < 1) hidden @endif>{{ $ledgerFilterCount }}</span>
        </button>
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Ledger summary" id="ledgerTrack">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-stack"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Account Ledger</h2>
            <p class="nb-wave-banner__sub" id="ledgerBannerSub">{{ $accountLabel }} · {{ $periodLabel }}</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info" title="Total debit">
            <div class="nb-wave-banner__stat-value" id="stat_ledger_debit">0.00</div>
            <div class="nb-wave-banner__stat-label">Debit</div>
          </div>
          <div class="nb-wave-banner__stat is-warning" title="Total credit">
            <div class="nb-wave-banner__stat-value" id="stat_ledger_credit">0.00</div>
            <div class="nb-wave-banner__stat-label">Credit</div>
          </div>
          <div class="nb-wave-banner__stat is-success" title="Closing balance">
            <div class="nb-wave-banner__stat-value" id="stat_ledger_balance">0.00</div>
            <div class="nb-wave-banner__stat-label">Balance</div>
          </div>
        </div>
      </div>

      <div class="ldg-panel">
        <div class="ldg-table-wrap table-responsive">
          @if(isset($data) && $data === false)
            <div class="alert alert-warning ldg-empty">
              Please select an account from Filter to view the ledger.
            </div>
          @else
            {!! $dataTable->table([
              'width' => '100%',
              'class' => 'table table-striped datatable',
              'id' => 'accounts-ledger-table',
            ]) !!}
          @endif
        </div>
      </div>
    </div>

    @if(!(isset($data) && $data === false))
    <div id="rlPagerWrap" class="no-print">
      <div class="rl-pager" id="rlPager" aria-live="polite">
        <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
          <span class="info" id="rlPagerInfo">Showing 0 entries</span>
          <select class="rl-per-page" id="rlPerPage" aria-label="Rows per page">
            <option value="50" selected>50</option>
            <option value="100">100</option>
            <option value="150">150</option>
            <option value="200">200</option>
            <option value="1000">All</option>
          </select>
        </div>
        <div class="rl-pages" id="rlPages"></div>
      </div>
    </div>
    @endif
  </div>
</div>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="filterOverlay" class="filter-overlay no-print"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar no-print">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Account &amp; period</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}" method="GET">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Account</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="account">Account</label>
                <select name="account" id="account" class="form-control form-select select-2" data-placeholder="Select Account">
                  <option value="">Select Account</option>
                  @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ (string) request('account') === (string) $account->id ? 'selected' : '' }}>
                      {{ $account->account_code . '-' . $account->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Period</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="from_date">From Date</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="month">Or Billing Month</label>
                <input type="month" name="month" id="month" class="form-control" value="{{ request('month') }}">
              </div>
            </div>
            <p class="ldg-filter-hint">A date range takes precedence over billing month. Account is required to load entries.</p>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}" class="rider-btn" id="clearFilterBtn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-filter"></i>Generate
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('third_party_scripts')
@include('layouts.datatables_js')
<script>
  $(document).ready(function () {
    $('.select-2').select2({
      width: '100%',
      dropdownParent: $('#filterSidebar')
    });
  });
</script>
@if(!(isset($data) && $data === false))
  {!! $dataTable->scripts() !!}
@endif
<script>
  (function () {
    var printRoute = @json(route('ledger.print'));
    var exportRoute = @json(route('ledger.export'));
    var ledgerApi = null;

    function ledgerQuery() {
      if (typeof window.getLedgerParams === 'function') {
        return window.getLedgerParams();
      }
      return window.location.search.replace(/^\?/, '');
    }

    document.getElementById('ldgPrintBtn')?.addEventListener('click', function () {
      window.open(printRoute + '?' + ledgerQuery(), '_blank');
    });

    var exportBtn = document.getElementById('ldgExportBtn');
    if (exportBtn) {
      exportBtn.addEventListener('click', function (e) {
        e.preventDefault();
        window.location.href = exportRoute + '?' + ledgerQuery();
      });
    }

    function setStat(id, value) {
      var el = document.getElementById(id);
      if (el) el.textContent = value || '0.00';
    }

    function applyBannerTotals(json) {
      if (!json) return;
      setStat('stat_ledger_debit', json.ledger_total_debit);
      setStat('stat_ledger_credit', json.ledger_total_credit);
      setStat('stat_ledger_balance', json.ledger_closing_balance);
    }

    function getDt() {
      if (ledgerApi) return ledgerApi;
      if (window.LaravelDataTables) {
        var keys = Object.keys(window.LaravelDataTables);
        for (var i = 0; i < keys.length; i++) {
          if (String(keys[i]).toLowerCase().indexOf('ledger') !== -1 || String(keys[i]).indexOf('accounts') !== -1) {
            return window.LaravelDataTables[keys[i]];
          }
        }
        if (keys.length) return window.LaravelDataTables[keys[0]];
      }
      if (window.jQuery && jQuery.fn.dataTable) {
        var $t = jQuery('#accounts-ledger-table');
        if ($t.length && jQuery.fn.dataTable.isDataTable($t)) {
          return $t.DataTable();
        }
      }
      return null;
    }

    function renderLedgerPager(api) {
      var infoEl = document.getElementById('rlPagerInfo');
      var pagesEl = document.getElementById('rlPages');
      var perPageEl = document.getElementById('rlPerPage');
      var pager = document.getElementById('rlPager');
      if (!api || !infoEl || !pagesEl || !pager) return;

      var info = api.page.info();
      var total = info.recordsDisplay || 0;
      var start = total ? (info.start + 1) : 0;
      var end = info.end || 0;
      infoEl.textContent = total
        ? ('Showing ' + start + '-' + end + ' of ' + total.toLocaleString() + ' entries')
        : '0 entries';

      if (perPageEl) {
        var len = info.length >= 1000 ? 1000 : info.length;
        var opt = Array.prototype.find.call(perPageEl.options, function (o) {
          return parseInt(o.value, 10) === len;
        });
        if (opt) perPageEl.value = opt.value;
      }

      var current = info.page;
      var last = Math.max(1, info.pages || 1);
      var nums = [];
      for (var p = 0; p < last; p++) {
        if (p === 0 || p === last - 1 || Math.abs(p - current) <= 1) {
          nums.push(p);
        } else if (nums[nums.length - 1] !== '…') {
          nums.push('…');
        }
      }

      var html = '';
      if (current <= 0) {
        html += '<span class="rl-pg disabled">‹ Previous</span>';
      } else {
        html += '<button type="button" class="rl-pg" data-ledger-page="' + (current - 1) + '">‹ Previous</button>';
      }
      nums.forEach(function (n) {
        if (n === '…') {
          html += '<span class="rl-pg disabled">…</span>';
        } else if (n === current) {
          html += '<span class="rl-pg cur" aria-current="page">' + (n + 1) + '</span>';
        } else {
          html += '<button type="button" class="rl-pg" data-ledger-page="' + n + '">' + (n + 1) + '</button>';
        }
      });
      if (current >= last - 1) {
        html += '<span class="rl-pg disabled">Next ›</span>';
      } else {
        html += '<button type="button" class="rl-pg" data-ledger-page="' + (current + 1) + '">Next ›</button>';
      }
      pagesEl.innerHTML = html;
    }

    window.onAccountsLedgerReady = function (api) {
      ledgerApi = api;
      renderLedgerPager(api);
      try {
        if (api.ajax && typeof api.ajax.json === 'function') {
          applyBannerTotals(api.ajax.json());
        }
      } catch (e) {}
    };

    document.getElementById('rlPerPage')?.addEventListener('change', function () {
      var dt = getDt();
      if (!dt) return;
      dt.page.len(parseInt(this.value, 10) || 50).draw(false);
    });

    document.getElementById('rlPages')?.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-ledger-page]');
      if (!btn) return;
      var dt = getDt();
      if (!dt) return;
      dt.page(parseInt(btn.getAttribute('data-ledger-page'), 10)).draw(false);
    });

    if (window.jQuery) {
      jQuery(document).on('xhr.dt', function (e, settings, json) {
        applyBannerTotals(json);
      });
      jQuery(document).on('draw.dt', function () {
        var dt = getDt();
        if (dt) {
          renderLedgerPager(dt);
          try {
            if (dt.ajax && typeof dt.ajax.json === 'function') {
              applyBannerTotals(dt.ajax.json());
            }
          } catch (err) {}
        }
      });
    }
  })();
</script>
@endpush
