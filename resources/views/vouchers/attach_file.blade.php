@include('vouchers.partials.voucher_form_chrome')

@php
  $__companySlug = $company_slug ?? \App\Support\CompanyRouteContext::slug();
  $uploadRouteParams = array_filter([
    'id' => $id,
    'company_slug' => $__companySlug,
  ]);
  $existingFile = $voucher->attach_file ? basename((string) $voucher->attach_file) : null;
@endphp

<form action="{{ route('voucher.fileupload', $uploadRouteParams) }}" method="POST" enctype="multipart/form-data" id="formajax">
@csrf
<input type="hidden" name="company_slug" value="{{ $__companySlug }}">
<div class="vc-voucher-form">
  <div class="vc-voucher-form__body">
    <div class="vc-voucher-form__card">
      @if($existingFile)
      <div class="mb-3">
        <a href="{{ voucher_attachment_url($voucher->attach_file) }}" class="vc-form-btn vc-form-btn--ghost" target="_blank">
          @if(in_array(strtolower(pathinfo($existingFile, PATHINFO_EXTENSION)), ['jpeg','jpg','png','gif','webp'], true))
            <i class="fa fa-file-image text-primary"></i>
          @else
            <i class="fa fa-file text-info"></i>
          @endif
          View Document
        </a>
      </div>
      @endif
      @include('partials.universal_document_upload', [
        'name' => 'attach_file',
        'label' => 'Upload Document related to the voucher',
        'required' => true,
        'inputClass' => 'form-control',
        'showHint' => true,
      ])
    </div>
  </div>
  <div class="vc-voucher-form__ft">
    <button type="button" class="vc-form-btn vc-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" name="submit" class="vc-form-btn vc-form-btn--primary">Upload</button>
  </div>
</div>
</form>
