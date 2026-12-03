@extends('layouts.app')
@section('title', 'Attendance - ' . $date->format('F Y'))

@php
  $userType = $userType ?? request('user_type', 'employee');
  $todayKpis = $todayKpis ?? ['total' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'unmarked' => 0];
  $branchTabs = $branchTabs ?? collect();
  $selectedBranchId = $selectedBranchId ?? null;
  $statusLetter = function (?string $status) {
      return match ($status) {
          'present' => 'P',
          'late' => 'L',
          'absent' => 'A',
          'on leave' => 'V',
          'half day' => 'H',
          'weekend' => 'W',
          default => '',
      };
  };
  $statusLabel = function (?string $status) {
      return match ($status) {
          'present' => 'Present',
          'late' => 'Late in',
          'absent' => 'Absent',
          'on leave' => 'Leave',
          'half day' => 'Half day',
          'weekend' => 'Weekend',
          default => 'Not marked',
      };
  };
  $employmentLabel = function ($user) use ($userType) {
      if ($userType === 'rider') {
          return \App\Models\Riders::currentStatusDisplay(
              $user->status ?? null,
              $user->rider_status ?? null
          );
      }
      $st = strtolower(trim((string) ($user->status ?? 'active')));
      if (in_array($st, ['0', '2', '3', 'inactive'], true) || str_contains($st, 'inactive')) {
          return ['label' => 'Inactive', 'badge' => 'bg-label-secondary'];
      }

      return ['label' => 'Active', 'badge' => 'bg-label-success'];
  };
  $personLabel = $userType === 'rider' ? 'Rider' : 'Employee';
  $baseQuery = array_filter([
      'date' => $date->format('Y-m-d'),
      'user_type' => $userType,
      'user_id' => (($usersId ?? 'all') !== 'all' && $usersId !== null && $usersId !== '') ? (string) $usersId : null,
      'view_mode' => in_array(($viewMode ?? ''), ['week', 'ten_days', 'month'], true) ? $viewMode : null,
      'view_start' => ($viewStart ?? 1) > 1 ? (int) $viewStart : null,
      'project_id' => $projectId ?: null,
      'fleet_supervisor' => $fleetSupervisor ?: null,
      'status' => $statusFilter ?: null,
      'branch_id' => $selectedBranchId,
      'from_date' => $fromDate ?: null,
      'to_date' => $toDate ?: null,
      'filter_date' => ($filterDate ?? null) ?: null,
  ], fn ($v) => $v !== null && $v !== '');
  $q = fn (array $extra = []) => http_build_query(array_filter(array_merge($baseQuery, $extra), fn ($v) => $v !== null && $v !== ''));
  $qWindow = fn (string $mode, int $start = 1) => $q([
      'view_mode' => $mode,
      'view_start' => $start > 1 ? $start : null,
      'from_date' => null,
      'to_date' => null,
      'filter_date' => null,
      'force_calendar' => 1,
      'user_type' => $userType,
      'user_id' => (($usersId ?? 'all') !== 'all' && $usersId !== null && $usersId !== '') ? (string) $usersId : null,
  ]);
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/attendance-demo.css') }}?v={{ @filemtime(public_path('css/attendance-demo.css')) ?: time() }}">
<style>
  .att-demo.module-list .rl-wrap { gap: 12px; }
  .att-demo #attStatsBanner .nb-wave-banner__stat { text-decoration: none; color: #fff; }
  .att-demo.module-list a.rl-btn.is-active,
  .att-demo.module-list a.rl-btn.is-active:link,
  .att-demo.module-list a.rl-btn.is-active:visited {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border-color: #1E4B8E !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(30, 75, 142, 0.28);
  }
  .att-demo.module-list a.rl-btn.is-active svg {
    color: #fff !important;
  }
  .att-demo.module-list a.rl-btn.is-active::after {
    border-bottom-color: #F2A900;
    border-left-color: #1E4B8E;
    border-right-color: #1E4B8E;
  }
  .att-demo .rl-btn .cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    margin-left: 4px;
    border-radius: 999px;
    background: #1f4fbf;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
  }
  .att-demo .rl-chip a {
    border: 0;
    background: transparent;
    color: inherit;
    font-size: 16px;
    line-height: 1;
    padding: 0 2px;
    text-decoration: none;
    cursor: pointer;
  }
  .att-demo .nb-wave-stack > .sheet { margin-top: 0 !important; border-top: 0; }
  .att-demo .sheet-top { margin-bottom: 0; }
  .att-filter-range {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }
  body > .select2-container { z-index: 12000 !important; }
  body > .select2-container .select2-dropdown { z-index: 12001 !important; }
  #attFilterSidebar .select2-container { width: 100% !important; }
  #attFilterOv.filter-overlay { z-index: 11050; }
  #attFilterSidebar .riders-filter-ft button.rider-btn[type="submit"] {
    background: linear-gradient(90deg, #2F5FCF 0%, #3B7BE6 55%, #5B93F0 100%);
    border-color: #2F5FCF;
    color: #fff !important;
  }
  #attFilterSidebar .riders-filter-ft button.rider-btn[type="submit"]::after {
    border-bottom-color: #1E4B8E;
    border-left-color: #1E4B8E;
    border-right-color: #1E4B8E;
  }
</style>
@endpush

@section('content')
@canany(['employees_attendance_view', 'riders_attendance_view'])
@php
  $attUpsertUrl = safe_route('attendance.upsertMark', [], 'attendance/upsert-mark');
  $attClearUrl = safe_route('attendance.clearMark', [], 'attendance/clear-mark');
  $attSummaryExportUrl = safe_route('attendance.summary.export', $baseQuery ?? [], 'attendance/summary/export');
  $projectAttendanceCards = $projectAttendanceCards ?? collect();
  $selectedProjectName = null;
  if ($userType === 'rider' && $projectId) {
    $selectedProjectName = optional(($projects ?? collect())->firstWhere('id', (int) $projectId))->name
      ?: ($projectAttendanceCards->firstWhere('id', (int) $projectId)['name'] ?? ('Project #' . $projectId));
  }
  $attFc = collect([
    $statusFilter,
    $selectedBranchId,
    (($usersId ?? 'all') !== 'all' ? $usersId : null),
    $fromDate,
    $toDate,
    $projectId ?? null,
    $fleetSupervisor ?? null,
  ])->filter()->count();
  $bannerStats = [
    ['key' => '', 'label' => 'Total ' . $personLabel . 's', 'n' => (int) ($todayKpis['total'] ?? 0), 'class' => 'is-warning'],
    ['key' => 'present', 'label' => 'Present Today', 'n' => (int) ($todayKpis['present'] ?? 0), 'class' => 'is-success'],
    ['key' => 'late', 'label' => 'Late Today', 'n' => (int) ($todayKpis['late'] ?? 0), 'class' => 'is-warning'],
    ['key' => 'absent', 'label' => 'Absent Today', 'n' => (int) ($todayKpis['absent'] ?? 0), 'class' => 'is-danger'],
    ['key' => 'unmarked', 'label' => 'Not Marked', 'n' => (int) ($todayKpis['unmarked'] ?? 0), 'class' => 'is-info'],
  ];
