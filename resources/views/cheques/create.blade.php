<link rel="stylesheet" href="{{ asset('css/cheques-form.css') }}?v=20261130b">
@php
  $currencyCode = \App\Helpers\Currency::code();
  $banks = \App\Models\Banks::where('status', 1)->orderBy('name')->get();
  $accounts = \App\Models\Accounts::where('status', 1)->orderBy('name')->get();
  $preselectedBankId = isset($bank) ? $bank->id : null;
@endphp

<form action="{{ route('cheques.store') }}" method="POST" enctype="multipart/form-data" id="formajax" class="chq-form" data-rfp-entity="cheques">
  @csrf

  {{-- Step 1: type selection --}}
  <div id="typeSelectionStep">
    <div class="chq-mh">
      <i class="fas fa-money-check lic"></i>
      <h3>Add New Cheque</h3>
      <small>Select cheque type</small>
    </div>

    <div class="chq-typesel">
      <label for="type_payable" class="chq-type-card" data-type="payable">
        <input class="form-check-input" type="radio" name="type" id="type_payable" value="payable" required @checked(old('type') === 'payable')>
        <i class="fas fa-arrow-up" style="color:#3b3fd8"></i>
        <b>Payable</b>
        <small>Money going out</small>
      </label>
      <label for="type_receiveable" class="chq-type-card" data-type="receiveable">
        <input class="form-check-input" type="radio" name="type" id="type_receiveable" value="receiveable" required @checked(old('type') === 'receiveable')>
        <i class="fas fa-arrow-down" style="color:#16a34a"></i>
        <b>Receivable</b>
        <small>Money coming in</small>
      </label>
    </div>
    @error('type')
      <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
  </div>

  {{-- Step 2: details --}}
  <div id="chequeFormStep" style="display: none;">
    <div class="chq-mh">
      <i class="fas fa-money-check lic"></i>
      <h3>Add New Cheque</h3>
      <small>Add a new cheque</small>
      <span class="rt" id="chqTypeBadge"><i class="fas fa-arrow-up"></i> Payable</span>
    </div>

    <div class="row g-0">
      <div class="col-lg-8 pe-lg-3">
        <div class="mb-field">
          <div class="seccard {{ old('is_security') ? 'on' : '' }}" id="chqSecurityCard" role="button" tabindex="0">
            <div class="sw" aria-hidden="true"></div>
            <div>
              <b>Security Cheque</b>
              <small>Turn on if this cheque is held as a security deposit</small>
            </div>
            <input type="checkbox" name="is_security" value="1" id="is_security" class="d-none" @checked(old('is_security'))>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="issue_date">Issue Date <span class="r">*</span></label>
            <input type="date" name="issue_date" id="issue_date" class="form-control fc {{ $errors->has('issue_date') ? 'is-invalid' : '' }}"
              value="{{ old('issue_date', now()->format('Y-m-d')) }}" required>
            @error('issue_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="cheque_number">Cheque Number <span class="r">*</span></label>
            <input type="text" name="cheque_number" id="cheque_number" class="form-control fc {{ $errors->has('cheque_number') ? 'is-invalid' : '' }}"
              value="{{ old('cheque_number') }}" placeholder="Enter cheque number" required>
            @error('cheque_number') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="cheque_date">Cheque Date</label>
            <input type="date" name="cheque_date" id="cheque_date" class="form-control fc {{ $errors->has('cheque_date') ? 'is-invalid' : '' }}"
              value="{{ old('cheque_date') }}">
            @error('cheque_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>

        <div class="row" id="partiesPayable">
          <div class="col-md-6 mb-field">
            <label class="fl" for="payee_account">Pay To (Who receives this cheque) <span class="r">*</span></label>
            <select name="payee_account" id="payee_account" class="form-control select2 {{ $errors->has('payee_account') ? 'is-invalid' : '' }}">
              <option value="">Select</option>
              @foreach($accounts as $payee)
                <option value="{{ $payee->id }}" @selected(old('payee_account') == $payee->id)>{{ $payee->account_code.'-'.$payee->name }}</option>
              @endforeach
            </select>
            @error('payee_account') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="bank_id_payable">Bank (Our bank this cheque is issued from)</label>
            @if($preselectedBankId)
              <input type="hidden" name="bank_id" value="{{ $preselectedBankId }}" data-bank-locked="1">
              <input type="text" class="form-control fc" value="{{ $bank->name ?? '' }}" readonly>
            @else
              <select name="bank_id" id="bank_id_payable" class="form-control select2 bank-select {{ $errors->has('bank_id') ? 'is-invalid' : '' }}">
                <option value="">Select</option>
                @foreach($banks as $b)
                  <option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}</option>
                @endforeach
              </select>
              @error('bank_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            @endif
          </div>
        </div>

        <div class="row" id="partiesReceivable" style="display:none;">
          <div class="col-md-6 mb-field">
            <label class="fl" for="payer_account">Received From (Who gave this cheque) <span class="r">*</span></label>
            <select name="payer_account" id="payer_account" class="form-control select2 {{ $errors->has('payer_account') ? 'is-invalid' : '' }}">
              <option value="">Select</option>
              @foreach($accounts as $payer)
                <option value="{{ $payer->id }}" @selected(old('payer_account') == $payer->id)>{{ $payer->account_code.'-'.$payer->name }}</option>
              @endforeach
            </select>
            @error('payer_account') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
          <div class="col-md-6 mb-field">
            <label class="fl" for="bank_id_receiveable">Deposit Bank (Our bank this cheque will be deposited in)</label>
            @if($preselectedBankId)
              <input type="text" class="form-control fc" value="{{ $bank->name ?? '' }}" readonly>
            @else
              <select name="bank_id" id="bank_id_receiveable" class="form-control select2 bank-select {{ $errors->has('bank_id') ? 'is-invalid' : '' }}" disabled>
                <option value="">Select</option>
                @foreach($banks as $b)
                  <option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}</option>
                @endforeach
              </select>
            @endif
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-field">
            <label class="fl" for="reference">Reference Number</label>
            <input type="text" name="reference" id="reference" class="form-control fc {{ $errors->has('reference') ? 'is-invalid' : '' }}"
              value="{{ old('reference') }}" placeholder="Enter reference number">
            @error('reference') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="chq-att mb-field">
          @include('partials.universal_document_upload', [
            'name' => 'attachment',
            'label' => 'Attachment',
            'required' => true,
            'accept' => '.pdf,.jpg,.jpeg,.png',
            'inputClass' => 'form-control',
            'errorKey' => 'attachment',
            'showHint' => true,
            'variant' => 'dropzone',
            'uploadLabel' => 'Upload File',
          ])
        </div>
      </div>
    </div>

    <div class="chq-h2">Narration / Description</div>
    <div class="mb-field">
      <textarea name="description" id="description" class="form-control fc {{ $errors->has('description') ? 'is-invalid' : '' }}"
        rows="3" placeholder="Enter main description or notes about this cheque...">{{ old('description') }}</textarea>
      @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="row">
      <div class="col-md-6 mb-field">
        <label class="fl" for="amount">Amount <span class="r">*</span></label>
        <div class="ig">
          <span>{{ $currencyCode }}</span>
          <input type="number" name="amount" id="amount" class="form-control fc {{ $errors->has('amount') ? 'is-invalid' : '' }}"
            step="0.01" min="0.01" placeholder="0.00" value="{{ old('amount') }}" required>
        </div>
        @error('amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
      </div>
    </div>

    <div class="chq-foot">
      <button type="button" class="chq-bk" id="backToTypeBtn"><i class="fas fa-arrow-left me-1"></i> Back</button>
      <button type="submit" class="chq-sv"><i class="fas fa-floppy-disk me-1"></i> Save Cheque</button>
    </div>
  </div>
</form>

<script>
(function () {
  function initChqForm() {
    if (typeof jQuery === 'undefined') {
      setTimeout(initChqForm, 40);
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

    function setModalSubtitle(text) {
      var $sub = $('#chqModalSubtitle');
      if ($sub.length) $sub.text(text);
    }

    function setTypeUI(type) {
      var isPayable = type === 'payable';
      $('.chq-type-card').removeClass('is-on');
      $('.chq-type-card[data-type="' + type + '"]').addClass('is-on');

      $('#typeSelectionStep').hide();
      $('#chequeFormStep').show();

      $('#chqTypeBadge').html(
        isPayable
          ? '<i class="fas fa-arrow-up"></i> Payable'
          : '<i class="fas fa-arrow-down"></i> Receivable'
      );

      $('#partiesPayable').toggle(isPayable);
      $('#partiesReceivable').toggle(!isPayable);

      // Only one bank_id control should submit.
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

      $('#payee_account').prop('required', isPayable).prop('disabled', !isPayable);
      $('#payer_account').prop('required', !isPayable).prop('disabled', isPayable);

      setModalSubtitle(isPayable ? 'Payable · Add a new cheque' : 'Receivable · Add a new cheque');
      initSelect2();
    }

    $form.off('change.chqType', 'input[name="type"]').on('change.chqType', 'input[name="type"]', function () {
      setTypeUI($(this).val());
    });

    $form.off('click.chqType', '.chq-type-card').on('click.chqType', '.chq-type-card', function () {
      var $input = $(this).find('input[name="type"]');
      if (!$input.prop('checked')) {
        $input.prop('checked', true).trigger('change');
      } else {
        setTypeUI($input.val());
      }
    });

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

    $form.off('click.chqBack', '#backToTypeBtn').on('click.chqBack', '#backToTypeBtn', function () {
      $('#chequeFormStep').hide();
      $('#typeSelectionStep').show();
      $('input[name="type"]').prop('checked', false);
      $('.chq-type-card').removeClass('is-on');
      $('#payee_account, #payer_account').prop('required', false).prop('disabled', true);
      setModalSubtitle('Select cheque type');
    });

    // Prefer modal chrome title (navy) — hide inline demo headers to avoid duplication.
    if ($('#modalTopTitle').length) {
      $('#modalTopTitle').html(
        '<span style="color:#1e4b8f;font-weight:700;">Add New Cheque</span>' +
        '<div style="font-size:0.85rem;color:#3a6db5;font-weight:400;margin-top:2px;" id="chqModalSubtitle">Select cheque type</div>'
      );
      $form.find('.chq-mh').addClass('d-none');
    }

    // Restore after validation errors
    var oldType = $('input[name="type"]:checked').val();
    if (oldType) {
      setTypeUI(oldType);
    } else {
      $('#payee_account, #payer_account').prop('disabled', true);
      initSelect2($('#typeSelectionStep'));
      setModalSubtitle('Select cheque type');
    }

    toggleSecurity(!!$('#is_security').prop('checked'));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChqForm);
  } else {
    initChqForm();
  }
})();
</script>
