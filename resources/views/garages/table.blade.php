@php
  $vf = static fn (string $f): bool => field_visible('garage', $f);
  $columns = [];
  if ($vf('name')) $columns[] = ['key' => 'name', 'title' => 'Name'];
  if ($vf('garage_type')) $columns[] = ['key' => 'garage_type', 'title' => 'Type'];
  if ($vf('contact_person')) $columns[] = ['key' => 'contact_person', 'title' => 'Contact Person'];
  if ($vf('contact_number')) $columns[] = ['key' => 'contact_number', 'title' => 'Contact Number'];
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
      @php $garagePendingDeletion = record_is_pending_deletion($r); @endphp
      <tr class="text-center {{ $garagePendingDeletion ? 'table-warning' : '' }}" data-id="{{ $r->id }}">
         @foreach($columns as $col)
         @switch($col['key'])
         @case('name')
         <td class="name text-start">
            <div class="rl-nmw">
               <a href="{{ route('garages.show', $r->id) }}" class="emp-name-link">{{ $r->name }}</a>
               @include('delete_requests._pending_badge', ['model' => $r])
            </div>
         </td>
         @break
         @case('garage_type')
         <td class="{{ ($r->garage_type ?? 'external') === 'internal' ? 'text-success' : 'text-danger' }}">
            {{ ($r->garage_type ?? 'external') === 'internal' ? 'Internal' : 'External' }}
         </td>
         @break
         @case('contact_person')
         <td>{{ $r->contact_person ?: 'N/A' }}</td>
         @break
         @case('contact_number')
         <td>{{ $r->contact_number ?: 'N/A' }}</td>
         @break
         @endswitch
         @endforeach
         <td>
            @if($garagePendingDeletion)
               <span class="text-muted small">Locked</span>
            @else
            <div class="dropdown">
               <button class="rl-dots" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}">
                  @include('layouts.partials.module_contract_action', [
                     'module' => 'garages',
                     'recordId' => $r->id,
                     'recordLabel' => ($r->name ?? 'Garage') . ' — Contracts',
                  ])
                  <a href="{{ route('garages.show', $r->id) }}" class="dropdown-item waves-effect">
                     <i class="fa fa-eye my-1"></i> View
                  </a>
                  @can('garages_garage_edit')
                  <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal"
                     data-size="xl" data-title="Edit Garage" data-action="{{ route('garages.edit', $r->id) }}">
                     <i class="fa fa-edit my-1"></i> Edit
                  </a>
                  @endcan
                  @can('garages_garage_delete')
                  <a href="javascript:void(0);" onclick="confirmDelete('{{ route('garages.delete', $r->id) }}')" class="dropdown-item waves-effect">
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
            No garages match this search.
         </td>
      </tr>
      @endforelse
@if(!$ajaxFragment)
   </tbody>
</table>
@endif

@include('delete_requests._pending_table_script', ['items' => $data])
