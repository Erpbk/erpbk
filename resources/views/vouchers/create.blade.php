@include('vouchers.partials.voucher_form_chrome')

{!! Form::model($vouchers,['route' => 'vouchers.store', 'id'=>'formajax', 'enctype' => 'multipart/form-data']) !!}
<input type="hidden" id="reload_page" value="1">

<div class="vc-voucher-form">
  <div class="vc-voucher-form__body">
    <div class="vc-voucher-form__card">
      @include('vouchers.fields')
    </div>
  </div>
  <div class="vc-voucher-form__ft">
    <button type="button" class="vc-form-btn vc-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
    {!! Form::submit('Save Voucher', ['class' => 'vc-form-btn vc-form-btn--primary', 'onclick' => 'if(typeof getTotal===\'function\'){getTotal();}']) !!}
  </div>
</div>
@include('partials.uvf_styles')

{!! Form::close() !!}
