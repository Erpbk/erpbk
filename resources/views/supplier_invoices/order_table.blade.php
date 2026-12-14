@php
  $ajaxFragment = $ajaxFragment ?? false;
@endphp
@if(!$ajaxFragment)
<table class="table" id="dataTableBuilder">
   <thead>
      <tr id="rlHead">
         <th title="Order Date" class="sorting" data-k="order_date" tabindex="0">Order Date<span class="ar">⇅</span></th>
         <th title="Order Id" class="sorting" data-k="inv_id" tabindex="0">Order Id<span class="ar">⇅</span></th>
         <th title="Created By" class="sorting" data-k="created_by" tabindex="0">Created By<span class="ar">⇅</span></th>
         <th title="Supplier" class="sorting" data-k="supplier" tabindex="0">Supplier<span class="ar">⇅</span></th>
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
         <td>{{ $r->order_date?->format('d M Y') ?? '—' }}</td>
         <td class="name text-start">
            <div class="rl-nmw">
               <a href="javascript:void(0);" class="emp-name-link show-modal-right" data-size="xl"
                  data-action="{{ route('supplierInvoices.show', $r->id) }}?order=1">{{ $r->inv_id }}</a>
               @include('delete_requests._pending_badge', ['model' => $r])
            </div>
         </td>
         <td>{{ $r->createdBy?->name ?? '—' }}</td>
         <td>{{ $r->supplier?->name ?? '—' }}</td>
         <td>{{ $r->descriptions ?: 'N/A' }}</td>
         <td>{{ $r->total_amount !== null ? number_format((float) $r->total_amount, 2) : 'N/A' }}</td>
         <td>
            @if($invoicePendingDeletion)
               <span class="text-muted small">Locked</span>
            @else
            <div class="dropdown">
               <button class="rl-dots" type="button" id="actiondropdown_{{ $r->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
               <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $r->id }}">
                  @can('suppliers_invoices_create')
                  @if(!$r->is_invoice)
                  <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Generate Invoice" data-action="{{ route('supplierInvoices.edit', $r->id) }}">
                     <i class="fa fa-credit-card my-1"></i> Generate Invoice
                  </a>
                  @endif
                  @endcan
                  @canany(['suppliers_invoices_view', 'suppliers_purchase_order_view'])
                  <a href="{{ route('supplierInvoices.show', $r->id) }}?order=1" target="_blank" class="dropdown-item waves-effect">
                     <i class="fa fa-eye my-1"></i> View
                  </a>
                  @endcanany
                  @canany(['suppliers_invoices_edit', 'suppliers_purchase_order_edit'])
                  <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Edit Purchase Order" data-action="{{ route('supplierInvoices.edit', $r->id) }}?order=1">
                     <i class="fa fa-edit my-1"></i> Edit
                  </a>
                  @endcanany
                  @canany(['suppliers_invoices_delete', 'suppliers_purchase_order_delete'])
                  <a href="javascript:void(0);" class="dropdown-item waves-effect"
                     onclick="confirmDelete('{{ route('supplierInvoices.delete', $r->id) }}')">
                     <i class="fa fa-trash my-1"></i> Delete
                  </a>
                  @endcanany
               </div>
            </div>
            @endif
         </td>
      </tr>
      @empty
      <tr>
         <td colspan="7" class="rl-empty text-center">
            No purchase orders match this search.
         </td>
      </tr>
      @endforelse
@if(!$ajaxFragment)
   </tbody>
</table>
@endif

@include('delete_requests._pending_table_script', ['items' => $data])
