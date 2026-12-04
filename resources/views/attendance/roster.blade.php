@extends('layouts.app')
@section('title', ($projectName ?? 'Rider') . ' Roster')

@php
  $userType = 'rider';
  $projectId = $projectId ?? null;
  $projectName = $projectName ?? 'Roster';
  $boot = $boot ?? [];
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/attendance-demo.css') }}?v={{ @filemtime(public_path('css/attendance-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/roster-demo.css') }}?v={{ @filemtime(public_path('css/roster-demo.css')) ?: time() }}">
<style>
  #roFilterSidebar .select2-container { width: 100% !important; }
  body > .select2-container { z-index: 12050 !important; }
  body > .select2-container .select2-dropdown { z-index: 12051 !important; }
</style>
@endpush

@section('content')
@can('riders_attendance_view')
<div class="module-list att-demo ro-page" id="rosterDemo">
  <div class="rl-wrap" id="roWrap">
    @if(($projectAttendanceCards ?? collect())->isNotEmpty())
    <div class="rl-ticker" id="rlTicker" aria-label="Project attendance cards">
      <div class="rl-track" id="rlTrack">
        @php
          $cardIco = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>';
        @endphp
        @foreach($projectAttendanceCards as $c)
        <div class="rl-card{{ !empty($c['sel']) ? ' sel' : '' }}" data-project-id="{{ $c['id'] }}" title="{{ $c['name'] }}">
          <div class="rl-card-hd">
            <h4>{{ $c['name'] }}</h4>
            <small>Project</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a">{!! $cardIco !!}<span>PRESENT</span><b>{{ $c['present'] }}</b></div>
            <div class="rl-box i">{!! $cardIco !!}<span>ABSENT</span><b>{{ $c['absent'] }}</b></div>
          </div>
        </div>
        @endforeach
        @foreach($projectAttendanceCards as $c)
        <div class="rl-card{{ !empty($c['sel']) ? ' sel' : '' }}" data-project-id="{{ $c['id'] }}" title="{{ $c['name'] }}" aria-hidden="true">
          <div class="rl-card-hd">
            <h4>{{ $c['name'] }}</h4>
            <small>Project</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a">{!! $cardIco !!}<span>PRESENT</span><b>{{ $c['present'] }}</b></div>
            <div class="rl-box i">{!! $cardIco !!}<span>ABSENT</span><b>{{ $c['absent'] }}</b></div>
          </div>
        </div>
        @endforeach
      </div>
    </div>
    @endif

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn is-active" href="{{ route('attendance.roster', array_filter(['project_id' => $projectId])) }}#roster" aria-current="page">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
          </svg>
          Roster
        </a>
        <a class="rl-btn" href="{{ route('attendance.summary', array_filter(['user_type' => 'rider', 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
          </svg>
          Attendance
        </a>
        <a class="rl-btn" href="{{ route('attendance.index', array_filter(['ref_type' => 'rider', 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M7 15l4-4 3 3 5-6" />
          </svg>
          Attendance Report
        </a>
        @if($projectName)
        <span class="rl-chip">
          <span>{{ $projectName }}</span>
        </span>
        @endif
      </div>
      <div class="rl-tb-right">
        <input type="month" class="rl-month" id="roExportMonth" value="{{ ($date ?? now())->format('Y-m') }}" aria-label="Export month" title="Export month">
        <a class="rl-btn" id="roExportBtn" href="{{ $rosterExportUrl ?? route('attendance.roster.export', array_filter(['project_id' => $projectId, 'date' => ($date ?? now())->format('Y-m-d')])) }}" title="Export roster sheet">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <path d="M7 10l5 5 5-5" />
            <path d="M12 15V3" />
          </svg>
          Export
        </a>
        <input class="rl-search" id="roQuickSearch" type="search" placeholder="Quick Search..." aria-label="Quick search">
        <button type="button" class="rl-btn" id="roFilterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <path d="M4 5h16M7 12h10M10 19h4" />
          </svg>
          Filter
          <span class="cnt" id="roFilterCnt" hidden>0</span>
        </button>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success mb-2">{{ session('success') }}</div>
    @endif
    @if(session('error'))
      <div class="alert alert-danger mb-2">{{ session('error') }}</div>
    @endif

    <div class="ro-panel att-demo" id="roPanel" aria-live="polite"></div>
    @if(request()->boolean('import'))
    <script>document.addEventListener('DOMContentLoaded',function(){var b=document.getElementById('roImpBackdrop');b&&b.classList.add('show');});</script>
    @endif
  </div>
