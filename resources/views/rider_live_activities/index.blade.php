@extends('layouts.app')

@section('title','Rider Live Activities')

@php
$hideModuleTopBarSlider = false;
$importSummary = $importSummary ?? null;
$importSuccessMessage = session('success');
$importErrorMessage = session('error');
$demoMode = $demoMode ?? 'live';
$insightCards = $insightCards ?? [];
$projectTicker = $projectTicker ?? [];
$alertsCount = $alertsCount ?? 0;
$filterChips = $filterChips ?? [];
$projects = $projects ?? collect();
$topBarSliderCategories = $topBarSliderCategories ?? collect();
$topBarOptionStats = $topBarOptionStats ?? [];
$topBarConfig = $topBarConfig ?? \App\Support\ErpModuleRegistry::topBarConfig('riders');
$topBarStatDefinitions = $topBarStatDefinitions ?? app(\App\Services\Module\TopBarListingService::class)->statDefinitions('riders');
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/nb-wave-banner.css') }}?v={{ @filemtime(public_path('css/nb-wave-banner.css')) ?: time() }}">
@include('rider_activities.partials.demo_shell_styles')
<style>
  .la-blk {
    display: flex; flex-direction: column; align-items: flex-start; justify-content: center; width: 100%; min-width: 110px;
    min-height: 38px; padding: 4px 12px; border-radius: 3px; font-weight: 800; font-size: 13px; line-height: 1.1; box-sizing: border-box;
    color: #fff; border: 1px solid #5eead4;
    background: #2f5fd0 repeating-linear-gradient(135deg, rgba(255,255,255,.07) 0 6px, transparent 6px 12px);
  }
  .la-blk.sh { border: 1px solid #5eead4; }
  .la-blk.lax-off { background: #f1f5f9 !important; border: 1px dashed #94a3b8 !important; color: #475569 !important; }
  .la-blk small { font-size: 10px; font-weight: 600; opacity: .95; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 112px; }
  td.lax-duty { width: 130px !important; min-width: 130px !important; }
  td.lax-att-cell, table thead th:last-child { width: 200px !important; min-width: 200px !important; max-width: 200px !important; }
  td.lax-att-cell { vertical-align: middle !important; }
  .lmu-open { cursor: pointer; }
  .lmu-open:hover .la-blk, .lmu-open:hover .lmu-card { outline: 2px solid #f5b301; outline-offset: 1px; }
  .lmu-card {
    display: flex; flex-direction: column; justify-content: center; gap: 4px;
    padding: 5px 7px; border-radius: 3px; cursor: pointer;
    width: 100%; height: 52px; min-height: 52px; max-height: 52px;
    box-sizing: border-box; text-align: left; overflow: hidden;
  }
  .lmu-l1 { display: flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 700; min-height: 16px; flex: 0 0 auto; }
  .lmu-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex: 0 0 6px; opacity: .9; }
  .lmu-tag { margin-left: auto; font-size: 9px; font-weight: 700; max-width: 100px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; opacity: .95; }
  .lmu-l2 {
    display: flex; flex-wrap: nowrap; align-items: center; gap: 3px;
    min-height: 18px; height: 18px; overflow: hidden;
  }
  .lmu-pill {
    display: inline-block; flex: 0 1 auto; font-size: 9px; font-weight: 700; border-radius: 5px;
    padding: 1px 4px; background: rgba(255,255,255,.18); white-space: nowrap;
    max-width: 100%; overflow: hidden; text-overflow: ellipsis;
  }
  .lmu-blue { color: #fff; border: 1px solid #5eead4; background: #2f5fd0 repeating-linear-gradient(135deg, rgba(255,255,255,.07) 0 6px, transparent 6px 12px); }
  .lmu-green { color: #14532d; border: 1px solid #86efac; background: #bbf7d0 repeating-linear-gradient(135deg, rgba(255,255,255,.35) 0 6px, transparent 6px 12px); }
  .lmu-green .lmu-pill { background: rgba(22, 163, 74, .18); color: #14532d; }
  .lmu-card.lmu-late .lmu-pill.lmu-login { color: #dc2626; background: rgba(220, 38, 38, .12); }
  .lmu-green .lmu-dot { background: #16a34a; }
  .lmu-red { color: #7a1414; border: 1px solid #b42318; background: repeating-linear-gradient(135deg, #fca5a5 0 8px, #fecaca 8px 16px); }
  .lmu-red .lmu-pill { background: rgba(255,255,255,.55); color: #7a1414; }
  .lmu-grey { color: #334155; border: 1px solid #94a3b8; background: #f1f5f9 repeating-linear-gradient(135deg, rgba(0,0,0,.03) 0 6px, transparent 6px 12px); }
  .lmu-orange { color: #fff; border: 1px solid #b45309; background: #f59e0b repeating-linear-gradient(135deg, rgba(255,255,255,.12) 0 6px, transparent 6px 12px); }
  .lmu-teal { color: #fff; border: 1px solid #115e59; background: #0d9488 repeating-linear-gradient(135deg, rgba(255,255,255,.1) 0 6px, transparent 6px 12px); }
  .lmu-purple { color: #fff; border: 1px solid #5b21b6; background: #7c3aed repeating-linear-gradient(135deg, rgba(255,255,255,.1) 0 6px, transparent 6px 12px); }
  .lmu-upcoming { color: #1d4ed8; border: 1px dashed #93c5fd; background: #fff; }
  .lmu-upcoming .lmu-pill { background: #eff6ff; color: #1d4ed8; }
  #lmu-hover, #lmu-edit {
    position: fixed; z-index: 99999; width: 300px; background: #fff; border-radius: 12px;
    box-shadow: 0 16px 40px rgba(15,35,90,.3); max-height: calc(100vh - 16px); overflow: auto; font-family: inherit;
  }
  #lmu-hover { pointer-events: auto; width: 380px; max-width: calc(100vw - 16px); }
  #lmu-hover .ro-hd-actions {
    margin-left: auto; display: inline-flex; align-items: center; gap: 6px;
  }
  #lmu-hover .ro-mail-btn {
    margin-left: 0; border: 0; background: rgba(255,255,255,.18); color: #fff;
    width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center;
    justify-content: center; cursor: pointer; text-decoration: none; flex: 0 0 28px; line-height: 1;
  }
  #lmu-hover .ro-mail-btn:hover { background: rgba(255,255,255,.32); color: #fff; }
  #lmu-hover .ro-mail-btn i { font-size: 15px; }
  #lmu-hover .x {
    margin-left: 4px; border: 0; background: rgba(255,255,255,.18); color: #fff;
    width: 28px; height: 28px; border-radius: 50%; font-size: 18px; cursor: pointer; line-height: 1;
    display: inline-flex; align-items: center; justify-content: center; flex: 0 0 28px; padding: 0;
  }
  #lmu-hover .pill { margin-left: 0; }
  #lmu-hover .hd .tx { flex: 1; min-width: 0; }
  #lmu-hover .hd, #lmu-edit .hd {
    background: linear-gradient(135deg,#1e40af,#3b82f6); color: #fff; padding: 10px 12px;
    display: flex; gap: 8px; align-items: center; border-left: 4px solid #f5b301; position: sticky; top: 0; z-index: 1;
  }
  #lmu-hover .ic, #lmu-edit .ic {
    width: 28px; height: 28px; border-radius: 50%; background: #f5b301; display: flex; align-items: center; justify-content: center; flex: 0 0 28px;
  }
  #lmu-hover .tx span, #lmu-edit .tx span { display: block; font-size: 9.5px; letter-spacing: .06em; opacity: .85; }
  #lmu-hover .tx b, #lmu-edit .tx b { display: block; font-size: 12.5px; max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  #lmu-hover .pill { margin-left: auto; background: rgba(255,255,255,.2); border-radius: 999px; padding: 2px 8px; font-size: 9.5px; font-weight: 700; }
  #lmu-edit .x { margin-left: auto; border: 0; background: transparent; color: #fff; font-size: 20px; cursor: pointer; line-height: 1; }
  #lmu-hover .bd, #lmu-edit .bd { padding: 10px; }
  #lmu-hover .bd.lmu-grid {
    display: grid; grid-template-columns: 1fr 1fr; gap: 6px; padding: 8px;
  }
  #lmu-hover .bd.lmu-grid .sec { margin-bottom: 0; padding: 6px 8px; min-width: 0; }
  #lmu-hover .bd.lmu-grid .lmu-span2 { grid-column: 1 / -1; }
  #lmu-hover .bd.lmu-grid .val {
    font-size: 12px; font-weight: 600; color: #0f172a; line-height: 1.3; margin-top: 2px; word-break: break-word;
  }
  #lmu-hover .sec, #lmu-edit .sec {
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 7px; margin-bottom: 8px;
  }
  #lmu-hover .lbl, #lmu-edit .lbl { font-size: 9.5px; font-weight: 700; color: #64748b; letter-spacing: .07em; }
  #lmu-hover .row, #lmu-edit .row { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12px; }
  #lmu-hover .lmu-sbar {
    display: flex; justify-content: space-between; gap: 6px; margin-top: 4px; padding: 5px 8px; border-radius: 6px;
    color: #1e3a8a; font-size: 11px; font-weight: 700; border: 1px solid #93c5fd;
    background: repeating-linear-gradient(135deg, #dbeafe 0 8px, #eff6ff 8px 16px);
  }
  #lmu-hover .lmu-sbar.lmu-now { outline: 2px solid #f5b301; }
  #lmu-hover .lmu-sbar em { font-style: normal; background: #f5b301; color: #1e3a8a; border-radius: 4px; padding: 0 4px; font-size: 9px; }
  #lmu-hover .lmu-alert { background: #fef2f2; border-left: 3px solid #dc2626; padding: 5px 7px; margin-top: 4px; font-size: 11px; color: #991b1b; }
  #lmu-edit .livebtns { display: flex; gap: 6px; margin: 6px 0; }
  #lmu-edit .livebtns button { flex: 1; height: 32px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; font-weight: 700; font-size: 12px; cursor: pointer; }
  #lmu-edit .livebtns button.on.g { background: #16a34a; color: #fff; border-color: #15803d; }
  #lmu-edit .livebtns button.on.r { background: #dc2626; color: #fff; border-color: #b91c1c; }
  #lmu-edit .livebtns button.on.gy { background: #64748b; color: #fff; border-color: #475569; }
  #lmu-edit .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
  #lmu-edit label { display: block; font-size: 10px; font-weight: 600; color: #64748b; }
  #lmu-edit input, #lmu-edit select, #lmu-edit textarea {
    width: 100%; box-sizing: border-box; margin-top: 3px; height: 32px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 8px; font-size: 12.5px; font-weight: 600;
  }
  #lmu-edit textarea { height: 44px; padding: 6px 8px; resize: none; }
  #lmu-edit .calc { margin-top: 6px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 7px 8px; font-size: 11.5px; color: #1e3a8a; }
  #lmu-edit .snote { font-size: 11px; margin: 4px 0 6px; }
  #lmu-edit .snote .ok { color: #166534; }
  #lmu-edit .snote .chg { color: #b45309; }
  #lmu-edit .snote .link { border: 0; background: transparent; color: #2563eb; font-weight: 700; cursor: pointer; }
  #lmu-edit .scard { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 7px; margin-bottom: 6px; }
  #lmu-edit .scard.current { border-color: #f5b301; box-shadow: 0 0 0 1px #f5b301; }
  #lmu-edit .scard .top { display: flex; align-items: center; gap: 5px; }
  #lmu-edit .scard select { width: auto; flex: 1; }
  #lmu-edit .scard .badge { font-size: 9px; font-weight: 800; padding: 2px 5px; border-radius: 4px; background: #e2e8f0; color: #475569; }
  #lmu-edit .scard.current .badge { background: #f5b301; color: #1e3a8a; }
  #lmu-edit .scard.next .badge { background: #dbeafe; color: #1d4ed8; }
  #lmu-edit .scard .x { border: 0; background: transparent; color: #94a3b8; font-size: 16px; cursor: pointer; }
  #lmu-edit .scard .zn { font-size: 11px; color: #64748b; margin-top: 4px; }
  #lmu-edit .atts { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; }
  #lmu-edit .atts .att { border: 1px solid #e2e8f0; background: #fff; border-radius: 6px; padding: 3px 6px; font-size: 10.5px; font-weight: 700; cursor: pointer; }
  #lmu-edit .atts .att.on { background: #1e40af; color: #fff; border-color: #1e3a8a; }
  #lmu-edit .add { width: 100%; height: 32px; border: 1px dashed #93c5fd; background: #f8fbff; color: #1d4ed8; border-radius: 8px; font-weight: 700; cursor: pointer; margin-top: 4px; }
  #lmu-edit .chips { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 5px; margin-top: 6px; }
  #lmu-edit .chip { border: 1px solid #e2e8f0; background: #fff; border-radius: 7px; padding: 6px 4px; font-size: 11px; font-weight: 700; cursor: pointer; color: #334155; }
  #lmu-edit .chip.on { border-color: var(--c); color: var(--c); background: #f8fafc; box-shadow: inset 0 0 0 1px var(--c); }
  #lmu-edit .hint { font-size: 10.5px; color: #64748b; margin: 5px 0; }
  #lmu-edit .al { display: flex; justify-content: space-between; align-items: center; background: #fff; border: 1px solid #fecaca; border-radius: 6px; padding: 4px 7px; margin-bottom: 4px; font-size: 11.5px; }
  #lmu-edit .al button { border: 0; background: transparent; color: #dc2626; cursor: pointer; }
  #lmu-edit .addrow { display: flex; gap: 5px; }
  #lmu-edit .addrow button { width: 34px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-weight: 800; cursor: pointer; }
  #lmu-edit .ft { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
  #lmu-edit .ft .cancel { flex: 1; height: 36px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-weight: 700; cursor: pointer; }
  #lmu-edit .ft .save { flex: 1.4; height: 36px; border: 0; border-radius: 9px; background: linear-gradient(135deg,#1e3a8a,#2563eb); color: #fff; font-weight: 700; cursor: pointer; }
  #lmu-edit .ft .rst { width: 100%; height: 32px; border: 1px solid #fecaca; border-radius: 9px; background: #fff; color: #dc2626; font-weight: 600; font-size: 12px; cursor: pointer; }
  .muted { color: #94a3b8; font-size: 12px; }
</style>
@endpush

@section('content')
@can('riders_live_activities_view')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
  <div class="spinner-border text-primary" role="status"></div>
</div>

<div id="filterSidebar" class="filter-sidebar ra-filter-drawer" style="z-index: 1111;">
    <div class="filter-header">
      <h5>Filter Live Activities</h5>
      <button type="button" class="btn-close" id="closeSidebar"></button>
    </div>
    <div class="filter-body" id="searchTopbody">
      <form id="filterForm" action="{{ route('rider.liveactivities') }}" method="GET">
        @foreach(['rider_top_option_id', 'top_option_id', 'insight_card', 'insight_ref_date'] as $preserveKey)
          @if(request()->filled($preserveKey))
            <input type="hidden" name="{{ $preserveKey }}" value="{{ request($preserveKey) }}">
          @endif
        @endforeach
        <div class="row">
          <div class="form-group col-md-12">
            <label for="id">Filter by Rider ID</label>
            <select class="form-control" id="id" name="id">
              <option value="" selected>Select</option>
              @foreach($riders as $rider)
              <option value="{{ $rider->rider_id }}" {{ request('id') == $rider->rider_id ? 'selected' : '' }}>
                {{ $rider->rider_id }}
              </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="rider_id">Filter by Rider</label>
            <select class="form-control" id="rider_id" name="rider_id">
              <option value="" selected>Select</option>
              @foreach($riders as $rider)
              <option value="{{ $rider->id }}" {{ request('rider_id') == $rider->id ? 'selected' : '' }}>
                {{ $rider->name }}
              </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="from_date_range">From Date</label>
            <select class="form-control" id="from_date_range" name="from_date_range">
              <option value="" selected>Select</option>
              <option value="Today" {{ request('from_date_range') == 'Today' ? 'selected' : '' }}>Today</option>
              <option value="Yesterday" {{ request('from_date_range') == 'Yesterday' ? 'selected' : '' }}>Yesterday</option>
              <option value="Last 7 Days" {{ request('from_date_range') == 'Last 7 Days' ? 'selected' : '' }}>Last 7 Days</option>
              <option value="Last 30 Days" {{ request('from_date_range') == 'Last 30 Days' ? 'selected' : '' }}>Last 30 Days</option>
              <option value="Last 90 Days" {{ request('from_date_range') == 'Last 90 Days' ? 'selected' : '' }}>Last 90 Days</option>
            </select>
          </div>

          {{-- DATE RANGE FILTER --}}
          <div class="form-group col-md-12">
            <label for="from_date">From Date</label>
            <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
          </div>

          <div class="form-group col-md-12">
            <label for="to_date">To Date</label>
            <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
          </div>

          {{-- BILLING MONTH FILTER --}}
          <div class="form-group col-md-12">
            <label for="billing_month">Billing Month</label>
            <input type="month" name="billing_month" class="form-control" value="{{ request('billing_month') }}">
          </div>

          <div class="form-group col-md-12">
            <label for="customer_id">Filter by Project</label>
            <select class="form-control" id="customer_id" name="customer_id">
              <option value="" selected>Select</option>
              @foreach($projects as $project)
              <option value="{{ $project->id }}" {{ (string) request('customer_id') === (string) $project->id ? 'selected' : '' }}>
                {{ $project->name }}
              </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="valid_day">Filter by Valid Day</label>
            <select class="form-control" id="valid_day" name="valid_day">
              <option value="" selected>All</option>
              <option value="Yes" {{ request('valid_day') == 'Yes' ? 'selected' : '' }}>Valid</option>
              <option value="No" {{ request('valid_day') == 'No' ? 'selected' : '' }}>Invalid</option>
              <option value="Off" {{ request('valid_day') == 'Off' ? 'selected' : '' }}>Off</option>
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="fleet_supervisor">Filter by Fleet Supervisor</label>
            <select class="form-control" id="fleet_supervisor" name="fleet_supervisor">
              <option value="" selected>Select</option>
              @foreach($fleetSupervisors as $supervisor)
              <option value="{{ $supervisor }}" {{ request('fleet_supervisor') == $supervisor ? 'selected' : '' }}>
                {{ $supervisor }}
              </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="payout_type">Filter by Payout Type</label>
            <select class="form-control" id="payout_type" name="payout_type">
              <option value="" selected>Select</option>
              @foreach($payoutTypes as $type)
              <option value="{{ $type }}" {{ request('payout_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-12">
            <label for="bike_assignment_status">Filter by Status</label>
            <select class="form-control" id="bike_assignment_status" name="bike_assignment_status">
              <option value="">Select</option>
              <option value="Active" {{ request('bike_assignment_status', 'Active') == 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ request('bike_assignment_status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>

          <div class="col-md-12 form-group ra-filter-ft">
            <button type="submit" class="ra-btn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 5h18l-7 8v6l-4-2v-4z"/></svg> Filter Data</button>
            <a href="{{ route('rider.liveactivities') }}" class="ra-btn ghost">Reset</a>
          </div>
        </div>
      </form>
    </div>
</div>
<div id="filterOverlay" class="filter-overlay"></div>

@php
  $toggleFavoriteBase = preg_replace('#/0$#', '', route('riders.toggleFavorite', ['id' => 0]));
@endphp
<div class="ra-demo" id="riderLiveActivitiesDemo"
     data-toggle-favorite="{{ $toggleFavoriteBase }}"
     data-csrf="{{ csrf_token() }}">
  <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>
  <div class="ra-wrap">
    @include('flash::message')

    <div class="module-list">
      @include('rider_activities.partials.project_ticker', [
        'projectTicker' => $projectTicker,
        'demoMode' => 'live',
      ])
    </div>

    <div class="module-list ra-module-toolbar">
      @include('rider_activities.partials.demo_toolbar', [
        'demoMode' => 'live',
        'alertsCount' => $alertsCount,
        'filterChips' => $filterChips,
        'activeActivitiesTab' => 'live',
      ])
    </div>

    <div id="raInsightBannerWrap">
      @include('rider_activities.partials.insight_cards', [
        'insightCards' => $insightCards,
        'demoMode' => 'live',
        'projects' => $projects ?? collect(),
      ])
    </div>

    @include('rider_live_activities.partials.live_strip', [
      'projects' => $projects ?? collect(),
      'dubaiNow' => $dubaiNow ?? \App\Support\AppTimezone::now(\App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null)),
      'liveImportPageUrl' => $liveImportPageUrl ?? route('rider.live_activities_import_page'),
    ])

    <div class="ra-tbox" id="table-data">
      @include('rider_live_activities.table', [
        'data' => $data,
        'totals' => $totals ?? [],
        'rosterDutyByRider' => $rosterDutyByRider ?? [],
        'rosterShiftsByRider' => $rosterShiftsByRider ?? [],
        'liveManualService' => $liveManualService ?? null,
        'canEditManual' => $canEditManual ?? false,
        'dubaiNow' => $dubaiNow ?? \App\Support\AppTimezone::now(\App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null)),
      ])
    </div>
  </div>
</div>

@include('rider_activities.partials.whatsapp_alerts_drawer', [
  'demoMode' => 'live',
  'insightCards' => $insightCards,
  'projects' => $projects,
  'fleetSupervisors' => $fleetSupervisors ?? collect(),
  'riders' => $riders ?? collect(),
])
@else
<div class="card">
  <div class="card-body">
    <h5 class="card-title">You are not authorized to access this page</h5>
  </div>
</div>
@endcan
@endsection
@section('page-script')
@include('rider_activities.partials.demo_scripts')
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@php
  $lmuCanEdit = (bool) ($canEditManual ?? false);
  // Literal placeholder — avoids fragile str_replace('/0/') under app/{company_slug}/...
  $lmuTodayUrl = route('rider.live_activities_manual_today', ['rider' => '__RIDER__']);
  $lmuSaveUrl = route('rider.live_activities_manual_save', ['rider' => '__RIDER__']);
  $lmuResetUrl = route('rider.live_activities_manual_reset', ['rider' => '__RIDER__']);
  $lmuSendEmailUrl = safe_route('rider.sendemail', ['id' => '__RIDER__'], 'riders/sendemail/__RIDER__');
  $lmuCanEmail = (bool) auth()->user()?->can('email_create');
  $lmuTimelineUrl = safe_route('rider.job_status', ['id' => '__RIDER__'], 'riders/job_status/__RIDER__');
  $lmuCanTimeline = (bool) auth()->user()?->can('riders_timeline_create');
@endphp
<script type="text/javascript">
  window.LMU_BOOT = {
    canEdit: @json($lmuCanEdit),
    canEmail: @json($lmuCanEmail),
    canTimeline: @json($lmuCanTimeline),
    todayUrl: @json($lmuTodayUrl),
    saveUrl: @json($lmuSaveUrl),
    resetUrl: @json($lmuResetUrl),
    sendEmailUrl: @json($lmuSendEmailUrl),
    timelineUrl: @json($lmuTimelineUrl),
    timezone: @json(($dubaiNow ?? null)?->timezoneName ?? \App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null)),
  };
</script>
<script src="{{ asset('js/live-activities-manual.js') }}?v={{ @filemtime(public_path('js/live-activities-manual.js')) ?: time() }}"></script>
<script type="text/javascript">
  function confirmDelete(url) {
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = url;
      }
    })
  }
  $(document).ready(function() {
    function raFilterSelect2($el, placeholder) {
      if (!$el.length) return;
      const $parent = $el.closest('.rider-info-field, .form-group');
      $el.select2({
        dropdownParent: $parent.length ? $parent : $('#filterSidebar'),
        placeholder: placeholder,
        allowClear: true,
        width: '100%',
      });
    }

    raFilterSelect2($('#fleet_supervisor'), "Filter By Fleet SuperVisor");
    raFilterSelect2($('#rider_id'), "Filter By Rider");
    raFilterSelect2($('#from_date_range'), "Filter By From Date Range");
    raFilterSelect2($('#id'), "Filter By Rider ID");
    raFilterSelect2($('#payout_type'), "Filter By Payout Type");
    raFilterSelect2($('#valid_day'), "Filter By Valid Day");
    raFilterSelect2($('#bike_assignment_status'), "Filter By Bike Assignment");
    raFilterSelect2($('#customer_id'), "Filter By Project");
    $('#from_date_range').on('change', function() {
      const selectedValue = $(this).val();
      if (selectedValue === 'Today') {
        $('#from_date').val(new Date().toISOString().split('T')[0]);
      } else if (selectedValue === 'Yesterday') {
        $('#from_date').val(new Date(new Date().setDate(new Date().getDate() - 1)).toISOString().split('T')[0]);
      } else if (selectedValue === 'Last 7 Days') {
        $('#from_date').val(new Date(new Date().setDate(new Date().getDate() - 7)).toISOString().split('T')[0]);
      } else if (selectedValue === 'Last 30 Days') {
        $('#from_date').val(new Date(new Date().setDate(new Date().getDate() - 30)).toISOString().split('T')[0]);
      } else if (selectedValue === 'Last 90 Days') {
        $('#from_date').val(new Date(new Date().setDate(new Date().getDate() - 90)).toISOString().split('T')[0]);
      }
    });
  });
</script>

<script type="text/javascript">
  $(document).ready(function() {
    // Operations dropdown
    $('#riderActivitiesOpsBtn').on('click', function(e) {
      e.stopPropagation();
      const dropdown = $('#riderActivitiesOpsMenu');
      const btn = $(this);
      if (dropdown.hasClass('show')) {
        dropdown.removeClass('show');
        btn.removeClass('open');
      } else {
        $('.action-dropdown-menu').removeClass('show');
        $('.action-dropdown-btn').removeClass('open');
        dropdown.addClass('show');
        btn.addClass('open');
      }
    });

    $(document).on('click', function(e) {
      if (!$(e.target).closest('.action-dropdown-container').length) {
        $('.action-dropdown-menu').removeClass('show');
        $('.action-dropdown-btn').removeClass('open');
      }
    });

    // Filter sidebar functionality - open on hover
    $(document).on('mouseenter', '#openFilterSidebar, .openFilterSidebar', function(e) {
      e.preventDefault();
      $('#filterSidebar').addClass('open');
      $('#filterOverlay').addClass('show');
      return false;
    });

    // Keep the original click handler for mobile devices
    $(document).on('click', '#openFilterSidebar, .openFilterSidebar', function(e) {
      e.preventDefault();
      $('#filterSidebar').addClass('open');
      $('#filterOverlay').addClass('show');
      return false;
    });

    $('#closeSidebar, #filterOverlay').on('click', function() {
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
    });

    function raPreserveFilterParams(form, fields) {
      const preserveKeys = ['insight_card', 'insight_ref_date', 'rider_top_option_id', 'top_option_id'];
      const urlParams = new URLSearchParams(window.location.search);
      const names = new Set(fields.map(f => f.name));
      preserveKeys.forEach(function(key) {
        const fromForm = $(form).find('input[name="' + key + '"]').val();
        const val = (fromForm && String(fromForm).trim() !== '') ? String(fromForm).trim() : (urlParams.get(key) || '');
        if (val && !names.has(key)) {
          fields.push({ name: key, value: val });
          names.add(key);
        }
      });
      return fields;
    }

    function raSyncPreserveHiddens(form, queryString) {
      const preserveKeys = ['insight_card', 'insight_ref_date', 'rider_top_option_id', 'top_option_id'];
      const params = new URLSearchParams(queryString || '');
      preserveKeys.forEach(function(key) {
        let $el = $(form).find('input[type="hidden"][name="' + key + '"]');
        const val = params.get(key);
        if (val) {
          if (!$el.length) {
            $(form).prepend('<input type="hidden" name="' + key + '" value="">');
            $el = $(form).find('input[type="hidden"][name="' + key + '"]');
          }
          $el.val(val);
        } else {
          $el.remove();
        }
      });
    }

    function raApplyFilterUi(data, formData, form) {
      if (data.insightBannerHtml !== undefined) {
        $('#raInsightBannerWrap').html(data.insightBannerHtml);
      }
      if (data.filterChipsHtml !== undefined) {
        $('#raFilterChips').html(data.filterChipsHtml);
      }
      if (data.alertsCount !== undefined) {
        const cnt = parseInt(data.alertsCount || 0, 10) || 0;
        $('#raWaCnt').text(cnt.toLocaleString());
      }
      if (form) {
        raSyncPreserveHiddens(form, formData);
      }
    }

    $('#filterForm').on('submit', function(e) {
      e.preventDefault();

      $('#loading-overlay').show();
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');

      const loaderStartTime = Date.now();
      const formEl = this;

      // Exclude _token and empty fields; keep insight / top-bar context
      let filteredFields = $(this).serializeArray().filter(field => field.name !== '_token' && field.value.trim() !== '');
      filteredFields = raPreserveFilterParams(formEl, filteredFields);
      let formData = $.param(filteredFields);

      $.ajax({
        url: "{{ route('rider.liveactivities') }}",
        type: "GET",
        data: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(data) {
          $('#table-data').html(data.tableData);
          raApplyFilterUi(data, formData, formEl);

          // Reinitialize table sorting after AJAX load
          setTimeout(() => {
            initializeTableSorting();
          }, 100);

          // Update URL
          let newUrl = "{{ route('rider.liveactivities') }}" + (formData ? '?' + formData : '');
          history.pushState(null, '', newUrl);


          // Ensure loader is visible at least 3s
          const elapsed = Date.now() - loaderStartTime;
          const remaining = 1000 - elapsed;
          setTimeout(() => $('#loading-overlay').hide(), remaining > 0 ? remaining : 0);
        },
        error: function(xhr, status, error) {
          console.error(error);

          const elapsed = Date.now() - loaderStartTime;
          const remaining = 1000 - elapsed;
          setTimeout(() => $('#loading-overlay').hide(), remaining > 0 ? remaining : 0);
        }
      });
    });
  });
</script>
<script>
  // Function to initialize table sorting
  function initializeTableSorting() {
    const table = document.querySelector('#dataTableBuilder');
    if (!table) return;

    const headers = table.querySelectorAll('th.sorting');
    const tbody = table.querySelector('tbody');

    headers.forEach((header, colIndex) => {
      // Remove existing listeners to prevent duplicates
      header.replaceWith(header.cloneNode(true));
    });

    // Re-select headers after cloning
    const newHeaders = table.querySelectorAll('th.sorting');

    newHeaders.forEach((header, colIndex) => {
      header.addEventListener('click', () => {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isAsc = header.classList.contains('sorted-asc');

        // Clear previous sort classes
        newHeaders.forEach(h => h.classList.remove('sorted-asc', 'sorted-desc'));

        // Add new sort direction
        header.classList.add(isAsc ? 'sorted-desc' : 'sorted-asc');

        // Sort logic
        rows.sort((a, b) => {
          let aText = a.children[colIndex]?.textContent.trim().toLowerCase();
          let bText = b.children[colIndex]?.textContent.trim().toLowerCase();

          // Handle percentage signs
          aText = aText.replace('%', '');
          bText = bText.replace('%', '');

          // Handle dates
          const aDate = new Date(aText);
          const bDate = new Date(bText);

          let aVal, bVal;

          if (!isNaN(aDate.getTime()) && !isNaN(bDate.getTime()) && aText.includes(' ')) {
            // It's a date
            aVal = aDate.getTime();
            bVal = bDate.getTime();
          } else {
            // Number or text
            aVal = isNaN(parseFloat(aText)) ? aText : parseFloat(aText);
            bVal = isNaN(parseFloat(bText)) ? bText : parseFloat(bText);
          }

          if (aVal < bVal) return isAsc ? 1 : -1;
          if (aVal > bVal) return isAsc ? -1 : 1;
          return 0;
        });

        // Re-append sorted rows
        rows.forEach(row => tbody.appendChild(row));
      });
    });
  }

  // Initialize on page load
  document.addEventListener('DOMContentLoaded', function() {
    initializeTableSorting();

    // Import result alerts (redirected from live activities import)
    (function() {
      const summary = @json($importSummary);
      const successMessage = @json($importSuccessMessage ?? '');
      const errorMessage = @json($importErrorMessage ?? '');
      @php $lmuErrorsRoute = route('rider.live_activities_import_errors', ['type' => 'noon']); @endphp
      const errorsRoute = @json($lmuErrorsRoute);

      if (!successMessage && !errorMessage && !summary) {
        return;
      }

      if (typeof Swal === 'undefined') {
        return;
      }

      const escapeHtml = (value) => {
        if (value === null || value === undefined) {
          return '';
        }
        return String(value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      };

      let messageShown = false;

      // 1. Flash error (validation / fatal import failures)
      if (errorMessage && errorMessage.trim() !== '') {
        const errorParts = errorMessage.split(' | ');

        if (errorParts.length > 1) {
          let errorList = '<ul style="text-align: left; margin: 0; padding-left: 20px; max-height: 400px; overflow-y: auto;">';
          errorParts.forEach((error) => {
            errorList += `<li style="margin-bottom: 8px;">${escapeHtml(error)}</li>`;
          });
          errorList += '</ul>';

          Swal.fire({
            icon: 'error',
            title: 'Import Failed',
            html: errorList,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545',
            width: '700px',
            customClass: {
              popup: 'text-left'
            }
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Import Failed',
            text: errorMessage,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545'
          });
        }
        messageShown = true;
      }

      // 2. Row-level summary errors (when no flash error was set)
      if (!messageShown && summary && Array.isArray(summary.errors) && summary.errors.length > 0) {
        const totalRows = summary.total_rows ?? 0;
        const successCount = summary.success ?? summary.success_count ?? 0;
        const skippedCount = summary.skipped ?? summary.skipped_count ?? 0;
        const errorCount = summary.errors.length;

        let errorHtml = '<div style="text-align: left;">';
        errorHtml += '<div class="mb-3" style="background: #f8f9fa; padding: 15px; border-radius: 5px;">';
        errorHtml += '<div class="row">';
        errorHtml += `<div class="col-6"><strong>Total Rows:</strong> <span style="color: #007bff;">${escapeHtml(totalRows)}</span></div>`;
        errorHtml += `<div class="col-6"><strong>Imported:</strong> <span style="color: #28a745;">${escapeHtml(successCount)}</span></div>`;
        errorHtml += '</div>';
        errorHtml += '<div class="row mt-1">';
        errorHtml += `<div class="col-6"><strong>Skipped:</strong> <span style="color: #ffc107;">${escapeHtml(skippedCount)}</span></div>`;
        errorHtml += `<div class="col-6"><strong>Errors:</strong> <span style="color: #dc3545;">${escapeHtml(errorCount)}</span></div>`;
        errorHtml += '</div>';
        errorHtml += '</div>';

        errorHtml += '<div class="alert alert-danger" style="max-height: 400px; overflow-y: auto; margin-bottom: 0;">';
        errorHtml += '<strong>Error Details - Please Review:</strong>';
        errorHtml += '<table class="table table-sm table-bordered mt-2 mb-0" style="background: white;">';
        errorHtml += '<thead style="background: #343a40; color: white;">';
        errorHtml += '<tr>';
        errorHtml += '<th style="width: 80px; text-align: center;">Excel Row #</th>';
        errorHtml += '<th style="width: 150px;">Error Type</th>';
        errorHtml += '<th>What Went Wrong</th>';
        errorHtml += '<th style="width: 120px;">Rider ID</th>';
        errorHtml += '</tr>';
        errorHtml += '</thead>';
        errorHtml += '<tbody>';

        summary.errors.forEach((errorItem) => {
          const row = escapeHtml(errorItem.row ?? 'N/A');
          const errorType = escapeHtml(errorItem.error_type ?? 'N/A');
          const message = escapeHtml(errorItem.message ?? '-');
          const riderId = escapeHtml(errorItem.rider_id ?? errorItem.payout_type ?? 'N/A');

          errorHtml += '<tr>';
          errorHtml += `<td class="text-center" style="background: #fff3cd;"><strong style="color: #856404; font-size: 14px;">Row ${row}</strong></td>`;
          errorHtml += `<td><span class="badge badge-danger" style="font-size: 11px;">${errorType}</span></td>`;
          errorHtml += `<td style="font-size: 13px;">${message}</td>`;
          errorHtml += `<td><code>${riderId}</code></td>`;
          errorHtml += '</tr>';
        });

        errorHtml += '</tbody></table>';
        errorHtml += '</div>';
        errorHtml += '</div>';

        Swal.fire({
          icon: 'warning',
          title: `Import Completed with ${escapeHtml(errorCount)} Error(s)`,
          html: errorHtml,
          width: '950px',
          showCancelButton: true,
          confirmButtonText: 'View Detailed Report',
          cancelButtonText: 'Close',
          confirmButtonColor: '#17a2b8',
          cancelButtonColor: '#6c757d',
          customClass: {
            popup: 'text-left'
          }
        }).then((result) => {
          if (result.isConfirmed && errorsRoute) {
            window.open(errorsRoute, '_blank');
          }
        });
        messageShown = true;
      }

      // 3. Success flash (was missing — import redirected here with no alert)
      if (!messageShown && successMessage && successMessage.trim() !== '') {
        const successCount = summary ? (summary.success ?? summary.success_count ?? null) : null;
        let successHtml = '<div style="text-align: center;">';
        successHtml += '<p style="margin-bottom: 12px;">' + escapeHtml(successMessage) + '</p>';
        if (summary) {
          const totalRows = summary.total_rows ?? null;
          const skippedCount = summary.skipped ?? summary.skipped_count ?? 0;
          const missingCount = Array.isArray(summary.missing_records) ? summary.missing_records.length : 0;
          successHtml += '<div style="background: #d4edda; padding: 16px; border-radius: 5px; border: 1px solid #28a745;">';
          if (successCount !== null) {
            successHtml += `<div><strong>Imported:</strong> <span style="color: #28a745; font-size: 20px; font-weight: bold;">${escapeHtml(successCount)}</span></div>`;
          }
          if (totalRows !== null) {
            successHtml += `<div class="mt-1"><strong>Total Rows:</strong> ${escapeHtml(totalRows)}</div>`;
          }
          if (skippedCount > 0 || missingCount > 0) {
            successHtml += `<div class="mt-1"><strong>Skipped / Missing Riders:</strong> ${escapeHtml(Math.max(skippedCount, missingCount))}</div>`;
          }
          successHtml += '</div>';
        }
        successHtml += '</div>';

        Swal.fire({
          icon: 'success',
          title: 'Import Successful',
          html: successHtml,
          confirmButtonText: 'OK',
          confirmButtonColor: '#28a745',
          timer: 4000,
          timerProgressBar: true
        });
      }
    })();
  });
</script>
@endsection
