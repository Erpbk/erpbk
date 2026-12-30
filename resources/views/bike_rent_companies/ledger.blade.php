@extends('bike_rent_companies.view')

@section('page_content')

<div class="card rider-mcard rider-ledger-card mb-1" id="customer-ledger-card">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-file-stack"></i></div>
    <div class="rider-htt">
      <b>Account Ledger</b>
      <span>All debit &amp; credit entries for this customer</span>
    </div>
  </div>

  <div class="rider-mbar rider-ledger-bar">
    <div class="d-flex align-items-center gap-2 flex-wrap mb-0">
      <div class="rider-inv-search-wrap">
        <input type="search" id="customer-ledger-search" class="rider-field" placeholder="Quick Search..." autocomplete="off">
        <i class="ti ti-search"></i>
      </div>
      <form action="" method="get" class="rider-ledger-filters d-flex align-items-center mb-0" id="customer-ledger-filter-form">
        <input
          type="month"
          name="month"
          id="customer-ledger-month"
          value="{{ request('month') }}"
          class="rider-field"
          aria-label="Billing Month"
          title="Billing Month"
          onchange="this.form.submit();"
        >
      </form>
    </div>

    <div class="rider-acts rider-ledger-acts">
      <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-ledger-card" data-print-title="Customer Account Ledger">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-ledger-card" data-print-title="Customer Account Ledger">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
      <button type="button" class="rider-btn green" id="customer-ledger-export">
        <i class="ti ti-file-spreadsheet"></i>Export
      </button>
    </div>
  </div>

  <div class="card-body rider-mbody rider-ledger-body pt-0 px-0">
    <div class="rider-tw rider-ledger-table-wrap rider-table-loading-host table-responsive">
      {!! $dataTable->table([
          'width' => '100%',
          'class' => 'table table-striped table-sm dataTable w-100 rider-ledger-table',
          'id' => 'customer-ledger-table',
          'style' => 'width:100%',
      ]) !!}
      {{-- Totals live in table <tfoot> (injected in JS) so Debit/Credit/Balance share column layout. --}}
    </div>
  </div>
</div>

{{-- Demo pager (same visual language as pagination.blade.php / global-pagination) --}}
<div class="rl-pager" id="customer-ledger-pager" aria-live="polite">
  <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
    <span class="info rl-pager-info" id="customer-ledger-pager-info">Showing 0 entries</span>
    <select class="rl-per-page gp-per-page" id="customer-ledger-per-page" aria-label="Rows per page">
      <option value="25">25</option>
      <option value="50" selected>50</option>
      <option value="100">100</option>
      <option value="1000">All</option>
    </select>
  </div>
  <div class="rl-pages" id="customer-ledger-pager-pages"></div>
</div>

@push('third_party_stylesheets')
  @include('layouts.datatables_css')
@endpush

