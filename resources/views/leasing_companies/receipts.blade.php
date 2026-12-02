@extends('leasing_companies.view')
<style>
    .table-responsive {
        max-height: calc(100vh + 350px);
    }
</style>
@section('page_content')
    <div class="content">
        @include('flash::message')
        <div class="clearfix"></div>
        @can('leasing_companies_payments_view')
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <div class="card-search">
                    <input type="text" id="quickSearch" name="quick_search" class="form-control" placeholder="Quick Search..." value="{{ request('quick_search') }}">
                </div>
                @can('leasing_companies_payments_create')
                    <button class="btn btn-primary btn-sm show-modal" href="javascript:void(0);" data-size="xl" data-title="Add New Receipt" data-action="{{ route('receipts.create') }}?leasing_company_id={{ $leasingCompany->id }}">Add New</button>
                @endcan
            </div>
            <div class="module-list">
                <div class="table-responsive rl-tbox" id="table-data">
                    @include('receipts.table')
                </div>
            </div>
        </div>
        @else
            <div class="text-center mt-5">
                <h3>You do not have permission to view Receipts.</h3> 
            </div>
        @endcan
    </div>
@endsection
