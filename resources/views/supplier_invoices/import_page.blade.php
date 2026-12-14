@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Import Supplier Invoices')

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

  /* Ledger / module-list soft canvas */
  .si-import-page.module-list {
    min-height: calc(100vh - 120px);
    background-color: #dde4f4 !important;
    padding: 0 0 32px;
  }
  .si-import-page .rl-wrap {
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
    display: flex; flex-direction: column; justify-content: center; color: #fff;
  }
  .ira-stat .v { font-size: 12.5px; font-weight: 800; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .ira-stat .l { font-size: 8.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; opacity: .9; }
  .ira-stat.is-on { border: 1.5px solid #fff; background: rgba(255,255,255,.16); }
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
  .ira-info {
    height: var(--ira-ctl-h); display: flex; align-items: center; gap: 6px; padding: 0 5px 0 12px;
    border-radius: var(--ira-radius); border: 1px solid #bfdbfe; background: #eff6ff;
    color: #1e40af; font-size: 12px; white-space: nowrap; flex: 1 1 auto; min-width: 0; overflow: hidden;
  }
  .ira-info-txt { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
  .ira-info a {
    background: var(--ira-blue-600); color: #fff; border-radius: 7px; padding: 4px 10px;
    font-size: 11px; font-weight: 600; text-decoration: none; margin-left: 4px; flex: 0 0 auto;
  }
  .ira-info a:hover { color: #fff; filter: brightness(1.05); }

  /* Same File Preview block as rider activities import */
  .ira-pv {
    border: 1px solid #e5e9f2;
    border-radius: 14px;
    padding: 12px 14px;
    background: #fff;
    margin-bottom: 12px;
  }
  .ira-pv-hd {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;
    flex-wrap: wrap;
  }
  .ira-pv-hd h5 {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: #0f172a;
  }
  .ira-vbar {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-right: auto;
    font-size: 12px;
    font-weight: 600;
    flex-wrap: wrap;
  }
  .ira-vbar .p { padding: 4px 10px; border-radius: 20px; }
  .ira-vbar .tot { background: #eff6ff; color: #1e40af; }
  .ira-vbar .ok { background: #dcfce7; color: #166534; }
  .ira-vbar .bad { background: #fee2e2; color: #b91c1c; }
  .ira-btn-o {
    height: 30px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 12px;
    border-radius: 10px;
    border: 1px solid #2563eb;
    background: #fff;
    color: #2563eb;
    font: 600 12px inherit;
    cursor: pointer;
  }
  .ira-btn-o:hover { background: #eff6ff; }
  .ira-dz {
    border: 2px dashed #93c5fd;
    background: linear-gradient(180deg, #f8fbff, #eff6ff);
    border-radius: 14px;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    color: #475569;
    transition: .2s;
    padding: 20px;
  }
  .ira-dz:hover,
  .ira-dz.is-drag {
    border-color: #2563eb;
    background: #dbeafe;
  }
  .ira-dz.is-hidden { display: none; }
  .ira-dz-ic {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    background: #2563eb;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    box-shadow: 0 8px 18px rgba(37, 99, 235, .3);
  }
  .ira-dz-t { font-size: 15px; font-weight: 700; color: #0f172a; }
  .ira-dz-s { font-size: 12px; color: #64748b; text-align: center; }
  .ira-chips span {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 6px;
    margin: 0 3px;
    background: #fff;
    border: 1px solid #cbd5e1;
    color: #334155;
  }

  .ira-wrap {
    max-height: min(420px, 50vh);
    overflow: auto;
    border: 1px solid #e5e9f2;
    border-radius: 10px;
    background: #fff;
    display: none;
  }
  .ira-wrap.is-on { display: block; }
  .ira-tbl { width: 100%; border-collapse: collapse; font-size: 12px; margin: 0; }
  .ira-tbl th {
    position: sticky; top: 0; background: #1e4b8e; color: #fff; font-size: 10px;
    letter-spacing: .04em; text-transform: uppercase; padding: 8px 10px; text-align: left; white-space: nowrap; z-index: 1;
  }
  .ira-tbl td { padding: 8px 10px; border-bottom: 1px solid #eef2f7; vertical-align: top; color: #0f172a; }
  .ira-tbl tr.is-bad td { background: #fff5f5; }
  .ira-tbl .err { color: #b91c1c; font-size: 11px; font-weight: 600; }
  .ira-tbl .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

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

  .ira-alert {
    border-radius: 10px; padding: 10px 12px; margin-bottom: 12px; font-size: 12.5px; font-weight: 600; background: #fff;
  }
  .ira-alert.ok { border: 1px solid #bbf7d0; color: #166534; }
  .ira-alert.bad { border: 1px solid #fecaca; color: #991b1b; }
  .ira-alert ul { margin: 6px 0 0; padding-left: 18px; font-weight: 500; }

  @media (max-width: 1100px) { .ira-stats { display: none; } }
</style>
@endpush

@section('content')
@php
  $summary = $summary ?? session('si_import_summary');
  $sampleUrl = $sampleUrl ?? asset('sample/supplier_invoice_sample_new.xlsx');
  $backUrl = $backUrl ?? route('supplier_invoices.index');
  $formAction = $formAction ?? route('supplier_invoices.import');
  $previewUrl = $previewUrl ?? route('supplier_invoices.import.preview');
  $hasSummaryErrors = is_array($summary) && ! empty($summary['errors']);
@endphp

<div class="module-list si-import-page" id="siImportPage">
  <div class="rl-wrap container-fluid px-3">
    <div class="nb-wave-banner ira-hdr" id="iraHdr">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-import"></i></div>
        <div>
          <h1 class="nb-wave-banner__title">Import Supplier Invoices</h1>
          <p class="nb-wave-banner__sub">Bulk import multi-line supplier invoices · Excel / CSV</p>
        </div>
      </div>

      <div class="ira-stats">
        <div class="ira-stat is-on">
          <div class="v" id="ira-stat-file">No file</div>
          <div class="l">File</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-lines">0</div>
          <div class="l">Lines</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-inv">0</div>
          <div class="l">Invoices</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-ok">0</div>
          <div class="l">Ready</div>
        </div>
        <div class="ira-stat">
          <div class="v" id="ira-stat-err">0</div>
          <div class="l">Errors</div>
        </div>
      </div>

      <a href="{{ $backUrl }}" class="ira-back" title="Back to invoices">
        <i class="ti ti-arrow-left"></i>
      </a>
    </div>

    <div class="ira-card">
      <div class="ira-steps" id="ira-steps">
        <div class="ira-step is-on" data-s="1"><b>1</b>Upload file</div>
        <div class="ira-step" data-s="2"><b>2</b>Preview &amp; validate</div>
        <div class="ira-step" data-s="3"><b>3</b>Start import</div>
      </div>

      @if(session('error'))
        <div class="ira-alert bad">{{ session('error') }}</div>
      @endif

      @if(is_array($summary))
        <div class="ira-alert {{ ($summary['created'] ?? 0) > 0 && ($summary['skipped'] ?? 0) === 0 ? 'ok' : 'bad' }}" id="iraSummary">
          Last run: {{ (int) ($summary['created'] ?? 0) }} created
          @if(($summary['skipped'] ?? 0) > 0)
            · {{ (int) $summary['skipped'] }} skipped
          @endif
          @if(!empty($summary['filename']))
            · {{ $summary['filename'] }}
          @endif
          @if($hasSummaryErrors)
            <ul>
              @foreach(array_slice($summary['errors'], 0, 8) as $err)
                <li>{{ $err }}</li>
              @endforeach
              @if(count($summary['errors']) > 8)
                <li>…and {{ count($summary['errors']) - 8 }} more</li>
              @endif
            </ul>
          @endif
        </div>
      @endif

      <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="si-import-form">
        @csrf

        <div class="ira-ctl-row">
          <div class="ira-info">
            <i class="ti ti-info-circle"></i>
            <span class="ira-info-txt">Same fields as Create Invoice. Same Invoice_Key = one invoice with multiple item rows. Match Supplier, Garage, and Item by name.</span>
            <a href="{{ $sampleUrl }}" download>
              <i class="ti ti-download"></i> Download sample file
            </a>
          </div>
        </div>

        <div class="ira-pv" id="si-pv-card">
          <div class="ira-pv-hd">
            <h5>File Preview</h5>
            <div class="ira-vbar" id="si-pv-vbar"></div>
            <button type="button" class="ira-btn-o" id="si-pv-choose-btn">
              <i class="ti ti-upload"></i> Select File
            </button>
          </div>

          <input
            type="file"
            name="file"
            id="si-pv-file"
            class="d-none"
            accept=".csv,.xlsx,.xls,.xlsm,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
            required>

          <div class="ira-dz" id="si-pv-empty">
            <div class="ira-dz-ic"><i class="ti ti-cloud-upload"></i></div>
            <div class="ira-dz-t">Drag &amp; drop your file here, or click to browse</div>
            <div class="ira-dz-s">Supplier · Invoice Date · Billing Month · Garage · Description · Item · Qty · Rate · VAT %</div>
            <div class="ira-chips"><span>.XLSX</span><span>.XLS</span><span>.CSV</span></div>
          </div>

          <div class="ira-wrap" id="si-pv-grid-wrap">
            <table class="ira-tbl">
              <thead>
                <tr>
                  <th>Key</th>
                  <th>Supplier</th>
                  <th>Date</th>
                  <th>Month</th>
                  <th>Garage</th>
                  <th>Description</th>
                  <th>Item</th>
                  <th class="num">Qty</th>
                  <th class="num">Rate</th>
                  <th class="num">VAT%</th>
                  <th class="num">Total</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="si-pv-tb"></tbody>
            </table>
          </div>
        </div>

        <div class="ira-actions">
          @if($hasSummaryErrors)
          <a href="#iraSummary" class="ira-btn ira-btn-warn">
            <i class="ti ti-alert-triangle"></i> Last Import Errors
          </a>
          @else
          <button type="button" class="ira-btn ira-btn-warn" id="siLastErrBtn" disabled title="No previous import errors">
            <i class="ti ti-alert-triangle"></i> Last Import Errors
          </button>
          @endif
          <button type="submit" class="ira-btn ira-btn-pri" id="iraStart" disabled>
            <i class="ti ti-upload"></i> Start Import
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@push('third_party_scripts')
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script>
(function () {
  var previewUrl = @json($previewUrl);
  var invoicesUrl = @json($backUrl);
  var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  var form = document.getElementById('si-import-form');
  var fileInput = document.getElementById('si-pv-file');
  var chooseBtn = document.getElementById('si-pv-choose-btn');
  var empty = document.getElementById('si-pv-empty');
  var gridWrap = document.getElementById('si-pv-grid-wrap');
  var tb = document.getElementById('si-pv-tb');
  var vbar = document.getElementById('si-pv-vbar');
  var startBtn = document.getElementById('iraStart');
  var steps = Array.from(document.querySelectorAll('#ira-steps .ira-step'));
  var canImport = false;
  var startBtnHtml = '<i class="ti ti-upload"></i> Start Import';

  function money(n) {
    return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function setSteps(n) {
    steps.forEach(function (el) {
      var s = Number(el.getAttribute('data-s') || 0);
      el.classList.toggle('is-on', s === n);
      el.classList.toggle('is-done', s < n);
    });
  }
  function popupError(title, lines) {
    var list = Array.isArray(lines) ? lines.filter(Boolean) : [];
    var htmlList = list.slice(0, 12).map(function (e) {
      return '<li style="text-align:left;margin:2px 0;">' + escapeHtml(e) + '</li>';
    }).join('');
    if (list.length > 12) {
      htmlList += '<li style="text-align:left;">…and ' + (list.length - 12) + ' more</li>';
    }
    var html = '<div style="text-align:left;font-size:13px;">'
      + '<p style="margin:0 0 8px;font-weight:600;">No invoices will be uploaded until every error is fixed.</p>'
      + (htmlList ? '<ul style="margin:0;padding-left:18px;max-height:240px;overflow:auto;">' + htmlList + '</ul>' : '')
      + '</div>';
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        icon: 'error',
        title: title || 'Import blocked',
        html: html,
        confirmButtonText: 'OK',
        confirmButtonColor: '#dc2626',
        width: 560
      });
      return;
    }
    alert((title || 'Import blocked') + '\n\n' + (list.length ? list.join('\n') : 'Fix preview errors first.'));
  }
  function setStats(data) {
    var c = (data && data.counts) || {};
    var name = (data && data.filename) || 'No file';
    document.getElementById('ira-stat-file').textContent = name.length > 18 ? name.slice(0, 16) + '…' : name;
    document.getElementById('ira-stat-lines').textContent = String(c.lines || 0);
    document.getElementById('ira-stat-inv').textContent = String(c.invoices || 0);
    document.getElementById('ira-stat-ok').textContent = String(c.ok || 0);
    document.getElementById('ira-stat-err').textContent = String(c.err || 0);
    if (vbar) {
      vbar.innerHTML =
        '<span class="p tot">' + (c.lines || 0) + ' lines</span>' +
        '<span class="p ok">' + (c.ok || 0) + ' ready</span>' +
        '<span class="p bad">' + (c.err || 0) + ' errors</span>';
    }
  }
  function renderRows(rows) {
    tb.innerHTML = '';
    (rows || []).forEach(function (r) {
      var tr = document.createElement('tr');
      if (!r.ok) tr.className = 'is-bad';
      var errs = r.errors ? Object.values(r.errors) : [];
      tr.innerHTML =
        '<td><b>' + escapeHtml(r.key || '') + '</b></td>' +
        '<td>' + escapeHtml(r.supplier_name || r.supplier || '') + '</td>' +
        '<td>' + escapeHtml(r.date || '') + '</td>' +
        '<td>' + escapeHtml(r.month || '') + '</td>' +
        '<td>' + escapeHtml(r.garage_name || r.garage || '') + '</td>' +
        '<td>' + escapeHtml(r.description || '') + '</td>' +
        '<td>' + escapeHtml(r.item_name || r.item || '') + '</td>' +
        '<td class="num">' + money(r.qty) + '</td>' +
        '<td class="num">' + money(r.rate) + '</td>' +
        '<td class="num">' + money(r.vat) + '</td>' +
        '<td class="num">' + money(r.line_total) + '</td>' +
        '<td>' + (r.ok
          ? '<span style="color:#15803d;font-weight:700">Ready</span>'
          : '<span class="err">' + escapeHtml(errs.join('; ') || 'Error') + '</span>') +
        '</td>';
      tb.appendChild(tr);
    });
  }
  function previewFile(file) {
    if (!file) return;
    setSteps(2);
    startBtn.disabled = true;
    startBtn.innerHTML = '<i class="ti ti-loader"></i> Validating…';
    canImport = false;
    var fd = new FormData();
    fd.append('file', file);
    fetch(previewUrl, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: fd
    })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok || !res.j.success) throw new Error((res.j && res.j.message) || 'Preview failed');
        setStats(res.j);
        renderRows(res.j.rows || []);
        empty.classList.add('is-hidden');
        gridWrap.classList.add('is-on');

        var errCount = Number(res.j.counts && res.j.counts.err || 0);
        var blocking = Array.isArray(res.j.blocking_errors) ? res.j.blocking_errors : [];
        canImport = !!res.j.can_import && errCount === 0 && blocking.length === 0;
        startBtn.disabled = !canImport;
        startBtn.innerHTML = startBtnHtml;
        setSteps(canImport ? 3 : 2);

        if (!canImport) {
          popupError(
            errCount > 0 || blocking.length
              ? 'Import blocked — fix errors first'
              : 'Nothing to import',
            blocking.length
              ? blocking
              : ['File has validation errors or no ready supplier invoices.']
          );
        }
      })
      .catch(function (err) {
        empty.classList.remove('is-hidden');
        gridWrap.classList.remove('is-on');
        tb.innerHTML = '';
        setStats({ filename: file.name, counts: { lines: 0, invoices: 0, ok: 0, err: 0 } });
        startBtn.disabled = true;
        startBtn.innerHTML = startBtnHtml;
        canImport = false;
        popupError('Preview failed', [err.message || 'Could not preview file']);
        setSteps(1);
      });
  }

  function openPicker() {
    if (fileInput) fileInput.click();
  }
  if (chooseBtn) chooseBtn.addEventListener('click', openPicker);
  if (empty) empty.addEventListener('click', openPicker);
  if (fileInput) {
    fileInput.addEventListener('change', function () {
      var f = fileInput.files && fileInput.files[0];
      if (f) previewFile(f);
    });
  }
  if (empty) {
    ['dragenter', 'dragover'].forEach(function (ev) {
      empty.addEventListener(ev, function (e) { e.preventDefault(); empty.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      empty.addEventListener(ev, function (e) { e.preventDefault(); empty.classList.remove('is-drag'); });
    });
    empty.addEventListener('drop', function (e) {
      var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (!f || !fileInput) return;
      var dt = new DataTransfer();
      dt.items.add(f);
      fileInput.files = dt.files;
      previewFile(f);
    });
  }

  function runImport() {
    if (!form || !fileInput || !fileInput.files || !fileInput.files.length) {
      popupError('File required', ['Please select a file to upload.']);
      return;
    }
    startBtn.disabled = true;
    startBtn.innerHTML = '<i class="ti ti-loader"></i> Importing…';

    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: 'Importing…',
        html: 'Please wait while supplier invoices are created.'
          + '<div style="height:10px;background:#e2e8f0;border-radius:10px;overflow:hidden;margin:14px 0 6px"><div id="jv-import-prog" style="height:100%;width:18%;background:linear-gradient(90deg,#1d4ed8,#3b82f6);transition:width .2s"></div></div>'
          + '<div id="jv-import-prog-t" style="font-size:12px;color:#64748b">Working…</div>',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: function () {
          var w = 18;
          var bar = document.getElementById('jv-import-prog');
          var label = document.getElementById('jv-import-prog-t');
          var timer = setInterval(function () {
            w = Math.min(92, w + Math.max(1, Math.round((92 - w) / 8)));
            if (bar) bar.style.width = w + '%';
            if (label) label.textContent = w + '%';
          }, 180);
          Swal.getPopup().dataset.progTimer = String(timer);
        },
        willClose: function () {
          var timer = Swal.getPopup() && Swal.getPopup().dataset.progTimer;
          if (timer) clearInterval(Number(timer));
        }
      });
    }

    var fd = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      body: fd,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf
      },
      credentials: 'same-origin'
    })
      .then(function (response) {
        return response.json().then(function (data) {
          return { ok: response.ok, data: data || {} };
        }).catch(function () {
          return { ok: response.ok, data: {} };
        });
      })
      .then(function (res) {
        var data = res.data || {};
        if (!res.ok || data.success === false) {
          var msg = data.message || 'Import failed.';
          var errs = (data.summary && Array.isArray(data.summary.errors)) ? data.summary.errors : [];
          throw { message: msg, errors: errs, summary: data.summary || null };
        }
        return data;
      })
      .then(function (data) {
        var summary = data.summary || {};
        var created = Number(summary.created || 0);
        var skipped = Number(summary.skipped || 0);
        var goUrl = data.redirect || invoicesUrl;
        var html = '<div style="display:flex;gap:8px;margin-top:4px">'
          + '<div style="flex:1;border-radius:12px;padding:10px;text-align:center;font-weight:700;font-size:11px;text-transform:uppercase;background:#dcfce7;color:#166534"><b style="display:block;font-size:22px">' + created + '</b>Created</div>'
          + '<div style="flex:1;border-radius:12px;padding:10px;text-align:center;font-weight:700;font-size:11px;text-transform:uppercase;background:#fee2e2;color:#b91c1c"><b style="display:block;font-size:22px">' + skipped + '</b>Skipped</div>'
          + '</div>';

        if (window.Swal && typeof window.Swal.fire === 'function') {
          window.Swal.fire({
            icon: 'success',
            title: 'Import finished',
            html: '<p style="margin:0 0 10px">' + escapeHtml(data.message || 'Import completed successfully.') + '</p>' + html,
            width: 520,
            confirmButtonText: 'View Invoices',
            confirmButtonColor: '#2563eb'
          }).then(function () {
            window.location.href = goUrl;
          });
        } else {
          window.location.href = goUrl;
        }
      })
      .catch(function (err) {
        var lines = Array.isArray(err.errors) ? err.errors : [];
        if (window.Swal && typeof window.Swal.fire === 'function') {
          var list = lines.slice(0, 12).map(function (e) {
            return '<li style="text-align:left;margin:2px 0;">' + escapeHtml(e) + '</li>';
          }).join('');
          if (lines.length > 12) {
            list += '<li style="text-align:left;">…and ' + (lines.length - 12) + ' more</li>';
          }
          window.Swal.fire({
            icon: 'error',
            title: 'Import failed',
            html: '<p style="margin:0 0 8px;text-align:left;">' + escapeHtml(err.message || 'Import failed.') + '</p>'
              + (list ? '<ul style="margin:0;padding-left:18px;max-height:220px;overflow:auto;">' + list + '</ul>' : ''),
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc2626',
            width: 560
          });
        } else {
          popupError('Import failed', [err.message || 'Import failed.'].concat(lines));
        }
        startBtn.disabled = !canImport;
        startBtn.innerHTML = startBtnHtml;
      });
  }

  form?.addEventListener('submit', function (e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    if (!canImport) {
      popupError('Import blocked', [
        'Supplier, garage, item codes and all other preview errors must be fixed before upload.'
      ]);
      return false;
    }
    runImport();
  }, true);

  if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
    window.NbWaveBanner.refresh(document.getElementById('iraHdr'));
  }
})();
</script>
@endpush
