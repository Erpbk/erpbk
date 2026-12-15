@php
  $d = $defaults;
  $isEdit = !empty($contract?->id);
  $saveUrl = $isEdit
    ? route('riderLabourContracts.update', $contract->id)
    : route('riderLabourContracts.store');
  $checked = static fn (array $hay, string $needle): string => in_array($needle, $hay, true) ? 'checked' : '';
@endphp
<style>
.lc-wrap{--lc-blue:#2563eb;--lc-navy:#1e3a8a;font-size:13px;color:#0f172a}
.lc-wrap *{box-sizing:border-box}
.lc-saved{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;margin-bottom:12px}
.lc-saved h5{margin:0 0 8px;font-size:13px;font-weight:700;color:#1e40af}
.lc-saved table{width:100%;border-collapse:collapse;font-size:12px}
.lc-saved th,.lc-saved td{padding:6px 8px;border-bottom:1px solid #f1f5f9;text-align:left}
.lc-saved th{color:#64748b;font-weight:600}
.lc-sec{background:#fff;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:14px;overflow:hidden}
.lc-hd{background:linear-gradient(90deg,#1d4ed8,#3b82f6);color:#fff;font-weight:600;font-size:13px;padding:8px 14px;display:flex;justify-content:space-between;align-items:center}
.lc-tag{font-size:11px;font-weight:500;background:rgba(255,255,255,.22);padding:2px 8px;border-radius:10px}
.lc-g{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 16px;padding:12px 14px 14px}
.lc-g4{grid-template-columns:repeat(4,minmax(0,1fr))}
.lc-f label.l{display:block;font-size:11.5px;color:#475569;margin-bottom:4px}
.lc-f>input,.lc-f select{width:100%;border:1px solid #d1d5db;border-radius:6px;padding:7px 10px;font-size:13px;height:35px;background:#fff;color:#111827}
.lc-f>input:focus,.lc-f select:focus{outline:none;border-color:#3b82f6;box-shadow:0 0 0 2px #dbeafe}
.lc-f input.lk{background:#f1f5f9;border-style:dashed;color:#334155;cursor:not-allowed}
.lc-f input.tot{font-weight:700;background:#eff6ff!important;border-color:#93c5fd!important;color:#1d4ed8!important}
.lc-hint{font-size:11px;color:#2563eb;font-weight:600;margin-top:3px}
.lc-span2{grid-column:span 2}
.lc-ms{position:relative}
.lc-msb{min-height:35px;border:1px solid #d1d5db;border-radius:6px;padding:4px 30px 4px 6px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center;cursor:pointer;display:flex;flex-wrap:wrap;gap:4px;align-items:center}
.lc-chip{background:#dbeafe;color:#1d4ed8;font-size:11.5px;font-weight:600;padding:3px 8px;border-radius:12px}
.lc-ph{color:#9ca3af;padding-left:4px}
.lc-msm{display:none;position:absolute;z-index:20;left:0;right:0;top:100%;margin-top:4px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;box-shadow:0 10px 25px rgba(0,0,0,.12);padding:6px;max-height:220px;overflow:auto}
.lc-ms.open .lc-msm{display:block}
.lc-ms.open .lc-msb{border-color:#3b82f6;box-shadow:0 0 0 2px #dbeafe}
.lc-msm label{display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:5px;cursor:pointer;margin:0;font-weight:500}
.lc-msm label:hover{background:#f1f5f9}
.lc-msm input{accent-color:#2563eb}
.lc-msm hr{margin:4px 0;border:0;border-top:1px solid #e5e7eb}
.lc-ft{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 0 4px;position:sticky;bottom:0;background:#f8fafc;border-top:1px solid #e5e7eb;margin-top:8px}
.lc-btn{display:inline-flex;align-items:center;gap:7px;background:#fff;color:#1d4ed8;border:1.5px solid #3b82f6;border-bottom-width:4px;border-radius:9px;padding:6px 14px 5px;font:700 13px inherit;cursor:pointer}
.lc-btn:hover{background:#eff6ff}
.lc-btn.primary{background:#2563eb;color:#fff}
.lc-btn.ghost{background:#e5e7eb;color:#374151;border-color:#e5e7eb;border-bottom-width:4px}
.lc-btn.new{box-shadow:0 0 0 3px #fde68a}
@media (max-width:900px){.lc-g,.lc-g4{grid-template-columns:1fr 1fr}.lc-span2{grid-column:span 1}}
@media (max-width:640px){.lc-g,.lc-g4{grid-template-columns:1fr}}
</style>

<div class="lc-wrap" id="labourContractForm"
     data-save-url="{{ $saveUrl }}"
     data-is-edit="{{ $isEdit ? '1' : '0' }}"
     data-print-url="{{ $isEdit ? route('riderLabourContracts.print', $contract->id) : '' }}"
     data-pdf-url="{{ $isEdit ? route('riderLabourContracts.pdf', $contract->id) : '' }}">

  @if($savedContracts->isNotEmpty())
  <div class="lc-saved">
    <h5>Saved contracts for {{ $rider->name }}</h5>
    <table>
      <thead><tr><th>Date</th><th>Transaction</th><th>Term</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach($savedContracts as $sc)
        <tr>
          <td>{{ optional($sc->contract_date)->format('d M Y') ?: '—' }}</td>
          <td>{{ $sc->transaction_no ?: '—' }}</td>
          <td>{{ $sc->term_years ? $sc->term_years.' yr' : '—' }}</td>
          <td class="d-flex gap-2 flex-wrap">
            <a href="javascript:void(0);"
               class="show-modal-right"
               data-action="{{ route('riderLabourContracts.form', ['riderId' => $rider->id, 'contract_id' => $sc->id, 'account_id' => $accountId]) }}"
               data-size="xl"
               data-title="Labour Contract">Edit</a>
            <a href="{{ route('riderLabourContracts.print', $sc->id) }}" target="_blank" rel="noopener noreferrer">Print</a>
            <a href="{{ route('riderLabourContracts.pdf', $sc->id) }}" target="_blank" rel="noopener noreferrer">PDF</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif

  <form id="lcForm" method="post" action="{{ $saveUrl }}">
    @csrf
    <input type="hidden" name="rider_id" value="{{ $rider->id }}">
    <input type="hidden" name="expense_account_id" value="{{ $accountId }}">

    <div class="lc-sec">
      <div class="lc-hd"><span>Contract Information</span></div>
      <div class="lc-g">
        <div class="lc-f"><label class="l">Contract Type</label><input name="contract_type" value="{{ $d['contract_type'] }}"></div>
        <div class="lc-f"><label class="l">Work Permit Type</label>
          <select name="work_permit_type">
            @foreach(['Recruiting a worker from outside the country','Transfer from inside the country','Work permit – Family sponsored','Part-time work permit'] as $opt)
            <option @selected($d['work_permit_type']===$opt)>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f"><label class="l">Work Style</label>
          <select name="work_style">
            @foreach(['Full Work','Part Time'] as $opt)
            <option @selected($d['work_style']===$opt)>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f"><label class="l">Transaction Number</label><input name="transaction_no" value="{{ $d['transaction_no'] }}" placeholder="e.g. MB298887088AE"></div>
        <div class="lc-f"><label class="l">Job Offer No.</label><input name="job_offer_no" value="{{ $d['job_offer_no'] }}" placeholder="e.g. ST262672776AE"></div>
        <div class="lc-f"><label class="l">Contract Date</label><input type="date" name="contract_date" id="lc_contract_date" value="{{ $d['contract_date'] }}"><div class="lc-hint" id="lc_weekday"></div></div>
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>First Party – Employer</span><span class="lc-tag">🔒 Company details</span></div>
      <div class="lc-g">
        @foreach($employer as $label => $value)
          @if(!in_array($label, ['Trade License','Website'], true))
          <div class="lc-f"><label class="l">{{ $label }}</label><input class="lk" value="{{ $value }}" readonly tabindex="-1"></div>
          @endif
        @endforeach
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>Second Party – Employee</span><span class="lc-tag">🔒 Auto from Information tab</span></div>
      <div class="lc-g">
        @foreach($employee as $label => $value)
        <div class="lc-f"><label class="l">{{ $label }}</label><input class="lk" value="{{ $value }}" readonly tabindex="-1"></div>
        @endforeach
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>Article 1 – Working Days &amp; Hours</span></div>
      <div class="lc-g">
        <div class="lc-f"><label class="l">Profession</label><input name="profession" value="{{ $d['profession'] }}"></div>
        <div class="lc-f">
          <label class="l">Work Location</label>
          <div class="lc-ms" data-name="work_locations[]" data-all-label="All 7 Emirates">
            <div class="lc-msb"></div>
            <div class="lc-msm">
              <label><input type="checkbox" data-all> <b>All 7 Emirates</b></label><hr>
              @foreach($emirates as $em)
              <label><input type="checkbox" name="work_locations[]" value="{{ $em }}" {{ $checked($d['work_locations'], $em) }}> {{ $em }}</label>
              @endforeach
            </div>
          </div>
        </div>
        <div class="lc-f"><label class="l">Ordinary Working Hours</label>
          <select name="working_hours">
            @foreach(range(1,8) as $h)
            @php $lab = $h.' '.($h===1?'Hour':'Hours'); @endphp
            <option @selected($d['working_hours']===$lab)>{{ $lab }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f"><label class="l">Probation Period</label>
          <select name="probation_months">
            @foreach(range(1,6) as $m)
            <option value="{{ $m }}" @selected((int)$d['probation_months']===$m)>{{ $m }} {{ $m===1?'Month':'Months' }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f"><label class="l">Paid Annual Leave</label><input name="annual_leave" value="{{ $d['annual_leave'] }}"></div>
        <div class="lc-f">
          <label class="l">Weekly Rest</label>
          <div class="lc-ms" data-name="weekly_rest_days[]">
            <div class="lc-msb"></div>
            <div class="lc-msm">
              @foreach($weekDays as $day)
              <label><input type="checkbox" name="weekly_rest_days[]" value="{{ $day }}" {{ $checked($d['weekly_rest_days'], $day) }}> {{ $day }}</label>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>Article 2 – Contract Details</span></div>
      <div class="lc-g">
        <div class="lc-f"><label class="l">Contract Term</label>
          <select name="term_years" id="lc_term_years">
            @foreach([1,2,3] as $y)
            <option value="{{ $y }}" @selected((int)$d['term_years']===$y)>{{ $y }} {{ $y===1?'Year':'Years' }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f"><label class="l">Start Date</label><input type="date" name="start_date" id="lc_start_date" value="{{ $d['start_date'] }}"></div>
        <div class="lc-f"><label class="l">End Date</label><input class="lk" type="date" name="end_date" id="lc_end_date" value="{{ $d['end_date'] }}" readonly tabindex="-1"></div>
        <div class="lc-f"><label class="l">Notice Period</label>
          <select name="notice_months">
            @foreach([1,2,3] as $m)
            <option value="{{ $m }}" @selected((int)$d['notice_months']===$m)>{{ $m }} {{ $m===1?'Month':'Months' }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f lc-span2"><label class="l">Renewal</label><input name="renewal_text" value="{{ $d['renewal_text'] }}"></div>
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>Article 3 – Salary Details (AED / month)</span></div>
      <div class="lc-g lc-g4">
        <div class="lc-f"><label class="l">Basic Salary</label><input class="lc-sal" name="basic_salary" type="number" step="0.01" min="0" value="{{ $d['basic_salary'] }}"></div>
        <div class="lc-f"><label class="l">Housing Allowance</label><input class="lc-sal" name="housing_allowance" type="number" step="0.01" min="0" value="{{ $d['housing_allowance'] }}"></div>
        <div class="lc-f"><label class="l">Transport Allowance</label><input class="lc-sal" name="transport_allowance" type="number" step="0.01" min="0" value="{{ $d['transport_allowance'] }}"></div>
        <div class="lc-f"><label class="l">Total Salary</label><input class="tot" id="lc_total_salary" value="{{ $d['total_salary'] }}" readonly tabindex="-1"></div>
      </div>
    </div>

    <div class="lc-sec">
      <div class="lc-hd"><span>Article 4 – Additional Terms</span></div>
      <div class="lc-g">
        <div class="lc-f"><label class="l">Non-Compete Period</label>
          <select name="noncompete_period">
            @foreach(['None','6 Months','1 Year','2 Years'] as $opt)
            <option @selected($d['noncompete_period']===$opt)>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
        <div class="lc-f lc-span2">
          <label class="l">Non-Compete Area</label>
          <div class="lc-ms" data-name="noncompete_area[]" data-all-label="All 7 Emirates">
            <div class="lc-msb"></div>
            <div class="lc-msm">
              <label><input type="checkbox" data-all> <b>All 7 Emirates</b></label><hr>
              @foreach($emirates as $em)
              <label><input type="checkbox" name="noncompete_area[]" value="{{ $em }}" {{ $checked($d['noncompete_area'], $em) }}> {{ $em }}</label>
              @endforeach
            </div>
          </div>
        </div>
        <div class="lc-f"><label class="l">Training Cost (AED)</label><input name="training_cost" type="number" step="0.01" min="0" value="{{ $d['training_cost'] }}"></div>
        <div class="lc-f lc-span2"><label class="l">Refund applies if employee resigns within</label><input name="refund_period_text" value="{{ $d['refund_period_text'] }}"></div>
      </div>
    </div>

    <div class="lc-ft">
      <button type="button" class="lc-btn ghost" onclick="typeof closeRightSideModal==='function' && closeRightSideModal()">Cancel</button>
      <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="lc-btn" id="lcPrintBtn" @disabled(!$isEdit)><i class="ti ti-printer"></i>Print</button>
        <button type="button" class="lc-btn" id="lcPdfBtn" @disabled(!$isEdit)><i class="fas fa-file-pdf"></i>PDF</button>
        <button type="submit" class="lc-btn primary new" id="lcSaveBtn"><i class="ti ti-device-floppy"></i>{{ $isEdit ? 'Update Contract' : 'Save Contract' }}</button>
      </div>
    </div>
  </form>
</div>

<script>
(function () {
  var root = document.getElementById('labourContractForm');
  if (!root || root.dataset.bound === '1') return;
  root.dataset.bound = '1';

  function syncMs(ms) {
    var all = ms.querySelector('[data-all]');
    var cbs = Array.prototype.slice.call(ms.querySelectorAll('input[type="checkbox"][value]'));
    var box = ms.querySelector('.lc-msb');
    var selected = cbs.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
    if (all) {
      all.checked = selected.length === cbs.length && cbs.length > 0;
      all.indeterminate = selected.length > 0 && selected.length < cbs.length;
    }
    var allLabel = ms.getAttribute('data-all-label') || 'All';
    if (all && selected.length === cbs.length && cbs.length > 0) {
      box.innerHTML = '<span class="lc-chip">' + allLabel + '</span>';
    } else if (selected.length) {
      box.innerHTML = selected.map(function (x) { return '<span class="lc-chip">' + x + '</span>'; }).join('');
    } else {
      box.innerHTML = '<span class="lc-ph">Select…</span>';
    }
  }

  root.querySelectorAll('.lc-ms').forEach(function (ms) {
    var all = ms.querySelector('[data-all]');
    var cbs = Array.prototype.slice.call(ms.querySelectorAll('input[type="checkbox"][value]'));
    var box = ms.querySelector('.lc-msb');
    if (all) {
      all.addEventListener('change', function () {
        cbs.forEach(function (c) { c.checked = all.checked; });
        syncMs(ms);
      });
    }
    cbs.forEach(function (c) { c.addEventListener('change', function () { syncMs(ms); }); });
    box.addEventListener('click', function (e) {
      e.preventDefault();
      root.querySelectorAll('.lc-ms.open').forEach(function (o) { if (o !== ms) o.classList.remove('open'); });
      ms.classList.toggle('open');
    });
    syncMs(ms);
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.lc-ms')) {
      root.querySelectorAll('.lc-ms.open').forEach(function (o) { o.classList.remove('open'); });
    }
  });

  function weekday() {
    var v = document.getElementById('lc_contract_date').value;
    var el = document.getElementById('lc_weekday');
    if (!v) { el.textContent = ''; return; }
    el.textContent = new Date(v + 'T00:00').toLocaleDateString('en-GB', { weekday: 'long' });
  }

  function endDate() {
    var start = document.getElementById('lc_start_date').value;
    var years = parseInt(document.getElementById('lc_term_years').value, 10) || 0;
    var out = document.getElementById('lc_end_date');
    if (!start || !years) { out.value = ''; return; }
    var parts = start.split('-').map(Number);
    var e = new Date(parts[0] + years, parts[1] - 1, parts[2]);
    if (e.getMonth() !== parts[1] - 1) e.setDate(0);
    var m = String(e.getMonth() + 1).padStart(2, '0');
    var d = String(e.getDate()).padStart(2, '0');
    out.value = e.getFullYear() + '-' + m + '-' + d;
  }

  function totalSal() {
    var sum = 0;
    root.querySelectorAll('.lc-sal').forEach(function (i) { sum += parseFloat(i.value || '0') || 0; });
    document.getElementById('lc_total_salary').value = sum.toFixed(2);
  }

  document.getElementById('lc_contract_date').addEventListener('input', weekday);
  document.getElementById('lc_start_date').addEventListener('input', endDate);
  document.getElementById('lc_term_years').addEventListener('change', endDate);
  root.querySelectorAll('.lc-sal').forEach(function (i) { i.addEventListener('input', totalSal); });
  weekday(); endDate(); totalSal();

  function openUrl(url) {
    if (!url) return;
    window.open(url, '_blank', 'noopener');
  }
  document.getElementById('lcPrintBtn').addEventListener('click', function () {
    openUrl(root.dataset.printUrl);
  });
  document.getElementById('lcPdfBtn').addEventListener('click', function () {
    openUrl(root.dataset.pdfUrl);
  });

  document.getElementById('lcForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = e.target;
    var btn = document.getElementById('lcSaveBtn');
    var fd = new FormData(form);
    btn.disabled = true;
    fetch(root.dataset.saveUrl, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': form.querySelector('[name=_token]').value
      },
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok || !res.j.success) {
          alert((res.j && (res.j.message || res.j.error)) || 'Could not save contract.');
          return;
        }
        root.dataset.printUrl = res.j.print_url || '';
        root.dataset.pdfUrl = res.j.pdf_url || '';
        document.getElementById('lcPrintBtn').disabled = !root.dataset.printUrl;
        document.getElementById('lcPdfBtn').disabled = !root.dataset.pdfUrl;
        if (window.toastr) toastr.success(res.j.message || 'Saved');
        else alert(res.j.message || 'Labour contract saved.');
        if (res.j.edit_url) {
          // Reload drawer with saved contract so Print/PDF stay available
          var trigger = document.createElement('a');
          trigger.href = 'javascript:void(0);';
          trigger.className = 'show-modal-right';
          trigger.setAttribute('data-action', res.j.edit_url);
          trigger.setAttribute('data-size', 'xl');
          trigger.setAttribute('data-title', 'Labour Contract');
          document.body.appendChild(trigger);
          trigger.click();
          trigger.remove();
        }
      }).catch(function () {
        btn.disabled = false;
        alert('Could not save contract.');
      });
  });
})();
</script>
