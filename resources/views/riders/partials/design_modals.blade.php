{{-- Shared redesign chrome: print preview (right), form popup, delete-request dialog --}}
<div class="rider-print-modal" id="riderPrintModal" hidden>
  <div class="rider-print-mbox">
    <div class="rider-print-mbar">
      <div class="rider-print-hint" id="riderPrintHint">Check the preview, then press <b>Print</b> to send it to your printer.</div>
      <div class="rider-print-mbtns">
        <button type="button" class="rider-print-close" id="riderPrintClose">Close</button>
        <button type="button" class="rider-print-go" id="riderPrintGo"><i class="ti ti-printer"></i>Print</button>
      </div>
    </div>
    <iframe id="riderPrintFrame" title="Print preview"></iframe>
  </div>
</div>

<div class="rider-fm" id="riderFormModal" hidden>
  <div class="rider-fm-box">
    <div class="rider-fm-h">
      <i>+</i>
      <b id="riderFmTitle">Form</b>
      <button type="button" class="rider-fm-x" id="riderFmX" aria-label="Close">&#x2715;</button>
    </div>
    <form id="riderFmForm" onsubmit="return false;">
      <div class="rider-fm-b" id="riderFmBody"></div>
      <div class="rider-fm-f">
        <button type="button" class="rider-fm-c" id="riderFmC">Cancel</button>
        <button type="submit" class="rider-fm-s" id="riderFmS">Save</button>
      </div>
    </form>
  </div>
</div>

<div class="rider-dlg" id="riderDeleteDlg" hidden>
  <div class="rider-dlg-box">
    <div class="rider-dlg-ic"><i class="ti ti-trash"></i></div>
    <h3>Delete document?</h3>
    <p>A delete request will be sent for approval. The document stays until it is approved.</p>
    <div class="rider-dlg-item" id="riderDlgItem">Document</div>
    <div class="rider-dlg-reason" id="riderDlgReasonWrap">
      <label>Reason <span>*</span></label>
      <textarea id="riderDlgReason" placeholder="Why is this document being deleted?"></textarea>
      <div class="rider-dlg-err" id="riderDlgErr">Please write a reason.</div>
    </div>
    <button type="button" class="rider-dlg-x" id="riderDlgX" aria-label="Close">&#x2715;</button>
    <div class="rider-dlg-acts">
      <button type="button" class="rider-dlg-c" id="riderDlgC">Cancel</button>
      <button type="button" class="rider-dlg-d" id="riderDlgD">Send delete request</button>
    </div>
  </div>
</div>

<div class="rider-toast" id="riderToast" hidden></div>

