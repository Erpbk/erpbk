{{-- Soft-nav fragment hook: future partials return this view alone. --}}
@php
  $allRows = $rows->flatten(1);
  $totInterest = $allRows->sum('interest_amount');
@endphp
<div data-soft-nav-fragment="loans-interest-summary">
  <div class="rl-tbox" id="tbox">
    <table class="table" id="dataTableBuilder">
      <thead>
        <tr id="rlHead">
          <th class="sorting" data-k="bank" tabindex="0">Bank<span class="ar">⇅</span></th>
          <th class="sorting" data-k="loan" tabindex="0">Loan<span class="ar">⇅</span></th>
          <th class="sorting" data-k="installment" tabindex="0">Installment<span class="ar">⇅</span></th>
          <th class="sorting" data-k="paid_date" tabindex="0">Paid Date<span class="ar">⇅</span></th>
          <th class="sorting" data-k="billing_month" tabindex="0">Billing Month<span class="ar">⇅</span></th>
          <th class="sorting" data-k="interest" tabindex="0">Interest<span class="ar">⇅</span></th>
        </tr>
      </thead>
      <tbody id="rlBody">
        @forelse($allRows as $inst)
        <tr class="text-center">
          <td class="name text-start">{{ $inst->loan?->bank_name ?: 'Unknown' }}</td>
          <td><a href="{{ route('loans.show', $inst->loan_id) }}">{{ $inst->loan?->loan_number }}</a></td>
          <td><span class="lm-badge muted">#{{ $inst->installment_no }}</span></td>
          <td>{{ $inst->paid_date?->format('d M Y') }}</td>
          <td>{{ $inst->paid_date?->format('M-Y') }}</td>
          <td>{{ number_format((float) $inst->interest_amount, 2) }}</td>
        </tr>
        @empty
        <tr>
          <td colspan="6" class="rl-empty text-center">No interest payments in this period.</td>
        </tr>
        @endforelse
        @if($allRows->isNotEmpty())
        <tr class="text-center lm-subtotal">
          <td colspan="5" class="text-end"><strong>Total</strong></td>
          <td><strong>{{ number_format((float) $totInterest, 2) }}</strong></td>
        </tr>
        @endif
      </tbody>
    </table>
  </div>
</div>
