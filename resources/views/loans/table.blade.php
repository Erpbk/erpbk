@php
  $vf = static fn (string $f): bool => field_visible('loan', $f);
  $favoriteIds = collect($favoriteLoanIds ?? (auth()->user()->favorite_loan_ids ?? []))->map(fn ($id) => (int) $id)->all();
@endphp
<table class="lm-tbl" id="dataTableBuilder">
  <thead>
    <tr>
      @if($vf('bank_name'))<th>Lender</th>@endif
      @if($vf('loan_number'))<th>Loan #</th>@endif
      @if($vf('principal_amount'))<th>Principal</th>@endif
      @if($vf('outstanding_principal'))<th>Outstanding</th>@endif
      @if($vf('interest_rate'))<th>Rate %</th>@endif
      @if($vf('interest_calculation_method'))<th>Interest</th>@endif
      @if($vf('emi_amount'))<th>EMI</th>@endif
      @if($vf('maturity_date'))<th>Maturity</th>@endif
      @if($vf('status'))<th>Status</th>@endif
      <th width="80">Actions</th>
    </tr>
  </thead>
  <tbody>
    @forelse($data as $loan)
    @php $isFav = in_array((int) $loan->id, $favoriteIds, true); @endphp
    <tr class="{{ $isFav ? 'lm-fav' : '' }}" data-id="{{ $loan->id }}">
      @if($vf('bank_name'))
      <td class="l">
        <button type="button" class="lm-star {{ $isFav ? 'on' : '' }}" data-id="{{ $loan->id }}" title="Favorite">★</button>
        <a class="lm-link" href="{{ route('loans.show', $loan->id) }}">{{ $loan->bank_name ?: '-' }}</a>
      </td>
      @endif
      @if($vf('loan_number'))
      <td><a class="lm-link" href="{{ route('loans.show', $loan->id) }}">{{ $loan->loan_number }}</a></td>
      @endif
      @if($vf('principal_amount'))<td>{{ number_format($loan->principal_amount, 2) }}</td>@endif
      @if($vf('outstanding_principal'))<td>{{ number_format($loan->outstanding_principal, 2) }}</td>@endif
      @if($vf('interest_rate'))<td>{{ number_format($loan->interest_rate, 2) }}%</td>@endif
      @if($vf('interest_calculation_method'))<td>{{ $loan->interest_calculation_method_label }}</td>@endif
      @if($vf('emi_amount'))<td>{{ $loan->emi_amount ? number_format($loan->emi_amount, 2) : '-' }}</td>@endif
      @if($vf('maturity_date'))<td>{{ $loan->maturity_date ? $loan->maturity_date->format('d M Y') : '-' }}</td>@endif
      @if($vf('status'))<td>{!! $loan->lm_status_badge !!}</td>@endif
      <td>
        <div class="dropdown d-inline-block">
          <button class="lm-dots" type="button" id="actiondropdown_{{ $loan->id }}" data-bs-toggle="dropdown" aria-expanded="false">···</button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $loan->id }}">
            @include('layouts.partials.module_contract_action', [
              'module' => 'loans',
              'recordId' => $loan->id,
            ])
            @can('loans_view')
            <a href="{{ route('loans.show', $loan->id) }}" class="dropdown-item"><i class="fa fa-eye"></i> View</a>
            @endcan
            @can('loans_edit')
            @if($loan->isEditable() || user_can('loan_edit'))
            <a href="{{ route('loans.edit', $loan->id) }}" class="dropdown-item"><i class="fa fa-edit"></i> Edit</a>
            @endif
            @endcan
            @canany(['loans_create', 'loans_edit'])
            @if($loan->status === 'draft')
            <a href="javascript:void(0);" class="dropdown-item" onclick="confirmDisburse('{{ route('loans.disburse', $loan->id) }}')">
              <i class="fa fa-check-circle text-success"></i> Disburse Loan
            </a>
            @endif
            @endcanany
            @can('loans_delete')
            @if($loan->status !== 'active')
            <a href="javascript:void(0);" class="dropdown-item" onclick="confirmDelete('{{ route('loans.destroy', $loan->id) }}')"><i class="fa fa-trash"></i> Delete</a>
            @endif
            @endcan
          </div>
        </div>
      </td>
    </tr>
    @empty
    <tr><td colspan="10" class="text-center text-muted">No loans found.</td></tr>
    @endforelse
  </tbody>
</table>
@if(method_exists($data, 'links'))
{!! $data->links('components.global-pagination') !!}
@endif
@include('delete_requests._pending_table_script', ['items' => $data])
