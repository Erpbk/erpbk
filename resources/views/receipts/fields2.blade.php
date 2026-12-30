@php
  $banks = $banks ?? \App\Models\Banks::active()->get();
  $currencyCode = \App\Helpers\Currency::code();
@endphp
<div class="uvf-form rider-payment-form px-1"
     data-modal-title="Record Receipt"
     data-modal-subtitle="Capture incoming funds and allocate to invoices">

    <div class="rpf-header" data-rpf-inline-header>
        <h4 class="rpf-title">Record Receipt</h4>
        <p class="rpf-subtitle">Capture incoming funds and allocate to invoices</p>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="row g-3">
                <div class="form-group col-md-6">
                    <label class="rpf-label" for="date_of_receipt">Receipt Date <span class="text-danger">*</span></label>
                    {!! Form::date('date_of_receipt', null, ['class' => 'form-control rpf-input', 'id' => 'date_of_receipt']) !!}
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="reference">Reference</label>
                    {!! Form::text('reference', null, ['class' => 'form-control rpf-input', 'maxlength' => 255, 'placeholder' => 'Enter reference number', 'id' => 'reference']) !!}
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="amount_type">Receipt Mode <span class="text-danger">*</span></label>
                    {!! Form::select('amount_type',
                        ['' => 'Select Receipt Mode', 'Cash' => 'Cash', 'Online' => 'Online', 'Cheque' => 'Cheque', 'Credit' => 'Credit'],
                        old('amount_type', isset($receipt) ? $receipt->amount_type : ''),
                        ['class' => 'form-control select2 rpf-input', 'id' => 'amount_type']
                    ) !!}
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="billing_month">Billing Month</label>
                    {!! Form::month('billing_month', null, ['class' => 'form-control rpf-input', 'id' => 'billing_month']) !!}
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="bank_id">Receiving Account <span class="text-danger">*</span></label>
                    @if(isset($bank) && $bank)
                        {!! Form::hidden('bank_id', $bank->id ?? $receipt->bank_id ?? '') !!}
                        {!! Form::text('bank-name', optional($bank->account)->account_code.'-'.(optional($bank->account)->name ?? $bank->name), ['class' => 'form-control rpf-input bg-light', 'readonly' => true]) !!}
                    @else
                        <select name="bank_id" id="bank_id" class="form-control select2 rpf-input" required>
                            <option value="">-- Select Receiving Account --</option>
                            @foreach ($banks as $bankOption)
                                <option value="{{ $bankOption->id }}" {{ old('bank_id', isset($receipt) ? $receipt->bank_id : '') == $bankOption->id ? 'selected' : '' }}>{{ $bankOption->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="payer_account_id">Sending Account <span class="text-danger">*</span></label>
                    @if(isset($leasingCompany))
                        {!! Form::hidden('payer_account_id', $leasingCompany->account_id ?? $receipt->payer_account_id ?? '', [
                            'data-customer-id' => $leasingCompany->id ?? '',
                            'data-customer-name' => $leasingCompany->name ?? '',
                        ]) !!}
                        <div class="rpf-payee-box">
                            <div class="rpf-payee-name">{{ $leasingCompany->name ?? '-' }}</div>
                        </div>
                    @else
                        @php
                            $selectedPayerId = old('payer_account_id', isset($receipt) ? $receipt->payer_account_id : '');
                            if (isset($payerAccounts)) {
                                $payersForSelect = $payerAccounts;
                            } elseif (!empty($customerIds)) {
                                $payersForSelect = \App\Models\Accounts::whereIn('id', $customerIds)->where('status', 1)->orderBy('name')->get();
                                if ($selectedPayerId && !$payersForSelect->contains('id', (int) $selectedPayerId)) {
                                    $currentPayer = \App\Models\Accounts::withoutGlobalScope('branch')->find($selectedPayerId);
                                    if ($currentPayer) {
                                        $payersForSelect = $payersForSelect->prepend($currentPayer);
                                    }
                                }
                            } else {
                                $payersForSelect = \App\Models\Accounts::where('status', 1)->orderBy('name')->get();
                                if ($selectedPayerId && !$payersForSelect->contains('id', (int) $selectedPayerId)) {
                                    $currentPayer = \App\Models\Accounts::withoutGlobalScope('branch')->find($selectedPayerId);
                                    if ($currentPayer) {
                                        $payersForSelect = $payersForSelect->prepend($currentPayer);
                                    }
                                }
                            }
                        @endphp
                        <select name="payer_account_id" id="payer_account_id" class="form-control select2 rpf-input" required>
                            <option value="">-- Select Sending Account --</option>
                            @foreach($payersForSelect as $payer)
                                <option data-customerId="{{ $payer->ref_id }}"
                                        data-customerName="{{ $payer->name }}"
                                        value="{{ $payer->id }}"
                                        {{ (string) $selectedPayerId === (string) $payer->id ? 'selected' : '' }}>
                                    {{ $payer->account_code }} - {{ $payer->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="form-group col-md-6">
                    <label class="rpf-label" for="receipt_amount">Receipt Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">{{ $currencyCode }}</span>
                        {!! Form::number('amount', null, ['class' => 'form-control rpf-input', 'step' => 'any', 'placeholder' => 'Enter amount', 'id' => 'receipt_amount']) !!}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="rpf-attach-box">
                @include('partials.universal_document_upload', [
                  'name' => 'attachment',
                  'label' => null,
                  'required' => false,
                  'inputClass' => 'form-control rpf-input',
                  'showHint' => true,
                  'variant' => 'dropzone',
                  'uploadLabel' => 'Upload File',
                  'existingUrl' => !empty($receipt?->attachment) ? url('storage/vouchers/' . ltrim($receipt->attachment, '/')) : null,
                  'existingName' => !empty($receipt?->attachment) ? basename($receipt->attachment) : null,
                ])
                <div class="rpf-attach-hint">Multiple pages combined into one PDF.</div>
            </div>
        </div>
    </div>

    <div class="rpf-section mt-4">
        <h6 class="rpf-section-title">Narration / Description</h6>
        <div class="form-group mb-0">
            <label for="description" class="rpf-label">Main Narration / Description:</label>
            {!! Form::textarea('description', null, [
                'class' => 'form-control rpf-input',
                'rows' => 3,
                'placeholder' => 'Enter description or notes about this receipt...',
                'id' => 'description',
            ]) !!}
        </div>
    </div>

            @if((isset($invoices) && $invoices->count() > 0) || (isset($existingInvoices) && $existingInvoices->count() > 0))
            <input type="hidden" value="{{ $invoiceType }}" name="invoice_type">
            <div class="rpf-section mt-4">
                <h6 class="rpf-section-title">Select Invoices for Receipt</h6>
                <div class="table-responsive rpf-invoice-scroll">
                    <table class="table table-bordered rpf-invoice-table" id="invoices-table">
                        <colgroup>
                            <col style="width:5%">
                            <col style="width:11%">
                            <col style="width:20%">
                            <col style="width:12%">
                            <col style="width:12%">
                            <col style="width:11%">
                            <col style="width:12%">
                            <col style="width:17%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th width="50px">
                                    <input type="checkbox" id="select-all-invoices">
                                </th>
                                <th>Invoice #</th>
                                @if(($invoiceType ?? '') == 'customer')<th>Customer</th>@else<th>Leasing Company</th>@endif
                                <th>Billing Month</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Balance Due</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(isset($existingInvoices) && $existingInvoices->count() > 0)
                                @foreach($existingInvoices as $invoice)
                                <tr data-invoice-id="{{ $invoice->id }}"
                                    data-balance="{{ $invoice->balance + $invoice->partial_paid_amount[$receipt->id] }}"
                                    data-reference="{{ $invoice->invoice_number }}"
                                    data-old-payment="{{ $invoice->partial_paid_amount[$receipt->id] ?? 0 }}"
                                    data-customer-id="{{ $invoice->customer->id ?? $invoice->leasingCompany->id }}"
                                    data-customer-name="{{ $invoice->customer->name ?? $invoice->leasingCompany->name }}">
                                    <td class="text-center">
                                        <input type="checkbox" name="invoice_ids[]" value="{{ $invoice->id }}" class="invoice-checkbox" checked>
                                    </td>
                                    <td>{{ $invoice->invoice_number }}</td>
                                    <td class="rpf-party-cell">{{ $invoice->customer->name ?? $invoice->leasingCompany->name ?? '-' }}</td>
                                    <td>{{ $invoice->billing_month ? date('M-Y', strtotime($invoice->billing_month)) : '-' }}</td>
                                    <td class="text-right">{{ number_format($invoice->total ?? $invoice->total_amount, 2) }}</td>
                                    <td class="text-right">{{ number_format($invoice->paid_amount - $invoice->partial_paid_amount[$receipt->id], 2) }}</td>
                                    <td class="text-right text-danger">{{ number_format($invoice->balance + $invoice->partial_paid_amount[$receipt->id], 2) }}</td>
                                    <td>
                                        <input type="number" name="payment_amounts[{{ $invoice->id }}]"
                                            class="form-control payment-amount rpf-input"
                                            step="any"
                                            placeholder="Amount"
                                            data-max="{{ $invoice->total ?? $invoice->total_amount }}"
                                            value="{{ $invoice->partial_paid_amount[$receipt->id] ?? 0 }}">
                                    </td>
                                </tr>
                                @endforeach
                            @endif
                            @foreach(($invoices ?? collect()) as $invoice)
                            <tr data-invoice-id="{{ $invoice->id }}"
                                data-balance="{{ $invoice->balance }}"
                                data-reference="{{ $invoice->invoice_number }}"
                                data-customer-id="{{ $invoice->customer->id ?? $invoice->leasingCompany->id }}"
                                data-customer-name="{{ $invoice->customer->name ?? $invoice->leasingCompany->name }}">
                                <td class="text-center">
                                    <input type="checkbox" name="invoice_ids[]" value="{{ $invoice->id }}" class="invoice-checkbox">
                                </td>
                                <td>{{ $invoice->invoice_number ?? $invoice->id }}</td>
                                <td class="rpf-party-cell">{{ $invoice->customer->name ?? $invoice->leasingCompany->name ?? '-' }}</td>
                                <td>{{ $invoice->billing_month ? date('M-Y', strtotime($invoice->billing_month)) : '-' }}</td>
                                <td class="text-right">{{ number_format($invoice->total ?? $invoice->total_amount, 2) }}</td>
                                <td class="text-right">{{ number_format($invoice->paid_amount ?? 0, 2) }}</td>
                                <td class="text-right text-danger">{{ number_format($invoice->balance, 2) }}</td>
                                <td>
                                    <input type="number" name="payment_amounts[{{ $invoice->id }}]"
                                           class="form-control payment-amount rpf-input"
                                           step="any"
                                           placeholder="Amount"
                                           data-max="{{ $invoice->balance }}"
                                           disabled>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="rpf-table-footer">
                    Total selected receipt: <strong>{{ $currencyCode }} <span id="total-selected-payment">0.00</span></strong>
                </div>
            </div>
            @endif

            <div class="row g-3 mt-1">
                <div class="col-lg-7"></div>
                <div class="col-lg-5">
                    <div class="rpf-summary">
                        <div class="rpf-summary-row">
                            <span>Receipt Amount:</span>
                            <span>{{ $currencyCode }} <span id="display_amount">0.00</span></span>
                        </div>
                        @if(isset($invoices) && $invoices->count() > 0)
                        <div class="rpf-summary-row">
                            <span>Invoice Allocation:</span>
                            <span>{{ $currencyCode }} <span id="total_invoice_payment">0.00</span></span>
                        </div>
                        <div class="rpf-summary-row">
                            <span>Difference:</span>
                            <span id="payment_difference" class="text-success">{{ $currencyCode }} 0.00</span>
                        </div>
                        @endif
                        <div class="rpf-summary-row">
                            <span>Amount in Words:</span>
                            <small class="text-muted" id="amount_in_words">Zero only</small>
                        </div>
                    </div>
                </div>
            </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        dropdownParent: $('#formajax').closest('.modal-content').length
            ? $('#formajax').closest('.modal-content')
            : $('#formajax'),
        allowClear: true,
        placeholder: 'Select'
    });

    // Initialize custom file input
    $('.custom-file-input').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName);
    });

    // Function to get selected customer ID from payer select
    function getSelectedCustomerId() {
        var $payerSelect = $('#payer_account_id, [name="payer_account_id"]');
        var selectedOption = $payerSelect.find('option:selected');
        
        // Try to get customer ID from different data attributes
        var customerId = selectedOption.data('customerid') || 
                        selectedOption.data('customer-id') || 
                        selectedOption.data('customerId');
        
        
        // For leasing company case with hidden input
        if (!customerId && $('input[name="payer_account_id"]').length) {
            customerId = $('input[name="payer_account_id"]').data('customer-id') || 
                        $('input[name="payer_account_id"]').data('customerId');
        }
        
        return customerId;
    }

    // Function to get selected customer name from payer select
    function getSelectedCustomerName() {
        var $payerSelect = $('#payer_account_id, [name="payer_account_id"]');
        var selectedOption = $payerSelect.find('option:selected');
        if (!selectedOption.val()) return null; // placeholder has no value
        var customerName = selectedOption.data('customername') || 
                          selectedOption.data('customer-name') || 
                          selectedOption.data('customerName');
        
        
        // Try to get from text if not found
        if (!customerName && selectedOption.text()) {
            var text = selectedOption.text();
            customerName = text.split(' - ')[1] || text;
        }
        
        return customerName;
    }

    // Payer/Customer selection change handler
    $('#payer_account_id, [name="payer_account_id"]').on('change', function() {
        var selectedCustomerId = getSelectedCustomerId();
        var selectedCustomerName = getSelectedCustomerName();
        
        console.log('Selected Customer ID:', selectedCustomerId);
        console.log('Selected Customer Name:', selectedCustomerName);
        
        if (selectedCustomerId || selectedCustomerName) {
            // Filter invoices based on selected payer/customer
            var visibleCount = 0;
            $('#invoices-table tbody tr').each(function() {
                var $row = $(this);
                var invoiceCustomerId = $row.data('customer-id');
                var invoiceCustomerName = $row.data('customer-name');
                console.log('invoice Customer ID:', invoiceCustomerId);
                console.log('invoice Customer Name:', invoiceCustomerName);
                
                var matches = false;
                
                // Compare by customer ID if both exist
                if (selectedCustomerId && invoiceCustomerId) {
                    matches = (String(invoiceCustomerId) === String(selectedCustomerId));
                }
                
                // If not matched by ID, try by name
                if (!matches && selectedCustomerName && invoiceCustomerName) {
                    matches = (invoiceCustomerName.toLowerCase() === selectedCustomerName.toLowerCase());
                }
                
                if (matches) {
                    $row.show();
                    visibleCount++;
                } else {
                    // Uncheck and disable if hidden
                    var $checkbox = $row.find('.invoice-checkbox');
                    if ($checkbox.prop('checked')) {
                        $checkbox.prop('checked', false).trigger('change');
                    }
                    $row.hide();
                }
            });
            
            if (visibleCount === 0) {
                toastr.info('No invoices found for this customer');
            }
        } else {
            // Show all invoices if no payer selected
            $('#invoices-table tbody tr').show();
        }
        
        // Update select all checkbox state
        updateSelectAllState();
        updateTotalPayment();
        validatePaymentDistribution();
    });

    // Invoice checkbox change handler
    $('.invoice-checkbox').on('change', function() {
        var $row = $(this).closest('tr');
        var $paymentInput = $row.find('.payment-amount');
        var $receiptAmount = parseFloat($('#receipt_amount').val()) || 0;
        var $totalSelectedPayment = parseFloat($('#total-selected-payment').text()) || 0;
        var $difference = ($receiptAmount > 0 ) ? $receiptAmount - $totalSelectedPayment : 0;
        var rowRef = $row.data('reference') || '';
        var Reference = $('#reference').val() || '';
        
        if ($(this).prop('checked')) {
            $paymentInput.prop('disabled', false);
            
            // Add reference to receipt reference field
            if (!Reference.includes(rowRef)) {
                $('#reference').val((Reference + ' ' + rowRef).trim());
            }
            
            // Auto-fill with balance if empty
            if (!$paymentInput.val() || parseFloat($paymentInput.val()) === 0) {
                var maxAllowed = parseFloat($paymentInput.data('max')) || 0;
                if (maxAllowed > $difference && $difference > 0) {
                    $paymentInput.val($difference.toFixed(2));
                    toastr.warning('Total Selected Payment cannot exceed Receipt Amount.');
                } else if (maxAllowed > 0) {
                    $paymentInput.val(maxAllowed.toFixed(2));
                }
                $paymentInput.trigger('change');
            }
            
            // Auto-select the payer if not already selected
            var invoiceCustomerId = $row.data('customer-id');
            var $payerSelect = $('#payer_account_id, [name="payer_account_id"]');
            var currentSelection = $payerSelect.val();
            
            if (invoiceCustomerId && !currentSelection) {
                // Try to find option with matching customer ID in data attributes
                var matchedOption = null;
                $payerSelect.find('option').each(function() {
                    var optionCustomerId = $(this).data('customerid') || 
                                          $(this).data('customer-id') || 
                                          $(this).data('customerId');
                    if (optionCustomerId && String(optionCustomerId) === String(invoiceCustomerId)) {
                        matchedOption = $(this);
                        return false;
                    }
                });
                
                if (matchedOption && matchedOption.length) {
                    $payerSelect.val(matchedOption.val()).trigger('change');
                    toastr.info('Customer "' + $row.data('customer-name') + '" selected automatically');
                } else {
                    // If no matching option found, try to set by value if it's the customer ID
                    var optionByValue = $payerSelect.find('option[value="' + invoiceCustomerId + '"]');
                    if (optionByValue.length) {
                        $payerSelect.val(invoiceCustomerId).trigger('change');
                        toastr.info('Customer "' + $row.data('customer-name') + '" selected automatically');
                    }
                }
            }
        } else {
            // Remove reference from receipt reference field
            Reference = Reference.replace(rowRef, '').trim();
            $('#reference').val(Reference);
            $paymentInput.prop('disabled', true);
            $paymentInput.val(0);
            $paymentInput.trigger('change');
        }
        
        updateTotalPayment();
        validatePaymentDistribution();
        updateSelectAllState();
    });

    // Payment amount change handler
    $('.payment-amount').on('keyup change', function() {
        var $row = $(this).closest('tr');
        var maxAmount = parseFloat($(this).data('max')) || 0;
        var enteredAmount = parseFloat($(this).val()) || 0;
        var receiptAmount = parseFloat($('#receipt_amount').val()) || 0;
        var total = updateTotalPayment();
        var difference = (receiptAmount > 0) ? (receiptAmount - total) : 0;
        
        // Validate amount against invoice balance
        if (enteredAmount > maxAmount) {
            $(this).val(maxAmount);
            enteredAmount = maxAmount;
            toastr.warning('Payment amount cannot exceed invoice balance');
        }
        
        // Validate against total receipt amount
        if (total > receiptAmount && receiptAmount > 0) {
            var excess = total - receiptAmount;
            var newVal = enteredAmount - excess;
            if (newVal > 0) {
                $(this).val(newVal);
                enteredAmount = newVal;
                toastr.warning('Total Selected Payment cannot exceed Receipt Amount. Adjusted to fit remaining amount.');
            } else {
                $(this).val(0);
                enteredAmount = 0;
            }
        }
        
        if (enteredAmount < 0) {
            $(this).val(0);
            enteredAmount = 0;
        }
        
        updateTotalPayment();
        validatePaymentDistribution();
    });

    // Receipt amount change handler
    $('#receipt_amount').on('keyup change', function() {
        var amount = parseFloat($(this).val()) || 0;
        $('#display_amount').text(amount.toFixed(2));
        $('#amount_in_words').text(numberToWords(amount));
        updateTotalPayment();
        validatePaymentDistribution();
        
        // Adjust payment amounts if they exceed new receipt amount
        adjustPaymentsToReceiptAmount(amount);
    });

    // Select All Invoices (only visible ones)
    $('#select-all-invoices').on('change', function() {
        var isChecked = $(this).prop('checked');
        $('#invoices-table tbody tr:visible .invoice-checkbox').prop('checked', isChecked).trigger('change');
    });

    // Function to update select all checkbox state
    function updateSelectAllState() {
        var totalVisible = $('#invoices-table tbody tr:visible').length;
        var checkedVisible = $('#invoices-table tbody tr:visible .invoice-checkbox:checked').length;
        
        if (totalVisible === 0) {
            $('#select-all-invoices').prop('checked', false).prop('disabled', true);
        } else {
            $('#select-all-invoices').prop('disabled', false);
            if (checkedVisible === totalVisible) {
                $('#select-all-invoices').prop('checked', true);
            } else {
                $('#select-all-invoices').prop('checked', false);
            }
        }
    }

    // Update total payment from invoices
    function updateTotalPayment() {
        var total = 0;
        $('.payment-amount:not(:disabled)').each(function() {
            var val = parseFloat($(this).val()) || 0;
            total += val;
        });
        $('#total_invoice_payment').text(total.toFixed(2));
        $('#total-selected-payment').text(total.toFixed(2));
        return total;
    }
    
    // Validate payment distribution
    function validatePaymentDistribution() {
        var receiptAmount = parseFloat($('#receipt_amount').val()) || 0;
        var totalPayment = parseFloat($('#total_invoice_payment').text()) || 0;
        var difference = receiptAmount - totalPayment;
        
        $('#payment_difference').text('{{ \App\Helpers\Currency::code() }} ' + difference.toFixed(2));
        
        if (Math.abs(difference) < 0.01) {
            $('#payment_difference').removeClass('text-danger').removeClass('text-warning').addClass('text-success');
        } else if (difference > 0) {
            $('#payment_difference').removeClass('text-success').removeClass('text-danger').addClass('text-warning');
        } else if (difference < 0) {
            $('#payment_difference').removeClass('text-success').removeClass('text-warning').addClass('text-danger');
        }
    }

    // Adjust payment amounts when receipt amount changes
    function adjustPaymentsToReceiptAmount(receiptAmount) {
        var totalPayment = parseFloat($('#total_invoice_payment').text()) || 0;
        
        if (totalPayment > receiptAmount && receiptAmount > 0) {
            var excess = totalPayment - receiptAmount;
            var $lastCheckedInput = $('.payment-amount:not(:disabled)').last();
            
            if ($lastCheckedInput.length) {
                var currentVal = parseFloat($lastCheckedInput.val()) || 0;
                var newVal = currentVal - excess;
                
                if (newVal < 0) {
                    newVal = 0;
                }
                
                $lastCheckedInput.val(newVal.toFixed(2));
                $lastCheckedInput.trigger('change');
                toastr.warning('Total payment adjusted to match receipt amount');
            }
        }
    }

    // Also trigger filter when leasing company is preset (hidden input case)
    if ($('input[name="payer_account_id"]').length && $('input[name="payer_account_id"]').val()) {
        setTimeout(function() {
            $('#payer_account_id, [name="payer_account_id"]').trigger('change');
        }, 100);
    }

    // Trigger initial calculations and set up initial filter if payer is pre-selected
    setTimeout(function() {
        var $payerSelect = $('#payer_account_id, [name="payer_account_id"]');
        if ($payerSelect.val()) {
            $payerSelect.trigger('change');
        }
        $('#receipt_amount').trigger('change');
        updateSelectAllState();
    }, 100);
});

