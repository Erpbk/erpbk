@include('vouchers.partials.voucher_form_chrome')

{!! Form::model($payment, ['route' => ['payments.update', $payment->id], 'method' => 'patch','id'=>'formajax', 'enctype' => 'multipart/form-data']) !!}
@if(!empty($fromCheques))
    {!! Form::hidden('from_cheques', 1) !!}
    @if(!empty($chequeClearEditToken))
        {!! Form::hidden('cheque_clear_edit_token', $chequeClearEditToken) !!}
    @endif
@endif

<input type="hidden" id="reload_page" value="1">

<div class="vc-voucher-form">
  <div class="vc-voucher-form__body">
    <div class="vc-voucher-form__card">
      @include('payments.fields')
      <div class="mt-3">
        @include('vouchers._custom_fields_section')
      </div>
    </div>
  </div>
  <div class="vc-voucher-form__ft">
    <button type="button" class="vc-form-btn vc-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
    {!! Form::submit('Save Payment', [
        'class' => 'vc-form-btn vc-form-btn--primary rpf-save-btn',
    ]) !!}
  </div>
</div>

@include('partials.uvf_styles')

{!! Form::close() !!}
