<script src="{{ asset('js/modal_custom.js') }}"></script>

<div class="col-md-6">
    <div class="form-group mb-3">
        <label for="reference_number" class="form-label">Reference Number <span class="text-danger">*</span></label>
        {!! Form::text('reference_number', $visaExpenses->reference_number ?? '', [
            'class' => 'form-control',
            'id' => 'reference_number',
            'placeholder' => 'Reference Number',
            'required' => true,
        ]) !!}
    </div>
</div>

<div class="col-md-6">
    <div class="form-group mb-3">
        <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
        {!! Form::date('date', $visaExpenses->date ?? null, [
            'class' => 'form-control',
            'id' => 'date',
            'required' => true,
        ]) !!}
    </div>
</div>

<div class="col-md-6">
    <div class="form-group mb-3">
        <label for="visa_status" class="form-label">Visa Status</label>
        <select class="form-control select2" id="visa_status" name="visa_status" required>
            <option value="">Select Status</option>
            @forelse($visaStatuses as $status)
                <option value="{{ $status->name }}"
                    data-fee="{{ $status->default_fee }}"
                    {{ (isset($visaExpenses) && $visaExpenses->visa_status == $status->name) ? 'selected' : '' }}>
                    {{ $status->name }}
                </option>
            @empty
                <option value="" disabled>No statuses in this visa category</option>
            @endforelse
        </select>
        @if(isset($visaStatuses) && $visaStatuses->isEmpty())
            <small class="form-text text-danger">Add visa statuses under this category in Settings before creating tickets.</small>
        @endif
    </div>
</div>

<div class="col-md-6">
    <div class="form-group mb-3">
        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
        {!! Form::number('amount', $visaExpenses->amount ?? '', [
            'id' => 'amount',
            'step' => 'any',
            'class' => 'form-control',
            'required' => true,
        ]) !!}
    </div>
</div>

<div class="col-md-6">
    <div class="form-group mb-3">
        <label for="billing_month" class="form-label">Billing Month <span class="text-danger">*</span></label>
        {!! Form::month(
            'billing_month',
            isset($visaExpenses) && $visaExpenses->billing_month
                ? \Carbon\Carbon::parse($visaExpenses->billing_month)->format('Y-m')
                : null,
            [
                'class' => 'form-control',
                'id' => 'billing_month',
                'required' => true,
            ]
        ) !!}
    </div>
</div>

<div class="col-md-12">
    <div class="form-group mb-3">
        <label for="detail" class="form-label">Detail <span class="text-danger">*</span></label>
        {!! Form::textarea('detail', $visaExpenses->detail ?? '', [
            'class' => 'form-control',
            'id' => 'detail',
            'maxlength' => 500,
            'rows' => 3,
            'required' => true,
        ]) !!}
    </div>
</div>

<script>
    $(document).ready(function() {
        function getVisaStatusFee() {
            var fee = $('#visa_status option:selected').data('fee');
            $('#amount').val(fee ? fee : '');
        }

        $('#visa_status').on('change', function() {
            getVisaStatusFee();
        });

        getVisaStatusFee();
    });
</script>
