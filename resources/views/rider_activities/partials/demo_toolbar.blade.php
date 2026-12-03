@php
$demoMode = $demoMode ?? 'activities';
$alertsCount = $alertsCount ?? 0;
$filterLabel = 'Filter';
$alertsLabel = 'WhatsApp';
$activeActivitiesTab = $activeActivitiesTab
  ?? ($demoMode === 'live' ? 'live' : ($demoMode === 'summary' ? 'summary' : 'activities'));
@endphp

<div class="rl-toolbar">
  <div class="rl-tb-left">
    @include('rider_activities.partials.demo_tabs', [
      'activeActivitiesTab' => $activeActivitiesTab,
    ])

    <span id="raFilterChips">@include('rider_activities.partials.filter_chips')</span>
  </div>

  <div class="rl-tb-right">
    @if($demoMode !== 'summary')
    <button type="button" class="rl-btn ra-wa-btn" id="raWaBtn" title="WhatsApp alerts">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.5 8.5 0 1 1 21 11.5z" />
      </svg>
      {{ $alertsLabel }}
      <span class="rl-wa-cnt" id="raWaCnt">{{ number_format((int) $alertsCount) }}</span>
    </button>
    @endif
    <form method="GET" action="{{ request()->url() }}" id="raQuickSearchForm" class="d-inline">
      @foreach(request()->except(['quick_search', 'page', 'q']) as $qk => $qv)
      @if(is_array($qv))
      @foreach($qv as $qvv)
      <input type="hidden" name="{{ $qk }}[]" value="{{ $qvv }}">
      @endforeach
      @else
      <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
      @endif
      @endforeach
      <input class="rl-search" id="raQ" name="quick_search" type="search" placeholder="Quick Search..." value="{{ request('quick_search') }}" aria-label="Quick search">
    </form>
    <button type="button" class="rl-btn openFilterSidebar" id="raFilterBtn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-3.5-3.5" />
      </svg>
      {{ $filterLabel }}
    </button>
  </div>
</div>
