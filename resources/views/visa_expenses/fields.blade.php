<script src="{{ asset('js/modal_custom.js') }}"></script>

<div class="visa-expense-ticket-cell">
    <label for="reference_number" class="visa-expense-ticket-label req">Reference Number</label>
    {!! Form::text('reference_number', $visaExpenses->reference_number ?? '', [
        'class' => 'form-control visa-expense-ticket-input',
        'id' => 'reference_number',
        'placeholder' => 'Reference Number',
        'required' => true,
    ]) !!}
</div>

<div class="visa-expense-ticket-cell">
    <label for="date" class="visa-expense-ticket-label req">Date</label>
    {!! Form::date('date', $visaExpenses->date ?? null, [
        'class' => 'form-control visa-expense-ticket-input',
        'id' => 'date',
        'required' => true,
    ]) !!}
</div>

<div class="visa-expense-ticket-cell">
    <label for="visa_status" class="visa-expense-ticket-label">Visa Status</label>
    <select class="form-control select2 visa-expense-ticket-input" id="visa_status" name="visa_status" required>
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
        <small class="visa-expense-ticket-hint text-danger">Add visa statuses under this category in Settings before creating tickets.</small>
    @endif
</div>

<div class="visa-expense-ticket-cell">
    <label for="amount" class="visa-expense-ticket-label req">Amount</label>
    {!! Form::number('amount', $visaExpenses->amount ?? '', [
        'id' => 'amount',
        'step' => 'any',
        'class' => 'form-control visa-expense-ticket-input',
        'required' => true,
    ]) !!}
</div>

<div class="visa-expense-ticket-cell">
    <label for="billing_month" class="visa-expense-ticket-label req">Billing Month</label>
    {!! Form::month(
        'billing_month',
        isset($visaExpenses) && $visaExpenses->billing_month
            ? \Carbon\Carbon::parse($visaExpenses->billing_month)->format('Y-m')
            : null,
        [
            'class' => 'form-control visa-expense-ticket-input',
            'id' => 'billing_month',
            'required' => true,
        ]
    ) !!}
</div>

<div class="visa-expense-ticket-cell" aria-hidden="true"></div>

<div class="visa-expense-ticket-cell full">
    <label for="detail" class="visa-expense-ticket-label req">Detail</label>
    {!! Form::textarea('detail', $visaExpenses->detail ?? '', [
        'class' => 'form-control visa-expense-ticket-input visa-expense-ticket-textarea',
        'id' => 'detail',
        'maxlength' => 500,
        'rows' => 3,
        'required' => true,
    ]) !!}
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
