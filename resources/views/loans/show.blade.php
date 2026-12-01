@extends('loans.workspace')
@php
  $activeTab = $activeTab ?? 'plan';
  $pageTitle = $activeTab === 'information' ? 'Information' : 'Installment Plan';
  $canEdit = user_can('loan_edit') || auth()->user()->can('loans_edit');
  $editMode = $canEdit && (request('edit') === '1' || ($loan->status === 'draft' && $activeTab === 'information' && request('edit') !== '0'));
  $paidCount = $loan->installments->where('status', \App\Models\LoanInstallment::STATUS_PAID)->count();
  $partialCount = $loan->installments->where('status', \App\Models\LoanInstallment::STATUS_PARTIAL)->count();
  $pendingCount = $loan->installments->count() - $paidCount - $partialCount;
  $next = $loan->installments->first(fn ($i) => $i->status !== \App\Models\LoanInstallment::STATUS_PAID);
  $interestLeft = $loan->installments->sum(fn ($i) => $i->remainingInterest());
  $canManagePayments = $canManagePayments ?? false;
  $installmentPayments = $installmentPayments ?? [];
@endphp

@section('loan_content')
@if($activeTab === 'information')
  @include('loans.partials.information_panel', ['loan' => $loan, 'editMode' => $editMode, 'canEdit' => $canEdit])
