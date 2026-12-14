@php
  $vf = static fn (string $f): bool => field_visible('supplier', $f);
  $columns = [];
  if ($vf('name')) $columns[] = ['key' => 'name', 'title' => 'Name'];
  if ($vf('email')) $columns[] = ['key' => 'email', 'title' => 'Email'];
  if ($vf('phone')) $columns[] = ['key' => 'phone', 'title' => 'Phone'];
  if ($vf('company_name')) $columns[] = ['key' => 'company_name', 'title' => 'Company Name'];
  if ($vf('address')) $columns[] = ['key' => 'address', 'title' => 'Address'];
  $ajaxFragment = $ajaxFragment ?? false;
@endphp
@if(!$ajaxFragment)
<table class="table" id="dataTableBuilder">
   <thead>
      <tr id="rlHead">
         @foreach($columns as $col)
         <th title="{{ $col['title'] }}" class="sorting" data-k="{{ $col['key'] }}" tabindex="0">{{ $col['title'] }}<span class="ar">⇅</span></th>
         @endforeach
         <th class="nosort" tabindex="0">Actions</th>
      </tr>
   </thead>
   <tbody id="rlBody">
@endif
      @forelse($data as $r)
      @php $supplierPendingDeletion = record_is_pending_deletion($r); @endphp
      <tr class="text-center {{ $supplierPendingDeletion ? 'table-warning' : '' }}" data-id="{{ $r->id }}">
         @foreach($columns as $col)
         @switch($col['key'])
         @case('name')
         <td class="name text-start">
            <div class="rl-nmw">
               <a href="{{ route('suppliers.show', $r->id) }}" class="emp-name-link">{{ $r->name }}</a>
               @include('delete_requests._pending_badge', ['model' => $r])
            </div>
         </td>
         @break
         @case('email')
         <td>{{ $r->email ?: 'N/A' }}</td>
         @break
         @case('phone')
         <td>{{ $r->phone ?? $r->contact_number ?? 'N/A' }}</td>
         @break
         @case('company_name')
         <td>{{ $r->company_name ?? 'N/A' }}</td>
         @break
         @case('address')
         <td>{{ $r->address ?? 'N/A' }}</td>
         @break
         @endswitch
         @endforeach
         <td>
            @if($supplierPendingDeletion)
               <span class="text-muted small">Locked</span>
            @else
            <div class="dropdown">
               <button class="rl-dots" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}">
                  @include('layouts.partials.module_contract_action', [
                     'module' => 'supplier',
                     'recordId' => $r->id,
                     'recordLabel' => ($r->name ?? 'Supplier') . ' — Contracts',
                  ])
                  <a href="{{ route('suppliers.show', $r->id) }}" class="dropdown-item waves-effect">
                     <i class="fa fa-eye my-1"></i> View
                  </a>
                  @can('suppliers_supplier_edit')
                  <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal"
                     data-size="xl" data-title="Edit Supplier" data-action="{{ route('suppliers.edit', $r->id) }}">
                     <i class="fa fa-edit my-1"></i> Edit
                  </a>
                  @endcan
                  @can('suppliers_supplier_delete')
                  <a href="javascript:void(0);" onclick="confirmDelete('{{ route('suppliers.delete', $r->id) }}')" class="dropdown-item waves-effect">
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
         <td colspan="{{ count($columns) + 1 }}" class="rl-empty text-center">
            No suppliers match this search.
         </td>
      </tr>
      @endforelse
@if(!$ajaxFragment)
   </tbody>
</table>
@endif

@include('delete_requests._pending_table_script', ['items' => $data])
