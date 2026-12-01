<table class="lm-tbl">
  <thead>
    <tr>
      <th>Bank</th>
      <th>Loan #</th>
      <th>Installment #</th>
      <th>Due Date</th>
      <th>Billing Month</th>
      <th>EMI</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    @forelse($data as $inst)
    <tr>
      <td class="l">{{ $inst->loan?->bank_name ?: '-' }}</td>
      <td><a class="lm-link" href="{{ route('loans.show', $inst->loan_id) }}">{{ $inst->loan?->loan_number }}</a></td>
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
    <tr><td colspan="8" class="text-center text-muted">No upcoming installments.</td></tr>
    @endforelse
  </tbody>
</table>
@if(method_exists($data, 'links'))
{!! $data->links('components.global-pagination') !!}
@endif
