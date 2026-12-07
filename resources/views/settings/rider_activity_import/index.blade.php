@extends('layouts.settingsPanelLayout')

@section('title', 'Activity Import Settings')

@push('third_party_stylesheets')
<style>
  :root {
    --ais-blue-900: #1e3a8a;
    --ais-blue-700: #1d4ed8;
    --ais-blue-600: #2563eb;
    --ais-blue-100: #dbeafe;
    --ais-blue-50: #eff6ff;
    --ais-amber: #f59e0b;
    --ais-slate-900: #0f172a;
    --ais-slate-700: #334155;
    --ais-slate-500: #64748b;
    --ais-slate-400: #94a3b8;
    --ais-line: #e5e9f2;
    --ais-radius: 10px;
  }

  .ais-page-header {
    margin-bottom: 1.25rem;
  }

  .ais-back-btn {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    background: #fff;
    color: #4b5563;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .ais-back-btn:hover {
    background: #f8fafc;
    color: #111827;
  }

  .ais-title {
    font-size: 1.35rem;
    font-weight: 700;
    color: #111827;
    margin: 0;
    display: flex;
    align-items: center;
    gap: .4rem;
  }

  .ais-subtitle {
    color: #6b7280;
    font-size: .875rem;
    margin: .2rem 0 0;
  }

  .ais-tabs .nav-link {
    color: #6b7280;
    font-weight: 600;
    border: 0;
    border-bottom: 2px solid transparent;
    padding: .7rem 1rem;
  }

  .ais-tabs .nav-link.active {
    color: var(--ais-blue-600);
    background: transparent;
    border-bottom-color: var(--ais-blue-600);
  }

  .ais-card {
    border: 1px solid var(--ais-line);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
  }

  .ais-badge-success {
    background: #dcfce7;
    color: #166534;
    font-weight: 600;
    border-radius: 999px;
    padding: .35rem .75rem;
    font-size: .8rem;
  }

  .ais-badge-primary {
    background: #dbeafe;
    color: #1d4ed8;
    font-weight: 600;
    border-radius: 999px;
    padding: .35rem .75rem;
    font-size: .8rem;
  }

  .ais-badge-warning {
    background: #fef3c7;
    color: #92400e;
    font-weight: 600;
    border-radius: 999px;
    padding: .35rem .75rem;
    font-size: .8rem;
  }

  .ais-map-table {
    margin-bottom: 0;
  }

  .ais-map-table thead th {
    background: #f1f5f9 !important;
    color: var(--ais-slate-700) !important;
    font-weight: 600;
    font-size: .8rem;
    letter-spacing: .02em;
    white-space: nowrap;
    border-color: var(--ais-line);
    padding: .7rem .75rem;
    text-align: left;
  }

  .ais-map-table tbody td {
    vertical-align: middle;
    padding: .55rem .75rem;
    border-color: var(--ais-line);
    background: #fff;
  }

  .ais-map-table tbody tr:hover td {
    background: #f8fafc;
  }

  .ais-map-table tbody tr.is-mapped td {
    background: var(--ais-blue-50);
  }

  /* Hide Excel columns that are not mapped to a FleetValue field */
  .ais-map-table tbody tr.ais-col-row:not(.is-mapped) {
    display: none;
  }

  .ais-map-table .ais-remove-col {
    width: 36px;
    height: 32px;
    border: 1px solid #fecaca;
    background: #fff;
    color: #b91c1c;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }
  .ais-map-table .ais-remove-col:hover {
    background: #fef2f2;
  }
  .ais-map-table .ais-remove-col:disabled {
    opacity: .4;
    cursor: not-allowed;
    border-color: #e5e7eb;
    color: #94a3b8;
    background: #f8fafc;
  }

  .ais-add-field-panel {
    display: none;
    align-items: end;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 14px;
    margin-bottom: 12px;
    border: 1px dashed #93c5fd;
    border-radius: 10px;
    background: #f8fbff;
  }
  .ais-add-field-panel.is-open {
    display: flex;
  }
  .ais-add-field-panel .form-label {
    font-size: 11.5px;
    font-weight: 700;
    color: var(--ais-slate-700);
    margin-bottom: 4px;
  }
  .ais-add-field-panel .form-select {
    min-width: 180px;
    height: 34px;
    font-size: 12.5px;
  }
  .ais-map-empty {
    display: none;
    text-align: center;
    padding: 18px 12px;
    color: var(--ais-slate-500);
    font-size: 13px;
    border: 1px dashed var(--ais-line);
    border-radius: 10px;
    margin-bottom: 12px;
    background: #fafbfc;
  }
  .ais-map-empty.is-visible {
    display: block;
  }

  .ais-col-letter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 28px;
    border-radius: 8px;
    background: var(--ais-slate-900);
    color: #fff;
    font-weight: 700;
    font-size: .8rem;
  }

  .ais-heading-input {
    width: 100%;
    height: 34px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 10px;
    font-size: 12.5px;
    color: var(--ais-slate-700);
    background: #fff;
  }

  .ais-heading-input:focus {
    outline: none;
    border-color: var(--ais-blue-600);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
  }

  .ais-field-select {
    height: 34px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 8px;
    font-size: 12.5px;
    width: 100%;
  }

  .ais-field-select:focus {
    border-color: var(--ais-blue-600);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
  }

  .ais-required-panel {
    border: 1px solid var(--ais-line);
    border-radius: 12px;
    padding: 12px 14px;
    background: #f8fafc;
  }

  .ais-required-panel h6 {
    margin: 0 0 8px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--ais-slate-700);
  }

  .ais-req-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid var(--ais-line);
    background: #fff;
    margin: 0 6px 6px 0;
    font-size: 12px;
    font-weight: 600;
    color: var(--ais-slate-700);
  }

  .ais-req-chip.is-locked {
    background: var(--ais-blue-50);
    border-color: #bfdbfe;
    color: var(--ais-blue-700);
  }

  .ais-req-chip.is-yes:not(.is-locked) {
    border-color: #93c5fd;
    color: var(--ais-blue-700);
  }

  .ais-req-chip .form-check-input {
    width: 2rem;
    height: 1.1rem;
    margin: 0;
    cursor: pointer;
  }

  .ais-info-banner {
    background: var(--ais-blue-50);
    color: #1e40af;
    border-radius: 8px;
    padding: .7rem .9rem;
    font-size: .85rem;
  }

  .ais-help-link {
    color: var(--ais-blue-600);
    font-size: .9rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
  }

  .ais-help-link:hover {
    color: #1d4ed8;
  }

  .ais-mapping-summary {
    font-size: 12.5px;
    color: var(--ais-slate-500);
    line-height: 1.5;
  }

  .ais-mapping-summary b {
    color: var(--ais-slate-900);
  }

  .ais-btn-pri {
    height: 34px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 14px;
    border-radius: var(--ais-radius);
    border: 1px solid transparent;
    background: linear-gradient(135deg, #1d4ed8, #2563eb);
    color: #fff;
    font-weight: 700;
    font-size: 12.5px;
  }

  .ais-btn-pri:hover {
    color: #fff;
    filter: brightness(1.05);
  }

  .ais-btn-warn {
    height: 34px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 14px;
    border-radius: var(--ais-radius);
    border: 1px solid #fcd34d;
    background: #fffbeb;
    color: #b45309;
    font-weight: 700;
    font-size: 12.5px;
  }

  .ais-btn-warn:hover {
    background: #fef3c7;
    color: #92400e;
  }

  .ais-btn-o {
    height: 34px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 14px;
    border-radius: var(--ais-radius);
    border: 1px solid var(--ais-blue-600);
    background: #fff;
    color: var(--ais-blue-600);
    font-weight: 600;
    font-size: 12.5px;
  }

  .ais-btn-o:hover {
    background: var(--ais-blue-50);
    color: var(--ais-blue-700);
  }

  .ais-preview-card {
    border: 1px solid var(--ais-line);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
    background: #fff;
  }

  .ais-preview-card .card-header {
    background: transparent;
    border-bottom: 1px solid var(--ais-line);
    padding: 12px 16px;
  }

  .ais-preview-empty {
    min-height: 160px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    cursor: pointer;
    color: var(--ais-slate-500);
    border: 2px dashed #93c5fd;
    border-radius: 12px;
    background: linear-gradient(180deg, #f8fbff, #eff6ff);
    margin: 12px 16px 16px;
    padding: 20px;
  }

  .ais-preview-empty:hover {
    border-color: var(--ais-blue-600);
    background: var(--ais-blue-100);
  }

  .ais-preview-empty .dz-ic {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: var(--ais-blue-600);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
  }

  .ais-preview-empty .dz-t {
    font-size: 14px;
    font-weight: 700;
    color: var(--ais-slate-900);
  }

  .ais-preview-empty .dz-s {
    font-size: 12px;
  }

  .excel-preview-wrap {
    overflow: auto;
    max-height: 420px;
    border: 1px solid var(--ais-line);
    border-radius: 10px;
    margin: 0 16px 16px;
  }

  .excel-preview-table {
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12px;
    min-width: 100%;
    width: max-content;
    margin: 0;
  }

  .excel-preview-table th,
  .excel-preview-table td {
    border-right: 1px solid #e5e7eb;
    border-bottom: 1px solid #e5e7eb;
    padding: 3px 12px;
    white-space: nowrap;
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    text-align: center;
    line-height: 1.3;
  }

  .excel-preview-table thead tr.letters th {
    background: #1e293b !important;
    color: #fff !important;
    position: sticky;
    top: 0;
    z-index: 3;
    font-weight: 700;
    padding: 5px 12px;
  }

  .excel-preview-table thead tr.map-row th {
    background: var(--ais-blue-100) !important;
    color: #1e40af !important;
    position: sticky;
    top: var(--lh, 26px);
    z-index: 3;
    font-weight: 600;
  }

  .excel-preview-table thead th:first-child,
  .excel-preview-table tbody td:first-child {
    position: sticky;
    left: 0;
    z-index: 4;
  }

  .excel-preview-table tbody td:first-child {
    z-index: 2;
  }

  .excel-preview-table .skipped-row td {
    background: #f3f4f6;
    color: #9ca3af;
  }

  .excel-preview-table .mapped-col {
    background: #f5f9ff;
  }

  .excel-preview-table .sample-row td {
    color: var(--ais-slate-500);
    font-style: italic;
  }

  .excel-preview-table .row-num {
    background: #f1f5f9;
    color: #94a3b8;
    font-weight: 600;
    text-align: center;
    min-width: 36px;
    user-select: none;
  }

  .excel-preview-table thead tr.letters th.row-num {
    background: #0f172a !important;
  }

  .excel-preview-table thead tr.map-row th.row-num {
    background: #bfdbfe !important;
  }
</style>
@endpush

@section('content')
@include('flash::message')
@php
$companySlug = request()->route('company_slug') ?? session('company_slug');
$importType = $importType ?? \App\Services\RiderActivities\RiderActivityImportMappingService::TYPE_RIDER;
$importTypeLabels = $importTypeLabels ?? \App\Services\RiderActivities\RiderActivityImportMappingService::importTypeLabels();
$excelColumnChoices = $excelColumnChoices ?? \App\Services\RiderActivities\RiderActivityImportMappingService::excelColumnChoices();
  $fieldLabels = $fieldLabels ?? \App\Services\RiderActivities\RiderActivityImportMappingService::fieldLabels();
  $columnMappings = $columnMappings ?? [];
  $defaultMappings = $defaultMappings ?? \App\Services\RiderActivities\RiderActivityImportMappingService::defaultColumnMappings($importType);
  $requiredFields = $requiredFields ?? \App\Services\RiderActivities\RiderActivityImportMappingService::requiredFields();
  $lockedFields = \App\Services\RiderActivities\RiderActivityImportMappingService::alwaysRequiredFieldKeys();
$indexUrl = route('settings-panel.rider-activity-import-settings.index', ['company_slug' => $companySlug]);
$storeUrl = route('settings-panel.rider-activity-import-settings.store', ['company_slug' => $companySlug]);
$previewUrl = route('settings-panel.rider-activity-import-settings.preview', ['company_slug' => $companySlug]);
$exportUrl = route('settings-panel.rider-activity-import-settings.export-template', ['company_slug' => $companySlug]);
$backUrl = route('settings-panel.index', ['company_slug' => $companySlug]);

  $indexToField = [];
  foreach ($columnMappings as $fieldKey => $colIndex) {
      if (is_string($fieldKey) && $fieldKey !== \App\Services\RiderActivities\RiderActivityImportMappingService::ORDER_META_KEY) {
          $indexToField[(int) $colIndex] = $fieldKey;
      }
  }
  $maxColIndex = max(array_keys($excelColumnChoices) ?: [25]);
  foreach (array_keys($indexToField) as $idx) {
      $maxColIndex = max($maxColIndex, (int) $idx);
  }
  // Only mapped Excel columns are listed; admin can add more fields on demand.
  $mappedColIndexes = array_keys($indexToField);
  sort($mappedColIndexes, SORT_NUMERIC);
  $displayMax = max(0, $maxColIndex);
@endphp

<div class="ais-page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
  <div class="d-flex align-items-start gap-3">
    <a href="{{ $backUrl }}" class="ais-back-btn mt-1" title="Back to settings">
      <i class="ti ti-arrow-left"></i>
    </a>
    <div>
      <h4 class="ais-title">
        Activity Import Settings
        <i class="ti ti-info-circle text-muted" style="font-size: 1rem;" data-bs-toggle="tooltip" title="Map each Excel column to a FleetValue field for the selected project."></i>
      </h4>
      <p class="ais-subtitle">Configure Excel column mappings for rider activities and live activities.</p>
    </div>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <button type="button" class="ais-btn-o" id="ais-import-preview-btn">
      <i class="ti ti-eye"></i> Import Preview
    </button>
    <button type="button" class="ais-btn-o" id="ais-export-template-btn">
      <i class="ti ti-download"></i> Export Template
    </button>
    <div class="dropdown">
      <button class="btn btn-outline-secondary btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More">
        <i class="ti ti-dots-vertical"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li>
          <a class="dropdown-item" href="{{ url('sample/noon_activity_sample.xlsx') }}" download>
            <i class="ti ti-file-download me-2"></i> Download Noon sample
          </a>
        </li>
        <li>
          <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#aisMappingHelpModal">
            <i class="ti ti-help me-2"></i> How mapping works
          </button>
        </li>
      </ul>
    </div>
  </div>
</div>

<ul class="nav nav-tabs ais-tabs mb-4">
  @foreach($importTypeLabels as $typeKey => $typeLabel)
  <li class="nav-item">
    <a
      class="nav-link @if($importType === $typeKey) active @endif"
      href="{{ route('settings-panel.rider-activity-import-settings.index', ['company_slug' => $companySlug, 'import_type' => $typeKey, 'customer_id' => $selectedCustomerId]) }}">
      {{ $typeLabel }}
    </a>
  </li>
  @endforeach
</ul>

<div class="card ais-card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ $indexUrl }}" class="row g-3 align-items-end mb-4" id="ais-project-form">
      <input type="hidden" name="import_type" value="{{ $importType }}">
      <div class="col-md-5">
        <label class="form-label" for="customer_id">Project</label>
        <select name="customer_id" id="customer_id" class="form-select" onchange="this.form.submit()">
          @foreach($customers as $customer)
          <option value="{{ $customer->id }}" @selected((int) $customer->id === (int) $selectedCustomerId)>
            {{ $customer->name }} (ID: {{ $customer->id }})
          </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-7 d-flex align-items-end pb-1">
        @if((int) $selectedCustomerId === (int) $defaultCustomerId)
        <span class="ais-badge-success"><i class="ti ti-check me-1"></i> Built-in import format active</span>
        @elseif(in_array((int) $selectedCustomerId, $configuredCustomerIds, true))
        <span class="ais-badge-primary">Custom mappings configured</span>
        @else
        <span class="ais-badge-warning">Not configured — import disabled until mappings are saved</span>
        @endif
      </div>
    </form>

    <form method="POST" action="{{ $storeUrl }}" id="ais-settings-form">
      @csrf
      <input type="hidden" name="customer_id" value="{{ $selectedCustomerId }}">
      <input type="hidden" name="import_type" value="{{ $importType }}">
      <div id="ais-hidden-mappings"></div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label" for="header_rows_to_skip">Header rows to skip</label>
          <select class="form-select" id="header_rows_to_skip" name="header_rows_to_skip" required>
            @for($i = 0; $i <= 10; $i++)
              <option value="{{ $i }}" @selected((int) old('header_rows_to_skip', $headerRowsToSkip) === $i)>{{ $i }}</option>
              @endfor
          </select>
          <small class="text-muted">Number of top rows to ignore before data (Noon default: 2).</small>
        </div>
        <div class="col-md-4 d-flex align-items-center pt-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $storedSetting?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Import enabled for this project</label>
          </div>
        </div>
      </div>

      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div>
          <h5 class="mb-0" style="font-size:15px;font-weight:700;">Column mapping</h5>
          <p class="text-muted mb-0" style="font-size:12.5px;">Only FleetValue fields in use are listed. Remove extras, or add a field when needed.</p>
        </div>
        <p class="ais-mapping-summary mb-0" id="ais-mapping-summary"></p>
      </div>

      <div class="ais-map-empty" id="ais-map-empty">No FleetValue fields mapped yet. Click <strong>Add field</strong> to map one.</div>

      <div class="table-responsive mb-3">
        <table class="table table-bordered ais-map-table" id="ais-mapping-table">
          <thead>
            <tr>
              <th style="width: 72px;">Column</th>
              <th>Excel heading</th>
              <th style="width: 260px;">FleetValue field</th>
              <th style="width: 56px;"></th>
            </tr>
          </thead>
          <tbody id="ais-mapping-tbody">
            @forelse($mappedColIndexes as $col)
            @php
                $letter = \App\Services\RiderActivities\RiderActivityImportMappingService::columnIndexToLetter($col);
                $mappedField = $indexToField[$col] ?? '';
                $headingHint = $mappedField !== '' ? ($fieldLabels[$mappedField] ?? $mappedField) : '';
                $isLockedField = in_array($mappedField, $lockedFields, true);
            @endphp
              <tr class="ais-col-row is-mapped" data-col="{{ $col }}">
                <td>
                  <span class="ais-col-letter">{{ $letter }}</span>
              </td>
              <td>
                    <input
                    type="text"
                    class="ais-heading-input"
                    data-col="{{ $col }}"
                    value="{{ $headingHint }}"
                    placeholder="— from file or template —"
                    autocomplete="off">
              </td>
              <td>
                  <select class="ais-field-select" data-col="{{ $col }}">
                    <option value="">— not used —</option>
                    @foreach($fieldLabels as $fieldKey => $fieldLabel)
                      <option value="{{ $fieldKey }}" @selected($mappedField === $fieldKey)>{{ $fieldLabel }}</option>
                  @endforeach
                </select>
              </td>
              <td class="text-center">
                  <button type="button"
                          class="ais-remove-col"
                          data-col="{{ $col }}"
                          title="{{ $isLockedField ? 'Required field' : 'Remove field' }}"
                          @disabled($isLockedField)
                          aria-label="Remove mapping">
                    <i class="ti ti-x"></i>
                </button>
              </td>
            </tr>
            @empty
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="ais-add-field-panel" id="ais-add-field-panel" aria-hidden="true">
        <div>
          <label class="form-label" for="ais-add-field-key">FleetValue field</label>
          <select class="form-select" id="ais-add-field-key"></select>
        </div>
        <div>
          <label class="form-label" for="ais-add-field-col">Excel column</label>
          <select class="form-select" id="ais-add-field-col"></select>
        </div>
        <button type="button" class="ais-btn-pri" id="ais-confirm-add-field-btn">
          <i class="ti ti-check"></i> Add
        </button>
        <button type="button" class="ais-btn-o" id="ais-cancel-add-field-btn">Cancel</button>
      </div>

      <div class="d-flex justify-content-center gap-2 mb-3">
        <button type="button" class="ais-btn-o" id="ais-add-column-btn">
          <i class="ti ti-plus"></i> Add field
        </button>
      </div>

      <div class="ais-required-panel mb-4">
        <h6>Required when mapped</h6>
        <div id="ais-required-chips">
          @foreach($fieldLabels as $fieldKey => $fieldLabel)
            @php
              $isLocked = in_array($fieldKey, $lockedFields, true);
              $isRequired = !empty($requiredFields[$fieldKey]);
              $isMapped = array_key_exists($fieldKey, $columnMappings);
            @endphp
            <label class="ais-req-chip {{ $isLocked ? 'is-locked' : '' }} {{ $isRequired ? 'is-yes' : '' }} {{ $isMapped || $isLocked ? '' : 'd-none' }}" data-field="{{ $fieldKey }}">
              @if($isLocked)
                <i class="ti ti-lock" style="font-size:14px;"></i>
                <input type="hidden" name="required_fields[]" value="{{ $fieldKey }}" class="ais-required-hidden" data-field="{{ $fieldKey }}">
              @else
                <input
                  class="form-check-input ais-required-toggle"
                  type="checkbox"
                  role="switch"
                  name="required_fields[]"
                  value="{{ $fieldKey }}"
                  @checked($isRequired)
                  data-field="{{ $fieldKey }}">
              @endif
              <span>{{ $fieldLabel }}</span>
              <span class="ais-req-state text-muted" style="font-weight:500;font-size:11px;">{{ $isLocked || $isRequired ? 'Yes' : 'No' }}</span>
            </label>
          @endforeach
        </div>
        <small class="text-muted">Date and Rider ID are always required. Toggle other fields only when they are mapped.</small>
      </div>

      <div class="ais-info-banner mb-4">
        <i class="ti ti-info-circle me-1"></i>
        Map columns to FleetValue fields, review the template view below, then click <strong>Save Import Settings</strong>.
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <button type="submit" class="ais-btn-pri">
          <i class="ti ti-device-floppy"></i> Save Import Settings
        </button>
        <button type="button" class="ais-btn-warn" id="reset-defaults-btn">
          <i class="ti ti-refresh"></i> Reset to Noon Defaults
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card ais-preview-card mb-4" id="ais-file-preview-card">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div>
      <h5 class="mb-0" style="font-size:15px;font-weight:700;">Template view</h5>
      <small class="text-muted" id="ais-preview-meta">Live preview of mapped columns for this project</small>
      </div>
    <div class="d-flex gap-2">
      <button type="button" class="ais-btn-o" id="ais-choose-file-btn">
        <i class="ti ti-upload"></i> Load file headings
      </button>
      <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="ais-clear-preview-btn">Clear file</button>
      </div>
    </div>
  <input type="file" id="ais-preview-file" accept=".xlsx,.xls,.csv" hidden>
  <div class="ais-preview-empty" id="ais-preview-empty">
    <div class="dz-ic"><i class="ti ti-table"></i></div>
    <div class="dz-t">Mapped columns template</div>
    <div class="dz-s">Showing sample row from current mappings — or click to load Excel headings from a file</div>
  </div>
  <div id="ais-preview-grid"></div>
</div>

<div class="modal fade" id="aisMappingHelpModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background:linear-gradient(100deg,#1e3a8a,#2f6be0);border-left:6px solid #f59e0b;color:#fff;">
        <h5 class="modal-title">How does column mapping work?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <ol class="mb-3 ps-3">
          <li class="mb-2">Each project has its own <strong>mapping</strong>: which Excel column (A, B, C…) fills which FleetValue field.</li>
          <li class="mb-2">Choose the <strong>project</strong> first — its mapping loads automatically.</li>
          <li class="mb-2">Only <strong>mapped FleetValue fields</strong> appear in the list. Use <strong>Add field</strong> for extras, or remove a row you do not need (Date and Rider ID stay required).</li>
          <li class="mb-2">The blue <strong>Map</strong> row in the template view shows the field each column goes to. Unmapped columns are ignored on import.</li>
          <li class="mb-2">Optional: load a real Excel file to fill the Excel heading column from the file.</li>
          <li>Click <strong>Save Import Settings</strong> so imports for this project use these columns.</li>
        </ol>
        <p class="mb-0 ais-mapping-summary" id="ais-help-mapping-summary"></p>
        </div>
    </div>
  </div>
</div>
@endsection

@push('third_party_scripts')
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const defaultMappings = @json($defaultMappings);
    const fieldLabels = @json($fieldLabels);
    const importType = @json($importType);
    const staticRequiredFields = @json(\App\Services\RiderActivities\RiderActivityImportMappingService::requiredFields());
    const lockedFields = @json(\App\Services\RiderActivities\RiderActivityImportMappingService::alwaysRequiredFieldKeys());
    const defaultHeaderRows = {{ (int) \App\Services\RiderActivities\RiderActivityImportMappingService::defaultHeaderRowsToSkip($importType) }};
    const previewUrl = @json($previewUrl);
    const exportUrl = @json($exportUrl);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const sampleValues = {
      date: @json(date('Y-m-d')),
      rider_id: 'RIDER001',
      payout_type: 'Daily',
      delivery_rating: '5',
      on_shift: 'Yes',
      currently_on_shift: 'Yes',
      online_status: 'Yes',
      login_hr: '8',
      delivered_orders: '20',
      cancelled_orders: '1',
      rejected_orders: '0',
      ontime_orders_percentage: '95'
    };

    const tbody = document.getElementById('ais-mapping-tbody');
    const headerSkip = document.getElementById('header_rows_to_skip');
    const previewFileInput = document.getElementById('ais-preview-file');
    const previewEmpty = document.getElementById('ais-preview-empty');
    const previewGrid = document.getElementById('ais-preview-grid');
    const previewMeta = document.getElementById('ais-preview-meta');
    const hiddenMappings = document.getElementById('ais-hidden-mappings');
    const form = document.getElementById('ais-settings-form');
    const summaryEl = document.getElementById('ais-mapping-summary');
    const helpSummaryEl = document.getElementById('ais-help-mapping-summary');

    let lastPreviewRows = null;
    let lastPreviewCols = 0;
    let fileHeadings = {};

    const indexToLetter = (index) => {
      let n = parseInt(index, 10);
      if (Number.isNaN(n) || n < 0) return '';
      let letter = '';
      n += 1;
      while (n > 0) {
        n--;
        letter = String.fromCharCode(65 + (n % 26)) + letter;
        n = Math.floor(n / 26);
      }
      return letter;
    };

    const escapeHtml = (value) => String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');

    const collectColumnFieldMap = () => {
      const map = {};
      document.querySelectorAll('.ais-field-select').forEach((select) => {
        const col = parseInt(select.dataset.col, 10);
        const field = select.value;
        if (field) {
          map[col] = field;
        }
      });
      return map;
    };

    const collectMappings = () => {
      const mappings = {};
      const colMap = collectColumnFieldMap();
      Object.keys(colMap).forEach((col) => {
        mappings[colMap[col]] = parseInt(col, 10);
      });
      return mappings;
    };

    const fieldOrderFromColumns = () => {
      const order = [];
      const colMap = collectColumnFieldMap();
      Object.keys(colMap)
        .map((c) => parseInt(c, 10))
        .sort((a, b) => a - b)
        .forEach((col) => {
          order.push(colMap[col]);
        });
      return order;
    };

    const syncRequiredChips = () => {
      const mappings = collectMappings();
      document.querySelectorAll('.ais-req-chip').forEach((chip) => {
        const field = chip.dataset.field;
        const locked = lockedFields.includes(field);
        const mapped = locked || Object.prototype.hasOwnProperty.call(mappings, field);
        chip.classList.toggle('d-none', !mapped);
        if (!mapped && !locked) {
          const toggle = chip.querySelector('.ais-required-toggle');
          if (toggle) {
            toggle.checked = !!staticRequiredFields[field];
            chip.classList.toggle('is-yes', toggle.checked);
            const state = chip.querySelector('.ais-req-state');
            if (state) state.textContent = toggle.checked ? 'Yes' : 'No';
          }
        }
      });
    };

    const updateSummary = () => {
      const colMap = collectColumnFieldMap();
      const parts = Object.keys(colMap)
        .map((c) => parseInt(c, 10))
        .sort((a, b) => a - b)
        .map((col) => '<b>' + indexToLetter(col) + '</b> → ' + escapeHtml(fieldLabels[colMap[col]] || colMap[col]));
      const text = parts.length
        ? 'Mapping: ' + parts.join(' · ')
        : 'No columns mapped yet.';
      if (summaryEl) summaryEl.innerHTML = text;
      if (helpSummaryEl) helpSummaryEl.innerHTML = text;
    };

    const syncRowMappedClass = (select) => {
      const row = select.closest('.ais-col-row');
      if (!row) return;
      row.classList.toggle('is-mapped', !!select.value);
      const heading = row.querySelector('.ais-heading-input');
      if (heading && !fileHeadings[select.dataset.col]) {
        heading.value = select.value ? (fieldLabels[select.value] || select.value) : '';
      }
      syncRemoveButton(row);
    };

    const syncRemoveButton = (row) => {
      if (!row) return;
      const select = row.querySelector('.ais-field-select');
      const btn = row.querySelector('.ais-remove-col');
      if (!btn || !select) return;
      const locked = lockedFields.includes(select.value);
      btn.disabled = !select.value || locked;
      btn.title = locked ? 'Required field' : (select.value ? 'Remove field' : 'Not mapped');
    };

    const syncMapEmptyState = () => {
      const empty = document.getElementById('ais-map-empty');
      const mappedCount = document.querySelectorAll('.ais-col-row.is-mapped').length;
      empty?.classList.toggle('is-visible', mappedCount === 0);
    };

    const fieldOptionsHtml = (selected) => {
      let options = '<option value="">— not used —</option>';
      Object.keys(fieldLabels).forEach((key) => {
        options += '<option value="' + key + '"' + (key === selected ? ' selected' : '') + '>'
          + escapeHtml(fieldLabels[key]) + '</option>';
      });
      return options;
    };

    const createColumnRow = (col, selectedField) => {
      const tr = document.createElement('tr');
      tr.className = 'ais-col-row' + (selectedField ? ' is-mapped' : '');
      tr.dataset.col = String(col);
      const locked = lockedFields.includes(selectedField);
      const heading = fileHeadings[col] || (selectedField ? (fieldLabels[selectedField] || selectedField) : '');
      tr.innerHTML =
        '<td><span class="ais-col-letter">' + indexToLetter(col) + '</span></td>' +
        '<td><input type="text" class="ais-heading-input" data-col="' + col + '" value="' + escapeHtml(heading) +
        '" placeholder="— from file or template —" autocomplete="off"></td>' +
        '<td><select class="ais-field-select" data-col="' + col + '">' + fieldOptionsHtml(selectedField || '') + '</select></td>' +
        '<td class="text-center"><button type="button" class="ais-remove-col" data-col="' + col + '"' +
        (locked || !selectedField ? ' disabled' : '') +
        ' title="' + (locked ? 'Required field' : 'Remove field') + '" aria-label="Remove mapping">' +
        '<i class="ti ti-x"></i></button></td>';
      return tr;
    };

    const getOrCreateColumnRow = (col) => {
      let row = document.querySelector('.ais-col-row[data-col="' + col + '"]');
      if (row) return row;
      if (!tbody) return null;
      const rows = Array.from(document.querySelectorAll('.ais-col-row'));
      const tr = createColumnRow(col, '');
      const next = rows.find((r) => parseInt(r.dataset.col, 10) > col);
      if (next) tbody.insertBefore(tr, next);
      else tbody.appendChild(tr);
      bindFieldSelect(tr.querySelector('.ais-field-select'));
      return tr;
    };

    const unusedFields = () => {
      const used = collectMappings();
      return Object.keys(fieldLabels).filter((key) => !Object.prototype.hasOwnProperty.call(used, key));
    };

    const nextFreeColumnIndex = () => {
      const used = new Set(
        Array.from(document.querySelectorAll('.ais-col-row.is-mapped'))
          .map((r) => parseInt(r.dataset.col, 10))
          .filter((n) => !Number.isNaN(n))
      );
      let i = 0;
      while (used.has(i)) i += 1;
      return i;
    };

    const populateAddFieldPanel = () => {
      const fieldSel = document.getElementById('ais-add-field-key');
      const colSel = document.getElementById('ais-add-field-col');
      if (!fieldSel || !colSel) return;
      const unused = unusedFields();
      fieldSel.innerHTML = unused.length
        ? unused.map((key) => '<option value="' + key + '">' + escapeHtml(fieldLabels[key]) + '</option>').join('')
        : '<option value="">All fields are mapped</option>';
      fieldSel.disabled = unused.length === 0;

      const usedCols = new Set(
        Array.from(document.querySelectorAll('.ais-col-row.is-mapped'))
          .map((r) => parseInt(r.dataset.col, 10))
      );
      const preferred = nextFreeColumnIndex();
      let options = '';
      for (let i = 0; i < 40; i++) {
        if (usedCols.has(i)) continue;
        options += '<option value="' + i + '"' + (i === preferred ? ' selected' : '') + '>'
          + indexToLetter(i) + '</option>';
      }
      colSel.innerHTML = options || '<option value="' + preferred + '">' + indexToLetter(preferred) + '</option>';
    };

    const rebuildHiddenInputs = () => {
      if (!hiddenMappings) return;
      const mappings = collectMappings();
      const order = fieldOrderFromColumns();
      let html = '';
      order.forEach((field) => {
        html += '<input type="hidden" name="column_mappings[' + field + ']" value="' + mappings[field] + '">';
        html += '<input type="hidden" name="field_order[]" value="' + field + '">';
      });
      // Ensure locked fields always present even if somehow cleared (guarded in UI).
      lockedFields.forEach((field) => {
        if (!Object.prototype.hasOwnProperty.call(mappings, field)) {
          const fallback = defaultMappings[field] ?? 0;
          html += '<input type="hidden" name="column_mappings[' + field + ']" value="' + fallback + '">';
          html += '<input type="hidden" name="field_order[]" value="' + field + '">';
        }
      });
      hiddenMappings.innerHTML = html;
    };

    const renderTemplateGrid = () => {
      const mappings = collectMappings();
      const indexToField = {};
      Object.keys(mappings).forEach((field) => {
        indexToField[mappings[field]] = field;
      });

      const skip = parseInt(headerSkip?.value || '0', 10) || 0;
      const mappedCols = Object.values(mappings).map((v) => parseInt(v, 10) || 0);
      const cols = Math.max(
        lastPreviewCols || 0,
        mappedCols.length ? (Math.max(...mappedCols) + 1) : 0,
        1
      );

      let html = '<div class="excel-preview-wrap"><table class="excel-preview-table" id="ais-template-table"><thead>';
      html += '<tr class="letters"><th class="row-num"></th>';
      for (let c = 0; c < cols; c++) {
        html += '<th>' + escapeHtml(indexToLetter(c)) + '</th>';
      }
      html += '</tr><tr class="map-row"><th class="row-num">Map</th>';
      for (let c = 0; c < cols; c++) {
        const field = indexToField[c];
        html += '<th>' + (field ? escapeHtml(fieldLabels[field] || field) : '') + '</th>';
      }
      html += '</tr></thead><tbody>';

      if (lastPreviewRows && lastPreviewRows.length) {
        lastPreviewRows.forEach((row, rowIndex) => {
          const isSkipped = rowIndex < skip;
          html += '<tr class="' + (isSkipped ? 'skipped-row' : '') + '"><td class="row-num">' + (rowIndex + 1) + '</td>';
          for (let c = 0; c < cols; c++) {
            const mapped = !!indexToField[c];
            html += '<td class="' + (mapped && !isSkipped ? 'mapped-col' : '') + '">' + escapeHtml(row[c] ?? '') + '</td>';
          }
          html += '</tr>';
        });
      } else {
        // Sample template row from current mappings
        html += '<tr class="sample-row"><td class="row-num">1</td>';
        for (let c = 0; c < cols; c++) {
          const field = indexToField[c];
          const val = field ? (sampleValues[field] ?? '') : '';
          html += '<td class="' + (field ? 'mapped-col' : '') + '">' + escapeHtml(val) + '</td>';
        }
        html += '</tr>';
      }

      html += '</tbody></table></div>';
      previewGrid.innerHTML = html;

      const table = document.getElementById('ais-template-table');
      if (table && table.tHead && table.tHead.rows[0]) {
        const lh = table.tHead.rows[0].getBoundingClientRect().height;
        table.style.setProperty('--lh', lh + 'px');
      }

      // Grid is always visible (sample or file). Drop zone is only a fallback if empty.
      if (previewEmpty) {
        previewEmpty.classList.add('d-none');
      }
    };

    const refreshAll = () => {
      document.querySelectorAll('.ais-field-select').forEach(syncRowMappedClass);
      syncRequiredChips();
      updateSummary();
      rebuildHiddenInputs();
      syncMapEmptyState();
      renderTemplateGrid();
    };

    const guardDuplicateField = (select, previousValue) => {
      const field = select.value;
      if (!field) return true;
      const dup = Array.from(document.querySelectorAll('.ais-field-select')).find(
        (el) => el !== select && el.value === field
      );
      if (dup) {
        select.value = previousValue || '';
      if (window.Swal) {
        Swal.fire({
            icon: 'warning',
            title: 'Field already mapped',
            text: (fieldLabels[field] || field) + ' is already assigned to column ' + indexToLetter(dup.dataset.col) + '.'
        });
      } else {
          alert((fieldLabels[field] || field) + ' is already mapped to another column.');
        }
        return false;
      }
      return true;
    };

    const ensureLockedFieldsMapped = () => {
      const mappings = collectMappings();
      let ok = true;
      lockedFields.forEach((field) => {
        if (!Object.prototype.hasOwnProperty.call(mappings, field)) {
          ok = false;
        }
      });
      return ok;
    };

    const bindFieldSelect = (select) => {
      select.dataset.prev = select.value;
      select.addEventListener('change', function() {
        const prev = this.dataset.prev || '';
        if (!guardDuplicateField(this, prev)) {
          return;
        }
        this.dataset.prev = this.value;
        refreshAll();
      });
    };

    document.querySelectorAll('.ais-field-select').forEach(bindFieldSelect);

    document.querySelectorAll('.ais-required-toggle').forEach((toggle) => {
      toggle.addEventListener('change', function() {
        const chip = this.closest('.ais-req-chip');
        chip?.classList.toggle('is-yes', this.checked);
        const state = chip?.querySelector('.ais-req-state');
        if (state) state.textContent = this.checked ? 'Yes' : 'No';
      });
    });

    tbody?.addEventListener('click', function(e) {
      const btn = e.target.closest('.ais-remove-col');
      if (!btn || btn.disabled) return;
      const row = btn.closest('.ais-col-row');
      const select = row?.querySelector('.ais-field-select');
      if (!select || lockedFields.includes(select.value)) return;
      select.value = '';
      select.dataset.prev = '';
      syncRowMappedClass(select);
      refreshAll();
    });

    const addFieldPanel = document.getElementById('ais-add-field-panel');
    const closeAddFieldPanel = () => {
      addFieldPanel?.classList.remove('is-open');
      addFieldPanel?.setAttribute('aria-hidden', 'true');
    };

    document.getElementById('ais-add-column-btn')?.addEventListener('click', function() {
      populateAddFieldPanel();
      const unused = unusedFields();
      if (!unused.length) {
        if (window.Swal) {
          Swal.fire({ icon: 'info', title: 'All fields mapped', text: 'Every FleetValue field is already assigned to a column.' });
        } else {
          alert('Every FleetValue field is already assigned to a column.');
        }
        return;
      }
      addFieldPanel?.classList.add('is-open');
      addFieldPanel?.setAttribute('aria-hidden', 'false');
    });

    document.getElementById('ais-cancel-add-field-btn')?.addEventListener('click', closeAddFieldPanel);

    document.getElementById('ais-confirm-add-field-btn')?.addEventListener('click', function() {
      const fieldSel = document.getElementById('ais-add-field-key');
      const colSel = document.getElementById('ais-add-field-col');
      const field = fieldSel?.value || '';
      const col = parseInt(colSel?.value ?? '', 10);
      if (!field || Number.isNaN(col)) return;

      const existing = Array.from(document.querySelectorAll('.ais-field-select')).find((el) => el.value === field);
      if (existing) {
        if (window.Swal) {
          Swal.fire({
            icon: 'warning',
            title: 'Field already mapped',
            text: (fieldLabels[field] || field) + ' is already assigned to column ' + indexToLetter(existing.dataset.col) + '.'
          });
        }
          return;
        }

      const row = getOrCreateColumnRow(col);
      const select = row?.querySelector('.ais-field-select');
      if (!select) return;
      select.value = field;
      select.dataset.prev = field;
      syncRowMappedClass(select);
      closeAddFieldPanel();
      refreshAll();
    });

    const ensureColumnCount = (needed) => {
      if (!tbody) return;
      for (let i = 0; i < needed; i++) {
        getOrCreateColumnRow(i);
      }
    };

    const normalizeHeaderLabel = (value) => String(value ?? '')
      .toLowerCase()
      .replace(/[？?_\-\/]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();

    const guessFieldFromHeader = (header, type) => {
      if (!header) return null;
      if (header.includes('courier id') || header === 'rider id' || header === 'rider_id') return 'rider_id';
      if (header === 'date' || header.startsWith('date')) return 'date';
      if (header.includes('courier type') || header.includes('payout')) return 'payout_type';
      if (header.includes('currently on shift')) return type === 'live' ? 'currently_on_shift' : null;
      if (header.includes('valid day')) return type === 'rider' ? 'delivery_rating' : null;
      if ((header.includes('on-shift') || header.endsWith('on shift') || header === 'on shift')
        && !header.includes('currently') && !header.includes('summary')) return 'on_shift';
      if (header.includes('if online') || (header.includes('online') && !header.includes('time') && !header.includes('hour') && !header.includes('valid'))) {
        return type === 'live' ? 'online_status' : null;
      }
      if (type === 'rider' && header.includes('valid online time')) return 'login_hr';
      if (header.includes('courier app online time') || (header.includes('online time') && !header.includes('peak'))) return 'login_hr';
      if (header.includes('delivered tasks') || header.includes('delivered orders')) return 'delivered_orders';
      if (header.includes('cancelled tasks') || header.includes('cancelled orders')) return 'cancelled_orders';
      if (header.includes('rejected orders') || header.includes('rejected tasks')) return 'rejected_orders';
      if (header.includes('over 55') || header.includes('ontime') || header.includes('on-time')) return 'ontime_orders_percentage';
      return null;
    };

    const applyHeaderGuess = (headingRow, type) => {
      const guessed = {};
      (headingRow || []).forEach((raw, index) => {
        const header = normalizeHeaderLabel(raw);
        const field = guessFieldFromHeader(header, type);
        if (!field) return;
        const preferOverwrite = field === 'login_hr' && type === 'rider' && header.includes('valid online time');
        if (preferOverwrite || guessed[field] === undefined) {
          guessed[field] = index;
        }
      });
      if (!Object.keys(guessed).length) return;

      Object.keys(guessed).forEach((field) => {
        const col = guessed[field];
        const select = document.querySelector('.ais-field-select[data-col="' + col + '"]');
        if (!select) return;
        const current = select.value;
        const critical = ['login_hr', 'delivered_orders', 'online_status', 'currently_on_shift', 'on_shift', 'delivery_rating'];
        const shouldReplace = !current || critical.includes(field);
        if (!shouldReplace) return;
        document.querySelectorAll('.ais-field-select').forEach((other) => {
          if (other !== select && other.value === field) {
            other.value = '';
            other.dataset.prev = '';
            syncRowMappedClass(other);
          }
        });
        select.value = field;
        select.dataset.prev = field;
        syncRowMappedClass(select);
      });
    };

    document.getElementById('reset-defaults-btn')?.addEventListener('click', function() {
      if (headerSkip) headerSkip.value = String(defaultHeaderRows);
      fileHeadings = {};
      lastPreviewRows = null;
      lastPreviewCols = 0;
      document.getElementById('ais-clear-preview-btn')?.classList.add('d-none');
      if (previewMeta) previewMeta.textContent = 'Live preview of mapped columns for this project';
      if (previewFileInput) previewFileInput.value = '';

      // Clear all selects then apply defaults
      document.querySelectorAll('.ais-field-select').forEach((select) => {
        select.value = '';
        select.dataset.prev = '';
      });

      const maxDefaultCol = Math.max(0, ...Object.values(defaultMappings).map((v) => parseInt(v, 10) || 0));
      ensureColumnCount(maxDefaultCol + 1);

      Object.keys(defaultMappings).forEach((field) => {
        const col = defaultMappings[field];
        const select = document.querySelector('.ais-field-select[data-col="' + col + '"]');
      if (select) {
          select.value = field;
          select.dataset.prev = field;
        }
      });

      // Reset required toggles to static defaults
      document.querySelectorAll('.ais-required-toggle').forEach((toggle) => {
        const field = toggle.dataset.field;
        toggle.checked = !!staticRequiredFields[field];
        const chip = toggle.closest('.ais-req-chip');
        chip?.classList.toggle('is-yes', toggle.checked);
        const state = chip?.querySelector('.ais-req-state');
        if (state) state.textContent = toggle.checked ? 'Yes' : 'No';
      });

      refreshAll();
    });

    form?.addEventListener('submit', function(event) {
      rebuildHiddenInputs();
      if (!ensureLockedFieldsMapped()) {
        event.preventDefault();
        if (window.Swal) {
          Swal.fire({
            icon: 'error',
            title: 'Required fields missing',
            text: 'Date and Rider ID must each be mapped to an Excel column before saving.'
          });
        } else {
          alert('Date and Rider ID must each be mapped to an Excel column before saving.');
        }
      }
    });

    document.getElementById('ais-export-template-btn')?.addEventListener('click', function() {
      rebuildHiddenInputs();
      if (!ensureLockedFieldsMapped()) {
        if (window.Swal) {
          Swal.fire({
            icon: 'error',
            title: 'Required fields missing',
            text: 'Map Date and Rider ID before exporting a template.'
          });
        }
        return;
      }

      const exportForm = document.createElement('form');
      exportForm.method = 'POST';
      exportForm.action = exportUrl;
      exportForm.style.display = 'none';

      const csrf = document.createElement('input');
      csrf.type = 'hidden';
      csrf.name = '_token';
      csrf.value = csrfToken;
      exportForm.appendChild(csrf);

      const addHidden = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        exportForm.appendChild(input);
      };

      addHidden('customer_id', form.querySelector('[name="customer_id"]').value);
      addHidden('import_type', form.querySelector('[name="import_type"]').value);
      addHidden('header_rows_to_skip', headerSkip.value);

      const mappings = collectMappings();
      fieldOrderFromColumns().forEach((field) => {
        addHidden('column_mappings[' + field + ']', mappings[field]);
        addHidden('field_order[]', field);
      });

      document.body.appendChild(exportForm);
      exportForm.submit();
      exportForm.remove();
    });

    const openFilePicker = () => previewFileInput?.click();

    document.getElementById('ais-import-preview-btn')?.addEventListener('click', function() {
      document.getElementById('ais-file-preview-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      openFilePicker();
    });
    document.getElementById('ais-choose-file-btn')?.addEventListener('click', openFilePicker);
    previewEmpty?.addEventListener('click', openFilePicker);

    document.getElementById('ais-clear-preview-btn')?.addEventListener('click', function() {
      if (previewFileInput) previewFileInput.value = '';
      lastPreviewRows = null;
      lastPreviewCols = 0;
      fileHeadings = {};
      this.classList.add('d-none');
      if (previewMeta) previewMeta.textContent = 'Live preview of mapped columns for this project';
      // Restore heading hints from mapped field labels
      document.querySelectorAll('.ais-col-row').forEach((row) => {
        const select = row.querySelector('.ais-field-select');
        const heading = row.querySelector('.ais-heading-input');
        if (heading && select) {
          heading.value = select.value ? (fieldLabels[select.value] || select.value) : '';
        }
      });
      refreshAll();
    });

    headerSkip?.addEventListener('change', renderTemplateGrid);

    previewFileInput?.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('file', file);
      formData.append('header_rows_to_skip', headerSkip?.value || '0');

      if (previewMeta) previewMeta.textContent = 'Loading preview…';

      fetch(previewUrl, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
          },
          body: formData
        })
        .then(async (response) => {
          const data = await response.json().catch(() => ({}));
          if (!response.ok) {
            throw new Error(data.message || (data.errors && data.errors.file && data.errors.file[0]) || 'Preview failed.');
          }
          return data;
        })
        .then((data) => {
          lastPreviewRows = data.rows || [];
          lastPreviewCols = data.column_count || (lastPreviewRows[0] ? lastPreviewRows[0].length : 0);

          // Expand columns if file has more
          ensureColumnCount(lastPreviewCols);

          // Fill headings from the last skipped header row (or first row)
          const skip = parseInt(headerSkip?.value || '0', 10) || 0;
          const headingRowIndex = skip > 0 ? Math.min(skip - 1, lastPreviewRows.length - 1) : 0;
          const headingRow = lastPreviewRows[headingRowIndex] || [];
          fileHeadings = {};
          for (let c = 0; c < lastPreviewCols; c++) {
            const text = String(headingRow[c] ?? '').trim();
            fileHeadings[c] = text;
            const input = document.querySelector('.ais-heading-input[data-col="' + c + '"]');
            if (input) input.value = text;
          }

          if (importType === 'live' || importType === 'rider') {
            applyHeaderGuess(headingRow, importType);
          }

          if (previewMeta) {
            previewMeta.textContent = (data.file_name || file.name)
              + (data.sheet_name ? ' · ' + data.sheet_name : '')
              + ' · showing ' + (data.preview_row_count || lastPreviewRows.length)
              + ' of ' + (data.row_count || lastPreviewRows.length) + ' rows';
          }
          document.getElementById('ais-clear-preview-btn')?.classList.remove('d-none');
          refreshAll();
        })
        .catch((error) => {
          if (previewMeta) previewMeta.textContent = 'Live preview of mapped columns for this project';
          lastPreviewRows = null;
          refreshAll();
          if (window.Swal) {
            Swal.fire({ icon: 'error', title: 'Preview failed', text: error.message });
          } else {
            alert(error.message);
          }
        });
    });

    if (window.bootstrap) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new bootstrap.Tooltip(el);
      });
    }

    refreshAll();
  });
</script>
@endpush
