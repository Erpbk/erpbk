@extends('layouts.app')

@section('title','Fuel Companies')
@php
    $stats = $stats ?? [
        'total' => 0,
        'active' => 0,
        'inactive' => 0,
    ];
@endphp
@push('third_party_stylesheets')
@include('fuel_cards.partials.module_styles')
@endpush
@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list" id="fuelCompaniesList" data-list-filter-ajax data-index-url="{{ route('fuelCompanies.index') }}">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @include('fuel_cards.partials.list_actions')
        @include('fuel_cards.partials.nav_tabs')
      </div>
      @include('fuel_cards.partials.list_toolbar_right', [
          'searchPlaceholder' => 'Search name, email, contact...',
          'filterLabel' => 'Filter Companies',
      ])
    </div>

    <div class="nb-wave-banner" id="fuelCompaniesStats" aria-label="Fuel company stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-building"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Fuel Companies</h2>
          <p class="nb-wave-banner__sub">Company accounts, contacts and status</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <div class="nb-wave-banner__stat" title="Total companies">
          <div class="nb-wave-banner__stat-value" id="total_companies">{{ $stats['total'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Total Companies</div>
        </div>
        <div class="nb-wave-banner__stat is-success" title="Active">
          <div class="nb-wave-banner__stat-value" id="active_companies">{{ $stats['active'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Active</div>
        </div>
        <div class="nb-wave-banner__stat is-danger" title="Inactive">
          <div class="nb-wave-banner__stat-value" id="inactive_companies">{{ $stats['inactive'] ?? 0 }}</div>
          <div class="nb-wave-banner__stat-label">Inactive</div>
        </div>
      </div>
    </div>

    <div class="rl-tbox" id="tbox">
      @include('fuel_companies.table', ['data' => $data])
    </div>

    <div id="rlPagerWrap">
      @if(method_exists($data, 'links'))
        @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'companies'])
      @endif
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the companies list</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('fuelCompanies.index') }}" method="GET" data-rfp-skip-lock="1">
      <input type="hidden" name="quick_search" value="{{ request('quick_search') }}">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Company</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="name">Name</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ request('name') }}" placeholder="Filter by name">
              </div>
              <div class="rider-info-field">
                <label for="email">Email</label>
                <input type="text" name="email" id="email" class="form-control" value="{{ request('email') }}" placeholder="Filter by email">
              </div>
              <div class="rider-info-field">
                <label for="status">Status</label>
                <select class="form-control form-select" id="status" name="status">
                    <option value="">All</option>
                    <option value="1" {{ request('status') == 1 ? 'selected' : '' }}>Active</option>
                    <option value="2" {{ request('status') == 2 ? 'selected' : '' }}>Inactive</option>
                </select>
              </div>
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
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ route('fuelCompanies.index') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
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
    'entityName' => 'Fuel Company',
    'confirmText' => 'This will submit a delete request or move the fuel company to the Recycle Bin.',
])
<script type="text/javascript" data-fuel-page-script>
    $(document).ready(function() {
        $('#status').select2({
            dropdownParent: $(document.body),
            placeholder: "Status",
            allowClear: true,
            width: '100%'
        });
        @if(auth()->user()->hasMultiplebranches())
        $('#branch_id').select2({
            dropdownParent: $(document.body),
            placeholder: "Branch",
            allowClear: true,
            width: '100%'
        });
        @endif
    });
</script>
<script src="{{ asset('js/fuel-list-ajax.js') }}?v={{ @filemtime(public_path('js/fuel-list-ajax.js')) ?: time() }}" data-fuel-page-script></script>
<script src="{{ asset('js/fuel-content-nav.js') }}?v={{ @filemtime(public_path('js/fuel-content-nav.js')) ?: time() }}"></script>
@endsection
