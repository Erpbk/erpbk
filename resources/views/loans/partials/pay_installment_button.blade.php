@canany(['loans_create', 'loans_edit'])
@php
if (isset($loan) && $loan && ! $installment->relationLoaded('loan')) {
    $installment->setRelation('loan', $loan);
}
@endphp
@if($installment->canBePaid())
<a href="javascript:void(0);"
   class="btn btn-sm btn-primary show-modal"
   style="background:#2b44e6;border-color:#2b44e6;border-radius:7px;font-weight:600"
   data-size="xl"
   data-title="{{ ((float)($installment->paid_amount ?? 0) > 0.004 ? 'Balance · ' : '') }}Pay Installment #{{ $installment->installment_no }} — {{ $installment->loan?->loan_number }}"
   data-action="{{ route('loanInstallments.payForm', $installment->id) }}">
    <i class="ti ti-credit-card me-1"></i>Pay
</a>
@endif
@endcanany
