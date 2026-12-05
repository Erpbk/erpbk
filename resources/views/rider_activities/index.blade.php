@extends('layouts.app')

@section('title','Rider Activities')

@php
$hideModuleTopBarSlider = true;
$isAllTab = $isAllTab ?? false;
$isConsolidated = $isConsolidated ?? false;
$projects = $projects ?? collect();
$demoMode = $demoMode ?? ($isAllTab ? 'summary' : 'activities');
$insightCards = $insightCards ?? [];
$projectTicker = $projectTicker ?? [];
$alertsCount = $alertsCount ?? 0;
$filterChips = $filterChips ?? [];
$topBarSliderCategories = $topBarSliderCategories ?? collect();
$topBarOptionStats = $topBarOptionStats ?? [];
$topBarConfig = $topBarConfig ?? \App\Support\ErpModuleRegistry::topBarConfig('riders');
$topBarStatDefinitions = $topBarStatDefinitions ?? app(\App\Services\Module\TopBarListingService::class)->statDefinitions('riders');
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/nb-wave-banner.css') }}?v={{ @filemtime(public_path('css/nb-wave-banner.css')) ?: time() }}">
@include('rider_activities.partials.demo_shell_styles')
@endpush

@section('content')
@can('riders_activities_view')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
  <div class="spinner-border text-primary" role="status"></div>
</div>

