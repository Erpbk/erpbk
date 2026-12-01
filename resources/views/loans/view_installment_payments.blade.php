@php
  $loan = $installment->loan;
@endphp
<div class="card-body">
  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <div class="small text-muted">Installment</div>
      <div class="fw-semibold">#{{ $installment->installment_no }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Due Date</div>
      <div class="fw-semibold">{{ $installment->due_date?->format('d M Y') ?: '—' }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Status</div>
      <div>{!! $installment->status_badge !!}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Paid Date</div>
      <div class="fw-semibold">{{ $installment->paid_date?->format('d M Y') ?: '—' }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Principal</div>
      <div class="fw-semibold">{{ number_format((float) $installment->principal_amount, 2) }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Interest</div>
      <div class="fw-semibold">{{ number_format((float) $installment->interest_amount, 2) }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">EMI</div>
      <div class="fw-semibold">{{ number_format((float) $installment->total_amount, 2) }}</div>
    </div>
    <div class="col-md-3">
      <div class="small text-muted">Paid / Remaining</div>
      <div class="fw-semibold">
        {{ number_format((float) ($installment->paid_amount ?? 0), 2) }}
        <span class="text-muted">/</span>
        {{ number_format($installment->remainingTotal(), 2) }}
      </div>
    </div>
    <div class="col-md-6">
      <div class="small text-muted">Loan</div>
      <div class="fw-semibold">{{ $loan?->loan_number }} · {{ $loan?->bank_name }}</div>
    </div>
    <div class="col-md-6">
      <div class="small text-muted">Paid Principal / Interest</div>
      <div class="fw-semibold">
        {{ number_format((float) ($installment->paid_principal ?? 0), 2) }}
        <span class="text-muted">/</span>
        {{ number_format((float) ($installment->paid_interest ?? 0), 2) }}
      </div>
    </div>
  </div>

  <h6 class="mb-2">Payments</h6>
  <div class="table-responsive">
    <table class="table table-bordered table-sm mb-0">
      <thead class="table-light text-center">
        <tr>
          <th>#</th>
          <th>Payment Date</th>
          <th>Voucher</th>
          <th>Bank</th>
          <th class="text-end">Principal</th>
          <th class="text-end">Interest</th>
          <th class="text-end">Late</th>
          <th class="text-end">Amount</th>
          <th>Narration</th>
          <th style="width:70px">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($payments as $i => $payment)
        <tr>
          <td class="text-center">{{ $i + 1 }}</td>
          <td class="text-center">{{ $payment->date }}</td>
          <td class="text-center">
            <a href="{{ route('vouchers.show', $payment->voucher->id) }}" target="_blank">{{ $payment->voucher->trans_code }}</a>
          </td>
          <td>{{ $payment->bank_name }}</td>
          <td class="text-end">{{ number_format($payment->principal, 2) }}</td>
          <td class="text-end">{{ number_format($payment->interest, 2) }}</td>
          <td class="text-end">{{ number_format($payment->late_charges, 2) }}</td>
          <td class="text-end fw-semibold">{{ number_format($payment->total, 2) }}</td>
          <td>{{ $payment->remarks ?: '—' }}</td>
          <td class="text-center">
            @if($canManagePayments)
            <a href="javascript:void(0);"
               class="btn btn-sm btn-outline-primary show-modal"
               title="Edit payment"
               data-size="xl"
               data-title="Edit Payment — EMI #{{ $installment->installment_no }}"
               data-action="{{ route('loanInstallments.editPayment', ['installmentId' => $installment->id, 'voucherId' => $payment->voucher->id]) }}">
              <i class="ti ti-pencil"></i>
            </a>
            @else
            <span class="text-muted">—</span>
            @endif
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="10" class="text-center text-muted py-3">No payments recorded for this installment.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="action-btn">
  <button type="button" class="btn btn-default" data-bs-dismiss="modal">Close</button>
</div>
