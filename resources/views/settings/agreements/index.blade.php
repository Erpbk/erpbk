@extends($layout ?? 'layouts.app', ['hideModuleTopBarSlider' => false])

@section('title', 'Agreements')

@php
  $companySlug = request()->route('company_slug');
  $__companySlug = $companySlug;
  $filters = $filters ?? ['module' => '', 'name' => '', 'status' => ''];
  $categories = $categories ?? collect();
  $modules = $modules ?? [];
  $agreementsIndexUrl = route('agreements.index', array_filter(['company_slug' => $companySlug]));
  $agreementsCreateUrl = route('agreements.create-agreement', array_filter(['company_slug' => $companySlug]));
  $totalCount = (int) ($totalCount ?? (method_exists($categories, 'total') ? $categories->total() : $categories->count()));
  $activeCount = (int) ($activeCount ?? 0);
  $inactiveCount = (int) ($inactiveCount ?? 0);
  $activeFilterUrl = route('agreements.index', array_filter([
    'company_slug' => $companySlug,
    'module' => $filters['module'] ?? null,
    'name' => $filters['name'] ?? null,
    'status' => '1',
  ]));
  $inactiveFilterUrl = route('agreements.index', array_filter([
    'company_slug' => $companySlug,
    'module' => $filters['module'] ?? null,
    'name' => $filters['name'] ?? null,
    'status' => '0',
  ]));
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .agreements-demo.module-list .rl-wrap { gap: 12px; }
  .agreements-demo .nb-wave-stack > .docs-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .agreements-demo .docs-panel { padding: 0; }
  .agreements-demo .docs-table-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .agreements-demo .nb-wave-banner__stat { cursor: pointer; text-decoration: none; color: inherit; }
  .agreements-demo .nb-wave-banner__stat.is-static { cursor: default; }
  .agreements-demo #rlPagerWrap { margin-top: 0; padding: 0 4px 4px; }
  .agreements-demo .rl-pager-left {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 8px !important;
  }
  .agreements-demo .rl-per-page {
    width: auto !important;
    max-width: 88px !important;
    flex: 0 0 auto !important;
  }
  .agreements-demo .docs-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .agreements-demo .docs-actions .rl-btn {
    min-height: 32px;
    padding: 5px 10px;
    font-size: 12px;
  }
  .agreements-demo .docs-actions form { display: inline; margin: 0; }
  .agreements-demo .docs-table {
    width: 100%;
    border-collapse: collapse;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .agreements-demo .docs-table thead th {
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
  .agreements-demo .docs-table tbody td {
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
    color: #0f172a;
  }
  .agreements-demo .docs-table tbody tr:hover { background: #f8fafc; }
  .agreements-demo .docs-name b { display: block; font-weight: 700; }
  .agreements-demo .docs-name small { color: #64748b; font-weight: 500; }
  .agreements-demo .agr-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12.5px;
    font-weight: 600;
    color: #be123c;
  }
  .agreements-demo .agr-mod {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #475569;
    font-size: 12px;
    font-weight: 600;
  }
  .agreements-demo .docs-st {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
  }
  .agreements-demo .docs-st::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
  }
  .agreements-demo .docs-st.is-ok { color: #15803d; }
  .agreements-demo .docs-st.is-ok::before { background: #22c55e; }
  .agreements-demo .docs-st.is-waiting { color: #64748b; }
  .agreements-demo .docs-st.is-waiting::before { background: #94a3b8; }
  .agreements-demo .docs-empty {
    text-align: center;
    padding: 36px 16px;
    color: #64748b;
  }
</style>
@endpush

@section('content')
<div class="module-list docs-demo agreements-demo" id="agreementsList">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @canany(['agreements_create', 'gn_settings'])
        <a class="rl-btn show-modal"
          href="javascript:void(0);"
          data-size="lg"
          data-title="New Agreement"
          data-action="{{ $agreementsCreateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 5v14M5 12h14" />
          </svg>
          New Agreement
        </a>
        @endcanany
        <a class="rl-btn" href="{{ $agreementsIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
            <path d="M14 3v6h6" />
          </svg>
          All Agreements
        </a>
      </div>
      <div class="rl-tb-right">
        <input
          class="rl-search"
          id="agrQuickSearch"
          type="search"
          placeholder="Quick Search..."
          aria-label="Quick search agreements"
          autocomplete="off"
          value="{{ $filters['name'] ?? '' }}"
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
      <div class="nb-wave-banner" aria-label="Agreements summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-text"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Agreements</h2>
            <p class="nb-wave-banner__sub">Create agreements and assign each to one module, or to General for every module</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info is-static" title="Total agreements">
            <div class="nb-wave-banner__stat-value">{{ number_format($totalCount) }}</div>
            <div class="nb-wave-banner__stat-label">Total</div>
          </div>
          <a class="nb-wave-banner__stat is-success is-clickable" href="{{ $activeFilterUrl }}" title="Active agreements">
            <div class="nb-wave-banner__stat-value">{{ number_format($activeCount) }}</div>
            <div class="nb-wave-banner__stat-label">Active</div>
          </a>
          <a class="nb-wave-banner__stat is-info is-clickable" href="{{ $inactiveFilterUrl }}" title="Inactive agreements">
            <div class="nb-wave-banner__stat-value">{{ number_format($inactiveCount) }}</div>
            <div class="nb-wave-banner__stat-label">Inactive</div>
          </a>
        </div>
      </div>

      <div class="docs-panel">
        <div class="docs-table-wrap table-responsive rl-tbox" id="tbox">
          <table class="docs-table" id="agreements-table">
            <thead>
              <tr>
                <th>Agreement</th>
                <th>Agreement Code</th>
                <th>Module</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="agrTableBody">
              @forelse($categories as $category)
                @php
                  $assignedModules = $category->normalizedAssignedModules();
                  $moduleLabel = !empty($assignedModules)
                    ? ($modules[$assignedModules[0]] ?? $assignedModules[0])
                    : '—';
                  $code = $category->agreement_code ?? $category->slug;
                  $statusKey = $category->status ? '1' : '0';
                  $statusLabel = $category->status ? __('Active') : __('Inactive');
                  $previewTemplate = $category->contractTemplate();
                  $searchHay = strtolower(($category->name ?? '') . ' ' . $code . ' ' . $moduleLabel . ' ' . $statusLabel);
                @endphp
                <tr
                  data-agr-row
                  data-search="{{ $searchHay }}"
                  data-status="{{ $statusKey }}"
                  data-module="{{ $assignedModules[0] ?? '' }}"
                >
                  <td class="docs-name">
                    <b>{{ $category->name }}</b>
                    @if($category->description)
                      <small>{{ \Illuminate\Support\Str::limit($category->description, 72) }}</small>
                    @endif
                  </td>
                  <td><span class="agr-code">{{ $code }}</span></td>
                  <td><span class="agr-mod">{{ $moduleLabel }}</span></td>
                  <td>
                    <span class="docs-st {{ $category->status ? 'is-ok' : 'is-waiting' }}">{{ $statusLabel }}</span>
                  </td>
                  <td>
                    <div class="docs-actions">
                      @canany(['agreements_view', 'gn_settings'])
                        @if($previewTemplate)
                          <a class="rl-btn icon" href="{{ route('agreements.preview', ['company_slug' => $companySlug, 'id' => $previewTemplate->id]) }}" target="_blank" rel="noopener" title="View" aria-label="View">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                              <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                              <circle cx="12" cy="12" r="3" />
                            </svg>
                          </a>
                        @endif
                      @endcanany

                      @canany(['agreements_view', 'agreements_manage_templates', 'gn_settings'])
                        <a class="rl-btn" href="{{ route('agreements.templates', ['company_slug' => $companySlug, 'category' => $category->id]) }}">Templates</a>
                      @endcanany

                      @canany(['agreements_edit', 'gn_settings'])
                        <a class="rl-btn" href="{{ route('agreements.edit-agreement', ['company_slug' => $companySlug, 'category' => $category->id]) }}">Edit</a>
                      @endcanany

                      <div class="dropdown">
                        <button class="rl-btn icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions" aria-label="More actions">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                          </svg>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                          @canany(['agreements_edit', 'gn_settings'])
                          <form method="POST" action="{{ route('agreements.toggle-agreement-status', ['company_slug' => $companySlug, 'category' => $category->id]) }}">
                            @csrf
                            @foreach(['module', 'name', 'status'] as $filterKey)
                              @if(($filters[$filterKey] ?? '') !== '' && ($filters[$filterKey] ?? null) !== null)
                                <input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] }}">
                              @endif
                            @endforeach
                            <button type="submit" class="dropdown-item">
                              <i class="ti ti-power me-1"></i>{{ $category->status ? 'Deactivate' : 'Activate' }}
                            </button>
                          </form>
                          @endcanany
                          @canany(['agreements_delete', 'gn_settings'])
                          <form method="POST" action="{{ route('agreements.destroy-agreement', ['company_slug' => $companySlug, 'category' => $category->id]) }}" onsubmit="return confirm('Delete this agreement? This will also delete its templates.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger">
                              <i class="ti ti-trash me-1"></i>Delete
                            </button>
                          </form>
                          @endcanany
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr data-agr-empty>
                  <td colspan="5" class="docs-empty">No agreements found. Create one to get started.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="rlPagerWrap">
      @include('pagination', [
        'paginator' => $categories,
        'entityLabel' => 'entries',
        'perPageOptions' => [10, 25, 50, 100, 'all'],
      ])
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow agreements</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body">
    <form id="agrFilterForm" class="rider-form-layout" action="{{ $agreementsIndexUrl }}" method="GET">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Filters</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="agr_module">Module</label>
                <select name="module" id="agr_module" class="form-control form-select">
                  <option value="">All modules</option>
                  @foreach($modules as $moduleKey => $label)
                    <option value="{{ $moduleKey }}" {{ ($filters['module'] ?? '') === $moduleKey ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="agr_status">Status</label>
                <select name="status" id="agr_status" class="form-control form-select">
                  <option value="" {{ ($filters['status'] ?? '') === '' || ($filters['status'] ?? null) === null ? 'selected' : '' }}>All</option>
                  <option value="1" {{ (string) ($filters['status'] ?? '') === '1' ? 'selected' : '' }}>Active</option>
                  <option value="0" {{ (string) ($filters['status'] ?? '') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="agr_name">Agreement name</label>
                <input type="text" name="name" id="agr_name" class="form-control" value="{{ $filters['name'] ?? '' }}" placeholder="Name or code">
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ $agreementsIndexUrl }}" class="rider-btn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-filter"></i>Apply
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('third_party_scripts')
<script>
  (function () {
    var searchTimer = null;
    var input = document.getElementById('agrQuickSearch');
    if (!input) return;
    function goSearch() {
      var url = new URL(window.location.href);
      var q = (input.value || '').trim();
      if (q) url.searchParams.set('name', q);
      else url.searchParams.delete('name');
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
@endpush
