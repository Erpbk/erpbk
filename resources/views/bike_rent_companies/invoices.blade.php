@extends('bike_rent_companies.view')
@section('page_content')
@can('bike_on_rent_invoices_view')
@php
    $invoiceRows = \App\Models\LeasingCompanyBillingInvoice::query()->where('customer_id', $customer->id)->get(['status']);
    $invoiceCount = $invoiceRows->count();
    $paidCount = $invoiceRows->filter(fn ($invoice) => $invoice->status == 'paid' || (int) $invoice->status === 1)->count();
    $unpaidCount = max(0, $invoiceCount - $paidCount);
@endphp
<div class="card rider-mcard mb-4" id="customer-invoices-card">
    <div class="rider-mhdr">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-file-invoice"></i></div>
        <div class="rider-htt">
            <b>Invoices</b>
            <span>Billing invoices for this customer</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#3B82F6"><b>{{ $invoiceCount }}</b><em>Invoices</em></span>
            <span class="rider-stat" style="--c:#16A34A"><b>{{ $paidCount }}</b><em>Paid</em></span>
            <span class="rider-stat" style="--c:#DC2626"><b>{{ $unpaidCount }}</b><em>Unpaid</em></span>
        </div>
    </div>
    <div class="rider-mbar">
        <div class="rider-docs-search">
            <input type="text" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
        </div>
        <div class="rider-acts">
            <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-invoices-card" data-print-title="Customer Invoices">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-invoices-card" data-print-title="Customer Invoices">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
            @can('bike_on_rent_invoices_create')
            <button class="rider-btn show-modal" href="javascript:void(0);" data-size="xl" data-title="Add New Invoice" data-action="{{ route('customer_invoices.create') }}?customer_id={{ $customer->id }}">
                <i class="ti ti-plus"></i>Add New
            </button>
            @endcan
        </div>
    </div>
    <div class="rider-mbody">
        <div class="rider-tw table-responsive">
            @include('customer_invoices.table')
        </div>
    </div>
</div>
@else
<div class="text-center mt-5">
    <h3>You do not have permission to view Invoices.</h3>
</div>
@endcan
@endsection
