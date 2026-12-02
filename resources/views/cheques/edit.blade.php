<link rel="stylesheet" href="{{ asset('css/cheques-form.css') }}?v=20260302a">
@php
  $currencyCode = \App\Helpers\Currency::code();
  $banks = \App\Models\Banks::where('status', 1)->orderBy('name')->get();
  $accounts = \App\Models\Accounts::where('status', 1)->orderBy('name')->get();
  $isPayable = strtolower((string) ($cheque->type ?? '')) === 'payable';
  $typeValue = $isPayable ? 'payable' : 'receiveable';
  $issueDateValue = old('issue_date', $cheque->issue_date ? \Illuminate\Support\Carbon::parse($cheque->issue_date)->format('Y-m-d') : '');
  $chequeDateValue = old('cheque_date', $cheque->cheque_date ? \Illuminate\Support\Carbon::parse($cheque->cheque_date)->format('Y-m-d') : '');
  $existingAttach = trim((string) ($cheque->attachment ?? ''));
  $existingAttachUrl = $existingAttach !== '' ? storage_url('vouchers/'.$existingAttach) : null;
  $existingAttachName = $existingAttach !== '' ? basename($existingAttach) : null;
  $existingIsPdf = $existingAttach !== '' && str_ends_with(strtolower($existingAttach), '.pdf');
@endphp