@else
  <div class="lm-cards">
    <div class="lm-card c-purple"><div class="l"><i class="ti ti-cash"></i>Principal</div><div class="v">{{ number_format((float)$loan->principal_amount, 2) }}</div></div>
    <div class="lm-card c-red"><div class="l"><i class="ti ti-scale"></i>Outstanding</div><div class="v red">{{ number_format((float)$loan->outstanding_principal, 2) }}</div></div>
    <div class="lm-card c-purple"><div class="l"><i class="ti ti-cash"></i>EMI</div><div class="v">{{ $loan->emi_amount ? number_format((float)$loan->emi_amount, 2) : '—' }}</div></div>
    <div class="lm-card {{ abs($coaBalance - $loan->outstanding_principal) > 0.01 && $loan->status === 'active' ? 'c-red' : 'c-pink' }}">
      <div class="l"><i class="ti ti-book"></i>COA Balance</div>
      <div class="v {{ abs($coaBalance - $loan->outstanding_principal) > 0.01 && $loan->status === 'active' ? 'red' : '' }}">
        {{ $loan->account_id ? number_format((float)$coaBalance, 2) : '—' }}
      </div>
    </div>
    <div class="lm-card c-blue">
      <div class="l"><i class="ti ti-building-bank"></i>Installments Paid</div>
      <div class="v">{{ $paidCount }} / {{ $loan->installments->count() }}</div>
      @if($partialCount)<div class="s">{{ $partialCount }} partially paid</div>@endif
    </div>
    <div class="lm-card c-teal">
      <div class="l"><i class="ti ti-percentage"></i>Interest Remaining</div>
      <div class="v">{{ number_format($interestLeft, 2) }}</div>
      <div class="s">{{ $pendingCount + $partialCount }} installments left</div>
    </div>
  </div>

  @if($loan->account_id && abs($coaBalance - $loan->outstanding_principal) > 0.01 && $loan->status === 'active')
  <p class="text-danger small mb-3"><i class="fa fa-exclamation-triangle me-1"></i>Reconciliation mismatch between COA balance and outstanding principal.</p>
  @endif

  <div class="card loan-mcard mb-3">
    <div class="loan-mhdr">
      <div class="loan-hic"><i class="ti ti-calendar"></i></div>
      <div class="loan-htt">
        <b>Installment Schedule</b>
        <span>{{ $loan->loan_number }} · {{ $loan->bank_name }}</span>
      </div>
      <div class="loan-mhdr-actions d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="loan-btn" id="loan-schedule-print" title="Print installment schedule">
          <i class="ti ti-printer"></i>Print
        </button>
        @if($canEdit && $loan->isEditable())
        <div class="dropdown loan-mhdr-dd">
          <button class="loan-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            + Installment Plan <i class="ti ti-chevron-down"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('loans.createNewPlan', $loan->id) }}" onclick="return confirm('Create a new loan number with a fresh schedule for the same bank?')">New Plan</a></li>
            <li>
              <form action="{{ route('loans.regenerateSchedule', $loan->id) }}" method="POST" onsubmit="return confirm('Regenerate the full schedule?')">
                @csrf
                <button type="submit" class="dropdown-item">Regenerate Schedule</button>
              </form>
            </li>
          </ul>
        </div>
        @elseif($canEdit && $loan->status === 'active')
        <div class="dropdown loan-mhdr-dd">
          <button class="loan-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            + Installment Plan <i class="ti ti-chevron-down"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('loans.createNewPlan', $loan->id) }}" onclick="return confirm('Create a new loan number with a fresh schedule for the same bank?')">New Plan</a></li>
          </ul>
        </div>
        @endif
        @if($loan->status === 'draft' && $canEdit)
        <form action="{{ route('loans.disburse', $loan->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Disburse this loan and post GL entries?');">
          @csrf
          <button type="submit" class="loan-btn green">Disburse Loan</button>
        </form>
        @endif
      </div>
    </div>
    <div class="loan-mbody p-0">
    <div class="rl-tbox" id="tbox">
      <table class="table" id="scheduleTable">
        <thead>
          <tr id="rlHead">
            <th class="sorting" tabindex="0">#<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Due Date<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Payment Date<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Billing Month<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Principal<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Interest<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">EMI<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Outstanding Principal<span class="ar">⇅</span></th>
            <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
            <th class="nosort" tabindex="0">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($loan->installments as $inst)
          @php
            $st = $inst->status;
            $showP = $st === 'partial' ? $inst->remainingPrincipal() : (float) $inst->principal_amount;
            $showI = $st === 'partial' ? $inst->remainingInterest() : (float) $inst->interest_amount;
            $showEmi = $st === 'partial' ? $inst->remainingTotal() : (float) $inst->total_amount;
            $rowClass = $st === 'partial' ? 'part' : (($next && $next->id === $inst->id) ? 'next' : '');
            $hasPayments = in_array($st, ['paid', 'partial'], true);
            $payRows = $hasPayments ? ($installmentPayments[(int) $inst->id] ?? []) : [];
          @endphp
          <tr class="{{ $rowClass }}" id="r{{ $inst->id }}" data-id="{{ $inst->id }}">
            <td><span class="lm-badge muted">#{{ $inst->installment_no }}</span></td>
            <td>
              @if($canEdit && $loan->isEditable() && $st === 'pending')
              <input type="date" class="form-control form-control-sm inst-field" data-field="due_date" value="{{ $inst->due_date->format('Y-m-d') }}" style="width:140px;margin:auto">
              @else
              {{ $inst->due_date->format('d M Y') }}
              @endif
            </td>
            <td>{{ $inst->paid_date ? $inst->paid_date->format('d M Y') : '—' }}</td>
            <td>{{ $inst->due_date->format('M-Y') }}</td>
            <td>
              @if($canEdit && $loan->isEditable() && $st === 'pending')
              <input type="number" step="0.01" class="form-control form-control-sm inst-field" data-field="principal_amount" value="{{ number_format((float)$inst->principal_amount, 2, '.', '') }}" style="width:100px;margin:auto">
              @else
              {{ number_format($showP, 2) }}
              @endif
            </td>
            <td>
              @if($canEdit && $loan->isEditable() && $st === 'pending')
              <input type="number" step="0.01" class="form-control form-control-sm inst-field" data-field="interest_amount" value="{{ number_format((float)$inst->interest_amount, 2, '.', '') }}" style="width:100px;margin:auto">
              @else
              {{ number_format($showI, 2) }}
              @endif
            </td>
            <td>{{ number_format($showEmi, 2) }}</td>
            <td>{{ number_format($inst->outstandingPrincipalAfter(), 2) }}</td>
            <td>{!! $inst->lm_status_badge !!}</td>
            <td>
              <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-center">
                @if($hasPayments)
                <a href="javascript:void(0);"
                   class="btn btn-sm btn-outline-primary lp-view-payments"
                   style="border-radius:7px;font-weight:600"
                   data-expand="{{ $inst->id }}"
                   aria-expanded="false">
                  <i class="ti ti-eye me-1"></i>View
                </a>
                <script type="application/json" class="pay-json" id="payjson{{ $inst->id }}">@json($payRows)</script>
                @endif
                @include('loans.partials.pay_installment_button', ['installment' => $inst, 'loan' => $loan])
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="11" class="rl-empty text-center">No installments. Save plan details or regenerate schedule.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    </div>
  </div>
