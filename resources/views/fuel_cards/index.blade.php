@extends('layouts.app')

@section('title','Fuel Cards')
@php
    $stats = $stats ?? [
        'total' => 0,
        'active' => 0,
        'in_office' => 0,
        'deactivated' => 0,
        'lost' => 0,
        'absconded' => 0,
        'no_vehicle' => 0,
        'vehicle_changed' => 0,
    ];
    $statBaseQuery = request()->except(['page']);
    $currentOther = strtolower((string) request('other', ''));
    $abscondedActive = $currentOther === 'absconded';
    $noVehicleActive = $currentOther === 'no_vehicle';
    $vehicleChangedActive = in_array($currentOther, ['vehicle_changed', 'vehicle-changed'], true);
    $fuelStatUrl = function (array $overrides) use ($statBaseQuery) {
        $params = array_merge($statBaseQuery, $overrides);
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                unset($params[$key]);
            }
        }
        return route('fuelCards.index', $params);
    };
@endphp
@push('third_party_stylesheets')
@include('fuel_cards.partials.module_styles')
<style>
   @keyframes fc-clickme-pulse {
      0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.55); }
      70% { transform: scale(1.05); box-shadow: 0 0 0 8px rgba(220, 38, 38, 0); }
      100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
   }
   .fc-clickme {
      animation: fc-clickme-pulse 1.2s infinite;
      font-size: 11px;
      padding: 2px 8px;
      line-height: 1.4;
   }
   .fc-assigned-to {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 4px 6px;
   }
   .module-list a.nb-wave-banner__stat { text-decoration: none; color: inherit; }