</div>

<div id="az-pop" aria-hidden="true"></div>
<div id="az-hc" aria-hidden="true">
  <div class="ph"></div>
  <div class="bd">
    <div class="n"></div>
    <div class="id-row"><span class="id-lbl">Rider ID</span><span class="id"></span></div>
  </div>
</div>
<div id="az-toast" aria-live="polite"></div>
<div id="az-dlg" aria-hidden="true">
  <div class="bx">
    <div class="hd">⚠ Week off limit</div>
    <div class="bd"></div>
    <div class="ft"><button type="button">OK</button></div>
  </div>
</div>

<div class="ro-imp-backdrop" id="roImpBackdrop" aria-hidden="true">
  <div class="ro-imp" role="dialog" aria-labelledby="roImpTitle">
    <div class="hd" id="roImpTitle">Import roster</div>
    <form id="roImpForm" class="bd" enctype="multipart/form-data">
      <p class="mb-2" style="color:#475569;font-size:13px;line-height:1.45">
        Columns: <code>Date, Rider Name, Transporter ID, Status, Break Time, Week Off Day, Shift / Status</code>.
        Import applies to the <b>selected project</b>.
      </p>
      <input type="hidden" name="project_id" value="{{ $projectId }}">
      <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required class="form-control">
      <p class="mb-2" style="margin-top:8px">
        Prefer the Projects → <b>Import</b> button, which opens the full roster import page.
      </p>
      <div class="ft" style="padding:14px 0 0;display:flex;gap:8px;justify-content:flex-end">
        <a href="{{ route('attendance.roster.import.template', array_filter(['project_id' => $projectId])) }}">Template</a>
        <button type="button" id="roImpClose">Cancel</button>
        <button type="submit" class="go">Upload</button>
      </div>
    </form>
  </div>
</div>

