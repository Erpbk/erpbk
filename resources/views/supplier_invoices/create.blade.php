@php
  $isOrder = ($type ?? '') === 'order';
  $formClass = 'supplier-invoice-form rider-doc-upload-form' . ($isOrder ? ' supplier-po-form' : '');
  $saveLabel = $isOrder ? 'Save Purchase Order' : 'Save Invoice';
@endphp

{!! Form::open(['route' => 'supplierInvoices.store', 'id' => 'formajax', 'class' => $formClass]) !!}

<div class="rider-doc-upload rider-dz-ui">
  @include('supplier_invoices.fields')
</div>

<div class="rider-dz-footer">
  <button type="button" class="rider-btn rider-btn-muted" data-bs-dismiss="modal">Cancel</button>
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>{{ $saveLabel }}
  </button>
</div>

{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')
@include('supplier_invoices.partials.order_form_modal_styles')
