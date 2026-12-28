@extends('layouts.app')
@section('title', 'Documents')
@php
  $hideModuleTopBarSlider = false;
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $docsIndexUrl = route('files.index', array_filter(['company_slug' => $__companySlug]));
  $docsCreateUrl = route('files.create', array_filter(['company_slug' => $__companySlug]));
  $documentRows = $documentRows ?? collect();
  $docsTotal = $documentRows->count();
  $expiringTotal = $documentRows->where('status', 'expiring')->count();
  $expiredTotal = $documentRows->where('status', 'expired')->count();
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .docs-demo.module-list .rl-wrap { gap: 12px; }
  .docs-demo .nb-wave-stack > .docs-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .docs-demo .docs-panel { padding: 0; }
  .docs-demo .docs-table-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .docs-demo .nb-wave-banner__stat { cursor: pointer; text-decoration: none; color: inherit; }
  .docs-demo .nb-wave-banner__stat.is-static { cursor: default; }
  .docs-demo #rlPagerWrap { margin-top: 0; padding: 0 4px 4px; }
  .docs-demo .rl-pager-left {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 8px !important;
  }
  .docs-demo .rl-per-page {
    width: auto !important;
    max-width: 88px !important;
    flex: 0 0 auto !important;
  }
  .docs-demo .docs-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .docs-demo .docs-actions .rl-btn {
    min-height: 32px;
    padding: 5px 10px;
    font-size: 12px;
  }
  .docs-demo .docs-actions form { display: inline; margin: 0; }
  .docs-demo .docs-table {
    width: 100%;
    border-collapse: collapse;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .docs-demo .docs-table thead th {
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
  .docs-demo .docs-table tbody td {
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
    color: #0f172a;
  }
  .docs-demo .docs-table tbody tr:hover { background: #f8fafc; }
  .docs-demo .docs-name b { display: block; font-weight: 700; }
  .docs-demo .docs-name small { color: #64748b; font-weight: 500; }
  .docs-demo .docs-st {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
  }
  .docs-demo .docs-st::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
  }
  .docs-demo .docs-st.is-ok { color: #15803d; }
  .docs-demo .docs-st.is-ok::before { background: #22c55e; }
  .docs-demo .docs-st.is-expiring { color: #b45309; }
  .docs-demo .docs-st.is-expiring::before { background: #f59e0b; }
  .docs-demo .docs-st.is-expired { color: #b91c1c; }
  .docs-demo .docs-st.is-expired::before { background: #ef4444; }
  .docs-demo .docs-st.is-waiting { color: #2563eb; }
  .docs-demo .docs-st.is-waiting::before { background: #3b82f6; }
  .docs-demo .docs-empty {
    text-align: center;
    padding: 36px 16px;
    color: #64748b;
  }
</style>
@endpush

@section('content')
<div class="module-list docs-demo" id="documentsList">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @can('documents_create')
        <a class="rl-btn show-modal"
          href="javascript:void(0);"
          data-size="lg"
          data-title="Upload Document"
          data-action="{{ $docsCreateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 16V4M8 8l4-4 4 4" />
            <path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
          </svg>
          Upload Document
        </a>
        @endcan
        <a class="rl-btn" href="{{ $docsIndexUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
            <path d="M14 3v6h6" />
          </svg>
          All Documents
        </a>
      </div>
      <div class="rl-tb-right">
        <input
          class="rl-search"
          id="docsQuickSearch"
          type="search"
          placeholder="Quick Search..."
          aria-label="Quick search documents"
          autocomplete="off"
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
      <div class="nb-wave-banner" aria-label="Documents summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-folder"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Documents</h2>
            <p class="nb-wave-banner__sub">All types from Company Documents settings · upload status &amp; expiry</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info is-static" title="Document types">
            <div class="nb-wave-banner__stat-value">{{ number_format($docsTotal) }}</div>
            <div class="nb-wave-banner__stat-label">Total</div>
          </div>
          <a
            class="nb-wave-banner__stat is-warning"
            href="{{ route('files.index', array_filter(['company_slug' => $__companySlug, 'expiry' => 'expiring', 'scope' => 'documents'])) }}"
            title="Documents module — expiring soon"
          >
            <div class="nb-wave-banner__stat-value">{{ number_format($expiringTotal) }}</div>
            <div class="nb-wave-banner__stat-label">Expiring</div>
          </a>
          <a
            class="nb-wave-banner__stat is-danger"
            href="{{ route('files.index', array_filter(['company_slug' => $__companySlug, 'expiry' => 'expired', 'scope' => 'documents'])) }}"
            title="Documents module — expired"
          >
            <div class="nb-wave-banner__stat-value">{{ number_format($expiredTotal) }}</div>
            <div class="nb-wave-banner__stat-label">Expired</div>
          </a>
        </div>
      </div>

      <div class="docs-panel">
        <div class="docs-table-wrap table-responsive rl-tbox" id="tbox">
          <table class="docs-table" id="documents-table">
            <thead>
              <tr>
                <th>Document</th>
                <th>Module</th>
                <th>Expiry Date</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="docsTableBody">
              @forelse($documentRows as $row)
                @php
                  $statusClass = match ($row['status']) {
                    'ok', 'uploaded' => 'is-ok',
                    'expiring' => 'is-expiring',
                    'expired' => 'is-expired',
                    default => 'is-waiting',
                  };
                  $statusLabel = match ($row['status']) {
                    'ok' => __('Valid'),
                    'uploaded' => __('Uploaded'),
                    'expiring' => __('Expiring soon'),
                    'expired' => __('Expired'),
                    default => __('Waiting for file'),
                  };
                  $uploadUrl = $docsCreateUrl . (str_contains($docsCreateUrl, '?') ? '&' : '?') . http_build_query(array_filter([
                    'company_document_type_id' => $row['document_type_id'] ?? null,
                    'suggested_name' => $row['name'] ?? null,
                  ]));
                @endphp
                <tr
                  data-docs-row
                  data-search="{{ strtolower(($row['name'] ?? '') . ' ' . ($row['module'] ?? '') . ' ' . ($row['expiry_date'] ?? '') . ' ' . $statusLabel) }}"
                  data-status="{{ $row['status'] }}"
                >
                  <td class="docs-name">
                    <b>{{ $row['name'] }}</b>
                    @if(!empty($row['linked_legal']))
                      <small>Linked to Legal &amp; Licenses</small>
                    @elseif(!empty($row['from_settings']))
                      <small>From Company Documents settings</small>
                    @else
                      <small>Extra upload</small>
                    @endif
                  </td>
                  <td>{{ $row['module'] }}</td>
                  <td>{{ $row['expiry_date'] ?: '—' }}</td>
                  <td><span class="docs-st {{ $statusClass }}">{{ $statusLabel }}</span></td>
                  <td>
                    <div class="docs-actions">
                      @if(!empty($row['has_file']) && !empty($row['file_url']))
                        @php
                          $viewFileName = $row['display_file_name'] ?? ($row['file_name'] ?? ($row['name'] ?? 'Document'));
                          $viewMetaParts = array_values(array_filter([
                            $row['name'] ?? null,
                            $row['module'] ?? null,
                            $row['uploaded_label'] ?? null,
                          ]));
                          $viewMeta = implode(' · ', $viewMetaParts);
                        @endphp
                        <a class="rl-btn icon js-vc-doc-view"
                          href="{{ $row['file_url'] }}"
                          rel="noopener"
                          title="View document"
                          aria-label="View document"
                          data-file-url="{{ $row['file_url'] }}"
                          data-file-name="{{ $viewFileName }}"
                          data-file-meta="{{ $viewMeta }}"
                          data-file-context="{{ $row['name'] ?? 'Documents' }}">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                            <circle cx="12" cy="12" r="3" />
                          </svg>
                        </a>
                        @can('documents_delete')
                          @if(!empty($row['file_id']))
                            {!! Form::open(['route' => ['files.destroy', $row['file_id']], 'method' => 'delete', 'style' => 'display:inline']) !!}
                              {!! Form::button(
                                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>',
                                [
                                  'type' => 'submit',
                                  'class' => 'rl-btn icon',
                                  'title' => 'Delete file',
                                  'aria-label' => 'Delete file',
                                  'onclick' => 'return confirm("Are you sure you want to delete this?")',
                                ]
                              ) !!}
                            {!! Form::close() !!}
                          @endif
                        @endcan
                      @endif
                      @can('documents_create')
                        <a class="rl-btn show-modal"
                          href="javascript:void(0);"
                          data-size="lg"
                          data-title="{{ !empty($row['has_file']) ? 'Replace ' . ($row['name'] ?? 'Document') : 'Upload ' . ($row['name'] ?? 'Document') }}"
                          data-action="{{ $uploadUrl }}">
                          {{ !empty($row['has_file']) ? 'Replace' : 'Upload' }}
                        </a>
                      @endcan
                    </div>
                  </td>
                </tr>
              @empty
                <tr data-docs-empty>
                  <td colspan="5" class="docs-empty">No company document types configured yet. Add them in Settings → Company Details → Documents.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="rlPagerWrap">
      <div class="rl-pager" id="rlPager" aria-live="polite">
        <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
          <span class="info" id="rlPagerInfo">Showing 0 entries</span>
          <select class="rl-per-page" id="rlPerPage" aria-label="Rows per page">
            <option value="10" selected>10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="1000">All</option>
          </select>
        </div>
        <div class="rl-pages" id="rlPages"></div>
      </div>
    </div>
  </div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow documents</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body">
    <form id="docsFilterForm" class="rider-form-layout" action="{{ $docsIndexUrl }}" method="GET">
      <input type="hidden" name="scope" value="documents">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Expiry</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="docs_expiry">Status</label>
                <select name="expiry" id="docs_expiry" class="form-control form-select">
                  <option value="">All documents</option>
                  <option value="expiring">Expiring soon</option>
                  <option value="expired">Expired</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="riders-filter-ft">
        <a href="{{ $docsIndexUrl }}" class="rider-btn">Reset</a>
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
    var rows = Array.prototype.slice.call(document.querySelectorAll('[data-docs-row]'));
    var page = 0;
    var perPage = 10;
    var query = '';
    var statusFilter = '';

    function visibleRows() {
      return rows.filter(function (row) {
        var hay = row.getAttribute('data-search') || '';
        var st = row.getAttribute('data-status') || '';
        if (query && hay.indexOf(query) === -1) return false;
        if (statusFilter === 'expiring' && st !== 'expiring') return false;
        if (statusFilter === 'expired' && st !== 'expired') return false;
        return true;
      });
    }

    function render() {
      var list = visibleRows();
      var total = list.length;
      var len = perPage >= 1000 ? total : perPage;
      var pages = Math.max(1, Math.ceil((total || 1) / (len || 1)));
      if (page > pages - 1) page = pages - 1;
      if (page < 0) page = 0;
      var start = total ? page * len : 0;
      var end = Math.min(total, start + len);

      rows.forEach(function (row) { row.style.display = 'none'; });
      list.forEach(function (row, idx) {
        row.style.display = (idx >= start && idx < end) ? '' : 'none';
      });

      var infoEl = document.getElementById('rlPagerInfo');
      if (infoEl) {
        infoEl.textContent = total
          ? ('Showing ' + (start + 1) + '-' + end + ' of ' + total.toLocaleString() + ' entries')
          : '0 entries';
      }

      var pagesEl = document.getElementById('rlPages');
      if (!pagesEl) return;
      var nums = [];
      for (var p = 0; p < pages; p++) {
        if (p === 0 || p === pages - 1 || Math.abs(p - page) <= 1) nums.push(p);
        else if (nums[nums.length - 1] !== '…') nums.push('…');
      }
      var html = '';
      if (page <= 0) html += '<span class="rl-pg disabled">‹ Previous</span>';
      else html += '<button type="button" class="rl-pg" data-docs-page="' + (page - 1) + '">‹ Previous</button>';
      nums.forEach(function (n) {
        if (n === '…') html += '<span class="rl-pg disabled">…</span>';
        else if (n === page) html += '<span class="rl-pg cur" aria-current="page">' + (n + 1) + '</span>';
        else html += '<button type="button" class="rl-pg" data-docs-page="' + n + '">' + (n + 1) + '</button>';
      });
      if (page >= pages - 1) html += '<span class="rl-pg disabled">Next ›</span>';
      else html += '<button type="button" class="rl-pg" data-docs-page="' + (page + 1) + '">Next ›</button>';
      pagesEl.innerHTML = html;
    }

    var searchTimer = null;
    document.getElementById('docsQuickSearch')?.addEventListener('input', function () {
      var q = (this.value || '').toLowerCase().trim();
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        query = q;
        page = 0;
        render();
      }, 160);
    });

    document.getElementById('rlPerPage')?.addEventListener('change', function () {
      perPage = parseInt(this.value, 10) || 10;
      page = 0;
      render();
    });

    document.getElementById('rlPages')?.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-docs-page]');
      if (!btn) return;
      page = parseInt(btn.getAttribute('data-docs-page'), 10) || 0;
      render();
    });

    // Sidebar expiry filter applies on submit via navigation; keep local filter for UX if chosen then cancelled.
    document.getElementById('docs_expiry')?.addEventListener('change', function () {
      statusFilter = this.value || '';
    });

    render();
  })();
</script>
@endpush
