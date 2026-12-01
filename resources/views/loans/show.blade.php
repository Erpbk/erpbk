@extends('loans.workspace')
@php
  $activeTab = $activeTab ?? 'plan';
  $pageTitle = $activeTab === 'information' ? 'Information' : 'Installment Plan';
  $canEdit = user_can('loan_edit') || auth()->user()->can('loans_edit');
  $editMode = $canEdit && (request('edit') === '1' || ($loan->status === 'draft' && $activeTab === 'information' && request('edit') !== '0'));
  $paidCount = $loan->installments->where('status', \App\Models\LoanInstallment::STATUS_PAID)->count();
  $partialCount = $loan->installments->where('status', \App\Models\LoanInstallment::STATUS_PARTIAL)->count();
  $pendingCount = $loan->installments->count() - $paidCount - $partialCount;
  $filt = request('filt', 'all');
  $next = $loan->installments->first(fn ($i) => $i->status !== \App\Models\LoanInstallment::STATUS_PAID);
  $interestLeft = $loan->installments->sum(fn ($i) => $i->remainingInterest());
  $pct = $loan->installments->count()
    ? (int) round((($paidCount + $partialCount) / $loan->installments->count()) * 100)
    : 0;
@endphp

@section('loan_content')
@if($activeTab === 'information')
  @include('loans.partials.information_panel', ['loan' => $loan, 'editMode' => $editMode, 'canEdit' => $canEdit])
@else
  <div class="lm-cards loan-module">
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
        <a class="lp-filter-pill {{ $filt==='all'?'on':'' }}" href="{{ route('loans.show', $loan->id) }}?tab=plan&filt=all">Total <b>{{ $loan->installments->count() }}</b></a>
        <a class="lp-filter-pill {{ $filt==='paid'?'on':'' }}" href="{{ route('loans.show', $loan->id) }}?tab=plan&filt=paid">Paid <b>{{ $paidCount }}</b></a>
        <a class="lp-filter-pill {{ $filt==='partial'?'on':'' }}" href="{{ route('loans.show', $loan->id) }}?tab=plan&filt=partial" style="{{ $filt==='partial'?'':'color:#c2410c;border-color:#fed7aa' }}">Partial <b>{{ $partialCount }}</b></a>
        <a class="lp-filter-pill {{ $filt==='pending'?'on':'' }}" href="{{ route('loans.show', $loan->id) }}?tab=plan&filt=pending">Pending <b>{{ $pendingCount }}</b></a>
        <span class="lm-badge muted" title="Progress">{{ $pct }}%</span>
        @if($canEdit && $loan->isEditable())
        <div class="dropdown">
          <button class="lp-filter-pill on dropdown-toggle" type="button" data-bs-toggle="dropdown">+ Installment Plan</button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('loans.createNewPlan', $loan->id) }}" onclick="return confirm('Create a new loan number with a fresh schedule for the same bank?')">New Plan</a></li>
            <li><a class="dropdown-item" href="javascript:void(0)" id="addMonthBtn">Add Month</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form action="{{ route('loans.regenerateSchedule', $loan->id) }}" method="POST" onsubmit="return confirm('Regenerate the full schedule?')">
                @csrf
                <button type="submit" class="dropdown-item">Regenerate Schedule</button>
              </form>
            </li>
          </ul>
        </div>
        <button type="button" class="lp-filter-pill text-danger border-danger" id="deleteSelectedBtn" style="display:none">Delete Selected</button>
        @elseif($canEdit && $loan->status === 'active')
        <div class="dropdown">
          <button class="lp-filter-pill on dropdown-toggle" type="button" data-bs-toggle="dropdown">+ Installment Plan</button>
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
    <div class="table-responsive">
      <table class="lm-tbl" id="scheduleTable">
        <thead>
          <tr>
            @if($canEdit && $loan->isEditable())<th><input type="checkbox" id="selAll"></th>@endif
            <th>#</th>
            <th>Due Date</th>
            <th>Payment Date</th>
            <th>Billing Month</th>
            <th>Principal</th>
            <th>Interest</th>
            <th>EMI</th>
            <th>Outstanding Principal</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          @php
            $filteredInstallments = $loan->installments->filter(function ($inst) use ($filt) {
              $st = $inst->status;
              if ($filt === 'paid') return $st === 'paid';
              if ($filt === 'partial') return $st === 'partial';
              if ($filt === 'pending') return in_array($st, ['pending', 'overdue'], true);
              return true;
            });
          @endphp
          @forelse($filteredInstallments as $inst)
          @php
            $st = $inst->status;
            $showP = $st === 'partial' ? $inst->remainingPrincipal() : (float) $inst->principal_amount;
            $showI = $st === 'partial' ? $inst->remainingInterest() : (float) $inst->interest_amount;
            $showEmi = $st === 'partial' ? $inst->remainingTotal() : (float) $inst->total_amount;
            $rowClass = $st === 'partial' ? 'part' : (($next && $next->id === $inst->id) ? 'next' : '');
            $hasPayments = in_array($st, ['paid', 'partial'], true);
          @endphp
          <tr class="{{ $rowClass }}" id="r{{ $inst->id }}" data-id="{{ $inst->id }}">
            @if($canEdit && $loan->isEditable())
            <td><input type="checkbox" class="row-sel" value="{{ $inst->id }}" {{ $st === 'paid' || $st === 'partial' ? 'disabled' : '' }}></td>
            @endif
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
                   class="btn btn-sm btn-outline-secondary show-modal"
                   style="border-radius:7px;font-weight:600"
                   data-size="xl"
                   data-title="Installment #{{ $inst->installment_no }} — Payments"
                   data-action="{{ route('loanInstallments.viewPayments', $inst->id) }}">
                  <i class="ti ti-eye me-1"></i>View
                </a>
                @endif
                @include('loans.partials.pay_installment_button', ['installment' => $inst, 'loan' => $loan])
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="11" class="text-center text-muted py-4">No installments. Save plan details or regenerate schedule.</td></tr>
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

  const selAll = document.getElementById('selAll');
  const delBtn = document.getElementById('deleteSelectedBtn');
  function syncDel() {
    const n = document.querySelectorAll('.row-sel:checked').length;
    if (delBtn) delBtn.style.display = n ? 'inline-flex' : 'none';
  }
  if (selAll) selAll.addEventListener('change', function () {
    document.querySelectorAll('.row-sel:not(:disabled)').forEach(cb => { cb.checked = selAll.checked; });
    syncDel();
  });
  document.querySelectorAll('.row-sel').forEach(cb => cb.addEventListener('change', syncDel));
  if (delBtn) {
    delBtn.addEventListener('click', function () {
      const ids = Array.from(document.querySelectorAll('.row-sel:checked')).map(c => c.value);
      if (!ids.length || !confirm('Delete selected installments?')) return;
      const fd = new FormData();
      fd.append('_token', '{{ csrf_token() }}');
      ids.forEach(id => fd.append('ids[]', id));
      fetch(@json(route('loans.deleteInstallments', $loan->id)), {
        method: 'POST', body: fd,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(r => r.json()).then(function (data) {
        if (data.success) location.reload();
        else Swal.fire({ icon: 'error', title: data.message || 'Delete failed' });
      });
    });
  }
  const addMonth = document.getElementById('addMonthBtn');
  if (addMonth) {
    addMonth.addEventListener('click', function () {
      fetch(@json(route('loans.addMonth', $loan->id)), {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      }).then(r => r.json()).then(function (data) {
        if (data.success) location.reload();
        else Swal.fire({ icon: 'error', title: data.message || 'Failed' });
      });
    });
  }
})();
</script>
@endsection
