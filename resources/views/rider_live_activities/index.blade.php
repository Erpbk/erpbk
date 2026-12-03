@extends('layouts.app')

@section('title','Rider Live Activities')

@php
$hideModuleTopBarSlider = true;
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
  .ra-demo #raInsightBanner .nb-wave-banner__stat.is-on,
  .ra-demo #raInsightBanner .nb-wave-banner__stat:first-child {
    outline: 2px solid #fff;
    outline-offset: -2px;
  }
  .la-strip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #f5f7fb;
    border: 1px solid #e5e9f2;
    border-top: 0;
    padding: 6px 12px;
    flex-wrap: wrap;
  }
  .la-strip-l { display: flex; align-items: center; gap: 8px; position: relative; }
  .la-pj { position: relative; }
  .la-pbtn {
    display: inline-flex; align-items: center; gap: 8px; height: 32px; padding: 0 10px;
    border: 1px solid #e3e8f1; border-radius: 8px; background: #fff; color: #101828;
    font-weight: 700; font-size: 14px; cursor: pointer;
  }
  .la-pbtn-name { color: #1e4fc2; }
  .la-pmenu {
    display: none; position: absolute; top: 38px; left: 0; z-index: 40; min-width: 290px;
    background: #fff; border: 1px solid #e5e9f2; border-radius: 14px;
    box-shadow: 0 12px 32px rgba(16,24,40,.16); padding: 6px 0;
  }
  .la-pmenu.is-open { display: block; }
  .la-pmenu-hd { padding: 8px 14px; font-size: 13px; font-weight: 700; color: #667085; border-bottom: 1px solid #eef1f6; }
  .la-prow { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 0 10px 0 0; }
  .la-prow:hover { background: #f5f8ff; }
  .la-prow.is-sel { background: #e9f0fd; }
  .la-pnm { flex: 1; padding: 10px 14px; color: #1e4fc2; font-weight: 600; font-size: 15px; text-decoration: none; }
  .la-pnm small { color: #667085; font-size: 12px; font-weight: 600; margin-left: 6px; }
  .la-mimp {
    display: inline-flex; align-items: center; gap: 5px; height: 26px; padding: 0 9px;
    border: 1px solid #cfdaf3; border-radius: 7px; background: #fff; color: #1e4fc2;
    font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap;
  }
  .la-mimp:hover,
  .la-mimp:hover i,
  .la-mimp:focus-visible {
    background: #1e4fc2;
    border-color: #1e4fc2;
    color: #fff !important;
  }
  .la-legend { display: flex; align-items: center; gap: 14px; color: #475467; font-size: 13px; flex-wrap: wrap; }
  .la-legend span { display: inline-flex; align-items: center; gap: 5px; }
  .la-legend i { width: 12px; height: 12px; border-radius: 3px; border: 1.6px solid; display: inline-block; background: transparent; }
  .la-dnav { display: flex; gap: 8px; flex-wrap: wrap; }
  .la-box {
    height: 32px; display: inline-flex; align-items: center; gap: 8px; padding: 0 10px;
    border: 1px solid #cfdaf3; border-radius: 8px; background: #fff; color: #1e4fc2;
    font-weight: 600; font-size: 13px; white-space: nowrap;
  }
  .la-box.la-live { border-color: #bbf7d0; color: #15803d; }
  .la-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.2); }
  .la-nm { display: flex; flex-direction: column; line-height: 1.25; text-decoration: none; }
  .la-nm-name { color: #1e4fc2; font-weight: 600; white-space: normal; }
  .la-nm-id { color: #667085; font-size: 12px; }
  .la-blk {
    display: flex; align-items: center; justify-content: flex-start; width: 100%; min-width: 110px;
    height: 38px; padding: 0 12px; border-radius: 3px; font-weight: 800; font-size: 13px;
  }
  .la-blk.ok, .la-blk.sh {
    color: #fff; border: 1.5px solid #5eead4;
    background: repeating-linear-gradient(135deg, rgba(255,255,255,.07) 0 6px, transparent 6px 12px), #2f5fd0;
  }
  .la-blk.late {
    color: #7a1414; border: 1.5px solid #b42318;
    background: repeating-linear-gradient(135deg, #fca5a5 0 8px, #fecaca 8px 16px);
  }
  .la-blk.wait { color: #1e4fc2; border: 1.5px dashed #93b4ef; background: #f3f7ff; }
  .la-blk.off { color: #667085; border: 1px solid #e4e7ec; background: #f2f4f7; font-weight: 600; }
  .la-blk.extra { color: #92400e; border: 1.5px solid #f59e0b; background: #fffbeb; }
  .la-none { color: #98a2b3; }
  .ra-demo #raInsightBannerWrap + .la-strip { margin-top: 0; }
  .ra-demo .la-strip + .ra-tbox { margin-top: 0; border-top: 0; border-radius: 0 0 12px 12px; }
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
      'dubaiNow' => $dubaiNow ?? now('Asia/Dubai'),
      'liveImportPageUrl' => $liveImportPageUrl ?? route('rider.live_activities_import_page'),
    ])

    <div class="ra-tbox" id="table-data">
      @include('rider_live_activities.table', [
        'data' => $data,
        'totals' => $totals ?? [],
        'rosterDutyByRider' => $rosterDutyByRider ?? [],
        'dubaiNow' => $dubaiNow ?? now('Asia/Dubai'),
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
<script type="text/javascript">
  (function () {
    const clockEl = document.getElementById('laDubaiClock');
    const pad = (n) => String(n).padStart(2, '0');
    const dubaiParts = () => {
      try {
        const parts = new Intl.DateTimeFormat('en-US', {
          timeZone: 'Asia/Dubai', hour: 'numeric', minute: '2-digit', hour12: true
        }).formatToParts(new Date());
        const get = (t) => (parts.find((p) => p.type === t) || {}).value || '';
        return { h: get('hour'), m: get('minute'), dayPeriod: get('dayPeriod') };
      } catch (e) {
        const d = new Date();
        let h = d.getHours();
        const dayPeriod = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return { h: String(h), m: pad(d.getMinutes()), dayPeriod };
      }
    };
    const tickClock = () => {
      if (!clockEl) return;
      const p = dubaiParts();
      clockEl.textContent = p.h + ':' + p.m + ' ' + p.dayPeriod;
    };
    const dubaiMinutes = () => {
      const p = dubaiParts();
      let h = parseInt(p.h, 10) || 0;
      if (String(p.dayPeriod).toUpperCase() === 'PM' && h < 12) h += 12;
      if (String(p.dayPeriod).toUpperCase() === 'AM' && h === 12) h = 0;
      return h * 60 + (parseInt(p.m, 10) || 0);
    };
    const refreshAttendance = () => {
      const nowMin = dubaiMinutes();
      document.querySelectorAll('.la-att[data-mode="shift"]').forEach((el) => {
        if (el.dataset.present === '1') return;
        const dutyMin = parseInt(el.dataset.dutyMin || '', 10);
        if (Number.isNaN(dutyMin)) return;
        const label = el.dataset.dutyLabel || '';
        if (nowMin < dutyMin) {
          el.classList.remove('late', 'ok');
          el.classList.add('wait');
          el.title = 'Shift not started yet · ' + label;
        } else {
          el.classList.remove('wait', 'ok');
          el.classList.add('late');
          el.title = 'Shift time passed · not logged in · ' + label;
        }
      });
    };
    tickClock();
    refreshAttendance();
    setInterval(function () { tickClock(); refreshAttendance(); }, 1000);

    const pjBtn = document.getElementById('laPjBtn');
    const pjMenu = document.getElementById('laPjMenu');
    pjBtn?.addEventListener('click', function (e) {
      e.stopPropagation();
      const open = pjMenu?.classList.toggle('is-open');
      if (pjMenu) pjMenu.hidden = !open;
      pjBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('#laPj')) {
        pjMenu?.classList.remove('is-open');
        if (pjMenu) pjMenu.hidden = true;
        pjBtn?.setAttribute('aria-expanded', 'false');
      }
    });
  })();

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
      const errorsRoute = @json(route('rider.live_activities_import_errors', ['type' => 'noon']));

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