<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar" style="z-index: 1111;">
    <div class="filter-header">
      <div class="rider-htt"><b>Filter</b><span>{{ $isAllTab ? 'Narrow the summary list' : 'Narrow the activities list' }}</span></div>
      <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
    </div>
    <div class="filter-body" id="searchTopbody">
      @if($isAllTab)
      <form id="allFilterForm" class="rider-form-layout" action="{{ route('riderActivities.index') }}" method="GET" data-rfp-skip-lock="1">
        <input type="hidden" name="tab" value="all">
        @foreach(['rider_top_option_id', 'top_option_id', 'insight_card', 'insight_ref_date'] as $preserveKey)
          @if(request()->filled($preserveKey))
            <input type="hidden" name="{{ $preserveKey }}" value="{{ request($preserveKey) }}">
          @endif
        @endforeach

        <div class="rider-info-group">
          <div class="card riders-filter-card">
            <div class="card-header"><div class="rider-htt"><b>Identity</b></div></div>
            <div class="card-body">
              <div class="rider-info-fields">
                <div class="rider-info-field">
                  <label for="all_rider_id">Rider</label>
                  <select class="form-control form-select" id="all_rider_id" name="rider_id">
                    <option value="">Select</option>
                    @foreach($riders as $rider)
                    @php
                    $riderStatusLabel = \App\Models\Riders::currentStatusDisplay($rider)['label'] ?? 'Active';
                    $isInactiveRider = (int) ($rider->status ?? 1) !== 1;
                    @endphp
                    <option value="{{ $rider->id }}" {{ (string) request('rider_id') === (string) $rider->id ? 'selected' : '' }}>
                      {{ $rider->name }}@if($isInactiveRider) ({{ $riderStatusLabel }})@endif
                    </option>
                    @endforeach
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="all_rider_status">Rider Status</label>
                  <select class="form-control form-select" id="all_rider_status" name="rider_status">
                    <option value="">All</option>
                    <option value="active" {{ request('rider_status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('rider_status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="vacation" {{ request('rider_status') == 'vacation' ? 'selected' : '' }}>Vacation</option>
                    <option value="absconded" {{ request('rider_status') == 'absconded' ? 'selected' : '' }}>Absconded</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="rider-info-group">
          <div class="card riders-filter-card">
            <div class="card-header"><div class="rider-htt"><b>Assignment</b></div></div>
            <div class="card-body">
              <div class="rider-info-fields">
                <div class="rider-info-field">
                  <label for="all_from_date">From Date</label>
                  <input type="date" name="from_date" id="all_from_date" class="form-control" value="{{ request('from_date') }}">
                </div>
                <div class="rider-info-field">
                  <label for="all_to_date">To Date</label>
                  <input type="date" name="to_date" id="all_to_date" class="form-control" value="{{ request('to_date') }}">
                </div>
                <div class="rider-info-field">
                  <label for="all_billing_month">Billing Month</label>
                  <input type="month" name="billing_month" id="all_billing_month" class="form-control" value="{{ request('billing_month') }}">
                </div>
                <div class="rider-info-field">
                  <label for="all_customer_id">Project</label>
                  <select class="form-control form-select" id="all_customer_id" name="customer_id">
                    <option value="">Select</option>
                    @foreach($projects as $project)
                    <option value="{{ $project->id }}" {{ (string) request('customer_id') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="all_fleet_supervisor">Supervisor</label>
                  <select class="form-control form-select" id="all_fleet_supervisor" name="fleet_supervisor">
                    <option value="">Select</option>
                    @foreach($fleetSupervisors as $supervisor)
                    <option value="{{ $supervisor }}" {{ request('fleet_supervisor') == $supervisor ? 'selected' : '' }}>{{ $supervisor }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="riders-filter-ft">
          <a href="{{ route('riderActivities.index', ['tab' => 'all']) }}" class="rider-btn">Reset</a>
          <button type="submit" class="rider-btn"><i class="ti ti-search"></i>Search</button>
        </div>
      </form>
      @else
      <form id="filterForm" class="rider-form-layout" action="{{ route('riderActivities.index') }}" method="GET" data-rfp-skip-lock="1">
        @foreach(['rider_top_option_id', 'top_option_id', 'insight_card', 'insight_ref_date'] as $preserveKey)
          @if(request()->filled($preserveKey))
            <input type="hidden" name="{{ $preserveKey }}" value="{{ request($preserveKey) }}">
          @endif
        @endforeach

        <div class="rider-info-group">
          <div class="card riders-filter-card">
            <div class="card-header"><div class="rider-htt"><b>Identity</b></div></div>
            <div class="card-body">
              <div class="rider-info-fields">
                <div class="rider-info-field">
                  <label for="id">Rider ID</label>
                  <select class="form-control form-select" id="id" name="id">
                    <option value="" selected>Select</option>
                    @foreach($riders as $rider)
                    <option value="{{ $rider->rider_id }}" {{ request('id') == $rider->rider_id ? 'selected' : '' }}>{{ $rider->rider_id }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="rider_id">Rider</label>
                  <select class="form-control form-select" id="rider_id" name="rider_id">
                    <option value="" selected>Select</option>
                    @foreach($riders as $rider)
                    @php
                    $riderStatusLabel = \App\Models\Riders::currentStatusDisplay($rider)['label'] ?? 'Active';
                    $isInactiveRider = (int) ($rider->status ?? 1) !== 1;
                    @endphp
                    <option value="{{ $rider->id }}" {{ request('rider_id') == $rider->id ? 'selected' : '' }}>
                      {{ $rider->name }}@if($isInactiveRider) ({{ $riderStatusLabel }})@endif
                    </option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="rider-info-group">
          <div class="card riders-filter-card">
            <div class="card-header"><div class="rider-htt"><b>Assignment</b></div></div>
            <div class="card-body">
              <div class="rider-info-fields">
                <div class="rider-info-field">
                  <label for="from_date_range">Date Range</label>
                  <select class="form-control form-select" id="from_date_range" name="from_date_range">
                    <option value="" selected>Select</option>
                    <option value="Today" {{ request('from_date_range') == 'Today' ? 'selected' : '' }}>Today</option>
                    <option value="Yesterday" {{ request('from_date_range') == 'Yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="Last 7 Days" {{ request('from_date_range') == 'Last 7 Days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="Last 30 Days" {{ request('from_date_range') == 'Last 30 Days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="Last 90 Days" {{ request('from_date_range') == 'Last 90 Days' ? 'selected' : '' }}>Last 90 Days</option>
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="from_date">From Date</label>
                  <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
                </div>
                <div class="rider-info-field">
                  <label for="to_date">To Date</label>
                  <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
                </div>
                <div class="rider-info-field">
                  <label for="billing_month">Billing Month</label>
                  <input type="month" name="billing_month" id="billing_month" class="form-control" value="{{ request('billing_month') }}">
                </div>
                <div class="rider-info-field">
                  <label for="customer_id">Project</label>
                  <select class="form-control form-select" id="customer_id" name="customer_id">
                    <option value="" selected>Select</option>
                    @foreach($projects as $project)
                    <option value="{{ $project->id }}" {{ (string) request('customer_id') === (string) $project->id ? 'selected' : '' }}>{{ $project->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="valid_day">Valid Day</label>
                  <select class="form-control form-select" id="valid_day" name="valid_day">
                    <option value="" selected>All</option>
                    <option value="Yes" {{ request('valid_day') == 'Yes' ? 'selected' : '' }}>Valid</option>
                    <option value="No" {{ request('valid_day') == 'No' ? 'selected' : '' }}>Invalid</option>
                    <option value="Off" {{ request('valid_day') == 'Off' ? 'selected' : '' }}>Off</option>
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="fleet_supervisor">Supervisor</label>
                  <select class="form-control form-select" id="fleet_supervisor" name="fleet_supervisor">
                    <option value="" selected>Select</option>
                    @foreach($fleetSupervisors as $supervisor)
                    <option value="{{ $supervisor }}" {{ request('fleet_supervisor') == $supervisor ? 'selected' : '' }}>{{ $supervisor }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="rider-info-field">
                  <label for="bike_assignment_status">Status</label>
                  <select class="form-control form-select" id="bike_assignment_status" name="bike_assignment_status">
                    <option value="">Select</option>
                    <option value="Active" {{ request('bike_assignment_status', 'Active') == 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ request('bike_assignment_status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="riders-filter-ft">
          <a href="{{ route('riderActivities.index') }}" class="rider-btn">Reset</a>
          <button type="submit" class="rider-btn"><i class="ti ti-search"></i>Search</button>
        </div>
      </form>
      @endif
    </div>
</div>

@php
  $toggleFavoriteBase = preg_replace('#/0$#', '', route('riders.toggleFavorite', ['id' => 0]));
@endphp
<div class="ra-demo" id="riderActivitiesDemo"
     data-toggle-favorite="{{ $toggleFavoriteBase }}"
     data-csrf="{{ csrf_token() }}">
  <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>
  <div class="ra-wrap">
    @include('flash::message')

    <div class="module-list">
      @include('rider_activities.partials.project_ticker', [
        'projectTicker' => $projectTicker,
        'demoMode' => $demoMode,
      ])
    </div>

    <div class="module-list ra-module-toolbar">
      @include('rider_activities.partials.demo_toolbar', [
        'demoMode' => $demoMode,
        'alertsCount' => $alertsCount,
        'filterChips' => $filterChips,
        'activeActivitiesTab' => $isAllTab ? 'summary' : 'activities',
      ])
    </div>

    @if($isAllTab && $isConsolidated)
    <div class="alert alert-info mb-0 mt-3 py-2">
      Showing one consolidated row per rider
      @if(request('rider_id')) for the selected rider @endif
      @if(request('from_date') && request('to_date'))
        between <strong>{{ \Carbon\Carbon::parse(request('from_date'))->format('d M Y') }}</strong>
        and <strong>{{ \Carbon\Carbon::parse(request('to_date'))->format('d M Y') }}</strong>
      @elseif(request('from_date'))
        from <strong>{{ \Carbon\Carbon::parse(request('from_date'))->format('d M Y') }}</strong>
      @elseif(request('to_date'))
        up to <strong>{{ \Carbon\Carbon::parse(request('to_date'))->format('d M Y') }}</strong>
      @elseif(request('billing_month'))
        for billing month <strong>{{ \Carbon\Carbon::parse(request('billing_month') . '-01')->format('M-Y') }}</strong>
      @else
        across all activity records
      @endif.
    </div>
    @endif

    <div id="raInsightBannerWrap">
      @include('rider_activities.partials.insight_cards', [
        'insightCards' => $insightCards,
        'demoMode' => $demoMode,
        'projects' => $projects,
      ])
    </div>

    @include('rider_activities.partials.activities_strip', [
      'projects' => $projects ?? collect(),
      'dubaiNow' => $dubaiNow ?? \App\Support\AppTimezone::now(\App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null)),
      'listRoute' => 'riderActivities.index',
      'listRouteParams' => $isAllTab ? ['tab' => 'all'] : [],
      'importPageUrl' => route('rider.activities_import_page'),
      'importTitlePrefix' => 'Import Rider Activities',
    ])

    <div class="ra-tbox" id="table-data">
      @include('rider_activities.table', [
        'data' => $data,
        'totals' => $totals ?? [],
        'isConsolidated' => $isConsolidated,
        'isAllTab' => $isAllTab,
        'hideDay' => $isAllTab,
      ])
    </div>
  </div>
</div>

@include('rider_activities.partials.whatsapp_alerts_drawer', [
  'demoMode' => $demoMode,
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

    @unless($isAllTab)
    raFilterSelect2($('#fleet_supervisor'), "Filter By Fleet SuperVisor");
    raFilterSelect2($('#rider_id'), "Filter By Rider");
    raFilterSelect2($('#from_date_range'), "Filter By From Date Range");
    raFilterSelect2($('#id'), "Filter By Rider ID");
    raFilterSelect2($('#payout_type'), "Filter By Payout Type");
    raFilterSelect2($('#valid_day'), "Filter By Valid Day");
    raFilterSelect2($('#customer_id'), "Filter By Project");
    raFilterSelect2($('#bike_assignment_status'), "Filter By Bike Assignment");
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
    @else
    raFilterSelect2($('#all_fleet_supervisor'), "Filter By Fleet SuperVisor");
    raFilterSelect2($('#all_rider_id'), "Filter By Rider");
    raFilterSelect2($('#all_customer_id'), "Filter By Project");
    raFilterSelect2($('#all_rider_status'), "Filter By Rider Status");
    @endunless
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

    // Filter sidebar — click only (same as riders list)
    $(document).on('click', '#openFilterSidebar, .openFilterSidebar, #raFilterBtn', function(e) {
      e.preventDefault();
      $('#filterSidebar').addClass('open');
      $('#filterOverlay').addClass('show');
      document.getElementById('raFilterBtn')?.classList.add('is-open');
      return false;
    });

    $('#closeSidebar, #filterOverlay').on('click', function() {
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
      document.getElementById('raFilterBtn')?.classList.remove('is-open');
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

    @unless($isAllTab)
    $('#filterForm').on('submit', function(e) {
      e.preventDefault();

      $('#loading-overlay').show();
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
      document.getElementById('raFilterBtn')?.classList.remove('is-open');

      const loaderStartTime = Date.now();
      const formEl = this;

      // Exclude _token and empty fields; keep insight / top-bar context
      let filteredFields = $(this).serializeArray().filter(field => field.name !== '_token' && field.value.trim() !== '');
      filteredFields = raPreserveFilterParams(formEl, filteredFields);
      let formData = $.param(filteredFields);

      $.ajax({
        url: "{{ route('riderActivities.index') }}",
        type: "GET",
        data: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(data) {
          $('#table-data').html(data.tableData);

          // Update totals cards if totals are provided
          if (data.totals) {
            $('#total_orders').text(parseInt(data.totals.total_orders || 0).toLocaleString());
            $('#avg_ontime').text(parseFloat(data.totals.avg_ontime || 0).toFixed(2) + '%');
            $('#total_rejected').text(parseInt(data.totals.total_rejected || 0).toLocaleString());
            $('#total_hours').text(parseFloat(data.totals.total_hours || 0).toFixed(2));
          }

          raApplyFilterUi(data, formData, formEl);

          // Reinitialize table sorting after AJAX load
          setTimeout(() => {
            initializeTableSorting();
          }, 100);

          // Update URL
          let newUrl = "{{ route('riderActivities.index') }}" + (formData ? '?' + formData : '');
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
    @else
    $('#allFilterForm').on('submit', function(e) {
      e.preventDefault();

      $('#loading-overlay').show();
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
      const loaderStartTime = Date.now();
      const formEl = this;

      let filteredFields = $(this).serializeArray().filter(field => field.name !== '_token' && String(field.value).trim() !== '');
      filteredFields = raPreserveFilterParams(formEl, filteredFields);
      let formData = $.param(filteredFields);

      $.ajax({
        url: "{{ route('riderActivities.index') }}",
        type: "GET",
        data: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(data) {
          $('#table-data').html(data.tableData);
          raApplyFilterUi(data, formData, formEl);

          if (data.totals) {
            $('#working_days').text(parseInt(data.totals.valid_days || 0).toLocaleString());
            $('#total_orders').text(parseInt(data.totals.total_orders || 0).toLocaleString());
            $('#avg_ontime').text(parseFloat(data.totals.avg_ontime || 0).toFixed(2) + '%');
            $('#total_rejected').text(parseInt(data.totals.total_rejected || 0).toLocaleString());
            $('#total_hours').text(parseFloat(data.totals.total_hours || 0).toFixed(2));
          }

          setTimeout(() => {
            initializeTableSorting();
          }, 100);

          let newUrl = "{{ route('riderActivities.index') }}" + (formData ? '?' + formData : '');
          history.pushState(null, '', newUrl);

          // Reload when consolidated mode toggles so the info banner stays in sync
          if (typeof data.isConsolidated !== 'undefined') {
            const currentlyConsolidated = {
              {
                $isConsolidated ? 'true' : 'false'
              }
            };
            if (data.isConsolidated !== currentlyConsolidated) {
              window.location.href = newUrl;
              return;
            }
          }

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
    @endunless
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
  });
</script>

<script>
  // Display SweetAlert messages from session flash
  document.addEventListener('DOMContentLoaded', function() {
    @php
    $successMessage = session('success');
    $errorMessage = session('error');
    @endphp

    const successMessage = @json($successMessage ?? '');
    const errorMessage = @json($errorMessage ?? '');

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

    // Show error message from session flash if exists
    if (errorMessage) {
      // Check if error message contains multiple errors (separated by |)
      const errorParts = errorMessage.split(' | ');

      if (errorParts.length > 1) {
        // Multiple errors - show in a list
        let errorList = '<ul style="text-align: left; margin: 0; padding-left: 20px; max-height: 400px; overflow-y: auto;">';
        errorParts.forEach((error) => {
          errorList += `<li style="margin-bottom: 8px;">${escapeHtml(error)}</li>`;
        });
        errorList += '</ul>';

        Swal.fire({
          icon: 'error',
          title: '?? Import Failed',
          html: errorList,
          confirmButtonText: 'OK',
          confirmButtonColor: '#dc3545',
          width: '700px',
          customClass: {
            popup: 'text-left'
          }
        });
      } else {
        // Single error message
        Swal.fire({
          icon: 'error',
          title: '?? Import Failed',
          text: errorMessage,
          confirmButtonText: 'OK',
          confirmButtonColor: '#dc3545'
        });
      }
    }

    // Show success message from session flash if exists
    if (successMessage) {
      Swal.fire({
        icon: 'success',
        title: '? Import Successful',
        text: successMessage,
        confirmButtonText: 'OK',
        confirmButtonColor: '#28a745',
        timer: 3000,
        timerProgressBar: true
      });
    }
  });
</script>
@endsection