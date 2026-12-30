@extends('bike_rent_companies.view')
@section('page_content')
@canany(['bike_on_rent_maintenance_view', 'garages_maintenance_view'])
@php
    $maintenanceCount = method_exists($maintenances, 'total') ? $maintenances->total() : $maintenances->count();
@endphp
<div class="card rider-mcard mb-4" id="customer-maintenances-card">
    <div class="rider-mhdr">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-tool"></i></div>
        <div class="rider-htt">
            <b>Maintenances</b>
            <span>Service records for this customer</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#3B82F6"><b>{{ $maintenanceCount }}</b><em>Records</em></span>
        </div>
    </div>
    <div class="rider-mbar">
        <div class="rider-docs-search">
            <input type="text" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
        </div>
        <div class="rider-acts">
            <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-maintenances-card" data-print-title="Customer Maintenances">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-maintenances-card" data-print-title="Customer Maintenances">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
            @canany(['bike_on_rent_maintenance_create', 'garages_maintenance_create'])
            <button class="rider-btn show-modal" href="javascript:void(0);" data-size="xl" data-title="Add Maintenance" data-action="{{ route('bikeMaintenance.create') }}">
                <i class="ti ti-plus"></i>Add New
            </button>
            @endcanany
        </div>
    </div>
    <div class="rider-mbody">
        <div class="rider-tw table-responsive" id="table-data">
            @include('bike-maintenance.table')
        </div>
    </div>
</div>
@else
<div class="text-center mt-5">
    <h3>You do not have permission to view Maintenances.</h3>
</div>
@endcanany
@endsection
