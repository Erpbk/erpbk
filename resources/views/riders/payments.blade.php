@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Payments')
@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
@endpush
@section('content')
@php
$__companySlug = \App\Support\CompanyRouteContext::slug();
$banks = $banks ?? \App\Models\Banks::active()->get();
$canSeeRiderPaymentsPage = \App\Support\RiderVoucherPermissions::canAny('PAY', ['view', 'create'])
  || \App\Support\RiderVoucherPermissions::canAny('IMPORT', ['view', 'create'])
  || \App\Support\RiderVoucherPermissions::canAny('COD', ['view', 'create'])
  || \App\Support\RiderVoucherPermissions::canAny('PN', ['view', 'create'])
  || \App\Support\RiderVoucherPermissions::canAny('VC', ['view', 'create'])
  || \App\Support\RiderVoucherPermissions::canAny('AL', ['view', 'create']);
$payOutVoucherCodes = ['PAY', 'COD', 'PN', 'VC'];
$payOutActiveTypes = \App\Models\VoucherType::activeCodeLabelMapForModule('riders');
$payOutVisibleTypes = [];
foreach ($payOutVoucherCodes as $code) {
  if (! isset($payOutActiveTypes[$code])) {
    continue;
  }
  if (\App\Support\RiderVoucherPermissions::can($code, 'create')) {
    $payOutVisibleTypes[$code] = $payOutActiveTypes[$code];
  }
}
$canImport = \App\Support\RiderVoucherPermissions::can('IMPORT', 'create');
$canImportSalaryPayments = \App\Support\RiderVoucherPermissions::can('PAY', 'create')
  || user_can('riders_invoices_create');
$payActCount = count($payOutVisibleTypes) + ($canImport ? 1 : 0) + ($canImportSalaryPayments ? 1 : 0);
@endphp
<div style="display: none;" class="loading-overlay" id="loading-overlay">
  <div class="spinner-border text-primary" role="status"></div>
