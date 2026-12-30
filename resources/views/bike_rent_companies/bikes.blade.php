@extends('bike_rent_companies.view')
@section('page_content')
@canany(['bike_on_rent_customers_view', 'garages_customers_view'])
@php
    $vehicleCount = method_exists($bikes, 'total') ? $bikes->total() : $bikes->count();
    $activeCount = 0;
    $returnedCount = 0;
    foreach ($bikes as $bike) {
        if ($bike->history->first()?->return_date) {
            $returnedCount++;
        } else {
            $activeCount++;
        }
    }
@endphp
<div class="card rider-mcard mb-4" id="customer-vehicles-card">
    <div class="rider-mhdr">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-motorbike"></i></div>
        <div class="rider-htt">
            <b>Vehicles</b>
            <span>Bikes assigned to this customer</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#3B82F6"><b>{{ $vehicleCount }}</b><em>Vehicles</em></span>
            <span class="rider-stat" style="--c:#16A34A"><b>{{ $activeCount }}</b><em>Active</em></span>
            <span class="rider-stat" style="--c:#DC2626"><b>{{ $returnedCount }}</b><em>Returned</em></span>
        </div>
    </div>
    <div class="rider-mbar">
        <div class="rider-docs-search">
            <input type="text" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
        </div>
        <div class="rider-acts">
            <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-vehicles-card" data-print-title="Customer Vehicles">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-vehicles-card" data-print-title="Customer Vehicles">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
        </div>
    </div>
    <div class="rider-mbody">
        <div class="rider-tw table-responsive" id="table-data">
            <table class="table table-hover align-middle mb-0" id="dataTableBuilder">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Plate</th>
                        <th>Emirates</th>
                        <th>Company</th>
                        <th>Model Type</th>
                        <th>Chassis</th>
                        <th>Engine</th>
                        <th>Assign</th>
                        <th>Return</th>
                        <th>Status</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bikes as $bike)
                    @php $history = $bike->history->first(); @endphp
                    <tr class="text-center">
                        <td>{{ $bike->bike_code ?? '-' }}</td>
                        <td>{{ $bike->plate }}</td>
                        <td>{{ $bike->emirates ?? '-' }}</td>
                        <td>{{ $bike->leasingCompany?->name ?? '-' }}</td>
                        <td>{{ $bike->model_type ?? '-' }}</td>
                        <td>{{ $bike->chassis_number ?? '-' }}</td>
                        <td>{{ $bike->engine ?? '-' }}</td>
                        <td>{{ $history?->note_date?->format('M d Y') ?? '-' }}</td>
                        <td>{{ $history?->return_date?->format('M d Y') ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $history?->return_date ? 'bg-label-danger' : 'bg-label-success' }}">
                                {{ $history?->return_date ? 'Returned' : 'Active' }}
                            </span>
                        </td>
                        <td>{{ $bike->expiry_date ? \Carbon\Carbon::parse($bike->expiry_date)->format('d-m-Y') : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="text-center py-4 text-muted">No vehicles found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            @if(method_exists($bikes, 'links'))
                {!! $bikes->links('components.global-pagination') !!}
            @endif
        </div>
    </div>
</div>
@else
<div class="text-center mt-5">
    <h3>You do not have permission to view Bikes.</h3>
</div>
@endcanany
@endsection
