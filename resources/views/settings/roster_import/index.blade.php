@extends('layouts.settingsPanelLayout')

@section('title', 'Roster Import Settings')

@push('third_party_stylesheets')
<style>
  .ris-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0; }
  .ris-sub { color: #6b7280; font-size: .875rem; margin: .2rem 0 0; }
  .ris-card { border: 1px solid #e5e9f2; border-radius: 12px; box-shadow: 0 8px 24px rgba(15,23,42,.06); background: #fff; }
  .ris-card-h { padding: .9rem 1.1rem; border-bottom: 1px solid #e5e9f2; font-weight: 650; color: #0f172a; }
  .ris-card-b { padding: 1.1rem; }
  .ris-map thead th { background: #f1f5f9; font-size: .8rem; font-weight: 600; }
  .ris-map td, .ris-map th { vertical-align: middle; }
  .ris-help { font-size: .8rem; color: #64748b; }
  .ris-slot-box { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 1rem; }
  .ris-kpi { display: inline-flex; gap: .5rem; flex-wrap: wrap; }
  .ris-pill { background: #eff6ff; color: #1d4ed8; border-radius: 999px; padding: .3rem .7rem; font-size: .78rem; font-weight: 600; }
</style>
@endpush

@section('content')
@php
  $s = $settings;
  $columnMap = $s['column_map'] ?? [];
  $slotRules = $s['slot_rules'] ?? \App\Services\Attendance\RosterImportMappingService::defaultSlotRules();
  $statuses = implode(', ', (array) ($s['accepted_statuses'] ?? ['Confirmed']));
@endphp

<div class="container-fluid py-3">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
      <h1 class="ris-title">Roster Import Settings</h1>
      <p class="ris-sub">Configure Excel column mappings for roster / shift imports, per project.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#risPreviewModal">Import Preview</button>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('settings-panel.roster-import-settings.export-template', ['company_slug' => request()->route('company_slug'), 'project_id' => $selectedProjectId]) }}">Export Template</a>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('settings-panel.roster-import-settings.download-sample', ['company_slug' => request()->route('company_slug'), 'project_id' => $selectedProjectId]) }}">Download sample</a>
      <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#risHelpModal">How mapping works</button>
    </div>
  </div>

  <form method="get" class="mb-3">
    <label class="form-label fw-semibold">Project</label>
    <select name="project_id" class="form-select" style="max-width:420px" onchange="this.form.submit()">
      @foreach($projects as $p)
        <option value="{{ $p->id }}" @selected((int)$selectedProjectId === (int)$p->id)>{{ $p->name }} (ID {{ $p->id }})</option>
      @endforeach
    </select>
  </form>

  <form method="post" action="{{ route('settings-panel.roster-import-settings.store', ['company_slug' => request()->route('company_slug')]) }}" id="risForm">
    @csrf
    <input type="hidden" name="project_id" value="{{ $selectedProjectId }}">

    <div class="ris-card mb-3">
      <div class="ris-card-h">Import options</div>
      <div class="ris-card-b row g-3">
        <div class="col-md-4">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="enabled" value="1" id="risEnabled" @checked(!empty($s['enabled']))>
            <label class="form-check-label" for="risEnabled">Import enabled for this project</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">File format</label>
          <select name="format" id="risFormat" class="form-select">
            @foreach($formatLabels as $key => $label)
              <option value="{{ $key }}" @selected(($s['format'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Header rows to skip</label>
          <input type="number" min="0" max="10" name="header_rows_skip" class="form-control" value="{{ (int)($s['header_rows_skip'] ?? 0) }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date format</label>
          <select name="date_format" class="form-select">
            @foreach($dateFormatLabels as $key => $label)
              <option value="{{ $key }}" @selected(($s['date_format'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Rider match key</label>
          <select name="match_key" class="form-select">
            @foreach($matchKeyLabels as $key => $label)
              <option value="{{ $key }}" @selected(($s['match_key'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Accepted statuses</label>
          <input type="text" name="accepted_statuses" class="form-control" value="{{ $statuses }}" placeholder="Confirmed">
          <div class="ris-help">Comma-separated. Default: Confirmed</div>
        </div>
        <div class="col-md-2">
          <label class="form-label">Max shifts / day</label>
          <input type="number" min="1" max="48" name="max_shifts_per_day" class="form-control" value="{{ (int)($s['max_shifts_per_day'] ?? 4) }}">
          <div class="ris-help">Import merge cap. Roster editor allows up to 48.</div>
        </div>
        <div class="col-md-2">
          <label class="form-label">Min hours / day</label>
          <input type="number" step="0.5" min="0" max="24" name="min_hours_per_day" class="form-control" value="{{ (float)($s['min_hours_per_day'] ?? 11) }}">
        </div>
        <div class="col-md-4">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="merge_adjacent" value="1" id="risMerge" @checked(!empty($s['merge_adjacent']))>
            <label class="form-check-label" for="risMerge">Merge back-to-back slots</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="merge_same_zone_only" value="1" id="risMergeZone" @checked(!empty($s['merge_same_zone_only']))>
            <label class="form-check-label" for="risMergeZone">Only if same zone</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Overnight shifts</label>
          <select name="overnight_mode" class="form-select">
            <option value="keep_split" @selected(($s['overnight_mode'] ?? '') === 'keep_split')>Keep split at midnight</option>
            <option value="join" @selected(($s['overnight_mode'] ?? '') === 'join')>Join 00:00 slots to previous day's shift that ends 24:00</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Existing shifts on same rider + date</label>
          <select name="existing_mode" class="form-select">
            <option value="replace" @selected(($s['existing_mode'] ?? '') === 'replace')>Replace (only days in this file)</option>
            <option value="add" @selected(($s['existing_mode'] ?? '') === 'add')>Add to existing</option>
            <option value="skip" @selected(($s['existing_mode'] ?? '') === 'skip')>Skip</option>
          </select>
          <div class="ris-help">Replace updates only rider-days present in the uploaded sheet. Other days stay unchanged.</div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Riders not in file</label>
          <select name="missing_riders_mode" class="form-select">
            <option value="leave" @selected(($s['missing_riders_mode'] ?? '') === 'leave')>Leave unchanged</option>
            <option value="not_marked" @selected(($s['missing_riders_mode'] ?? '') === 'not_marked')>Mark "Not marked"</option>
          </select>
        </div>
      </div>
    </div>

    <div class="ris-card mb-3">
      <div class="ris-card-h d-flex justify-content-between align-items-center">
        <span>Column mapping</span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="risAddField">Add field</button>
      </div>
      <div class="ris-card-b table-responsive">
        <table class="table table-sm ris-map" id="risMapTable">
          <thead>
            <tr>
              <th style="width:80px">Column</th>
              <th>Excel heading</th>
              <th>FleetValue field</th>
              <th style="width:60px"></th>
            </tr>
          </thead>
          <tbody>
            @foreach($columnMap as $i => $row)
              <tr>
                <td><input type="text" name="column_map[{{ $i }}][col]" class="form-control form-control-sm" value="{{ $row['col'] ?? '' }}" maxlength="4"></td>
                <td><input type="text" name="column_map[{{ $i }}][heading]" class="form-control form-control-sm" value="{{ $row['heading'] ?? '' }}"></td>
                <td>
                  <select name="column_map[{{ $i }}][field]" class="form-select form-select-sm">
                    <option value="">— not used —</option>
                    @foreach($fieldLabels as $fkey => $flabel)
                      <option value="{{ $fkey }}" @selected(($row['field'] ?? null) === $fkey)>{{ $flabel }}</option>
                    @endforeach
                  </select>
                </td>
                <td><button type="button" class="btn btn-sm btn-outline-danger ris-rm">&times;</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="ris-card mb-3" id="risSlotRules" style="{{ ($s['format'] ?? '') === 'keeta' ? '' : 'display:none' }}">
      <div class="ris-card-h">Slot summary rules (Keeta format)</div>
      <div class="ris-card-b ris-slot-box row g-3">
        <div class="col-md-3">
          <label class="form-label">Slot separator</label>
          <input type="text" name="slot_rules[slot_separator]" class="form-control" value="{{ $slotRules['slot_separator'] ?? '|' }}">
        </div>
        <div class="col-md-3">
          <label class="form-label">Field separator</label>
          <input type="text" name="slot_rules[field_separator]" class="form-control" value="{{ $slotRules['field_separator'] ?? ',' }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Time position</label>
          <input type="number" min="1" max="5" name="slot_rules[time_position]" class="form-control" value="{{ (int)($slotRules['time_position'] ?? 1) }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Status position</label>
          <input type="number" min="1" max="5" name="slot_rules[status_position]" class="form-control" value="{{ (int)($slotRules['status_position'] ?? 2) }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Zone position</label>
          <input type="number" min="1" max="5" name="slot_rules[zone_position]" class="form-control" value="{{ (int)($slotRules['zone_position'] ?? 3) }}">
        </div>
        <div class="col-12 ris-help">Example: <code>07:00-09:00,Confirmed,Deira &amp; Mirdif (sub-area)|09:00-11:00,Confirmed,Deira &amp; Mirdif (sub-area)</code> → merged to one shift when adjacent.</div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-5">
      <button type="submit" class="btn btn-primary">Save</button>
      <button type="submit" class="btn btn-outline-secondary" formaction="{{ route('settings-panel.roster-import-settings.reset', ['company_slug' => request()->route('company_slug')]) }}">Reset to default</button>
      <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#risCopyModal">Copy settings from project…</button>
      @if(!empty($importPageUrl))
        <a href="{{ $importPageUrl }}" class="btn btn-outline-primary">Open Import Preview page</a>
      @endif
    </div>
  </form>
</div>

{{-- Help modal --}}
<div class="modal fade" id="risHelpModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">How mapping works</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <ol>
          <li>Pick a project and choose the file format (Keeta scheduling export or FleetValue template).</li>
          <li>Map Excel columns (A, B, C…) and headings to FleetValue fields. Headings are matched trimmed and case-insensitive.</li>
          <li>For Keeta, the Scheduling Status Summary cell is split by <code>|</code> into slots, then by <code>,</code> into time, status, and zone.</li>
          <li>Only accepted statuses (default <strong>Confirmed</strong>) are kept. Adjacent slots with the same zone can merge into one shift.</li>
          <li>Example: slots from 07:00–18:00 Confirmed in the same zone become <strong>1 shift · 11h</strong>.</li>
        </ol>
        <p class="mb-0 text-muted">Import Preview on this page parses a test file without saving anything.</p>
      </div>
    </div>
  </div>
</div>

{{-- Copy modal --}}
<div class="modal fade" id="risCopyModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="{{ route('settings-panel.roster-import-settings.copy', ['company_slug' => request()->route('company_slug')]) }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Copy settings from project</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">From</label>
        <select name="from_project_id" class="form-select mb-3" required>
          @foreach($projects as $p)
            <option value="{{ $p->id }}" @selected((int)$selectedProjectId === (int)$p->id)>{{ $p->name }}</option>
          @endforeach
        </select>
        <label class="form-label">To</label>
        <select name="to_project_id" class="form-select" required>
          @foreach($projects as $p)
            <option value="{{ $p->id }}">{{ $p->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Copy</button>
      </div>
    </form>
  </div>
</div>

{{-- Preview modal --}}
<div class="modal fade" id="risPreviewModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Import Preview (no save)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="file" id="risPreviewFile" class="form-control mb-3" accept=".xlsx,.xls,.csv">
        <div id="risPreviewMeta" class="ris-kpi mb-2"></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered" id="risPreviewTable">
            <thead><tr><th>#</th><th>Rider ID</th><th>Date</th><th>Shifts</th><th>Hours</th><th>Result</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <pre id="risPreviewErrors" class="small text-danger" style="white-space:pre-wrap"></pre>
      </div>
    </div>
  </div>
</div>
@endsection

@push('page_scripts')
<script>
(function () {
  const formatEl = document.getElementById('risFormat');
  const slotBox = document.getElementById('risSlotRules');
  const tbody = document.querySelector('#risMapTable tbody');
  const fieldOptions = @json($fieldLabels);

  formatEl?.addEventListener('change', () => {
    slotBox.style.display = formatEl.value === 'keeta' ? '' : 'none';
  });

  document.getElementById('risAddField')?.addEventListener('click', () => {
    const i = tbody.querySelectorAll('tr').length;
    const col = String.fromCharCode(65 + (i % 26));
    let opts = '<option value="">— not used —</option>';
    Object.keys(fieldOptions).forEach(k => { opts += `<option value="${k}">${fieldOptions[k]}</option>`; });
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><input type="text" name="column_map[${i}][col]" class="form-control form-control-sm" value="${col}" maxlength="4"></td>
      <td><input type="text" name="column_map[${i}][heading]" class="form-control form-control-sm" value=""></td>
      <td><select name="column_map[${i}][field]" class="form-select form-select-sm">${opts}</select></td>
      <td><button type="button" class="btn btn-sm btn-outline-danger ris-rm">&times;</button></td>`;
    tbody.appendChild(tr);
  });

  tbody?.addEventListener('click', (e) => {
    if (e.target.classList.contains('ris-rm')) {
      e.target.closest('tr')?.remove();
    }
  });

  document.getElementById('risPreviewFile')?.addEventListener('change', async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('file', file);
    fd.append('project_id', '{{ $selectedProjectId }}');
    fd.append('_token', '{{ csrf_token() }}');
    const res = await fetch(@json(route('settings-panel.roster-import-settings.preview', ['company_slug' => request()->route('company_slug')])), {
      method: 'POST', body: fd, headers: { 'Accept': 'application/json' }
    });
    const data = await res.json();
    const meta = data.meta || {};
    document.getElementById('risPreviewMeta').innerHTML = `
      <span class="ris-pill">Rows ${meta.rows_in_file ?? 0}</span>
      <span class="ris-pill">Shifts ${meta.shifts_to_import ?? 0}</span>
      <span class="ris-pill">Confirmed slots ${meta.confirmed_slots ?? 0}</span>`;
    const tb = document.querySelector('#risPreviewTable tbody');
    tb.innerHTML = '';
    (data.rows || []).forEach(r => {
      const tr = document.createElement('tr');
      tr.innerHTML = `<td>${r.row_number}</td><td>${r.rider_id_raw || ''}</td><td>${r.date || ''}</td>
        <td>${r.shift_count ?? 0}</td><td>${r.total_hours ?? 0}</td><td>${r.result || ''}</td>`;
      tb.appendChild(tr);
    });
    document.getElementById('risPreviewErrors').textContent = (data.errors || []).slice(0, 20).map(er => `#${er.row_number} ${er.error_type}: ${er.message}`).join('\n');
  });
})();
</script>
@endpush