</div>
@if($canSeeRiderPaymentsPage)
<div class="module-list" id="riderPaymentsDemo"
  data-index-url="{{ route('rider.payments') }}"
  data-csrf="{{ csrf_token() }}">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @if($payActCount > 0)
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="payActBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" id="payActChev">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="rl-menu" id="payActMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Payment Actions</b>
            </div>
            <div class="rl-menu-body">
              @foreach($payOutVisibleTypes as $code => $label)
              @php
              $isPaymentVoucher = $code === 'PAY';
              $itemAction = $isPaymentVoucher
                ? route('payments.create', array_filter([
                  'invoice_type' => 'rider',
                  'company_slug' => $__companySlug,
                ]))
                : route('riders.voucher.create', array_filter([
                  'type' => $code,
                  'company_slug' => $__companySlug,
                ]));
              $itemTitle = $isPaymentVoucher ? 'Record Rider Payment' : $label;
              $itemDesc = match ($code) {
                'PAY' => 'Record payment against an unpaid rider invoice',
                'COD' => 'Record a COD entry for a rider',
                'PN' => 'Record a penalty entry for a rider',
                'VC' => 'Record vendor charges for a rider',
                'AL' => 'Record an advance loan for a rider',
                default => 'Open ' . $label . ' voucher form',
              };
              @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
                data-size="xl"
                data-title="{{ $itemTitle }}"
                data-action="{{ $itemAction }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="5" width="18" height="14" rx="2" />
                  <path d="M3 10h18" />
                </svg>
                <span><b>{{ $isPaymentVoucher ? 'Salary Payment' : $label }}</b><small>{{ $itemDesc }}</small></span>
              </a>
              @endforeach
              @if($canImportSalaryPayments)
              <a role="menuitem" class="mi" href="{{ route('riderInvoices.importPaid') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                </svg>
                <span><b>Import Salary Payments</b><small>Upload salary payments from Excel / CSV</small></span>
              </a>
              @endif
              @if($canImport)
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
                data-size="sm"
                data-title="Import Rider Vouchers"
                data-action="{{ route('riders.import_rider_vouchers', ['modal' => 1]) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                  <path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3" />
                </svg>
                <span><b>Import Vouchers</b><small>Import rider vouchers from Excel / CSV</small></span>
              </a>
              @endif
            </div>
            <div class="rl-menu-ft">Payments · {{ $payActCount }} actions</div>
          </div>
        </div>
        @endif
        <a class="rl-btn" id="allBtn" href="{{ route('rider.payments') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 6h16M4 12h16M4 18h10" />
          </svg>
          All
        </a>
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="quickSearch" type="search" name="quick_search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
        <button type="button" class="rl-btn" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
        </button>
      </div>
    </div>

    <div class="rl-tbox" id="table-data">
      @include('payments.table', ['showPagination' => false])
    </div>

    <div id="rlPagerWrap">
      @include('pagination', ['paginator' => $data, 'itemLabel' => 'payments'])
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the payments list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('rider.payments') }}" method="GET" data-rfp-skip-lock="1">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Payment</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="voucher_id">Voucher ID</label>
                <input type="text" name="voucher_id" id="voucher_id" class="form-control" placeholder="e.g. PV-0001" value="{{ request('voucher_id') }}">
              </div>
              <div class="rider-info-field">
                <label for="date_of_payment">Date of Payment</label>
                <input type="date" name="date_of_payment" id="date_of_payment" class="form-control" value="{{ request('date_of_payment') }}">
              </div>
              <div class="rider-info-field">
                <label for="filter_billing_month">Billing Month</label>
                <input type="month" name="billing_month" id="filter_billing_month" class="form-control" value="{{ request('billing_month') }}">
              </div>
              <div class="rider-info-field">
                <label for="reference">Reference</label>
                <input type="text" name="reference" id="reference" class="form-control" placeholder="Filter by reference" value="{{ request('reference') }}">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Bank & mode</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="amount_type">Payment Mode</label>
                <select class="form-control form-select" id="amount_type" name="amount_type">
                  <option value="">Select</option>
                  @foreach(['Cash', 'Online', 'Cheque', 'Credit'] as $mode)
                  <option value="{{ $mode }}" {{ request('amount_type') == $mode ? 'selected' : '' }}>{{ $mode }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="bank_id">Bank / Cash</label>
                <select class="form-control form-select" id="bank_id" name="bank_id">
                  <option value="">Select</option>
                  @foreach($banks as $bank)
                  <option value="{{ $bank->id }}" {{ (string) request('bank_id') === (string) $bank->id ? 'selected' : '' }}>
                    {{ optional($bank->account)->account_code }} - {{ optional($bank->account)->name ?? $bank->name }}
                  </option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="quickSearchSidebar">Quick Search</label>
                <input type="text" name="quick_search" id="quickSearchSidebar" class="form-control" placeholder="Quick Search..." value="{{ request('quick_search') }}">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('rider.payments') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-search"></i>Search
        </button>
      </div>
    </form>
  </div>
</div>
@else
<div class="card">
  <div class="card-body">
    <h5 class="card-title">You are not authorized to access this page</h5>
  </div>
</div>
@endif
@endsection

@section('page-script')
<script type="text/javascript">
  (function checkJQuery() {
    if (typeof jQuery === 'undefined') {
      setTimeout(checkJQuery, 50);
      return;
    }

    $(document).ready(function() {
      var btn = document.getElementById('payActBtn');
      var menu = document.getElementById('payActMenu');
      var dd = btn ? btn.closest('.rl-dd') : null;
      if (btn && menu) {
        btn.addEventListener('click', function() {
          var open = menu.hidden;
          menu.hidden = !open;
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
          btn.classList.toggle('is-open', open);
          dd?.classList.toggle('is-open', open);
        });
        document.addEventListener('click', function(e) {
          if (btn.contains(e.target) || menu.contains(e.target)) return;
          menu.hidden = true;
          btn.setAttribute('aria-expanded', 'false');
          btn.classList.remove('is-open');
          dd?.classList.remove('is-open');
        });
      }

      if (typeof $.fn.select2 !== 'undefined') {
        $('#amount_type, #bank_id').select2({
          dropdownParent: $('#searchTopbody'),
          allowClear: true,
          placeholder: 'Select'
        });
      }

      $(document).on('click', '#filterBtn, #openFilterSidebar, .openFilterSidebar', function(e) {
        e.preventDefault();
        $('#filterSidebar').addClass('open');
        $('#filterOverlay').addClass('show');
        document.getElementById('filterBtn')?.classList.add('is-open');
      });

      $(document).on('click', '#closeSidebar, #filterOverlay', function(e) {
        e.preventDefault();
        $('#filterSidebar').removeClass('open');
        $('#filterOverlay').removeClass('show');
        document.getElementById('filterBtn')?.classList.remove('is-open');
      });

      $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        $('#loading-overlay').css('display', 'flex');
        $('#filterSidebar').removeClass('open');
        $('#filterOverlay').removeClass('show');

        var filteredFields = $(this).serializeArray().filter(function(field) {
          return field.name !== '_token' && String(field.value).trim() !== '';
        });
        var formData = $.param(filteredFields);

        $.ajax({
          url: "{{ route('rider.payments') }}",
          type: "GET",
          data: formData,
          success: function(data) {
            $('#table-data').html(data.tableData);
            if (typeof data.pagination !== 'undefined') {
              $('#rlPagerWrap').html(data.pagination || '');
            }
            var newUrl = "{{ route('rider.payments') }}" + (formData ? '?' + formData : '');
            history.pushState(null, '', newUrl);
            $('#quickSearch').val($('#quickSearchSidebar').val() || '');
            $('#loading-overlay').hide();
          },
          error: function() {
            $('#loading-overlay').hide();
          }
        });
      });

      $('#quickSearch').on('keyup', function(e) {
        if (e.keyCode === 13 || $(this).val().length === 0) {
          $('#quickSearchSidebar').val($(this).val());
          $('#filterForm').submit();
        }
      });

      $('#quickSearchSidebar').on('keyup', function(e) {
        if (e.keyCode === 13 || $(this).val().length === 0) {
          $('#quickSearch').val($(this).val());
          $('#filterForm').submit();
        }
      });
    });
  })();
</script>
@endsection
