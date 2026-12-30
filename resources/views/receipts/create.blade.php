@include('vouchers.partials.voucher_form_chrome')

{!! Form::model($receipt, ['route' => 'receipts.store','id'=>'formajax', 'enctype' => 'multipart/form-data']) !!}

<input type="hidden" id="reload_page" value="1">

<div class="vc-voucher-form">
  <div class="vc-voucher-form__body">
    <div class="vc-voucher-form__card">
      @include('receipts.fields2')
      <div class="mt-3">
        @include('vouchers._custom_fields_section')
      </div>
    </div>
  </div>
  <div class="vc-voucher-form__ft">
    <button type="button" class="vc-form-btn vc-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
    {!! Form::submit('Save Receipt', [
        'class' => 'vc-form-btn vc-form-btn--primary rpf-save-btn',
    ]) !!}
  </div>
</div>

@include('partials.uvf_styles')

{!! Form::close() !!}
