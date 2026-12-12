@include('vouchers.partials.voucher_form_chrome')

<form action="{{route('voucher.import')}}" method="POST" enctype="multipart/form-data" id="formajax">
  <div class="vc-voucher-form">
    <div class="vc-voucher-form__body">
      <div class="vc-voucher-form__card">
        <div class="mb-3">
          <a href="{{url('sample/voucher_debit_sample.xlsx')}}" class="vc-form-btn vc-form-btn--ghost" download="Voucher Debit Sample">
            <i class="fa fa-file-download"></i> Download Sample File
          </a>
        </div>
        <div class="mb-3">
          <label class="rpf-label" for="payment_type">Credit Account</label>
          {!! Form::select('payment_from',App\Models\Accounts::customDropdown([1042,1118,1238,1005,1135,2172,1719]),null ,['class' => 'form-control form-select ','id'=>'payment_type']) !!}
          <div class="rl-note mt-1" style="font-size:12px;color:#64748b;">Select credit account carefully.</div>
        </div>
        <div>
          <label class="rpf-label" for="vc_legacy_import_file">Select file for Debit</label>
          <input type="file" name="file" id="vc_legacy_import_file" class="form-control" />
        </div>
      </div>
    </div>
    <div class="vc-voucher-form__ft">
      <button type="button" class="vc-form-btn vc-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" name="submit" class="vc-form-btn vc-form-btn--primary">Start Import</button>
    </div>
  </div>
</form>
