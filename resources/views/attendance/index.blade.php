@extends('layouts.app')
@section('title', ucfirst($refType ?? request('ref_type', 'employee')) . ' Attendance Report')

@php
  $refType = $refType ?? request('ref_type', 'employee');
  $personLabel = $refType === 'rider' ? 'Rider' : 'Employee';
  $projectId = request('project_id');
  $fleetSupervisor = request('fleet_supervisor');
  $statusFilter = trim((string) request('status', ''));
  $insightCard = trim((string) ($insightCard ?? request('insight_card', '')));
  $viewMode = $viewMode ?? request('view_mode', 'month') ?: 'month';
  if (! in_array($viewMode, ['week', 'ten_days', 'month'], true)) {
    $viewMode = 'month';
  }
  $reportKpis = $reportKpis ?? ['total'=>0,'present'=>0,'late'=>0,'absent'=>0,'leave'=>0,'half'=>0,'weekend'=>0,'accident'=>0];
  $personSheets = $personSheets ?? [];
  $monthStart = $monthStart ?? now()->startOfMonth();
  $monthEnd = $monthEnd ?? now()->endOfMonth();
  $billingMonth = $billingMonth ?? ($monthStart instanceof \Carbon\Carbon ? $monthStart->format('Y-m') : now()->format('Y-m'));
  $filterFrom = request('from_date', $monthStart->format('Y-m-d'));
  $filterTo = request('to_date', $monthEnd->format('Y-m-d'));
  $billingCarbon = \Carbon\Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
  $rangeStart = \Carbon\Carbon::parse($filterFrom)->startOfDay();
  $rangeEnd = \Carbon\Carbon::parse($filterTo)->endOfDay();
  $prevWindowDate = match ($viewMode) {
    'week' => $rangeStart->copy()->subWeek()->format('Y-m-d'),
    'ten_days' => $rangeEnd->copy()->subDays(10)->format('Y-m-d'),
    default => $billingCarbon->copy()->subMonth()->format('Y-m-d'),
  };
  $nextWindowDate = match ($viewMode) {
    'week' => $rangeStart->copy()->addWeek()->format('Y-m-d'),
    'ten_days' => $rangeEnd->copy()->addDays(10)->format('Y-m-d'),
    default => $billingCarbon->copy()->addMonth()->format('Y-m-d'),
  };
  $rangePillLbl = $viewMode === 'month'
    ? $rangeStart->format('M Y')
    : ($rangeStart->format('D, M j') . ' – ' . $rangeEnd->format('D, M j'));
  $maxOffPerDay = (int) ($maxOffPerDay ?? 0);
  $onlineCapacity = (int) ($onlineCapacity ?? 0);
  $baseQuery = array_filter([
      'ref_type' => $refType,
      'project_id' => $projectId ?: null,
      'fleet_supervisor' => $fleetSupervisor ?: null,
      'billing_month' => $viewMode === 'month' ? $billingMonth : null,
      'from_date' => $filterFrom,
      'to_date' => $filterTo,
      'status' => $refType !== 'rider' && $statusFilter !== '' ? $statusFilter : null,
      'insight_card' => $refType === 'rider' && $insightCard !== '' ? $insightCard : null,
      'view_mode' => $viewMode,
  ], fn ($v) => $v !== null && $v !== '');
  $q = function (array $overrides = []) use ($baseQuery) {
      $merged = array_merge($baseQuery, $overrides);
      return http_build_query(array_filter($merged, fn ($v) => $v !== null && $v !== ''));
  };
  $qWindow = function (string $mode, ?string $date = null) use ($q) {
      return $q([
          'view_mode' => $mode,
          'date' => $date ?: now()->format('Y-m-d'),
          'from_date' => null,
          'to_date' => null,
          'billing_month' => null,
          'force_calendar' => 1,
      ]);
  };
  $statusLetter = fn (?string $s) => match ($s) {
      'present' => 'P', 'late' => 'L', 'absent' => 'A', 'on leave' => 'V', 'half day' => 'H', 'weekend' => 'W', 'accident' => 'X', default => '',
  };
  $sheetDays = [];
  for ($d = $monthStart->copy(); $d->lte($monthEnd); $d->addDay()) {
      $sheetDays[] = [
          'date' => $d->format('Y-m-d'),
          'day' => $d->format('j'),
          'dow' => $d->format('D'),
          'weekend' => $d->isWeekend(),
      ];
  }
  $pill = function (int $n, string $bg, string $fg): string {
      if ($n < 1) {
          return '<span class="z">0</span>';
      }
      return '<span class="n" style="background:'.$bg.';color:'.$fg.'">'.$n.'</span>';
  };
  $foot = [
    'present' => collect($personSheets)->sum('present'),
    'late' => collect($personSheets)->sum('late'),
    'absent' => collect($personSheets)->sum('absent'),
    'leave' => collect($personSheets)->sum('leave'),
    'half' => collect($personSheets)->sum('half'),
    'weekend' => collect($personSheets)->sum('weekend'),
    'accident' => collect($personSheets)->sum('accident'),
    'orders' => collect($personSheets)->sum('orders'),
    'total' => collect($personSheets)->sum('total'),
    'hours' => collect($personSheets)->sum('hours'),
    'rejected' => collect($personSheets)->sum('rejected'),
    'delivered' => collect($personSheets)->sum('delivered'),
    'valid' => collect($personSheets)->sum('valid'),
    'invalid' => collect($personSheets)->sum('invalid'),
    'off' => collect($personSheets)->sum('off'),
  ];
  $rptFc = collect([
    $refType !== 'rider' && $statusFilter !== '' ? $statusFilter : null,
    $refType === 'rider' && $insightCard !== '' ? $insightCard : null,
    $projectId ?: null,
    $fleetSupervisor ?: null,
    request('from_date') ?: null,
    request('to_date') ?: null,
    request('billing_month') ?: null,
  ])->filter()->count();
  $selectedProjectName = null;
  if ($refType === 'rider' && $projectId) {
    $selectedProjectName = optional(($projects ?? collect())->firstWhere('id', (int) $projectId))->name
      ?: ('Project #' . $projectId);
  }
  $summaryInsightCards = $summaryInsightCards ?? [];
  $summaryStatLabels = [
    'off2' => 'Off 2-3 Days',
    'off4' => 'Off 4-5 Days',
    'off6' => 'Off 6+ Days',
    'low_hours' => 'Under 10 Hours',
    'low_orders' => 'Under 15 Orders',
  ];
  $summaryStatClass = [
    'off2' => 'is-warning',
    'off4' => 'is-warning',
    'off6' => 'is-danger',
    'low_hours' => 'is-warning',
    'low_orders' => 'is-warning',
  ];
  if ($refType === 'rider') {
    $bannerStats = [];
    foreach ($summaryInsightCards as $card) {
      $key = (string) ($card['key'] ?? '');
      $bannerStats[] = [
        'key' => $key,
        'label' => $summaryStatLabels[$key] ?? ($card['title'] ?? 'Metric'),
        'n' => (int) ($card['count'] ?? 0),
        'class' => $summaryStatClass[$key] ?? '',
      ];
    }
  } else {
    $bannerStats = [
      ['key' => '', 'label' => 'Total records', 'n' => (int) ($reportKpis['total'] ?? 0), 'class' => 'is-warning'],
      ['key' => 'present', 'label' => 'Present', 'n' => (int) ($reportKpis['present'] ?? 0), 'class' => 'is-success'],
      ['key' => 'late', 'label' => 'Late', 'n' => (int) ($reportKpis['late'] ?? 0), 'class' => 'is-warning'],
      ['key' => 'absent', 'label' => 'Absent', 'n' => (int) ($reportKpis['absent'] ?? 0), 'class' => 'is-danger'],
      ['key' => 'on leave', 'label' => 'On leave', 'n' => (int) ($reportKpis['leave'] ?? 0), 'class' => 'is-info'],
      ['key' => 'weekend', 'label' => 'Weekend', 'n' => (int) ($reportKpis['weekend'] ?? 0), 'class' => 'is-info'],
    ];
  }
  $exportUrl = safe_route('attendance.export', $baseQuery, 'attendance/export');
  $favoriteIds = collect(auth()->user()->favorite_rider_ids ?? [])->map(fn ($id) => (int) $id)->all();
  $toggleFavoriteBase = $refType === 'rider'
    ? preg_replace('#/0$#', '', route('riders.toggleFavorite', ['id' => 0]))
    : '';
  if ($refType === 'rider' && ! empty($favoriteIds)) {
    usort($personSheets, function ($a, $b) use ($favoriteIds) {
      $af = in_array((int) ($a['ref_id'] ?? 0), $favoriteIds, true) ? 1 : 0;
      $bf = in_array((int) ($b['ref_id'] ?? 0), $favoriteIds, true) ? 1 : 0;
      if ($af !== $bf) {
        return $bf <=> $af;
      }
      return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
    });
  }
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
  .att-demo.module-list a.rl-btn.is-active svg { color: #fff !important; }
  .att-demo.module-list a.rl-btn.is-active::after {
    border-bottom-color: #F2A900;
    border-left-color: #1E4B8E;
    border-right-color: #1E4B8E;
  }
  .att-demo .rl-btn .cnt {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 18px; height: 18px; padding: 0 5px; margin-left: 4px;
    border-radius: 999px; background: #1f4fbf; color: #fff;
    font-size: 11px; font-weight: 700; line-height: 1;
  }
  .att-demo .rl-chip a {
    border: 0; background: transparent; color: inherit;
    font-size: 16px; line-height: 1; padding: 0 2px; text-decoration: none; cursor: pointer;
  }
  .att-demo .nb-wave-stack > .sheet { margin-top: 0 !important; border-top: 0; }
  .att-demo .rpt-viewbar {
    display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
    padding: 10px 14px; border-bottom: 1px solid var(--line2, #e8eef8);
    position: relative; z-index: 40; overflow: visible;
  }
  .att-demo .rpt-viewbar .att-sheet-actions { margin-left: auto; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .att-demo .rpt-lim {
    font: 600 11.5px "Public Sans", system-ui, sans-serif; color: #475569;
    background: #fff; border: 1px solid #dbe5f3; border-radius: 8px; padding: 6px 10px; white-space: nowrap;
  }
  .att-demo .rpt-lim b { color: #1e3a8a; }
  body > .select2-container { z-index: 12000 !important; }
  body > .select2-container .select2-dropdown { z-index: 12001 !important; }
  #attReportFilterSidebar .select2-container { width: 100% !important; }
  #attReportFilterOv.filter-overlay { z-index: 11050; }
  #attReportFilterSidebar .riders-filter-ft button.rider-btn[type="submit"] {
    background: linear-gradient(90deg, #2F5FCF 0%, #3B7BE6 55%, #5B93F0 100%);
    border-color: #2F5FCF; color: #fff !important;
  }
  #attReportFilterSidebar .riders-filter-ft button.rider-btn[type="submit"]::after {
    border-bottom-color: #1E4B8E; border-left-color: #1E4B8E; border-right-color: #1E4B8E;
  }
</style>
@endpush

@section('content')
@canany(['employees_attendance_view', 'riders_attendance_view'])
<div class="module-list att-demo{{ ($refType ?? '') === 'rider' ? ' rider-btn-eq' : '' }}"
     id="attReportDemo"
     data-csrf="{{ csrf_token() }}"
     data-toggle-favorite="{{ $toggleFavoriteBase }}">
  <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>

  <div class="rl-wrap">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @if($refType === 'rider')
        <a class="rl-btn" href="{{ route('attendance.roster', array_filter(['project_id' => $projectId])) }}#roster">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
          </svg>
          Activities
        </a>
        @endif
        <a class="rl-btn" href="{{ route('attendance.summary', array_filter(['user_type' => $refType, 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
          </svg>
          Attendance
        </a>
        <a class="rl-btn is-active" href="{{ route('attendance.index', array_filter(['ref_type' => $refType, 'project_id' => $projectId])) }}" aria-current="page">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M7 15l4-4 3 3 5-6" />
          </svg>
          Report
        </a>
        @if($selectedProjectName)
        <span class="rl-chip">
          <span>{{ $selectedProjectName }}</span>
          <a href="{{ route('attendance.index') }}?{{ $q(['project_id' => null]) }}" aria-label="Clear project filter">×</a>
        </span>
        @endif
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="reportQuickSearch" type="search" placeholder="Quick Search..." aria-label="Quick search">
        @canany(['employees_attendance_create', 'riders_attendance_create'])
        <a class="rl-btn" href="{{ route('attendance.import', array_filter(['ref_type' => $refType, 'project_id' => $projectId])) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <path d="M17 8l-5-5-5 5" />
            <path d="M12 3v12" />
          </svg>
          Import
        </a>
        @endcanany
        <button type="button" class="rl-btn" id="attReportFilterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
          <span class="cnt" @if($rptFc < 1) hidden @endif>{{ $rptFc }}</span>
        </button>
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" id="attStatsBanner" aria-label="{{ $personLabel }} attendance report">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-chart-bar"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">{{ $personLabel }} Attendance Report</h2>
            <p class="nb-wave-banner__sub">{{ $rangePillLbl }} · {{ $filterFrom }} → {{ $filterTo }}</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          @foreach($bannerStats as $stat)
            @php
              if ($refType === 'rider') {
                $isOn = $insightCard !== '' && $insightCard === $stat['key'];
                $href = $isOn
                  ? route('attendance.index') . '?' . $q(['insight_card' => null])
                  : route('attendance.index') . '?' . $q(['insight_card' => $stat['key']]);
              } else {
                $isOn = ($stat['key'] === '' && $statusFilter === '') || ($stat['key'] !== '' && $statusFilter === $stat['key']);
                $href = ($stat['key'] === '' || $isOn)
                  ? route('attendance.index') . '?' . $q(['status' => null])
                  : route('attendance.index') . '?' . $q(['status' => $stat['key']]);
              }
            @endphp
            <a class="nb-wave-banner__stat {{ $stat['class'] }}{{ $isOn ? ' is-on' : '' }}" href="{{ $href }}" title="{{ $stat['label'] }}">
              <div class="nb-wave-banner__stat-value">{{ number_format($stat['n']) }}</div>
              <div class="nb-wave-banner__stat-label">{{ $stat['label'] }}</div>
            </a>
          @endforeach
        </div>
      </div>

      <section class="sheet">
        <div class="rpt-viewbar viewbar">
          @if($refType === 'rider' && ($projects ?? collect())->isNotEmpty())
          <div class="att-pj" id="rptPj">
            <button type="button" class="pjb" id="rptPjBtn" aria-haspopup="true" aria-expanded="false">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5"/></svg>
              {{ $selectedProjectName ?: 'Projects' }}
              <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="pjm" id="rptPjMenu" hidden>
              <div class="pjh">Projects</div>
              <div class="pjrow{{ empty($projectId) ? ' on' : '' }}">
                <a class="pji" href="{{ route('attendance.index') }}?{{ $q(['project_id' => null]) }}">
                  Projects <small>all</small>
                </a>
              </div>
              @foreach(($projects ?? collect()) as $project)
              @php
                $isSel = (string) ($projectId ?? '') === (string) $project->id;
                $importUrl = route('attendance.import', array_filter([
                  'ref_type' => 'rider',
                  'project_id' => $project->id,
                ]));
              @endphp
              <div class="pjrow{{ $isSel ? ' on' : '' }}">
                <a class="pji" href="{{ route('attendance.index') }}?{{ $q(['project_id' => $project->id]) }}">
                  {{ $project->name }}
                </a>
                @canany(['employees_attendance_create', 'riders_attendance_create'])
                <a class="mimp" href="{{ $importUrl }}" title="Import attendance for {{ $project->name }}">
                  <i class="ti ti-upload"></i> Import
                </a>
                @endcanany
              </div>
              @endforeach
            </div>
          </div>
          <span class="rpt-lim" title="Max riders off on any one day = active riders ÷ 7, rounded up">
            Max off/day: <b>{{ $maxOffPerDay }}</b> · Online: <b>{{ $onlineCapacity }}</b>
          </span>
          @endif
          <div class="seg" role="tablist" aria-label="Date window">
            <a class="{{ $viewMode === 'week' ? 'on' : '' }}" href="{{ route('attendance.index') }}?{{ $qWindow('week') }}">1 Week</a>
            <a class="{{ $viewMode === 'ten_days' ? 'on' : '' }}" href="{{ route('attendance.index') }}?{{ $qWindow('ten_days') }}">10 Days</a>
            <a class="{{ $viewMode === 'month' ? 'on' : '' }}" href="{{ route('attendance.index') }}?{{ $qWindow('month') }}">Full Month</a>
          </div>
          <div class="att-sheet-actions" aria-label="Report actions">
            <a class="rl-btn" href="{{ $exportUrl }}" title="Export attendance report">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <path d="M7 10l5 5 5-5" />
                <path d="M12 15V3" />
              </svg>
              Export
            </a>
            <div class="range" aria-label="Date window navigation">
              <a class="nav prev" href="{{ route('attendance.index') }}?{{ $qWindow($viewMode, $prevWindowDate) }}" aria-label="Previous" title="Previous">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
              </a>
              <a class="pill go" href="{{ route('attendance.index') }}?{{ $qWindow($viewMode, now()->format('Y-m-d')) }}" title="Go to today">
                {{ $rangePillLbl }}
              </a>
              <a class="nav next" href="{{ route('attendance.index') }}?{{ $qWindow($viewMode, $nextWindowDate) }}" aria-label="Next" title="Next">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
              </a>
            </div>
          </div>
        </div>

        <div class="tablewrap" style="max-height:none">
          <table class="ar" id="reportTable">
            <thead>
              <tr>
                <th class="l stick sorting" data-k="name">{{ $personLabel }} <span class="ar">⇅</span></th>
                @if($refType === 'rider')
                <th class="sorting" data-k="date">Date <span class="ar">⇅</span></th>
                <th>Project</th>
                <th>Status</th>
                <th class="sorting" data-k="ontime">Ontime% <span class="ar">⇅</span></th>
                <th class="sorting" data-k="hours">HR <span class="ar">⇅</span></th>
                <th class="sorting" data-k="rejected">Rejected <span class="ar">⇅</span></th>
                <th class="sorting" data-k="delivered">Delivered <span class="ar">⇅</span></th>
                <th class="sorting" data-k="valid">Valid <span class="ar">⇅</span></th>
                <th class="sorting" data-k="invalid">Invalid <span class="ar">⇅</span></th>
                <th class="sorting" data-k="off">Off <span class="ar">⇅</span></th>
                @else
                <th>Status</th>
                <th class="sorting" data-k="orders">Orders <span class="ar">⇅</span></th>
                <th class="sorting" data-k="present">Present <span class="ar">⇅</span></th>
                <th class="sorting" data-k="late">Late <span class="ar">⇅</span></th>
                <th class="sorting" data-k="absent">Absent <span class="ar">⇅</span></th>
                <th class="sorting" data-k="leave">Leave <span class="ar">⇅</span></th>
                <th class="sorting" data-k="half">Half day <span class="ar">⇅</span></th>
                <th class="sorting" data-k="weekend">Weekend <span class="ar">⇅</span></th>
                <th class="sorting" data-k="accident">Accident <span class="ar">⇅</span></th>
                <th class="sorting" data-k="total">Total Days <span class="ar">⇅</span></th>
                <th class="sorting" data-k="pct">Attendance % <span class="ar">⇅</span></th>
                @endif
              </tr>
            </thead>
            <tbody id="reportBody">
              @forelse($personSheets as $i => $row)
                @php
                  $initials = collect(preg_split('/\s+/', trim((string) ($row['name'] ?? ''))))
                    ->filter()
                    ->take(2)
                    ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
                    ->implode('');
                  $initials = $initials !== '' ? $initials : ($refType === 'rider' ? 'R' : 'E');
                  $personCode = trim((string) ($row['code'] ?? ''));
                  $profileUrl = $row['ref_type'] === 'employee'
                    ? safe_route('employees.show', ['employee' => $row['ref_id']], 'employees/{id}')
                    : safe_route('riders.show', ['rider' => $row['ref_id']], 'riders/{id}');
                  $photoUrl = !empty($row['photo']) ? $row['photo'] : null;
                  $pct = (int) ($row['pct'] ?? 0);
                  $pctColor = $pct >= 85 ? '#1E8E4E' : ($pct >= 70 ? '#E59A1F' : '#D64535');
                  $supervisor = trim((string) ($row['fleet_supervisor'] ?? ''));
                  $designation = trim((string) ($row['designation'] ?? ''));
                  $orders = (int) ($row['orders'] ?? 0);
                  $projectName = trim((string) ($row['project'] ?? ''));
                  $ontime = (float) ($row['ontime'] ?? 0);
                  $ontimeColor = $ontime >= 90 ? '#1E8E4E' : ($ontime >= 70 ? '#E59A1F' : '#D64535');
                  $isFav = $refType === 'rider' && in_array((int) $row['ref_id'], $favoriteIds, true);
                  $empStatus = $refType === 'employee'
                    ? ['label' => 'Active']
                    : \App\Models\Riders::currentStatusDisplay($row['status'] ?? null, $row['display_status'] ?? null);
                  $empLabel = (string) ($empStatus['label'] ?? 'Active');
                  $empIsActive = str_contains(strtolower($empLabel), 'active')
                    && ! str_contains(strtolower($empLabel), 'inactive');
                @endphp
                <tr data-name="{{ strtolower($row['name'].' '.$row['code'].' '.$supervisor.' '.$designation.' '.$projectName) }}"
                    data-orders="{{ $orders }}"
                    data-present="{{ $row['present'] }}"
                    data-late="{{ $row['late'] }}"
                    data-absent="{{ $row['absent'] }}"
                    data-leave="{{ $row['leave'] }}"
                    data-half="{{ $row['half'] }}"
                    data-weekend="{{ $row['weekend'] }}"
                    data-accident="{{ $row['accident'] ?? 0 }}"
                    data-total="{{ $row['total'] }}"
                    data-pct="{{ $pct }}"
                    data-date="{{ $row['date_from'] ?? '' }}"
                    data-ontime="{{ $ontime }}"
                    data-hours="{{ $row['hours'] ?? 0 }}"
                    data-rejected="{{ $row['rejected'] ?? 0 }}"
                    data-delivered="{{ $row['delivered'] ?? 0 }}"
                    data-valid="{{ $row['valid'] ?? 0 }}"
                    data-invalid="{{ $row['invalid'] ?? 0 }}"
                    data-off="{{ $row['off'] ?? 0 }}">
                  <td class="l stick">
                    <div class="emp az-who">
                      @if($refType === 'rider')
                      <button type="button"
                              class="rl-star{{ $isFav ? ' on' : '' }}"
                              data-fav="{{ $row['ref_id'] }}"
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
                        <div class="emp-nm">
                          <a class="nm emp-name-link"
                             href="{{ $profileUrl }}"
                             @if($profileUrl) target="_blank" rel="noopener noreferrer" @endif
                             data-hv-id="{{ $personCode }}"
                             data-hv-name="{{ $row['name'] }}"
                             data-hv-photo="{{ $photoUrl ?? '' }}"
                             data-hv-initials="{{ $initials }}">{{ $row['name'] }}</a>
                          @if($supervisor !== '' || $designation !== '')
                            <div class="emp-meta-right">
                              @if($supervisor !== '')
                                <span class="emp-fs" title="Fleet supervisor">{{ $supervisor }}</span>
                              @endif
                              @if($designation !== '')
                                <span class="emp-desig" title="Designation">{{ $designation }}</span>
                              @endif
                            </div>
                          @endif
                        </div>
                        @if($personCode !== '')
                          <div class="emp-id">{{ $personCode }}</div>
                        @endif
                      </div>
                    </div>
                  </td>
                  @if($refType === 'rider')
                  <td>
                    @if(!empty($row['date_from']) && !empty($row['date_to']))
                      <div>{{ \Carbon\Carbon::parse($row['date_from'])->format('d M Y') }}</div>
                      <small>to {{ \Carbon\Carbon::parse($row['date_to'])->format('d M Y') }}</small>
                    @else
                      —
                    @endif
                  </td>
                  <td>{{ $projectName !== '' ? $projectName : '—' }}</td>
                  <td class="stc">
                    @include('riders._status_badges', [
                      'current' => $empStatus,
                      'statusDays' => $row['employment_status_days'] ?? null,
                      'statusChangedAt' => $row['last_employment_status_change_date'] ?? null,
                      'wrapperClass' => 'rl-status-wrap',
                    ])
                  </td>
                  <td>
                    @if($ontime > 0)
                      <span class="rpt-box rpt-box--pct" style="color:{{ $ontimeColor }}">{{ rtrim(rtrim(number_format($ontime, 2), '0'), '.') }}%</span>
                    @else
                      <span class="z">—</span>
                    @endif
                  </td>
                  <td>{{ number_format((float) ($row['hours'] ?? 0), 2) }}</td>
                  <td><span class="rpt-box rpt-box--absent">{!! $pill((int) ($row['rejected'] ?? 0), '#FDECEC', '#B42318') !!}</span></td>
                  <td>
                    <span class="rpt-box rpt-box--orders{{ ((int) ($row['delivered'] ?? 0)) < 1 ? ' is-empty' : '' }}">
                      @if(((int) ($row['delivered'] ?? 0)) > 0){{ number_format((int) $row['delivered']) }}@else<span class="z">0</span>@endif
                    </span>
                  </td>
                  <td><span class="rpt-box rpt-box--present">{!! $pill((int) ($row['valid'] ?? 0), '#E7F6EC', '#17663A') !!}</span></td>
                  <td><span class="rpt-box rpt-box--absent">{!! $pill((int) ($row['invalid'] ?? 0), '#FDECEC', '#B42318') !!}</span></td>
                  <td><span class="rpt-box rpt-box--weekend">{!! $pill((int) ($row['off'] ?? 0), '#F3F4F7', '#5B6478') !!}</span></td>
                  @else
                  <td class="stc">
                      <span class="stpill" style="background:{{ $empIsActive ? '#E7F6EC' : '#F3F4F7' }};color:{{ $empIsActive ? '#17663A' : '#5B6478' }}">
                        <i style="background:{{ $empIsActive ? '#2E9E5B' : '#8A93A6' }}"></i>{{ $empLabel }}
                      </span>
                  </td>
                  <td>
                    <span class="rpt-box rpt-box--orders{{ $orders < 1 ? ' is-empty' : '' }}">
                      @if($orders > 0)📦 {{ number_format($orders) }}@else<span class="z">0</span>@endif
                    </span>
                  </td>
                  <td><span class="rpt-box rpt-box--present">{!! $pill((int) $row['present'], '#E7F6EC', '#17663A') !!}</span></td>
                  <td><span class="rpt-box rpt-box--late">{!! $pill((int) $row['late'], '#FFF3DF', '#8A4B00') !!}</span></td>
                  <td><span class="rpt-box rpt-box--absent">{!! $pill((int) $row['absent'], '#FDECEC', '#B42318') !!}</span></td>
                  <td><span class="rpt-box rpt-box--leave">{!! $pill((int) $row['leave'], '#E0F2FE', '#075985') !!}</span></td>
                  <td><span class="rpt-box rpt-box--half">{!! $pill((int) $row['half'], '#E9EEFF', '#1F3FD1') !!}</span></td>
                  <td><span class="rpt-box rpt-box--weekend">{!! $pill((int) $row['weekend'], '#F3F4F7', '#5B6478') !!}</span></td>
                  <td><span class="rpt-box rpt-box--accident">{!! $pill((int) ($row['accident'] ?? 0), '#FFEDD5', '#9A3412') !!}</span></td>
                  <td><span class="rpt-box rpt-box--total">{{ (int) $row['total'] }}</span></td>
                  <td>
                    <button type="button" class="pctbtn rpt-box rpt-box--pct" data-sheet-idx="{{ $i }}" title="Open monthly attendance sheet">
                      <span class="b"><i style="width:{{ $pct }}%;background:{{ $pctColor }}"></i></span>
                      <span style="color:{{ $pctColor }}">{{ $pct }}%</span>
                    </button>
                  </td>
                  @endif
                </tr>
              @empty
                <tr><td colspan="{{ $refType === 'rider' ? 11 : 12 }}" class="empty">{{ $refType === 'rider' ? 'No rider summary records for these filters.' : 'No attendance records for these filters.' }}</td></tr>
              @endforelse
            </tbody>
            @if(count($personSheets))
            <tfoot>
              <tr>
                <td class="l stick">Total ({{ $refType === 'rider' ? collect($personSheets)->pluck('ref_id')->unique()->count() : count($personSheets) }} {{ \Illuminate\Support\Str::plural($refType === 'rider' ? 'rider' : 'employee', $refType === 'rider' ? collect($personSheets)->pluck('ref_id')->unique()->count() : count($personSheets)) }})</td>
                @if($refType === 'rider')
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td>{{ number_format((float) $foot['hours'], 2) }}</td>
                <td>{{ $foot['rejected'] }}</td>
                <td>{{ $foot['delivered'] }}</td>
                <td>{{ $foot['valid'] }}</td>
                <td>{{ $foot['invalid'] }}</td>
                <td>{{ $foot['off'] }}</td>
                @else
                <td></td>
                <td>{{ $foot['orders'] }}</td>
                <td>{{ $foot['present'] }}</td>
                <td>{{ $foot['late'] }}</td>
                <td>{{ $foot['absent'] }}</td>
                <td>{{ $foot['leave'] }}</td>
                <td>{{ $foot['half'] }}</td>
                <td>{{ $foot['weekend'] }}</td>
                <td>{{ $foot['accident'] }}</td>
                <td>{{ $foot['total'] }}</td>
                <td></td>
                @endif
              </tr>
            </tfoot>
            @endif
          </table>
        </div>
      </section>
    </div>
  </div>

  <div class="toast" id="attToast" role="status" aria-live="polite"></div>

  {{-- % sheet overlay --}}
  <div class="sheet-ov" id="pctSheetOv">
    <div class="ssw" role="dialog" aria-label="Attendance percentage sheet">
      <div class="ssbar">
        <button type="button" class="rl-btn" id="pctSheetWa" title="Share on WhatsApp">WhatsApp</button>
        <button type="button" class="rl-btn" id="pctSheetMail" title="Share by email">Email</button>
        <button type="button" class="rl-btn" id="pctSheetPrint">Print</button>
        <button type="button" class="rl-btn ghost" id="pctSheetClose">Close</button>
      </div>
      <div class="ss" id="pctSheetBody"></div>
    </div>
  </div>
</div>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="attReportFilterOv" class="filter-overlay"></div>
<div id="attReportFilterSidebar" class="filter-sidebar riders-filter-sidebar" role="dialog" aria-label="Filter Report">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Narrow the attendance report</span></div>
    <button type="button" class="btn-close" id="attReportFilterClose" aria-label="Close"></button>
  </div>
  <div class="filter-body">
    <form id="attReportFilterForm" class="rider-form-layout" method="GET" action="{{ route('attendance.index') }}" data-rfp-skip-lock="1">
      <input type="hidden" name="ref_type" value="{{ $refType }}">
      <input type="hidden" name="view_mode" value="{{ $viewMode }}">

      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Period</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="rBillingMonth">Billing Month</label>
                <input type="month" id="rBillingMonth" name="billing_month" class="form-control" value="{{ $billingMonth }}">
              </div>
              <div class="att-filter-range" style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                <div class="rider-info-field">
                  <label for="rFrom">From</label>
                  <input type="date" id="rFrom" name="from_date" class="form-control" value="{{ $filterFrom }}">
                </div>
                <div class="rider-info-field">
                  <label for="rTo">To</label>
                  <input type="date" id="rTo" name="to_date" class="form-control" value="{{ $filterTo }}">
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
              @if($refType === 'rider')
              <div class="rider-info-field">
                <label for="rProject">Project</label>
                <select id="rProject" name="project_id" class="form-control form-select att-filter-select" data-placeholder="All Projects">
                  <option value="">All Projects</option>
                  @foreach(($projects ?? collect()) as $project)
                    <option value="{{ $project->id }}" {{ (string) ($projectId ?? '') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="rider-info-field">
                <label for="rFleet">Fleet Supervisor</label>
                <select id="rFleet" name="fleet_supervisor" class="form-control form-select att-filter-select" data-placeholder="All Supervisors">
                  <option value="">All Supervisors</option>
                  @foreach(($fleetSupervisors ?? collect()) as $supervisor)
                    <option value="{{ $supervisor }}" {{ (string) ($fleetSupervisor ?? '') === (string) $supervisor ? 'selected' : '' }}>{{ $supervisor }}</option>
                  @endforeach
                </select>
              </div>
              @endif
              @if($refType !== 'rider')
              <div class="rider-info-field">
                <label for="rStatus">Status</label>
                <select id="rStatus" name="status" class="form-control form-select att-filter-select" data-placeholder="All statuses">
                  <option value="">All</option>
                  @foreach(['present'=>'Present','late'=>'Late','absent'=>'Absent','on leave'=>'Leave','half day'=>'Half day','weekend'=>'Weekend','accident'=>'Accident'] as $val => $lab)
                    <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $lab }}</option>
                  @endforeach
                </select>
              </div>
              @endif
            </div>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('attendance.index', ['ref_type' => $refType]) }}" class="rider-btn" id="attReportFilterReset">Reset</a>
        <button type="submit" class="rider-btn">Apply</button>
      </div>
    </form>
  </div>
</div>

{{-- Keep bulk mark modal (existing behaviour) --}}
@canany(['employees_attendance_create', 'riders_attendance_create'])
<div class="modal fade" id="bulkAttendanceModal" tabindex="-1" aria-labelledby="bulkAttendanceModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bulkAttendanceModalLabel">Bulk Mark Attendance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="{{ route('attendance.bulk-mark') }}" method="POST" id="bulkAttendanceForm">
        @csrf
        <div class="modal-body">
          <div class="row mb-4">
            <div class="col-md-3">
              <label for="bulk_ref_type" class="form-label fw-bold">User Type <span class="text-danger">*</span></label>
              <select class="form-select select2-2" id="bulk_ref_type" name="ref_type" required>
                <option value="">-- Select User Type --</option>
                <option value="employee" {{ $refType === 'employee' ? 'selected' : '' }}>Employees</option>
                <option value="rider" {{ $refType === 'rider' ? 'selected' : '' }}>Riders</option>
              </select>
            </div>
            <div class="col-md-3">
              <label for="userSelect" class="form-label fw-bold">Users</label>
              <select class="form-select select2-3" id="userSelect" style="max-width: 300px;" disabled>
                <option value="">Select user to add</option>
              </select>
            </div>
            <div class="col-md-3">
              <label for="bulk_date" class="form-label fw-bold">Date <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="bulk_date" name="date" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-3">
              <label for="default_status" class="form-label fw-bold">Default Status</label>
              <select class="form-select select2-2" id="default_status">
                <option value="present">Present</option>
                <option value="absent">Absent</option>
                <option value="late">Late</option>
                <option value="half-day">Half Day</option>
                <option value="weekend">Weekend</option>
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label fw-bold mb-0">Selected Users <span class="badge bg-secondary ms-2" id="selectedUsersCount">0</span></label>
            <div>
              <button type="button" class="btn btn-sm btn-outline-success" id="setAllPresent">All Present</button>
              <button type="button" class="btn btn-sm btn-outline-danger" id="setAllAbsent">All Absent</button>
              <button type="button" class="btn btn-sm btn-outline-warning" id="setGeneral">Set 10am - 6pm</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="removeAllUsers">Remove All</button>
            </div>
          </div>
          <div class="table-responsive" style="max-height: 400px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 4px;">
            <table class="table table-bordered mb-0" id="selectedUsersTable">
              <thead>
                <tr id="bulkAttendanceTableHead">
                  <th style="width:50px">#</th>
                  <th>User</th>
                  <th>Status</th>
                  <th>Check In</th>
                  <th>Check Out</th>
                  <th class="bulk-rider-order-col d-none">Project</th>
                  <th class="bulk-rider-order-col d-none">Total Orders</th>
                  <th class="bulk-rider-order-col d-none">Working Hours</th>
                  <th class="bulk-rider-order-col d-none">Cancelled</th>
                  <th class="bulk-rider-order-col d-none">Rejected</th>
                  <th>Notes</th>
                  <th style="width:80px">Action</th>
                </tr>
              </thead>
              <tbody id="selectedUsersBody">
                <tr id="noUsersRow">
                  <td colspan="12" class="text-center py-5" id="noUsersRowPlaceholder">
                    <h6 class="text-muted">No users selected</h6>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="d-flex justify-content-end gap-2 pt-3">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="submitBulkBtn" disabled>Save Attendance</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endcanany

@php
  $printCompanyName = optional(request()->attributes->get('company'))->name
    ?? optional(auth()->user()->company ?? null)->name
    ?? config('app.name', 'Company');
  $attSheetRangePayload = [
    'from' => $monthStart->format('d M Y'),
    'to' => $monthEnd->format('d M Y'),
    'month' => $monthStart->format('F Y'),
  ];
  $attPrintedAt = now()->format('d M Y, h:i A');
@endphp
@push('page-scripts')
<script>
window.__attPersonSheets = @json($personSheets);
window.__attSheetDays = @json($sheetDays);
window.__attSheetRange = @json($attSheetRangePayload);
window.__attCompanyName = @json($printCompanyName);
window.__attPrintedAt = @json($attPrintedAt);

(function () {
  const sheets = window.__attPersonSheets || [];
  const days = window.__attSheetDays || [];
  const range = window.__attSheetRange || {};
  const companyName = window.__attCompanyName || 'Company';
  const printedAt = window.__attPrintedAt || '';
  const letter = { present:'P', late:'L', absent:'A', 'on leave':'V', 'half day':'H', weekend:'W', accident:'X' };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  document.getElementById('reportQuickSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#reportBody tr[data-name]').forEach(tr => {
      tr.style.display = !q || (tr.dataset.name || '').includes(q) ? '' : 'none';
    });
  });

  (function bindReportSort() {
    const table = document.getElementById('reportTable');
    const tbody = document.getElementById('reportBody');
    if (!table || !tbody) return;
    let sortKey = 'name';
    let sortDir = 1;
    table.querySelectorAll('th.sorting').forEach(th => {
      th.addEventListener('click', () => {
        const key = th.dataset.k || 'name';
        if (sortKey === key) sortDir *= -1;
        else {
          sortKey = key;
          sortDir = key === 'name' ? 1 : -1;
        }
        table.querySelectorAll('th.sorting').forEach(h => h.classList.remove('on'));
        th.classList.add('on');
        const arrow = th.querySelector('.ar');
        if (arrow) arrow.textContent = sortDir > 0 ? '▲' : '▼';
        const rows = Array.from(tbody.querySelectorAll('tr[data-name]'));
        rows.sort((a, b) => {
          let av = a.dataset[sortKey] ?? '';
          let bv = b.dataset[sortKey] ?? '';
          if (sortKey === 'name' || sortKey === 'date') return String(av).localeCompare(String(bv)) * sortDir;
          return ((parseFloat(av) || 0) - (parseFloat(bv) || 0)) * sortDir;
        });
        rows.forEach(r => tbody.appendChild(r));
      });
    });
  })();

  (function bindReportFavorites() {
    const root = document.getElementById('attReportDemo');
    if (!root) return;
    const favBase = root.dataset.toggleFavorite || '';
    const csrf = root.dataset.csrf || '';
    const toastEl = document.getElementById('attToast');
    const toast = (msg) => {
      if (!toastEl) return;
      toastEl.textContent = msg;
      toastEl.classList.add('show');
      setTimeout(() => toastEl.classList.remove('show'), 2200);
    };
    root.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-fav]');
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
  })();

  (function bindReportProjectMenu() {
    const wrap = document.getElementById('rptPj');
    const btn = document.getElementById('rptPjBtn');
    const menu = document.getElementById('rptPjMenu');
    if (!wrap || !btn || !menu) return;
    const place = () => {
      const r = btn.getBoundingClientRect();
      const w = Math.max(220, r.width);
      const left = Math.min(r.left, Math.max(8, window.innerWidth - w - 8));
      let top = r.bottom + 4;
      if (top + 200 > window.innerHeight - 8) {
        top = Math.max(8, r.top - Math.min(280, menu.scrollHeight || 200) - 4);
      }
      menu.style.position = 'fixed';
      menu.style.top = top + 'px';
      menu.style.left = left + 'px';
      menu.style.minWidth = w + 'px';
      menu.style.zIndex = '12050';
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
      if (!e.target.closest('#rptPj')) close();
    });
    window.addEventListener('resize', () => {
      if (wrap.classList.contains('open')) place();
    });
    window.addEventListener('scroll', () => {
      if (wrap.classList.contains('open')) place();
    }, true);
  })();

  const filterOv = document.getElementById('attReportFilterOv');
  const filterSidebar = document.getElementById('attReportFilterSidebar');
  const $jq = window.jQuery;
  const hasSelect2 = !!( $jq && $jq.fn && $jq.fn.select2 );
  const initReportFilterSelect2 = () => {
    if (!hasSelect2 || !filterSidebar) return;
    filterSidebar.querySelectorAll('select.att-filter-select').forEach((el) => {
      const $el = $jq(el);
      if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
      $el.next('.select2-container').remove();
      $el.select2({
        width: '100%',
        allowClear: true,
        placeholder: $el.data('placeholder') || 'All',
        dropdownParent: $jq(filterSidebar),
        dropdownCssClass: 'att-filter-select2-dropdown',
        minimumResultsForSearch: 8,
      });
    });
  };
  const openReportFilter = () => {
    filterOv?.classList.add('show');
    filterSidebar?.classList.add('open');
    setTimeout(initReportFilterSelect2, 30);
  };
  const closeReportFilter = () => {
    filterOv?.classList.remove('show');
    filterSidebar?.classList.remove('open');
  };
  document.getElementById('attReportFilterBtn')?.addEventListener('click', openReportFilter);
  document.getElementById('attReportFilterClose')?.addEventListener('click', closeReportFilter);
  filterOv?.addEventListener('click', closeReportFilter);
  initReportFilterSelect2();

  const billingMonthInput = document.getElementById('rBillingMonth');
  const fromInput = document.getElementById('rFrom');
  const toInput = document.getElementById('rTo');
  const syncRangeFromBillingMonth = () => {
    const val = billingMonthInput?.value || '';
    if (!/^\d{4}-\d{2}$/.test(val)) return;
    const [y, m] = val.split('-').map(Number);
    const lastDay = new Date(y, m, 0).getDate();
    const mm = String(m).padStart(2, '0');
    if (fromInput) fromInput.value = `${y}-${mm}-01`;
    if (toInput) toInput.value = `${y}-${mm}-${String(lastDay).padStart(2, '0')}`;
  };
  billingMonthInput?.addEventListener('change', syncRangeFromBillingMonth);

  const sheetOv = document.getElementById('pctSheetOv');
  const sheetBody = document.getElementById('pctSheetBody');

  function buildWeekGrid(row) {
    const byDate = row.by_date || {};
    if (!days.length) return '<p style="text-align:center;color:#5B6478">No dates in range.</p>';

    const first = new Date(days[0].date + 'T00:00:00');
    const last = new Date(days[days.length - 1].date + 'T00:00:00');
    const start = new Date(first);
    start.setDate(start.getDate() - start.getDay()); // Sunday start
    const end = new Date(last);
    end.setDate(end.getDate() + (6 - end.getDay()));

    const dayMap = {};
    days.forEach(d => { dayMap[d.date] = d; });

    let html = '<table class="rpt-cal"><thead><tr>'
      + ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(d => `<th>${d}</th>`).join('')
      + '</tr></thead><tbody>';

    for (let cur = new Date(start); cur <= end; ) {
      html += '<tr>';
      for (let i = 0; i < 7; i++) {
        const y = cur.getFullYear();
        const m = String(cur.getMonth() + 1).padStart(2, '0');
        const d = String(cur.getDate()).padStart(2, '0');
        const key = `${y}-${m}-${d}`;
        const inRange = !!dayMap[key];
        const st = byDate[key] || '';
        let L = letter[st] || '';
        if (!L && inRange && dayMap[key].weekend) L = 'W';
        const mute = inRange ? '' : ' mute';
        html += `<td class="${mute}"><span class="dn">${cur.getDate()}</span>`
          + (L ? `<span class="mk ${L}">${L}</span>` : (inRange ? '<span class="mk" style="opacity:.35">–</span>' : ''))
          + '</td>';
        cur.setDate(cur.getDate() + 1);
      }
      html += '</tr>';
    }
    html += '</tbody></table>';
    return html;
  }

  let sheetCur = null;
  function sheetMsg(row) {
    const first = String(row.name || '').split(/\s+/)[0] || 'Employee';
    const period = range.month || ((range.from || '') + ' – ' + (range.to || ''));
    return `Dear ${first},\n\nYour attendance for ${period}:\nPresent: ${row.present}\nLate: ${row.late}\nAbsent: ${row.absent}\nLeave: ${row.leave}\nAttendance: ${row.pct}%\n\nPlease sign your monthly attendance sheet.\n${companyName}`;
  }
  function buildReportHtml(row) {
    sheetCur = row;
    return `
      <article class="rpt">
        <header class="rpt-head">
          <p class="rpt-co">${esc(companyName)}</p>
          <h1 class="rpt-title">Monthly Attendance Sheet</h1>
          <p class="rpt-sub">Period: ${esc(range.from)} – ${esc(range.to)}${range.month ? ' · ' + esc(range.month) : ''}</p>
        </header>
        <section class="rpt-meta">
          <div class="box"><span class="k">Employee</span><span class="v">${esc(row.name)}</span></div>
          <div class="box"><span class="k">ID / Code</span><span class="v">${esc(row.code || '—')}</span></div>
          <div class="box"><span class="k">Designation</span><span class="v">${esc(row.designation || '—')}</span></div>
          <div class="box"><span class="k">Attendance</span><span class="v pct">${esc(row.pct)}%</span></div>
        </section>
        <section class="rpt-stats">
          <div class="st"><b style="color:#1E4B8E">${row.orders || 0}</b><span>Orders</span></div>
          <div class="st"><b style="color:#17663A">${row.present}</b><span>Present</span></div>
          <div class="st"><b style="color:#8A4B00">${row.late}</b><span>Late</span></div>
          <div class="st"><b style="color:#B42318">${row.absent}</b><span>Absent</span></div>
          <div class="st"><b style="color:#075985">${row.leave}</b><span>Leave</span></div>
          <div class="st"><b style="color:#1F3FD1">${row.half}</b><span>Half day</span></div>
          <div class="st"><b style="color:#5B6478">${row.weekend}</b><span>Weekend</span></div>
        </section>
        ${buildWeekGrid(row)}
        <div class="rpt-leg">
          <span><i class="mk P" style="background:#E7F6EC;color:#17663A">P</i> Present</span>
          <span><i class="mk L" style="background:#FFF3DF;color:#8A4B00">L</i> Late</span>
          <span><i class="mk A" style="background:#FDECEC;color:#B42318">A</i> Absent</span>
          <span><i class="mk V" style="background:#E0F2FE;color:#075985">V</i> Leave</span>
          <span><i class="mk H" style="background:#E9EEFF;color:#1F3FD1">H</i> Half day</span>
          <span><i class="mk W" style="background:#F3F4F7;color:#5B6478">W</i> Weekend</span>
          <span><i style="background:#fff;border:1px dashed #C3CAD8;color:#8A93A6">–</i> Not marked</span>
        </div>
        <p class="rpt-note">I confirm that the attendance recorded above for this period is correct. Attendance % = (Present + Late + Half day) ÷ marked working days (excluding weekends).</p>
        <section class="rpt-sg">
          <div class="ln">Employee Signature<small>Name &amp; date</small></div>
          <div class="ln">Supervisor / HR<small>Name &amp; date</small></div>
          <div class="ln">Date<small>&nbsp;</small></div>
        </section>
        <p class="rpt-foot">Printed on ${esc(printedAt)} · ${esc(companyName)}</p>
      </article>`;
  }

  const printStyles = `
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    body { margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; color: #0F172A; background: #fff; }
    .no-print { display: none !important; }
    .rpt { width: 100%; }
    .rpt-head { text-align: center; border-bottom: 2.5pt solid #1F3FD1; padding-bottom: 8pt; margin-bottom: 10pt; }
    .rpt-co { font-size: 9pt; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #5B6478; margin: 0 0 3pt; }
    .rpt-title { margin: 0; font-size: 16pt; font-weight: 800; color: #0B1B4A; }
    .rpt-sub { margin: 3pt 0 0; font-size: 10pt; color: #5B6478; }
    .rpt-meta { display: table; width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 6pt; margin: 0 0 8pt -6pt; }
    .rpt-meta .box { display: table-cell; border: 1pt solid #D9DEE8; border-radius: 4pt; padding: 6pt 8pt; background: #F8FAFF; vertical-align: top; }
    .rpt-meta .k { display: block; font-size: 7.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #8A93A6; margin-bottom: 2pt; }
    .rpt-meta .v { font-size: 11pt; font-weight: 700; }
    .rpt-meta .pct { color: #1F3FD1; font-size: 16pt; }
    .rpt-stats { display: table; width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 5pt; margin: 0 0 8pt -5pt; }
    .rpt-stats .st { display: table-cell; border: 1pt solid #E4E8F0; border-radius: 4pt; padding: 5pt 3pt; text-align: center; background: #fff; }
    .rpt-stats .st b { display: block; font-size: 13pt; line-height: 1.1; margin-bottom: 1pt; }
    .rpt-stats .st span { font-size: 8pt; color: #5B6478; font-weight: 600; }
    .rpt-cal { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 8pt; }
    .rpt-cal th { background: #EEF2FF !important; color: #1E2A4A; font-size: 8.5pt; font-weight: 700; padding: 5pt 2pt; border: 1pt solid #C9D7F5; text-align: center; }
    .rpt-cal td { border: 1pt solid #D9DEE8; height: 42pt; vertical-align: top; padding: 3pt; background: #fff; }
    .rpt-cal td.mute { background: #F1F5F9 !important; }
    .rpt-cal .dn { font-size: 7.5pt; font-weight: 700; color: #8A93A6; display: block; margin-bottom: 2pt; }
    .rpt-cal .mk { display: inline-block; min-width: 18pt; padding: 1pt 4pt; border-radius: 3pt; font-size: 9pt; font-weight: 800; text-align: center; }
    .rpt-cal .mk.P, i.mk.P { background: #E7F6EC !important; color: #17663A !important; }
    .rpt-cal .mk.L, i.mk.L { background: #FFF3DF !important; color: #8A4B00 !important; }
    .rpt-cal .mk.A, i.mk.A { background: #FDECEC !important; color: #B42318 !important; }
    .rpt-cal .mk.V, i.mk.V { background: #E0F2FE !important; color: #075985 !important; }
    .rpt-cal .mk.H, i.mk.H { background: #E9EEFF !important; color: #1F3FD1 !important; }
    .rpt-cal .mk.W, i.mk.W { background: #F3F4F7 !important; color: #5B6478 !important; }
    .rpt-leg { font-size: 8pt; color: #3A4256; margin: 0 0 8pt; padding: 5pt 6pt; background: #F8FAFF; border: 1pt solid #E4E8F0; border-radius: 4pt; }
    .rpt-leg span { display: inline-block; margin-right: 10pt; }
    .rpt-leg i { display: inline-block; min-width: 14pt; padding: 1pt 3pt; border-radius: 3pt; font-style: normal; font-weight: 800; font-size: 8pt; margin-right: 2pt; text-align: center; }
    .rpt-note { font-size: 8pt; color: #5B6478; margin: 0 0 12pt; line-height: 1.35; }
    .rpt-sg { display: table; width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 18pt; margin: 6pt 0 0 -18pt; }
    .rpt-sg .ln { display: table-cell; border-top: 1pt solid #0F172A; padding-top: 4pt; font-size: 9pt; color: #3A4256; }
    .rpt-sg .ln small { display: block; color: #8A93A6; margin-top: 1pt; font-size: 7.5pt; }
    .rpt-foot { margin-top: 8pt; font-size: 7.5pt; color: #8A93A6; text-align: right; }
  `;

  const openSheet = (idx) => {
    const row = sheets[idx];
    if (!row || !sheetBody) return;
    sheetBody.innerHTML = buildReportHtml(row);
    sheetOv.classList.add('show');
  };
  document.getElementById('reportBody')?.addEventListener('click', (e) => {
    const btn = e.target.closest('.pctbtn');
    if (!btn) return;
    openSheet(parseInt(btn.dataset.sheetIdx, 10));
  });
  document.getElementById('pctSheetClose')?.addEventListener('click', () => sheetOv.classList.remove('show'));
  sheetOv?.addEventListener('click', (e) => { if (e.target === sheetOv) sheetOv.classList.remove('show'); });
  document.getElementById('pctSheetWa')?.addEventListener('click', () => {
    if (!sheetCur) return;
    window.open('https://wa.me/?text=' + encodeURIComponent(sheetMsg(sheetCur)), '_blank', 'noopener');
  });
  document.getElementById('pctSheetMail')?.addEventListener('click', () => {
    if (!sheetCur) return;
    const period = range.month || ((range.from || '') + ' – ' + (range.to || ''));
    location.href = 'mailto:?subject=' + encodeURIComponent('Attendance sheet – ' + period)
      + '&body=' + encodeURIComponent(sheetMsg(sheetCur));
  });
  document.getElementById('pctSheetPrint')?.addEventListener('click', () => {
    const html = sheetBody?.innerHTML || '';
    if (!html) return;

    let frame = document.getElementById('attPrintFrame');
    if (!frame) {
      frame = document.createElement('iframe');
      frame.id = 'attPrintFrame';
      frame.setAttribute('aria-hidden', 'true');
      frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
      document.body.appendChild(frame);
    }

    const doc = frame.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Attendance Report — ${esc(companyName)}</title><style>${printStyles}</style></head><body>${html}</body></html>`);
    doc.close();

    const triggerPrint = () => {
      try {
        frame.contentWindow.focus();
        frame.contentWindow.print();
      } catch (e) {}
    };

    // Allow layout/styles to settle before opening the system print dialog
    if (frame.contentWindow.document.readyState === 'complete') {
      setTimeout(triggerPrint, 50);
    } else {
      frame.onload = () => setTimeout(triggerPrint, 50);
    }
  });
})();
</script>

<script>
$(document).ready(function() {
    var allUsers = [];
    var selectedUsers = [];
    var bulkRefType = '';

    function isBulkRiderMode() { return bulkRefType === 'rider'; }
    function toggleBulkRiderOrderColumns() {
        if (isBulkRiderMode()) { $('.bulk-rider-order-col').removeClass('d-none'); }
        else { $('.bulk-rider-order-col').addClass('d-none'); }
    }
    const bulkProjects = @json(($formProjects ?? $projects ?? collect())->map(fn ($p) => ['id' => (int) $p->id, 'name' => $p->name])->values());
    function bulkProjectOptions(selectedId) {
        var html = '<option value="">-- Select Project --</option>';
        bulkProjects.forEach(function(project) {
            var selected = String(selectedId || '') === String(project.id) ? ' selected' : '';
            html += '<option value="' + project.id + '"' + selected + '>' + project.name + '</option>';
        });
        return html;
    }
    function bulkTableColspan() { return isBulkRiderMode() ? 12 : 7; }
    function riderOrderCellsHtml(user) {
        if (!isBulkRiderMode()) return '';
        return `
            <td class="align-middle bulk-rider-order-col"><select name="attendances[${user.tempId}][customer_id]" class="form-select form-select-sm customer-id" required>${bulkProjectOptions(user.customerId)}</select></td>
            <td class="align-middle bulk-rider-order-col"><input type="number" name="attendances[${user.tempId}][total_orders]" class="form-control form-control-sm total-orders" min="0" value="${user.totalOrders ?? ''}" required></td>
            <td class="align-middle bulk-rider-order-col"><input type="number" name="attendances[${user.tempId}][working_hours]" class="form-control form-control-sm working-hours" min="0" step="0.01" value="${user.workingHours ?? ''}" required></td>
            <td class="align-middle bulk-rider-order-col"><input type="number" name="attendances[${user.tempId}][cancelled_orders]" class="form-control form-control-sm cancelled-orders" min="0" value="${user.cancelledOrders ?? 0}"></td>
            <td class="align-middle bulk-rider-order-col"><input type="number" name="attendances[${user.tempId}][rejected_orders]" class="form-control form-control-sm rejected-orders" min="0" value="${user.rejectedOrders ?? 0}"></td>`;
    }

    if ($('#bulkAttendanceModal').length) {
        $('.select2-2').select2({ dropdownParent: $('#bulkAttendanceModal') });
        $('.select2-3').select2({ dropdownParent: $('#bulkAttendanceModal'), closeOnSelect: false });
    }

    $('#bulk_ref_type').change(function() {
        var refType = $(this).val();
        bulkRefType = refType;
        toggleBulkRiderOrderColumns();
        selectedUsers = [];
        renderSelectedUsers();
        if (refType) {
            $('#userSelect').prop('disabled', false).html('<option value="">Loading users...</option>');
            $.get('{{ route("attendance.users", "") }}/' + refType, function(users) {
                allUsers = users;
                $('#userSelect').html('<option value="">-- Select user to add --</option>');
                $.each(users, function(index, user) {
                    $('#userSelect').append('<option value="' + user.id + '">' + user.name + '</option>');
                });
            });
        } else {
            $('#userSelect').prop('disabled', true).html('<option value="">Select user to add</option>');
            allUsers = [];
        }
    });

    $('#userSelect').change(function() {
        var userId = $('#userSelect').val();
        var refType = $('#bulk_ref_type').val();
        if (!userId || !refType) return;
        if (selectedUsers.some(u => u.id == userId)) return;
        var user = allUsers.find(u => u.id == userId);
        if (!user) return;
        selectedUsers.push({
            id: user.id, name: user.name, email: user.email || '', refType: refType,
            tempId: 'row_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9),
            status: $('#default_status').val(), checkIn: '', checkOut: '', notes: '',
            totalOrders: '', workingHours: '', cancelledOrders: '', rejectedOrders: '',
            customerId: user.customer_id || ''
        });
        renderSelectedUsers();
        $('#userSelect').val('').trigger('change.select2');
    });

    function renderSelectedUsers() {
        var tbody = $('#selectedUsersBody');
        tbody.empty();
        if (selectedUsers.length === 0) {
            tbody.append(`<tr id="noUsersRow"><td colspan="${bulkTableColspan()}" class="text-center py-5"><h6 class="text-muted">No users selected</h6></td></tr>`);
            $('#selectedUsersCount').text('0');
            $('#submitBulkBtn').prop('disabled', true);
            return;
        }
        $('#submitBulkBtn').prop('disabled', false);
        $.each(selectedUsers, function(index, user) {
            tbody.append(`
                <tr id="${user.tempId}" data-user-id="${user.id}" data-temp-id="${user.tempId}">
                    <td class="text-center align-middle">${index + 1}</td>
                    <td class="align-middle"><strong>${user.name}</strong>
                        <input type="hidden" name="attendances[${user.tempId}][ref_id]" value="${user.id}">
                        <input type="hidden" name="attendances[${user.tempId}][ref_type]" value="${user.refType}">
                    </td>
                    <td class="align-middle">
                        <select name="attendances[${user.tempId}][status]" class="form-select form-select-sm status-select" data-user-temp="${user.tempId}">
                            <option value="present" ${user.status === 'present' ? 'selected' : ''}>Present</option>
                            <option value="absent" ${user.status === 'absent' ? 'selected' : ''}>Absent</option>
                            <option value="late" ${user.status === 'late' ? 'selected' : ''}>Late</option>
                            <option value="half-day" ${user.status === 'half-day' ? 'selected' : ''}>Half Day</option>
                            <option value="weekend" ${user.status === 'weekend' ? 'selected' : ''}>Weekend</option>
                        </select>
                    </td>
                    <td class="align-middle"><input type="time" name="attendances[${user.tempId}][check_in]" class="form-control form-control-sm check-in" value="${user.checkIn}"></td>
                    <td class="align-middle"><input type="time" name="attendances[${user.tempId}][check_out]" class="form-control form-control-sm check-out" value="${user.checkOut}"></td>
                    ${riderOrderCellsHtml(user)}
                    <td class="align-middle"><input type="text" name="attendances[${user.tempId}][notes]" class="form-control form-control-sm notes" value="${user.notes}"></td>
                    <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-outline-danger remove-user" data-user-temp="${user.tempId}"><i class="fas fa-trash"></i></button></td>
                </tr>`);
        });
        $('#selectedUsersCount').text(selectedUsers.length);
    }

    $(document).on('change', '.status-select', function() {
        var user = selectedUsers.find(u => u.tempId === $(this).data('user-temp'));
        if (user) user.status = $(this).val();
    });
    $(document).on('click', '.remove-user', function() {
        var tempId = $(this).data('user-temp');
        selectedUsers = selectedUsers.filter(u => u.tempId !== tempId);
        renderSelectedUsers();
    });
    $('#setAllPresent').click(function() { selectedUsers.forEach(u => u.status = 'present'); $('.status-select').val('present'); });
    $('#setAllAbsent').click(function() { selectedUsers.forEach(u => u.status = 'absent'); $('.status-select').val('absent'); });
    $('#setGeneral').click(function() {
        selectedUsers.forEach(u => { u.checkIn = '10:00'; u.checkOut = '18:00'; });
        $('.check-in').val('10:00'); $('.check-out').val('18:00');
    });
    $('#removeAllUsers').click(function() { selectedUsers = []; renderSelectedUsers(); });

    $('#bulkAttendanceForm').submit(function(e) {
        e.preventDefault();
        if (selectedUsers.length === 0) return;
        var submitBtn = $('#submitBulkBtn');
        submitBtn.prop('disabled', true).html('Saving...');
        $.ajax({
            url: $(this).attr('action'), method: 'POST', data: $(this).serialize(),
            success: function() { location.reload(); },
            error: function(xhr) {
                submitBtn.prop('disabled', false).html('Save Attendance');
                toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Save failed');
            }
        });
    });

    $('#bulkAttendanceModal').on('hidden.bs.modal', function() {
        selectedUsers = []; allUsers = []; bulkRefType = '';
        toggleBulkRiderOrderColumns();
        $('#bulk_ref_type').val('');
        $('#userSelect').html('<option value="">Select user to add</option>').prop('disabled', true);
        renderSelectedUsers();
    });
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
    const a = e.target.closest('#attReportDemo .emp-name-link');
    if (a) show(a);
  });
  document.addEventListener('mouseout', (e) => {
    const a = e.target.closest('#attReportDemo .emp-name-link');
    if (a && !e.relatedTarget?.closest?.('.emp-hv')) hide();
  });
  tip.addEventListener('mouseenter', () => clearTimeout(hideT));
  tip.addEventListener('mouseleave', hide);
})();
if (location.hash === '#roster' && @json(($refType ?? 'employee') === 'rider')) {
  location.replace(@json(route('attendance.roster', array_filter(['project_id' => request('project_id')]))) + '#roster');
}
</script>
@endpush
@endcanany

@if(!auth()->user()->canany(['employees_attendance_view', 'riders_attendance_view']))
<div class="alert alert-danger mt-4" role="alert">You do not have permission to view attendance records.</div>
@endif
@endsection
