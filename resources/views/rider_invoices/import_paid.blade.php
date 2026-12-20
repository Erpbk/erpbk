@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Import Rider Payments')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/nb-wave-banner.css') }}?v={{ @filemtime(public_path('css/nb-wave-banner.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<style>
  :root {
    --ira-blue-600: #2563eb;
    --ira-amber: #f59e0b;
    --ira-green: #16a34a;
    --ira-line: #e5e9f2;
    --ira-radius: 10px;
    --ira-ctl-h: 36px;
    --ira-btn-h: 30px;
  }

  .salary-import-page.module-list {
    min-height: calc(100vh - 120px);
    background-color: #dde4f4 !important;
    padding: 0 0 32px;
  }
  .salary-import-page .rl-wrap {
    gap: 0;
    max-width: 100%;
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
  .ira-stat.is-btn {
    align-items: center; cursor: pointer; gap: 1px;
  }
  .ira-stat.is-btn:hover { background: rgba(255,255,255,.25); color: #fff; text-decoration: none; }
  .ira-back {
    width: 26px; height: 26px; border-radius: 8px; background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.3); color: #fff; display: inline-flex;
    align-items: center; justify-content: center; flex-shrink: 0; text-decoration: none;
  }
  .ira-back:hover { background: rgba(255,255,255,.28); color: #fff; text-decoration: none; }

  .ira-card {
    background: #dde4f4;
    border: 1px solid #c5d0e8;
    border-top: none;
    border-radius: 0 0 16px 16px;
    box-shadow: 0 4px 20px rgba(15,23,42,.06);
    padding: 16px 20px;
  }

  .ira-steps {
    height: var(--ira-ctl-h); display: flex; align-items: center; background: #fff;
    border: 1px solid var(--ira-line); border-radius: var(--ira-radius); padding: 3px; margin-bottom: 12px;
  }
  .ira-step {
    flex: 1; height: 28px; border-radius: 8px; display: flex; align-items: center;
    justify-content: center; gap: 8px; font-size: 12px; font-weight: 600;
    color: #64748b; position: relative;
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
  .ira-field { display: flex; align-items: center; gap: 8px; flex: 0 0 auto; }
  .ira-lbl {
    font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    color: #334155; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
  }
  .ira-lbl i { color: var(--ira-blue-600); font-size: 15px; }
  .ira-voucher-select {
    height: var(--ira-ctl-h); min-width: 220px; border: 1px solid #cbd5e1; border-radius: var(--ira-radius);
    background: #fff; color: #0f172a; font: 600 13px inherit; padding: 0 10px;
  }
  .ira-info {
    flex: 1; min-width: 240px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    background: #fff; border: 1px solid var(--ira-line); border-radius: var(--ira-radius);
    padding: 8px 12px; font-size: 12px; color: #475569;
  }
  .ira-info i { color: var(--ira-blue-600); }
  .ira-info-links { display: inline-flex; align-items: center; gap: 14px; margin-left: auto; flex-wrap: wrap; }
  .ira-info a { color: var(--ira-blue-600); font-weight: 600; text-decoration: none; }
  .ira-info a:hover { text-decoration: underline; }

  .ira-pv {
    border: 1px solid #e5e9f2; border-radius: 14px; padding: 12px 14px; background: #fff; margin-bottom: 12px;
  }
  .ira-pv-hd {
    display: flex; align-items: center; gap: 12px; margin-bottom: 8px; flex-wrap: wrap;
  }
  .ira-pv-hd h5 { margin: 0; font-size: 15px; font-weight: 600; }
  .ira-vbar {
    display: flex; align-items: center; gap: 8px; margin-right: auto; font-size: 12px; font-weight: 600; flex-wrap: wrap;
  }
  .ira-vbar .p { padding: 4px 10px; border-radius: 20px; }
  .ira-vbar .tot { background: #eff6ff; color: #1e40af; }
  .ira-vbar .ok { background: #dcfce7; color: #166534; }
  .ira-vbar .hint { color: #64748b; font-weight: 500; }
  .ira-btn-o {
    height: 30px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px;
    border-radius: 10px; border: 1px solid #2563eb; background: #fff; color: #2563eb;
    font: 600 12px inherit; cursor: pointer;
  }
  .ira-btn-o:hover { background: #eff6ff; }
  .ira-dz {
    border: 2px dashed #93c5fd;
    background: linear-gradient(180deg, #f8fbff, #eff6ff);
    border-radius: 14px; min-height: 220px;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 8px; cursor: pointer; color: #475569; transition: .2s; padding: 20px;
  }
  .ira-dz:hover, .ira-dz.is-drag { border-color: #2563eb; background: #dbeafe; }
  .ira-dz-ic {
    width: 64px; height: 64px; border-radius: 18px; background: #2563eb; color: #fff;
    display: flex; align-items: center; justify-content: center; font-size: 32px;
    box-shadow: 0 8px 18px rgba(37, 99, 235, .3);
  }
  .ira-dz-t { font-size: 15px; font-weight: 700; color: #0f172a; }
  .ira-dz-s { font-size: 12px; color: #64748b; text-align: center; }
  .ira-sample-link {
    display: inline-flex; align-items: center; gap: 6px; margin-top: 4px;
    height: 30px; padding: 0 12px; border-radius: 10px;
    border: 1px solid #2563eb; background: #fff; color: #2563eb;
    font: 700 12px inherit; text-decoration: none;
  }
  .ira-sample-link:hover { background: #eff6ff; color: #1d4ed8; text-decoration: none; }
  .ira-chips span {
    display: inline-block; font-size: 11px; font-weight: 700; padding: 3px 9px;
    border-radius: 6px; margin: 0 3px; background: #fff; border: 1px solid #cbd5e1; color: #334155;
  }

  .ira-wrap {
    max-height: min(420px, 50vh); overflow: auto; border: 1px solid #e5e9f2;
    border-radius: 10px; background: #fff; display: none;
  }
  .ira-wrap.is-on { display: block; }
  .ira-tbl { width: max-content; min-width: 100%; border-collapse: collapse; font-size: 12px; margin: 0; }
  .ira-tbl th {
    position: sticky; top: 0; background: #1e4b8e; color: #fff; font-size: 10px;
    letter-spacing: .04em; text-transform: uppercase; padding: 8px 10px; text-align: left; white-space: nowrap; z-index: 1;
  }
  .ira-tbl th.mapped { background: #2563eb; }
  .ira-tbl .map-badges { min-height: 16px; margin-top: 2px; text-transform: none; letter-spacing: 0; }
  .ira-tbl .map-badges .badge {
    font-size: 9px; font-weight: 600; margin: 0 2px 2px 0; display: inline-block;
    background: #dbeafe; color: #1e40af;
  }
  .ira-tbl td { padding: 8px 10px; border-bottom: 1px solid #eef2f7; vertical-align: top; color: #0f172a; white-space: nowrap; }
  .ira-tbl td.mapped { background: #eff6ff; }
  .ira-tbl .row-num { background: #f1f5f9; color: #94a3b8; font-weight: 600; text-align: center; min-width: 36px; }

  .ira-actions {
    display: flex; gap: 8px; justify-content: flex-end; border-top: 1px solid #c5d0e8;
    padding-top: 10px; margin-top: 10px;
  }
  .ira-btn {
    height: var(--ira-btn-h); display: inline-flex; align-items: center; gap: 6px;
    padding: 0 12px; border-radius: var(--ira-radius); font: 700 12px inherit;
    cursor: pointer; border: 1px solid; text-decoration: none;
  }
  .ira-btn-warn { color: #b45309; border-color: #fcd34d; background: #fffbeb; }
  .ira-btn-warn:hover { background: #fef3c7; color: #92400e; text-decoration: none; }
  .ira-btn-pri {
    color: #fff; border-color: transparent; background: linear-gradient(135deg, #1d4ed8, #2563eb);
  }
  .ira-btn-pri:hover { color: #fff; filter: brightness(1.05); text-decoration: none; }
  .ira-btn-pri:disabled { opacity: .45; cursor: not-allowed; filter: none; }

  .ira-progress {
    display: none; margin-top: 12px; background: #fff; border: 1px solid var(--ira-line);
    border-radius: 12px; padding: 12px 14px;
  }
  .ira-progress.is-on { display: block; }
  .ira-progress .bar {
    height: 10px; background: #e2e8f0; border-radius: 10px; overflow: hidden; margin: 8px 0 6px;
  }
  .ira-progress .bar > span {
    display: block; height: 100%; width: 0%;
    background: linear-gradient(90deg, #1d4ed8, #3b82f6); transition: width .2s;
  }

  .ira-result { margin-top: 12px; display: none; }
  .ira-result.is-on { display: block; }
  .ira-alert {
    border-radius: 10px; padding: 10px 12px; margin-bottom: 12px; font-size: 12.5px; font-weight: 600; background: #fff;
  }
  .ira-alert.ok { border: 1px solid #bbf7d0; color: #166534; }
  .ira-alert.bad { border: 1px solid #fecaca; color: #991b1b; }
  .ira-alert.warn { border: 1px solid #fde68a; color: #92400e; }
  .ira-alert ul { margin: 6px 0 0; padding-left: 18px; font-weight: 500; max-height: 240px; overflow: auto; }

  @media (max-width: 1100px) { .ira-stats { display: none; } }
</style>
@endpush

@section('content')
@php
  $fieldLabels = $fieldLabels ?? [];
  $requiredFields = $requiredFields ?? [];
  $columnMappings = $columnMappings ?? [];
  $headerRowsToSkip = (int) ($headerRowsToSkip ?? 1);
  $mappingConfigured = ! empty($mappingConfigured);
  $importSettingsUrl = $importSettingsUrl ?? null;
  $formAction = $formAction ?? route('riderInvoices.importPaid');
  $backUrl = $backUrl ?? route('rider.payments');
  $sampleUrl = $sampleUrl ?? asset('sample/rider_salary_payment_sample.xlsx');
  $sampleFileName = $sampleFileName ?? 'rider_salary_payment_sample.xlsx';
  $voucherOptions = $voucherOptions ?? collect();
  $selectedVoucher = $selectedVoucher ?? null;
  $isSalaryPayment = $isSalaryPayment ?? true;
  $selectedVoucherName = $selectedVoucher->name ?? 'Salary Payment';
  $selectedVoucherId = (int) ($selectedVoucher->id ?? 0);
  $mappedRequired = 0;
  $totalRequired = 0;
  foreach ($requiredFields as $key => $required) {
      if (! $required) {
          continue;
      }
      $totalRequired++;
      if (! empty($columnMappings[$key])) {
          $mappedRequired++;
      }
  }
@endphp

<div class="module-list salary-import-page" id="salaryImportPage">
  <div class="rl-wrap container-fluid px-3">
    <div class="nb-wave-banner ira-hdr" id="iraHdr">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-import"></i></div>
        <div>
          <h1 class="nb-wave-banner__title">Import Rider Payments</h1>
          <p class="nb-wave-banner__sub">Select a voucher and import it from Excel / CSV</p>
        </div>
      </div>

      <div class="ira-stats">
        <div class="ira-stat is-on">
          <div class="v" id="ira-stat-file">No file</div>
          <div class="l">File</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-rows">0</div>
          <div class="l">Rows in file</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-map">{{ $mappedRequired }}/{{ $totalRequired }}</div>
          <div class="l">Mapped req.</div>
        </div>
        <div class="ira-stat">
          <div class="v">{{ $mappingConfigured ? 'Saved' : 'Defaults' }}</div>
          <div class="l">Mappings</div>
        </div>
        @can('gn_settings')
          @if($importSettingsUrl)
            <a class="ira-stat is-btn" href="{{ $importSettingsUrl }}" title="Configure Mappings" target="_blank">
              <i class="ti ti-settings" style="font-size:13px"></i>
              <div class="l">Mappings</div>
            </a>
          @endif
        @endcan
      </div>

      <a href="{{ $backUrl }}" class="ira-back" title="Back to Payments">
        <i class="ti ti-arrow-left"></i>
      </a>
    </div>

    <div class="ira-card">
      <div class="ira-steps" id="ira-steps">
        <div class="ira-step is-on" data-s="1"><b>1</b>Upload file</div>
        <div class="ira-step" data-s="2"><b>2</b>Preview</div>
        <div class="ira-step" data-s="3"><b>3</b>Start import</div>
      </div>

      <div class="ira-alert {{ $mappingConfigured ? 'ok' : 'warn' }}" id="iraMappingBanner">
        @if($mappingConfigured)
          Column mappings are loaded from Import Mappings settings.
        @else
          Using built-in default column mappings. Save custom mappings in settings for your sheet layout.
        @endif
        @can('gn_settings')
          @if($importSettingsUrl)
            <a href="{{ $importSettingsUrl }}" target="_blank" style="margin-left:8px;">Configure mappings</a>
          @endif
        @endcan
      </div>

      <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="paidVoucherImportForm">
        @csrf

        <div class="ira-ctl-row">
          <div class="ira-field">
            <label class="ira-lbl" for="salary-voucher-select"><i class="ti ti-receipt"></i>Voucher</label>
            <select name="voucher_type_id" id="salary-voucher-select" class="ira-voucher-select" required>
              @foreach($voucherOptions as $voucher)
                <option value="{{ $voucher->id }}" @selected((int) $voucher->id === $selectedVoucherId)>{{ $voucher->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="ira-info">
            <i class="ti ti-info-circle"></i>
            <span class="ira-info-txt">
              @if($isSalaryPayment)
                Each row creates a salary payment against the invoice number. Amount cannot exceed outstanding balance.
              @else
                Each row creates a {{ $selectedVoucherName }} for the rider. Rows for other voucher types are skipped.
              @endif
              Columns come from the saved mapping for this voucher (skip {{ $headerRowsToSkip }} header row{{ $headerRowsToSkip === 1 ? '' : 's' }}).
            </span>
            <span class="ira-info-links">
              <a href="{{ $sampleUrl }}" download="{{ $sampleFileName }}">
                <i class="ti ti-download"></i> Download sample file
              </a>
              <a href="javascript:void(0);" id="ira-mapping-help">
                <i class="ti ti-help-circle"></i> How does column mapping work?
              </a>
            </span>
          </div>
        </div>

        <div class="ira-pv" id="salary-pv-card">
          <div class="ira-pv-hd">
            <h5>File Preview</h5>
            <div class="ira-vbar" id="salary-pv-vbar">
              <span class="p hint">Select a file to preview</span>
            </div>
            <button type="button" class="ira-btn-o" id="salary-pv-choose-btn">
              <i class="ti ti-upload"></i> Select File
            </button>
          </div>

          <input
            type="file"
            name="file"
            id="salary-pv-file"
            class="d-none"
            accept=".csv,.xlsx,.xls,.xlsm,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
            required>

          <div class="ira-dz" id="salary-pv-empty">
            <div class="ira-dz-ic"><i class="ti ti-cloud-upload"></i></div>
            <div class="ira-dz-t">Drag &amp; drop your file here, or click to browse</div>
            <div class="ira-dz-s">Column mappings load from Import Mappings settings · matches sample template</div>
            <a href="{{ $sampleUrl }}" class="ira-sample-link" id="salary-sample-link" download="{{ $sampleFileName }}">
              <i class="ti ti-download"></i> Download sample file
            </a>
            <div class="ira-chips"><span>.XLSX</span><span>.XLS</span><span>.CSV</span></div>
          </div>

          <div class="ira-wrap" id="salary-pv-grid-wrap">
            <table class="ira-tbl" id="salary-pv-table"></table>
          </div>
        </div>

        <div class="ira-actions">
          <a href="{{ $backUrl }}" class="ira-btn ira-btn-warn">
            <i class="ti ti-arrow-left"></i> Back to Payments
          </a>
          <button type="submit" class="ira-btn ira-btn-pri" id="importBtn" disabled>
            <i class="ti ti-upload"></i> Import {{ $selectedVoucherName }}
          </button>
        </div>

        <div class="ira-progress" id="importProgressWrap">
          <div class="d-flex justify-content-between align-items-center">
            <strong id="importProgressLabel">Uploading file...</strong>
            <span id="importProgressPct">0%</span>
          </div>
          <div class="bar"><span id="importProgressBar"></span></div>
          <small class="text-muted" id="importProgressHint">Please keep this page open until import finishes.</small>
        </div>

        <div class="ira-result" id="importResult"></div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script src="{{ asset('assets/vendor/libs/xlsx/xlsx.full.min.js') }}"></script>
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
  var fieldLabels = @json($fieldLabels);
  var requiredFields = @json($requiredFields);
  var columnMappings = @json($columnMappings);
  var headerRowsToSkip = @json($headerRowsToSkip);
  var selectedVoucherName = @json($selectedVoucherName);
  var importPageUrl = @json(route('riderInvoices.importPaid'));
  var backUrl = @json($backUrl);
  var PREVIEW_ROWS = 20;
  var MAX_COLS = 60;

  var form = document.getElementById('paidVoucherImportForm');
  var fileInput = document.getElementById('salary-pv-file');
  var chooseBtn = document.getElementById('salary-pv-choose-btn');
  var empty = document.getElementById('salary-pv-empty');
  var gridWrap = document.getElementById('salary-pv-grid-wrap');
  var table = document.getElementById('salary-pv-table');
  var vbar = document.getElementById('salary-pv-vbar');
  var importBtn = document.getElementById('importBtn');
  var steps = Array.from(document.querySelectorAll('#ira-steps .ira-step'));
  var processTimer = null;
  var previewActive = false;

  function escapeHtml(text) {
    return String(text == null ? '' : text)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function truncate(text, len) {
    text = String(text == null ? '' : text);
    return text.length > len ? text.slice(0, len) + '…' : text;
  }
  function colLetter(n) {
    var s = '';
    while (n > 0) {
      var m = (n - 1) % 26;
      s = String.fromCharCode(65 + m) + s;
      n = Math.floor((n - 1) / 26);
    }
    return s;
  }
  function setSteps(n) {
    steps.forEach(function (el) {
      var s = Number(el.getAttribute('data-s') || 0);
      el.classList.toggle('is-on', s === n);
      el.classList.toggle('is-done', s < n);
    });
  }
  function indexToField() {
    var map = {};
    Object.keys(columnMappings || {}).forEach(function (field) {
      var idx = parseInt(columnMappings[field], 10);
      if (!isNaN(idx) && idx > 0) {
        map[idx] = field;
      }
    });
    return map;
  }
  function requiredMappedCount() {
    var n = 0;
    Object.keys(requiredFields || {}).forEach(function (key) {
      if (requiredFields[key] && columnMappings[key]) n++;
    });
    return n;
  }
  function totalRequiredCount() {
    var n = 0;
    Object.keys(requiredFields || {}).forEach(function (key) {
      if (requiredFields[key]) n++;
    });
    return n;
  }
  function setProgress(pct, label) {
    pct = Math.max(0, Math.min(100, Math.round(pct)));
    var bar = document.getElementById('importProgressBar');
    if (bar) bar.style.width = pct + '%';
    var pctEl = document.getElementById('importProgressPct');
    if (pctEl) pctEl.textContent = pct + '%';
    if (label) {
      var labelEl = document.getElementById('importProgressLabel');
      if (labelEl) labelEl.textContent = label;
    }
  }
  function startProcessingAnimation() {
    var pct = 55;
    setProgress(pct, 'Importing ' + selectedVoucherName + '...');
    clearInterval(processTimer);
    processTimer = setInterval(function () {
      if (pct >= 92) return;
      pct += Math.max(0.4, (92 - pct) * 0.04);
      setProgress(pct, 'Importing ' + selectedVoucherName + '...');
    }, 400);
  }
  function stopProgress(success, detailMessage) {
    clearInterval(processTimer);
    processTimer = null;
    setProgress(100, success ? 'Import complete' : 'Import failed');
    var bar = document.getElementById('importProgressBar');
    if (bar) {
      bar.style.background = success
        ? 'linear-gradient(90deg, #15803d, #22c55e)'
        : 'linear-gradient(90deg, #b91c1c, #ef4444)';
    }
    if (detailMessage) {
      var hint = document.getElementById('importProgressHint');
      if (hint) hint.textContent = detailMessage;
    }
  }
  function resetProgressUi() {
    clearInterval(processTimer);
    processTimer = null;
    document.getElementById('importProgressWrap').classList.remove('is-on');
    var bar = document.getElementById('importProgressBar');
    if (bar) bar.style.background = 'linear-gradient(90deg, #1d4ed8, #3b82f6)';
    setProgress(0, 'Uploading file...');
    document.getElementById('importProgressHint').textContent = 'Please keep this page open until import finishes.';
  }
  function renderPreview(rows, colCount) {
    var byCol = indexToField();
    var html = '<thead><tr><th class="row-num">#</th>';
    for (var c = 1; c <= colCount; c++) {
      var field = byCol[c];
      var mapped = !!field;
      html += '<th class="' + (mapped ? 'mapped' : '') + '" data-col="' + c + '">';
      html += '<div>' + colLetter(c) + '</div>';
      html += '<div class="map-badges">';
      if (mapped) {
        html += '<span class="badge">' + escapeHtml(fieldLabels[field] || field) + '</span>';
      }
      html += '</div></th>';
    }
    html += '</tr></thead><tbody>';
    rows.forEach(function (row, idx) {
      html += '<tr><td class="row-num">' + (idx + 1) + '</td>';
      for (var c = 1; c <= colCount; c++) {
        html += '<td class="' + (byCol[c] ? 'mapped' : '') + '">' + escapeHtml(truncate(row[c - 1], 40)) + '</td>';
      }
      html += '</tr>';
    });
    html += '</tbody>';
    table.innerHTML = html;
  }
  function showPreview(fileName, rows, colCount, dataRowCount) {
    previewActive = true;
    empty.style.display = 'none';
    gridWrap.classList.add('is-on');
    renderPreview(rows, colCount);
    document.getElementById('ira-stat-file').textContent = fileName.length > 18 ? fileName.slice(0, 16) + '…' : fileName;
    document.getElementById('ira-stat-rows').textContent = String(dataRowCount);
    document.getElementById('ira-stat-map').textContent = requiredMappedCount() + '/' + totalRequiredCount();
    vbar.innerHTML =
      '<span class="p tot">' + dataRowCount + ' data rows</span>' +
      '<span class="p ok">' + requiredMappedCount() + ' of ' + totalRequiredCount() + ' required mapped</span>' +
      '<span class="p hint">skip ' + headerRowsToSkip + ' header</span>';
    var canImport = requiredMappedCount() === totalRequiredCount() && dataRowCount > 0;
    importBtn.disabled = !canImport;
    setSteps(canImport ? 3 : 2);
  }
  function resetPreview() {
    previewActive = false;
    empty.style.display = '';
    gridWrap.classList.remove('is-on');
    table.innerHTML = '';
    importBtn.disabled = true;
    document.getElementById('ira-stat-file').textContent = 'No file';
    document.getElementById('ira-stat-rows').textContent = '0';
    vbar.innerHTML = '<span class="p hint">Select a file to preview</span>';
    setSteps(1);
  }
  function readFile(file) {
    if (!file) {
      resetPreview();
      return;
    }
    var reader = new FileReader();
    reader.onload = function (e) {
      try {
        var data = new Uint8Array(e.target.result);
        var workbook = XLSX.read(data, { type: 'array' });
        var sheet = workbook.Sheets[workbook.SheetNames[0]];
        var rows = XLSX.utils.sheet_to_json(sheet, { header: 1, raw: false, defval: '' });
        if (!rows.length) {
          resetPreview();
          return;
        }
        var colCount = 0;
        rows.forEach(function (row) {
          colCount = Math.max(colCount, Array.isArray(row) ? row.length : 0);
        });
        colCount = Math.min(Math.max(colCount, 1), MAX_COLS);
        var dataRows = rows.slice(headerRowsToSkip);
        var previewRows = dataRows.slice(0, PREVIEW_ROWS).map(function (row) {
          var out = [];
          for (var c = 0; c < colCount; c++) out.push(row[c] != null ? row[c] : '');
          return out;
        });
        showPreview(file.name, previewRows, colCount, dataRows.length);
      } catch (err) {
        resetPreview();
        if (window.Swal) {
          Swal.fire({ icon: 'error', title: 'Could not read file', text: 'Please choose a valid .xlsx or .csv file.' });
        }
      }
    };
    reader.readAsArrayBuffer(file);
  }

  var voucherSelect = document.getElementById('salary-voucher-select');
  if (voucherSelect) {
    voucherSelect.addEventListener('change', function () {
      var next = importPageUrl + (importPageUrl.indexOf('?') >= 0 ? '&' : '?') + 'voucher_type_id=' + encodeURIComponent(voucherSelect.value);
      window.location.href = next;
    });
  }

  chooseBtn.addEventListener('click', function () { fileInput.click(); });
  empty.addEventListener('click', function (e) {
    if (e.target.closest('#salary-sample-link')) return;
    fileInput.click();
  });
  var sampleLink = document.getElementById('salary-sample-link');
  if (sampleLink) {
    sampleLink.addEventListener('click', function (e) { e.stopPropagation(); });
  }
  empty.addEventListener('dragover', function (e) {
    e.preventDefault();
    empty.classList.add('is-drag');
  });
  empty.addEventListener('dragleave', function () { empty.classList.remove('is-drag'); });
  empty.addEventListener('drop', function (e) {
    e.preventDefault();
    empty.classList.remove('is-drag');
    var file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (!file) return;
    var dt = new DataTransfer();
    dt.items.add(file);
    fileInput.files = dt.files;
    readFile(file);
  });
  fileInput.addEventListener('change', function () {
    readFile(fileInput.files && fileInput.files[0]);
  });

  document.getElementById('ira-mapping-help').addEventListener('click', function () {
    var lines = Object.keys(fieldLabels).map(function (key) {
      var col = columnMappings[key];
      var req = requiredFields[key] ? 'required' : 'optional';
      return fieldLabels[key] + ' → ' + (col ? ('column ' + colLetter(parseInt(col, 10))) : 'not mapped') + ' (' + req + ')';
    }).join('\n');
    var text = 'Column mappings are configured in Import Mappings settings and auto-loaded here.\n\n'
      + 'Header rows skipped: ' + headerRowsToSkip + '\n\n'
      + lines;
    if (window.Swal) {
      Swal.fire({
        icon: 'info',
        title: 'How does column mapping work?',
        html: '<pre style="text-align:left;white-space:pre-wrap;font-size:12px;margin:0;">' + escapeHtml(text) + '</pre>',
        width: 560,
        confirmButtonText: 'OK'
      });
    } else {
      alert(text);
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!previewActive || importBtn.disabled) return;

    var formData = new FormData(form);
    importBtn.disabled = true;
    var result = document.getElementById('importResult');
    result.classList.remove('is-on');
    result.innerHTML = '';
    resetProgressUi();
    document.getElementById('importProgressWrap').classList.add('is-on');
    setProgress(0, 'Uploading file...');

    $.ajax({
      url: form.getAttribute('action'),
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      xhr: function () {
        var xhr = $.ajaxSettings.xhr();
        if (xhr.upload) {
          xhr.upload.addEventListener('progress', function (event) {
            if (!event.lengthComputable) return;
            setProgress((event.loaded / event.total) * 50, 'Uploading file...');
            if (event.loaded >= event.total) startProcessingAnimation();
          }, false);
        }
        return xhr;
      },
      beforeSend: function () {
        setTimeout(function () { if (!processTimer) startProcessingAnimation(); }, 800);
      },
      success: function (response) {
        var imported = parseInt((response && response.imported_count) || 0, 10) || 0;
        var skipped = parseInt((response && response.skipped_count) || 0, 10) || 0;
        var skippedLog = [];
        if (response && response.skipped_log) {
          skippedLog = Array.isArray(response.skipped_log) ? response.skipped_log : Object.values(response.skipped_log);
        }
        var countLabel = imported + ' imported';
        if (skipped > 0) countLabel += ', ' + skipped + ' failed';
        stopProgress(true, countLabel);

        var message = (response && response.message) ? response.message : ('Import finished. Successfully imported: ' + imported + '.');
        var html = '<div class="ira-alert ok">' + escapeHtml(message) + '</div>';
        if (skippedLog.length || skipped > 0) {
          html += '<div class="ira-alert warn"><strong>Failed records (' + (skippedLog.length || skipped) + '):</strong>';
          if (skippedLog.length) {
            html += '<ul>';
            skippedLog.forEach(function (line) {
              html += '<li>' + escapeHtml(line) + '</li>';
            });
            html += '</ul>';
          }
          html += '</div>';
        }

        document.getElementById('importProgressWrap').classList.remove('is-on');
        result.innerHTML = html;
        result.classList.add('is-on');
        importBtn.disabled = false;

        if (skipped === 0 && !skippedLog.length) {
          setTimeout(function () { window.location.href = backUrl; }, 1500);
        }
      },
      error: function (xhr) {
        stopProgress(false, 'Import failed');
        var message = (xhr.responseJSON && xhr.responseJSON.message) || 'Import failed';
        if (xhr.responseJSON && xhr.responseJSON.errors) {
          var firstKey = Object.keys(xhr.responseJSON.errors)[0];
          message = xhr.responseJSON.errors[firstKey][0] || message;
        }
        document.getElementById('importProgressWrap').classList.remove('is-on');
        result.innerHTML = '<div class="ira-alert bad">' + escapeHtml(message) + '</div>';
        result.classList.add('is-on');
        importBtn.disabled = false;
      }
    });
  });
})();
</script>
@endsection
