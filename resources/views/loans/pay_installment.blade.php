@php
$isEdit = !empty($isEdit);
$isPartialBalance = !empty($isPartialBalance);
$currencyMark = \App\Helpers\Currency::mark();
$loan = $installment->loan;
$lenderName = $loan->bank_name ?: ($loanPayableLabel ?? 'Lender');
$loanNumber = $loan->loan_number ?? '—';
$installmentNo = (int) $installment->installment_no;
$billingMonthLabel = $installment->due_date
    ? \App\Helpers\Common::MonthFormat($installment->due_date)
    : '—';
$payPrincipal = round((float) ($remainingPrincipal ?? $installment->remainingPrincipal()), 2);
$payInterest = round((float) ($remainingInterest ?? $installment->remainingInterest()), 2);
$maxPrincipal = round((float) ($editMaxPrincipal ?? $payPrincipal), 2);
$maxInterest = round((float) ($editMaxInterest ?? $payInterest), 2);
$defaultPrincipal = number_format($payPrincipal, 2, '.', '');
$defaultInterest = number_format($payInterest, 2, '.', '');
$showLateCharges = ($isOverdue && ! $isPartialBalance) || (float) ($defaultLateCharges ?? 0) > 0;
$defaultLate = number_format($showLateCharges ? (float) $defaultLateCharges : 0, 2, '.', '');
$emiDefault = round($payPrincipal + $payInterest, 2);
$defaultTotal = number_format(
    (float) ($defaultTotal ?? ($emiDefault + ($showLateCharges ? (float) $defaultLate : 0))),
    2,
    '.',
    ''
);
$lateChargesNarrationDefault = $lateChargesNarration ?? ('Late payment charges — '.$defaultNarration);
$loanPayableNarration = $loanPayableNarration ?? $defaultNarration;
$interestNarration = $interestNarration ?? $defaultNarration;
$bankNarration = $bankNarration ?? $defaultNarration;
$alreadyPaidPrincipal = $isEdit
    ? max(0, round((float) ($installment->paid_principal ?? 0) - $payPrincipal, 2))
    : round((float) ($installment->paid_principal ?? 0), 2);
$alreadyPaidInterest = $isEdit
    ? max(0, round((float) ($installment->paid_interest ?? 0) - $payInterest, 2))
    : round((float) ($installment->paid_interest ?? 0), 2);
$amountDuePrincipal = round((float) $installment->principal_amount, 2);
$amountDueInterest = round((float) $installment->interest_amount, 2);
$loanOutstanding = number_format((float) ($loan->outstanding_principal ?? 0), 2);
$defaultReference = $defaultReference ?? ($loanNumber.' / #'.$installmentNo);
$formRoute = $isEdit
    ? ['loanInstallments.updatePayment', $installment->id, $voucher->id]
    : ['loanInstallments.pay', $installment->id];
$formTitle = $isEdit ? 'Edit Loan Payment' : 'Record Loan Payment';
$formSubtitle = $isEdit
    ? ('Update payment for installment #'.$installmentNo.' — '.$loanNumber)
    : ('Allocate a payment to loan installment #'.$installmentNo);
$paymentTypeLabel = $isPartialBalance ? 'Loan EMI — Balance' : 'Loan EMI';
$voucherModel = $voucher ?? null;
$existingAttachUrl = !empty($voucherModel?->attach_file)
    ? url('storage/'.ltrim((string) $voucherModel->attach_file, '/'))
    : null;
$existingAttachName = !empty($voucherModel?->attach_file) ? basename((string) $voucherModel->attach_file) : null;
@endphp

{!! Form::open(['route' => $formRoute, 'method' => 'post', 'id' => 'formajax', 'files' => true, 'class' => 'loan-payment-form']) !!}
<input type="hidden" id="reload_page" value="1">

