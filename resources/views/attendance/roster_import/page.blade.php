@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Import Roster')
@php
  $importModule = request('module', 'roster');
  $moduleOptions = [
    'rider' => 'Rider Activities',
    'live' => 'Live Activities',
    'roster' => 'Roster',
  ];
  $activitiesImportUrl = route('rider.activities_import_page');
@endphp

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
  .ira-page { padding: 0 0 32px; }
  .ira-hdr.nb-wave-banner {
    min-height: 44px; padding: 5px 10px; border-left-width: 6px;
    border-radius: 16px 16px 0 0; flex-wrap: nowrap; gap: 10px; margin-bottom: 0;
  }
  .ira-hdr .nb-wave-banner__ico {
    width: 30px; height: 30px; border-radius: 50%; background: var(--ira-amber);
    box-shadow: 0 0 0 3px rgba(245, 158, 11, .25); color: #1e293b; font-size: 16px;
  }
  .ira-hdr .nb-wave-banner__title { font-size: 15px; font-weight: 700; margin: 0; line-height: 1.2; }
  .ira-hdr .nb-wave-banner__sub {
    font-size: 11px; margin: 0; opacity: .88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .ira-stats { display: flex; gap: 5px; flex-shrink: 0; margin-left: auto; }
  .ira-stat {
    width: 118px; height: 34px; border-radius: 9px; padding: 2px 10px;
    background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22);
    display: flex; flex-direction: column; justify-content: center; color: #fff; text-decoration: none;
  }
  .ira-stat .v { font-size: 12.5px; font-weight: 800; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .ira-stat .l { font-size: 8.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; opacity: .9; }
  .ira-stat.is-on { border: 1.5px solid #fff; background: rgba(255,255,255,.16); }
  .ira-stat.is-btn { align-items: center; cursor: pointer; gap: 1px; }
  .ira-stat.is-btn:hover { background: rgba(255,255,255,.25); color: #fff; text-decoration: none; }
  .ira-back {
    width: 26px; height: 26px; border-radius: 8px; background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.3); color: #fff; display: inline-flex;
    align-items: center; justify-content: center; flex-shrink: 0; text-decoration: none;
  }
  .ira-back:hover { background: rgba(255,255,255,.28); color: #fff; text-decoration: none; }
  .ira-card {
    background: #fff; border: 1px solid var(--ira-line); border-top: none;
    border-radius: 0 0 16px 16px; box-shadow: 0 4px 20px rgba(15,23,42,.06); padding: 16px 20px;
  }
  .ira-steps {
    height: var(--ira-ctl-h); display: flex; align-items: center; background: #f8fafc;
    border: 1px solid var(--ira-line); border-radius: var(--ira-radius); padding: 3px; margin-bottom: 12px;
  }
  .ira-step {
    flex: 1; height: 28px; border-radius: 8px; display: flex; align-items: center;
    justify-content: center; gap: 8px; font-size: 12px; font-weight: 600;
    color: var(--ira-slate-500); position: relative;
  }
  .ira-step b {
    width: 18px; height: 18px; border-radius: 50%; background: #e2e8f0; color: #475569;
    display: inline-flex; align-items: center; justify-content: center; font-size: 10px;
  }
  .ira-step:not(:last-child)::after {
    content: ''; position: absolute; right: -6px; top: 50%; width: 12px; height: 2px; background: #cbd5e1;
  }
  .ira-step.is-on { background: var(--ira-blue-600); color: #fff; box-shadow: 0 3px 10px rgba(37,99,235,.3); }
  .ira-step.is-on b { background: #fff; color: var(--ira-blue-600); }
  .ira-step.is-done { color: #15803d; }
  .ira-step.is-done b { background: var(--ira-green); color: #fff; font-size: 0; }
  .ira-step.is-done b::before { content: '✓'; font-size: 11px; }
  .ira-ctl-row { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
  .ira-lbl {
    font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    color: var(--ira-slate-700); display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
  }
  .ira-lbl i { color: var(--ira-blue-600); font-size: 15px; }
  .ira-pdd-ro {
    height: var(--ira-ctl-h); min-width: 200px; max-width: 340px; flex: 1;
    display: flex; align-items: center; gap: 8px; padding: 0 12px;
    border: 1px solid #cbd5e1; border-radius: var(--ira-radius);
    background: #f8fafc; color: var(--ira-slate-900); font: 600 13px inherit;
    cursor: default; user-select: none;
  }
  .ira-module-select {
    height: var(--ira-ctl-h); min-width: 180px; max-width: 240px;
    border: 1px solid #cbd5e1; border-radius: var(--ira-radius);
    background: #fff; color: var(--ira-slate-900); font: 600 13px inherit; padding: 0 10px;
  }
  .ira-pdd-ro .nm { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ira-pdd-ro .lock { color: var(--ira-slate-500); font-size: 14px; }
  .ira-info {
    height: var(--ira-ctl-h); display: inline-flex; align-items: center; gap: 8px;
    padding: 0 12px; border-radius: var(--ira-radius); border: 1px solid #bfdbfe;
    background: var(--ira-blue-50); color: #1e40af; font-size: 12px; font-weight: 600;
  }
  .ira-info a {
    background: var(--ira-blue-600); color: #fff; border-radius: 8px; padding: 4px 10px;
    text-decoration: none; display: inline-flex; align-items: center; gap: 4px; font-size: 11px;
  }
  .ira-info a:hover { filter: brightness(1.05); color: #fff; }
  .ira-filehelp {
    height: var(--ira-ctl-h); display: inline-flex; align-items: center; gap: 8px;
    padding: 0 10px; border: 1px solid var(--ira-line); border-radius: var(--ira-radius); background: #fff;
  }
  .ira-filehelp a {
    display: inline-flex; align-items: center; gap: 6px; color: var(--ira-blue-600);
    font-size: 12px; font-weight: 650; text-decoration: none;
  }
  .ira-filehelp a span {
    width: 18px; height: 18px; border-radius: 50%; background: var(--ira-blue-600);
    color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800;
  }
  .ira-pv { border: 1px solid #e5e9f2; border-radius: 14px; padding: 12px 14px; }
  .ira-pv-hd { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; flex-wrap: wrap; }
  .ira-pv-hd h5 { margin: 0; font-size: 15px; font-weight: 600; }
  .ira-btn-o {
    height: 30px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px;
    border-radius: 10px; border: 1px solid #2563eb; background: #fff; color: #2563eb;
    font: 600 12px inherit; cursor: pointer; margin-left: auto;
  }
  .ira-btn-o:hover { background: #eff6ff; }
  .ira-dz {
    border: 2px dashed #93c5fd; background: linear-gradient(180deg, #f8fbff, #eff6ff);
    border-radius: 14px; min-height: 220px; display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 8px; cursor: pointer; color: #475569;
    transition: .2s; padding: 20px;
  }
  .ira-dz:hover, .ira-dz.is-drag { border-color: #2563eb; background: #dbeafe; }
  .ira-dz-ic {
    width: 64px; height: 64px; border-radius: 18px; background: #2563eb; color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 32px;
    box-shadow: 0 8px 18px rgba(37,99,235,.3);
  }
  .ira-dz-t { font-size: 15px; font-weight: 700; color: #0f172a; }
  .ira-dz-s { font-size: 12px; color: #64748b; text-align: center; }
  .ira-chips span {
    display: inline-block; font-size: 11px; font-weight: 700; padding: 3px 9px;
    border-radius: 6px; margin: 0 3px; background: #fff; border: 1px solid #cbd5e1; color: #334155;
  }
  .ira-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
  .ira-btn {
    height: var(--ira-btn-h); display: inline-flex; align-items: center; gap: 6px;
    padding: 0 14px; border-radius: var(--ira-radius); font: 700 12px inherit; cursor: pointer; text-decoration: none;
  }
  .ira-btn-warn { border: 1px solid #f59e0b; background: #fff; color: #b45309; }
  .ira-btn-warn:hover { background: #fffbeb; color: #b45309; }
  .ira-btn-pri { border: 0; background: linear-gradient(90deg, #1e4b8e, #2f5fcf); color: #fff; }
  .ira-btn-pri:hover { filter: brightness(1.05); color: #fff; }
  .ira-btn-pri:disabled { opacity: .45; cursor: default; filter: none; }
  .rir-kpi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
  .rir-kpi .tile { border-radius: 10px; padding: .55rem .8rem; font-size: .82rem; font-weight: 700; }
  .rir-kpi .ok { background: #dcfce7; color: #166534; }
  .rir-kpi .bad { background: #fee2e2; color: #991b1b; }
  .rir-kpi .warn { background: #fef3c7; color: #92400e; }
  .rir-kpi .info { background: #e0f2fe; color: #075985; }
  .rir-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin: 12px 0 8px; }
  .rir-tab {
    border: 1px solid #e2e8f0; background: #fff; border-radius: 8px;
    padding: .35rem .7rem; font-size: .8rem; font-weight: 650; cursor: pointer;
  }
  .rir-tab.on { background: #1e3a8a; color: #fff; border-color: #1e3a8a; }
  .rir-day { display: inline-block; min-width: 54px; padding: 2px 4px; border-radius: 6px; font-size: 11px; font-weight: 700; text-align: center; }
  .rir-day.ok { background: repeating-linear-gradient(135deg,#dbeafe,#dbeafe 4px,#bfdbfe 4px,#bfdbfe 8px); color: #1e3a8a; }
  .rir-day.short { background: repeating-linear-gradient(135deg,#fecaca,#fecaca 4px,#fca5a5 4px,#fca5a5 8px); color: #7f1d1d; }
  .rir-day.empty { color: #94a3b8; }
  .rir-tag { display: inline-block; border-radius: 6px; padding: 1px 6px; font-size: 11px; font-weight: 700; }
  .rir-preview-wrap { margin-top: 12px; border: 1px solid #e5e9f2; border-radius: 10px; overflow: auto; max-height: 420px; display: none; }
  .rir-file-chip { display: none; margin-top: 10px; }
  @media (max-width: 900px) {
    .ira-stats { display: none; }
  }
</style>
@endpush

@section('content')
@php
  $slug = request()->route('company_slug');
  // Single project only — from roster link (?project_id=) or first available.
  $primaryId = (int) (($preselected[0] ?? null) ?: ($projects->first()->id ?? 0));
  $selectedProject = $projects->firstWhere('id', $primaryId);
  $selectedLabel = $selectedProject
    ? trim(explode('(', (string) $selectedProject->name)[0])
    : '—';
  $selectedFull = $selectedProject->name ?? 'No project selected';
  $importMonth = now()->format('M Y');
  $errorsUrl = $lastBatch
    ? route('attendance.roster_import.errors', ['company_slug' => $slug, 'batch_id' => $lastBatch->id])
    : route('attendance.roster_import.errors', ['company_slug' => $slug]);
  $ps = $projectSettings[(string) $primaryId] ?? $projectSettings[$primaryId] ?? [];
  $projectReady = $primaryId > 0 && !empty($ps['ready']) && !empty($ps['enabled']);
@endphp

<div class="container-fluid ira-page">
  <div class="nb-wave-banner ira-hdr" id="rirHdr">
    <div class="nb-wave-banner__brand">
      <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-plus"></i></div>
      <div>
        <h1 class="nb-wave-banner__title">Import Roster</h1>
        <p class="nb-wave-banner__sub">Bulk import rider shifts · Excel / CSV</p>
      </div>
    </div>

    <div class="ira-stats">
      <div class="ira-stat is-on" title="Selected project">
        <div class="v" id="rir-stat-project">{{ $selectedLabel }}</div>
        <div class="l">Project</div>
      </div>
      <div class="ira-stat">
        <div class="v" id="rir-stat-file">No file</div>
        <div class="l">File</div>
      </div>
      <div class="ira-stat">
        <div class="v" id="rir-stat-rows">0</div>
        <div class="l">Rows in file</div>
      </div>
      <div class="ira-stat">
        <div class="v" id="rir-stat-dates">{{ $importMonth }}</div>
        <div class="l">Roster dates</div>
      </div>
      <a class="ira-stat is-btn" id="rir-mappings-link"
         href="{{ $settingsUrl }}?project_id={{ $primaryId }}"
         title="Configure Mappings" target="_blank">
        <i class="ti ti-settings" style="font-size:13px"></i>
        <div class="l">Mappings</div>
      </a>
    </div>

    <a href="{{ $rosterUrl }}" class="ira-back" title="Back to Roster">
      <i class="ti ti-arrow-left"></i>
    </a>
  </div>

  <div class="ira-card">
    <div class="ira-steps" id="rir-steps">
      <div class="ira-step" data-s="1"><b>1</b>Select Project</div>
      <div class="ira-step" data-s="2"><b>2</b>Upload File &amp; Preview</div>
      <div class="ira-step" data-s="3"><b>3</b>Start Import</div>
    </div>

    <div class="ira-ctl-row">
      <label class="ira-lbl"><i class="ti ti-briefcase"></i>Project</label>

      <div class="ira-pdd-ro" id="rir-project-ro" title="Project comes from Roster and cannot be changed here">
        <span class="nm" id="rir-pdd-label">{{ $selectedFull }}{{ $projectReady ? '' : ' (not configured)' }}</span>
        <i class="ti ti-lock lock" aria-hidden="true"></i>
        <input type="hidden" id="rir-project-id" value="{{ $primaryId }}">
      </div>

      <label class="ira-lbl" for="rir-module-select"><i class="ti ti-boxes"></i>Module</label>
      <select id="rir-module-select" class="ira-module-select" aria-label="Import module">
        @foreach($moduleOptions as $modKey => $modLabel)
          <option value="{{ $modKey }}" @selected($importModule === $modKey)>{{ $modLabel }}</option>
        @endforeach
      </select>

      <div class="ira-info">
        <i class="ti ti-info-circle"></i>
        Mappings auto-load for the selected module &amp; project.
        <a href="{{ $sampleUrl }}" id="rir-sample-link">
          <i class="ti ti-download"></i> Download sample file
        </a>
      </div>

      <div class="ira-filehelp">
        <span class="ira-lbl">File</span>
        <a href="javascript:void(0);" id="rir-mapping-help">
          <span>?</span> How does column mapping work?
        </a>
      </div>
    </div>

    <div class="ira-pv">
      <div class="ira-pv-hd">
        <h5>File Preview</h5>
        <button type="button" class="ira-btn-o" id="rirSelectFileBtn"><i class="ti ti-folder"></i> Select file</button>
      </div>

      <div class="ira-dz" id="rirDrop">
        <div class="ira-dz-ic"><i class="ti ti-cloud-upload"></i></div>
        <div class="ira-dz-t">Drag &amp; drop your file here, or click to browse</div>
        <div class="ira-dz-s">Column mappings load from the selected project's import settings</div>
        <div class="ira-chips">
          <span>.XLSX</span><span>.XLS</span><span>.CSV</span>
        </div>
        <input type="file" id="rirFile" accept=".xlsx,.xls,.csv" hidden>
      </div>

      <div class="rir-file-chip" id="rirFileChip"></div>
      <div class="rir-kpi" id="rirKpis"></div>
      <pre id="rirPreviewErrors" class="small text-danger mt-2 mb-0" style="white-space:pre-wrap;display:none"></pre>

      <div class="rir-tabs" id="rirTabs"></div>
      <div class="rir-preview-wrap" id="rirPreviewWrap">
        <table class="table table-sm mb-0" id="rirPreviewTable">
          <thead></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>

    <div class="ira-actions">
      <a href="{{ $errorsUrl }}" class="ira-btn ira-btn-warn" target="_blank">
        <i class="ti ti-alert-triangle"></i> Last Import Errors
      </a>
      <button type="button" class="ira-btn ira-btn-pri" id="rirStart" disabled>
        <i class="ti ti-upload"></i> Start Import
      </button>
    </div>
  </div>
</div>

{{-- Help modal --}}
<div class="modal fade" id="rirHelpModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">How roster column mapping works</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <ol>
          <li>Project is taken from Roster (read-only). Mapping and format load from <strong>Settings → Attendance → Roster Import Settings</strong>.</li>
          <li>Upload a Keeta scheduling export or FleetValue roster template.</li>
          <li>Preview shows matched riders, shifts, under-min hours, and not-found IDs.</li>
          <li>Replace mode updates only rider-days present in this file; other days stay unchanged.</li>
        </ol>
        <p class="mb-0 text-muted">Example Keeta cell: <code>07:00-09:00,Confirmed,Zone|09:00-18:00,Confirmed,Zone</code> merges to one shift when adjacent.</p>
      </div>
    </div>
  </div>
</div>
@endsection

@push('page-scripts')
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script>
(function () {
  const previewUrl = @json(route('attendance.roster_import.preview', ['company_slug' => $slug]));
  const startUrl = @json(route('attendance.roster_import.start', ['company_slug' => $slug]));
  const settingsBase = @json($settingsUrl);
  const sampleBase = @json(route('attendance.roster_import.download_sample', ['company_slug' => $slug]));
  const csrf = @json(csrf_token());
  const fixedProjectId = @json($primaryId);

  let file = null;
  let preview = null;
  let activeTab = 'all';

  const steps = Array.from(document.querySelectorAll('#rir-steps .ira-step'));
  const mappingsLink = document.getElementById('rir-mappings-link');
  const sampleLink = document.getElementById('rir-sample-link');
  const drop = document.getElementById('rirDrop');
  const fileInput = document.getElementById('rirFile');
  const selectFileBtn = document.getElementById('rirSelectFileBtn');
  const startBtn = document.getElementById('rirStart');

  function selectedIds() {
    return fixedProjectId > 0 ? [fixedProjectId] : [];
  }

  function syncSteps() {
    const hasProject = selectedIds().length > 0;
    const hasFile = !!file;
    if (steps.length >= 3) {
      steps[0].className = 'ira-step ' + (hasProject ? 'is-done' : 'is-on');
      steps[1].className = 'ira-step ' + (hasFile ? 'is-done' : (hasProject ? 'is-on' : ''));
      steps[2].className = 'ira-step ' + (hasProject && hasFile ? 'is-on' : '');
    }
  }

  (function syncFixedProjectLinks() {
    const pid = fixedProjectId;
    if (mappingsLink) mappingsLink.href = settingsBase + (settingsBase.indexOf('?') > -1 ? '&' : '?') + 'project_id=' + pid;
    if (sampleLink) sampleLink.href = sampleBase + (sampleBase.indexOf('?') > -1 ? '&' : '?') + 'project_id=' + pid;
    syncSteps();
  })();

  document.getElementById('rir-mapping-help')?.addEventListener('click', () => {
    const modal = document.getElementById('rirHelpModal');
    if (window.bootstrap?.Modal) new bootstrap.Modal(modal).show();
    else modal.style.display = 'block';
  });

  function openFilePicker() { fileInput.click(); }
  drop.addEventListener('click', openFilePicker);
  selectFileBtn.addEventListener('click', (e) => { e.preventDefault(); openFilePicker(); });
  drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('is-drag'); });
  drop.addEventListener('dragleave', () => drop.classList.remove('is-drag'));
  drop.addEventListener('drop', e => {
    e.preventDefault(); drop.classList.remove('is-drag');
    if (e.dataTransfer.files?.[0]) { file = e.dataTransfer.files[0]; onFile(); }
  });
  fileInput.addEventListener('change', () => { file = fileInput.files?.[0] || null; onFile(); });

  function onFile() {
    document.getElementById('rir-stat-file').textContent = file ? file.name : 'No file';
    syncSteps();
    runPreview();
  }

  async function runPreview() {
    const ids = selectedIds();
    if (!file || !ids.length) return;
    const fd = new FormData();
    fd.append('file', file);
    ids.forEach(id => fd.append('project_ids[]', id));
    fd.append('_token', csrf);
    startBtn.disabled = true;
    startBtn.innerHTML = '<i class="ti ti-loader"></i> Reading…';
    try {
      const res = await fetch(previewUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      if (!data.ok) {
        alert(data.message || 'Preview failed');
        preview = null;
        startBtn.disabled = true;
        startBtn.innerHTML = '<i class="ti ti-upload"></i> Start Import';
        return;
      }
      preview = data;
      renderPreview();
    } catch (err) {
      alert('Could not preview file');
      startBtn.disabled = true;
      startBtn.innerHTML = '<i class="ti ti-upload"></i> Start Import';
    }
  }

  function renderPreview() {
    const result = preview.result || {};
    const meta = result.meta || {};
    document.getElementById('rir-stat-rows').textContent = String(meta.rows_in_file ?? 0);
    document.getElementById('rir-stat-dates').textContent =
      (meta.date_min && meta.date_max) ? (meta.date_min + ' → ' + meta.date_max) : @json($importMonth);

    const chip = document.getElementById('rirFileChip');
    chip.style.display = 'block';
    chip.innerHTML = `<span class="badge bg-success">${file.name}</span>
      <span class="ms-2 small">${meta.rows_in_file || 0} rows · ${meta.riders_in_file || 0} riders · ${meta.columns || 0} cols · ${meta.confirmed_slots || 0} confirmed slots</span>
      <button type="button" class="btn btn-link btn-sm" id="rirChangeFile">Change file</button>`;
    document.getElementById('rirChangeFile')?.addEventListener('click', openFilePicker);

    drop.style.display = 'none';

    const kpis = document.getElementById('rirKpis');
    kpis.innerHTML = '';
    (meta.per_project || []).forEach(p => {
      kpis.innerHTML += `<div class="tile ok">${p.riders} riders → ${p.project_name || p.project_id}</div>`;
    });
    kpis.innerHTML += `<div class="tile bad">Rider ID not found ${meta.not_found || 0}</div>`;
    kpis.innerHTML += `<div class="tile ok">shifts to import ${meta.shifts_to_import || 0}</div>`;
    kpis.innerHTML += `<div class="tile ok">status days ${meta.status_days_to_import || 0}</div>`;
    kpis.innerHTML += `<div class="tile warn">rider-days under minh ${meta.rider_days_under_min || 0}</div>`;
    kpis.innerHTML += `<div class="tile info">in projects not selected ${meta.other_project || 0}</div>`;

    const errEl = document.getElementById('rirPreviewErrors');
    const errs = (result.errors || []).slice(0, 40);
    if (errs.length) {
      errEl.style.display = '';
      errEl.textContent = errs.map(er => `#${er.row_number || '?'} ${er.error_type || 'ERROR'}: ${er.message || ''}`).join('\n');
    } else {
      errEl.style.display = 'none';
      errEl.textContent = '';
    }

    const shifts = meta.shifts_to_import || 0;
    const statusDays = meta.status_days_to_import || 0;
    startBtn.disabled = (shifts + statusDays) <= 0;
    const btnBits = [];
    if (shifts) btnBits.push(shifts + ' shifts');
    if (statusDays) btnBits.push(statusDays + ' status');
    startBtn.innerHTML = `<i class="ti ti-upload"></i> Start Import${btnBits.length ? ' (' + btnBits.join(', ') + ')' : ''}`;
    syncSteps();

    const byRider = {};
    const dates = new Set();
    (result.rows || []).forEach(r => {
      if (r.date) dates.add(r.date);
      const key = r.rider_id_raw || ('row-' + r.row_number);
      if (!byRider[key]) {
        byRider[key] = {
          rider_id_raw: r.rider_id_raw,
          rider_name: r.rider_name,
          project_id: r.project_id,
          project_name: r.project_name,
          result: r.result,
          under_min: false,
          days: {}
        };
      }
      byRider[key].days[r.date] = r;
      if (r.under_min) byRider[key].under_min = true;
      if (r.result === 'skip_not_found' || r.result === 'skip_other_project') byRider[key].result = r.result;
    });
    window.__rirRows = Object.values(byRider);
    window.__rirDates = [...dates].sort();

    const tabs = document.getElementById('rirTabs');
    const rows = window.__rirRows;
    const counts = {
      all: rows.length,
      under: rows.filter(r => r.under_min && (r.result === 'import' || r.result === 'import_under_min')).length,
      notfound: rows.filter(r => r.result === 'skip_not_found').length,
    };
    const perProjectTabs = (meta.per_project || []).map(p => {
      const key = 'p:' + p.project_id;
      const label = (p.project_name || ('Project ' + p.project_id)) + ' (' + (p.riders || 0) + ')';
      return `<button type="button" class="rir-tab ${activeTab===key?'on':''}" data-tab="${key}">${label}</button>`;
    }).join('');
    if (activeTab.startsWith('p:') && !(meta.per_project || []).some(p => ('p:' + p.project_id) === activeTab)) {
      activeTab = 'all';
    }
    tabs.innerHTML =
      `<button type="button" class="rir-tab ${activeTab==='all'?'on':''}" data-tab="all">All (${counts.all})</button>` +
      perProjectTabs +
      `<button type="button" class="rir-tab ${activeTab==='under'?'on':''}" data-tab="under">Under minh (${counts.under})</button>` +
      `<button type="button" class="rir-tab ${activeTab==='notfound'?'on':''}" data-tab="notfound">Not found (${counts.notfound})</button>`;
    tabs.querySelectorAll('.rir-tab').forEach(t => t.addEventListener('click', () => {
      activeTab = t.dataset.tab;
      tabs.querySelectorAll('.rir-tab').forEach(x => x.classList.toggle('on', x.dataset.tab === activeTab));
      renderTable();
    }));

    document.getElementById('rirPreviewWrap').style.display = rows.length || errs.length ? 'block' : 'none';
    renderTable();
  }

  function renderTable() {
    const dates = window.__rirDates || [];
    let rows = window.__rirRows || [];
    if (activeTab === 'under') rows = rows.filter(r => r.under_min && (r.result === 'import' || r.result === 'import_under_min'));
    else if (activeTab === 'notfound') rows = rows.filter(r => r.result === 'skip_not_found');
    else if (activeTab.startsWith('p:')) {
      const pid = parseInt(activeTab.slice(2), 10);
      rows = rows.filter(r => Number(r.project_id) === pid);
    }

    const thead = document.querySelector('#rirPreviewTable thead');
    thead.innerHTML = `<tr><th>#</th><th>Rider ID</th><th>Rider</th><th>Project</th>${dates.map(d => {
      const dt = new Date(d + 'T00:00:00');
      return `<th>${dt.toLocaleDateString(undefined,{weekday:'short',day:'2-digit'})}</th>`;
    }).join('')}<th>Result</th></tr>`;

    const tbody = document.querySelector('#rirPreviewTable tbody');
    tbody.innerHTML = rows.map((r, i) => {
      const proj = r.project_name
        ? `<span class="rir-tag" style="background:#dbeafe;color:#1d4ed8">${r.project_name}</span>`
        : `<span class="rir-tag" style="background:#fee2e2;color:#991b1b">Not found</span>`;
      const days = dates.map(d => {
        const cell = r.days[d];
        if (!cell || !cell.shift_count) return `<td><span class="rir-day empty">—</span></td>`;
        const cls = cell.under_min ? 'short' : 'ok';
        return `<td><span class="rir-day ${cls}" title="${(cell.shifts||[]).map(s=>s.start_time+'–'+s.end_time).join('\\n')}">${cell.shift_count} · ${cell.total_hours}h</span></td>`;
      }).join('');
      let result = 'Import ✓', color = '#166534';
      if (r.result === 'import_under_min' || r.under_min) { result = 'Import · ⚠ under minh'; color = '#92400e'; }
      if (r.result === 'skip_not_found') { result = 'Skip · add rider first'; color = '#991b1b'; }
      if (r.result === 'skip_other_project') { result = 'Skip · project not selected'; color = '#64748b'; }
      return `<tr><td>${i+1}</td><td>${r.rider_id_raw||''}</td><td>${r.rider_name||''}</td><td>${proj}</td>${days}<td style="color:${color};font-weight:700">${result}</td></tr>`;
    }).join('');
  }

  startBtn.addEventListener('click', async () => {
    if (!file || !preview) return;
    const shifts = preview.result?.meta?.shifts_to_import || 0;
    const dateMin = preview.result?.meta?.date_min || '';
    const dateMax = preview.result?.meta?.date_max || '';
    const dateBit = (dateMin && dateMax)
      ? `\n\nDays in this file (${dateMin} → ${dateMax}) will replace existing shifts for matched riders.\nDays outside this file are not changed.`
      : `\n\nOnly rider-days in this uploaded file are replaced. Other days stay unchanged.`;
    if (!confirm(`Import ${shifts} shifts?${dateBit}`)) return;
    const fd = new FormData();
    fd.append('file', file);
    selectedIds().forEach(id => fd.append('project_ids[]', id));
    fd.append('_token', csrf);
    startBtn.disabled = true;
    startBtn.innerHTML = '<i class="ti ti-loader"></i> Importing…';
    const res = await fetch(startUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.ok) {
      alert(data.message || 'Import failed');
      startBtn.disabled = false;
      startBtn.innerHTML = `<i class="ti ti-upload"></i> Start Import (${shifts} shifts)`;
      return;
    }
    alert(data.message);
    if (data.errors_url) window.location.href = data.errors_url;
    else window.location.href = @json($rosterUrl);
  });

  const moduleSelect = document.getElementById('rir-module-select');
  const activitiesImportUrl = @json($activitiesImportUrl);
  if (moduleSelect) {
    moduleSelect.addEventListener('change', function () {
      const next = String(moduleSelect.value || 'roster');
      const pid = String(fixedProjectId || '');
      if (next === 'roster') return;
      try {
        const u = new URL(activitiesImportUrl, window.location.origin);
        u.searchParams.set('module', next);
        u.searchParams.set('from_roster', '1');
        if (pid) u.searchParams.set('customer_id', pid);
        window.location.href = u.pathname + u.search;
      } catch (err) {
        window.location.href = activitiesImportUrl +
          (activitiesImportUrl.indexOf('?') >= 0 ? '&' : '?') +
          'module=' + encodeURIComponent(next) +
          '&from_roster=1' +
          (pid ? ('&customer_id=' + encodeURIComponent(pid)) : '');
      }
    });
  }

  syncSteps();
  if (window.NbWaveBanner) window.NbWaveBanner.refresh(document.getElementById('rirHdr'));
})();
</script>
@endpush
