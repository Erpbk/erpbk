{{-- Soft-nav fragment hook: future partials return this view alone. --}}
{{-- DataTable assets stay on the full-page wrapper via @push until fragment mode is enabled. --}}
<div data-soft-nav-fragment="banks-ledger">
  <div class="card rider-mcard rider-ledger-card mb-1" id="bank-ledger-card">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-file-stack"></i></div>
      <div class="rider-htt">
        <b>Account Ledger</b>
        <span>All debit &amp; credit entries for this bank</span>
      </div>
    </div>

    <div class="rider-mbar rider-ledger-bar">
      <div class="d-flex align-items-center gap-2 flex-wrap mb-0">
        <div class="rider-inv-search-wrap">
          <input type="search" id="bank-ledger-search" class="rider-field" placeholder="Quick Search..." autocomplete="off">
        </div>
        <form action="" method="get"
              class="rider-ledger-filters d-flex align-items-center mb-0"
              id="bank-ledger-filter-form"
              data-soft-nav-get-form="1">
          <input
            type="month"
            name="month"
            id="bank-ledger-month"
            value="{{ request('month') }}"
            class="rider-field"
            aria-label="Billing Month"
            title="Billing Month"
            onchange="this.form.submit();"
          >
        </form>
      </div>

      <div class="rider-acts rider-ledger-acts">
        <button type="button" class="rider-btn" id="bank-ledger-print">
          <i class="ti ti-printer"></i>Print
        </button>
        <button type="button" class="rider-btn" id="bank-ledger-pdf">
          <i class="fas fa-file-pdf"></i>PDF
        </button>
        <button type="button" class="rider-btn green" id="bank-ledger-export">
          <i class="ti ti-file-spreadsheet"></i>Export
        </button>
      </div>
    </div>

    <div class="card-body rider-mbody rider-ledger-body pt-0 px-0">
      <div class="rider-tw rider-ledger-table-wrap rider-table-loading-host table-responsive">
        {!! $dataTable->table([
          'width' => '100%',
          'class' => 'table table-striped table-sm dataTable w-100 rider-ledger-table',
          'id' => 'bank-ledger-table',
          'style' => 'width:100%',
        ]) !!}
        {{-- Totals live in table <tfoot> (injected in JS) so Debit/Credit/Balance share column layout. --}}
      </div>
    </div>
  </div>

  <div class="rl-pager" id="bank-ledger-pager" aria-live="polite">
    <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
      <span class="info rl-pager-info" id="bank-ledger-pager-info">Showing 0 entries</span>
      <select class="rl-per-page gp-per-page" id="bank-ledger-per-page" aria-label="Rows per page">
        <option value="25">25</option>
        <option value="50" selected>50</option>
        <option value="100">100</option>
        <option value="1000">All</option>
      </select>
    </div>
    <div class="rl-pages" id="bank-ledger-pager-pages"></div>
  </div>
</div>