<script type="application/json" id="rosterBoot">@json($boot)</script>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="roFilterOv" class="filter-overlay"></div>
<aside id="roFilterSidebar" class="filter-sidebar riders-filter-sidebar" role="dialog" aria-label="Filter Roster">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the roster list</span></div>
    <button type="button" class="btn-close" id="roFilterClose" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="roFilterBody">
    <form id="roFilterForm" class="rider-form-layout" data-rfp-skip-lock="1">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Project &amp; people</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFProject">Project</label>
                <select id="roFProject" name="project_id" class="form-control form-select">
                  @foreach(($projects ?? collect()) as $project)
                    <option value="{{ $project->id }}" {{ (string) ($projectId ?? '') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFRider">Rider name / ID</label>
                <select id="roFRider" name="rider_id" class="form-control form-select" data-placeholder="All riders">
                  <option value="">All riders</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFFleet">Fleet supervisor</label>
                <select id="roFFleet" name="fleet_supervisor" class="form-control form-select">
                  <option value="">All supervisors</option>
                  @foreach(($fleetSupervisors ?? collect()) as $supervisor)
                    <option value="{{ $supervisor }}">{{ $supervisor }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label class="form-check-label" for="roFFav" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                  <input type="checkbox" id="roFFav" name="favourite" value="1" class="form-check-input" style="width:16px;height:16px;margin:0">
                  Favourites only
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Date &amp; hours</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFDateFrom">Date from</label>
                <input type="date" id="roFDateFrom" name="date_from" class="form-control">
              </div>
              <div class="rider-info-field">
                <label for="roFDateTo">Date to</label>
                <input type="date" id="roFDateTo" name="date_to" class="form-control">
              </div>
              <div class="rider-info-field">
                <label for="roFHour">Duty start hour</label>
                <select id="roFHour" name="hour" class="form-control form-select">
                  <option value="">All hours</option>
                  @for($h = 0; $h < 24; $h++)
                    @php
                      $h12 = $h % 12; if ($h12 === 0) $h12 = 12;
                      $ampm = $h < 12 ? 'AM' : 'PM';
                      $label = $h12 . ' ' . $ampm;
                    @endphp
                    <option value="{{ $h }}">{{ $label }}</option>
                  @endfor
                </select>
              </div>
              <div class="rider-info-field">
                <label class="form-check-label" for="roFUnderMin" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                  <input type="checkbox" id="roFUnderMin" name="under_min" value="1" class="form-check-input" style="width:16px;height:16px;margin:0">
                  Shift less than {{ (int) ($minHoursPerDay ?? 11) }}h
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Roster day</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="roFAssign">Assignment (focus day)</label>
                <select id="roFAssign" name="assignment" class="form-control form-select">
                  <option value="">All</option>
                  <option value="shift">On shift</option>
                  <option value="3:00 PM">3 PM</option>
                  <option value="2:00 PM">2 PM</option>
                  <option value="10:00 AM">10 AM</option>
                  <option value="6:00 PM">6 PM</option>
                  <option value="off">Week off</option>
                  <option value="other">Suspended / Other</option>
                  <option value="Suspended">Suspended</option>
                  <option value="Accident">Accident</option>
                  <option value="Absent">Absent</option>
                  <option value="Extra work">Extra work</option>
                  <option value="blank">Not marked</option>
                  <option value="under_min">Under minimum hours</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFOffDay">Off day</label>
                <select id="roFOffDay" name="week_off_day" class="form-control form-select">
                  <option value="">All</option>
                  <option value="__none__">Not set</option>
                  @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                    <option value="{{ $day }}">{{ $day }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="roFBreak">Break time</label>
                <select id="roFBreak" name="break_time" class="form-control form-select">
                  <option value="">All</option>
                  <option value="__none__">Not set</option>
                  <option value="__any__">Has break</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <button type="button" class="rider-btn" id="roFilterReset">Reset</button>
        <button type="submit" class="rider-btn">Apply</button>
      </div>
    </form>
  </div>
</aside>
@else
  <div class="alert alert-danger">You do not have permission to view rider roster.</div>
@endcan
@endsection

@push('third_party_scripts')
@can('riders_attendance_view')
<script src="{{ asset('js/roster-demo.js') }}?v={{ @filemtime(public_path('js/roster-demo.js')) ?: time() }}"></script>
<script>
(function () {
  const tk = document.getElementById('rlTicker');
  const track = document.getElementById('rlTrack');
  if (!tk || !track || !track.querySelector('.rl-card')) return;
  if (window.RlTicker && typeof window.RlTicker.fill === 'function') {
    window.RlTicker.fill(tk, track);
  }
  let down = false, moved = false, sx = 0, baseX = 0, half = 0;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const measure = () => { half = track.scrollWidth / 2; };
  measure();
  window.addEventListener('resize', () => {
    if (window.RlTicker && typeof window.RlTicker.fill === 'function') window.RlTicker.fill(tk, track);
    measure();
  });
  const readX = () => {
    const t = getComputedStyle(track).transform;
    if (!t || t === 'none') return 0;
    try { return new DOMMatrixReadOnly(t).m41; } catch (err) { return 0; }
  };
  const wrapX = (x) => {
    if (half <= 0) return x;
    while (x <= -half) x += half;
    while (x > 0) x -= half;
    return x;
  };
  const applyX = (x) => { track.style.transform = 'translate3d(' + wrapX(x) + 'px,0,0)'; };
  const enterManual = () => {
    baseX = readX();
    tk.classList.add('is-manual');
    applyX(baseX);
  };
  const exitManual = () => {
    tk.classList.remove('is-manual', 'dragging');
    if (!reduce) track.style.removeProperty('transform');
  };
  tk.addEventListener('mouseleave', () => { if (!down && !reduce) exitManual(); });
  tk.addEventListener('pointerdown', e => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    down = true; moved = false; sx = e.clientX;
    enterManual(); baseX = readX();
    tk.classList.add('dragging');
    try { tk.setPointerCapture(e.pointerId); } catch (err) {}
  });
  tk.addEventListener('pointermove', e => {
    if (!down) return;
    const dx = e.clientX - sx;
    if (Math.abs(dx) > 4) moved = true;
    applyX(baseX + dx);
  });
  const endDrag = e => {
    if (!down) return;
    down = false;
    tk.classList.remove('dragging');
    try { if (e && e.pointerId != null) tk.releasePointerCapture(e.pointerId); } catch (err) {}
  };
  tk.addEventListener('pointerup', endDrag);
  tk.addEventListener('pointercancel', endDrag);
  tk.addEventListener('wheel', e => {
    e.preventDefault();
    enterManual();
    baseX = wrapX(readX() - (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY));
    applyX(baseX);
  }, { passive: false });
  tk.addEventListener('click', e => {
    if (moved) { e.stopPropagation(); e.preventDefault(); moved = false; return; }
    const c = e.target.closest('.rl-card');
    if (!c) return;
    const projectId = c.dataset.projectId;
    if (projectId == null || projectId === '') return;
    const url = new URL(window.location.href);
    url.searchParams.set('project_id', String(projectId));
    url.searchParams.delete('page');
    window.location.href = url.toString();
  }, true);
})();
</script>
@endcan
@endpush
