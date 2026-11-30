@extends('riders.view')

@section('page_content')

<div class="card rider-mcard rider-ledger-card mb-1" id="rider-ledger-card">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-file-stack"></i></div>
    <div class="rider-htt">
      <b>Account Ledger</b>
      <span>All debit &amp; credit entries for this rider</span>
    </div>
  </div>

  <div class="rider-mbar rider-ledger-bar">
    <div class="d-flex align-items-end gap-2 flex-wrap">
      <div class="rider-inv-search-wrap">
        <input type="search" id="rider-ledger-search" class="rider-field" placeholder="Quick Search..." autocomplete="off">
        <i class="ti ti-search"></i>
      </div>
      <form action="" method="get" class="rider-ledger-filters" id="rider-ledger-filter-form">
        <label class="flabel">From
          <input type="date" name="from_date" value="{{ request('from_date') }}" class="rider-field">
        </label>
        <label class="flabel">To
          <input type="date" name="to_date" value="{{ request('to_date') }}" class="rider-field">
        </label>
        <label class="flabel">Month
          <input type="month" name="month" value="{{ request('month') }}" class="rider-field">
        </label>
      </form>
    </div>

    <div class="rider-acts rider-ledger-acts">
      <button type="submit" form="rider-ledger-filter-form" class="rider-btn" id="rider-ledger-filter-btn">
        <i class="ti ti-filter"></i>Filter
      </button>
      <button type="button" class="rider-btn" data-rider-print data-print-root="#rider-ledger-card" data-print-title="Rider Account Ledger">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" data-rider-pdf data-print-root="#rider-ledger-card" data-print-title="Rider Account Ledger">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
      <button type="button" class="rider-btn green" id="rider-ledger-export">
        <i class="ti ti-file-spreadsheet"></i>Export
      </button>
    </div>
  </div>

  <div class="card-body rider-mbody pt-0 px-3">
    <div class="rider-tw rider-ledger-table-wrap table-responsive">
      @push('third_party_stylesheets')
        @include('layouts.datatables_css')
      @endpush

      {!! $dataTable->table([
          'width' => '100%',
          'class' => 'table table-striped datatable rider-ledger-table w-100',
          'id' => 'rider-ledger-table',
      ]) !!}

      @push('third_party_scripts')
        @include('layouts.datatables_js')
        {!! $dataTable->scripts() !!}
        <script>
          (function () {
            var exportUrl = @json(route('ledger.export'));
            var ledgerApi = null;

            window.onRiderLedgerReady = function (api) {
              ledgerApi = api;
            };

            document.addEventListener('DOMContentLoaded', function () {
              var search = document.getElementById('rider-ledger-search');
              if (search) {
                var timer = null;
                search.addEventListener('input', function () {
                  var q = search.value || '';
                  clearTimeout(timer);
                  timer = setTimeout(function () {
                    if (ledgerApi) {
                      ledgerApi.search(q).draw();
                      return;
                    }
                    if (window.jQuery && window.jQuery.fn.DataTable) {
                      var $t = window.jQuery('#rider-ledger-table');
                      if ($t.length && window.jQuery.fn.dataTable.isDataTable($t)) {
                        $t.DataTable().search(q).draw();
                      }
                    }
                  }, 180);
                });
              }

              var exportBtn = document.getElementById('rider-ledger-export');
              if (exportBtn) {
                exportBtn.addEventListener('click', function () {
                  var qs = typeof window.getLedgerParams === 'function'
                    ? window.getLedgerParams()
                    : (window.location.search || '').replace(/^\?/, '');
                  window.location.href = exportUrl + (qs ? ('?' + qs) : '');
                });
              }
            });
          })();
        </script>
      @endpush
    </div>
  </div>
</div>

<style>
  .rider-prof .rider-ledger-bar {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
  }
  .rider-prof .rider-ledger-filters {
    display: flex;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin: 0;
  }
  .rider-prof .rider-ledger-filters .flabel {
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: 4px;
    margin: 0;
    font-size: 11px;
    font-weight: 700;
    color: #51627F;
    text-transform: uppercase;
    letter-spacing: .04em;
    line-height: 1.2;
  }
  .rider-prof .rider-ledger-filters .rider-field {
    width: 148px;
    height: 34px;
    min-height: 34px;
    max-height: 34px;
  }
  .rider-prof .rider-ledger-filters .rider-btn,
  .rider-prof .rider-ledger-acts .rider-btn {
    height: auto !important;
    min-height: 0 !important;
    padding: 7px 12px !important;
    align-self: center;
  }
  .rider-prof .rider-ledger-acts {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-left: auto;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap {
    position: relative;
    width: 190px;
    height: 34px;
    align-self: flex-end;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap .rider-field {
    width: 100%;
    height: 34px;
    min-height: 34px;
    max-height: 34px;
    padding-right: 34px;
  }
  .rider-prof .rider-ledger-bar .rider-inv-search-wrap i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
  }

  .rider-prof .rider-ledger-table-wrap {
    max-height: 800px;
    overflow: auto;
  }
  .rider-prof .rider-ledger-table thead th {
    text-align: inherit !important;
  }
  .rider-prof .rider-ledger-table thead th.text-start,
  .rider-prof .rider-ledger-table tbody td.text-start {
    text-align: left !important;
  }
  .rider-prof .rider-ledger-table thead th.text-end,
  .rider-prof .rider-ledger-table tbody td.text-end {
    text-align: right !important;
    font-variant-numeric: tabular-nums;
  }
  .rider-prof .rider-ledger-table thead th.text-center,
  .rider-prof .rider-ledger-table tbody td.text-center {
    text-align: center !important;
  }
  .rider-prof .rider-ledger-table tbody td.rider-ledger-narration {
    white-space: normal !important;
    max-width: 420px;
    text-align: left !important;
    line-height: 1.35;
  }
  .rider-prof .rider-ledger-table tbody td a,
  .rider-prof .rider-ledger-table tbody td .text-primary {
    color: #2563EB !important;
    font-weight: 600;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-forward td {
    background: #FEF9C3 !important;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-total td {
    background: #F1F5F9 !important;
    font-weight: 700;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-forward:hover td,
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-total:hover td {
    background: #FEF9C3 !important;
  }
  .rider-prof .rider-ledger-table tbody tr.rider-ledger-total:hover td {
    background: #E2E8F0 !important;
  }
</style>

@endsection
