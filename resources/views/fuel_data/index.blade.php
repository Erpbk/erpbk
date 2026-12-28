@extends('layouts.app')

@section('title','Fuel Data')
@push('third_party_stylesheets')
<style>
    .table-responsive {
        max-height: calc(100vh - 210px);
    }
</style>
@endpush
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>
<div data-list-filter-ajax data-index-url="{{ route('fuel_data.index') }}">
<section class="content-header">
    @include('fuel_cards.partials.list_toolbar')
</section>
<!-- Filter Sidebar -->
<div id="filterSidebar" class="filter-sidebar" style="z-index: 1100">
    <div class="filter-header">
        <h5>Filter Invoices</h5>
        <button type="button" class="btn-close" id="closeSidebar"></button>
    </div>
    <div class="filter-body" id="searchTopbody">
        <form id="filterForm" action="{{ route('fuel_data.index') }}" method="GET">
            <div class="row">
                <div class="form-group col-md-12">
                    <label for="rider_id">Rider ID</label>
                    <select class="form-control" id="rider_id" name="rider_id">
                        @php
                        $riders = \App\Models\Riders::all();
                        @endphp
                        <option value="" selected>Select</option>
                        @foreach($riders as $rider)
                        <option value="{{ $rider->id }}" {{ request('rider_id') == $rider->id ? 'selected' : '' }}>{{ $rider->rider_id .'-'. $rider->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-12">
                    <label for="billing_month">Billing Month</label>
                    <input type="month" name="billing_month" id="billing_month" class="form-control" value="{{ request('billing_month') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="trans_no">Transaction Number</label>
                    <input type="text" name="trans_no" id="trans_no" class="form-control" placeholder="Transaction #" value="{{ request('trans_no') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="card_no">Card No</label>
                    <input type="text" name="card_no" id="card_no" class="form-control" placeholder="Card number" value="{{ request('card_no') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="bike_no">Bike No</label>
                    <input type="text" name="bike_no" id="bike_no" class="form-control" placeholder="Bike plate" value="{{ request('bike_no') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="from_date">From Date</label>
                    <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="to_date">To Date</label>
                    <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
                </div>
                <div class="form-group col-md-12">
                    <label for="card_limit_daily">Card Limit ( Daily )</label>
                    <select class="form-control" id="card_limit_daily" name="card_limit_daily">
                        <option value="" {{ request('card_limit_daily') ? '' : 'selected' }}>Select</option>
                        <option value="over_limit" {{ request('card_limit_daily') === 'over_limit' ? 'selected' : '' }}>Over limit</option>
                        <option value="under_limit" {{ request('card_limit_daily') === 'under_limit' ? 'selected' : '' }}>Under limit</option>
                    </select>
                </div>
                <div class="col-md-12 form-group text-center">
                    <button type="submit" class="btn btn-primary pull-right mt-3"><i class="fa fa-filter mx-2"></i> Filter Data</button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- Filter Overlay -->
<div id="filterOverlay" class="filter-overlay"></div>

<div class="content mt-3">
    @include('flash::message')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <div class="card-search">
                <input type="text" id="quickSearch" name="quick_search" class="form-control" placeholder="Quick Search..." value="{{ request('quick_search') }}">
            </div>
            <button class="btn btn-primary openFilterSidebar"> <i class="fa fa-search"></i> Filter</button>
        </div>
        <div class="card-body table-responsive px-2 py-0" id="table-data">
            @include('fuel_data.table')
        </div>
    </div>
</div>
</div>
@endsection

@section('page-script')

@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Fuel Transaction',
    'confirmText' => 'This will submit a delete request or move the transaction to the Recycle Bin.',
    'fallbackMessage' => 'Fuel transaction moved to Recycle Bin.',
])
<script type="text/javascript" data-fuel-page-script>
$(document).ready(function () {

    $('#rider_id').select2({
        dropdownParent: $('#searchTopbody'),
        placeholder: "Filter By Rider",
        allowClear: true
    });
    $('#card_limit_daily').select2({
        dropdownParent: $('#searchTopbody'),
        placeholder: "Filter By daily limit",
        allowClear: true
    });
});
</script>
<script src="{{ asset('js/fuel-list-ajax.js') }}?v={{ @filemtime(public_path('js/fuel-list-ajax.js')) ?: time() }}" data-fuel-page-script></script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>
@endsection