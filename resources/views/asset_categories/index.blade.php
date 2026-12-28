@extends('layouts.app', ['hideModuleTopBarSlider' => false])

@section('title', 'Asset Categories')

@php
  $assetsIndexUrl = route('fixed-assets.index');
  $categoriesIndexUrl = route('asset-categories.index');
  $categoryCreateUrl = route('asset-categories.create');
  $categories = $categories ?? collect();
  $totalCount = $categories->count();
  $activeCount = $categories->where('is_active', true)->count();
  $inactiveCount = max(0, $totalCount - $activeCount);
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .asset-cats-demo.module-list .rl-wrap { gap: 12px; }
  .asset-cats-demo .nb-wave-stack > .docs-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .asset-cats-demo .docs-panel { padding: 0; }
  .asset-cats-demo .docs-table-wrap {
    max-height: calc(100vh - 280px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .asset-cats-demo .nb-wave-banner__stat { cursor: default; text-decoration: none; color: inherit; }
  .asset-cats-demo .docs-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .asset-cats-demo .docs-actions .rl-btn {
    min-height: 32px;
    padding: 5px 10px;
    font-size: 12px;
  }
  .asset-cats-demo .docs-table {
    width: 100%;
    border-collapse: collapse;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .asset-cats-demo .docs-table thead th {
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
  .asset-cats-demo .docs-table tbody td {
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
    color: #0f172a;
  }
  .asset-cats-demo .docs-table tbody tr:hover { background: #f8fafc; }
  .asset-cats-demo .docs-name b { display: block; font-weight: 700; }
  .asset-cats-demo .docs-name small { color: #64748b; font-weight: 500; }
  .asset-cats-demo .docs-st {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
  }
  .asset-cats-demo .docs-st::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
  }
  .asset-cats-demo .docs-st.is-ok { color: #15803d; }
  .asset-cats-demo .docs-st.is-ok::before { background: #22c55e; }
  .asset-cats-demo .docs-st.is-waiting { color: #64748b; }
  .asset-cats-demo .docs-st.is-waiting::before { background: #94a3b8; }
  .asset-cats-demo .docs-empty {
    text-align: center;
    padding: 36px 16px;
    color: #64748b;
  }
</style>
@endpush

@section('content')
<div class="module-list docs-demo asset-cats-demo" id="assetCategoriesList">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ $assetsIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M19 12H5M12 19l-7-7 7-7" />
          </svg>
          Back to Assets
        </a>
        @can('assets_create')
        <a class="rl-btn show-modal"
          href="javascript:void(0);"
          data-size="lg"
          data-title="Add Asset Category"
          data-action="{{ $categoryCreateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 5v14M5 12h14" />
          </svg>
          New Category
        </a>
        @endcan
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Asset categories summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-category"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Asset Categories</h2>
            <p class="nb-wave-banner__sub">Depreciation defaults and COA account mapping</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info" title="Total categories">
            <div class="nb-wave-banner__stat-value">{{ number_format($totalCount) }}</div>
            <div class="nb-wave-banner__stat-label">Total</div>
          </div>
          <div class="nb-wave-banner__stat is-success" title="Active categories">
            <div class="nb-wave-banner__stat-value">{{ number_format($activeCount) }}</div>
            <div class="nb-wave-banner__stat-label">Active</div>
          </div>
          <div class="nb-wave-banner__stat is-info" title="Inactive categories">
            <div class="nb-wave-banner__stat-value">{{ number_format($inactiveCount) }}</div>
            <div class="nb-wave-banner__stat-label">Inactive</div>
          </div>
        </div>
      </div>

      <div class="docs-panel">
        <div class="docs-table-wrap table-responsive rl-tbox" id="table-data">
          @include('asset_categories.table', ['categories' => $categories])
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDelete(url) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This category will be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = url;
    });
}
</script>
@endsection
