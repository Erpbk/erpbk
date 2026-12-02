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
@endpush

@section('content')
@can('riders_attendance_view')
<div class="module-list att-demo ro-page" id="rosterDemo">
  <div class="rl-wrap" id="roWrap">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="roActBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="rl-menu" id="roActMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Roster Actions</b>
            </div>
            <div class="rl-menu-body">
              @canany(['riders_attendance_create', 'riders_attendance_edit'])
              <button type="button" role="menuitem" class="mi" id="roImpBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                  <path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3" />
                </svg>
                <span><b>Import Roster</b><small>CSV / Excel for the selected project</small></span>
              </button>
              <a role="menuitem" class="mi" href="{{ route('attendance.roster.import.template', array_filter(['project_id' => $projectId])) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                  <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3" />
                </svg>
                <span><b>Import template</b><small>Date, Rider, Transporter ID, Shift…</small></span>
              </a>
              @endcanany
            </div>
            <div class="rl-menu-ft">Roster · project scoped</div>
          </div>
        </div>

        <a class="rl-btn" href="{{ route('attendance.summary', ['user_type' => 'rider']) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
          </svg>
          Attendance
        </a>
        <a class="rl-btn" href="{{ route('attendance.index', ['ref_type' => 'rider']) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 3v18h18" />
            <path d="M7 15l4-4 3 3 5-6" />
          </svg>
          Attendance Report
        </a>
        <a class="rl-btn is-active" href="{{ route('attendance.roster', array_filter(['project_id' => $projectId])) }}#roster" aria-current="page">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h6" />
          </svg>
          Roster
        </a>
        @if($projectName)
        <span class="rl-chip">
          <span>{{ $projectName }}</span>
        </span>
        @endif
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" id="roQuickSearch" type="search" placeholder="Quick Search..." aria-label="Quick search">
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
  <div class="bd"><span class="id"></span><div class="n"></div></div>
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
      <div class="ft" style="padding:14px 0 0;display:flex;gap:8px;justify-content:flex-end">
        <a href="{{ route('attendance.roster.import.template', array_filter(['project_id' => $projectId])) }}">Template</a>
        <button type="button" id="roImpClose">Cancel</button>
        <button type="submit" class="go">Upload</button>
      </div>
    </form>
  </div>
</div>

<script type="application/json" id="rosterBoot">@json($boot)</script>
@else
  <div class="alert alert-danger">You do not have permission to view rider roster.</div>
@endcan
@endsection

@push('third_party_scripts')
@can('riders_attendance_view')
<script src="{{ asset('js/roster-demo.js') }}?v={{ @filemtime(public_path('js/roster-demo.js')) ?: time() }}"></script>
@endcan
@endpush
