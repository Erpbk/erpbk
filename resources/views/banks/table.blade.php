@php
   $bankColumns = array_values(array_filter(
      \App\Support\BankFormLayout::userFacingFieldKeys(),
      static fn ($col) => field_visible('bank', (string) $col)
         && ! in_array((string) $col, ['notes', 'branch_id'], true)
   ));
   $colspan = max(1, count($bankColumns) + 1);
   $listTable = $listTable ?? false;
@endphp
<table class="table{{ $listTable ? '' : ' dataTable' }}" id="dataTableBuilder">
   <thead>
      <tr id="rlHead">
         @foreach($bankColumns as $col)
            @php $title = \App\Support\BankFormLayout::labelForFieldKey($col); @endphp
            <th title="{{ $title }}" class="sorting" data-k="{{ $col }}" tabindex="0">{{ $title }}<span class="ar">⇅</span></th>
         @endforeach
         <th class="nosort" tabindex="0">Actions</th>
      </tr>
   </thead>
   <tbody id="rlBody">
      @forelse($data as $r)
      @php $bankPendingDeletion = record_is_pending_deletion($r); @endphp
      <tr @class([
         'text-center' => true,
         'table-warning' => $bankPendingDeletion,
      ]) data-id="{{ $r->id }}">
         @foreach($bankColumns as $col)
            @php
              $isNarration = in_array($col, ['notes', 'narration', 'description'], true)
                || str_contains(strtolower((string) \App\Support\BankFormLayout::labelForFieldKey($col)), 'narration');
            @endphp
            <td @class(['desc' => $isNarration, 'text-start' => $isNarration])>
               @if($col === 'name')
                  <a href="{{ route('bank.ledger', $r->id) }}" class="text-primary">{{ $r->name }}</a>
                  @include('delete_requests._pending_badge', ['model' => $r])
               @elseif($col === 'status')
                  @if($r->status == 1)
                     <span class="chq-st bank-active">Active</span>
                  @else
                     <span class="chq-st bank-inactive">Inactive</span>
                  @endif
               @elseif($col === 'branch_id')
                  {{ $r->branch_name ?? $r->branch_id }}
               @else
                  {{ data_get($r, $col) ?: '-' }}
               @endif
            </td>
         @endforeach
         <td>
            @if($bankPendingDeletion)
               <span class="text-muted small pending-deletion-lock"><i class="ti ti-lock me-1"></i>Locked</span>
            @else
            <div class="dropdown">
               <button class="rl-dots" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}">
                  @include('layouts.partials.module_contract_action', [
                     'module' => 'cash_banks',
                     'recordId' => $r->id,
                  ])
                  @can('cash_&_banks_banks_view')
                     <a href="{{ route('bank.ledger', $r->id) }}" target="_blank" class="dropdown-item waves-effect">
                        <i class="fa fa-eye my-1"></i> View
                     </a>
                  @endcan
                  @can('cash_&_banks_banks_edit')
                     <a href="{{ route('banks.edit', $r->id) }}" class="dropdown-item waves-effect">
                        <i class="fa fa-edit my-1"></i> Edit
                     </a>
                  @endcan
                  @can('cash_&_banks_banks_delete')
                     <a href="javascript:void(0);" class="dropdown-item waves-effect"
                        data-delete-url="{{ route('bank.delete', $r->id) }}"
                        onclick="confirmDelete(this.dataset.deleteUrl)">
                        <i class="fa fa-trash my-1"></i> Delete
                     </a>
                  @endcan
               </div>
            </div>
            @endif
         </td>
      </tr>
      @empty
      <tr>
         <td colspan="{{ $colspan }}" class="rl-empty text-center">No banks found</td>
      </tr>
      @endforelse
   </tbody>
</table>
@if(!$listTable)
@if(method_exists($data, 'links'))
    {!! $data->links('components.global-pagination') !!}
@endif
@include('delete_requests._pending_table_script', ['items' => $data])
@endif