@push('third_party_scripts')
  @include('layouts.datatables_js')
  {!! $dataTable->scripts() !!}
  <script>
    (function () {
      var exportUrl = @json(route('ledger.export'));
      var ledgerApi = null;

      window.onRiderLedgerReady = function (api) {
        ledgerApi = api;
        ensureLedgerTotalsFoot();
        try { api.columns.adjust(); } catch (e) {}
        renderLedgerPager(api);
      };

      window.applyRiderLedgerTotals = function (json) {
        if (!json) return;
        var root = ensureLedgerTotalsFoot();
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

      // Same-table <tfoot> = Debit/Credit/Balance always share header column widths.
      function ensureLedgerTotalsFoot() {
        var table = document.getElementById('customer-ledger-table');
        if (!table) return null;
        var legacy = document.getElementById('customer-ledger-totals');
        if (legacy && legacy.tagName !== 'TFOOT') legacy.remove();
        var tfoot = table.tFoot;
        if (!tfoot) {
          tfoot = document.createElement('tfoot');
          tfoot.id = 'customer-ledger-totals';
          tfoot.className = 'rider-ledger-totals-foot';
          tfoot.setAttribute('aria-live', 'polite');
          var tr = document.createElement('tr');
          tr.innerHTML =
            '<td></td><td></td><td></td><td></td>' +
            '<td class="rider-ledger-tot-label"><b>Total</b></td>' +
            '<td class="text-end" data-ledger-total="debit" title="Total Debit"><b>0.00</b></td>' +
            '<td class="text-end" data-ledger-total="credit" title="Total Credit"><b>0.00</b></td>' +
            '<td class="text-end" data-ledger-total="balance" title="Closing Balance"><b>0.00</b></td>';
          tfoot.appendChild(tr);
          table.appendChild(tfoot);
        } else {
          tfoot.id = 'customer-ledger-totals';
          tfoot.classList.add('rider-ledger-totals-foot');
        }
        return tfoot;
      }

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
          var $t = jQuery('#customer-ledger-table');
          if ($t.length && jQuery.fn.dataTable.isDataTable($t)) {
            return $t.DataTable();
          }
        }
        return null;
      }

      function renderLedgerPager(api) {
        var infoEl = document.getElementById('customer-ledger-pager-info');
        var pagesEl = document.getElementById('customer-ledger-pager-pages');
        var perPageEl = document.getElementById('customer-ledger-per-page');
        var pager = document.getElementById('customer-ledger-pager');
        if (!api || !infoEl || !pagesEl || !pager) return;

        var info = api.page.info();
        var total = info.recordsDisplay || 0;
        var start = total ? (info.start + 1) : 0;
        var end = info.end || 0;
        infoEl.textContent = total
          ? ('Showing ' + start + '-' + end + ' of ' + total + ' entries')
          : 'Showing 0 entries';

        if (perPageEl && String(perPageEl.value) !== String(info.length >= 1000 ? 1000 : info.length)) {
          // keep select in sync when DT length changes elsewhere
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
        var host = document.querySelector('#customer-ledger-card .rider-table-loading-host');
        if (host) host.classList.toggle('is-loading', !!on);
      }

      function syncLedgerColumnHeight() {
        var layout = document.querySelector('.rider-view-layout.rider-ledger-active, .rider-view-layout');
        var card = document.getElementById('customer-ledger-card');
        if (!layout || !card) return;
        var side = layout.querySelector('.col-xl-3, .col-lg-5, .col-md-5');
        var main = layout.querySelector('.col-xl-9, .col-lg-7, .col-md-7');
        var wrap = card.querySelector('.rider-ledger-table-wrap');
        var body = card.querySelector('.rider-ledger-body');
        var pager = document.getElementById('customer-ledger-pager');
        var nav = main ? main.querySelector('.rider-view-nav-wrap') : null;
        var cardBody = document.getElementById('cardBody');
        if (!side || !main) return;

        function resetBox(el) {
          if (!el) return;
          el.style.height = 'auto';
          el.style.minHeight = '0';
          el.style.maxHeight = '';
          el.style.flexGrow = '0';
        }

        // Never stretch columns / card to sidebar height.
        side.style.height = 'auto';
        side.style.minHeight = '';
        side.style.maxHeight = '';
        side.style.alignSelf = 'start';
        Array.prototype.forEach.call(side.children, function (child) {
          child.style.height = 'auto';
          child.style.minHeight = '';
          child.style.maxHeight = '';
          child.style.flex = 'none';
        });
        main.style.alignSelf = 'start';
        main.style.overflow = 'visible';
        resetBox(main);
        resetBox(cardBody);
        resetBox(card);
        resetBox(body);
        resetBox(wrap);

        var profile = side.querySelector('.card, .entity-profile-card, [class*="profile"]') || side.firstElementChild || side;
        var sideH = Math.ceil(profile.getBoundingClientRect().height || side.scrollHeight);
        if (sideH < 240) return;

        // Measure natural content; only cap/scroll when it exceeds sidebar.
        requestAnimationFrame(function () {
          var navH = nav ? Math.ceil(nav.getBoundingClientRect().height) : 0;
          var pagerH = pager ? Math.ceil(pager.getBoundingClientRect().height) + 8 : 0;
          var cardH = Math.ceil(card.getBoundingClientRect().height);
          var natural = navH + cardH + pagerH;
          if (natural > sideH + 1 && wrap) {
            var hdr = card.querySelector('.rider-mhdr');
            var bar = card.querySelector('.rider-ledger-bar');
            // Totals are inside the wrap (tfoot), so do not subtract them from chrome.
            var chrome =
              (hdr ? Math.ceil(hdr.getBoundingClientRect().height) : 0) +
              (bar ? Math.ceil(bar.getBoundingClientRect().height) : 0);
            var wrapMax = Math.max(120, sideH - navH - pagerH - chrome);
            wrap.style.maxHeight = wrapMax + 'px';
            main.style.maxHeight = sideH + 'px';
            main.style.overflow = 'hidden';
          }
        });
      }

      document.addEventListener('DOMContentLoaded', function () {
        document.querySelector('.rider-view-layout')?.classList.add('rider-ledger-active');
        syncLedgerColumnHeight();
        window.addEventListener('resize', syncLedgerColumnHeight);
        setTimeout(syncLedgerColumnHeight, 50);
        setTimeout(syncLedgerColumnHeight, 300);

        var search = document.getElementById('customer-ledger-search');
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

        var exportBtn = document.getElementById('customer-ledger-export');
        if (exportBtn) {
          exportBtn.addEventListener('click', function () {
            var qs = typeof window.getLedgerParams === 'function'
              ? window.getLedgerParams()
              : (window.location.search || '').replace(/^\?/, '');
            window.location.href = exportUrl + (qs ? ('?' + qs) : '');
          });
        }

        var perPageEl = document.getElementById('customer-ledger-per-page');
        if (perPageEl) {
          perPageEl.addEventListener('change', function () {
            var dt = getDt();
            if (!dt) return;
            dt.page.len(parseInt(perPageEl.value, 10) || 50).draw(false);
          });
        }

        var pagesEl = document.getElementById('customer-ledger-pager-pages');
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
        var $table = jQuery('#customer-ledger-table');
        $table.on('preXhr.dt', function () { setTableLoading(true); });
        $table.on('xhr.dt', function (e, settings, json) {
          setTableLoading(false);
          window.applyRiderLedgerTotals(json);
        });
        $table.on('draw.dt', function () {
          setTableLoading(false);
          ensureLedgerTotalsFoot();
          var dt = getDt();
          if (dt) {
            try { dt.columns.adjust(); } catch (err) {}
            if (dt.ajax && typeof dt.ajax.json === 'function') {
              window.applyRiderLedgerTotals(dt.ajax.json());
            }
            renderLedgerPager(dt);
          }
          syncLedgerColumnHeight();
        });

        ensureLedgerTotalsFoot();
      });
    })();
  </script>
