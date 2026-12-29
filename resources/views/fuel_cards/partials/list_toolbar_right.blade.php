<div class="rl-tb-right">
  <button type="button" class="rl-btn icon" id="copyBtn" title="Copy table to clipboard" aria-label="Copy table">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" id="copyIco"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
  </button>
  <button type="button" class="rl-btn icon" id="resetFiltersBtn" title="Reset filters" aria-label="Reset filters">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
  </button>
  <input class="rl-search" id="q" type="search" placeholder="{{ $searchPlaceholder ?? 'Quick Search...' }}" aria-label="Quick search" value="{{ request('quick_search') }}">
  <button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    {{ $filterLabel ?? 'Filter' }}
  </button>
</div>
