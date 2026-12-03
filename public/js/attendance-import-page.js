(function (global) {
  function init(cfg) {
    cfg = cfg || {};
    const people = cfg.people || [];
    const dateFmt = cfg.dateFmt || 'd-m-Y';
    const dateFmtLabel = cfg.dateFmtLabel || 'DD-MM-YYYY';
    const importUrl = cfg.importUrl || '';
    const importPageUrl = cfg.importPageUrl || '';
    const csrf = cfg.csrf || '';
    const summaryUrl = cfg.summaryUrl || '';
    const projectId = cfg.projectId || null;
    const fieldLabels = cfg.fieldLabels || {};
    const mapping = cfg.mapping || {};
    const importSettingsUrl = cfg.importSettingsUrl || '';

    const refInput = document.getElementById('att-ref-type');
    const fileStat = document.getElementById('ira-stat-file');
    const rowsStat = document.getElementById('ira-stat-rows');
    const dz = document.getElementById('ira-dz');
    const fileIn = document.getElementById('att-import-file');
    const preview = document.getElementById('ira-preview');
    const vbar = document.getElementById('ira-vbar');
    const tbody = document.getElementById('ira-prev-body');
    const startBtn = document.getElementById('ira-start-btn');
    const form = document.getElementById('att-import-page-form');
    const steps = Array.from(document.querySelectorAll('#ira-steps .ira-step'));
    const toastEl = document.getElementById('iraToast');
    const helpBtn = document.getElementById('ira-mapping-help');

    let pendingFile = null;
    let readyCount = 0;

    const CHIP = { P: 'Present', L: 'Late', A: 'Absent', V: 'Leave', H: 'Half Day', W: 'Weekend' };
    const SMAP = {
      present: 'P', p: 'P', late: 'L', 'late in': 'L', l: 'L', absent: 'A', a: 'A',
      leave: 'V', v: 'V', 'on leave': 'V', 'half day': 'H', half: 'H', h: 'H',
      'half-day': 'H', halfday: 'H', weekend: 'W', off: 'W', w: 'W'
    };

    const esc = (s) => String(s ?? '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const toast = (msg) => {
      if (!toastEl) return;
      toastEl.textContent = msg;
      toastEl.classList.add('show');
      clearTimeout(toastEl._t);
      toastEl._t = setTimeout(() => toastEl.classList.remove('show'), 2800);
    };
    const personLabel = () => (refInput && refInput.value === 'rider' ? 'Rider' : 'Employee');
    const byName = () => {
      const map = {};
      people.forEach((p) => {
        map[String(p.name || '').toLowerCase().replace(/\s+/g, ' ')] = p;
        const code = String(p.code || '').toLowerCase().trim();
        if (code) map[code] = p;
      });
      return map;
    };
    const pad2 = (n) => String(n).padStart(2, '0');
    const toIsoDate = (y, m, d) => {
      if (!y || m < 1 || m > 12 || d < 1 || d > 31) return null;
      const dt = new Date(y, m - 1, d);
      if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
      return y + '-' + pad2(m) + '-' + pad2(d);
    };
    const parseAttDate = (raw) => {
      const s = String(raw || '').trim();
      if (!s) return null;
      let m = s.match(/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/);
      if (m) return toIsoDate(+m[1], +m[2], +m[3]);
      m = s.match(/^(\d{4})(\d{2})(\d{2})$/);
      if (m) return toIsoDate(+m[1], +m[2], +m[3]);
      m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})$/);
      if (m) {
        let a = +m[1], b = +m[2], y = +m[3];
        if (y < 100) y += 2000;
        if (String(dateFmt).indexOf('d') === 0) return toIsoDate(y, b, a);
        if (String(dateFmt).indexOf('m') === 0) return toIsoDate(y, a, b);
        return toIsoDate(y, b, a) || toIsoDate(y, a, b);
      }
      return null;
    };
    const normTime = (t) => {
      t = String(t || '').trim();
      if (!t) return '';
      const m = t.match(/^(\d{1,2}):(\d{2})\s*([AaPp][Mm])?$/);
      if (!m) return null;
      let h = +m[1];
      if (m[3]) {
        const pm = /p/i.test(m[3]);
        if (pm && h < 12) h += 12;
        if (!pm && h === 12) h = 0;
      }
      if (h > 23) return null;
      return String(h).padStart(2, '0') + ':' + m[2];
    };
    const indexToLetter = (index1Based) => {
      let n = Math.max(1, parseInt(index1Based, 10) || 1);
      let letter = '';
      while (n > 0) {
        n--;
        letter = String.fromCharCode(65 + (n % 26)) + letter;
        n = Math.floor(n / 26);
      }
      return letter;
    };
    const parseCSV = (text) => {
      const rows = [];
      let row = [], f = '', q = false;
      text = String(text || '').replace(/^\uFEFF/, '');
      for (let i = 0; i < text.length; i++) {
        const c = text[i];
        if (q) {
          if (c === '"') {
            if (text[i + 1] === '"') { f += '"'; i++; }
            else q = false;
          } else f += c;
        } else if (c === '"') q = true;
        else if (c === ',') { row.push(f); f = ''; }
        else if (c === '\n' || c === '\r') {
          if (c === '\r' && text[i + 1] === '\n') i++;
          row.push(f); rows.push(row); row = []; f = '';
        } else f += c;
      }
      if (f || row.length) { row.push(f); rows.push(row); }
      return rows.filter((r) => r.some((x) => String(x).trim()));
    };
    const colIndex = (field) => {
      const maps = mapping.column_mappings || {};
      if (maps[field] == null || maps[field] === '') return -1;
      return Math.max(1, parseInt(maps[field], 10)) - 1;
    };
    const updateSteps = (hasFile, canImport) => {
      if (steps.length < 3) return;
      steps[0].className = 'ira-step is-done';
      steps[1].className = 'ira-step ' + (hasFile ? 'is-done' : 'is-on');
      steps[2].className = 'ira-step ' + (hasFile && canImport ? 'is-on' : '');
    };

    const handleFile = (file) => {
      if (!file) return;
      const ext = String(file.name || '').split('.').pop().toLowerCase();
      if (ext && ext !== 'csv' && ext !== 'txt') {
        toast('Browser preview supports CSV. Excel (.xlsx/.xls) will still import using your saved mappings.');
        pendingFile = file;
        if (fileStat) {
          fileStat.textContent = file.name;
          fileStat.parentElement.title = file.name;
        }
        if (rowsStat) rowsStat.textContent = '—';
        if (preview) preview.classList.remove('is-on');
        if (startBtn) {
          startBtn.disabled = false;
          startBtn.innerHTML = '<i class="ti ti-upload"></i> Start Import';
        }
        updateSteps(true, true);
        readyCount = 1;
        return;
      }

      pendingFile = file;
      if (fileStat) {
        fileStat.textContent = file.name;
        fileStat.parentElement.title = file.name;
      }
      const rd = new FileReader();
      rd.onload = () => {
        const allRows = parseCSV(rd.result);
        const skip = Math.max(0, parseInt(mapping.header_rows_to_skip, 10) || 0);
        const rows = allRows.slice(skip);
        const iN = colIndex('name');
        const iD = colIndex('date');
        const iS = colIndex('status');
        const iI = colIndex('check_in');
        const iO = colIndex('check_out');

        if (iN < 0 || iD < 0) {
          toast('Name and Date columns must be mapped in Attendance Import Settings');
          if (preview) preview.classList.remove('is-on');
          if (startBtn) startBtn.disabled = true;
          updateSteps(false, false);
          return;
        }

        const map = byName();
        let ok = 0, bad = 0, skipCount = 0;
        const cnt = {};
        const html = rows.map((r, k) => {
          const nm = String(r[iN] ?? '').trim();
          const ds = String(r[iD] ?? '').trim();
          const s = iS >= 0 ? String(r[iS] ?? '').trim() : '';
          const ci = iI >= 0 ? String(r[iI] ?? '').trim() : '';
          const co = iO >= 0 ? String(r[iO] ?? '').trim() : '';
          const e = map[nm.toLowerCase().replace(/\s+/g, ' ')] || map[nm.toLowerCase()];
          const code = SMAP[s.toLowerCase()];
          const tin = normTime(ci);
          const tout = normTime(co);
          const isoDate = parseAttDate(ds);
          let res, cls = '';
          if (!s) { skipCount++; res = 'Skipped (no status)'; cls = 'skip'; }
          else if (!e) { bad++; res = personLabel() + ' not found'; cls = 'bad'; }
          else if (!isoDate) { bad++; res = 'Date must be ' + dateFmtLabel; cls = 'bad'; }
          else if (!code) { bad++; res = 'Unknown status'; cls = 'bad'; }
          else if (tin === null || tout === null) { bad++; res = 'Wrong time format'; cls = 'bad'; }
          else { ok++; cnt[code] = (cnt[code] || 0) + 1; res = 'Ready'; }
          return '<tr class="' + cls + '"><td>' + (k + skip + 1) + '</td><td>' + esc(e ? e.name : nm) + '</td><td>'
            + esc(ds) + '</td><td>' + (code ? CHIP[code] : esc(s)) + '</td><td>' + esc(ci) + '</td><td>'
            + esc(co) + '</td><td>' + res + '</td></tr>';
        }).join('');

        readyCount = ok;
        if (rowsStat) rowsStat.textContent = String(rows.length);
        if (tbody) tbody.innerHTML = html || '<tr><td colspan="7" style="text-align:center;padding:16px;color:#64748b">No rows found</td></tr>';
        if (vbar) {
          vbar.innerHTML =
            '<span class="ok">' + ok + ' ready</span>' +
            (bad ? '<span class="bad">' + bad + ' with errors</span>' : '') +
            (skipCount ? '<span class="skip">' + skipCount + ' skipped</span>' : '') +
            Object.keys(cnt).map((k) => '<span class="hint">' + CHIP[k] + ': ' + cnt[k] + '</span>').join('');
        }
        if (preview) preview.classList.add('is-on');
        if (startBtn) {
          startBtn.disabled = !ok;
          startBtn.innerHTML = ok
            ? '<i class="ti ti-upload"></i> Import ' + ok + ' records'
            : '<i class="ti ti-upload"></i> Start Import';
        }
        updateSteps(true, !!ok);
      };
      rd.readAsText(file);
    };

    if (helpBtn) {
      helpBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const maps = mapping.column_mappings || {};
        const parts = Object.keys(maps)
          .map((field) => '<b>' + indexToLetter(maps[field]) + '</b> → ' + (fieldLabels[field] || field))
          .join('<br>');
        const html = ''
          + '<ul style="text-align:left;margin:0;padding-left:18px;line-height:1.55">'
          + '<li style="margin-bottom:8px">Each attendance field is mapped to an Excel column (A, B, C…) in <b>Attendance Import Settings</b>.</li>'
          + '<li style="margin-bottom:8px">Rider imports can use a <b>per-project</b> mapping (same idea as Activity Import).</li>'
          + '<li style="margin-bottom:8px"><b>Header rows to skip</b> ignores title/header rows at the top of the file.</li>'
          + '<li style="margin-bottom:8px">Current mapping:<br>' + (parts || 'defaults A–E') + '</li>'
          + (importSettingsUrl
            ? '<li>Open <b>Mappings</b> in the banner to change columns for this ' + (projectId ? 'project' : 'type') + '.</li>'
            : '')
          + '</ul>';
        if (global.Swal && typeof global.Swal.fire === 'function') {
          global.Swal.fire({
            icon: 'info',
            title: 'How does column mapping work?',
            html,
            confirmButtonText: 'OK',
          });
        } else {
          alert('Column mappings load from Attendance Import Settings. Current: '
            + Object.keys(maps).map((f) => indexToLetter(maps[f]) + '=' + (fieldLabels[f] || f)).join(', '));
        }
      });
    }

    ['dragenter', 'dragover'].forEach((ev) => {
      if (!dz) return;
      dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach((ev) => {
      if (!dz) return;
      dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.remove('is-drag'); });
    });
    if (dz) {
      dz.addEventListener('drop', (e) => {
        const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!f) return;
        if (fileIn) {
          try {
            const dt = new DataTransfer();
            dt.items.add(f);
            fileIn.files = dt.files;
          } catch (err) {}
        }
        handleFile(f);
      });
    }
    if (fileIn) {
      fileIn.addEventListener('change', (e) => {
        const f = e.target.files && e.target.files[0];
        if (f) handleFile(f);
      });
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!pendingFile || !readyCount || (startBtn && startBtn.disabled)) return;
        startBtn.disabled = true;
        startBtn.innerHTML = '<i class="ti ti-loader-2"></i> Importing…';
        const fd = new FormData();
        fd.append('file', pendingFile);
        fd.append('ref_type', (refInput && refInput.value) || 'employee');
        if (projectId) fd.append('project_id', String(projectId));
        fd.append('_token', csrf);
        try {
          const res = await fetch(importUrl, {
            method: 'POST',
            headers: {
              'X-CSRF-TOKEN': csrf,
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: fd,
          });
          const data = await res.json();
          if (!res.ok || !data.success) throw new Error(data.message || 'Import failed');
          toast(data.message || 'Import finished');
          setTimeout(() => {
            window.location.href = data.redirect || (summaryUrl + '?user_type=' + encodeURIComponent((refInput && refInput.value) || 'employee'));
          }, 700);
        } catch (err) {
          toast(err.message || 'Import failed');
          startBtn.disabled = false;
          startBtn.innerHTML = '<i class="ti ti-upload"></i> Import ' + readyCount + ' records';
        }
      });
    }
  }

  global.AttImportPage = { init: init };
})(window);
