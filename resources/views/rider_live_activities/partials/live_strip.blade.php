@php
  $projects = $projects ?? collect();
  $selectedCustomerId = request('customer_id');
  $selectedProject = $projects->firstWhere('id', (int) $selectedCustomerId);
  $selectedProjectName = $selectedProject->name ?? 'Projects';
  $dubaiNow = $dubaiNow ?? now('Asia/Dubai');
  $liveImportPageUrl = $liveImportPageUrl ?? route('rider.live_activities_import_page');
  $activeQuery = array_filter([
    'bike_assignment_status' => request('bike_assignment_status', 'Active'),
    'quick_search' => request('quick_search'),
    'insight_card' => request('insight_card'),
  ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="la-strip" id="laStrip">
  <div class="la-strip-l">
    <div class="la-pj" id="laPj">
      <button type="button" class="la-pbtn" id="laPjBtn" aria-haspopup="true" aria-expanded="false">
        <i class="ti ti-building"></i>
        <span class="la-pbtn-name">{{ $selectedProjectName }}</span>
        <i class="ti ti-chevron-down"></i>
      </button>
      <div class="la-pmenu" id="laPjMenu" hidden>
        <div class="la-pmenu-hd">Projects</div>
        <div class="la-prow{{ empty($selectedCustomerId) ? ' is-sel' : '' }}">
          <a class="la-pnm" href="{{ route('rider.liveactivities', $activeQuery) }}">Projects <small>all</small></a>
        </div>
        @foreach($projects as $project)
          @php
            $isSel = (string) $selectedCustomerId === (string) $project->id;
            $filterUrl = route('rider.liveactivities', array_merge($activeQuery, ['customer_id' => $project->id]));
            $importUrl = $liveImportPageUrl . (str_contains($liveImportPageUrl, '?') ? '&' : '?') . 'customer_id=' . $project->id;
          @endphp
          <div class="la-prow{{ $isSel ? ' is-sel' : '' }}">
            <a class="la-pnm" href="{{ $filterUrl }}">{{ $project->name }}</a>
            <a class="la-mimp" href="{{ $importUrl }}" title="Import Live Activities for {{ $project->name }}">
              <i class="ti ti-upload"></i> Import
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <div class="la-legend" aria-label="Status legend">
    <span><i style="border-color:#16a34a"></i>Present</span>
    <span><i style="border-color:#ef4444"></i>Absent</span>
    <span><i style="border-color:#22c55e"></i>Active</span>
    <span><i style="border-color:#f59e0b"></i>Favourite</span>
    <span><i style="border-color:#e2e8f0"></i>Blank</span>
  </div>

  <div class="la-dnav">
    <div class="la-box">Today · {{ $dubaiNow->format('D, M j, Y') }}</div>
    <div class="la-box la-live">
      <span class="la-dot"></span>
      Live <b id="laDubaiClock">{{ $dubaiNow->format('g:i A') }}</b>
    </div>
  </div>
</div>
