@php
  $vf = static fn (string $f): bool => field_visible('loan', $f);
  $favoriteIds = collect($favoriteLoanIds ?? (auth()->user()->favorite_loan_ids ?? []))->map(fn ($id) => (int) $id)->all();
  $cols = 1; // Actions
  foreach (['bank_name','loan_number','principal_amount','outstanding_principal','interest_rate','interest_calculation_method','emi_amount','maturity_date','status'] as $f) {
    if ($vf($f)) $cols++;
  }
@endphp
<table class="table" id="dataTableBuilder">
  <thead>
    <tr id="rlHead">
      @if($vf('bank_name'))<th class="sorting" data-k="bank_name" tabindex="0">Lender<span class="ar">⇅</span></th>@endif
      @if($vf('loan_number'))<th class="sorting" data-k="loan_number" tabindex="0">Loan #<span class="ar">⇅</span></th>@endif
      @if($vf('principal_amount'))<th class="sorting" data-k="principal_amount" tabindex="0">Principal<span class="ar">⇅</span></th>@endif
      @if($vf('outstanding_principal'))<th class="sorting" data-k="outstanding_principal" tabindex="0">Outstanding<span class="ar">⇅</span></th>@endif
      @if($vf('interest_rate'))<th class="sorting" data-k="interest_rate" tabindex="0">Rate %<span class="ar">⇅</span></th>@endif
      @if($vf('interest_calculation_method'))<th class="sorting" data-k="interest_calculation_method" tabindex="0">Interest<span class="ar">⇅</span></th>@endif
      @if($vf('emi_amount'))<th class="sorting" data-k="emi_amount" tabindex="0">EMI<span class="ar">⇅</span></th>@endif
      @if($vf('maturity_date'))<th class="sorting" data-k="maturity_date" tabindex="0">Maturity<span class="ar">⇅</span></th>@endif
      @if($vf('status'))<th class="sorting" data-k="status" tabindex="0">Status<span class="ar">⇅</span></th>@endif
      <th class="nosort" tabindex="0">Actions</th>
    </tr>
  </thead>
  <tbody id="rlBody">
    @forelse($data as $loan)
    @php $isFav = in_array((int) $loan->id, $favoriteIds, true); @endphp
    <tr class="text-center" data-id="{{ $loan->id }}">
      @if($vf('bank_name'))
      <td class="name text-start">
        <button type="button" class="rl-star{{ $isFav ? ' on' : '' }}" data-fav="{{ $loan->id }}" aria-label="{{ $isFav ? 'Remove from' : 'Add to' }} favorites">★</button>
        <a href="{{ route('loans.show', $loan->id) }}">{{ $loan->bank_name ?: '-' }}</a>
      </td>
      @endif
      @if($vf('loan_number'))
      <td><a href="{{ route('loans.show', $loan->id) }}">{{ $loan->loan_number }}</a></td>
      @endif
      @if($vf('principal_amount'))<td>{{ number_format($loan->principal_amount, 2) }}</td>@endif
      @if($vf('outstanding_principal'))<td>{{ number_format($loan->outstanding_principal, 2) }}</td>@endif
      @if($vf('interest_rate'))<td>{{ number_format($loan->interest_rate, 2) }}%</td>@endif
      @if($vf('interest_calculation_method'))<td>{{ $loan->interest_calculation_method_label }}</td>@endif
      @if($vf('emi_amount'))<td>{{ $loan->emi_amount ? number_format($loan->emi_amount, 2) : '-' }}</td>@endif
      @if($vf('maturity_date'))<td>{{ $loan->maturity_date ? $loan->maturity_date->format('d M Y') : '-' }}</td>@endif
      @if($vf('status'))<td>{!! $loan->lm_status_badge !!}</td>@endif
      <td>
        <div class="dropdown">
          <button class="rl-dots" type="button" id="actiondropdown_{{ $loan->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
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
    <tr>
      <td colspan="{{ $cols }}" class="rl-empty text-center">No loans match this search.</td>
    </tr>
    @endforelse
  </tbody>
</table>
@include('delete_requests._pending_table_script', ['items' => $data])
