@extends('loans.workspace')
@php
  $activeTab = 'ledger';
  $pageTitle = 'Ledger';
@endphp

@section('loan_content')
<div class="card loan-mcard loan-ledger-card mb-1" id="loan-ledger-card">
  <div class="loan-mhdr">
    <div class="loan-hic"><i class="ti ti-file-stack"></i></div>
    <div class="loan-htt">
      <b>Account Ledger</b>
      <span>All debit &amp; credit entries for this loan</span>
    </div>
  </div>

  <div class="loan-mbar loan-ledger-bar">
    <div class="d-flex align-items-center gap-2 flex-wrap mb-0">
      <div class="loan-inv-search-wrap">
        <input type="search" id="loan-ledger-search" class="loan-field" placeholder="Quick Search..." autocomplete="off">
        <i class="ti ti-search"></i>
      </div>
      <form action="" method="get" class="loan-ledger-filters d-flex align-items-center mb-0" id="loan-ledger-filter-form">
        <input
          type="month"
          name="month"
          id="loan-ledger-month"
          value="{{ request('month') }}"
          class="loan-field"
          aria-label="Billing Month"
          title="Billing Month"
          onchange="this.form.submit();"
        >
      </form>
    </div>

    <div class="loan-acts loan-ledger-acts">
      <button type="button" class="loan-btn" id="loan-ledger-print">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="loan-btn" id="loan-ledger-pdf">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
      <button type="button" class="loan-btn green" id="loan-ledger-export">
        <i class="ti ti-file-spreadsheet"></i>Export
      </button>
    </div>
  </div>

  <div class="card-body loan-mbody loan-ledger-body pt-0 px-0">
    <div class="loan-tw loan-ledger-table-wrap loan-table-loading-host table-responsive">
      {!! $dataTable->table([
          'width' => '100%',
          'class' => 'table table-striped table-sm dataTable w-100 loan-ledger-table',
          'id' => 'loan-ledger-table',
          'style' => 'width:100%',
      ]) !!}
    </div>
    <div class="loan-ledger-totals" id="loan-ledger-totals" aria-live="polite">
      <div class="loan-ledger-tot-label"><b>Total</b></div>
      <div class="loan-ledger-tot-vals">
        <span data-ledger-total="debit" title="Total Debit"><b>0.00</b></span>
        <span data-ledger-total="credit" title="Total Credit"><b>0.00</b></span>
        <span data-ledger-total="balance" title="Closing Balance"><b>0.00</b></span>
      </div>
    </div>
  </div>
</div>

<div class="rl-pager" id="loan-ledger-pager" aria-live="polite">
  <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
    <span class="info rl-pager-info" id="loan-ledger-pager-info">Showing 0 entries</span>
    <select class="rl-per-page gp-per-page" id="loan-ledger-per-page" aria-label="Rows per page">
      <option value="25">25</option>
      <option value="50" selected>50</option>
      <option value="100">100</option>
      <option value="1000">All</option>
    </select>
  </div>
  <div class="rl-pages" id="loan-ledger-pager-pages"></div>
</div>
@endsection

@push('third_party_stylesheets')
  @include('layouts.datatables_css')
@endpush

