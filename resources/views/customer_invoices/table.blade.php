
<div class="card-body table-responsive py-0" id="table-data">
   <table class="table dataTable no-footer" id="dataTableBuilder">
      <thead class="text-center">
         <tr role="row">
            <th title="Invoice Number" class="sorting" rowspan="1" colspan="1">Invoice #</th>
            <th title="Inv Date" class="sorting" rowspan="1" colspan="1">Inv Date</th>
            <th title="Billing Month" class="sorting" rowspan="1" colspan="1">Billing Month</th>
            <th title="Leasing Company" class="sorting" rowspan="1" colspan="1">Customer</th>
            <th title="Subtotal" class="sorting" rowspan="1" colspan="1">Subtotal</th>
            <th title="Vat" class="sorting" rowspan="1" colspan="1">Vat</th>
            <th title="Total Amount" class="sorting" rowspan="1" colspan="1">Total Amount</th>
            <th title="Attachments" class="sorting" rowspan="1" colspan="1">Attachments</th>
            <th title="Status" class="sorting" rowspan="1" colspan="1">Status</th>
            <th title="Action" width="150px" class="sorting_disabled" rowspan="1" colspan="1" aria-label="Action">Actions</th>
         </tr>
      </thead>
      <tbody>
         @forelse($invoices as $invoice)
         <tr class="text-center">
            <td>
               <a href="javascript:void(0);" data-action="{{ route('customer_invoices.show', $invoice) }}" data-size="xl" class="show-modal-right">
                  {{ $invoice->invoice_number ?? '-' }}
               </a>
         </td>
            <td>{{ \Carbon\Carbon::parse($invoice->inv_date)->format('d M Y') }}</td>
            <td>{{ \Carbon\Carbon::parse($invoice->billing_month)->format('M-Y') }}</td>
            <td>{{ $invoice->Customer->name ?? '-' }}</td>
            <td>{{ \App\Helpers\Currency::format($invoice->subtotal ?? 0) }}</td>
            <td>{{ \App\Helpers\Currency::format($invoice->vat ?? 0) }}</td>
            <td><strong>{{ \App\Helpers\Currency::format($invoice->total ?? 0) }}</strong></td>
            <td>
               @if($invoice->attachment)
               @php
                  $invAttachUrl = asset('storage/' . $invoice->attachment);
                  $invAttachName = basename((string) $invoice->attachment);
               @endphp
               <a href="{{ $invAttachUrl }}"
                  class="js-vc-doc-view"
                  rel="noopener"
                  data-file-url="{{ $invAttachUrl }}"
                  data-file-name="{{ $invAttachName }}"
                  data-file-meta="{{ $invoice->invoice_number ?? ('Invoice #'.$invoice->id) }}"
                  data-file-context="{{ $invoice->invoice_number ?? 'this invoice' }}">
                  <i class="fa fa-file-pdf-o"></i> View Attachment
               </a>
               @else
                  -
               @endif
            </td>
            <td>
               @if($invoice->status == 'paid' || (int) $invoice->status === 1)
                  @include('invoices.partials.status_badge', ['status' => 'paid'])
               @elseif($invoice->status == 'partially_paid' || (int) $invoice->status === 3)
                  @include('invoices.partials.status_badge', ['status' => 'partial'])
                  <small>({{ \App\Helpers\Currency::format(($invoice->total - array_sum($invoice->partial_paid_amount ?? []))) }} due)</small>
               @else
                  @include('invoices.partials.status_badge', ['status' => 'unpaid'])
               @endif
            </td>
            <td>
               <div class="dropdown">
                  <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-2 me-n1 waves-effect" type="button" id="actiondropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                     <i class="icon-base ti ti-dots icon-md text-body-secondary"></i>
                  </button>
                  <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown">
                     @canany(['customers_invoices_edit', 'bike_on_rent_invoices_edit'])
                     <a href="javascript:void(0);" data-action="{{ route('customer_invoice.edit', $invoice->id) }}" class='dropdown-item waves-effect show-modal' data-size="xl" data-title="Edit Invoice">
                        <i class="fa fa-edit mx-1 text-primary"></i> Edit
                     </a>
                     @endcanany
                     @canany(['customers_invoices_create', 'bike_on_rent_invoices_create'])
                     <a href="javascript:void(0);" data-action="{{ route('customer_invoice.clone', $invoice) }}" class='dropdown-item waves-effect show-modal' data-size="xl" data-title="Clone Invoice">
                        <i class="fa fa-copy mx-1 text-primary"></i> Clone
                     </a>
                     @endcanany
                     @canany(['customers_invoices_delete', 'bike_on_rent_invoices_delete'])
                     {!! Form::open(['route' => ['customer_invoices.destroy', $invoice], 'method' => 'DELETE', 'style' => 'display:inline;', 'id'=>'formajax']) !!}
                     {!! Form::button('<i class="fa fa-trash mx-1"></i> Delete', [
                     'type' => 'submit',
                     'class' => 'dropdown-item waves-effect border-0 bg-transparent w-100 text-start',
                     'onclick' => "return confirm('Are you sure you want to delete this invoice?');"
                     ]) !!}
                     {!! Form::close() !!}
                     @endcanany
                  </div>
               </div>
            </td>
         </tr>
         @empty
         <tr>
            <td colspan="10" class="text-center py-4 text-muted">No invoices found</td>
         </tr>
         @endforelse
      </tbody>
   </table>
</div>
@if(method_exists($invoices, 'links'))
{!! $invoices->links('components.global-pagination') !!}
@endif
