@php
   $vf = static fn (string $f): bool => field_visible('fuel', $f);
   $colCount = 2;
   if ($vf('trans_no')) $colCount++;
   if ($vf('trans_date')) $colCount += 2;
   if ($vf('billing_month')) $colCount++;
   if ($vf('card_no')) $colCount++;
   if ($vf('rider_id')) $colCount++;
   if ($vf('bike_no')) $colCount++;
   if ($vf('qty')) $colCount++;
   if ($vf('total')) $colCount++;
@endphp
<table class="table" id="dataTableBuilder">
   <thead class="text-center">
      <tr id="rlHead" role="row">
         @if($vf('trans_no'))<th title="Transaction Number">Transaction #</th>@endif
         @if($vf('trans_date'))<th title="Date">Date</th>@endif
         @if($vf('trans_date'))<th title="Time">Time</th>@endif
         @if($vf('billing_month'))<th title="Billing Month">Billing Month</th>@endif
         @if($vf('card_no'))<th title="Card Number">Card No</th>@endif
         @if($vf('rider_id'))<th title="Rider">Rider</th>@endif
         <th title="User Status">User Status</th>
         @if($vf('bike_no'))<th title="Bike">Bike</th>@endif
         @if($vf('qty'))<th title="Quantity">Qty</th>@endif
         @if($vf('total'))<th title="Total Amount">Amount</th>@endif
         <th title="Action" class="nosort">Actions</th>
      </tr>
   </thead>
   <tbody id="rlBody">
      @forelse($data as $r)
      <tr class="text-center{{ record_is_pending_deletion($r) ? ' table-warning' : '' }}" data-id="{{ $r->id }}">
         @if($vf('trans_no'))<td>{{ $r->trans_no }} @include('delete_requests._pending_badge', ['model' => $r])</td>@endif
         @if($vf('trans_date'))<td>{{ $r->trans_date->format('d M Y') }}</td>@endif
         @if($vf('trans_date'))<td>{{ $r->trans_date->format('h:i:s') }}</td>@endif
         @if($vf('billing_month'))<td>{{$r->billing_month->format('M-Y') ?? ''}}</td>@endif
         @if($vf('card_no'))<td><a href="{{ route('fuelCards.show', $r->card?->id ?? 0) }}" target="_blank">{{ $r->card_no ?? '-' }}</a></td>@endif
         @if($vf('rider_id'))
         <td class="name text-start">
            @if($r->rider)
            <x-entity-name-link
               :name="$r->rider->name"
               :code="$r->rider->rider_id"
               :image-name="$r->rider->image_name ?? null"
               :href="route('rider.ledger', $r->rider_id)"
               target="_blank"
            />
            @else
            -
            @endif
         </td>
         @endif
         <td>
            <span class="badge bg-{{ $r->rider_status['badge'] }}">{{ $r->rider_status['text'] }}</span>
         </td>
         @if($vf('bike_no'))<td><a @if($r->bike) href="{{ route('bikeHistories.index') }}?bike_id={{ $r->bike->id }}" target="_blank" @else href="javascript:void(0);" @endif>{{ $r->bike_no }}</a></td>@endif
         @if($vf('qty'))<td class="num">{{ $r->qty !== null ? number_format((float) $r->qty, 2) : '—' }}</td>@endif
         @if($vf('total'))<td class="num">{{$r->total ?? 'N/A' }}</td>@endif
         <td style="position: relative;">
            @if(record_is_pending_deletion($r))
               <span class="text-muted small pending-deletion-lock"><i class="ti ti-lock me-1"></i>Locked</span>
            @else
            <div class="dropdown">
               <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-2 me-n1 waves-effect" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="visibility: visible !important; display: inline-block !important;">
                  <i class="icon-base ti ti-dots icon-md text-body-secondary"></i>
               </button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}" style="z-index: 1050;">
                  @can('fuel_cards_transactions_edit')
                        <a href="javascript:void(0);" class='dropdown-item waves-effect show-modal' data-size="xl" data-title="Edit Data" data-action="{{ route('fuel_data.edit', $r->id) }}">
                           <i class="fa fa-edit my-1"></i> Edit
                        </a>
                  @endcan
                  @can('fuel_cards_transactions_delete')
                  <a href="javascript:void(0);" class='dropdown-item waves-effect delete-receipt' 
                        onclick='confirmDelete("{{route('fuel_data.destroy' , $r->id ) }}")'>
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
             <td colspan="{{ $colCount }}" class="rl-empty text-muted py-4"><span class="rl-empty-msg">No records found.</span></td>
        </tr>
      @endforelse
   </tbody>
</table>
@include('delete_requests._pending_table_script', ['items' => $data])