</style>
@endpush
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list" id="fuelCardsList" data-list-filter-ajax data-index-url="{{ route('fuelCards.index') }}">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @include('fuel_cards.partials.list_actions')
        @include('fuel_cards.partials.nav_tabs')
      </div>
      @include('fuel_cards.partials.list_toolbar_right', [
          'searchPlaceholder' => 'Search card no, rider ID, name, plate...',
          'filterLabel' => 'Filter Cards',
      ])
    </div>

    <div class="nb-wave-banner" id="fuelCardsStats" aria-label="Fuel card stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-gas-station"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Fuel Cards</h2>
          <p class="nb-wave-banner__sub">Assigned cards, status and vehicle matching</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <div class="nb-wave-banner__stat" title="Total cards">
          <div class="nb-wave-banner__stat-value" id="total_orders">{{ $stats['total'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Total Cards</div>
        </div>
        <div class="nb-wave-banner__stat is-success" title="Active">
          <div class="nb-wave-banner__stat-value" id="avg_ontime">{{ $stats['active'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Active</div>
        </div>
        <div class="nb-wave-banner__stat is-info" title="In Office">
          <div class="nb-wave-banner__stat-value" id="total_in_office">{{ $stats['in_office'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">In Office</div>
        </div>
        <div class="nb-wave-banner__stat is-danger" title="Deactivated">
          <div class="nb-wave-banner__stat-value" id="total_rejected">{{ $stats['deactivated'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Deactivated</div>
        </div>
        <div class="nb-wave-banner__stat is-warning" title="Lost">
          <div class="nb-wave-banner__stat-value" id="total_lost">{{ $stats['lost'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Lost</div>
        </div>
        <a href="{{ $fuelStatUrl(['other' => $abscondedActive ? null : 'absconded']) }}" class="nb-wave-banner__stat{{ $abscondedActive ? ' is-active' : '' }}" data-other="absconded" data-filter-title="Show cards assigned to absconded riders" data-clear-title="Clear Absconded filter" title="{{ $abscondedActive ? 'Clear Absconded filter' : 'Show cards assigned to absconded riders' }}">
          <div class="nb-wave-banner__stat-value" id="total_absconded">{{ $stats['absconded'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Absconded</div>
        </a>
        <a href="{{ $fuelStatUrl(['other' => $noVehicleActive ? null : 'no_vehicle']) }}" class="nb-wave-banner__stat{{ $noVehicleActive ? ' is-active' : '' }}" data-other="no_vehicle" data-filter-title="Show cards whose rider has no vehicle" data-clear-title="Clear No Vehicle filter" title="{{ $noVehicleActive ? 'Clear No Vehicle filter' : 'Show cards whose rider has no vehicle' }}">
          <div class="nb-wave-banner__stat-value" id="total_no_vehicle">{{ $stats['no_vehicle'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">No Vehicle</div>
        </a>
        <a href="{{ $fuelStatUrl(['other' => $vehicleChangedActive ? null : 'vehicle_changed']) }}" class="nb-wave-banner__stat{{ $vehicleChangedActive ? ' is-active' : '' }}" data-other="vehicle_changed" data-filter-title="Show cards whose rider vehicle changed" data-clear-title="Clear Vehicle Changed filter" title="{{ $vehicleChangedActive ? 'Clear Vehicle Changed filter' : 'Show cards whose rider vehicle changed' }}">
          <div class="nb-wave-banner__stat-value" id="total_vehicle_changed">{{ $stats['vehicle_changed'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Vehicle Changed</div>
        </a>
      </div>
    </div>

    <div class="rl-tbox" id="tbox">
      @include('fuel_cards.table', ['data' => $data])
    </div>

    <div id="rlPagerWrap">
      @if(method_exists($data, 'links'))
        @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'cards'])
      @endif
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the cards list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('fuelCards.index') }}" method="GET" data-rfp-skip-lock="1">
      <input type="hidden" name="quick_search" value="{{ request('quick_search') }}">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Card</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              @if(auth()->user()->hasMultiplebranches())
              <div class="rider-info-field">
                <label for="branch_id">Branch</label>
                <select class="form-control form-select" id="branch_id" name="branch_id">
                    @foreach(auth()->user()->branchDropdown() as $id => $name)
                    <option value="{{ $id }}" {{ request('branch_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
              </div>
              @endif
              <div class="rider-info-field">
                <label for="card_number">Card Number</label>
                <input type="text" name="card_number" id="card_number" class="form-control" placeholder="Filter by card number" value="{{ request('card_number') }}">
              </div>
              <div class="rider-info-field">
                <label for="user">User</label>
                <select name="assigned_to" class="form-control form-select" id="user">
                    <option value="">All Users</option>
                    @foreach(\App\Models\Riders::where('status', 1)->get() as $user)
                    <option value="{{ $user->id }}" {{ (string) request('assigned_to') === (string) $user->id ? 'selected' : '' }}>
                        {{ $user->rider_id.'-'.$user->name }}
                    </option>
                    @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="status">Status</label>
                <select class="form-control form-select" id="status" name="status">
                    <option value="" {{ request('status') ? '' : 'selected' }}>All Statuses</option>
                    <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="In Office" {{ request('status') === 'In Office' ? 'selected' : '' }}>In Office</option>
                    <option value="Deactivated" {{ request('status') === 'Deactivated' ? 'selected' : '' }}>Deactivated</option>
                    <option value="Lost" {{ request('status') === 'Lost' ? 'selected' : '' }}>Lost</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="other">Other</label>
                <select class="form-control form-select" id="other" name="other">
                    <option value="" {{ request('other') ? '' : 'selected' }}>All</option>
                    <option value="absconded" {{ request('other') === 'absconded' ? 'selected' : '' }}>Absconded</option>
                    <option value="no_vehicle" {{ request('other') === 'no_vehicle' ? 'selected' : '' }}>No Vehicle Assigned</option>
                    <option value="vehicle_changed" {{ in_array(request('other'), ['vehicle_changed', 'vehicle-changed'], true) ? 'selected' : '' }}>Vehicle Changed</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="card_limit_monthly">Card Limit ( Monthly )</label>
                <select class="form-control form-select" id="card_limit_monthly" name="card_limit_monthly">
                    <option value="" {{ request('card_limit_monthly') ? '' : 'selected' }}>All</option>
                    <option value="over_limit" {{ request('card_limit_monthly') === 'over_limit' ? 'selected' : '' }}>Over limit</option>
                    <option value="under_limit" {{ request('card_limit_monthly') === 'under_limit' ? 'selected' : '' }}>Under limit</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ route('fuelCards.index') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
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
<script type="text/javascript" data-fuel-page-script>
$(document).ready(function () {
    $('#user').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By Assigned User",
        allowClear: true,
        width: '100%'
    });
    $('#status').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By status",
        allowClear: true,
        width: '100%'
    });
    $('#branch_id').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By Branch",
        allowClear: true,
        width: '100%'
    });
    $('#other').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By other",
        allowClear: true,
        width: '100%'
    });
    $('#card_limit_monthly').select2({
        dropdownParent: $(document.body),
        placeholder: "Filter By monthly limit",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script src="{{ asset('js/fuel-list-ajax.js') }}?v={{ @filemtime(public_path('js/fuel-list-ajax.js')) ?: time() }}" data-fuel-page-script></script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>

@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Fuel Card',
    'confirmText' => 'This will submit a delete request or move the card to the Recycle Bin.',
])
@endsection
