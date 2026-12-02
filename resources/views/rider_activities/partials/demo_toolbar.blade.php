@php
$demoMode = $demoMode ?? 'activities';
$alertsCount = $alertsCount ?? 0;
$filterLabel = 'Filter';
$alertsLabel = 'Send Alerts';
$liveClock = now()->format('H:i:s');
$opsItems = [];
if ($demoMode === 'live') {
  $opsItems = ['alerts', 'import_live', 'live_errors'];
} elseif ($demoMode === 'summary') {
  $opsItems = ['import_activities', 'import_errors'];
} else {
  $opsItems = ['alerts', 'import_activities', 'import_errors'];
}
$opsCount = count($opsItems);
@endphp

<div class="module-list ra-module-toolbar">
  <div class="rl-toolbar">
    <div class="rl-tb-left">
      <div class="rl-dd">
        <button type="button" class="rl-btn" id="raOpsBtn" aria-haspopup="true" aria-expanded="false">
          Actions
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <path d="m6 9 6 6 6-6" />
          </svg>
        </button>
        <div class="rl-menu" id="raOpsMenu" hidden role="menu">
          <div class="rl-menu-hd">
            <span class="rl-menu-hd-bar" aria-hidden="true"></span>
            <b>Operations</b>
          </div>
          <div class="rl-menu-body">
            @if($demoMode === 'live')
            <button type="button" role="menuitem" class="mi ra-menu-wa" id="raWaMenuBtn" title="WhatsApp and Email alerts (preview only)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.5 8.5 0 1 1 21 11.5z" />
              </svg>
              <span><b>{{ $alertsLabel }}</b><small>Preview WhatsApp / Email alerts</small></span>
            </button>
            <a role="menuitem" class="mi" href="{{ route('rider.live_activities_import_page') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3" />
                <path d="M5.6 5.6a9 9 0 0 0 0 12.8M18.4 5.6a9 9 0 0 1 0 12.8" />
              </svg>
              <span><b>Import Live Activities</b><small>Import live activity data from file</small></span>
            </a>
            <a role="menuitem" class="mi" href="{{ route('rider.live_activities_import_errors') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 3l9 16H3z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span><b>Live Import Errors</b><small>View last live activities import errors</small></span>
            </a>
            @elseif($demoMode === 'summary')
            <a role="menuitem" class="mi" href="{{ route('rider.activities_import_page') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
              </svg>
              <span><b>Import Rider Activities</b><small>Import rider activity data from file</small></span>
            </a>
            <a role="menuitem" class="mi" href="{{ route('rider.activities_import_errors') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 3l9 16H3z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span><b>Rider Import Errors</b><small>View last rider activities import errors</small></span>
            </a>
            @else
            <button type="button" role="menuitem" class="mi ra-menu-wa" id="raWaMenuBtn" title="WhatsApp and Email alerts (preview only)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.5 8.5 0 1 1 21 11.5z" />
              </svg>
              <span><b>{{ $alertsLabel }}</b><small>Preview WhatsApp / Email alerts</small></span>
            </button>
            <a role="menuitem" class="mi" href="{{ route('rider.activities_import_page') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
              </svg>
              <span><b>Import Rider Activities</b><small>Import rider activity data from file</small></span>
            </a>
            <a role="menuitem" class="mi" href="{{ route('rider.activities_import_errors') }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 3l9 16H3z" />
                <path d="M12 10v4M12 17h.01" />
              </svg>
              <span><b>Rider Import Errors</b><small>View last rider activities import errors</small></span>
            </a>
            @endif
          </div>
          <div class="rl-menu-ft">Activities · {{ $opsCount }} actions</div>
        </div>
      </div>

      @include('rider_activities.partials.filter_chips')

      @if($demoMode === 'live')
      <span class="ra-chip ra-chip-today">Today</span>
      <span class="ra-livedot" id="raLiveClock" aria-live="polite">
        <i></i>Live <time id="raLiveClockTime">{{ $liveClock }}</time>
      </span>
      @elseif($demoMode === 'activities')
      <span class="ra-chip ra-chip-today">Yesterday</span>
      @endif
    </div>

    <div class="rl-tb-right">
      @if($demoMode !== 'summary')
      <button type="button" class="rl-btn" id="raWaBtn" title="WhatsApp alerts">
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
</div>
