@extends('bike_rent_companies.view')
@section('page_content')
@canany(['bike_on_rent_payments_view', 'garages_payments_view'])
@php
    $receiptCount = method_exists($data, 'total') ? $data->total() : $data->count();
@endphp
<div class="card rider-mcard mb-4" id="customer-receipts-card">
    <div class="rider-mhdr">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-receipt"></i></div>
        <div class="rider-htt">
            <b>Receipts</b>
            <span>Payments received from this customer</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#3B82F6"><b>{{ $receiptCount }}</b><em>Receipts</em></span>
        </div>
    </div>
    <div class="rider-mbar">
        <div class="rider-docs-search">
            <input type="text" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
        </div>
        <div class="rider-acts">
            <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-receipts-card" data-print-title="Customer Receipts">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-receipts-card" data-print-title="Customer Receipts">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
            @canany(['bike_on_rent_payments_create', 'garages_payments_create'])
            <button class="rider-btn show-modal" href="javascript:void(0);" data-size="xl" data-title="Add New Receipt" data-action="{{ route('receipts.create') }}?customer_id={{ $customer->id }}">
                <i class="ti ti-plus"></i>Add New
            </button>
            @endcanany
        </div>
    </div>
    <div class="rider-mbody">
        <div class="module-list">
            <div class="rider-tw table-responsive rl-tbox" id="table-data">
                @include('receipts.table')
            </div>
        </div>
    </div>
</div>
@else
<div class="text-center mt-5">
    <h3>You do not have permission to view Receipts.</h3>
</div>
@endcanany
@endsection
