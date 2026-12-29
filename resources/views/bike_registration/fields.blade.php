@include('bikes.partials.assign_modal_styles')

<div class="bike-assign-fields">
    <div class="form-group">
        <label for="reference_number" class="required">Reference Number:</label>
        {!! Form::text('reference_number', $bikeRegistration->reference_number ?? '', ['class' => 'form-control', 'id' => 'reference_number', 'placeholder' => 'Reference Number', 'required']) !!}
    </div>
    <div class="form-group">
        <label for="registration_date" class="required">Date:</label>
        {!! Form::date('date', $bikeRegistration->date ?? null, ['class' => 'form-control', 'id' => 'registration_date', 'required']) !!}
    </div>
    <div class="form-group">
        <label for="registration_status_field">Registration Status:</label>
        <select class="form-select select2" id="registration_status_field" name="registration_status" required>
            <option value="">Select Status</option>
            @foreach($registrationStatuses as $status)
            <option value="{{ $status->name }}"
                data-fee="{{ $status->default_fee }}"
                {{ (isset($bikeRegistration) && $bikeRegistration->registration_status == $status->name) ? 'selected' : '' }}>
                {{ $status->name }}
            </option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label for="amount" class="required">Amount:</label>
        {!! Form::number('amount', $bikeRegistration->amount ?? '', ['id' => 'amount', 'step' => 'any', 'class' => 'form-control', 'required']) !!}
    </div>
    <div class="form-group">
        <label for="billing_month" class="required">Billing Month:</label>
        {!! Form::month('billing_month', isset($bikeRegistration) && $bikeRegistration->billing_month ? \Carbon\Carbon::parse($bikeRegistration->billing_month)->format('Y-m') : null, ['class' => 'form-control', 'id' => 'billing_month', 'required']) !!}
    </div>
    <div class="form-group bike-assign-span">
        <label for="detail" class="required">Detail:</label>
        {!! Form::textarea('detail', $bikeRegistration->detail ?? '', ['class' => 'form-control', 'id' => 'detail', 'maxlength' => 500, 'rows' => 3, 'required']) !!}
    </div>
</div>

<script>
(function () {
    var form = document.querySelector('#modalTopbody .bike-assign-form') || document.querySelector('.bike-assign-form');
    if (!form || !window.jQuery) {
        return;
    }
    var $form = jQuery(form);
    var $status = $form.find('[name="registration_status"]');
    var $amount = $form.find('[name="amount"]');

    function fillFee() {
        var fee = $status.find('option:selected').data('fee');
        $amount.val(fee ? fee : '');
    }

    $status.off('change.registrationFee').on('change.registrationFee', fillFee);
    if (!$amount.val()) {
        fillFee();
    }

    if (!jQuery.fn.select2 || !$status.length) {
        return;
    }
    if ($status.hasClass('select2-hidden-accessible')) {
        $status.select2('destroy');
    }
    $status.select2({
        width: '100%',
        allowClear: false,
        dropdownParent: jQuery('#modalTopbody').length ? jQuery('#modalTopbody') : $status.closest('.modal')
    });
})();
</script>
