@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@php
  $__iraModule = $module ?? request('module', 'rider');
  $__iraTitle = $pageTitle ?? ($__iraModule === 'live' ? 'Import Live Activities' : 'Import Rider Activities');
@endphp
@section('title', $__iraTitle)

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/nb-wave-banner.css') }}?v={{ @filemtime(public_path('css/nb-wave-banner.css')) ?: time() }}">
<style>
  :root {
    --ira-blue-900: #1e3a8a;
    --ira-blue-600: #2563eb;
    --ira-blue-100: #dbeafe;
    --ira-blue-50: #eff6ff;
    --ira-amber: #f59e0b;
    --ira-green: #16a34a;
    --ira-red: #dc2626;
    --ira-slate-900: #0f172a;
    --ira-slate-700: #334155;
    --ira-slate-500: #64748b;
    --ira-line: #e5e9f2;
    --ira-radius: 10px;
    --ira-ctl-h: 36px;
    --ira-btn-h: 30px;
  }

  .ira-page {
    padding: 0 0 32px;
  }

  .ira-hdr.nb-wave-banner {
    min-height: 44px;
    padding: 5px 10px;
    border-left-width: 6px;
    border-radius: 16px 16px 0 0;
    flex-wrap: nowrap;
    gap: 10px;
    margin-bottom: 0;
  }

  .ira-hdr .nb-wave-banner__ico {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: var(--ira-amber);
    box-shadow: 0 0 0 3px rgba(245, 158, 11, .25);
    color: #1e293b;
    font-size: 16px;
  }

  .ira-hdr .nb-wave-banner__title {
    font-size: 15px;
    font-weight: 700;
    margin: 0;
    line-height: 1.2;
  }

  .ira-hdr .nb-wave-banner__sub {
    font-size: 11px;
    margin: 0;
    opacity: .88;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .ira-stats {
    display: flex;
    gap: 5px;
    flex-shrink: 0;
    margin-left: auto;
  }

  .ira-stat {
    width: 118px;
    height: 34px;
    border-radius: 9px;
    padding: 2px 10px;
    background: rgba(255, 255, 255, .12);
    border: 1px solid rgba(255, 255, 255, .22);
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #fff;
    text-decoration: none;
  }

  .ira-stat .v {
    font-size: 12.5px;
    font-weight: 800;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .ira-stat .l {
    font-size: 8.5px;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    opacity: .9;
  }

  .ira-stat.is-on {
    border: 1.5px solid #fff;
    background: rgba(255, 255, 255, .16);
  }

  .ira-stat.is-btn {
    align-items: center;
    cursor: pointer;
    gap: 1px;
  }

  .ira-stat.is-btn:hover {
    background: rgba(255, 255, 255, .25);
    color: #fff;
    text-decoration: none;
  }

  .ira-back {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    background: rgba(255, 255, 255, .15);
    border: 1px solid rgba(255, 255, 255, .3);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    text-decoration: none;
  }

  .ira-back:hover {
    background: rgba(255, 255, 255, .28);
    color: #fff;
    text-decoration: none;
  }

  .ira-card {
    background: #fff;
    border: 1px solid var(--ira-line);
    border-top: none;
    border-radius: 0 0 16px 16px;
    box-shadow: 0 4px 20px rgba(15, 23, 42, .06);
    padding: 16px 20px;
  }

  .ira-steps {
    height: var(--ira-ctl-h);
    display: flex;
    align-items: center;
    background: #f8fafc;
    border: 1px solid var(--ira-line);
    border-radius: var(--ira-radius);
    padding: 3px;
    margin-bottom: 12px;
  }

  .ira-step {
    flex: 1;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--ira-slate-500);
    position: relative;
  }

  .ira-step b {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
  }

  .ira-step:not(:last-child)::after {
    content: '';
    position: absolute;
    right: -6px;
    top: 50%;
    width: 12px;
    height: 2px;
    background: #cbd5e1;
  }

  .ira-step.is-on {
    background: var(--ira-blue-600);
    color: #fff;
    box-shadow: 0 3px 10px rgba(37, 99, 235, .3);
  }

  .ira-step.is-on b {
    background: #fff;
    color: var(--ira-blue-600);
  }

  .ira-step.is-done {
    color: #15803d;
  }

  .ira-step.is-done b {
    background: var(--ira-green);
    color: #fff;
    font-size: 0;
  }

  .ira-step.is-done b::before {
    content: '✓';
    font-size: 11px;
  }

  .ira-ctl-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    flex-wrap: nowrap;
    width: 100%;
    min-width: 0;
  }
  .ira-field {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 0 0 auto;
    min-width: 0;
  }
  .ira-module-select {
    height: var(--ira-ctl-h);
    min-width: 160px;
    width: 180px;
    border: 1px solid #cbd5e1;
    border-radius: var(--ira-radius);
    background: #fff;
    color: var(--ira-slate-900);
    font: 600 13px inherit;
    padding: 0 10px;
    flex: 0 0 auto;
  }

  .ira-lbl {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--ira-slate-700);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
  }

  .ira-lbl i {
    color: var(--ira-blue-600);
    font-size: 15px;
  }

  .ira-pdd {
    position: relative;
    flex: 1;
    max-width: 340px;
    min-width: 200px;
  }

  .ira-pdd-ro {
    height: var(--ira-ctl-h);
    width: 220px;
    min-width: 180px;
    max-width: 240px;
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: var(--ira-radius);
    background: #f8fafc;
    color: var(--ira-slate-900);
    font: 600 13px inherit;
    cursor: default;
    user-select: none;
    box-sizing: border-box;
  }

  .ira-pdd-ro .nm {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .ira-pdd-ro .lock {
    color: var(--ira-slate-500);
    font-size: 14px;
  }

  .ira-pdd-btn {
    height: var(--ira-ctl-h);
    width: 100%;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: var(--ira-radius);
    background: #fff;
    cursor: pointer;
    font: 600 13px inherit;
    color: var(--ira-slate-900);
    text-align: left;
  }

  .ira-pdd.is-open .ira-pdd-btn {
    border-color: var(--ira-blue-600);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
  }

  .ira-pdd-btn .nm {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .ira-pdd-btn i {
    color: var(--ira-slate-500);
    transition: .2s;
  }

  .ira-pdd.is-open .ira-pdd-btn i {
    transform: rotate(180deg);
  }

  .ira-pdd-menu {
    display: none;
    position: absolute;
    top: 42px;
    left: 0;
    width: 100%;
    min-width: 240px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 14px 34px rgba(15, 23, 42, .18);
    z-index: 50;
    padding: 6px;
  }

  .ira-pdd.is-open .ira-pdd-menu {
    display: block;
  }

  .ira-pdd-menu input {
    width: 100%;
    height: 32px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0 10px;
    font-size: 12px;
    margin-bottom: 6px;
    outline: none;
  }

  .ira-pdd-menu input:focus {
    border-color: var(--ira-blue-600);
  }

  .ira-pdd-it {
    display: flex;
    align-items: center;
    padding: 8px 10px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
  }

  .ira-pdd-it:hover {
    background: #f1f5f9;
  }

  .ira-pdd-it.is-sel {
    background: var(--ira-blue-50);
    color: #1d4ed8;
  }

  .ira-pdd-it .ck {
    margin-left: auto;
    display: none;
    color: var(--ira-blue-600);
    font-weight: 800;
  }

  .ira-pdd-it.is-sel .ck {
    display: inline;
  }

  .ira-pdd-it.is-dis {
    color: #94a3b8;
    cursor: not-allowed;
  }

  .ira-pdd-it.is-dis:hover {
    background: transparent;
  }

  .ira-info {
    height: var(--ira-ctl-h);
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 0 5px 0 12px;
    border-radius: var(--ira-radius);
    border: 1px solid #bfdbfe;
    background: var(--ira-blue-50);
    color: #1e40af;
    font-size: 12px;
    white-space: nowrap;
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
  }

  .ira-info-txt {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .ira-info a {
    background: var(--ira-blue-600);
    color: #fff;
    border-radius: 7px;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    margin-left: 4px;
    flex: 0 0 auto;
  }
  @media (max-width: 1100px) {
    .ira-ctl-row { flex-wrap: wrap; }
    .ira-info { flex: 1 1 100%; }
  }

  .ira-info a:hover {
    color: #fff;
    filter: brightness(1.05);
  }

  .ira-filehelp {
    height: var(--ira-ctl-h);
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
    border: 1px solid var(--ira-line);
    border-radius: var(--ira-radius);
    background: #fff;
    white-space: nowrap;
    flex: 0 0 auto;
    flex-shrink: 0;
  }

  .ira-filehelp a {
    font-size: 12px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--ira-blue-600);
    font-weight: 500;
  }

  .ira-filehelp a span {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: var(--ira-blue-600);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 12px;
  }

  .ira-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    border-top: 1px solid #eef2f7;
    padding-top: 10px;
    margin-top: 10px;
  }

  .ira-btn {
    height: var(--ira-btn-h);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 12px;
    border-radius: var(--ira-radius);
    font: 700 12px inherit;
    cursor: pointer;
    border: 1px solid;
    text-decoration: none;
  }

  .ira-btn-warn {
    color: #b45309;
    border-color: #fcd34d;
    background: #fffbeb;
  }

  .ira-btn-warn:hover {
    background: #fef3c7;
    color: #92400e;
    text-decoration: none;
  }

  .ira-btn-pri {
    color: #fff;
    border-color: transparent;
    background: linear-gradient(135deg, #1d4ed8, #2563eb);
  }

  .ira-btn-pri:hover {
    color: #fff;
    filter: brightness(1.05);
    text-decoration: none;
  }

  .ira-btn-pri:disabled {
    opacity: .5;
    cursor: not-allowed;
    filter: none;
  }

  @media (max-width: 1100px) {
    .ira-stats {
      display: none;
    }
  }
</style>
@endpush

@section('content')
@php
$defaultCustomerId = $defaultCustomerId ?? \App\Services\RiderActivities\RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID;
$selectedCustomerId = (int) old('customer_id', $defaultCustomerId);
$module = $module ?? \App\Services\RiderActivities\RiderActivityImportMappingService::TYPE_RIDER;
$importType = $importType ?? $module;
$moduleOptions = $moduleOptions ?? [
  'rider' => 'Rider Activities',
  'live' => 'Live Activities',
  'roster' => 'Roster',
];
$moduleUrls = $moduleUrls ?? [];
$pageTitle = $pageTitle ?? 'Import Rider Activities';
$pageSub = $pageSub ?? 'Bulk import rider activities · Excel / CSV';
$formAction = $formAction ?? route('rider.activities_import_page', ['module' => $module]);
$backUrl = $backUrl ?? route('riderActivities.index');
$fromRoster = $fromRoster ?? (request()->filled('customer_id') || request()->filled('project_id') || request()->boolean('from_roster'));
$errorsRoute = $importType === 'live'
  ? route('rider.live_activities_import_errors')
  : route('rider.activities_import_errors', ['type' => 'noon']);
  $configuredCustomerIds = $configuredCustomerIds ?? [];
  $customers = $customers ?? collect();
  $fieldLabels = $fieldLabels ?? \App\Services\RiderActivities\RiderActivityImportMappingService::fieldLabels();
  $previewConfigs = $previewConfigs ?? [];
  $previewUrl = $previewUrl ?? route('rider.activities_import_preview');
  $importSettingsUrl = $importSettingsUrl ?? null;
  $importMonth = now()->format('M Y');

  $selectedCustomer = $customers->firstWhere('id', $selectedCustomerId);
  $selectedProjectLabel = $selectedCustomer
    ? trim(explode('(', (string) $selectedCustomer->name)[0])
    : '—';

  $projectOptions = $customers->map(function ($customer) use ($configuredCustomerIds, $defaultCustomerId) {
      $id = (int) $customer->id;
      $ready = in_array($id, $configuredCustomerIds, true) || $id === (int) $defaultCustomerId;
      return [
          'id' => $id,
          'name' => (string) $customer->name,
          'short' => trim(explode('(', (string) $customer->name)[0]),
          'ready' => $ready,
      ];
  })->values();
@endphp

<div class="container-fluid ira-page">
  <div class="nb-wave-banner ira-hdr" id="iraHdr">
    <div class="nb-wave-banner__brand">
      <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-import"></i></div>
    <div>
        <h1 class="nb-wave-banner__title">{{ $pageTitle }}</h1>
        <p class="nb-wave-banner__sub">{{ $pageSub }}</p>
      </div>
    </div>

    <div class="ira-stats">
      <div class="ira-stat is-on" title="Selected project">
        <div class="v" id="ira-stat-project">{{ $selectedProjectLabel }}</div>
        <div class="l">Project</div>
      </div>
      <div class="ira-stat" title="">
        <div class="v" id="ira-stat-file">No file</div>
        <div class="l">File</div>
      </div>
      <div class="ira-stat">
        <div class="v" id="ira-stat-rows">0</div>
        <div class="l">Rows in file</div>
      </div>
      <div class="ira-stat">
        <div class="v">{{ $importMonth }}</div>
        <div class="l">Import month</div>
      </div>
      @can('gn_settings')
    @if($importSettingsUrl)
      <a class="ira-stat is-btn" id="ira-mappings-link" href="{{ $importSettingsUrl }}?customer_id={{ $selectedCustomerId }}" title="Configure Mappings" target="_blank">
        <i class="ti ti-settings" style="font-size:13px"></i>
        <div class="l">Mappings</div>
      </a>
      @endif
      @endcan
    </div>

    <a href="{{ $backUrl }}" class="ira-back" title="{{ !empty($fromRoster) ? 'Back to Roster' : 'Back' }}">
      <i class="ti ti-arrow-left"></i>
    </a>
  </div>

  <div class="ira-card">
    <div class="ira-steps" id="ira-steps">
      <div class="ira-step" data-s="1"><b>1</b>Project</div>
      <div class="ira-step" data-s="2"><b>2</b>Upload File &amp; Preview</div>
      <div class="ira-step" data-s="3"><b>3</b>Start Import</div>
    </div>

    <form
      action="{{ $formAction }}"
      method="POST"
      enctype="multipart/form-data"
      id="rider-activities-import-page-form">
      @csrf
      <input type="hidden" name="module" id="ira-module-hidden" value="{{ $module }}">

      <div class="ira-ctl-row">
        <div class="ira-field">
          <label class="ira-lbl"><i class="ti ti-briefcase"></i>Project</label>
          <div class="ira-pdd-ro" id="ira-project-ro" title="Project comes from Roster and cannot be changed here">
            <span class="nm" id="ira-pdd-label">{{ $selectedCustomer?->name ?? 'No project selected' }}</span>
            <i class="ti ti-lock lock" aria-hidden="true"></i>
          </div>
          <select name="customer_id" id="ira-customer-select" class="d-none" required>
            @php
              $lockedOpt = $projectOptions->firstWhere('id', $selectedCustomerId)
                ?: $projectOptions->first()
                ?: ['id' => $defaultCustomerId, 'name' => 'Default Project', 'short' => 'Default', 'ready' => true];
            @endphp
            <option
              value="{{ $lockedOpt['id'] }}"
              selected
              data-ready="{{ !empty($lockedOpt['ready']) ? '1' : '0' }}"
              data-short="{{ $lockedOpt['short'] ?? '' }}"
              data-name="{{ $lockedOpt['name'] ?? '' }}">
              {{ $lockedOpt['name'] ?? 'Project' }}
            </option>
          </select>
        </div>

        <div class="ira-field">
          <label class="ira-lbl" for="ira-module-select"><i class="ti ti-boxes"></i>Module</label>
          <select id="ira-module-select" class="ira-module-select" aria-label="Import module">
            @foreach($moduleOptions as $modKey => $modLabel)
              <option value="{{ $modKey }}" @selected($module === $modKey)>{{ $modLabel }}</option>
            @endforeach
          </select>
        </div>

        <div class="ira-info">
          <i class="ti ti-info-circle"></i>
          <span class="ira-info-txt">Project is fixed from Roster. Mappings auto-load for the selected module.</span>
          <a href="{{ url('sample/noon_activity_sample.xlsx') }}" download>
            <i class="ti ti-download"></i> Download sample file
          </a>
        </div>

        <div class="ira-filehelp">
          <span class="ira-lbl">File</span>
          <a href="javascript:void(0);" id="ira-mapping-help">
            <span>?</span> How does column mapping work?
          </a>
        </div>
      </div>

        @include('rider_activities.partials.file_preview', [
        'previewPrefix' => 'rider-act-import-pg',
        'previewUrl' => $previewUrl,
        'fieldLabels' => $fieldLabels,
        'previewConfigs' => $previewConfigs,
        'previewLayout' => 'redesign',
        'customerSelectSelector' => '#ira-customer-select',
        'defaultHeaderRowsToSkip' => \App\Services\RiderActivities\RiderActivityImportMappingService::defaultHeaderRowsToSkip($importType ?? $module ?? 'rider'),
      ])

      <div class="ira-actions">
        <a href="{{ $errorsRoute }}" class="ira-btn ira-btn-warn" target="_blank">
          <i class="ti ti-alert-triangle"></i> Last Import Errors
        </a>
        <button type="submit" class="ira-btn ira-btn-pri" id="ira-start-btn" disabled>
          <i class="ti ti-upload"></i> Start Import
        </button>
      </div>
    </form>
  </div>
</div>

@include('rider_activities.partials.import_ajax_script', [
  'formId' => 'rider-activities-import-page-form',
  'errorsRoute' => $errorsRoute,
  'reloadOnSuccess' => true,
  'confirmWrongRows' => true,
  'previewPrefix' => 'rider-act-import-pg',
  'successRedirect' => $backUrl,
])

<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script>
(function() {
  const projects = @json($projectOptions);
  const importSettingsBase = @json($importSettingsUrl);
  const fieldLabels = @json($fieldLabels);
  const previewConfigs = @json($previewConfigs);
  const moduleUrls = @json($moduleUrls);
  const selectEl = document.getElementById('ira-customer-select');
  const moduleSelect = document.getElementById('ira-module-select');
  const moduleHidden = document.getElementById('ira-module-hidden');
  const pddLabel = document.getElementById('ira-pdd-label');
  const startBtn = document.getElementById('ira-start-btn');
  const mappingsLink = document.getElementById('ira-mappings-link');
  const steps = Array.from(document.querySelectorAll('#ira-steps .ira-step'));
  const helpBtn = document.getElementById('ira-mapping-help');

  function navigateModule(module) {
    const customerId = selectEl ? String(selectEl.value || '') : '';
    const fromRoster = new URLSearchParams(window.location.search).get('from_roster') === '1'
      || !!customerId;
    let base = moduleUrls[module] || '';
    if (!base) return;
    try {
      const u = new URL(base, window.location.origin);
      if (module === 'roster') {
        if (customerId) u.searchParams.set('project_id', customerId);
        u.searchParams.set('module', 'roster');
      } else {
        u.searchParams.set('module', module);
        if (customerId) u.searchParams.set('customer_id', customerId);
        if (fromRoster) u.searchParams.set('from_roster', '1');
      }
      window.location.href = u.pathname + u.search;
    } catch (err) {
      window.location.href = base + (base.indexOf('?') >= 0 ? '&' : '?') +
        (module === 'roster'
          ? ('project_id=' + encodeURIComponent(customerId) + '&module=roster')
          : ('module=' + encodeURIComponent(module) +
            '&customer_id=' + encodeURIComponent(customerId) +
            (fromRoster ? '&from_roster=1' : '')));
    }
  }

  if (moduleSelect) {
    moduleSelect.addEventListener('change', function () {
      const next = String(moduleSelect.value || 'rider');
      if (moduleHidden) moduleHidden.value = next;
      navigateModule(next);
    });
  }

  let hasFile = false;
  let lastValidation = { total: 0, bad: 0, ok: 0 };

  const currentProject = () => {
    const id = parseInt(selectEl?.value || '0', 10);
    return projects.find((p) => p.id === id) || null;
  };

  const updateChrome = () => {
    const project = currentProject();
    const hasProject = !!(selectEl && selectEl.value);
    if (pddLabel && project) {
      pddLabel.textContent = project.name;
    }
    const projectStat = document.getElementById('ira-stat-project');
    if (projectStat) {
      projectStat.textContent = project ? project.short : '—';
    }
    if (mappingsLink && importSettingsBase && project) {
      mappingsLink.href = importSettingsBase + (importSettingsBase.includes('?') ? '&' : '?') + 'customer_id=' + project.id;
    }

    if (steps.length >= 3) {
      steps[0].className = 'ira-step ' + (hasProject ? 'is-done' : 'is-on');
      steps[1].className = 'ira-step ' + (hasFile ? 'is-done' : (hasProject ? 'is-on' : ''));
      steps[2].className = 'ira-step ' + (hasProject && hasFile ? 'is-on' : '');
    }

    if (startBtn) {
      // Allow import when project is locked from roster even if mapping "ready" is soft.
      startBtn.disabled = !(hasProject && hasFile);
    }
  };

  document.addEventListener('ira-preview:file', function(e) {
    const detail = e.detail || {};
    hasFile = !!detail.name;
    const fileStat = document.getElementById('ira-stat-file');
    const rowsStat = document.getElementById('ira-stat-rows');
    if (fileStat) {
      fileStat.textContent = detail.name || 'No file';
      fileStat.parentElement.title = detail.name || '';
    }
    if (rowsStat) {
      rowsStat.textContent = String(detail.dataRows ?? 0);
    }
    updateChrome();
  });

  document.addEventListener('ira-preview:clear', function() {
    hasFile = false;
    lastValidation = { total: 0, bad: 0, ok: 0 };
    const fileStat = document.getElementById('ira-stat-file');
    const rowsStat = document.getElementById('ira-stat-rows');
    if (fileStat) {
      fileStat.textContent = 'No file';
      fileStat.parentElement.title = '';
    }
    if (rowsStat) rowsStat.textContent = '0';
    updateChrome();
  });

  document.addEventListener('ira-preview:validated', function(e) {
    lastValidation = e.detail || lastValidation;
    window.__iraPreviewValidation = lastValidation;
  });

  helpBtn?.addEventListener('click', function(e) {
    e.preventDefault();
    const project = currentProject();
    const config = previewConfigs[project?.id] || previewConfigs[String(project?.id)] || { column_mappings: {} };
    const mappings = config.column_mappings || {};
    const indexToLetter = (index) => {
      let n = parseInt(index, 10) + 1;
      let letter = '';
      while (n > 0) {
        n--;
        letter = String.fromCharCode(65 + (n % 26)) + letter;
        n = Math.floor(n / 26);
      }
      return letter;
    };
    const parts = Object.keys(mappings)
      .map((field) => '<b>' + indexToLetter(mappings[field]) + '</b> → ' + (fieldLabels[field] || field))
      .join(' · ');

    const html = '<ol style="text-align:left;margin:0;padding-left:18px;line-height:1.5">'
      + '<li style="margin-bottom:8px">Each project has its own <b>mapping</b>: which Excel column (A, B, C…) fills which FleetValue field.</li>'
      + '<li style="margin-bottom:8px">The <b>project</b> is fixed from Roster — its mapping is loaded automatically.</li>'
      + '<li style="margin-bottom:8px">Select or drop the file. The preview shows every row; the blue <b>Map</b> row shows the field each column goes to.</li>'
      + '<li style="margin-bottom:8px">Rows with problems turn <b style="color:#b91c1c">red</b>. Hover a red cell to see why.</li>'
      + '<li>Press <b>Start Import</b>. Correct rows are saved; wrong rows are skipped and listed in <b>Last Import Errors</b>.</li>'
      + '</ol>'
      + (parts ? '<p style="margin:12px 0 0;color:#64748b;text-align:left">Mapping for this project: ' + parts + '</p>' : '');

    if (window.Swal) {
      Swal.fire({
        title: 'How does column mapping work?',
        html,
        width: 640,
        confirmButtonText: 'Close'
      });
    } else {
      alert('Column mappings load from Activity Import Settings for the selected project.');
    }
  });

  updateChrome();
})();
</script>
@endsection
