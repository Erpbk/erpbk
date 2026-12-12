@extends($layout ?? 'layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', $category->name . ' – Agreement Templates')

@php
  $companySlug = request()->route('company_slug');
  $templates = $templates ?? collect();
  $totalCount = (int) ($totalCount ?? (method_exists($templates, 'total') ? $templates->total() : $templates->count()));
  $activeCount = (int) ($activeCount ?? 0);
  $defaultCount = (int) ($defaultCount ?? 0);
  $name = $name ?? request('name', '');
  $agreementsIndexUrl = route('agreements.index', array_filter(['company_slug' => $companySlug]));
  $newTemplateUrl = route('agreements.create', ['company_slug' => $companySlug, 'category' => $category->id]);
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .agr-tpl-demo.module-list .rl-wrap { gap: 12px; }
  .agr-tpl-demo .nb-wave-stack > .docs-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
  }
  .agr-tpl-demo .docs-panel { padding: 0; }
  .agr-tpl-demo .docs-table-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    padding: 0 4px 8px;
  }
  .agr-tpl-demo .nb-wave-banner__stat { cursor: default; text-decoration: none; color: inherit; }
  .agr-tpl-demo #rlPagerWrap { margin-top: 0; padding: 0 4px 4px; }
  .agr-tpl-demo .rl-pager-left {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 8px !important;
  }
  .agr-tpl-demo .rl-per-page {
    width: auto !important;
    max-width: 88px !important;
    flex: 0 0 auto !important;
  }
  .agr-tpl-demo .docs-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .agr-tpl-demo .docs-actions .rl-btn {
    min-height: 32px;
    padding: 5px 10px;
    font-size: 12px;
  }
  .agr-tpl-demo .docs-actions form { display: inline; margin: 0; }
  .agr-tpl-demo .docs-table {
    width: 100%;
    border-collapse: collapse;
    font: 500 13px Inter, system-ui, sans-serif;
  }
  .agr-tpl-demo .docs-table thead th {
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
  .agr-tpl-demo .docs-table tbody td {
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
    color: #0f172a;
  }
  .agr-tpl-demo .docs-table tbody tr:hover { background: #f8fafc; }
  .agr-tpl-demo .docs-name b { display: block; font-weight: 700; }
  .agr-tpl-demo .docs-name small { color: #64748b; font-weight: 500; }
  .agr-tpl-demo .agr-mod {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: #ede9fe;
    color: #6d28d9;
    font-size: 12px;
    font-weight: 600;
  }
  .agr-tpl-demo .docs-st {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
  }
  .agr-tpl-demo .docs-st::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #94a3b8;
  }
  .agr-tpl-demo .docs-st.is-ok { color: #15803d; }
  .agr-tpl-demo .docs-st.is-ok::before { background: #22c55e; }
  .agr-tpl-demo .docs-st.is-waiting { color: #64748b; }
  .agr-tpl-demo .docs-st.is-waiting::before { background: #94a3b8; }
  .agr-tpl-demo .docs-empty {
    text-align: center;
    padding: 36px 16px;
    color: #64748b;
  }
  .agr-tpl-demo .rl-btn.is-danger {
    color: #b91c1c;
    border-color: #fecaca;
  }
  .agr-tpl-demo .rl-btn.is-warn {
    color: #c2410c;
    border-color: #fed7aa;
  }
</style>
@endpush

@section('content')
<div class="module-list docs-demo agr-tpl-demo" id="agreementTemplatesList">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ $agreementsIndexUrl }}">
          <i class="ti ti-arrow-left"></i> Agreements
        </a>
        @canany(['agreements_create', 'gn_settings'])
        <a class="rl-btn" href="{{ $newTemplateUrl }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 5v14M5 12h14" />
          </svg>
          New Template
        </a>
        @endcanany
      </div>
      <div class="rl-tb-right">
        <input
          class="rl-search"
          id="tplQuickSearch"
          type="search"
          placeholder="Quick Search..."
          aria-label="Quick search templates"
          autocomplete="off"
          value="{{ $name }}"
        >
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Templates summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-files"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">{{ $category->name }}</h2>
            <p class="nb-wave-banner__sub">
              Templates for this agreement
              @if($category->agreement_code || $category->slug)
                · <code>{{ $category->agreement_code ?? $category->slug }}</code>
              @endif
            </p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info is-static" title="Total templates">
            <div class="nb-wave-banner__stat-value">{{ number_format($totalCount) }}</div>
            <div class="nb-wave-banner__stat-label">Total</div>
          </div>
          <div class="nb-wave-banner__stat is-success is-static" title="Active templates">
            <div class="nb-wave-banner__stat-value">{{ number_format($activeCount) }}</div>
            <div class="nb-wave-banner__stat-label">Active</div>
          </div>
          <div class="nb-wave-banner__stat is-info is-static" title="Default templates">
            <div class="nb-wave-banner__stat-value">{{ number_format($defaultCount) }}</div>
            <div class="nb-wave-banner__stat-label">Default</div>
          </div>
        </div>
      </div>

      <div class="docs-panel">
        <div class="docs-table-wrap table-responsive rl-tbox" id="tbox">
          <table class="docs-table" id="agreement-templates-table">
            <thead>
              <tr>
                <th>Template</th>
                <th>Default</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($templates as $template)
                @php
                  $statusLabel = $template->status ? __('Active') : __('Disabled');
                  $searchHay = strtolower(($template->template_name ?? '') . ' ' . $statusLabel . ($template->is_default ? ' default' : ''));
                @endphp
                <tr data-tpl-row data-search="{{ $searchHay }}">
                  <td class="docs-name">
                    <b>{{ $template->template_name }}</b>
                    @if($template->template_type)
                      <small>{{ str_replace('_', ' ', ucfirst((string) $template->template_type)) }}</small>
                    @endif
                  </td>
                  <td>
                    @if($template->is_default)
                      <span class="agr-mod">Default</span>
                    @else
                      @canany(['agreements_manage_templates', 'gn_settings'])
                      <form method="POST" action="{{ route('agreements.set-default', ['company_slug' => $companySlug, 'id' => $template->id]) }}">
                        @csrf
                        <button type="submit" class="rl-btn">Set default</button>
                      </form>
                      @else
                      <span class="text-muted">—</span>
                      @endcanany
                    @endif
                  </td>
                  <td>
                    <span class="docs-st {{ $template->status ? 'is-ok' : 'is-waiting' }}">{{ $statusLabel }}</span>
                  </td>
                  <td>
                    <div class="docs-actions">
                      <a class="rl-btn" href="{{ route('agreements.preview', ['company_slug' => $companySlug, 'id' => $template->id]) }}" target="_blank" rel="noopener">Preview</a>
                      <a class="rl-btn" href="{{ route('agreements.preview-pdf', ['company_slug' => $companySlug, 'id' => $template->id]) }}">PDF</a>
                      @canany(['agreements_edit', 'gn_settings'])
                      <a class="rl-btn" href="{{ route('agreements.edit', ['company_slug' => $companySlug, 'id' => $template->id]) }}">Edit</a>
                      @endcanany
                      @canany(['agreements_create', 'gn_settings'])
                      <form method="POST" action="{{ route('agreements.duplicate', ['company_slug' => $companySlug, 'id' => $template->id]) }}">
                        @csrf
                        <button type="submit" class="rl-btn is-warn">Duplicate</button>
                      </form>
                      @endcanany
                      @canany(['agreements_edit', 'gn_settings'])
                      <form method="POST" action="{{ route('agreements.toggle-status', ['company_slug' => $companySlug, 'id' => $template->id]) }}">
                        @csrf
                        <button type="submit" class="rl-btn">{{ $template->status ? 'Disable' : 'Enable' }}</button>
                      </form>
                      @endcanany
                      @canany(['agreements_delete', 'gn_settings'])
                      @if(!$template->is_default || $templates->count() > 1)
                      <form method="POST" action="{{ route('agreements.destroy', ['company_slug' => $companySlug, 'id' => $template->id]) }}" onsubmit="return confirm('Delete this template?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rl-btn is-danger">Delete</button>
                      </form>
                      @endif
                      @endcanany
                    </div>
                  </td>
                </tr>
              @empty
                <tr data-tpl-empty>
                  <td colspan="4" class="docs-empty">No templates yet. Create one to get started.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="rlPagerWrap">
      @include('pagination', [
        'paginator' => $templates,
        'entityLabel' => 'entries',
        'perPageOptions' => [10, 25, 50, 100, 'all'],
      ])
    </div>
  </div>
</div>
@endsection

@push('third_party_scripts')
<script>
  (function () {
    var searchTimer = null;
    var input = document.getElementById('tplQuickSearch');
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