@endphp
@php
  $favoriteIds = collect(auth()->user()->favorite_rider_ids ?? [])->map(fn ($id) => (int) $id)->all();
  $toggleFavoriteBase = $userType === 'rider'
    ? preg_replace('#/0$#', '', route('riders.toggleFavorite', ['id' => 0]))
    : '';
@endphp
<div class="module-list att-demo"
     id="attDemo"
     data-upsert="{{ $attUpsertUrl }}"
     data-clear="{{ $attClearUrl }}"
     data-csrf="{{ csrf_token() }}"
     data-user-type="{{ $userType }}"
     data-toggle-favorite="{{ $toggleFavoriteBase }}"
     data-users-url="{{ str_replace('___TYPE___', '__TYPE__', route('attendance.users', ['refType' => '___TYPE___'])) }}">

  <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>

  <div class="rl-wrap">
    @if($userType === 'rider' && $projectAttendanceCards->isNotEmpty())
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
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="attActBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" id="attActChev">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="rl-menu" id="attActMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Attendance Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $attActCount = 0; @endphp
              @canany(['employees_attendance_create', 'riders_attendance_create'])
              @php $attActCount++; @endphp
              <button type="button" role="menuitem" class="mi" id="attImpBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                  <path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3" />
                </svg>
                <span><b>Import</b><small>Upload attendance from Excel / CSV</small></span>
              </button>
              @endcanany
              @php $attActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ $attSummaryExportUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                  <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3" />
                </svg>
                <span><b>Export</b><small>Download the current attendance sheet</small></span>
              </a>
            </div>
            <div class="rl-menu-ft">Attendance · {{ $attActCount }} actions</div>
          </div>
        </div>
        <a class="rl-btn is-active" href="{{ route('attendance.summary', array_filter(['user_type' => $userType, 'project_id' => $projectId ?? null])) }}" aria-current="page">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
          </svg>
          Attendance
        </a>
        <a class="rl-btn" href="{{ route('attendance.index', array_filter(['ref_type' => $userType, 'project_id' => $projectId ?? null])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M7 15l4-4 3 3 5-6" />
          </svg>
          Attendance Report
        </a>
        @if(($userType ?? 'employee') === 'rider')
        <a class="rl-btn" href="{{ route('attendance.roster', array_filter(['project_id' => $projectId ?? null])) }}#roster">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
          </svg>
          Roster
        </a>
        @endif
        @if($selectedProjectName)
        <span class="rl-chip" id="attProjectChip">
          <span>{{ $selectedProjectName }}</span>
          <a href="{{ route('attendance.summary') }}?{{ $q(['project_id' => null]) }}" aria-label="Clear project filter">×</a>
        </span>
        @endif
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="attQuickSearch" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
        <button type="button" class="rl-btn" id="attFilterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
          <span class="cnt" @if($attFc < 1) hidden @endif>{{ $attFc }}</span>
        </button>
      </div>
    </div>

    <div class="nb-wave-stack">
    <div class="nb-wave-banner" id="attStatsBanner" aria-label="{{ $personLabel }} attendance stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-check"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">{{ $personLabel }} Attendance</h2>
          <p class="nb-wave-banner__sub">Daily attendance sheet for all {{ strtolower($personLabel) }}s · {{ $date->format('F Y') }}</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        @foreach($bannerStats as $stat)
          @php
            $isOn = ($stat['key'] === '' && ! $statusFilter) || ($stat['key'] !== '' && $statusFilter === $stat['key']);
            $href = ($stat['key'] === '' || $isOn)
              ? route('attendance.summary') . '?' . $q(['status' => null])
              : route('attendance.summary') . '?' . $q(['status' => $stat['key']]);
          @endphp
          <a class="nb-wave-banner__stat {{ $stat['class'] }}{{ $isOn ? ' is-on' : '' }}" href="{{ $href }}" title="{{ $stat['label'] }}">
            <div class="nb-wave-banner__stat-value">{{ number_format($stat['n']) }}</div>
            <div class="nb-wave-banner__stat-label">{{ $stat['label'] }}</div>
          </a>
        @endforeach
      </div>
    </div>

  <section class="sheet">
    @if($userType === 'employee' && $branchTabs->isNotEmpty())
    <div class="sheet-top">
      <div class="btabs">
        <a class="btab{{ $selectedBranchId === null ? ' on' : '' }}" href="{{ route('attendance.summary') }}?{{ $q(['branch_id' => null]) }}">
          All Branches<em>{{ $todayKpis['total'] }}</em>
        </a>
        @foreach($branchTabs as $tab)
          <a class="btab{{ (int) $selectedBranchId === (int) $tab['id'] ? ' on' : '' }}"
             href="{{ route('attendance.summary') }}?{{ $q(['branch_id' => $tab['id']]) }}">
            {{ $tab['name'] }}<em>{{ $tab['count'] }}</em>
          </a>
        @endforeach
      </div>
    </div>
    @endif

    <div class="viewbar">
      @if(($userType ?? 'employee') === 'rider' && ($projects ?? collect())->isNotEmpty())
      <div class="att-pj" id="attPj">
        <button type="button" class="pjb" id="attPjBtn" aria-haspopup="true" aria-expanded="false">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5"/></svg>
          {{ $selectedProjectName ?: 'Projects' }}
          <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="pjm" id="attPjMenu" hidden>
          <div class="pjh">Projects</div>
          <a class="pji{{ empty($projectId) ? ' on' : '' }}" href="{{ route('attendance.summary') }}?{{ $q(['project_id' => null]) }}">
            Projects <small>all</small>
          </a>
          @foreach(($projects ?? collect()) as $project)
          <a class="pji{{ (string) ($projectId ?? '') === (string) $project->id ? ' on' : '' }}"
             href="{{ route('attendance.summary') }}?{{ $q(['project_id' => $project->id]) }}">
            {{ $project->name }}
            <small>{{ (string) ($projectId ?? '') === (string) $project->id ? 'selected' : 'project' }}</small>
          </a>
          @endforeach
        </div>
      </div>
      @endif
      <div class="seg" role="tablist" aria-label="Date window">
        <a class="{{ $viewMode === 'week' ? 'on' : '' }}" href="{{ route('attendance.summary') }}?{{ $qWindow('week') }}">1 Week</a>
        <a class="{{ $viewMode === 'ten_days' ? 'on' : '' }}" href="{{ route('attendance.summary') }}?{{ $qWindow('ten_days') }}">10 Days</a>
        <a class="{{ $viewMode === 'month' ? 'on' : '' }}" href="{{ route('attendance.summary') }}?{{ $qWindow('month') }}">Full Month</a>
      </div>

      <div class="legend" aria-label="Status legend">
        <span title="Present"><i style="background:var(--p-bg);border:1px solid var(--p-bd)"></i>Present</span>
        <span title="Late in"><i style="background:var(--l-bg);border:1px solid var(--l-bd)"></i>Late</span>
        <span title="Absent"><i style="background:var(--a-bg);border:1px solid var(--a-bd)"></i>Absent</span>
        <span title="Leave"><i style="background:var(--v-bg);border:1px solid var(--v-bd)"></i>Leave</span>
        <span title="Half day"><i style="background:var(--h-bg);border:1px solid var(--h-bd)"></i>Half</span>
        <span title="Weekend"><i style="background:var(--w-bg);border:1px solid var(--w-bd)"></i>WE</span>
        <span title="Not marked"><i style="background:#fff;border:1px dashed #C3CAD8"></i>Blank</span>
      </div>

      <div class="range" aria-label="Date window navigation">
        <a class="nav prev{{ ! $hasPrevWindow ? ' disabled' : '' }}" href="{{ route('attendance.summary') }}?{{ $qWindow($viewMode === 'range' ? 'ten_days' : $viewMode, (int) $prevStart) }}" aria-label="Previous window" title="Previous">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <a class="pill" href="{{ route('attendance.summary') }}?{{ $q(['date' => $date->format('Y-m-d'), 'view_start' => $viewStart > 1 ? $viewStart : null]) }}" title="Current window">
          @if(count($days) > 0 && !empty($isCustomRange))
            {{ \Carbon\Carbon::parse($days[0]['date'])->format('d M') }} – {{ \Carbon\Carbon::parse($days[count($days)-1]['date'])->format('d M') }}
          @elseif(count($days) > 0)
            {{ $days[0]['number'] }}–{{ $days[count($days)-1]['number'] }} of {{ $monthTotalDays }} · {{ $date->format('M Y') }}
          @else
            {{ $date->format('M Y') }}
          @endif
        </a>
        <a class="nav next{{ ! $hasNextWindow ? ' disabled' : '' }}" href="{{ route('attendance.summary') }}?{{ $qWindow($viewMode === 'range' ? 'ten_days' : $viewMode, (int) $nextStart) }}" aria-label="Next window" title="Next">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a class="nav month" href="{{ route('attendance.summary') }}?{{ $q(['date' => $prevMonth, 'view_start' => 1, 'from_date' => null, 'to_date' => null, 'filter_date' => null, 'user_id' => (($usersId ?? 'all') !== 'all' ? (string) $usersId : null)]) }}" title="Previous month" aria-label="Previous month">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
        </a>
        <a class="nav month" href="{{ route('attendance.summary') }}?{{ $q(['date' => $nextMonth, 'view_start' => 1, 'from_date' => null, 'to_date' => null, 'filter_date' => null, 'user_id' => (($usersId ?? 'all') !== 'all' ? (string) $usersId : null)]) }}" title="Next month" aria-label="Next month">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m13 17 5-5-5-5"/><path d="m6 17 5-5-5-5"/></svg>
        </a>
      </div>
    </div>

    <div class="tablewrap">
      <table class="att" id="attTable">
        <thead>
          <tr>
            <th class="l stick">Name</th>
            <th>Status</th>
            @foreach($days as $day)
              <th class="{{ $day['is_today'] ? 'today' : '' }}{{ !empty($day['is_weekend']) ? ' we' : '' }}">
                <span class="dn">{{ $day['number'] }}</span>
                <small>{{ $day['day_name'] }}</small>
              </th>
            @endforeach
            <th>Present</th>
          </tr>
        </thead>
        <tbody id="attBody">
          @forelse($users as $user)
            @php
              $initials = collect(preg_split('/\s+/', trim((string) ($user->name ?? ''))))
                ->filter()
                ->take(2)
                ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
                ->implode('');
              $initials = $initials !== '' ? $initials : ($userType === 'rider' ? 'R' : 'E');
              $personCode = trim((string) ($userType === 'rider' ? ($user->rider_id ?? '') : ($user->employee_id ?? '')));
              $profileUrl = $userType === 'employee'
                ? safe_route('employees.show', ['employee' => $user->id], 'employees/{id}')
                : safe_route('riders.show', ['rider' => $user->id], 'riders/{id}');
              $empStatus = $employmentLabel($user);
              $empLabel = (string) ($empStatus['label'] ?? 'Active');
              $empIsActive = str_contains(strtolower($empLabel), 'active')
                && ! str_contains(strtolower($empLabel), 'inactive');
              $presentCount = (int) ($user->total_present ?? 0);
              $imageName = trim((string) ($user->image_name ?? ''));
              $photoUrl = ($userType === 'rider' && $imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
                ? (storage_url('profile/' . $imageName) ?: null)
                : null;
              $isFav = $userType === 'rider' && in_array((int) $user->id, $favoriteIds, true);
            @endphp
            <tr data-name="{{ strtolower($user->name) }}" data-code="{{ strtolower($personCode) }}">
              <td class="stick">
                <div class="emp az-who">
                  @if($userType === 'rider')
                  <button type="button"
                          class="rl-star{{ $isFav ? ' on' : '' }}"
                          data-fav="{{ $user->id }}"
                          aria-label="{{ $isFav ? 'Remove from' : 'Add to' }} favorites">★</button>
                  @endif
                  <a class="av{{ $photoUrl ? ' has-img' : '' }}" href="{{ $profileUrl }}" title="Open profile">
                    <span class="av-ini">{{ $initials }}</span>
                    @if($photoUrl)
                      <img src="{{ $photoUrl }}" alt="" loading="lazy"
                           onload="this.parentElement.classList.add('has-img')"
                           onerror="this.remove()">
                    @endif
                  </a>
                  <div class="emp-inf">
                    <a class="nm emp-name-link"
                       href="{{ $profileUrl }}"
                       data-hv-id="{{ $personCode }}"
                       data-hv-name="{{ $user->name }}"
                       data-hv-photo="{{ $photoUrl ?? '' }}"
                       data-hv-initials="{{ $initials }}">{{ $user->name }}</a>
                    @if($personCode !== '')
                      <div class="emp-id">{{ $personCode }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td class="stc">
                @if($userType === 'rider')
                  @include('riders._status_badges', [
                    'employmentStatus' => data_get($user, 'status'),
                    'optionText' => data_get($user, 'rider_status'),
                    'statusDays' => data_get($user, 'employment_status_days'),
                    'statusChangedAt' => data_get($user, 'last_employment_status_change_date'),
                    'wrapperClass' => 'rl-status-wrap',
                  ])
                @else
                  <span class="stpill" style="background:{{ $empIsActive ? '#E7F6EC' : '#F3F4F7' }};color:{{ $empIsActive ? '#17663A' : '#5B6478' }}">
                    <i style="background:{{ $empIsActive ? '#2E9E5B' : '#8A93A6' }}"></i>{{ $empLabel }}
                  </span>
                @endif
              </td>
              @foreach($days as $day)
                @php
                  $att = $user->attendance_data[$day['date']] ?? null;
                  $exists = $att && !empty($att['exists']);
                  $rawStatus = $exists ? (string) ($att['status'] ?? '') : '';
                  $totalOrders = $exists ? ($att['total_orders'] ?? '') : '';
                  $workingHours = $exists ? ($att['working_hours'] ?? '') : '';
                  // Rider with 0 orders and 0 hours is treated as Absent.
                  if (
                      $userType === 'rider'
                      && $exists
                      && in_array($rawStatus, ['present', 'late', 'half day'], true)
                      && (int) ($totalOrders === '' || $totalOrders === null ? -1 : $totalOrders) === 0
                      && (float) ($workingHours === '' || $workingHours === null ? -1 : $workingHours) === 0.0
                  ) {
                      $rawStatus = 'absent';
                  }
                  $letter = $exists ? $statusLetter($rawStatus) : '';
                  $label = $exists ? $statusLabel($rawStatus) : 'Not marked';
                  $in = $exists ? ($att['check_in'] ?? null) : null;
                  $out = $exists ? ($att['check_out'] ?? null) : null;
                  $cancelledOrders = $exists ? ($att['cancelled_orders'] ?? 0) : 0;
                  $rejectedOrders = $exists ? ($att['rejected_orders'] ?? 0) : 0;
                  $ontimePct = $exists ? ($att['ontime_orders_percentage'] ?? '') : '';
                @endphp
                <td class="{{ !empty($day['is_today']) ? 'today' : '' }}">
                  <button type="button"
                    class="cell att-blk {{ $letter !== '' ? $letter : 'blank' }}"
                    data-ref-id="{{ $user->id }}"
                    data-ref-type="{{ $userType }}"
                    data-date="{{ $day['date'] }}"
                    data-name="{{ $user->name }}"
                    data-status="{{ $exists ? $rawStatus : '' }}"
                    data-check-in="{{ $in ? \Carbon\Carbon::parse($day['date'].' '.$in)->format('H:i') : '' }}"
                    data-check-out="{{ $out ? \Carbon\Carbon::parse($day['date'].' '.$out)->format('H:i') : '' }}"
                    data-total-orders="{{ $totalOrders }}"
                    data-working-hours="{{ $workingHours }}"
                    data-cancelled-orders="{{ $cancelledOrders }}"
                    data-rejected-orders="{{ $rejectedOrders }}"
                    data-ontime-pct="{{ $ontimePct }}"
                    title="{{ $label }}{{ $in ? ' · In '.$in : '' }}{{ $out ? ' · Out '.$out : '' }}{{ ($userType === 'rider' && $totalOrders !== '' && $totalOrders !== null) ? ' · '.(int) $totalOrders.' orders' : '' }}">
                    @if($letter)
                      <b>{{ $label }}</b>
                      @if($in || $out)
                        <small>{{ $in ? \Carbon\Carbon::parse($day['date'].' '.$in)->format('H:i') : '' }}{{ $in && $out ? '–' : '' }}{{ $out ? \Carbon\Carbon::parse($day['date'].' '.$out)->format('H:i') : '' }}</small>
                      @endif
                      @if($userType === 'rider' && $totalOrders !== '' && $totalOrders !== null)
                        <span class="att-ord">📦 {{ (int) $totalOrders }} orders</span>
                      @endif
                    @elseif($userType === 'rider' && $totalOrders !== '' && $totalOrders !== null)
                      <span class="att-ord e">📦 {{ (int) $totalOrders }} orders</span>
                    @else
                      <span class="att-blank">+</span>
                    @endif
                  </button>
                </td>
              @endforeach
              <td class="prc">{{ $presentCount }}</td>
            </tr>
          @empty
            <tr><td colspan="{{ count($days) + 3 }}" class="empty">No {{ $userType }}s match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pager">
      <div class="l">
        <span>Showing {{ $totalUsers }} {{ $userType }}{{ $totalUsers === 1 ? '' : 's' }}</span>
      </div>
    </div>
  </section>
    </div>{{-- /.nb-wave-stack --}}
  </div>{{-- /.rl-wrap --}}

  {{-- Mark modal --}}
  <div class="att-dlg-ov" id="markOv">
    <div class="att-dlg{{ $userType === 'rider' ? ' wide' : '' }}" id="markDlg" role="dialog" aria-labelledby="markTitle">
      <div class="hd"><h3 id="markTitle">Mark Attendance</h3><button type="button" class="x" id="markClose" aria-label="Close">&times;</button></div>
      <div class="bd">
        <div class="mhead" id="markSub"></div>
        <div class="chips" id="markChips">
          @foreach([
            ['present','Present'],
            ['late','Late in'],
            ['absent','Absent'],
            ['on leave','Leave'],
            ['half day','Half day'],
            ['weekend','Weekend'],
          ] as [$val, $lab])
            <button type="button" class="chip" data-status="{{ $val }}">{{ $lab }}</button>
          @endforeach
        </div>
        <div class="fld">
          <label for="markAutoTiming">Auto Timing</label>
          <select id="markAutoTiming">
            <option value="">Custom / keep current</option>
            <option value="08:00|17:00">8:00 AM – 5:00 PM</option>
            <option value="09:00|17:00">9:00 AM – 5:00 PM</option>
            <option value="09:00|18:00">9:00 AM – 6:00 PM</option>
            <option value="10:00|18:00">10:00 AM – 6:00 PM</option>
            <option value="10:00|19:00">10:00 AM – 7:00 PM</option>
            <option value="11:00|20:00">11:00 AM – 8:00 PM</option>
          </select>
        </div>
        <div class="two">
          <div class="fld"><label for="markIn">Check In</label><input type="time" id="markIn"></div>
          <div class="fld"><label for="markOut">Check Out</label><input type="time" id="markOut"></div>
        </div>
        <div class="rider-mark-fields" id="markRiderFields" @if($userType !== 'rider') hidden @endif>
          <div class="rider-mark-title">Delivery Orders / Rider Activity</div>
          <div class="two">
            <div class="fld">
              <label for="markTotalOrders">Delivery Orders <span class="req">*</span></label>
              <input type="number" id="markTotalOrders" min="0" step="1" placeholder="0">
            </div>
            <div class="fld">
              <label for="markWorkingHours">Working Hours <span class="req">*</span></label>
              <input type="number" id="markWorkingHours" min="0" step="0.01" placeholder="0">
            </div>
          </div>
          <div class="two">
            <div class="fld">
              <label for="markCancelled">Cancelled Orders</label>
              <input type="number" id="markCancelled" min="0" step="1" value="0" placeholder="0">
            </div>
            <div class="fld">
              <label for="markRejected">Rejected Orders</label>
              <input type="number" id="markRejected" min="0" step="1" value="0" placeholder="0">
            </div>
          </div>
          <div class="fld">
            <label for="markOntime">On-Time Performance (%)</label>
            <input type="number" id="markOntime" min="0" max="100" step="0.01" placeholder="0">
          </div>
        </div>
      </div>
      <div class="ft">
        <button type="button" class="btn reset" id="markClear">Clear</button>
        <button type="button" class="btn blue" id="markSave">Save</button>
      </div>
    </div>
  </div>

  <div class="toast" id="attToast"></div>

  @include('attendance.partials.import_modal', [
    'refType' => $userType,
    'importPeople' => $importPeople ?? $filterUsers ?? $users ?? collect(),
    'openImport' => $openImport ?? false,
  ])
</div>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="attFilterOv" class="filter-overlay"></div>
<div id="attFilterSidebar" class="filter-sidebar riders-filter-sidebar" role="dialog" aria-label="Filter Attendance">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the attendance list</span></div>
    <button type="button" class="btn-close" id="attFilterClose" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="attFilterBody">
    <form id="attFilterForm" class="rider-form-layout" method="GET" action="{{ route('attendance.summary') }}" data-rfp-skip-lock="1">
      <input type="hidden" name="view_mode" value="{{ in_array($viewMode, ['week', 'ten_days', 'month'], true) ? $viewMode : 'ten_days' }}">
      <input type="hidden" name="view_start" value="{{ $viewStart }}">

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Period</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="fPersonType">Person Type</label>
                <select id="fPersonType" name="user_type" class="form-control form-select att-filter-select" data-placeholder="Person type">
                  <option value="employee" {{ $userType === 'employee' ? 'selected' : '' }}>Employees</option>
                  <option value="rider" {{ $userType === 'rider' ? 'selected' : '' }}>Riders</option>
                </select>
              </div>
              <div class="rider-info-field">
                <label for="fMonth">Month</label>
                <input type="month" id="fMonth" name="date" class="form-control" value="{{ $date->format('Y-m') }}">
              </div>
              <div class="rider-info-field">
                <label for="fDate">Date</label>
                <input type="date" id="fDate" name="filter_date" class="form-control" value="{{ $filterDate }}">
              </div>
              <div class="att-filter-range">
                <div class="rider-info-field">
                  <label for="fFrom">From</label>
                  <input type="date" id="fFrom" name="from_date" class="form-control" value="{{ $fromDate }}">
                </div>
                <div class="rider-info-field">
                  <label for="fTo">To</label>
                  <input type="date" id="fTo" name="to_date" class="form-control" value="{{ $toDate }}">
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Assignment</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="fUser" id="fUserLabel">{{ $personLabel }}</label>
                <select id="fUser" name="user_id" class="form-control form-select att-filter-select" data-placeholder="All {{ strtolower($personLabel) }}s">
                  <option value="all">All {{ strtolower($personLabel) }}s</option>
                  @foreach(($filterUsers ?? $users ?? collect()) as $u)
                    <option value="{{ $u->id }}" {{ (string) $usersId === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}{{ !empty($u->employee_id) ? ' ('.$u->employee_id.')' : (!empty($u->rider_id) ? ' ('.$u->rider_id.')' : '') }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field" id="fProjectWrap" @if($userType !== 'rider') hidden @endif>
                <label for="fProject">Project</label>
                <select id="fProject" name="project_id" class="form-control form-select att-filter-select" data-placeholder="All Projects" @if($userType !== 'rider') disabled @endif>
                  <option value="">All Projects</option>
                  @foreach(($projects ?? collect()) as $project)
                    <option value="{{ $project->id }}" {{ (string) ($projectId ?? '') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field" id="fFleetWrap" @if($userType !== 'rider') hidden @endif>
                <label for="fFleet">Fleet Supervisor</label>
                <select id="fFleet" name="fleet_supervisor" class="form-control form-select att-filter-select" data-placeholder="All Supervisors" @if($userType !== 'rider') disabled @endif>
                  <option value="">All Supervisors</option>
                  @foreach(($fleetSupervisors ?? collect()) as $supervisor)
                    <option value="{{ $supervisor }}" {{ (string) ($fleetSupervisor ?? '') === (string) $supervisor ? 'selected' : '' }}>{{ $supervisor }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field" id="fBranchWrap" @if($userType !== 'employee' || $branchTabs->isEmpty()) hidden @endif>
                <label for="fBranch">Branch</label>
                <select id="fBranch" name="branch_id" class="form-control form-select att-filter-select" data-placeholder="All Branches" @if($userType !== 'employee') disabled @endif>
                  <option value="">All Branches</option>
                  @foreach($branchTabs as $tab)
                    <option value="{{ $tab['id'] }}" {{ (int) $selectedBranchId === (int) $tab['id'] ? 'selected' : '' }}>{{ $tab['name'] }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="fStatus">Mark status</label>
                <select id="fStatus" name="status" class="form-control form-select att-filter-select" data-placeholder="All statuses">
                  <option value="">All</option>
                  @foreach(['present'=>'Present','late'=>'Late','absent'=>'Absent','on leave'=>'Leave','half day'=>'Half day','weekend'=>'Weekend','unmarked'=>'Not marked'] as $val => $lab)
                    <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $lab }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('attendance.summary', ['user_type' => $userType]) }}" class="rider-btn" id="attFilterReset">Reset</a>
        <button type="submit" class="rider-btn">Apply</button>
      </div>
    </form>
  </div>
</div>

@push('page-scripts')
<script>
(function () {
  const root = document.getElementById('attDemo');
  if (!root) return;
  const upsertUrl = root.dataset.upsert;
  const clearUrl = root.dataset.clear;
  const csrf = root.dataset.csrf;
  const userType = root.dataset.userType;
  const usersUrlTpl = root.dataset.usersUrl || '';
  let cur = null;

  const toast = (msg) => {
    const el = document.getElementById('attToast');
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(() => el.classList.remove('show'), 2200);
  };

  // Actions menu
  const actBtn = document.getElementById('attActBtn');
  const actMenu = document.getElementById('attActMenu');
  const actDd = actBtn ? actBtn.closest('.rl-dd') : null;
  if (actBtn && actMenu) {
    actBtn.addEventListener('click', function () {
      const open = actMenu.hidden;
      actMenu.hidden = !open;
      actBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      actBtn.classList.toggle('is-open', open);
      actDd?.classList.toggle('is-open', open);
    });
    const closeActMenu = () => {
      actMenu.hidden = true;
      actBtn.setAttribute('aria-expanded', 'false');
      actBtn.classList.remove('is-open');
      actDd?.classList.remove('is-open');
    };
    document.addEventListener('click', function (e) {
      if (actBtn.contains(e.target) || actMenu.contains(e.target)) return;
      closeActMenu();
    });
    document.getElementById('attImpBtn')?.addEventListener('click', closeActMenu);
  }

  // Project ticker: drag / wheel + click to filter
  const tk = document.getElementById('rlTicker');
  const track = document.getElementById('rlTrack');
  if (tk && track && track.querySelector('.rl-card')) {
    // Fill viewport with cloned cards so the slider never shows empty space
    if (window.RlTicker && typeof window.RlTicker.fill === 'function') {
      window.RlTicker.fill(tk, track);
    }
    let down = false, moved = false, sx = 0, baseX = 0, half = 0;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const measure = () => { half = track.scrollWidth / 2; };
    measure();
    window.addEventListener('resize', () => {
      if (window.RlTicker && typeof window.RlTicker.fill === 'function') {
        window.RlTicker.fill(tk, track);
      }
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
      if (url.searchParams.get('project_id') === String(projectId)) {
        url.searchParams.delete('project_id');
      } else {
        url.searchParams.set('project_id', String(projectId));
      }
      url.searchParams.set('user_type', 'rider');
      url.searchParams.delete('page');
      window.location.href = url.toString();
    }, true);
  }

  // Quick search
  document.getElementById('attQuickSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#attBody tr[data-name]').forEach(tr => {
      const hay = (tr.dataset.name || '') + ' ' + (tr.dataset.code || '');
      tr.style.display = !q || hay.includes(q) ? '' : 'none';
    });
  });

  // Project dropdown (roster-style, fixed so parents can't clip it)
  (function () {
    const wrap = document.getElementById('attPj');
    const btn = document.getElementById('attPjBtn');
    const menu = document.getElementById('attPjMenu');
    if (!wrap || !btn || !menu) return;
    const place = () => {
      const r = btn.getBoundingClientRect();
      const w = Math.max(220, r.width);
      const left = Math.min(r.left, Math.max(8, window.innerWidth - w - 8));
      let top = r.bottom + 4;
      if (top + 200 > window.innerHeight - 8) {
        top = Math.max(8, r.top - Math.min(280, menu.scrollHeight || 200) - 4);
      }
      menu.style.top = top + 'px';
      menu.style.left = left + 'px';
      menu.style.minWidth = w + 'px';
    };
    const close = () => {
      wrap.classList.remove('open');
      menu.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    };
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const open = wrap.classList.toggle('open');
      menu.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) place();
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('#attPj')) close();
    });
    window.addEventListener('resize', () => {
      if (wrap.classList.contains('open')) place();
    });
    window.addEventListener('scroll', () => {
      if (wrap.classList.contains('open')) place();
    }, true);
  })();

  // Filter sidebar + Select2
  const ov = document.getElementById('attFilterOv');
  const drawer = document.getElementById('attFilterSidebar');
  const filterBtn = document.getElementById('attFilterBtn');
  const fPersonType = document.getElementById('fPersonType');
  const fUser = document.getElementById('fUser');
  const fUserLabel = document.getElementById('fUserLabel');
  const fBranchWrap = document.getElementById('fBranchWrap');
  const fProjectWrap = document.getElementById('fProjectWrap');
  const fFleetWrap = document.getElementById('fFleetWrap');
  const fProject = document.getElementById('fProject');
  const fFleet = document.getElementById('fFleet');
  const fBranch = document.getElementById('fBranch');
  const fStatus = document.getElementById('fStatus');
  const $ = window.jQuery;
  const hasSelect2 = !!( $ && $.fn && $.fn.select2 );
  const allFilterSelects = () => [fPersonType, fUser, fStatus, fBranch, fProject, fFleet];

  const destroySelect2 = (el) => {
    if (!hasSelect2 || !el) return;
    const $el = $(el);
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.select2('destroy');
    }
    $el.next('.select2-container').remove();
  };

  const initFilterSelect2 = (els) => {
    if (!hasSelect2) return;
    (els || []).forEach((el) => {
      if (!el || el.disabled || el.closest('[hidden]')) return;
      destroySelect2(el);
      const $el = $(el);
      $el.select2({
        width: '100%',
        allowClear: el.id !== 'fPersonType',
        placeholder: $el.data('placeholder') || 'Select',
        dropdownParent: $(drawer || document.body),
        dropdownCssClass: 'att-filter-select2-dropdown',
        minimumResultsForSearch: el.id === 'fStatus' || el.id === 'fPersonType' ? 8 : 0,
      });
    });
  };

  const setRiderEmployeeFields = (type) => {
    const isRider = type === 'rider';
    const isEmployee = type === 'employee';
    if (fBranchWrap) fBranchWrap.hidden = !isEmployee;
    if (fProjectWrap) fProjectWrap.hidden = !isRider;
    if (fFleetWrap) fFleetWrap.hidden = !isRider;
    if (fBranch) {
      fBranch.disabled = !isEmployee;
      if (!isEmployee) fBranch.value = '';
    }
    if (fProject) {
      fProject.disabled = !isRider;
      if (!isRider) fProject.value = '';
    }
    if (fFleet) {
      fFleet.disabled = !isRider;
      if (!isRider) fFleet.value = '';
    }
  };

  const openFilter = () => {
    ov?.classList.add('show');
    drawer?.classList.add('open');
    filterBtn?.classList.add('is-open');
    setTimeout(() => initFilterSelect2(allFilterSelects()), 30);
  };
  const closeFilter = () => {
    ov?.classList.remove('show');
    drawer?.classList.remove('open');
    filterBtn?.classList.remove('is-open');
  };
  filterBtn?.addEventListener('click', openFilter);
  document.getElementById('attFilterClose')?.addEventListener('click', closeFilter);
  ov?.addEventListener('click', closeFilter);

  const loadFilterPeople = async (type, keepSelected) => {
    if (!fUser || !usersUrlTpl) return;
    const label = type === 'rider' ? 'Rider' : 'Employee';
    if (fUserLabel) fUserLabel.textContent = label;
    setRiderEmployeeFields(type);
    const selected = keepSelected ? (hasSelect2 ? $(fUser).val() : fUser.value) : 'all';
    destroySelect2(fUser);
    destroySelect2(fProject);
    destroySelect2(fFleet);
    destroySelect2(fBranch);
    fUser.innerHTML = '<option value="all">All ' + label.toLowerCase() + 's</option>';
    fUser.setAttribute('data-placeholder', 'All ' + label.toLowerCase() + 's');
    try {
      const res = await fetch(usersUrlTpl.replace('__TYPE__', encodeURIComponent(type)), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      const people = await res.json();
      (people || []).forEach((p) => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.name || ('#' + p.id);
        if (String(selected) === String(p.id)) opt.selected = true;
        fUser.appendChild(opt);
      });
      if (String(selected) === 'all') fUser.value = 'all';
    } catch (e) {
      toast('Could not load ' + label.toLowerCase() + 's');
    }
    initFilterSelect2(allFilterSelects());
  };

  if (hasSelect2) {
    $(fPersonType).on('change', function () {
      loadFilterPeople(this.value, false);
    });
  } else {
    fPersonType?.addEventListener('change', () => loadFilterPeople(fPersonType.value, false));
  }
  setRiderEmployeeFields(userType);
  initFilterSelect2(allFilterSelects());

  // Mark modal
  const markOv = document.getElementById('markOv');
  const markDlg = document.getElementById('markDlg');
  const markRiderFields = document.getElementById('markRiderFields');
  const markTotalOrders = document.getElementById('markTotalOrders');
  const markWorkingHours = document.getElementById('markWorkingHours');
  const markCancelled = document.getElementById('markCancelled');
  const markRejected = document.getElementById('markRejected');
  const markOntime = document.getElementById('markOntime');
  const markAutoTiming = document.getElementById('markAutoTiming');
  const markIn = document.getElementById('markIn');
  const markOut = document.getElementById('markOut');

  const isRiderMark = (refType) => (refType || userType) === 'rider';

  markAutoTiming?.addEventListener('change', () => {
    const val = markAutoTiming.value || '';
    if (!val.includes('|')) return;
    const [inn, out] = val.split('|');
    if (markIn) markIn.value = inn;
    if (markOut) markOut.value = out;
  });

  const fillRiderFields = (btn) => {
    if (!markRiderFields) return;
    const show = isRiderMark(btn?.dataset?.refType || userType);
    markRiderFields.hidden = !show;
    markDlg?.classList.toggle('wide', show);
    if (!show) return;
    markTotalOrders.value = btn.dataset.totalOrders ?? '';
    markWorkingHours.value = btn.dataset.workingHours ?? '';
    markCancelled.value = btn.dataset.cancelledOrders !== undefined && btn.dataset.cancelledOrders !== ''
      ? btn.dataset.cancelledOrders : '0';
    markRejected.value = btn.dataset.rejectedOrders !== undefined && btn.dataset.rejectedOrders !== ''
      ? btn.dataset.rejectedOrders : '0';
    markOntime.value = btn.dataset.ontimePct ?? '';
  };

  const readRiderMetrics = () => {
    const total = markTotalOrders?.value;
    const hours = markWorkingHours?.value;
    if (total === '' || hours === '') {
      throw new Error('Delivery orders and working hours are required for riders.');
    }
    return {
      total_orders: parseInt(total, 10) || 0,
      working_hours: parseFloat(hours) || 0,
      cancelled_orders: parseInt(markCancelled?.value || '0', 10) || 0,
      rejected_orders: parseInt(markRejected?.value || '0', 10) || 0,
      ontime_orders_percentage: markOntime?.value !== '' ? parseFloat(markOntime.value) : null,
    };
  };

  const openMark = (btn) => {
    cur = {
      btn,
      refId: btn.dataset.refId,
      refType: btn.dataset.refType || userType,
      date: btn.dataset.date,
      name: btn.dataset.name,
      status: btn.dataset.status || 'present',
    };
    document.getElementById('markSub').textContent = cur.name + ' · ' + cur.date;
    if (markIn) markIn.value = btn.dataset.checkIn || '';
    if (markOut) markOut.value = btn.dataset.checkOut || '';
    if (markAutoTiming) markAutoTiming.value = '';
    document.querySelectorAll('#markChips .chip').forEach(c => {
      c.classList.toggle('on', c.dataset.status === cur.status);
    });
    fillRiderFields(btn);
    markOv.classList.add('show');
  };
  const closeMark = () => { markOv.classList.remove('show'); cur = null; };
  document.getElementById('markClose')?.addEventListener('click', closeMark);
  markOv?.addEventListener('click', (e) => { if (e.target === markOv) closeMark(); });

  document.getElementById('attBody')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.cell');
    if (!btn) return;
    openMark(btn);
  });

  document.getElementById('markChips')?.addEventListener('click', (e) => {
    const chip = e.target.closest('.chip');
    if (!chip || !cur) return;
    cur.status = chip.dataset.status;
    document.querySelectorAll('#markChips .chip').forEach(c => c.classList.toggle('on', c === chip));
  });

  const letterFor = (status) => ({
    present: 'P', late: 'L', absent: 'A', 'on leave': 'V', 'half day': 'H', weekend: 'W'
  })[status] || '';
  const labelFor = (status) => ({
    present: 'Present', late: 'Late in', absent: 'Absent', 'on leave': 'Leave', 'half day': 'Half day', weekend: 'Weekend'
  })[status] || 'Not marked';

  const paintCell = (btn, attendance) => {
    const status = attendance?.status || '';
    const checkIn = attendance?.check_in || '';
    const checkOut = attendance?.check_out || '';
    const letter = letterFor(status);
    const label = labelFor(status);
    btn.dataset.status = status;
    btn.dataset.checkIn = checkIn;
    btn.dataset.checkOut = checkOut;
    if (attendance && Object.prototype.hasOwnProperty.call(attendance, 'total_orders')) {
      btn.dataset.totalOrders = attendance.total_orders ?? '';
      btn.dataset.workingHours = attendance.working_hours ?? '';
      btn.dataset.cancelledOrders = attendance.cancelled_orders ?? 0;
      btn.dataset.rejectedOrders = attendance.rejected_orders ?? 0;
      btn.dataset.ontimePct = attendance.ontime_orders_percentage ?? '';
    }
    if (!status) {
      btn.dataset.totalOrders = '';
      btn.dataset.workingHours = '';
      btn.dataset.cancelledOrders = '0';
      btn.dataset.rejectedOrders = '0';
      btn.dataset.ontimePct = '';
    }
    btn.className = 'cell att-blk ' + (letter || 'blank');
    const ordersVal = btn.dataset.totalOrders;
    const ordersN = ordersVal !== '' && ordersVal != null ? (parseInt(ordersVal, 10) || 0) : null;
    const showOrders = btn.dataset.refType === 'rider' && ordersN !== null;
    btn.title = label
      + (checkIn ? ' · In ' + checkIn : '')
      + (checkOut ? ' · Out ' + checkOut : '')
      + (showOrders ? (' · ' + ordersN + ' orders') : '');
    if (!status) {
      btn.innerHTML = '<span class="att-blank">+</span>'
        + (showOrders ? ('<span class="att-ord e">📦 ' + ordersN + ' orders</span>') : '');
      return;
    }
    let html = '<b>' + label + '</b>';
    if (checkIn || checkOut) {
      html += '<small>' + (checkIn || '') + (checkIn && checkOut ? '–' : '') + (checkOut || '') + '</small>';
    }
    if (showOrders) {
      html += '<span class="att-ord">📦 ' + ordersN + ' orders</span>';
    }
    btn.innerHTML = html;
  };

  document.getElementById('markSave')?.addEventListener('click', async () => {
    if (!cur) return;
    let status = cur.status || 'present';
    const body = {
      ref_type: cur.refType,
      ref_id: cur.refId,
      date: cur.date,
      status,
      check_in: markIn?.value || null,
      check_out: markOut?.value || null,
    };
    try {
      if (isRiderMark(cur.refType)) {
        const metrics = readRiderMetrics();
        Object.assign(body, metrics);
        const orders = parseInt(metrics.total_orders ?? 0, 10) || 0;
        const hours = parseFloat(metrics.working_hours ?? 0) || 0;
        if (orders <= 0 && hours <= 0 && ['present', 'late', 'half day'].includes(String(status))) {
          status = 'absent';
          body.status = 'absent';
          cur.status = 'absent';
        }
      }
      const res = await fetch(upsertUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstErr || data.message || 'Save failed');
      }
      paintCell(cur.btn, data.attendance);
      toast('Attendance saved');
      closeMark();
    } catch (err) {
      toast(err.message || 'Error saving');
    }
  });

  document.getElementById('markClear')?.addEventListener('click', async () => {
    if (!cur) return;
    try {
      const res = await fetch(clearUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify({ ref_type: cur.refType, ref_id: cur.refId, date: cur.date }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.message || 'Clear failed');
      paintCell(cur.btn, {});
      toast('Attendance cleared');
      closeMark();
    } catch (err) {
      toast(err.message || 'Error clearing');
    }
  });

  // Favorites — same API as riders list (shared favorite_rider_ids)
  const favBase = root.dataset.toggleFavorite || '';
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('#attDemo [data-fav]');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (!favBase) return;
    fetch(favBase + '/' + btn.dataset.fav, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: new URLSearchParams({ _token: csrf }),
    })
      .then((r) => r.json())
      .then((data) => {
        if (!data.success) {
          toast(data.message || 'Could not update favorite');
          return;
        }
        btn.classList.toggle('on', !!data.favorited);
        btn.setAttribute('aria-label', data.favorited ? 'Remove from favorites' : 'Add to favorites');
        toast(data.message || (data.favorited ? 'Added to favorites' : 'Removed from favorites'));
      })
      .catch(() => toast('Could not update favorite'));
  });

  // Name hover card (photo → ID → name), same as riders list
  (function () {
    const tip = document.getElementById('riderHv');
    if (!tip) return;
    let hideT;
    const esc = (s) => String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
    const show = (a) => {
      clearTimeout(hideT);
      const photo = a.dataset.hvPhoto || '';
      const initials = esc(a.dataset.hvInitials || '');
      const av = photo
        ? `<img class="ava" src="${esc(photo)}" alt="">`
        : `<div class="ava ph">${initials}</div>`;
      tip.innerHTML = `<div class="rider-hv-card">${av}<div class="rider-hv-meta"><span class="idpill">${esc(a.dataset.hvId || '')}</span><div class="nm">${esc(a.dataset.hvName || '')}</div></div></div>`;
      const img = tip.querySelector('img.ava');
      if (img) {
        img.addEventListener('error', () => {
          const ph = document.createElement('div');
          ph.className = 'ava ph';
          ph.textContent = a.dataset.hvInitials || '';
          img.replaceWith(ph);
        }, { once: true });
      }
      tip.classList.add('show');
      tip.setAttribute('aria-hidden', 'false');
      const r = a.getBoundingClientRect();
      const tw = tip.offsetWidth || 176;
      const th = tip.offsetHeight || 210;
      let left = r.left;
      let top = r.bottom + 8;
      if (left + tw > window.innerWidth - 12) left = window.innerWidth - tw - 12;
      if (top + th > window.innerHeight - 12) top = r.top - th - 8;
      tip.style.left = Math.max(8, left) + 'px';
      tip.style.top = Math.max(8, top) + 'px';
    };
    const hide = () => {
      hideT = setTimeout(() => {
        tip.classList.remove('show');
        tip.setAttribute('aria-hidden', 'true');
      }, 120);
    };
    document.addEventListener('mouseover', (e) => {
      const a = e.target.closest('#attDemo .emp-name-link');
      if (a) show(a);
    });
    document.addEventListener('mouseout', (e) => {
      const a = e.target.closest('#attDemo .emp-name-link');
      if (a && !e.relatedTarget?.closest?.('.emp-hv')) hide();
    });
    tip.addEventListener('mouseenter', () => clearTimeout(hideT));
    tip.addEventListener('mouseleave', hide);
  })();
})();
if (location.hash === '#roster' && @json(($userType ?? 'employee') === 'rider')) {
  location.replace(@json(route('attendance.roster', array_filter(['project_id' => $projectId ?? null]))) + '#roster');
}
</script>
@endpush
@endcanany
@endsection
