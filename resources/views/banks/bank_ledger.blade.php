@extends('banks.view')

{{-- Thin shell: filter + table live in banks.partials.content.ledger --}}
@section('page_content')
  @include('banks.partials.content.ledger')
@endsection

{{-- DataTable assets stay on the full-page wrapper until fragment mode ships them with the partial. --}}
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
      var bound = false;

      window.onProfileLedgerReady = function (api) {
        ledgerApi = api;
        ensureLedgerTotalsFoot();
        try { api.columns.adjust(); } catch (e) {}
        renderLedgerPager(api);
        setTimeout(syncLedgerColumnHeight, 0);
        setTimeout(syncLedgerColumnHeight, 100);
        setTimeout(syncLedgerColumnHeight, 350);
      };
      window.onRiderLedgerReady = window.onProfileLedgerReady;

      window.applyProfileLedgerTotals = function (json) {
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
      window.applyRiderLedgerTotals = window.applyProfileLedgerTotals;

      // Same-table <tfoot> = Debit/Credit/Balance always share header column widths.
      function ensureLedgerTotalsFoot() {
        var table = document.getElementById('bank-ledger-table');
        if (!table) return null;
        var legacy = document.getElementById('bank-ledger-totals');
        if (legacy && legacy.tagName !== 'TFOOT') legacy.remove();
        var tfoot = table.tFoot;
        if (!tfoot) {
          tfoot = document.createElement('tfoot');
          tfoot.id = 'bank-ledger-totals';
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
          tfoot.id = 'bank-ledger-totals';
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
          var $t = jQuery('#bank-ledger-table');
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
        var infoEl = document.getElementById('bank-ledger-pager-info');
        var pagesEl = document.getElementById('bank-ledger-pager-pages');
        var perPageEl = document.getElementById('bank-ledger-per-page');
        var pager = document.getElementById('bank-ledger-pager');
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
        var host = document.querySelector('#bank-ledger-card .rider-table-loading-host');
        if (host) host.classList.toggle('is-loading', !!on);
      }

      function syncLedgerColumnHeight() {
        var grid = document.querySelector('.bank-prof .lp-grid');
        var side = document.querySelector('.bank-prof .lp-side');
        var main = document.querySelector('.bank-prof .lp-main');
        var card = document.getElementById('bank-ledger-card');
        if (!grid || !side || !main || !card) return;

        var wrap = card.querySelector('.rider-ledger-table-wrap');
        var pager = document.getElementById('bank-ledger-pager');
        var nav = main.querySelector('#bankMainNavigation, .rider-view-nav-wrap, .rider-profile-tabs');

        if (window.matchMedia('(max-width: 992px)').matches) {
          main.style.height = '';
          main.style.maxHeight = '';
          main.style.overflow = '';
          if (wrap) wrap.style.maxHeight = '';
          return;
        }

        side.style.height = 'auto';
        side.style.minHeight = '';
        side.style.maxHeight = '';
        side.style.alignSelf = 'start';
        main.style.alignSelf = 'start';

        // Use the full sidebar column height (not a tiny child like .lp-st).
        var sideH = Math.ceil(side.getBoundingClientRect().height || side.scrollHeight);
        if (sideH < 240 || !wrap) return;

        var navH = nav ? Math.ceil(nav.getBoundingClientRect().height) : 0;
        var pagerH = pager ? Math.ceil(pager.getBoundingClientRect().height) + 8 : 0;
        var hdr = card.querySelector('.rider-mhdr');
        var bar = card.querySelector('.rider-ledger-bar');
        // Totals are inside the wrap (tfoot), so do not subtract them from chrome.
        var chrome =
          (hdr ? Math.ceil(hdr.getBoundingClientRect().height) : 0) +
          (bar ? Math.ceil(bar.getBoundingClientRect().height) : 0);
        var wrapMax = Math.max(160, sideH - navH - pagerH - chrome);

        // Measure unconstrained table height, then cap only when needed.
        // Avoid clearing the cap and early-returning (that left the table clipped).
        var prevMax = wrap.style.maxHeight;
        wrap.style.maxHeight = 'none';
        var contentH = Math.ceil(wrap.scrollHeight || wrap.getBoundingClientRect().height);
        if (contentH > wrapMax + 1) {
          wrap.style.maxHeight = wrapMax + 'px';
          main.style.maxHeight = sideH + 'px';
          main.style.overflow = 'hidden';
        } else {
          wrap.style.maxHeight = '';
          main.style.maxHeight = '';
          main.style.overflow = 'visible';
        }
        if (prevMax !== wrap.style.maxHeight) {
          try {
            var dt = getDt();
            if (dt) dt.columns.adjust();
          } catch (err) {}
        }
      }

      function bindBankLedgerUi() {
        if (!document.getElementById('bank-ledger-card')) return false;

        document.querySelector('.bank-prof .lp-grid')?.classList.add('bank-ledger-active');
        syncLedgerColumnHeight();
        window.addEventListener('resize', syncLedgerColumnHeight);
        setTimeout(syncLedgerColumnHeight, 50);
        setTimeout(syncLedgerColumnHeight, 300);

        if (bound) return true;
        bound = true;

        var search = document.getElementById('bank-ledger-search');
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

        var exportBtn = document.getElementById('bank-ledger-export');
        if (exportBtn) {
          exportBtn.addEventListener('click', function () {
            var qs = ledgerQuery();
            window.location.href = exportUrl + (qs ? ('?' + qs) : '');
          });
        }

        ['bank-ledger-print', 'bank-ledger-pdf'].forEach(function (id) {
          var btn = document.getElementById(id);
          if (!btn) return;
          btn.addEventListener('click', function () {
            var qs = ledgerQuery();
            window.open(printUrl + (qs ? ('?' + qs) : ''), '_blank');
          });
        });

        var perPageEl = document.getElementById('bank-ledger-per-page');
        if (perPageEl) {
          perPageEl.addEventListener('change', function () {
            var dt = getDt();
            if (!dt) return;
            dt.page.len(parseInt(perPageEl.value, 10) || 50).draw(false);
          });
        }

        var pagesEl = document.getElementById('bank-ledger-pager-pages');
        if (pagesEl) {
          pagesEl.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-ledger-page]');
            if (!btn) return;
            var dt = getDt();
            if (!dt) return;
            dt.page(parseInt(btn.getAttribute('data-ledger-page'), 10)).draw(false);
          });
        }

        if (!window.jQuery) return true;
        var $table = jQuery('#bank-ledger-table');
        $table.off('.bankLedgerUi');
        $table.on('preXhr.dt.bankLedgerUi', function () { setTableLoading(true); });
        $table.on('xhr.dt.bankLedgerUi', function (e, settings, json) {
          setTableLoading(false);
          window.applyProfileLedgerTotals(json);
        });
        $table.on('draw.dt.bankLedgerUi', function () {
          setTableLoading(false);
          ensureLedgerTotalsFoot();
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

        ensureLedgerTotalsFoot();

        return true;
      }

      function scheduleBind() {
        if (bindBankLedgerUi()) return;
        var tries = 0;
        var timer = setInterval(function () {
          tries += 1;
          if (bindBankLedgerUi() || tries > 40) clearInterval(timer);
        }, 50);
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleBind);
      } else {
        scheduleBind();
      }
      document.addEventListener('soft-nav:banks-profile', function () {
        bound = false;
        scheduleBind();
      });
    })();
  </script>
