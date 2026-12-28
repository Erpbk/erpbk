@extends('layouts.app')
@section('title', 'Ledger')
@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $hideModuleTopBarSlider = false;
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
  $accounts = \App\Models\Accounts::query()->leafOnly()->orderBy('account_code')->get();
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/accounts-module.css') }}?v={{ @filemtime(public_path('css/accounts-module.css')) ?: time() }}">
@include('layouts.datatables_css')
@endpush

@push('page-styles')
<style>
  .ldg-demo.module-list .rl-wrap { gap: 0; }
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
  .ldg-demo .ldg-panel { padding: 0; }
  .ldg-demo .ldg-table-wrap {
    max-height: calc(100vh - 360px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .ldg-demo .ldg-empty { margin: 24px; }

  /* Inline filter bar under wave banner (matches Account Ledger reference) */
  .ldg-filter-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px 14px;
    flex-wrap: wrap;
    padding: 12px 14px 10px;
    border-bottom: 1px solid #e8eef8;
    background: #fff;
  }
  .ldg-filter-left,
  .ldg-filter-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    min-width: 0;
  }
  .ldg-filter-right {
    flex: 1 1 220px;
    justify-content: flex-end;
  }
  .ldg-filter-field {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font: 600 12.5px Inter, system-ui, sans-serif;
    color: #1e3a8a;
    white-space: nowrap;
  }
  .ldg-filter-field input[type="date"],
  .ldg-filter-field input[type="month"] {
    height: 36px;
    min-width: 138px;
    border-radius: 9px;
    border: 1px solid #93C5FD;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    padding: 0 10px;
    font: 500 13px Inter, system-ui, sans-serif;
    color: #0f172a;
    outline: none;
  }
  .ldg-filter-field input[type="date"]:focus,
  .ldg-filter-field input[type="month"]:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(147, 197, 253, 0.45);
  }
  .ldg-filter-bar .rl-btn i.fas.fa-file-pdf,
  .ldg-filter-bar .rl-btn .fa-file-pdf {
    color: #dc2626 !important;
  }
  .ldg-filter-bar .rl-btn:hover i.fas.fa-file-pdf,
  .ldg-filter-bar .rl-btn:hover .fa-file-pdf {
    color: #fff !important;
  }
  .ldg-filter-bar .rl-btn i.fas.fa-file-excel,
  .ldg-filter-bar .rl-btn .fa-file-excel {
    color: #16a34a !important;
  }
  .ldg-filter-bar .rl-btn:hover i.fas.fa-file-excel,
  .ldg-filter-bar .rl-btn:hover .fa-file-excel {
    color: #fff !important;
  }
  .ldg-account-select {
    min-width: min(280px, 100%);
    width: min(320px, 100%);
  }
  .ldg-filter-bar .select2-container { width: 100% !important; }
  .ldg-filter-bar .select2-container .select2-selection--single {
    height: 36px !important;
    border-radius: 9px !important;
    border: 1px solid #93C5FD !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
  }
  .ldg-filter-bar .select2-container .select2-selection--single .select2-selection__rendered {
    line-height: 34px !important;
    padding-left: 12px !important;
    font: 500 13px Inter, system-ui, sans-serif;
    color: #0f172a;
  }
  .ldg-filter-bar .select2-container .select2-selection--single .select2-selection__arrow {
    height: 34px !important;
  }

  /* Soften default DataTables buttons chrome; toolbar owns search / export actions */
  .ldg-demo .dt-buttons { display: none !important; }
  .ldg-demo div.dataTables_wrapper div.dataTables_filter { display: none !important; }
  .ldg-demo div.dataTables_wrapper div.dataTables_info,
  .ldg-demo div.dataTables_wrapper div.dataTables_paginate,
  .ldg-demo div.dataTables_wrapper div.dataTables_length {
    display: none !important;
  }
  .ldg-demo #rlPagerWrap {
    margin-top: 0;
    padding: 0;
  }

  @media (max-width: 992px) {
    .ldg-filter-right { justify-content: stretch; flex: 1 1 100%; }
    .ldg-account-select { width: 100%; min-width: 0; }
  }

  @media print {
    .rl-toolbar,
    .ldg-filter-bar,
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
        <input
          class="rl-search"
          id="ldgQuickSearch"
          type="search"
          placeholder="Quick Search..."
          aria-label="Quick search ledger"
          autocomplete="off"
          @if(isset($data) && $data === false) disabled @endif
        >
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
        <form
          id="filterForm"
          class="ldg-filter-bar no-print"
          action="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}"
          method="GET"
        >
          <div class="ldg-filter-left">
            <label class="ldg-filter-field" for="from_date">
              <span>From:</span>
              <input type="date" name="from_date" id="from_date" value="{{ request('from_date') }}">
            </label>
            <label class="ldg-filter-field" for="to_date">
              <span>To:</span>
              <input type="date" name="to_date" id="to_date" value="{{ request('to_date') }}">
            </label>
            <label class="ldg-filter-field" for="month">
              <span>Month:</span>
              <input type="month" name="month" id="month" value="{{ request('month') }}">
            </label>
          </div>

          <div class="ldg-filter-right">
            <button type="button" class="rl-btn" id="ldgExcelBtn" title="Export ledger to Excel">
              <i class="fas fa-file-excel" aria-hidden="true"></i>
              Excel
            </button>
            <button type="button" class="rl-btn" id="ldgPdfBtn" title="Preview ledger and save as PDF">
              <i class="fas fa-file-pdf" aria-hidden="true"></i>
              PDF
            </button>
            <button type="button" class="rl-btn" id="ldgPrintBtn" title="Print ledger statement">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M6 9V3h12v6" />
                <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2" />
                <path d="M6 13h12v8H6z" />
              </svg>
              Print
            </button>
            <div class="ldg-account-select">
              <select
                name="account"
                id="account"
                class="form-control form-select select-2"
                data-placeholder="Select Account"
                aria-label="Account"
              >
                <option value="">Select Account</option>
                @foreach($accounts as $account)
                  <option value="{{ $account->id }}" {{ (string) request('account') === (string) $account->id ? 'selected' : '' }}>
                    {{ $account->account_code . '-' . $account->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="rl-btn" id="ldgFilterBtn" title="Apply filters">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M4 5h16l-6 7v5l-4 2v-7L4 5z" />
              </svg>
              Filter
            </button>
          </div>
        </form>

        <div class="ldg-table-wrap rl-tbox table-responsive">
          @if(isset($data) && $data === false)
            <div class="alert alert-warning ldg-empty">
              Please select an account to view the ledger.
            </div>
          @else
            {!! $dataTable->table([
              'width' => '100%',
              'class' => 'table datatable',
              'id' => 'accounts-ledger-table',
            ]) !!}
          @endif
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
  </div>
</div>
@endsection

@push('third_party_scripts')
@include('layouts.datatables_js')
<script>
  $(document).ready(function () {
    $('#account').select2({
      width: '100%',
      dropdownParent: $(document.body)
    });
    // Date / month / account only apply when user clicks Filter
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

    /** Same query Filter would submit — used by Print, PDF & Excel */
    function ledgerQueryFromForm() {
      var form = document.getElementById('filterForm');
      if (!form) {
        return window.location.search.replace(/^\?/, '');
      }
      var params = new URLSearchParams();
      var account = form.querySelector('#account');
      var fromDate = form.querySelector('#from_date');
      var toDate = form.querySelector('#to_date');
      var month = form.querySelector('#month');
      if (account && account.value) params.set('account', account.value);
      if (fromDate && fromDate.value) params.set('from_date', fromDate.value);
      if (toDate && toDate.value) params.set('to_date', toDate.value);
      if (month && month.value) params.set('month', month.value);
      if (!params.get('account') && typeof window.getLedgerParams === 'function') {
        return window.getLedgerParams();
      }
      return params.toString();
    }

    function requireAccountQuery(actionLabel) {
      var qs = ledgerQueryFromForm();
      if (!qs || qs.indexOf('account=') === -1) {
        alert('Please select an account, then click Filter before ' + actionLabel + '.');
        return null;
      }
      return qs;
    }

    function openPrintView(autoPrint) {
      var qs = requireAccountQuery('printing');
      if (!qs) return;
      if (autoPrint) {
        qs += (qs ? '&' : '') + 'autoprint=1';
      }
      window.open(printRoute + '?' + qs, '_blank');
    }

    function exportToExcel() {
      var qs = requireAccountQuery('exporting');
      if (!qs) return;
      window.location.href = exportRoute + (qs ? ('?' + qs) : '');
    }

    document.getElementById('ldgPrintBtn')?.addEventListener('click', function () {
      openPrintView(true);
    });
    document.getElementById('ldgPdfBtn')?.addEventListener('click', function () {
      openPrintView(false);
    });
    document.getElementById('ldgExcelBtn')?.addEventListener('click', function () {
      exportToExcel();
    });

    document.getElementById('filterForm')?.addEventListener('submit', function (e) {
      var account = document.getElementById('account');
      if (!account || !account.value) {
        e.preventDefault();
        alert('Please select an account before filtering.');
      }
    });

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

    var searchEl = document.getElementById('ldgQuickSearch');
    var searchTimer = null;
    searchEl?.addEventListener('input', function () {
      var q = this.value;
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        var dt = getDt();
        if (dt) dt.search(q).draw();
      }, 200);
    });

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
