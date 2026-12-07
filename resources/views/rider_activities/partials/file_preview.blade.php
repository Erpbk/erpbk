@php
$previewPrefix = $previewPrefix ?? 'ais-preview';
$previewUrl = $previewUrl ?? route('rider.activities_import_preview');
$fieldLabels = $fieldLabels ?? \App\Services\RiderActivities\RiderActivityImportMappingService::fieldLabels();
$previewConfigs = $previewConfigs ?? [];
$fileInputName = $fileInputName ?? 'file';
$fileInputRequired = $fileInputRequired ?? true;
$previewLayout = $previewLayout ?? 'default';
$customerSelectSelector = $customerSelectSelector ?? null;
$isRedesign = $previewLayout === 'redesign';
$defaultHeaderRowsToSkip = (int) ($defaultHeaderRowsToSkip ?? 2);
@endphp

@if($isRedesign)
<script src="{{ asset('assets/vendor/libs/xlsx/xlsx.full.min.js') }}"></script>
<style>
  .ira-pv {
    border: 1px solid #e5e9f2;
    border-radius: 14px;
    padding: 12px 14px;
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
  .ira-vbar .p {
    padding: 4px 10px;
    border-radius: 20px;
  }
  .ira-vbar .tot { background: #eff6ff; color: #1e40af; }
  .ira-vbar .ok { background: #dcfce7; color: #166534; }
  .ira-vbar .bad { background: #fee2e2; color: #b91c1c; cursor: pointer; }
  .ira-vbar .hint { color: #64748b; font-weight: 500; }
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
    max-height: calc(100vh - 190px);
    overflow: auto;
    border: 1px solid #e5e9f2;
    border-radius: 10px;
    background: #fff;
  }
  .ira-grid {
    border-collapse: separate;
    border-spacing: 0;
    width: max-content;
    min-width: 0;
    table-layout: fixed;
    font-size: 12px;
    margin: 0;
  }
  .ira-grid th,
  .ira-grid td {
    padding: 3px 12px;
    border-right: 1px solid #e5e7eb;
    border-bottom: 1px solid #e5e7eb;
    text-align: center;
    white-space: nowrap;
    line-height: 1.35;
    min-width: 88px;
    max-width: 160px;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
  }
  .ira-grid th.ira-row-h,
  .ira-grid td.ira-row-h {
    min-width: 44px;
    max-width: 52px;
    width: 44px;
  }
  .ira-grid thead th { padding: 5px 12px; }
  .ira-grid thead tr.letters th {
    background: #1e293b;
    color: #fff;
    font-weight: 700;
    position: sticky;
    top: 0;
    z-index: 3;
  }
  .ira-grid thead tr.map-row th {
    background: #dbeafe;
    color: #1e40af;
    font-weight: 600;
    position: sticky;
    top: var(--lh, 26px);
    z-index: 3;
  }
  .ira-grid thead tr.letters th.ira-row-h {
    left: 0;
    z-index: 5;
    background: #0f172a;
  }
  .ira-grid thead tr.map-row th.ira-row-h {
    left: 0;
    z-index: 5;
    background: #bfdbfe;
  }
  .ira-grid tbody td.ira-row-h {
    position: sticky;
    left: 0;
    z-index: 2;
    background: #f3f4f6;
    color: #94a3b8;
    font-weight: 600;
  }
  .ira-grid tbody td.mapped { background: #f5f9ff; }
  .ira-grid tbody tr:hover td { background: #f8fafc; }
  .ira-grid tbody tr:hover td.ira-row-h { background: #e2e8f0; }
  .ira-grid tbody tr.bad td { background: #fee2e2 !important; color: #991b1b; }
  .ira-grid tbody tr.bad td.ira-row-h { background: #dc2626 !important; color: #fff; }
  .ira-grid tbody td.badc {
    background: #fca5a5 !important;
    color: #7f1d1d !important;
    font-weight: 700;
    outline: 2px solid #dc2626;
    outline-offset: -2px;
  }
  .ira-grid .skipped-row td {
    background: #f3f4f6;
    color: #9ca3af;
  }
  .ira-grid .skipped-row td.ira-row-h { background: #e5e7eb; }
</style>

<div class="ira-pv" id="{{ $previewPrefix }}-card">
  <div class="ira-pv-hd">
    <h5>File Preview</h5>
    <div class="ira-vbar" id="{{ $previewPrefix }}-vbar"></div>
    <button type="button" class="ira-btn-o" id="{{ $previewPrefix }}-choose-btn">
      <i class="ti ti-upload"></i> Select File
    </button>
  </div>
  <input
    type="file"
    name="{{ $fileInputName }}"
    id="{{ $previewPrefix }}-file"
    class="d-none"
    accept=".csv,.xlsx,.xls,.xlsm,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
    @if($fileInputRequired) required @endif>
  <div class="ira-dz" id="{{ $previewPrefix }}-empty">
    <div class="ira-dz-ic"><i class="ti ti-cloud-upload"></i></div>
    <div class="ira-dz-t">Drag &amp; drop your file here, or click to browse</div>
    <div class="ira-dz-s">Column mappings load from the selected project's import settings</div>
    <div class="ira-chips"><span>.XLSX</span><span>.XLS</span><span>.CSV</span></div>
  </div>
  <div class="ira-wrap d-none" id="{{ $previewPrefix }}-grid-wrap">
    <div id="{{ $previewPrefix }}-grid"></div>
  </div>
</div>
@else
<style>
  .ais-file-preview-help {
    color: #2563eb;
    font-size: .9rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    margin-bottom: .75rem;
  }
  .ais-file-preview-help:hover { color: #1d4ed8; }
  .ais-file-preview-card {
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
    background: #fff;
    min-height: 260px;
  }
  .ais-file-preview-card .card-body { padding: 1.1rem 1.25rem 1.25rem; }
  .ais-file-preview-empty {
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #9ca3af;
    font-size: 1.05rem;
    font-weight: 500;
    border-radius: 8px;
  }
  .ais-file-preview-empty:hover { background: #fafbfc; }
  .ais-file-preview-wrap {
    overflow: auto;
    max-height: 360px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
  }
  .ais-file-preview-table {
    border-collapse: collapse;
    font-size: 12px;
    min-width: 100%;
    margin: 0;
  }
  .ais-file-preview-table th,
  .ais-file-preview-table td {
    border: 1px solid #d1d5db;
    padding: 6px 10px;
    white-space: nowrap;
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .ais-file-preview-table thead th {
    background: #1e293b;
    color: #fff;
    position: sticky;
    top: 0;
    z-index: 2;
    font-weight: 600;
  }
  .ais-file-preview-table .map-row th {
    background: #dbeafe;
    color: #1e40af;
    position: sticky;
    top: 31px;
    z-index: 1;
    font-weight: 600;
  }
  .ais-file-preview-table .skipped-row td {
    background: #f3f4f6;
    color: #9ca3af;
  }
  .ais-file-preview-table .mapped-col { background: #eff6ff; }
  .ais-file-preview-table .row-num {
    background: #f1f5f9;
    color: #94a3b8;
    font-weight: 600;
    text-align: center;
    min-width: 36px;
    pointer-events: none;
    cursor: default;
    user-select: none;
    opacity: .75;
  }
</style>

<a href="javascript:void(0);" class="ais-file-preview-help" id="{{ $previewPrefix }}-help">
  <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white" style="width: 20px; height: 20px; font-size: 12px;">?</span>
  How does column mapping work?
</a>

<div class="ais-file-preview-card card mb-3" id="{{ $previewPrefix }}-card">
  <div class="card-body">
    <div class="d-flex align-items-center justify-content-between mb-2">
      <h5 class="mb-0 fw-semibold" style="color: #1a2b48;">File Preview</h5>
      <button type="button" class="btn btn-sm btn-outline-primary" id="{{ $previewPrefix }}-choose-btn">
        <i class="ti ti-upload me-1"></i> Select File
      </button>
    </div>
    <input
      type="file"
      name="{{ $fileInputName }}"
      id="{{ $previewPrefix }}-file"
      class="d-none"
      accept=".csv,.xlsx,.xls,.xlsm,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
      @if($fileInputRequired) required @endif>
    <div id="{{ $previewPrefix }}-empty" class="ais-file-preview-empty">
      Select a File to Preview
    </div>
    <div id="{{ $previewPrefix }}-grid" class="d-none"></div>
  </div>
</div>
@endif

<script>
(function() {
  const prefix = @json($previewPrefix);
  const previewUrl = @json($previewUrl);
  const fieldLabels = @json($fieldLabels);
  const previewConfigs = @json($previewConfigs);
  const isRedesign = @json($isRedesign);
  const defaultHeaderRowsToSkip = {{ (int) $defaultHeaderRowsToSkip }};
  const customerSelectSelector = @json($customerSelectSelector);
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const fileInput = document.getElementById(prefix + '-file');
  const emptyEl = document.getElementById(prefix + '-empty');
  const gridEl = document.getElementById(prefix + '-grid');
  const gridWrap = document.getElementById(prefix + '-grid-wrap');
  const chooseBtn = document.getElementById(prefix + '-choose-btn');
  const helpBtn = document.getElementById(prefix + '-help');
  const vbar = document.getElementById(prefix + '-vbar');
  if (!fileInput || !emptyEl || !gridEl) {
    return;
  }

  const form = fileInput.closest('form');
  let lastRows = null;
  let lastCols = 0;
  let lastValidation = { total: 0, bad: 0, ok: 0 };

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

  const fmtCell = (v) => {
    if (v === null || v === undefined) return '';
    // Keep long courier / rider IDs as exact digit strings (JS Number loses precision above 15 digits).
    if (typeof v === 'bigint') return String(v);
    if (typeof v === 'number' && Number.isFinite(v)) {
      if (Number.isInteger(v) && Math.abs(v) >= 1e15) {
        return v.toLocaleString('en-US', { useGrouping: false, maximumFractionDigits: 0 });
      }
      if (Number.isInteger(v)) return String(v);
      return String(+v.toFixed(2));
    }
    v = String(v).trim();
    if (/^\d{15,}$/.test(v)) return v;
    if (/^-?\d+(\.\d+)?(e[+-]?\d+)?$/i.test(v)) {
      if (/e/i.test(v) && Math.abs(+v) >= 1e15) {
        try {
          return BigInt(Math.round(+v)).toString();
        } catch (e) {
          return v;
        }
      }
      const n = +v;
      return Number.isInteger(n) ? String(n) : String(+n.toFixed(2));
    }
    return v;
  };

  const customerSelect = () => {
    if (customerSelectSelector) {
      return document.querySelector(customerSelectSelector);
    }
    return form?.querySelector('[name="customer_id"]');
  };

  const currentConfig = () => {
    const customerId = customerSelect()?.value;
    return previewConfigs[customerId] || previewConfigs[String(customerId)] || {
      header_rows_to_skip: defaultHeaderRowsToSkip,
      column_mappings: {}
    };
  };

  const emit = (name, detail) => {
    document.dispatchEvent(new CustomEvent(name, { detail }));
  };

  const findMappedIndex = (mappings, needle) => {
    const key = Object.keys(mappings).find((k) => (fieldLabels[k] || k).toLowerCase().startsWith(needle));
    return key ? parseInt(mappings[key], 10) : -1;
  };

  const looksLikeDuration = (raw) => {
    const s = String(raw || '').toLowerCase();
    return /\bhr\b|\bmin\b|\bsec\b/.test(s);
  };

  const validateRows = (table, mappings, skip) => {
    if (!isRedesign || !table) {
      return { total: 0, bad: 0, ok: 0 };
    }
    const bodyRows = Array.from(table.tBodies[0]?.rows || []).filter((tr) => {
      const idx = parseInt(tr.dataset.i || '-1', 10);
      return idx >= skip;
    });
    const iDate = findMappedIndex(mappings, 'date');
    const iId = findMappedIndex(mappings, 'rider id');
    const iPay = findMappedIndex(mappings, 'payout');
    // Only force numeric checks on order-count fields — not on-time % text or hour durations.
    const numCols = Object.keys(mappings)
      .filter((k) => /(delivered|cancelled|rejected).*order/i.test(fieldLabels[k] || k) || /^(delivered|cancelled|rejected)_orders$/.test(k))
      .map((k) => parseInt(mappings[k], 10));

    let bad = 0;
    bodyRows.forEach((tr) => {
      tr.classList.remove('bad');
      Array.from(tr.cells).forEach((c) => {
        c.classList.remove('badc');
        c.removeAttribute('title');
      });
      const errs = [];
      const mark = (colIndex, msg) => {
        if (colIndex < 0) return;
        const c = tr.cells[colIndex + 1];
        if (!c) return;
        c.classList.add('badc');
        c.title = msg;
        errs.push(msg);
      };

      if (iDate >= 0) {
        const d = (tr.cells[iDate + 1]?.textContent || '').trim();
        const m = d.match(/^(\d{4})(\d{2})(\d{2})$/);
        const dt = m && new Date(+m[1], m[2] - 1, +m[3]);
        const iso = d.match(/^(\d{4})-(\d{2})-(\d{2})/);
        const okDate = (m && dt && dt.getMonth() === m[2] - 1 && dt.getDate() === +m[3])
          || !!iso
          || (!!d && !Number.isNaN(Date.parse(d)));
        if (!okDate) mark(iDate, 'Wrong date: ' + (d || 'empty'));
      }

      // Same rider may appear on many dates — duplicates are normal for activity sheets.
      if (iId >= 0) {
        const id = (tr.cells[iId + 1]?.textContent || '').trim();
        if (!id) {
          mark(iId, 'Rider ID empty');
        } else if (!/^\d{5,}$/.test(id) && !/^[A-Za-z0-9_-]{3,}$/.test(id)) {
          mark(iId, 'Wrong Rider ID: ' + id);
        }
      }

      if (iPay >= 0) {
        // Payout is optional on many Keeta sheets; only flag truly empty when mapped.
        const pay = (tr.cells[iPay + 1]?.textContent || '').trim();
        if (!pay || /^[-–—−]+$/.test(pay)) {
          // soft: do not mark payout empty — import accepts blank/dash payout
        }
      }

      numCols.forEach((colIndex) => {
        let raw = (tr.cells[colIndex + 1]?.textContent || '').trim().replace('%', '').replace(/,/g, '');
        // Dash placeholders are treated as 0 on import.
        if (/^[-–—−]+$/.test(raw)) {
          raw = '0';
        }
        // Duration strings belong to login-hours columns, not order counts.
        if (looksLikeDuration(raw)) {
          return;
        }
        if (raw === '' || Number.isNaN(+raw)) {
          const field = Object.keys(mappings).find((k) => parseInt(mappings[k], 10) === colIndex);
          mark(colIndex, (fieldLabels[field] || field || 'Value') + ' not a number: ' + (raw || 'empty'));
        }
      });

      if (errs.length) {
        tr.classList.add('bad');
        if (tr.cells[0]) tr.cells[0].title = errs.join('\n');
        bad++;
      }
    });

    const total = bodyRows.length;
    lastValidation = { total, bad, ok: Math.max(0, total - bad) };
    window['__iraValidation_' + prefix] = lastValidation;

    if (vbar) {
      vbar.innerHTML = '<span class="p tot">' + total + ' rows</span>'
        + '<span class="p ok">✓ ' + lastValidation.ok + ' correct</span>'
        + (bad
          ? '<span class="p bad" id="' + prefix + '-jump">✕ ' + bad + ' wrong rows — click to see</span>'
            + '<span class="hint">Hover a red cell to see the reason</span>'
          : '');
      const jump = document.getElementById(prefix + '-jump');
      if (jump) {
        jump.onclick = () => {
          const row = table.querySelector('tr.bad');
          row?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };
      }
    }

    emit('ira-preview:validated', lastValidation);
    return lastValidation;
  };

  const mappingWidth = (mappings) => {
    let max = -1;
    Object.keys(mappings || {}).forEach((field) => {
      if (field === '__order') return;
      const idx = parseInt(mappings[field], 10);
      if (!Number.isNaN(idx)) max = Math.max(max, idx);
    });
    return max + 1;
  };

  const normalizeRows = (rows, cols) => {
    return (rows || []).map((row) => {
      const src = Array.isArray(row) ? row : Object.values(row || {});
      const out = [];
      for (let c = 0; c < cols; c++) {
        out.push(src[c] ?? '');
      }
      return out;
    });
  };

  const renderGrid = (rows, columnCount) => {
    const config = currentConfig();
    const rawMappings = config.column_mappings || {};
    const mappings = {};
    Object.keys(rawMappings).forEach((field) => {
      if (field === '__order' || typeof rawMappings[field] === 'object') return;
      mappings[field] = parseInt(rawMappings[field], 10);
    });
    const skip = parseInt(config.header_rows_to_skip, 10) || 0;
    const indexToField = {};
    Object.keys(mappings).forEach((field) => {
      if (!Number.isNaN(mappings[field])) {
        indexToField[mappings[field]] = field;
      }
    });
    const cols = Math.max(columnCount || 0, mappingWidth(mappings), 1);
    const paddedRows = normalizeRows(rows, cols);

    let html = '';
    if (isRedesign) {
      html += '<table class="ira-grid" id="' + prefix + '-table"><thead><tr class="letters"><th class="ira-row-h"></th>';
    } else {
      html += '<div class="ais-file-preview-wrap"><table class="ais-file-preview-table"><thead><tr><th class="row-num"></th>';
    }
    for (let c = 0; c < cols; c++) {
      html += '<th>' + escapeHtml(indexToLetter(c)) + '</th>';
    }
    html += '</tr><tr class="map-row"><th class="' + (isRedesign ? 'ira-row-h' : 'row-num') + '">Map</th>';
    for (let c = 0; c < cols; c++) {
      const field = indexToField[c];
      html += '<th>' + (field ? escapeHtml(fieldLabels[field] || field) : '') + '</th>';
    }
    html += '</tr></thead><tbody>';

    paddedRows.forEach((row, rowIndex) => {
      // Only header_rows_to_skip rows are dimmed — the first data row must stay active.
      const isSkipped = rowIndex < skip;
      html += '<tr class="' + (isSkipped ? 'skipped-row' : '') + '" data-i="' + rowIndex + '"><td class="' + (isRedesign ? 'ira-row-h' : 'row-num') + '">' + (rowIndex + 1) + '</td>';
      for (let c = 0; c < cols; c++) {
        const mapped = !!indexToField[c];
        const cls = mapped && !isSkipped ? (isRedesign ? 'mapped' : 'mapped-col') : '';
        html += '<td class="' + cls + '">' + escapeHtml(fmtCell(row[c] ?? '')) + '</td>';
      }
      html += '</tr>';
    });
    html += '</tbody></table>' + (isRedesign ? '' : '</div>');
    gridEl.innerHTML = html;

    const table = gridEl.querySelector('table');
    if (isRedesign && table?.tHead?.rows[0]) {
      const lh = table.tHead.rows[0].getBoundingClientRect().height;
      table.style.setProperty('--lh', lh + 'px');
    }
    validateRows(table, mappings, skip);
  };

  const showGrid = (rows, cols, fileName) => {
    lastRows = rows;
    lastCols = cols;
    emptyEl.classList.add('d-none');
    if (gridWrap) {
      gridWrap.classList.remove('d-none');
    } else {
      gridEl.classList.remove('d-none');
    }
    renderGrid(rows, cols);
    const skip = parseInt(currentConfig().header_rows_to_skip, 10) || 0;
    const dataRows = Math.max(0, (rows?.length || 0) - skip);
    emit('ira-preview:file', { name: fileName || '', dataRows, rowCount: rows?.length || 0 });
  };

  const clearPreview = () => {
    lastRows = null;
    lastCols = 0;
    lastValidation = { total: 0, bad: 0, ok: 0 };
    window['__iraValidation_' + prefix] = lastValidation;
    if (vbar) vbar.innerHTML = '';
    gridEl.innerHTML = '';
    if (gridWrap) gridWrap.classList.add('d-none');
    else gridEl.classList.add('d-none');
    emptyEl.classList.remove('d-none');
    emit('ira-preview:clear', {});
  };

  const parseWithSheetJs = (file) => new Promise((resolve, reject) => {
    if (typeof XLSX === 'undefined') {
      reject(new Error('Excel reader unavailable'));
      return;
    }
    const reader = new FileReader();
    reader.onload = (ev) => {
      try {
        const wb = XLSX.read(ev.target.result, { type: 'array' });
        const ws = wb.Sheets[wb.SheetNames[0]];
        // Force range to start at column A so letter indexes match the server importer.
        if (ws['!ref']) {
          const range = XLSX.utils.decode_range(ws['!ref']);
          range.s.c = 0;
          // Expand end column from actual cell keys when SheetJS under-reports width.
          Object.keys(ws).forEach((addr) => {
            if (addr[0] === '!') return;
            const cell = XLSX.utils.decode_cell(addr);
            if (cell.c > range.e.c) range.e.c = cell.c;
            if (cell.r > range.e.r) range.e.r = cell.r;
          });
          ws['!ref'] = XLSX.utils.encode_range(range);
        }
        const aoa = XLSX.utils.sheet_to_json(ws, { header: 1, raw: true, defval: '', blankrows: false })
          .filter((r) => Array.isArray(r) && r.some((v) => String(v ?? '').trim() !== ''));
        let cols = 0;
        aoa.forEach((r) => { cols = Math.max(cols, r.length); });
        cols = Math.max(cols, mappingWidth(currentConfig().column_mappings || {}));
        const rows = normalizeRows(aoa.map((r) => r.map(fmtCell)), cols);
        if (!rows.length || !cols) {
          throw new Error('Empty sheet');
        }
        resolve({ rows, cols, sheet: wb.SheetNames[0] });
      } catch (err) {
        reject(err);
      }
    };
    reader.onerror = () => reject(new Error('Could not read file'));
    reader.readAsArrayBuffer(file);
  });

  const parseWithServer = (file) => {
    const formData = new FormData();
    formData.append('file', file);
    return fetch(previewUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json'
      },
      body: formData
    }).then(async (response) => {
      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        throw new Error(data.message || (data.errors && data.errors.file && data.errors.file[0]) || 'Preview failed.');
      }
      const rows = data.rows || [];
      let cols = data.column_count || 0;
      rows.forEach((r) => {
        cols = Math.max(cols, Array.isArray(r) ? r.length : 0);
      });
      cols = Math.max(cols, mappingWidth(currentConfig().column_mappings || {}), 1);
      return {
        rows: normalizeRows(rows, cols),
        cols,
        sheet: data.sheet_name
      };
    });
  };

  const openPicker = () => fileInput.click();
  chooseBtn?.addEventListener('click', openPicker);
  emptyEl.addEventListener('click', openPicker);

  if (isRedesign) {
    ['dragenter', 'dragover'].forEach((t) => {
      emptyEl.addEventListener(t, (e) => {
        e.preventDefault();
        emptyEl.classList.add('is-drag');
      });
    });
    ['dragleave', 'drop'].forEach((t) => {
      emptyEl.addEventListener(t, (e) => {
        e.preventDefault();
        emptyEl.classList.remove('is-drag');
      });
    });
    emptyEl.addEventListener('drop', (e) => {
      const file = e.dataTransfer?.files?.[0];
      if (!file) return;
      const dt = new DataTransfer();
      dt.items.add(file);
      fileInput.files = dt.files;
      fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  customerSelect()?.addEventListener('change', function() {
    if (lastRows) {
      renderGrid(lastRows, lastCols);
    }
  });

  helpBtn?.addEventListener('click', function(e) {
    e.preventDefault();
    const text = 'Each system field is mapped to an Excel column (A, B, C, …) in Activity Import Settings. Header rows to skip ignores title rows at the top of the file. In this preview, mapped columns are labeled and highlighted.';
    if (window.Swal) {
      Swal.fire({ icon: 'info', title: 'How does column mapping work?', text, confirmButtonText: 'OK' });
    } else {
      alert(text);
    }
  });

  fileInput.addEventListener('change', function() {
    const file = this.files && this.files[0];
    if (!file) {
      clearPreview();
      return;
    }

    emptyEl.classList.remove('d-none');
    if (isRedesign) {
      emptyEl.querySelector('.ira-dz-t').textContent = 'Loading preview…';
      emptyEl.querySelector('.ira-dz-s').textContent = 'Reading ' + file.name;
    } else {
      emptyEl.textContent = 'Loading preview…';
    }
    if (gridWrap) gridWrap.classList.add('d-none');
    else gridEl.classList.add('d-none');

    // Prefer server preview so columns match the importer; SheetJS is fallback for full local parse.
    const loader = isRedesign
      ? parseWithServer(file).catch(() => parseWithSheetJs(file))
      : parseWithServer(file);

    loader
      .then((data) => {
        if (isRedesign) {
          emptyEl.querySelector('.ira-dz-t').textContent = 'Drag & drop your file here, or click to browse';
          emptyEl.querySelector('.ira-dz-s').textContent = "Column mappings load from the selected project's import settings";
        } else {
          emptyEl.textContent = 'Select a File to Preview';
        }
        showGrid(data.rows || [], data.cols || 0, file.name);
      })
      .catch((error) => {
        if (isRedesign) {
          emptyEl.querySelector('.ira-dz-t').textContent = 'Drag & drop your file here, or click to browse';
          emptyEl.querySelector('.ira-dz-s').textContent = "Column mappings load from the selected project's import settings";
        } else {
          emptyEl.textContent = 'Select a File to Preview';
        }
        clearPreview();
        fileInput.value = '';
        if (window.Swal) {
          Swal.fire({ icon: 'error', title: 'Preview failed', text: error.message || String(error) });
        } else {
          alert(error.message || String(error));
        }
      });
  });
})();
</script>
