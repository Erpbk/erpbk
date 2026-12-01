<table class="table" id="dataTableBuilder">
  <thead>
    <tr id="rlHead">
      <th class="sorting" data-k="bank" tabindex="0">Bank<span class="ar">⇅</span></th>
      <th class="sorting" data-k="loan_number" tabindex="0">Loan #<span class="ar">⇅</span></th>
      <th class="sorting" data-k="installment_no" tabindex="0">Installment #<span class="ar">⇅</span></th>
      <th class="sorting" data-k="due_date" tabindex="0">Due Date<span class="ar">⇅</span></th>
      <th class="sorting" data-k="billing_month" tabindex="0">Billing Month<span class="ar">⇅</span></th>
      <th class="sorting" data-k="emi" tabindex="0">EMI<span class="ar">⇅</span></th>
      <th class="sorting" data-k="status" tabindex="0">Status<span class="ar">⇅</span></th>
      <th class="nosort" tabindex="0">Action</th>
    </tr>
  </thead>
  <tbody id="rlBody">
    @forelse($data as $inst)
    <tr class="text-center">
      <td class="name text-start">{{ $inst->loan?->bank_name ?: '-' }}</td>
      <td><a href="{{ route('loans.show', $inst->loan_id) }}">{{ $inst->loan?->loan_number }}</a></td>
      <td><span class="lm-badge muted">#{{ $inst->installment_no }}</span></td>
      <td>{{ $inst->due_date->format('d M Y') }}</td>
      <td>{{ $inst->due_date->format('M-Y') }}</td>
      <td>{{ number_format($inst->remainingTotal(), 2) }}</td>
      <td>{!! $inst->lm_status_badge !!}</td>
      <td>
        @include('loans.partials.pay_installment_button', ['installment' => $inst])
      </td>
    </tr>
    @empty
    <tr>
      <td colspan="8" class="rl-empty text-center">No upcoming installments.</td>
    </tr>
    @endforelse
  </tbody>
</table>
