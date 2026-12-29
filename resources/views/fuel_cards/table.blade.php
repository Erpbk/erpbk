@php
   $vf = static fn (string $f): bool => field_visible('fuel', $f);
   $colCount = 3;
   if ($vf('card_number')) $colCount++;
   if ($vf('fuel_company_id')) $colCount++;
   if ($vf('status')) $colCount++;
@endphp
<table class="table" id="dataTableBuilder">
   <thead class="text-center">
      <tr id="rlHead" role="row">
         @if($vf('card_number'))<th title="Number">Card Number</th>@endif
         @if($vf('fuel_company_id'))<th title="Fuel company">Fuel company</th>@endif
         <th title="Assigned To">Assigned To</th>
         <th title="Bike">Bike</th>
         @if($vf('status'))<th title="Status">Status</th>@endif
         <th title="Action" width="120px" class="nosort">Actions</th>
      </tr>
   </thead>
   <tbody id="rlBody">
      @forelse($data as $r)
      @php
         $r->rider?->loadMissing('bikes');
      @endphp
      <tr class="text-center{{ record_is_pending_deletion($r) ? ' table-warning' : '' }}" data-id="{{ $r->id }}">
         @if($vf('card_number'))<td>
            <a href="{{ route('fuelCards.show' , $r->id)}}" >
               {{$r->card_number}}
            </a>
            @include('delete_requests._pending_badge', ['model' => $r])
         </td>@endif
         @if($vf('fuel_company_id'))<td>{{ $r->fuelCompany?->name ?? '—' }}</td>@endif
         <td class="name text-start">
            @if($r->rider)
            <div class="fc-assigned-to">
               <x-entity-name-link
                  :name="$r->rider->name"
                  :code="$r->rider->rider_id"
                  :image-name="$r->rider->image_name ?? null"
                  :href="route('riders.show', $r->rider->id)"
                  target="_blank"
               />
               @if($r->assigneeIsAbsconded())
                  <span class="badge bg-label-danger">Absconded</span>
               @endif
               @if($r->hasNoVehicleAssigned())
                  <span class="badge bg-label-warning">No Vehicle Assigned</span>
               @endif
               @if($r->vehicleChanged())
                  <span class="badge bg-label-danger">Vehicle Changed</span>
                  <a href="javascript:void(0);"
                     data-size="lg"
                     data-title="Update Bike Assignment"
                     data-action="{{ route('fuelCards.update_assignment', $r->id) }}"
                     class="show-modal btn btn-danger btn-sm fc-clickme">
                     Click me
                  </a>
               @endif
            </div>
            @else
            -
            @endif
         </td>
         <td><a @if($r->rider?->bikes) href="{{ route('bikes.show', $r->rider->bikes->id) }}" target="_blank" @else href="javascript:void(0);" @endif>{{ $r->rider?->bikes ? (($r->rider->bikes->emirates ?? '') . '-' . ($r->rider->bikes->plate ?? '')) : '-' }}</a></td>
         @if($vf('status'))<td>
            @php $cardStatus = \App\Models\FuelCards::statusDisplay($r->status); @endphp
            <span class="badge {{ $cardStatus['badge'] }}">{{ $cardStatus['label'] }}</span>
         </td>@endif
         <td style="position: relative;">
            @php $cardPendingDeletion = record_is_pending_deletion($r); @endphp
            @if($cardPendingDeletion)
               <span class="text-muted small pending-deletion-lock"><i class="ti ti-lock me-1"></i>Locked</span>
            @else
            <div class="dropdown">
               <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-2 me-n1 waves-effect" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="visibility: visible !important; display: inline-block !important;">
                  <i class="icon-base ti ti-dots icon-md text-body-secondary"></i>
               </button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}" style="z-index: 1050;">
                  @include('layouts.partials.module_contract_action', [
                     'module' => 'fuel_cards',
                     'recordId' => $r->id,
                  ])
                  @canany(['fuel_cards_assign_create', 'fuel_cards_assign_edit'])
                     @if(!$r->assigned_to)
                        @if($r->status === \App\Models\FuelCards::STATUS_LOST)
                           <span class="dropdown-item text-muted" title="A lost card cannot be assigned.">
                              <i class="ti ti-alert-triangle my-1"></i>Lost
                           </span>
                        @elseif($r->status === \App\Models\FuelCards::STATUS_DEACTIVATED)
                           <span class="dropdown-item text-muted" title="Activate this card before assigning it.">
                              <i class="ti ti-ban my-1"></i>Deactivated
                           </span>
                        @else
                        <a href="javascript:void(0);" data-size="lg" data-title="Assign Fuel Card" data-action="{{ route('fuelCards.assign', $r->id) }}" class='show-modal dropdown-item waves-effect'>
                           <i class="ti ti-gas-station my-1"></i>Assign
                        </a>
                        @endif
                     @else
                        <a href="javascript:void(0);" data-size="lg" data-title="Return Fuel Card" data-action="{{ route('fuelCards.return', $r->id) }}" class='dropdown-item waves-effect show-modal'>
                           <i class="fa fa-undo my-1"></i>Return
                        </a>
                        @can('fuel_cards_card_edit')
                        <a href="javascript:void(0);" data-size="xl" data-title="Charge Rider For Lost Card" data-action="{{ route('fuelCards.chargeLost', $r->id) }}" class='dropdown-item waves-effect show-modal text-danger'>
                           <i class="ti ti-alert-triangle my-1"></i>Charge Lost
                        </a>
                        @endcan
                     @endif
                  @endcanany
                  @can('fuel_cards_card_edit')
                     <a href="javascript:void(0);" class='dropdown-item waves-effect show-modal' data-size="lg" data-title="Update Card Details" data-action="{{ route('fuelCards.edit', $r->id) }}">
                        <i class="fa fa-edit my-1"></i> Edit
                     </a>
                  @endcan
                  @can('fuel_cards_card_delete')
                  <a href="#" class='dropdown-item waves-effect' 
                    onclick="confirmDelete('{{route('fuelCards.destroy', $r->id) }}')">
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
         <td colspan="{{ $colCount }}" class="rl-empty text-muted py-4"><span class="rl-empty-msg">No Fuel Cards found.</span></td>
      </tr>
      @endforelse
   </tbody>
</table>
@include('delete_requests._pending_table_script', ['items' => $data])