@endpush

<style>
  /*
   * Sidebar keeps natural height. Ledger card sizes to rows.
   * Max height = sidebar; table scrolls only when content exceeds that.
   */
  body:has(#customer-ledger-card) .rider-view-layout.rider-prof,
  .rider-view-layout.rider-ledger-active {
    align-items: start !important;
  }
  body:has(#customer-ledger-card) .rider-view-layout > .col-xl-3,
  .rider-view-layout.rider-ledger-active > .col-xl-3 {
    align-self: start !important;
    height: auto !important;
    min-height: 0 !important;
  }
  body:has(#customer-ledger-card) .rider-view-layout > .col-xl-3 > *,
  .rider-view-layout.rider-ledger-active > .col-xl-3 > * {
    height: auto !important;
    min-height: 0 !important;
    flex: none !important;
  }
  body:has(#customer-ledger-card) .rider-view-layout > .col-xl-9,
  .rider-view-layout.rider-ledger-active > .col-xl-9 {
    display: flex !important;
    flex-direction: column !important;
    align-self: start !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: hidden !important;
  }
  body:has(#customer-ledger-card) .rider-view-layout > .col-xl-9 > .rider-view-nav-wrap,
  .rider-view-layout.rider-ledger-active > .col-xl-9 > .rider-view-nav-wrap {
    flex: 0 0 auto !important;
  }
  body:has(#customer-ledger-card) #cardBody.rider-info-section,
  .rider-view-layout.rider-ledger-active #cardBody {
    flex: 0 1 auto !important;
    flex-grow: 0 !important;
    display: block !important;
    height: auto !important;
    min-height: 0 !important;
    margin-bottom: 0 !important;
    padding: 0 !important;
    overflow: visible !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
  }

  .rider-prof #cardBody .rider-ledger-card,
  .rider-prof .rider-ledger-card.rider-mcard,
  .rider-prof .rider-ledger-card {
    width: 100% !important;
    max-width: 100% !important;
    overflow: hidden !important;
    border: none !important;
    flex: 0 0 auto !important;
    flex-grow: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    margin-bottom: 8px !important;
  }
  .rider-prof .rider-ledger-card > .rider-mhdr,
  .rider-prof .rider-ledger-card > .rider-ledger-bar {
    flex: 0 0 auto !important;
  }
  .rider-prof #cardBody .rider-ledger-body.rider-mbody,
  .rider-prof .rider-ledger-body {
    width: 100% !important;
    padding: 0 !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    flex: 0 0 auto !important;
    flex-grow: 0 !important;
    height: auto !important;
    min-height: 0 !important;
  }
  .rider-prof .rider-ledger-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    width: 100%;
  }
  .rider-prof .rider-ledger-filters { margin: 0; }
  .rider-prof .rider-ledger-filters .rider-field {
    width: 190px;
    height: 34px;
    min-height: 34px;
    max-height: 34px;
  }
  .rider-prof .rider-ledger-acts {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-left: auto;
  }
  .rider-prof .rider-ledger-acts .rider-btn {
    height: 36px !important;
    min-height: 36px !important;
    padding: 0 12px !important;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap {
    position: relative;
    width: 210px;
    height: 38px;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap .rider-field,
  .rider-prof #customer-ledger-search,
  .rider-prof #customer-ledger-month {
    box-sizing: border-box !important;
    width: 210px !important;
    height: 38px !important;
    min-height: 38px !important;
    max-height: 38px !important;
    padding: 0 12px !important;
    border-radius: 10px !important;
    font-size: 13px !important;
    line-height: 36px !important;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap .rider-field,
  .rider-prof #customer-ledger-search {
    padding-right: 34px !important;
  }
  .rider-prof .rider-ledger-filters .rider-field,
  .rider-prof #customer-ledger-month {
    width: 210px !important;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
  }

  /* Table height follows rows; JS sets max-height only when content exceeds sidebar */
  .rider-prof .rider-mbody .rider-ledger-table-wrap.rider-tw.table-responsive,
  .rider-prof .rider-ledger-card .rider-ledger-table-wrap.rider-tw,
  .rider-prof .rider-ledger-table-wrap {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    border-radius: 12px 12px 0 0 !important;
    overflow-x: auto !important;
    overflow-y: auto !important;
    flex: 0 0 auto !important;
    flex-grow: 0 !important;
    min-height: 0 !important;
    height: auto !important;
  }
  .rider-prof .rider-ledger-table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    text-align: inherit !important;
  }
  .rider-prof .rider-ledger-card .dataTables_wrapper,
  .rider-prof .rider-ledger-card .dataTables_wrapper > .row,
  .rider-prof .rider-ledger-card .dataTables_wrapper > .row > [class*="col-"] {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
  }
  .rider-prof .rider-ledger-table,
  .rider-prof #customer-ledger-table.dataTable {
    width: 100% !important;
    min-width: 100% !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
  }
  .rider-prof #customer-ledger-card .rider-ledger-table-wrap {
    background: transparent !important;
  }
  .rider-prof .rider-ledger-table thead th.text-start,
  .rider-prof .rider-ledger-table tbody td.text-start { text-align: left !important; }
  .rider-prof .rider-ledger-table thead th.text-end,
  .rider-prof .rider-ledger-table tbody td.text-end {
    text-align: right !important;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .rider-prof .rider-ledger-table thead th.text-center,
  .rider-prof .rider-ledger-table tbody td.text-center { text-align: center !important; }
  .rider-prof .rider-ledger-table tbody td.rider-ledger-narration {
    white-space: normal !important;
    word-break: break-word;
    text-align: left !important;
    line-height: 1.35;
    min-width: 200px;
  }
  .rider-prof .rider-ledger-table tbody td a,
  .rider-prof .rider-ledger-table tbody td .text-primary {
    color: #2563EB !important;
    font-weight: 600;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-forward td {
    background: #FEF9C3 !important;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-forward:hover td {
    background: #FEF9C3 !important;
  }

  .rider-prof .rider-ledger-table tfoot.rider-ledger-totals-foot td {
    position: sticky;
    bottom: 0;
    z-index: 3;
    padding: 11px 10px !important;
    border: 0 !important;
    border-top: 1px solid #E0ECFF !important;
    background: #F1F5F9 !important;
    color: #334155;
    vertical-align: middle;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .rider-prof .rider-ledger-table tfoot.rider-ledger-totals-foot td.rider-ledger-tot-label {
    font-weight: 700;
    text-align: left !important;
  }
  .rider-prof .rider-ledger-table tfoot.rider-ledger-totals-foot td.text-end {
    text-align: right !important;
  }

  /* Pager stays directly under the card (no stretch gap) */
  .rider-prof #customer-ledger-pager.rl-pager {
    display: flex !important;
    width: 100%;
    flex: 0 0 auto !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
  }
  .rider-prof #customer-ledger-pager .rl-pg {
    appearance: none;
    border: 1px solid #E0ECFF !important;
    background: #fff;
    color: #334155;
    border-radius: 6px;
    min-width: 32px;
    height: 30px;
    padding: 0 10px;
    font-size: 12px;
    font-weight: 600;
    line-height: 28px;
    text-align: center;
    cursor: pointer;
  }
  .rider-prof #customer-ledger-pager .rl-pg.cur {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }
  .rider-prof #customer-ledger-pager .rl-pg.disabled {
    opacity: .45;
    cursor: default;
    pointer-events: none;
  }
  .rider-prof #customer-ledger-pager button.rl-pg:hover {
    border-color: #2563EB;
    color: #2563EB;
  }
</style>

@endsection