@push('third_party_scripts')
  @include('layouts.datatables_js')
  {!! $dataTable->scripts() !!}
  <script>
    (function () {
      var exportUrl = @json(route('ledger.export'));
      var printUrl = @json(route('ledger.print'));
      var ledgerApi = null;

      window.onProfileLedgerReady = function (api) {
        ledgerApi = api;
        try { api.columns.adjust(); } catch (e) {}
        renderLedgerPager(api);
      };

      window.applyProfileLedgerTotals = function (json) {
        if (!json) return;
        var root = document.getElementById('loan-ledger-totals');
        if (!root) return;
        var map = {
          debit: json.ledger_total_debit || '0.00',
          credit: json.ledger_total_credit || '0.00',
          balance: json.ledger_closing_balance || '0.00'
        };
        Object.keys(map).forEach(function (key) {
          var el = root.querySelector('[data-ledger-total="' + key + '"]');
          if (el) el.innerHTML = '<b>' + map[key] + '</b>';
        });
      };

      function getDt() {
        if (ledgerApi) return ledgerApi;
        if (window.LaravelDataTables) {
          var keys = Object.keys(window.LaravelDataTables);
          for (var i = 0; i < keys.length; i++) {
            if (String(keys[i]).toLowerCase().indexOf('ledger') !== -1) {
              return window.LaravelDataTables[keys[i]];
            }
          }
        }
        if (window.jQuery && jQuery.fn.dataTable) {
          var $t = jQuery('#loan-ledger-table');
          if ($t.length && jQuery.fn.dataTable.isDataTable($t)) {
            return $t.DataTable();
          }
        }
        return null;
      }

      function ledgerQuery() {
        return typeof window.getLedgerParams === 'function'
          ? window.getLedgerParams()
          : (window.location.search || '').replace(/^\?/, '');
      }

      function renderLedgerPager(api) {
        var infoEl = document.getElementById('loan-ledger-pager-info');
        var pagesEl = document.getElementById('loan-ledger-pager-pages');
        var perPageEl = document.getElementById('loan-ledger-per-page');
        var pager = document.getElementById('loan-ledger-pager');
        if (!api || !infoEl || !pagesEl || !pager) return;

        var info = api.page.info();
        var total = info.recordsDisplay || 0;
        var start = total ? (info.start + 1) : 0;
        var end = info.end || 0;
        infoEl.textContent = total
          ? ('Showing ' + start + '-' + end + ' of ' + total + ' entries')
          : 'Showing 0 entries';

        if (perPageEl && String(perPageEl.value) !== String(info.length >= 1000 ? 1000 : info.length)) {
          var opt = Array.prototype.find.call(perPageEl.options, function (o) {
            return parseInt(o.value, 10) === info.length || (info.length === -1 && o.value === '1000');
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
        pager.style.display = 'flex';
      }

      function setTableLoading(on) {
        var host = document.querySelector('#loan-ledger-card .loan-table-loading-host');
        if (host) host.classList.toggle('is-loading', !!on);
      }

      function syncLedgerColumnHeight() {
        var grid = document.querySelector('.loan-prof .lp-grid');
        var side = document.querySelector('.loan-prof .lp-side');
        var main = document.querySelector('.loan-prof .lp-main');
        if (!grid || !side || !main || !document.getElementById('loan-ledger-card')) return;
        if (window.matchMedia('(max-width: 992px)').matches) {
          main.style.height = '';
          main.style.maxHeight = '';
          main.style.overflow = '';
          return;
        }

        side.style.height = 'auto';
        side.style.minHeight = '';
        side.style.maxHeight = '';
        main.style.height = '';
        main.style.minHeight = '';
        main.style.maxHeight = '';

        var sideH = Math.ceil(side.getBoundingClientRect().height || side.scrollHeight);
        if (sideH < 240) return;

        main.style.height = sideH + 'px';
        main.style.maxHeight = sideH + 'px';
        main.style.overflow = 'hidden';
      }

      document.addEventListener('DOMContentLoaded', function () {
        document.querySelector('.loan-prof .lp-grid')?.classList.add('loan-ledger-active');
        syncLedgerColumnHeight();
        window.addEventListener('resize', syncLedgerColumnHeight);
        setTimeout(syncLedgerColumnHeight, 50);
        setTimeout(syncLedgerColumnHeight, 300);

        var search = document.getElementById('loan-ledger-search');
        if (search) {
          var timer = null;
          search.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
              var dt = getDt();
              if (dt) dt.search(search.value || '').draw();
            }, 180);
          });
        }

        var exportBtn = document.getElementById('loan-ledger-export');
        if (exportBtn) {
          exportBtn.addEventListener('click', function () {
            var qs = ledgerQuery();
            window.location.href = exportUrl + (qs ? ('?' + qs) : '');
          });
        }

        ['loan-ledger-print', 'loan-ledger-pdf'].forEach(function (id) {
          var btn = document.getElementById(id);
          if (!btn) return;
          btn.addEventListener('click', function () {
            var qs = ledgerQuery();
            window.open(printUrl + (qs ? ('?' + qs) : ''), '_blank');
          });
        });

        var perPageEl = document.getElementById('loan-ledger-per-page');
        if (perPageEl) {
          perPageEl.addEventListener('change', function () {
            var dt = getDt();
            if (!dt) return;
            dt.page.len(parseInt(perPageEl.value, 10) || 50).draw(false);
          });
        }

        var pagesEl = document.getElementById('loan-ledger-pager-pages');
        if (pagesEl) {
          pagesEl.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-ledger-page]');
            if (!btn) return;
            var dt = getDt();
            if (!dt) return;
            dt.page(parseInt(btn.getAttribute('data-ledger-page'), 10)).draw(false);
          });
        }

        if (!window.jQuery) return;
        var $table = jQuery('#loan-ledger-table');
        $table.on('preXhr.dt', function () { setTableLoading(true); });
        $table.on('xhr.dt', function (e, settings, json) {
          setTableLoading(false);
          window.applyProfileLedgerTotals(json);
        });
        $table.on('draw.dt', function () {
          setTableLoading(false);
          var dt = getDt();
          if (dt) {
            try { dt.columns.adjust(); } catch (err) {}
            if (dt.ajax && typeof dt.ajax.json === 'function') {
              window.applyProfileLedgerTotals(dt.ajax.json());
            }
            renderLedgerPager(dt);
          }
          syncLedgerColumnHeight();
        });
      });
    })();
  </script>
@endpush
