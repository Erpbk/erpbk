@php
// Prefer explicit tab; otherwise detect from current route / query
if (!isset($activeActivitiesTab) || $activeActivitiesTab === '' || $activeActivitiesTab === null) {
$onLive = ($isLiveTab ?? false)
|| request()->routeIs('rider.liveactivities', 'rider.live_activities_import_page', 'rider.live_activities_import_errors');
$onSummary = ($isAllTab ?? false) || request('tab') === 'all';
$activeActivitiesTab = $onLive ? 'live' : ($onSummary ? 'summary' : 'activities');
}
@endphp

@can('riders_activities_view')
<a class="rl-btn{{ $activeActivitiesTab === 'summary' ? ' is-active' : '' }}" href="{{ route('riderActivities.index', ['tab' => 'all']) }}" @if($activeActivitiesTab==='summary' ) aria-current="page" @endif>
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
    <rect x="3" y="4" width="18" height="16" rx="2" />
    <path d="M7 9h10M7 13h10M7 17h6" />
  </svg>
  Rider Summary
</a>
@endcan