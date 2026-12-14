@php
  $ajaxFragment = $ajaxFragment ?? false;
@endphp
@if(!$ajaxFragment)
<table class="table" id="dataTableBuilder">
   <thead>
      <tr id="rlHead">
         <th title="Inv Date" class="sorting" data-k="inv_date" tabindex="0">Inv Date<span class="ar">⇅</span></th>
         <th title="Inv Id" class="sorting" data-k="inv_id" tabindex="0">Inv Id<span class="ar">⇅</span></th>
         <th title="Billing Month" class="sorting" data-k="billing_month" tabindex="0">Billing Month<span class="ar">⇅</span></th>
         <th title="Supplier" class="sorting" data-k="supplier" tabindex="0">Supplier<span class="ar">⇅</span></th>
         <th title="Garage" class="sorting" data-k="garage" tabindex="0">Garage<span class="ar">⇅</span></th>
         <th title="Description" class="sorting" data-k="descriptions" tabindex="0">Description<span class="ar">⇅</span></th>
         <th title="Amount" class="sorting" data-k="total_amount" tabindex="0">Amount<span class="ar">⇅</span></th>
         <th class="nosort" tabindex="0">Actions</th>
      </tr>
   </thead>
   <tbody id="rlBody">
@endif
      @forelse($data as $r)
      @php $invoicePendingDeletion = record_is_pending_deletion($r); @endphp
      <tr class="text-center {{ $invoicePendingDeletion ? 'table-warning' : '' }}" data-id="{{ $r->id }}">
         <td>{{ $r->inv_date?->format('d M Y') ?? '—' }}</td>
         <td class="name text-start">
            <div class="rl-nmw">
               <a href="javascript:void(0);" class="emp-name-link show-modal-right" data-size="xl"
                  data-action="{{ route('supplierInvoices.show', $r->id) }}">{{ $r->inv_id }}</a>
               @include('delete_requests._pending_badge', ['model' => $r])
            </div>
         </td>
         <td>{{ $r->billing_month?->format('M-Y') ?? '—' }}</td>
         <td class="text-start">{{ $r->supplier?->name ?? '—' }}</td>
         <td>{{ $r->garage?->name ?? '—' }}</td>
         <td class="text-start">{{ $r->descriptions ?: 'N/A' }}</td>
         <td>{{ $r->total_amount !== null ? number_format((float) $r->total_amount, 2) : 'N/A' }}</td>
         <td>
            @if($invoicePendingDeletion)
               <span class="text-muted small">Locked</span>
            @else
            <div class="dropdown">
               <button class="rl-dots" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}">
                  @can('suppliers_invoices_view')
                  <a href="{{ route('supplierInvoices.show', $r->id) }}" target="_blank" class="dropdown-item waves-effect">
                     <i class="fa fa-eye my-1"></i> View
                  </a>
                  @endcan
                  @can('suppliers_invoices_edit')
                  <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Edit Invoice" data-action="{{ route('supplierInvoices.edit', $r->id) }}">
                     <i class="fa fa-edit my-1"></i> Edit
                  </a>
                  @endcan
                  @can('suppliers_invoices_delete')
                  <a href="javascript:void(0);" class="dropdown-item waves-effect"
                     onclick="confirmDelete('{{ route('supplierInvoices.delete', $r->id) }}')">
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
         <td colspan="8" class="rl-empty text-center">
            No supplier invoices match this search.
         </td>
      </tr>
      @endforelse
@if(!$ajaxFragment)
   </tbody>
</table>
@endif

@include('delete_requests._pending_table_script', ['items' => $data])