@push('page-scripts')
<script>
(function () {
  var printModal = document.getElementById('riderPrintModal');
  var printFrame = document.getElementById('riderPrintFrame');
  var printHint = document.getElementById('riderPrintHint');
  var printGo = document.getElementById('riderPrintGo');
  var printClose = document.getElementById('riderPrintClose');
  var formModal = document.getElementById('riderFormModal');
  var fmTitle = document.getElementById('riderFmTitle');
  var fmBody = document.getElementById('riderFmBody');
  var fmS = document.getElementById('riderFmS');
  var deleteDlg = document.getElementById('riderDeleteDlg');
  var dlgItem = document.getElementById('riderDlgItem');
  var dlgReason = document.getElementById('riderDlgReason');
  var dlgReasonWrap = document.getElementById('riderDlgReasonWrap');
  var dlgErr = document.getElementById('riderDlgErr');
  var toast = document.getElementById('riderToast');

  var FORMS = {
    expense: {
      title: 'New expense entry — 2nd Visa',
      save: 'Save',
      html: ''
        + '<div><label class="req">Reference Number:</label><input placeholder="Reference Number"></div>'
        + '<div><label class="req">Date:</label><input type="date"></div>'
        + '<div><label>Visa Status:</label><select><option>Select Status</option><option>Labour Insurance</option><option>Work Permit</option><option>ILOE Insurance</option><option>Medical Charges</option><option>Emirates Id</option><option>Residency</option><option>Modify Contract</option></select></div>'
        + '<div><label class="req">Amount:</label><input type="number" step="0.01"></div>'
        + '<div><label class="req">Billing Month:</label><input type="month"></div>'
        + '<div></div><div class="full"><label class="req">Detail:</label><textarea></textarea></div>'
    },
    plan: {
      title: 'New installment plan',
      save: 'Save',
      html: ''
        + '<div><label class="req">Plan Reference:</label><input placeholder="Reference"></div>'
        + '<div><label class="req">Start Date:</label><input type="date"></div>'
        + '<div><label class="req">Total Amount:</label><input type="number" step="0.01"></div>'
        + '<div><label class="req">Number of Installments:</label><input type="number" min="1"></div>'
        + '<div><label class="req">First Billing Month:</label><input type="month"></div>'
        + '<div></div><div class="full"><label>Detail:</label><textarea></textarea></div>'
    },
    doc: {
      title: 'Add document',
      save: 'Save',
      html: ''
        + '<div><label class="req">Document Type:</label><select><option>Select</option><option>Passport</option><option>Emirates ID</option><option>Labor Card</option><option>Bike License</option></select></div>'
        + '<div><label>Expiry Date:</label><input type="date"></div>'
        + '<div class="full"><label class="req">File:</label><input type="file" style="padding:8px 14px"></div>'
    }
  };

  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    toast.classList.add('show');
    setTimeout(function () {
      toast.classList.remove('show');
      toast.hidden = true;
    }, 3200);
  }

  function escPrint(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function getRiderPrintMeta() {
    var el = document.getElementById('rider-print-meta');
    if (!el) return { company: {}, rider: {}, issued: '' };
    try {
      return JSON.parse(el.textContent || '{}') || { company: {}, rider: {}, issued: '' };
    } catch (e) {
      return { company: {}, rider: {}, issued: '' };
    }
  }

  function buildModuleBodyHtml(root) {
    if (!root) {
      return '<p style="text-align:center;color:#6B7280;padding:24px 0">Nothing to print.</p>';
    }

    // Timeline entries
    var timelineRows = root.querySelectorAll('.rt-row');
    if (timelineRows.length) {
      var rows = Array.from(timelineRows).filter(function (row) {
        return row.offsetParent !== null || row.style.display !== 'none';
      }).map(function (row) {
        var time = (row.querySelector('.rt-time') || {}).textContent || '';
        var pill = (row.querySelector('.rt-pill') || {}).textContent || '';
        var reason = (row.querySelector('.rt-card p, .rt-reason, .rt-card') || {}).textContent || '';
        var who = (row.querySelector('.rt-who, .rt-meta') || {}).textContent || '';
        return '<tr><td class="nw">' + escPrint(time.replace(/\s+/g, ' ').trim())
          + '</td><td>' + escPrint(pill.replace(/\s+/g, ' ').trim())
          + '</td><td>' + escPrint(reason.replace(/\s+/g, ' ').trim())
          + '</td><td>' + escPrint(who.replace(/\s+/g, ' ').trim()) + '</td></tr>';
      }).join('');
      if (!rows) {
        return '<p style="text-align:center;color:#6B7280;padding:24px 0">No timeline entries to print.</p>';
      }
      return '<table class="tbl"><thead><tr><th>Time</th><th>Status</th><th>Reason</th><th>Noted by</th></tr></thead><tbody>'
        + rows + '</tbody></table>';
    }

    // Data / HTML tables
    var table = root.querySelector('.rider-tw table, table.dataTable, table.table, table');
    if (table) {
      var clone = table.cloneNode(true);
      clone.querySelectorAll('a').forEach(function (a) {
        var label = (a.textContent || '').replace(/\s+/g, ' ').trim();
        if (/^view file$/i.test(label)) {
          a.remove();
          return;
        }
        var span = document.createElement('span');
        span.textContent = label;
        a.replaceWith(span);
      });
      clone.querySelectorAll('button, .dropdown, .btn, input, select, textarea').forEach(function (n) {
        n.remove();
      });
      var headers = Array.from(clone.querySelectorAll('thead th'));
      var dropIdx = [];
      var moneyIdx = [];
      var leftIdx = [];
      var wrapIdx = [];
      headers.forEach(function (th, i) {
        var label = (th.textContent || '').trim().toLowerCase();
        if (label === 'action' || label === 'actions' || label === '#') dropIdx.push(i);
        if (/debit|credit|balance|amount/.test(label)) moneyIdx.push(i);
        if (/date|month|voucher|reference|status|reason|time|noted/.test(label)) leftIdx.push(i);
        if (/narration|description|details|reason/.test(label)) wrapIdx.push(i);
      });
      function keepCell(i) { return dropIdx.indexOf(i) === -1; }
      function cellClass(i) {
        if (moneyIdx.indexOf(i) !== -1) return ' class="num"';
        if (wrapIdx.indexOf(i) !== -1) return ' class="tl wrap"';
        if (leftIdx.indexOf(i) !== -1) return ' class="tl"';
        return '';
      }
      var thead = '';
      headers.forEach(function (th, i) {
        if (!keepCell(i)) return;
        thead += '<th' + cellClass(i) + '>' + escPrint(th.textContent.trim()) + '</th>';
      });
      var bodyRows = Array.from(clone.querySelectorAll('tbody tr')).map(function (tr) {
        if (tr.classList.contains('dataTables_empty') || /no data|no matching/i.test(tr.textContent || '')) {
          return '';
        }
        var rowText = (tr.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
        var rowClass = '';
        if (rowText.indexOf('balance forward') !== -1) rowClass = ' class="fwd"';
        else if (/^total\b/.test(rowText) || rowText.indexOf('total') === 0 || tr.classList.contains('rider-ledger-total')) rowClass = ' class="tot"';
        var cells = Array.from(tr.children)
          .map(function (td, i) {
            if (!keepCell(i)) return '';
            var val = (td.textContent || '').replace(/\s+/g, ' ').trim().replace(/\s*view file\s*/ig, ' ').trim();
            return '<td' + cellClass(i) + '>' + escPrint(val) + '</td>';
          })
          .join('');
        return cells ? '<tr' + rowClass + '>' + cells + '</tr>' : '';
      }).filter(Boolean).join('');
      if (!bodyRows) {
        return '<p style="text-align:center;color:#6B7280;padding:24px 0">No records to print.</p>';
      }
      return '<table class="tbl"><thead><tr>' + thead + '</tr></thead><tbody>' + bodyRows + '</tbody></table>';
    }

    // Details / field cards
    var fieldBlocks = root.querySelectorAll('.form-group, .rider-info-field, .entity-view-info-row');
    if (fieldBlocks.length) {
      var pairs = Array.from(fieldBlocks).map(function (block) {
        var label = block.querySelector('label, .label, .entity-view-info-label');
        var value = block.querySelector('p, .value, .entity-view-info-value');
        if (!label) return '';
        var l = (label.textContent || '').replace(/\*/g, '').trim();
        var v = value ? (value.textContent || '').replace(/\s+/g, ' ').trim() : '';
        if (!l) return '';
        return '<tr><td>' + escPrint(l) + '</td><td>' + escPrint(v || '—') + '</td></tr>';
      }).filter(Boolean).join('');
      if (pairs) {
        return '<table class="tbl"><thead><tr><th>Field</th><th>Value</th></tr></thead><tbody>' + pairs + '</tbody></table>';
      }
    }

    var text = (root.innerText || '').replace(/\s+\n/g, '\n').trim();
    if (!text) {
      return '<p style="text-align:center;color:#6B7280;padding:24px 0">Nothing to print.</p>';
    }
    return '<pre style="white-space:pre-wrap;font:400 12px/1.5 Public Sans,sans-serif;margin:0">' + escPrint(text) + '</pre>';
  }

  function buildModulePrintHtml(title, bodyHtml, meta) {
    meta = meta || {};
    var company = meta.company || {};
    var rider = meta.rider || {};
    var coLines = [];
    if (company.trn) coLines.push('TRN: ' + company.trn);
    if (company.tel) coLines.push('Tel: ' + company.tel);
    if (company.email) coLines.push('Email: ' + company.email);
    if (company.address) coLines.push(company.address);
    return ''
      + '<div class="doc">'
      + '<div class="head">'
      + '<div class="lg"><b>EXPRESS</b><small>FAST DELIVERY</small></div>'
      + '<div class="co"><h1>' + escPrint(company.name || 'Company') + '</h1>'
      + '<div class="co-meta">' + coLines.map(function (l) { return '<div>' + escPrint(l) + '</div>'; }).join('') + '</div></div>'
      + '<div class="head-right"></div></div>'
      + '<div class="top"><table class="sum">'
      + '<tr><td>Rider Name</td><td>' + escPrint(rider.name || '—') + '</td></tr>'
      + '<tr><td>Rider ID</td><td>' + escPrint(rider.id || '—') + '</td></tr>'
      + '<tr><td>Project / Client</td><td>' + escPrint(rider.project || '—') + '</td></tr>'
      + '<tr><td>Bike Number</td><td>' + escPrint(rider.bike || '—') + '</td></tr>'
      + '</table><table>'
      + '<tr><td>Date Issued:</td><td>' + escPrint(meta.issued || '') + '</td></tr>'
      + '<tr><td>Report Type:</td><td>' + escPrint((title || 'REPORT').toUpperCase()) + '</td></tr>'
      + '<tr><td>Nationality:</td><td>' + escPrint(rider.nationality || '—') + '</td></tr>'
      + '<tr><td>Date of Joining:</td><td>' + escPrint(rider.doj || '—') + '</td></tr>'
      + '<tr><td>Phone:</td><td>' + escPrint(rider.phone || '—') + '</td></tr>'
      + '</table></div>'
      + '<div class="title"><span></span><h2>' + escPrint(title || 'Report') + '</h2><span></span></div>'
      + bodyHtml
      + '<div class="foot">Generated from FleetValue · ' + escPrint(rider.name || '') + ' (' + escPrint(rider.id || '') + ') · ' + escPrint(meta.issued || '') + '</div>'
      + '</div>';
  }

  var MODULE_PRINT_CSS = ''
    + '*{box-sizing:border-box}'
    + 'body{margin:0;background:#fff;color:#111827;font-family:"Public Sans",Inter,Segoe UI,Arial,sans-serif}'
    + '.doc{padding:28px 30px 36px;max-width:1200px;margin:0 auto}'
    + '.lg b{display:block;font-weight:900;font-style:italic;color:#1E3A8A;font-size:34px;line-height:1;letter-spacing:-.02em}'
    + '.lg small{display:block;font-size:11px;letter-spacing:3.5px;font-weight:800;color:#0F172A;margin-top:4px}'
    + '.head{display:grid;grid-template-columns:220px 1fr 220px;align-items:center;gap:16px;padding-bottom:18px;border-bottom:4px solid #2563EB;margin-bottom:8px}'
    + '.co{text-align:center}.co h1{margin:0 0 10px;color:#2563EB;font-size:32px;font-weight:800;line-height:1.15}'
    + '.co-meta{color:#4B5563;font-size:14px;line-height:1.75;font-weight:500}'
    + '.top{display:grid;grid-template-columns:1fr 1fr;gap:42px;margin:26px 0 28px}'
    + '.top table{width:100%;border-collapse:collapse;font-size:15px}'
    + '.top td{padding:10px 14px;border-bottom:1px solid #E5E7EB;line-height:1.4;vertical-align:top}'
    + '.top td:first-child{color:#374151;font-weight:600;width:46%}'
    + '.top td:last-child{text-align:right;font-weight:700;color:#0F172A}'
    + '.top tr:last-child td{border-bottom:2.5px solid #111}'
    + '.title{display:flex;align-items:center;gap:22px;margin:8px 0 20px}'
    + '.title span{flex:0 0 110px;height:7px;background:#F2C200;border-radius:2px}'
    + '.title h2{margin:0;flex:1;text-align:center;font-size:30px;font-weight:700;color:#0F172A;letter-spacing:-.01em}'
    + '.tbl{width:100%;border-collapse:collapse;font-size:14px;table-layout:auto}'
    + '.tbl th{padding:14px 10px;border-bottom:2.5px solid #111;text-align:left;white-space:nowrap;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.03em;color:#111}'
    + '.tbl td{padding:12px 10px;border-bottom:1px solid #E5E7EB;vertical-align:top;color:#1F2937;line-height:1.45}'
    + '.tbl .nw,.tbl .tl{white-space:nowrap}'
    + '.tbl .wrap{white-space:normal!important;min-width:240px;max-width:460px}'
    + '.tbl .num{text-align:right;font-variant-numeric:tabular-nums;font-weight:600;white-space:nowrap}'
    + '.tbl th.num{text-align:right}'
    + '.tbl tr.fwd td{background:#FEF9C3;font-weight:700}'
    + '.tbl tr.tot td{background:#F1F5F9;font-weight:800;border-top:2px solid #111}'
    + '.foot{margin-top:22px;color:#6B7280;font-size:12px;text-align:center;padding-top:10px;border-top:1px solid #E5E7EB}'
    + '@page{size:A4 landscape;margin:10mm}'
    + '@media print{body{background:#fff}.doc{padding:0;max-width:none}}';

  window.RiderProfileUI = {
    openPrintPreview: function (opts) {
      opts = opts || {};
      var mode = opts.mode || 'print';
      var title = opts.title || 'Print preview';
      var html = opts.html || '<p style="padding:24px;color:#64748B">Nothing to preview.</p>';
      var css = opts.css || '';
      if (printHint) {
        printHint.innerHTML = mode === 'pdf'
          ? 'In the print window choose <b>Save as PDF</b>, then Save.'
          : 'Check the preview, then press <b>Print</b> to send it to your printer.';
      }
      if (printGo) {
        printGo.innerHTML = mode === 'pdf'
          ? '<i class="ti ti-file-type-pdf"></i> Download PDF'
          : '<i class="ti ti-printer"></i> Print';
      }
      if (printFrame) {
        printFrame.srcdoc = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
          + String(title).replace(/</g, '')
          + '</title><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap"><style>'
          + 'body{margin:0;padding:20px 18px 28px;font:400 15px/1.45 "Public Sans",Segoe UI,sans-serif;color:#0F1E36;background:#fff}'
          + '*{-webkit-print-color-adjust:exact;print-color-adjust:exact}'
          + css
          + '</style></head><body>' + html + '</body></html>';
      }
      if (printModal) printModal.hidden = false;
    },
    printModule: function (opts) {
      opts = opts || {};
      var root = opts.root;
      if (typeof root === 'string') root = document.querySelector(root);
      if (!root && opts.rootId) root = document.getElementById(opts.rootId);
      var title = opts.title || 'Rider Report';
      var bodyHtml = typeof opts.html === 'string' ? opts.html : buildModuleBodyHtml(root);
      var html = buildModulePrintHtml(title, bodyHtml, getRiderPrintMeta());
      this.openPrintPreview({
        mode: opts.mode || 'print',
        title: title,
        html: html,
        css: opts.css || MODULE_PRINT_CSS
      });
    },
    closePrintPreview: function () {
      if (printModal) printModal.hidden = true;
    },
    openForm: function (key) {
      var f = FORMS[key];
      if (!f || !formModal) return;
      if (fmTitle) fmTitle.textContent = f.title;
      if (fmBody) fmBody.innerHTML = f.html;
      if (fmS) fmS.textContent = f.save || 'Save';
      formModal.hidden = false;
    },
    closeForm: function () {
      if (formModal) formModal.hidden = true;
    },
    openDeleteRequest: function (name) {
      if (!deleteDlg) return;
      if (dlgItem) dlgItem.textContent = name || 'Document';
      if (dlgReason) dlgReason.value = '';
      if (dlgReasonWrap) dlgReasonWrap.classList.remove('bad');
      if (dlgErr) dlgErr.style.display = 'none';
      deleteDlg.hidden = false;
    },
    closeDeleteRequest: function () {
      if (deleteDlg) deleteDlg.hidden = true;
    },
    toast: showToast
  };

  if (printClose) printClose.addEventListener('click', function () { window.RiderProfileUI.closePrintPreview(); });
  if (printModal) {
    printModal.addEventListener('click', function (e) {
      if (e.target === printModal) window.RiderProfileUI.closePrintPreview();
    });
  }
  if (printGo) {
    printGo.addEventListener('click', function () {
      try {
        printFrame.contentWindow.focus();
        printFrame.contentWindow.print();
      } catch (e) {}
    });
  }

  ['riderFmX', 'riderFmC'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('click', function () { window.RiderProfileUI.closeForm(); });
  });
  if (formModal) {
    formModal.addEventListener('click', function (e) {
      if (e.target === formModal) window.RiderProfileUI.closeForm();
    });
  }

  ['riderDlgX', 'riderDlgC'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('click', function () { window.RiderProfileUI.closeDeleteRequest(); });
  });
  if (deleteDlg) {
    deleteDlg.addEventListener('click', function (e) {
      if (e.target === deleteDlg) window.RiderProfileUI.closeDeleteRequest();
    });
  }
  var dlgD = document.getElementById('riderDlgD');
  if (dlgD) {
    dlgD.addEventListener('click', function () {
      var r = (dlgReason && dlgReason.value || '').trim();
      if (!r) {
        if (dlgReasonWrap) dlgReasonWrap.classList.add('bad');
        if (dlgErr) dlgErr.style.display = 'block';
        return;
      }
      window.RiderProfileUI.closeDeleteRequest();
      showToast('Delete request UI ready — wire backend to persist Pending requests.');
    });
  }

  document.addEventListener('click', function (e) {
    var formBtn = e.target.closest('[data-rider-open-form]');
    if (formBtn) {
      window.RiderProfileUI.openForm(formBtn.getAttribute('data-rider-open-form'));
      return;
    }
    if (e.target.closest('[data-rider-open-delete-demo]')) {
      window.RiderProfileUI.openDeleteRequest('Passport');
      return;
    }
    var printBtn = e.target.closest('[data-rider-print], [data-rider-pdf]');
    if (printBtn && window.RiderProfileUI && typeof window.RiderProfileUI.printModule === 'function') {
      e.preventDefault();
      window.RiderProfileUI.printModule({
        mode: printBtn.hasAttribute('data-rider-pdf') ? 'pdf' : 'print',
        root: printBtn.getAttribute('data-print-root') || '#cardBody',
        title: printBtn.getAttribute('data-print-title') || 'Rider Report'
      });
    }
  });

  var dtPrint = document.getElementById('rider-dt-print-demo');
  if (dtPrint) {
    dtPrint.addEventListener('click', function () {
      window.RiderProfileUI.openPrintPreview({
        mode: 'print',
        title: 'Design Details preview',
        html: '<h1 style="margin:0 0 8px;font:800 18px Public Sans,sans-serif">Rider Profile redesign</h1><p style="color:#64748B">Right-side print preview panel (demo).</p>'
      });
    });
  }
})();
</script>
@endpush
