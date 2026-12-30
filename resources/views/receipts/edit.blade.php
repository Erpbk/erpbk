@include('vouchers.partials.voucher_form_chrome')

{!! Form::model($receipt, ['route' => ['receipts.update', $receipt->id], 'method' => 'patch','id'=>'formajax', 'enctype' => 'multipart/form-data']) !!}
@if(!empty($fromCheques))
    {!! Form::hidden('from_cheques', 1) !!}
    @if(!empty($chequeClearEditToken))
        {!! Form::hidden('cheque_clear_edit_token', $chequeClearEditToken) !!}
    @endif
@endif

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
