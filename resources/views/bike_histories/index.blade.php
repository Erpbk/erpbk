@extends('bikes.view')

@section('page_content')
@php
@endphp
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="ti ti-history me-2"></i> History</h5>
        </div>
        <div class="card-body p-0">
            @include('bike_histories.table2', ['bikeHistory' => $bikeHistory])
        </div>
    </div>
@endsection
