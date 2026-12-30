{!! Form::model($invoice, ['route' => ['leasingCompanyBillingInvoices.update', $invoice->id], 'method' => 'put', 'id' => 'formajax', 'files' => true, 'class' => 'leasing-billing-invoice-form rider-doc-upload-form']) !!}

<div class="rider-doc-upload rider-dz-ui">
    @include('leasing_company_billing_invoices.fields')
</div>

<div class="rider-dz-footer">
  <button type="button" class="rider-btn rider-btn-muted" data-bs-dismiss="modal">Cancel</button>
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>Save Invoice
  </button>
</div>

{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')
@include('leasing_company_billing_invoices.partials.form_modal_styles')
