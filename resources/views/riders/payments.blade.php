@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Payments')
@push('third_party_stylesheets')
<style>
    .table-responsive {
        max-height: calc(100vh - 280px);
    }

    .filter-sidebar {
        position: fixed;
        top: 0;
        right: -400px;
        width: 400px;
        height: 100vh;
        background: white;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1);
        transition: right 0.3s ease;
        z-index: 1050;
        overflow-y: auto;
    }

    .filter-sidebar.open {
        right: 0;
    }

    .filter-header {
        padding: 15px 20px;
        border-bottom: 1px solid #dee2e6;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8f9fa;
    }

    .filter-body {
        padding: 20px;
    }

    .filter-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1040;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease;
    }

    .filter-overlay.show {
        opacity: 1;
        visibility: visible;
    }

    .card-search {
        max-width: 300px;
    }

    .btn-close {
        border: none;
        background: none;
        font-size: 1.2rem;
        cursor: pointer;
    }
</style>
@endpush
@section('content')
@php
$__companySlug = \App\Support\CompanyRouteContext::slug();
$banks = $banks ?? \App\Models\Banks::active()->get();
@endphp
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>
@php
$canSeeRiderPaymentsPage = \App\Support\RiderVoucherPermissions::canAny('PAY', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('IMPORT', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('COD', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('PN', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('INC', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('VC', ['view', 'create'])
|| \App\Support\RiderVoucherPermissions::canAny('AL', ['view', 'create']);
@endphp
@if($canSeeRiderPaymentsPage)
<section class="content-header">
    @include('flash::message')
</section>
<div class="content">
    @include('flash::message')
    <div class="clearfix"></div>

    <div id="filterSidebar" class="filter-sidebar" style="z-index: 1111;">
        <div class="filter-header">
            <h5>Filter Payments</h5>
            <button type="button" class="btn-close" id="closeSidebar">&times;</button>
        </div>
        <div class="filter-body" id="searchTopbody">
            <form id="filterForm" action="{{ route('rider.payments') }}" method="GET">
                <div class="row">
                    <div class="form-group col-md-12">
                        <label for="voucher_id">Voucher ID</label>
                        <input type="text" name="voucher_id" class="form-control" placeholder="e.g. PV-0001" value="{{ request('voucher_id') }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label for="date_of_payment">Date of Payment</label>
                        <input type="date" name="date_of_payment" class="form-control" value="{{ request('date_of_payment') }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label for="filter_billing_month">Billing Month</label>
                        <input type="month" name="billing_month" id="filter_billing_month" class="form-control" value="{{ request('billing_month') }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label for="amount_type">Payment Mode</label>
                        <select class="form-control" id="amount_type" name="amount_type">
                            <option value="">Select</option>
                            @foreach(['Cash', 'Online', 'Cheque', 'Credit'] as $mode)
                            <option value="{{ $mode }}" {{ request('amount_type') == $mode ? 'selected' : '' }}>{{ $mode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-12">
                        <label for="bank_id">Bank / Cash</label>
                        <select class="form-control" id="bank_id" name="bank_id">
                            <option value="">Select</option>
                            @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" {{ (string) request('bank_id') === (string) $bank->id ? 'selected' : '' }}>
                                {{ optional($bank->account)->account_code }} - {{ optional($bank->account)->name ?? $bank->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-12">
                        <label for="reference">Reference</label>
                        <input type="text" name="reference" class="form-control" placeholder="Filter by reference" value="{{ request('reference') }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label for="quick_search">Quick Search</label>
                        <input type="text" name="quick_search" id="quickSearchSidebar" class="form-control" placeholder="Quick Search..." value="{{ request('quick_search') }}">
                    </div>
                    <div class="col-md-12 form-group text-center">
                        <button type="submit" class="btn btn-primary pull-right mt-3"><i class="fa fa-filter mx-2"></i> Filter Data</button>
                        <a href="{{ route('rider.payments') }}" class="btn btn-secondary pull-right mt-3 mr-2"><i class="fa fa-refresh mx-2"></i> Clear Filters</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="filter-overlay" id="filterOverlay"></div>

    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <div class="card-search">
                <input type="text" id="quickSearch" name="quick_search" class="form-control" placeholder="Quick Search..." value="{{ request('quick_search') }}">
            </div>
            @php
            $payOutVoucherCodes = ['PAY', 'COD', 'PN', 'INC', 'VC'];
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
            @endphp
            <div class="d-flex justify-content-end gap-2 align-items-center flex-wrap">
                @if(!empty($payOutVisibleTypes) || \App\Support\RiderVoucherPermissions::can('IMPORT', 'create'))
                <div class="dropdown">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-file-invoice"></i> Payment Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 280px;">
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
                        'INC' => 'Record an incentive entry for a rider',
                        'VC' => 'Record vendor charges for a rider',
                        'AL' => 'Record an advance loan for a rider',
                        default => 'Open ' . $label . ' voucher form',
                        };
                        @endphp
                        <li>
                            <a class="dropdown-item show-modal" href="javascript:void(0);"
                                data-size="xl"
                                data-title="{{ $itemTitle }}"
                                data-action="{{ $itemAction }}">
                                <div class="fw-semibold">{{ $isPaymentVoucher ? 'Salary Payment' : $label }}</div>
                                <div class="small text-muted">{{ $itemDesc }}</div>
                            </a>
                        </li>
                        @endforeach
                        @if(\App\Support\RiderVoucherPermissions::can('IMPORT', 'create'))
                        @if(!empty($payOutVisibleTypes))
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @endif
                        <li>
                            <a class="dropdown-item show-modal" href="javascript:void(0);"
                                data-size="sm"
                                data-title="Import Rider Vouchers"
                                data-action="{{ route('riders.import_rider_vouchers', ['modal' => 1]) }}">
                                <div class="fw-semibold">Import Vouchers</div>
                                <div class="small text-muted">Import rider vouchers from Excel / CSV</div>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
                @endif
                <button type="button" class="btn btn-primary btn-sm openFilterSidebar"><i class="fa fa-search"></i> Filter</button>
            </div>
        </div>
        <div class="card-body table-responsive px-2 py-0" id="table-data">
            @include('payments.table')
        </div>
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
            if (typeof $.fn.select2 !== 'undefined') {
                $('#amount_type, #bank_id').select2({
                    dropdownParent: $('#searchTopbody'),
                    allowClear: true,
                    placeholder: 'Select'
                });
            }

            $(document).on('click', '#openFilterSidebar, .openFilterSidebar', function(e) {
                e.preventDefault();
                $('#filterSidebar').addClass('open');
                $('#filterOverlay').addClass('show');
            });

            $(document).on('click', '#closeSidebar, #filterOverlay', function(e) {
                e.preventDefault();
                $('#filterSidebar').removeClass('open');
                $('#filterOverlay').removeClass('show');
            });

            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                $('#loading-overlay').css('display', 'flex');
                $('#filterSidebar').removeClass('open');
                $('#filterOverlay').removeClass('show');

                let filteredFields = $(this).serializeArray().filter(field => field.name !== '_token' && String(field.value).trim() !== '');
                let formData = $.param(filteredFields);

                $.ajax({
                    url: "{{ route('rider.payments') }}",
                    type: "GET",
                    data: formData,
                    success: function(data) {
                        $('#table-data').html(data.tableData);
                        let newUrl = "{{ route('rider.payments') }}" + (formData ? '?' + formData : '');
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