@endif
@endsection

@section('loan_footer')
@if($activeTab === 'information' && $canEdit)
  @if($editMode)
  <button type="button" class="loan-btn" onclick="location.href='{{ route('loans.show', $loan->id) }}?tab=information'">Cancel</button>
  <button type="submit" form="loanInfoForm" class="loan-btn green"><i class="ti ti-check"></i> Save</button>
  @else
  <a href="{{ route('loans.show', $loan->id) }}?tab=information&edit=1" class="loan-btn"><i class="ti ti-pencil"></i> Edit</a>
  @endif
@endif
@endsection

@section('loan_page_script')
<script>
(function () {
  const updateUrl = @json(route('loans.updateInstallment', ['id' => $loan->id, 'installmentId' => 0]));
  const canManagePayments = @json((bool) $canManagePayments);
  const money = function (n) {
    const v = Number(n || 0);
    return v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };
  const esc = function (s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  };

  document.querySelectorAll('.inst-field').forEach(function (inp) {
    inp.addEventListener('change', function () {
      const tr = this.closest('tr');
      const id = tr.getAttribute('data-id');
      const fd = new FormData();
      fd.append('_token', '{{ csrf_token() }}');
      fd.append(this.dataset.field, this.value);
      fetch(updateUrl.replace(/\/0$/, '/' + id), {
        method: 'POST',
        body: fd,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(r => r.json()).then(function (data) {
        if (!data.success) Swal.fire({ icon: 'error', title: data.message || 'Save failed' });
      });
    });
  });

  function closePaymentExpands(exceptId) {
    document.querySelectorAll('#scheduleTable tr.exp').forEach(function (row) {
      if (exceptId && row.getAttribute('data-parent') === String(exceptId)) return;
      row.remove();
    });
    document.querySelectorAll('.lp-view-payments').forEach(function (btn) {
      if (exceptId && btn.getAttribute('data-expand') === String(exceptId)) return;
      btn.classList.remove('active');
      btn.setAttribute('aria-expanded', 'false');
    });
  }

  document.querySelectorAll('.lp-view-payments').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = this.getAttribute('data-expand');
      const tr = this.closest('tr');
      if (!tr) return;
      const next = tr.nextElementSibling;
      if (next && next.classList.contains('exp') && next.getAttribute('data-parent') === String(id)) {
        next.remove();
        this.classList.remove('active');
        this.setAttribute('aria-expanded', 'false');
        return;
      }

      closePaymentExpands(id);

      let pays = [];
      const raw = document.getElementById('payjson' + id);
      if (raw) {
        try { pays = JSON.parse(raw.textContent || '[]'); } catch (e) { pays = []; }
      }

      const cols = tr.children.length;
      const body = pays.length
        ? pays.map(function (p) {
            const voucherLink =
              '<a href="javascript:void(0);" class="text-primary show-voucher-panel"' +
              ' data-action="' + esc(p.voucher_url) + '"' +
              ' data-title="Voucher # ' + esc(p.voucher_label) + '"' +
              ' data-collapse-sidebar="1">' + esc(p.voucher_label) + '</a>';
            const editBtn = canManagePayments
              ? ('<a href="javascript:void(0);" class="btn btn-sm btn-outline-primary show-modal"' +
                 ' title="Edit payment" data-size="xl"' +
                 ' data-title="Edit Payment"' +
                 ' data-action="' + esc(p.edit_url) + '"><i class="ti ti-pencil"></i></a>')
              : '<span class="text-muted">—</span>';
            return '<tr>' +
              '<td>' + esc(p.date) + '</td>' +
              '<td>' + voucherLink + '</td>' +
              '<td>' + esc(p.bank_name || '—') + '</td>' +
              '<td class="text-end fw-semibold">' + money(p.total) + '</td>' +
              '<td class="text-start">' + esc(p.remarks || '—') + '</td>' +
              '<td>' + editBtn + '</td>' +
              '</tr>';
          }).join('')
        : '<tr><td colspan="6" class="text-muted">No payments recorded for this installment.</td></tr>';

      const e = document.createElement('tr');
      e.className = 'exp';
      e.setAttribute('data-parent', id);
      e.innerHTML =
        '<td colspan="' + cols + '"><div class="expw"><table style="width:100%;border-collapse:collapse">' +
        '<thead><tr>' +
        '<th>Payment Date</th><th>Voucher</th><th>Bank</th>' +
        '<th>Amount</th><th>Narration</th><th>Action</th>' +
        '</tr></thead><tbody>' + body + '</tbody></table></div></td>';
      tr.after(e);
      this.classList.add('active');
      this.setAttribute('aria-expanded', 'true');
    });
  });

  const printBtn = document.getElementById('loan-schedule-print');
  if (printBtn) {
    printBtn.addEventListener('click', function () {
      const table = document.getElementById('scheduleTable');
      if (!table) return;
      const clone = table.cloneNode(true);
      clone.querySelectorAll('input[type="checkbox"], .inst-field, .lp-view-payments, script, .dropdown, .btn, tr.exp').forEach(function (n) {
        n.remove();
      });
      const headRow = clone.querySelector('thead tr');
      if (headRow && /action/i.test((headRow.lastElementChild && headRow.lastElementChild.textContent) || '')) {
        headRow.removeChild(headRow.lastElementChild);
        clone.querySelectorAll('tbody tr').forEach(function (tr) {
          if (tr.lastElementChild) tr.removeChild(tr.lastElementChild);
        });
      }
      const title = @json('Installment Schedule — ' . ($loan->loan_number ?? ''));
      const subtitle = @json(($loan->loan_number ?? '') . ' · ' . ($loan->bank_name ?? ''));
      const w = window.open('', '_blank', 'noopener,noreferrer,width=1100,height=800');
      if (!w) return;
      w.document.write(
        '<!DOCTYPE html><html><head><title>' + esc(title) + '</title>' +
        '<style>body{font-family:Inter,Segoe UI,sans-serif;color:#1e293b;padding:24px}' +
        'h1{font-size:18px;margin:0 0 4px}p{margin:0 0 16px;color:#64748b;font-size:13px}' +
        'table{width:100%;border-collapse:collapse;font-size:12px}' +
        'th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:center}' +
        'th{background:#dbeafe;color:#1e3a8a;font-size:11px;text-transform:uppercase}' +
        '@media print{body{padding:0}}</style></head><body>' +
        '<h1>Installment Schedule</h1>' +
        '<p>' + esc(subtitle) + '</p>' +
        clone.outerHTML +
        '<script>window.onload=function(){window.focus();window.print();}<\/script>' +
        '</body></html>'
      );
      w.document.close();
    });
  }
})();
</script>
@endsection