// Simple number to words converter
function numberToWords(num) {
    if (num === 0) return 'Zero only';
    
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    
    let words = '';
    let rupees = Math.floor(num);
    let paise = Math.round((num - rupees) * 100);
    
    if (rupees > 0) {
        if (rupees >= 10000000) {
            words += convertToWords(Math.floor(rupees / 10000000)) + ' Crore ';
            rupees %= 10000000;
        }
        if (rupees >= 100000) {
            words += convertToWords(Math.floor(rupees / 100000)) + ' Lakh ';
            rupees %= 100000;
        }
        if (rupees >= 1000) {
            words += convertToWords(Math.floor(rupees / 1000)) + ' Thousand ';
            rupees %= 1000;
        }
        if (rupees >= 100) {
            words += convertToWords(Math.floor(rupees / 100)) + ' Hundred ';
            rupees %= 100;
        }
        if (rupees > 0) {
            words += convertToWords(rupees);
        }
    }
    
    words += ' Dirhams';
    
    if (paise > 0) {
        words += ' and ' + convertToWords(paise) + ' Paise';
    }
    
    return words + ' only';
    
    function convertToWords(n) {
        if (n < 20) return ones[n];
        return tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
    }
}
</script>

<style>
.uvf-form #invoices-table thead { position: sticky; top: 0; z-index: 10; }
.uvf-form #invoices-table tfoot { position: sticky; bottom: 0; z-index: 10; }
.uvf-form #invoices-table th,
.uvf-form #invoices-table td { vertical-align: middle; }
.uvf-form .payment-amount { width: 100%; max-width: 100%; min-width: 0; margin: 0; }
.uvf-form .rpf-invoice-scroll { max-height: 400px; overflow-x: hidden; overflow-y: auto; }
.uvf-form #amount_in_words { font-style: italic; word-break: break-word; }
</style>