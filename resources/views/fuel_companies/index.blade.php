@extends('layouts.app')

@section('title','Fuel Companies')
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>
<div data-list-filter-ajax data-index-url="{{ route('fuelCompanies.index') }}">

<section class="content-header">
    @include('flash::message')
    @include('fuel_cards.partials.list_toolbar')
</section>

<div id="filterSidebar" class="filter-sidebar" style="z-index: 1111;">
    <div class="filter-header">
        <h5>Filter Fuel Companies</h5>
        <button type="button" class="btn-close" id="closeSidebar"></button>
    </div>
    <div class="filter-body" id="searchTopbody">
        <form id="filterForm" action="{{ route('fuelCompanies.index') }}" method="GET">
            <div class="row">
                <div class="form-group col-md-12">
                    <label for="name">Name</label>
                    <input type="text" name="name" class="form-control" value="{{ request('name') }}" placeholder="Filter by name">
                </div>
                <div class="form-group col-md-12">
                    <label for="email">Email</label>
                    <input type="text" name="email" class="form-control" value="{{ request('email') }}" placeholder="Filter by email">
                </div>
                <div class="form-group col-md-12">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status">
                        <option value="" selected>All</option>
                        <option value="1" {{ request('status') == 1 ? 'selected' : '' }}>Active</option>
                        <option value="2" {{ request('status') == 2 ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                @if(auth()->user()->hasMultiplebranches())
                <div class="form-group col-md-12">
                    <label for="branch_id">Branch</label>
                    <select class="form-control" id="branch_id" name="branch_id">
                        @foreach(auth()->user()->branchDropdown() as $id => $name)
                        <option value="{{ $id }}" {{ request('branch_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-12 form-group text-center">
                    <button type="submit" class="btn btn-primary pull-right mt-3"><i class="fa fa-filter mx-2"></i> Filter Data</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="content">
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header text-end">
            <button class="btn btn-primary openFilterSidebar"><i class="fa fa-search"></i> Filter Companies</button>
        </div>
        <div class="totals-cards">
            <div class="total-card total-blue">
                <div class="label"><i class="fa fa-building"></i> Total Companies</div>
                <div class="value" id="total_companies">{{ $stats['total'] ?? 0 }}</div>
            </div>
            <div class="total-card total-green">
                <div class="label"><i class="fa fa-check-circle"></i> Active</div>
                <div class="value" id="active_companies">{{ $stats['active'] ?? 0 }}</div>
            </div>
            <div class="total-card total-red">
                <div class="label"><i class="fa fa-times-circle"></i> Inactive</div>
                <div class="value" id="inactive_companies">{{ $stats['inactive'] ?? 0 }}</div>
            </div>
        </div>
        <div class="card-body table-responsive px-2 py-0" id="table-data">
            @include('fuel_companies.table', ['data' => $data])
        </div>
    </div>
</div>
</div>
@endsection

@section('page-script')
@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Fuel Company',
    'confirmText' => 'This will submit a delete request or move the fuel company to the Recycle Bin.',
])
<script type="text/javascript" data-fuel-page-script>
    $(document).ready(function() {
        $('#status').select2({
            dropdownParent: $('#searchTopbody'),
            placeholder: "Status",
            allowClear: true
        });
        @if(auth()->user()->hasMultiplebranches())
        $('#branch_id').select2({
            dropdownParent: $('#searchTopbody'),
            placeholder: "Branch",
            allowClear: true
        });
        @endif
    });
</script>
<script src="{{ asset('js/fuel-list-ajax.js') }}?v={{ @filemtime(public_path('js/fuel-list-ajax.js')) ?: time() }}" data-fuel-page-script></script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>
@endsection
