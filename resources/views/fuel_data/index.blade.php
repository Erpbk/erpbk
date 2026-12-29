@extends('layouts.app')

@section('title','Fuel Data')
@php
    $stats = $stats ?? [
        'total' => method_exists($data, 'total') ? $data->total() : (is_countable($data) ? count($data) : 0),
    ];
@endphp
@push('third_party_stylesheets')
@include('fuel_cards.partials.module_styles')
@endpush
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list" id="fuelTransactionsList" data-list-filter-ajax data-index-url="{{ route('fuel_data.index') }}">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @include('fuel_cards.partials.list_actions')
        @include('fuel_cards.partials.nav_tabs')
      </div>
      @include('fuel_cards.partials.list_toolbar_right', [
          'searchPlaceholder' => 'Search transaction, card, bike, rider...',
          'filterLabel' => 'Filter Transactions',
      ])
    </div>

    <div class="nb-wave-banner" id="fuelTransactionsStats" aria-label="Fuel transaction stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-gas-station"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Transactions</h2>
          <p class="nb-wave-banner__sub">Fuel fills, cards, riders and billing months</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <div class="nb-wave-banner__stat is-info" title="Total transactions">
          <div class="nb-wave-banner__stat-value" id="total_transactions">{{ number_format((int) ($stats['total'] ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Transactions</div>
        </div>
      </div>
    </div>

    <div class="rl-tbox" id="tbox">
      @include('fuel_data.table')
    </div>

    <div id="rlPagerWrap">
      @if(method_exists($data, 'links'))
        @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'transactions'])
      @endif
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the transactions list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('fuel_data.index') }}" method="GET" data-rfp-skip-lock="1">
      <input type="hidden" name="quick_search" value="{{ request('quick_search') }}">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Transaction</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="rider_id">Rider</label>
                <select class="form-control form-select" id="rider_id" name="rider_id">
                    @php
                    $riders = \App\Models\Riders::all();
                    @endphp
                    <option value="">All Riders</option>
                    @foreach($riders as $rider)
                    <option value="{{ $rider->id }}" {{ request('rider_id') == $rider->id ? 'selected' : '' }}>{{ $rider->rider_id .'-'. $rider->name }}</option>
                    @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="billing_month">Billing Month</label>
                <input type="month" name="billing_month" id="billing_month" class="form-control" value="{{ request('billing_month') }}">
              </div>
              <div class="rider-info-field">
                <label for="trans_no">Transaction Number</label>
                <input type="text" name="trans_no" id="trans_no" class="form-control" placeholder="Transaction #" value="{{ request('trans_no') }}">
              </div>
              <div class="rider-info-field">
                <label for="card_no">Card No</label>
                <input type="text" name="card_no" id="card_no" class="form-control" placeholder="Card number" value="{{ request('card_no') }}">
              </div>
              <div class="rider-info-field">
                <label for="bike_no">Bike No</label>
                <input type="text" name="bike_no" id="bike_no" class="form-control" placeholder="Bike plate" value="{{ request('bike_no') }}">
              </div>
              <div class="rider-info-field">
                <label for="from_date">From Date</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="card_limit_daily">Card Limit ( Daily )</label>
                <select class="form-control form-select" id="card_limit_daily" name="card_limit_daily">
                    <option value="" {{ request('card_limit_daily') ? '' : 'selected' }}>All</option>
                    <option value="over_limit" {{ request('card_limit_daily') === 'over_limit' ? 'selected' : '' }}>Over limit</option>
                    <option value="under_limit" {{ request('card_limit_daily') === 'under_limit' ? 'selected' : '' }}>Under limit</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ route('fuel_data.index') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-search"></i>Search
        </button>
      </div>
    </form>
  </div>
</div>
<div class="rl-toast" id="rlToast" hidden></div>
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
        dropdownParent: $(document.body),
        placeholder: "Filter By Rider",
        allowClear: true,
        width: '100%'
    });
    $('#card_limit_daily').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By daily limit",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script src="{{ asset('js/fuel-list-ajax.js') }}?v={{ @filemtime(public_path('js/fuel-list-ajax.js')) ?: time() }}" data-fuel-page-script></script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>
@endsection
