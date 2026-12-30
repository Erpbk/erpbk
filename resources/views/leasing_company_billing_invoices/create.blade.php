{!! Form::open(['route' => 'leasingCompanyBillingInvoices.store', 'id' => 'formajax', 'files' => true, 'class' => 'leasing-billing-invoice-form rider-doc-upload-form']) !!}
<input type="hidden" id="reload_page" value="0">
<input type="hidden" id="redirect_url" value="">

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