<form action="{{ route('cheques.update', $cheque->id) }}" method="POST" enctype="multipart/form-data" id="formajax" class="chq-form" data-rfp-entity="cheques">
  @csrf
  @method('PUT')
  <input type="hidden" name="type" value="{{ $typeValue }}">

  <div id="chequeFormStep">
    <div class="chq-mh">
      <i class="fas fa-money-check lic"></i>
      <h3>Edit Cheque</h3>
      <small>Update cheque details</small>
      <span class="rt" id="chqTypeBadge">
        @if($isPayable)
          <i class="fas fa-arrow-up"></i> Payable
        @else
          <i class="fas fa-arrow-down"></i> Receivable
        @endif
      </span>
    </div>

    <div class="row g-0">
      <div class="col-lg-8 pe-lg-3">
        <div class="mb-field">
          <div class="seccard {{ old('is_security', $cheque->is_security) ? 'on' : '' }}" id="chqSecurityCard" role="button" tabindex="0">
            <div class="sw" aria-hidden="true"></div>
            <div>
              <b>Security Cheque</b>
              <small>Turn on if this cheque is held as a security deposit</small>
            </div>
            <input type="checkbox" name="is_security" value="1" id="is_security" class="d-none" @checked(old('is_security', $cheque->is_security))>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="issue_date">Issue Date <span class="r">*</span></label>
            <input type="date" name="issue_date" id="issue_date" class="form-control fc {{ $errors->has('issue_date') ? 'is-invalid' : '' }}"
              value="{{ $issueDateValue }}" required>
            @error('issue_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="cheque_number">Cheque Number <span class="r">*</span></label>
            <input type="text" name="cheque_number" id="cheque_number" class="form-control fc {{ $errors->has('cheque_number') ? 'is-invalid' : '' }}"
              value="{{ old('cheque_number', $cheque->cheque_number) }}" placeholder="Enter cheque number" required>
            @error('cheque_number') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="cheque_date">Cheque Date</label>
            <input type="date" name="cheque_date" id="cheque_date" class="form-control fc {{ $errors->has('cheque_date') ? 'is-invalid' : '' }}"
              value="{{ $chequeDateValue }}">
            @error('cheque_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>

        <div class="row" id="partiesPayable" @if(!$isPayable) style="display:none;" @endif>
          <div class="col-md-6 mb-field">
            <label class="fl" for="payee_account">Pay To (Who receives this cheque) <span class="r">*</span></label>
            <select name="payee_account" id="payee_account" class="form-control select2 {{ $errors->has('payee_account') ? 'is-invalid' : '' }}" @disabled(!$isPayable) @required($isPayable)>
              <option value="">Select</option>
              @foreach($accounts as $payee)
                <option value="{{ $payee->id }}" @selected(old('payee_account', $cheque->payee_account) == $payee->id)>{{ $payee->account_code.'-'.$payee->name }}</option>
              @endforeach
            </select>
            @error('payee_account') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="bank_id_payable">Bank (Our bank this cheque is issued from)</label>
            <select name="{{ $isPayable ? 'bank_id' : 'bank_id_unused' }}" id="bank_id_payable" class="form-control select2 bank-select {{ $errors->has('bank_id') ? 'is-invalid' : '' }}" @disabled(!$isPayable)>
              <option value="">Select</option>
              @foreach($banks as $b)
                <option value="{{ $b->id }}" @selected(old('bank_id', $cheque->bank_id) == $b->id)>{{ $b->name }}</option>
              @endforeach
            </select>
            @if($isPayable)
              @error('bank_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            @endif
          </div>
        </div>

        <div class="row" id="partiesReceivable" @if($isPayable) style="display:none;" @endif>
          <div class="col-md-6 mb-field">
            <label class="fl" for="payer_account">Received From (Who gave this cheque) <span class="r">*</span></label>
            <select name="payer_account" id="payer_account" class="form-control select2 {{ $errors->has('payer_account') ? 'is-invalid' : '' }}" @disabled($isPayable) @required(!$isPayable)>
              <option value="">Select</option>
              @foreach($accounts as $payer)
                <option value="{{ $payer->id }}" @selected(old('payer_account', $cheque->payer_account) == $payer->id)>{{ $payer->account_code.'-'.$payer->name }}</option>
              @endforeach
            </select>
            @error('payer_account') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="bank_id_receiveable">Deposit Bank (Our bank this cheque will be deposited in)</label>
            <select name="{{ $isPayable ? 'bank_id_unused' : 'bank_id' }}" id="bank_id_receiveable" class="form-control select2 bank-select {{ $errors->has('bank_id') ? 'is-invalid' : '' }}" @disabled($isPayable)>
              <option value="">Select</option>
              @foreach($banks as $b)
                <option value="{{ $b->id }}" @selected(old('bank_id', $cheque->bank_id) == $b->id)>{{ $b->name }}</option>
              @endforeach
            </select>
            @if(!$isPayable)
              @error('bank_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            @endif
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="reference">Reference Number</label>
            <input type="text" name="reference" id="reference" class="form-control fc {{ $errors->has('reference') ? 'is-invalid' : '' }}"
              value="{{ old('reference', $cheque->reference) }}" placeholder="Enter reference number">
            @error('reference') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="chq-att mb-field">
          @include('partials.universal_document_upload', [
            'name' => 'attachment',
            'label' => 'Attachment',
            'required' => false,
            'accept' => '.pdf,.jpg,.jpeg,.png',
            'inputClass' => 'form-control',
            'errorKey' => 'attachment',
            'showHint' => true,
            'variant' => 'dropzone',
            'uploadLabel' => 'Upload File',
            'existingUrl' => $existingAttachUrl,
            'existingName' => $existingAttachName,
            'existingIsPdf' => $existingIsPdf,
          ])
        </div>
      </div>
    </div>

    <div class="chq-h2">Narration / Description</div>
    <div class="mb-field">
      <textarea name="description" id="description" class="form-control fc {{ $errors->has('description') ? 'is-invalid' : '' }}"
        rows="3" placeholder="Enter main description or notes about this cheque...">{{ old('description', $cheque->description) }}</textarea>
      @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="row">
      <div class="col-md-6 mb-field">
        <label class="fl" for="amount">Amount <span class="r">*</span></label>
        <div class="ig">
          <span>{{ $currencyCode }}</span>
          <input type="number" name="amount" id="amount" class="form-control fc {{ $errors->has('amount') ? 'is-invalid' : '' }}"
            step="0.01" min="0.01" placeholder="0.00" value="{{ old('amount', $cheque->amount) }}" required>
        </div>
        @error('amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
      </div>
    </div>

    <div class="chq-foot">
      <button type="submit" class="chq-sv"><i class="fas fa-floppy-disk me-1"></i> Update Cheque</button>
    </div>
  </div>
</form>

<script>
(function () {
  function initChqEditForm() {
    if (typeof jQuery === 'undefined') {
      setTimeout(initChqEditForm, 40);
      return;
    }
    var $ = jQuery;
    var $form = $('#formajax.chq-form');
    if (!$form.length) return;

    function initSelect2($scope) {
      ($scope || $form).find('select.select2').each(function () {
        var $el = $(this);
        if ($el.hasClass('select2-hidden-accessible')) {
          $el.select2('destroy');
        }
        if ($el.prop('disabled')) return;
        $el.select2({
          dropdownParent: $form.closest('.modal-content').length ? $form.closest('.modal-content') : $form,
          allowClear: true,
          width: '100%'
        });
      });
    }

    function toggleSecurity(on) {
      var $card = $('#chqSecurityCard');
      var $cb = $('#is_security');
      if (typeof on === 'boolean') {
        $cb.prop('checked', on);
      } else {
        $cb.prop('checked', !$cb.prop('checked'));
      }
      $card.toggleClass('on', $cb.prop('checked'));
    }

    $form.off('click.chqSec', '#chqSecurityCard').on('click.chqSec', '#chqSecurityCard', function (e) {
      e.preventDefault();
      toggleSecurity();
    });
    $form.off('keydown.chqSec', '#chqSecurityCard').on('keydown.chqSec', '#chqSecurityCard', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleSecurity();
      }
    });

    if ($('#modalTopTitle').length) {
      var typeLabel = @json($isPayable ? 'Payable' : 'Receivable');
      $('#modalTopTitle').html(
        '<span style="color:#1e4b8f;font-weight:700;">Edit Cheque</span>' +
        '<div style="font-size:0.85rem;color:#3a6db5;font-weight:400;margin-top:2px;" id="chqModalSubtitle">' + typeLabel + ' · Update cheque details</div>'
      );
      $form.find('.chq-mh').addClass('d-none');
    }

    // Only one bank_id control should submit.
    var isPayable = @json($isPayable);
    var $payBank = $('#bank_id_payable');
    var $recBank = $('#bank_id_receiveable');
    if ($payBank.length && $recBank.length) {
      if (isPayable) {
        $recBank.prop('disabled', true).attr('name', 'bank_id_unused');
        $payBank.prop('disabled', false).attr('name', 'bank_id');
      } else {
        $payBank.prop('disabled', true).attr('name', 'bank_id_unused');
        $recBank.prop('disabled', false).attr('name', 'bank_id');
      }
    }

    initSelect2();
    toggleSecurity(!!$('#is_security').prop('checked'));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChqEditForm);
  } else {
    initChqEditForm();
  }
})();
</script>
