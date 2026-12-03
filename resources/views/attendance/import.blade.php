@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Import Attendance')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/nb-wave-banner.css') }}?v={{ @filemtime(public_path('css/nb-wave-banner.css')) ?: time() }}">
<style>
  :root {
    --ira-blue-600: #2563eb;
    --ira-blue-50: #eff6ff;
    --ira-amber: #f59e0b;
    --ira-green: #16a34a;
    --ira-slate-700: #334155;
    --ira-slate-500: #64748b;
    --ira-line: #e5e9f2;
    --ira-radius: 10px;
    --ira-ctl-h: 36px;
    --ira-btn-h: 30px;
  }

  .ira-page { padding: 0 0 32px; }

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

  .ira-hdr .nb-wave-banner__title { font-size: 15px; font-weight: 700; margin: 0; line-height: 1.2; }
  .ira-hdr .nb-wave-banner__sub { font-size: 11px; margin: 0; opacity: .88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

  .ira-stats { display: flex; gap: 5px; flex-shrink: 0; margin-left: auto; }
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
  }
  .ira-stat .v { font-size: 12.5px; font-weight: 800; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .ira-stat .l { font-size: 8.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; opacity: .9; }
  .ira-stat.is-on { border: 1.5px solid #fff; background: rgba(255, 255, 255, .16); }
  .ira-stat.is-btn {
    width: auto;
    min-width: 76px;
    align-items: center;
    text-decoration: none;
    cursor: pointer;
    gap: 2px;
  }
  .ira-stat.is-btn:hover {
    background: rgba(255, 255, 255, .28);
    color: #fff;
    text-decoration: none;
  }
  .ira-filehelp {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
    font-size: 12px;
  }
  .ira-filehelp a {
    color: #2563eb;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .ira-filehelp a span {
    width: 16px;
    height: 16px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 800;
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
  .ira-back:hover { background: rgba(255, 255, 255, .28); color: #fff; text-decoration: none; }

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
  .ira-step.is-on { background: var(--ira-blue-600); color: #fff; box-shadow: 0 3px 10px rgba(37, 99, 235, .3); }
  .ira-step.is-on b { background: #fff; color: var(--ira-blue-600); }
  .ira-step.is-done { color: #15803d; }
  .ira-step.is-done b { background: var(--ira-green); color: #fff; font-size: 0; }
  .ira-step.is-done b::before { content: '✓'; font-size: 11px; }

  .ira-ctl-row { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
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
  .ira-lbl i { color: var(--ira-blue-600); font-size: 15px; }

  .ira-pdd {
    position: relative;
    width: min(100%, 280px);
    max-width: 340px;
    min-width: 200px;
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
    font: 600 13px inherit;
    color: var(--ira-slate-700);
    text-align: left;
  }
  .ira-pdd.is-readonly .ira-pdd-btn {
    cursor: default;
    background: #f8fafc;
    pointer-events: none;
  }
  .ira-pdd-btn .nm {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .ira-info {
    height: var(--ira-ctl-h);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 5px 0 12px;
    border-radius: var(--ira-radius);
    border: 1px solid #bfdbfe;
    background: var(--ira-blue-50);
    color: #1e40af;
    font-size: 12px;
    white-space: nowrap;
    flex-shrink: 0;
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
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .ira-info a:hover { color: #fff; filter: brightness(1.05); }

  .ira-dz {
    border: 2px dashed #93c5fd;
    background: linear-gradient(180deg, #f8fbff, #eff6ff);
    border-radius: 14px;
    min-height: 180px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    color: #475569;
    transition: .2s;
    padding: 20px;
    margin-bottom: 12px;
  }
  .ira-dz:hover, .ira-dz.is-drag { border-color: #2563eb; background: #dbeafe; }
  .ira-dz-ic {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    background: #2563eb;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    box-shadow: 0 8px 18px rgba(37, 99, 235, .3);
  }
  .ira-dz-t { font-size: 14px; font-weight: 700; color: #0f172a; }
  .ira-dz-s { font-size: 12px; color: #64748b; text-align: center; max-width: 520px; }

  #ira-preview { display: none; border: 1px solid var(--ira-line); border-radius: 14px; padding: 12px 14px; margin-bottom: 12px; }
  #ira-preview.is-on { display: block; }

  .ira-pv-hd { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; flex-wrap: wrap; }
  .ira-pv-hd h5 { margin: 0; font-size: 15px; font-weight: 600; }

  .ira-vbar { display: flex; align-items: center; gap: 8px; margin-right: auto; font-size: 12px; font-weight: 600; flex-wrap: wrap; }
  .ira-vbar span { padding: 4px 10px; border-radius: 20px; }
  .ira-vbar .ok { background: #dcfce7; color: #166534; }
  .ira-vbar .bad { background: #fee2e2; color: #b91c1c; }
  .ira-vbar .skip { background: #f1f5f9; color: #64748b; }
  .ira-vbar .hint { color: #64748b; font-weight: 500; background: transparent; padding: 0; }

  .ira-wrap {
    max-height: calc(100vh - 320px);
    overflow: auto;
    border: 1px solid var(--ira-line);
    border-radius: 10px;
    background: #fff;
  }
  .ira-prev-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
  }
  .ira-prev-table th,
  .ira-prev-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    white-space: nowrap;
  }
  .ira-prev-table thead th { background: #f8fafc; font-weight: 700; color: #334155; position: sticky; top: 0; z-index: 1; }
  .ira-prev-table tr.bad td { background: #fee2e2; color: #991b1b; }
  .ira-prev-table tr.skip td { background: #f8fafc; color: #94a3b8; }

  .ira-actions { display: flex; gap: 8px; justify-content: flex-end; border-top: 1px solid #eef2f7; padding-top: 10px; margin-top: 10px; }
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
  .ira-btn-pri { color: #fff; border-color: transparent; background: linear-gradient(135deg, #1d4ed8, #2563eb); }
  .ira-btn-pri:hover { color: #fff; filter: brightness(1.05); text-decoration: none; }
  .ira-btn-pri:disabled { opacity: .5; cursor: not-allowed; filter: none; }

  #iraToast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 12000;
    background: #0f172a;
    color: #fff;
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    opacity: 0;
    transform: translateY(8px);
    pointer-events: none;
    transition: .25s;
    max-width: 360px;
  }
  #iraToast.show { opacity: 1; transform: translateY(0); }

  @media (max-width: 1100px) {
    .ira-stats { display: none; }
  }
</style>
@endpush

@php
  $refType = $refType ?? request('ref_type', request('user_type', 'employee'));
  if (! in_array($refType, ['employee', 'rider'], true)) {
    $refType = 'employee';
  }
  $projectId = $projectId ?? (request()->filled('project_id') ? (int) request('project_id') : null);
  $importProject = $importProject ?? null;
  $projectName = $importProject->name ?? null;
  $typeLocked = request()->filled('ref_type') || request()->filled('user_type') || ($refType === 'rider' && $projectId);
  $importPeople = $importPeople ?? collect();
  $personTitle = $refType === 'rider' ? 'Rider' : 'Employee';
  $typeLabel = $refType === 'rider' ? 'Rider' : 'Employee';
  $importMonth = now()->format('M Y');
  $mapping = $mapping ?? [
    'configured' => false,
    'module_key' => $refType === 'rider' ? 'attendance_rider' : 'attendance_employee',
    'header_rows_to_skip' => 1,
    'column_mappings' => \App\Services\Attendance\AttendanceImportMappingService::defaultColumnMappings(),
    'ordered_field_keys' => array_keys(\App\Services\Attendance\AttendanceImportMappingService::defaultColumnMappings()),
  ];
  $fieldLabels = $fieldLabels ?? \App\Services\Attendance\AttendanceImportMappingService::fieldLabels();
  $importSettingsUrl = $importSettingsUrl ?? null;
  $templateUrl = route('attendance.import.template', array_filter([
    'ref_type' => $refType,
    'project_id' => $projectId,
  ]));
  $attDatePhpFormat = \App\Support\CompanyGlobalPreferences::phpDateFormat();
  $attDateFormatLabel = config('global_preferences.date_formats.' . $attDatePhpFormat)
    ?? strtoupper(str_replace(['d', 'm', 'Y'], ['DD', 'MM', 'YYYY'], $attDatePhpFormat));
  $peoplePayload = $importPeople->map(fn ($p) => [
    'id' => $p->id,
    'name' => $p->name,
    'code' => $p->employee_id ?? $p->rider_id ?? '',
  ])->values();
  $summaryUrl = route('attendance.summary', array_filter([
    'user_type' => $refType,
    'project_id' => $projectId,
  ]));
  $importPageUrl = route('attendance.import', array_filter([
    'ref_type' => $refType,
    'project_id' => $projectId,
  ]));
  $importUrl = route('attendance.import');
  $colLetter = function (int $col): string {
    $col = max(1, $col);
    $letter = '';
    $n = $col;
    while ($n > 0) {
      $n--;
      $letter = chr(65 + ($n % 26)) . $letter;
      $n = intdiv($n, 26);
    }
    return $letter;
  };
  $mappingHintParts = [];
  foreach (($mapping['column_mappings'] ?? []) as $field => $col) {
    $mappingHintParts[] = $colLetter((int) $col) . ' → ' . ($fieldLabels[$field] ?? $field);
  }
  $mappingHint = implode(', ', $mappingHintParts);
  $mappingPayload = [
    'header_rows_to_skip' => (int) ($mapping['header_rows_to_skip'] ?? 1),
    'column_mappings' => $mapping['column_mappings'] ?? [],
    'configured' => (bool) ($mapping['configured'] ?? false),
  ];
@endphp

@section('content')
@canany(['employees_attendance_create', 'riders_attendance_create'])

<div class="container-fluid ira-page">
  <div class="nb-wave-banner ira-hdr" id="iraHdr">
    <div class="nb-wave-banner__brand">
      <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-import"></i></div>
      <div>
        <h1 class="nb-wave-banner__title">Import Attendance</h1>
        <p class="nb-wave-banner__sub">Bulk import · CSV · {{ $personTitle }} attendance{{ $projectName ? ' · ' . $projectName : '' }}</p>
      </div>
    </div>

    <div class="ira-stats">
      <div class="ira-stat is-on" title="Project">
        <div class="v" id="ira-stat-project">{{ $projectName ?: '—' }}</div>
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
      <a class="ira-stat is-btn" id="ira-mappings-link" href="{{ $importSettingsUrl }}" title="Configure Mappings" target="_blank">
        <i class="ti ti-settings" style="font-size:13px"></i>
        <div class="l">Mappings</div>
      </a>
      @endif
      @endcan
    </div>

    <a href="{{ $summaryUrl }}" class="ira-back" title="Back to Attendance">
      <i class="ti ti-arrow-left"></i>
    </a>
  </div>

  <div class="ira-card">
    <div class="ira-steps" id="ira-steps">
      <div class="ira-step is-done" data-s="1"><b>1</b>Project</div>
      <div class="ira-step is-on" data-s="2"><b>2</b>Upload File &amp; Preview</div>
      <div class="ira-step" data-s="3"><b>3</b>Start Import</div>
    </div>

    <form action="{{ $importUrl }}" method="POST" enctype="multipart/form-data" id="att-import-page-form">
      @csrf
      <input type="hidden" name="ref_type" id="att-ref-type" value="{{ $refType }}">
      @if($projectId)
      <input type="hidden" name="project_id" value="{{ $projectId }}">
      @endif

      <div class="ira-ctl-row">
        <label class="ira-lbl"><i class="ti ti-briefcase"></i>Project</label>
        <div class="ira-pdd is-readonly" id="ira-pdd">
          <div class="ira-pdd-btn" id="ira-pdd-btn" aria-readonly="true" title="Project is fixed for this import">
            <span class="nm" id="ira-pdd-label">{{ $projectName ?: '—' }}</span>
          </div>
        </div>

        <div class="ira-info">
          <i class="ti ti-info-circle"></i>
          Mappings{{ $projectName ? ' for ' . $projectName : '' }}: {{ $mappingHint ?: 'Name, Date, Status, Check In, Check Out' }}
          <a href="{{ $templateUrl }}">
            <i class="ti ti-download"></i> Download template
          </a>
        </div>

        <div class="ira-filehelp">
          <span class="ira-lbl">File</span>
          <a href="javascript:void(0);" id="ira-mapping-help">
            <span>?</span> How does column mapping work?
          </a>
        </div>
      </div>

      <label class="ira-dz" id="ira-dz" for="att-import-file">
        <input type="file" name="file" id="att-import-file" class="d-none" accept=".csv,.xlsx,.xls,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        <div class="ira-dz-ic"><i class="ti ti-cloud-upload"></i></div>
        <div class="ira-dz-t">Drag &amp; drop your Excel / CSV here, or click to browse</div>
        <div class="ira-dz-s">Column mappings load from Attendance Import Settings{{ $projectName ? ' for ' . $projectName : '' }}. Rows with a blank Status are skipped on import.</div>
      </label>

      <div id="ira-preview">
        <div class="ira-pv-hd">
          <h5>Preview</h5>
          <div class="ira-vbar" id="ira-vbar"></div>
        </div>
        <div class="ira-wrap">
          <table class="ira-prev-table">
            <thead>
              <tr>
                <th>Row</th>
                <th>{{ $personTitle }}</th>
                <th>Date</th>
                <th>Status</th>
                <th>In</th>
                <th>Out</th>
                <th>Result</th>
              </tr>
            </thead>
            <tbody id="ira-prev-body"></tbody>
          </table>
        </div>
      </div>

      <div class="ira-actions">
        <button type="submit" class="ira-btn ira-btn-pri" id="ira-start-btn" disabled>
          <i class="ti ti-upload"></i> Start Import
        </button>
      </div>
    </form>
  </div>
</div>

<div id="iraToast" role="status" aria-live="polite"></div>
@endcanany
@endsection

@section('page-script')
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script src="{{ asset('js/attendance-import-page.js') }}?v={{ @filemtime(public_path('js/attendance-import-page.js')) ?: time() }}"></script>
<script>
  window.__attImportPage = {
    people: @json($peoplePayload),
    dateFmt: @json($attDatePhpFormat),
    dateFmtLabel: @json($attDateFormatLabel),
    importUrl: @json($importUrl),
    importPageUrl: @json($importPageUrl),
    csrf: @json(csrf_token()),
    summaryUrl: @json($summaryUrl),
    projectId: @json($projectId),
    fieldLabels: @json($fieldLabels),
    mapping: @json($mappingPayload),
    importSettingsUrl: @json($importSettingsUrl),
  };
  if (window.AttImportPage && typeof window.AttImportPage.init === 'function') {
    window.AttImportPage.init(window.__attImportPage);
  }
</script>
@endsection