<div class="px-3 pt-2 pb-1">
    <div class="uvf-form rider-payment-form"
         data-modal-title="{{ $formTitle }}"
         data-modal-subtitle="{{ $formSubtitle }}">

        <div class="rpf-header" data-rpf-inline-header>
            <h4 class="rpf-title">
                {{ $formTitle }}
                @if($isPartialBalance)
                    <span class="badge rounded-pill text-bg-warning ms-2 align-middle" style="font-size:.65rem;font-weight:700;">BALANCE</span>
                @endif
            </h4>
            <p class="rpf-subtitle">{{ $formSubtitle }}</p>
        </div>

        @if($isEdit)
        <div class="alert alert-info py-2 mb-3">Editing payment voucher <strong>{{ $voucher->trans_code }}</strong>.</div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="form-group col-md-6">
                        <label class="rpf-label" for="payment_date">Payment Date <span class="text-danger">*</span></label>
                        {!! Form::date('payment_date', $defaultDate, [
                            'class' => 'form-control rpf-input',
                            'id' => 'payment_date',
                            'required' => true,
                        ]) !!}
                    </div>

                    <div class="form-group col-md-6">
                        <label class="rpf-label" for="loan_pay_reference">Reference <span class="text-danger">*</span></label>
                        {!! Form::text('reference', $defaultReference, [
                            'class' => 'form-control rpf-input',
                            'id' => 'loan_pay_reference',
                            'required' => true,
                            'maxlength' => 255,
                        ]) !!}
                    </div>

                    <div class="form-group col-md-6">
                        <label class="rpf-label">Paid To (Lender) <span class="text-danger">*</span></label>
                        <div class="rpf-payee-box">
                            <div class="rpf-payee-name">{{ $lenderName }}</div>
                            <div class="rpf-payee-id">{{ $loanNumber }}</div>
                        </div>
                    </div>

                    <div class="form-group col-md-6">
                        <label class="rpf-label" for="paying_bank_id">Paid By (Bank Account) <span class="text-danger">*</span></label>
                        {!! Form::select('paying_bank_id', $bankAccountLabels, $defaultBankId, [
                            'class' => 'form-select select2 rpf-input',
                            'id' => 'paying_bank_id',
                            'required' => true,
                        ]) !!}
                    </div>

                    <div class="form-group col-md-6">
                        <label class="rpf-label" for="loan_payment_amount">Payment Amount <span class="text-danger">*</span></label>
                        <div class="input-group rpf-amount-group">
                            <span class="input-group-text">{!! $currencyMark !!}</span>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   class="form-control rpf-input"
                                   id="loan_payment_amount"
                                   value="{{ number_format($emiDefault, 2, '.', '') }}"
                                   required>
                            <button type="button" class="btn btn-outline-primary" id="loan-pay-full-btn">Full</button>
                        </div>
                        <div class="rpf-balance-meta">
                            <div class="rpf-balance-due">
                                Remaining: {!! $currencyMark !!} <span id="loan_pay_remaining">{{ number_format(max(0, $maxPrincipal + $maxInterest - $emiDefault), 2) }}</span>
                            </div>
                            <div class="rpf-ledger-due">
                                Loan Outstanding: {!! $currencyMark !!} {{ $loanOutstanding }}
                            </div>
                            <div class="text-danger small mt-1" id="loan_pay_err"></div>
                        </div>
                    </div>

                    <div class="form-group col-md-6">
                        <label class="rpf-label">Payment Type</label>
                        <div class="rpf-payee-box">
                            <div class="rpf-payee-name">{{ $paymentTypeLabel }}</div>
                            <div class="rpf-payee-id">Installment #{{ $installmentNo }} · {{ $billingMonthLabel }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="rpf-attach-box">
                    @include('partials.universal_document_upload', [
                        'name' => 'attach_file',
                        'label' => null,
                        'required' => false,
                        'accept' => '.pdf,.jpg,.jpeg,.png',
                        'inputClass' => 'form-control',
                        'showHint' => true,
                        'variant' => 'dropzone',
                        'uploadLabel' => 'Upload File',
                        'existingUrl' => $existingAttachUrl,
                        'existingName' => $existingAttachName,
                    ])
                    <div class="rpf-attach-hint">Upload the bank transfer slip or receipt.</div>
                </div>
            </div>
        </div>

        <div class="rpf-section mt-4">
            <h6 class="rpf-section-title">Narration / Description</h6>
            <div class="form-group mb-0">
                <label class="rpf-label" for="default_narration">Main Narration</label>
                {!! Form::textarea('narration', $defaultNarration, [
                    'class' => 'form-control rpf-input',
                    'id' => 'default_narration',
                    'rows' => 3,
                    'placeholder' => 'Enter payment narration...',
                ]) !!}
            </div>
        </div>

        <div class="rpf-section mt-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="rpf-section-title mb-0">Allocation</h6>
                @if(! $isOverdue)
                <button type="button" class="btn btn-sm btn-outline-warning" id="add-late-charges-btn" @if($showLateCharges) style="display:none;" @endif>
                    <i class="fa fa-plus me-1"></i> Add late payment charges
                </button>
                @endif
            </div>

            <div class="table-responsive rpf-invoice-scroll">
                <table class="table table-bordered rpf-invoice-table mb-0" id="loan-allocation-table">
                    <thead>
                        <tr>
                            <th style="width:44px;"></th>
                            <th class="text-start">Account</th>
                            <th>Installment #</th>
                            <th>Billing Month</th>
                            <th class="text-end">Amount Due</th>
                            <th class="text-end">Already Paid</th>
                            <th class="text-end">Remaining</th>
                            <th class="text-end" style="min-width:120px;">Payment Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr data-alloc="P" data-max="{{ number_format($maxPrincipal, 2, '.', '') }}">
                            <td class="text-center">
                                <input type="checkbox" class="loan-alloc-check" data-alloc="P" @checked($payPrincipal > 0)>
                            </td>
                            <td class="text-start">
                                <small class="text-muted d-block">Principal</small>
                                {{ $lenderName }}
                            </td>
                            <td>#{{ $installmentNo }}</td>
                            <td>{{ $billingMonthLabel }}</td>
                            <td class="text-end">{{ number_format($amountDuePrincipal, 2) }}</td>
                            <td class="text-end {{ $alreadyPaidPrincipal > 0 ? 'text-success fw-semibold' : '' }}">
                                {{ $alreadyPaidPrincipal > 0 ? '− '.number_format($alreadyPaidPrincipal, 2) : '0.00' }}
                            </td>
                            <td class="text-end loan-alloc-remaining">{{ number_format(max(0, $maxPrincipal - $payPrincipal), 2) }}</td>
                            <td>
                                {!! Form::number('principal_amount', $defaultPrincipal, [
                                    'class' => 'form-control form-control-sm text-end rpf-line-amount loan-alloc-input',
                                    'id' => 'principal_amount',
                                    'step' => '0.01',
                                    'min' => '0',
                                    'required' => true,
                                    'data-alloc' => 'P',
                                ]) !!}
                            </td>
                        </tr>
                        <tr data-alloc="I" data-max="{{ number_format($maxInterest, 2, '.', '') }}" id="interest-alloc-row" @if($amountDueInterest <= 0 && $payInterest <= 0) class="d-none" @endif>
                            <td class="text-center">
                                <input type="checkbox" class="loan-alloc-check" data-alloc="I" @checked($payInterest > 0)>
                            </td>
                            <td class="text-start">
                                <small class="text-muted d-block">Interest</small>
                                {{ $interestAccountLabel }}
                            </td>
                            <td>#{{ $installmentNo }}</td>
                            <td>{{ $billingMonthLabel }}</td>
                            <td class="text-end">{{ number_format($amountDueInterest, 2) }}</td>
                            <td class="text-end {{ $alreadyPaidInterest > 0 ? 'text-success fw-semibold' : '' }}">
                                {{ $alreadyPaidInterest > 0 ? '− '.number_format($alreadyPaidInterest, 2) : '0.00' }}
                            </td>
                            <td class="text-end loan-alloc-remaining">{{ number_format(max(0, $maxInterest - $payInterest), 2) }}</td>
                            <td>
                                {!! Form::number('interest_amount', $defaultInterest, [
                                    'class' => 'form-control form-control-sm text-end rpf-line-amount loan-alloc-input',
                                    'id' => 'interest_amount',
                                    'step' => '0.01',
                                    'min' => '0',
                                    'required' => true,
                                    'data-alloc' => 'I',
                                ]) !!}
                            </td>
                        </tr>
                        <tr data-alloc="L" id="late-charges-alloc-row" @if(! $showLateCharges) class="d-none" @endif>
                            <td class="text-center">
                                @if(! $isOverdue)
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" id="remove-late-charges-btn" title="Remove late charges">&times;</button>
                                @else
                                <input type="checkbox" class="loan-alloc-check" data-alloc="L" checked disabled>
                                @endif
                            </td>
                            <td class="text-start">
                                <small class="text-muted d-block">Late Charges</small>
                                {{ $lateChargesAccountLabel }}
                            </td>
                            <td>#{{ $installmentNo }}</td>
                            <td>{{ $billingMonthLabel }}</td>
                            <td class="text-end">—</td>
                            <td class="text-end">—</td>
                            <td class="text-end">—</td>
                            <td>
                                {!! Form::number('late_payment_charges', $defaultLate, [
                                    'class' => 'form-control form-control-sm text-end rpf-line-amount loan-alloc-input',
                                    'id' => 'late_payment_charges',
                                    'step' => '0.01',
                                    'min' => '0',
                                    'data-alloc' => 'L',
                                ]) !!}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <details class="loan-pay-ledger mt-3">
            <summary class="loan-pay-ledger-summary">Show ledger entries</summary>
            <div class="table-responsive mt-2">
                <table class="table table-bordered table-sm mb-0" id="loan-ledger-preview">
                    <thead class="table-light text-center">
                        <tr>
                            <th class="text-start" style="width:34%">Account</th>
                            <th style="width:36%">Narration</th>
                            <th style="width:15%">DR</th>
                            <th style="width:15%">CR</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="align-middle">{{ $loanPayableLabel }}</td>
                            <td>{!! Form::text('loan_payable_narration', $loanPayableNarration, ['class' => 'form-control form-control-sm ledger-narration']) !!}</td>
                            <td class="text-end fw-semibold" id="ledger-dr-principal">{{ number_format($payPrincipal, 2) }}</td>
                            <td class="text-end text-muted">0.00</td>
                        </tr>
                        <tr id="interest-ledger-row" @if($payInterest <= 0 && $amountDueInterest <= 0) class="d-none" @endif>
                            <td class="align-middle">{{ $interestAccountLabel }}</td>
                            <td>{!! Form::text('interest_narration', $interestNarration, ['class' => 'form-control form-control-sm ledger-narration']) !!}</td>
                            <td class="text-end fw-semibold" id="ledger-dr-interest">{{ number_format($payInterest, 2) }}</td>
                            <td class="text-end text-muted">0.00</td>
                        </tr>
                        <tr id="late-charges-ledger-row" @if(! $showLateCharges) class="d-none" @endif>
                            <td class="align-middle">{{ $lateChargesAccountLabel }}</td>
                            <td>{!! Form::text('late_charges_narration', $lateChargesNarrationDefault, ['class' => 'form-control form-control-sm ledger-narration', 'id' => 'late_charges_narration']) !!}</td>
                            <td class="text-end fw-semibold" id="ledger-dr-late">{{ number_format((float) $defaultLate, 2) }}</td>
                            <td class="text-end text-muted">0.00</td>
                        </tr>
                        <tr>
                            <td class="align-middle" id="bank-account-label">{{ $bankAccountLabels[$defaultBankId] ?? 'Bank' }}</td>
                            <td>{!! Form::text('bank_narration', $bankNarration, ['class' => 'form-control form-control-sm ledger-narration']) !!}</td>
                            <td class="text-end text-muted">0.00</td>
                            <td>
                                {!! Form::number('total_amount', $defaultTotal, [
                                    'class' => 'form-control form-control-sm text-end',
                                    'id' => 'total_amount',
                                    'step' => '0.01',
                                    'min' => '0.01',
                                    'required' => true,
                                    'readonly' => true,
                                    'tabindex' => '-1',
                                ]) !!}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="text-end fw-semibold">
                            <td colspan="2">Totals</td>
                            <td id="ledger-total-dr">{{ number_format((float) $defaultTotal, 2) }}</td>
                            <td id="ledger-total-cr">{{ number_format((float) $defaultTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <small class="text-muted d-block mt-2">Voucher type: BL — Bank Loan. Total Dr must equal Total Cr.</small>
            @if($isOverdue)
            <small class="text-warning d-block mt-1"><i class="fa fa-exclamation-triangle me-1"></i>This installment is overdue — late payment charges row is included.</small>
            @endif
        </details>

        <div class="row mt-3">
            <div class="col-lg-7"></div>
            <div class="col-lg-5">
                <div class="rpf-summary">
                    <div class="rpf-summary-row">
                        <span>Principal</span>
                        <span>{!! $currencyMark !!} <span id="sum_principal">{{ number_format($payPrincipal, 2) }}</span></span>
                    </div>
                    <div class="rpf-summary-row">
                        <span>Interest</span>
                        <span>{!! $currencyMark !!} <span id="sum_interest">{{ number_format($payInterest, 2) }}</span></span>
                    </div>
                    <div class="rpf-summary-row" id="sum_late_row" @if(! $showLateCharges) style="display:none;" @endif>
                        <span>Late Charges</span>
                        <span>{!! $currencyMark !!} <span id="sum_late">{{ number_format((float) $defaultLate, 2) }}</span></span>
                    </div>
                    <div class="rpf-summary-total">
                        Total Payment: {!! $currencyMark !!} <span id="sum_total">{{ number_format((float) $defaultTotal, 2) }}</span>
                        <span class="badge rounded-pill text-bg-warning ms-2 d-none" id="loan_partial_tag" style="font-size:.65rem;"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="action-btn rpf-actions">
    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="btn btn-primary rpf-save-btn" id="loan-pay-submit">
        <i class="fa fa-check me-1"></i> {{ $isEdit ? 'Update Payment' : 'Post Payment' }}
    </button>
</div>
{!! Form::close() !!}

@include('partials.uvf_styles')
<style>
    .loan-pay-ledger {
        border: 1px solid #d7e2f2;
        border-radius: 10px;
        padding: 0.65rem 0.85rem;
        background: #f8fafc;
    }
    .loan-pay-ledger-summary {
        cursor: pointer;
        font-weight: 600;
        color: #1e4b8f;
        list-style: none;
    }
    .loan-pay-ledger-summary::-webkit-details-marker { display: none; }
    .loan-pay-ledger-summary::before {
        content: '▸ ';
        display: inline-block;
        transition: transform .15s ease;
    }
    .loan-pay-ledger[open] .loan-pay-ledger-summary::before {
        transform: rotate(90deg);
    }
    .loan-payment-form .rpf-amount-group #loan-pay-full-btn {
        border-color: #3a6db5;
        color: #1e4b8f;
        font-weight: 600;
    }
</style>

<script>
$(document).ready(function() {
    const bankLabels = @json($bankAccountLabels);
    const isOverdue = @json((bool) $isOverdue);
    const maxPrincipal = @json($maxPrincipal);
    const maxInterest = @json($maxInterest);

    $('#paying_bank_id').select2({
        dropdownParent: $('#modalTopbody'),
        placeholder: 'Select paying bank',
        allowClear: false
    });

    function parseAmount(value) {
        const n = parseFloat(value);
        return isNaN(n) ? 0 : n;
    }

    function formatAmount(value) {
        return parseAmount(value).toFixed(2);
    }

    function lateChargesVisible() {
        return ! $('#late-charges-alloc-row').hasClass('d-none');
    }

    function allocVal(key) {
        if (key === 'P') return parseAmount($('#principal_amount').val());
        if (key === 'I') return parseAmount($('#interest_amount').val());
        return lateChargesVisible() ? parseAmount($('#late_payment_charges').val()) : 0;
    }

    function setAlloc(key, value) {
        if (key === 'P') $('#principal_amount').val(formatAmount(value));
        if (key === 'I') $('#interest_amount').val(formatAmount(value));
        if (key === 'L') $('#late_payment_charges').val(formatAmount(value));
    }

    function allocateFromAmount(amount) {
        const a = Math.max(0, parseAmount(amount));
        const ti = Math.min(a, maxInterest);
        const tp = Math.max(0, Math.min(a - ti, maxPrincipal));
        setAlloc('I', ti);
        setAlloc('P', tp);
        $('.loan-alloc-check[data-alloc="I"]').prop('checked', ti > 0);
        $('.loan-alloc-check[data-alloc="P"]').prop('checked', tp > 0);
        syncTotals(true);
    }

    function syncTotals(fromAmount) {
        const principal = allocVal('P');
        const interest = allocVal('I');
        const lateCharges = allocVal('L');
        const emi = principal + interest;
        const total = emi + lateCharges;
        const remEmi = Math.max(0, maxPrincipal + maxInterest - emi);

        if (!fromAmount) {
            $('#loan_payment_amount').val(formatAmount(emi));
        }

        $('#total_amount').val(formatAmount(total));
        $('#ledger-dr-principal').text(formatAmount(principal));
        $('#ledger-dr-interest').text(formatAmount(interest));
        $('#ledger-dr-late').text(formatAmount(lateCharges));
        $('#ledger-total-dr, #ledger-total-cr').text(formatAmount(total));
        $('#sum_principal').text(formatAmount(principal));
        $('#sum_interest').text(formatAmount(interest));
        $('#sum_late').text(formatAmount(lateCharges));
        $('#sum_total').text(formatAmount(total));
        $('#loan_pay_remaining').text(formatAmount(remEmi));
        $('#sum_late_row').toggle(lateChargesVisible());

        if (interest > 0 || maxInterest > 0) {
            $('#interest-alloc-row, #interest-ledger-row').removeClass('d-none');
        }

        $('tr[data-alloc="P"] .loan-alloc-remaining')
            .text(formatAmount(Math.max(0, maxPrincipal - principal)))
            .css('color', (maxPrincipal - principal) > 0.004 ? '#c2410c' : '#16a34a');
        $('tr[data-alloc="I"] .loan-alloc-remaining')
            .text(formatAmount(Math.max(0, maxInterest - interest)))
            .css('color', (maxInterest - interest) > 0.004 ? '#c2410c' : '#16a34a');

        const $tag = $('#loan_partial_tag');
        if (emi > 0 && remEmi > 0.004) {
            $tag.removeClass('d-none').text('Partial · ' + formatAmount(remEmi) + ' left');
        } else {
            $tag.addClass('d-none').text('');
        }

        let err = '';
        if (total <= 0) {
            err = 'Enter a payment amount';
        } else if (principal > maxPrincipal + 0.004 || interest > maxInterest + 0.004) {
            err = 'Amount is more than what is due';
        }
        $('#loan_pay_err').text(err);
        $('#loan-pay-submit').prop('disabled', !!err).css('opacity', err ? 0.5 : 1);
    }

    function syncDefaultNarration() {
        const text = $('#default_narration').val();
        $('.ledger-narration').not('#late_charges_narration').val(text);
        if (lateChargesVisible()) {
            $('#late_charges_narration').val('Late payment charges — ' + text);
        }
    }

    function syncBankLabel() {
        const bankId = $('#paying_bank_id').val();
        $('#bank-account-label').text(bankLabels[bankId] || 'Bank');
    }

    function showLateChargesRow() {
        $('#late-charges-alloc-row, #late-charges-ledger-row').removeClass('d-none');
        $('#add-late-charges-btn').hide();
        if (! $('#late_charges_narration').val()) {
            $('#late_charges_narration').val('Late payment charges — ' + $('#default_narration').val());
        }
        syncTotals(false);
    }

    function hideLateChargesRow() {
        if (isOverdue) return;
        $('#late-charges-alloc-row, #late-charges-ledger-row').addClass('d-none');
        $('#late_payment_charges').val('0.00');
        $('#add-late-charges-btn').show();
        syncTotals(false);
    }

    $('#loan_payment_amount').on('input', function() {
        allocateFromAmount($(this).val());
    });

    $('.loan-alloc-input').on('input', function() {
        const key = $(this).data('alloc');
        if (key === 'P' || key === 'I') {
            $('.loan-alloc-check[data-alloc="' + key + '"]').prop('checked', parseAmount($(this).val()) > 0);
        }
        syncTotals(false);
    });

    $('.loan-alloc-check').on('change', function() {
        const key = $(this).data('alloc');
        if (key === 'L') return;
        if (this.checked) {
            setAlloc(key, key === 'P' ? maxPrincipal : maxInterest);
        } else {
            setAlloc(key, 0);
        }
        syncTotals(false);
    });

    $('#loan-pay-full-btn').on('click', function() {
        $('#loan_payment_amount').val(formatAmount(maxPrincipal + maxInterest)).trigger('input');
    });

    $('#default_narration').on('input', syncDefaultNarration);
    $('#paying_bank_id').on('change', syncBankLabel);
    $('#add-late-charges-btn').on('click', showLateChargesRow);
    $('#remove-late-charges-btn').on('click', hideLateChargesRow);

    syncTotals(true);
    syncBankLabel();
});
</script>