@endpush

<style>
  .bank-prof.rider-prof .lp-grid.bank-ledger-active {
    align-items: start !important;
  }
  .bank-prof.rider-prof .lp-grid.bank-ledger-active .lp-side {
    align-self: start !important;
    height: auto !important;
    min-height: 0 !important;
  }
  .bank-prof.rider-prof .lp-grid.bank-ledger-active .lp-main {
    display: flex !important;
    flex-direction: column !important;
    align-self: start !important;
    height: auto !important;
    min-height: 0 !important;
    overflow: visible !important;
  }
  .bank-prof.rider-prof .lp-grid.bank-ledger-active #cardBody.rider-info-section {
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

  .bank-prof.rider-prof #bank-ledger-card.rider-ledger-card,
  .bank-prof.rider-prof #bank-ledger-card.rider-mcard {
    width: 100% !important;
    max-width: 100% !important;
    overflow: hidden !important;
    border: none !important;
    flex: 0 0 auto !important;
    display: flex !important;
    flex-direction: column !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    margin-bottom: 8px !important;
  }
  .bank-prof.rider-prof #bank-ledger-card > .rider-mhdr,
  .bank-prof.rider-prof #bank-ledger-card > .rider-ledger-bar {
    flex: 0 0 auto !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-body.rider-mbody {
    width: 100% !important;
    padding: 0 !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    flex: 0 0 auto !important;
    height: auto !important;
    min-height: 0 !important;
  }

  /* Override generic .rider-tw overflow:hidden so rows/columns can scroll */
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table-wrap.rider-tw.table-responsive,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table-wrap.rider-tw,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table-wrap {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    border-radius: 12px 12px 0 0 !important;
    overflow-x: auto !important;
    overflow-y: auto !important;
    flex: 0 0 auto !important;
    min-height: 0 !important;
    height: auto !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table {
    width: 100% !important;
    min-width: 0 !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .dataTables_wrapper,
  .bank-prof.rider-prof #bank-ledger-card .dataTables_wrapper > .row,
  .bank-prof.rider-prof #bank-ledger-card .dataTables_wrapper > .row > [class*="col-"] {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table thead th.text-start,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td.text-start {
    text-align: left !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table thead th.text-end,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td.text-end {
    text-align: right !important;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table thead th.text-center,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td.text-center {
    text-align: center !important;
    white-space: nowrap;
  }
  /* Match riders: wrap narration so laptop widths need no horizontal scroll */
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table thead th.rider-ledger-narration,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td.rider-ledger-narration {
    white-space: normal !important;
    word-break: break-word;
    overflow-wrap: anywhere;
    text-align: left !important;
    line-height: 1.35;
    min-width: 180px;
    width: 34%;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td a,
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody td .text-primary {
    color: #2563EB !important;
    font-weight: 600;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody tr.rider-ledger-forward td {
    background: #FEF9C3 !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tbody tr.rider-ledger-forward:hover td {
    background: #FEF9C3 !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tfoot.rider-ledger-totals-foot td {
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
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tfoot.rider-ledger-totals-foot td.rider-ledger-tot-label {
    font-weight: 700;
    text-align: left !important;
  }
  .bank-prof.rider-prof #bank-ledger-card .rider-ledger-table tfoot.rider-ledger-totals-foot td.text-end {
    text-align: right !important;
  }

  .bank-prof.rider-prof #bank-ledger-pager.rl-pager {
    display: flex !important;
    width: 100%;
    flex: 0 0 auto !important;
    margin-top: 8px !important;
    margin-bottom: 0 !important;
  }
  .bank-prof.rider-prof #bank-ledger-pager .rl-pg {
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
  .bank-prof.rider-prof #bank-ledger-pager .rl-pg.cur {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }
  .bank-prof.rider-prof #bank-ledger-pager .rl-pg.disabled {
    opacity: .45;
    cursor: default;
    pointer-events: none;
  }
  .bank-prof.rider-prof #bank-ledger-pager button.rl-pg:hover {
    border-color: #2563EB;
    color: #2563EB;
  }
</style>
