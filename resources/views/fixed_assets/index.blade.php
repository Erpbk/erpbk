@extends('layouts.app', ['hideModuleTopBarSlider' => false])

@section('title', 'Fixed Assets')

@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $assetsIndexUrl = route('fixed-assets.index');
  $assetsCreateUrl = route('fixed-assets.create');
  $categoryCreateUrl = route('asset-categories.create');
  $categoriesIndexUrl = route('asset-categories.index');
  $stats = $stats ?? ['total' => 0, 'active' => 0, 'fully_depreciated' => 0];
  $filters = [
    'name' => request('name', ''),
    'asset_category_id' => request('asset_category_id', ''),
    'status' => request('status', ''),
    'quick_search' => request('quick_search', ''),
  ];
  $activeFilterUrl = route('fixed-assets.index', array_filter([
    'name' => $filters['name'] ?: null,
    'asset_category_id' => $filters['asset_category_id'] ?: null,
    'quick_search' => $filters['quick_search'] ?: null,
    'status' => 'active',
  ]));
  $fullyDepFilterUrl = route('fixed-assets.index', array_filter([
    'name' => $filters['name'] ?: null,
    'asset_category_id' => $filters['asset_category_id'] ?: null,
    'quick_search' => $filters['quick_search'] ?: null,
    'status' => 'fully_depreciated',
  ]));
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .assets-demo.module-list .rl-wrap { gap: 12px; }
  .assets-demo .nb-wave-stack > .docs-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .assets-demo .docs-panel { padding: 0; }
  .assets-demo .docs-table-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .assets-demo .nb-wave-banner__stat { cursor: pointer; text-decoration: none; color: inherit; }
  .assets-demo .nb-wave-banner__stat.is-static { cursor: default; }
  .assets-demo #rlPagerWrap { margin-top: 0; padding: 0 4px 4px; }
  .assets-demo .rl-pager-left {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 8px !important;
  }
  .assets-demo .rl-per-page {
    width: auto !important;
    max-width: 88px !important;
    flex: 0 0 auto !important;
  }
  .assets-demo .docs-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .assets-demo .docs-actions .rl-btn {
    min-height: 32px;
    padding: 5px 10px;
    font-size: 12px;
  }
  .assets-demo .docs-table {
    width: 100%;
    border-collapse: collapse;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .assets-demo .docs-table thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    background: #eef4ff;
    color: #1e3a8a;
    font-size: 11px;
    letter-spacing: .04em;
    text-transform: uppercase;
    padding: 12px 14px;
    border-bottom: 1px solid #dbe4f3;
    white-space: nowrap;
  }
  .assets-demo .docs-table tbody td {
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
    color: #0f172a;
  }
  .assets-demo .docs-table tbody tr:hover { background: #f8fafc; }
  .assets-demo .docs-name b { display: block; font-weight: 700; }
  .assets-demo .docs-name small { color: #64748b; font-weight: 500; }
  .assets-demo .asset-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12.5px;
    font-weight: 600;
    color: #be123c;
  }
  .assets-demo .asset-mod {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #475569;
    font-size: 12px;
    font-weight: 600;
  }
  .assets-demo .docs-st {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
  }
  .assets-demo .docs-st::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
  }
  .assets-demo .docs-st.is-ok { color: #15803d; }
  .assets-demo .docs-st.is-ok::before { background: #22c55e; }
  .assets-demo .docs-st.is-waiting { color: #b45309; }
  .assets-demo .docs-st.is-waiting::before { background: #f59e0b; }
  .assets-demo .docs-st.is-info { color: #1d4ed8; }
  .assets-demo .docs-st.is-info::before { background: #3b82f6; }
  .assets-demo .docs-st.is-muted { color: #64748b; }
  .assets-demo .docs-st.is-muted::before { background: #94a3b8; }
  .assets-demo .docs-empty {
    text-align: center;
    padding: 36px 16px;
    color: #64748b;
  }
  .assets-demo .docs-num {
    font-variant-numeric: tabular-nums;
    font-weight: 600;
    white-space: nowrap;
  }
</style>
@endpush

@section('content')
<div class="module-list docs-demo assets-demo" id="assetsList">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @can('assets_create')
        <a class="rl-btn show-modal"
          href="javascript:void(0);"
          data-size="xl"
          data-title="Add Fixed Asset"
          data-action="{{ $assetsCreateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 5v14M5 12h14" />
          </svg>
          New Asset
        </a>
        <a class="rl-btn show-modal"
          href="javascript:void(0);"
          data-size="lg"
          data-title="Add Asset Category"
          data-action="{{ $categoryCreateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
          </svg>
          New Category
        </a>
        @endcan
        @can('assets_view')
        <a class="rl-btn" href="{{ $categoriesIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
          </svg>
          Categories
        </a>
        @endcan
        <a class="rl-btn" href="{{ $assetsIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
          </svg>
          All Assets
        </a>
      </div>
      <div class="rl-tb-right">
        <input
          class="rl-search"
          id="assetQuickSearch"
          type="search"
          placeholder="Quick Search..."
          aria-label="Quick search assets"
          autocomplete="off"
          value="{{ $filters['quick_search'] }}"
        >
        <button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
        </button>
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Fixed assets summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-building-warehouse"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Fixed Assets</h2>
            <p class="nb-wave-banner__sub">Register assets, categories, and depreciation</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info is-static" title="Total assets">
            <div class="nb-wave-banner__stat-value">{{ number_format($stats['total'] ?? 0) }}</div>
            <div class="nb-wave-banner__stat-label">Total</div>
          </div>
          <a class="nb-wave-banner__stat is-success is-clickable" href="{{ $activeFilterUrl }}" title="Active assets">
            <div class="nb-wave-banner__stat-value">{{ number_format($stats['active'] ?? 0) }}</div>
            <div class="nb-wave-banner__stat-label">Active</div>
          </a>
          <a class="nb-wave-banner__stat is-danger is-clickable" href="{{ $fullyDepFilterUrl }}" title="Fully depreciated assets">
            <div class="nb-wave-banner__stat-value">{{ number_format($stats['fully_depreciated'] ?? 0) }}</div>
            <div class="nb-wave-banner__stat-label">Fully Depreciated</div>
          </a>
        </div>
      </div>

      <div class="docs-panel">
        <div class="docs-table-wrap table-responsive rl-tbox" id="table-data">
          @include('fixed_assets.table', ['data' => $data])
        </div>
      </div>
    </div>

    <div id="rlPagerWrap">
      @include('pagination', [
        'paginator' => $data,
        'entityLabel' => 'assets',
        'perPageOptions' => [10, 25, 50, 100, 'all'],
      ])
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar" style="z-index: 1111;">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow fixed assets</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ $assetsIndexUrl }}" method="GET">
      @if($filters['quick_search'] !== '')
        <input type="hidden" name="quick_search" value="{{ $filters['quick_search'] }}">
      @endif
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Filters</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="filter_asset_name">Asset Name</label>
                <input type="text" name="name" id="filter_asset_name" class="form-control" value="{{ $filters['name'] }}" placeholder="Filter by name">
              </div>
              <div class="rider-info-field">
                <label for="filter_asset_category_id">Category</label>
                <select name="asset_category_id" id="filter_asset_category_id" class="form-control form-select">
                  <option value="">All categories</option>
                  @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['asset_category_id'] == $category->id)>{{ $category->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="filter_asset_status">Status</label>
                <select name="status" id="filter_asset_status" class="form-control form-select">
                  <option value="">All</option>
                  <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                  <option value="active" @selected($filters['status'] === 'active')>Active</option>
                  <option value="fully_depreciated" @selected($filters['status'] === 'fully_depreciated')>Fully Depreciated</option>
                  <option value="disposed" @selected($filters['status'] === 'disposed')>Disposed</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ $assetsIndexUrl }}" class="rider-btn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-filter"></i>Apply
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('third_party_scripts')
<script src="{{ asset('js/fixed_asset_form.js') }}?v={{ @filemtime(public_path('js/fixed_asset_form.js')) ?: time() }}"></script>
@endpush

@section('page-script')
@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Fixed Asset',
    'confirmText' => 'This will submit a delete request or move the asset to the Recycle Bin.',
    'method' => 'GET',
])
<script>
  (function () {
    var searchTimer = null;
    var input = document.getElementById('assetQuickSearch');
    if (!input) return;
    function goSearch() {
      var url = new URL(window.location.href);
      var q = (input.value || '').trim();
      if (q) url.searchParams.set('quick_search', q);
      else url.searchParams.delete('quick_search');
      url.searchParams.delete('page');
      window.location.href = url.toString();
    }
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(searchTimer);
        goSearch();
      }
    });
    input.addEventListener('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(goSearch, 450);
    });
  })();
</script>
@endsection
