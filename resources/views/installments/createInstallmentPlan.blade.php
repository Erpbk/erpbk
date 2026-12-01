@php
  $currencyCode = \App\Helpers\Currency::code();
  $categoryName = $account->renewalCategory->name
    ?? $account->licenseCategory->name
    ?? ($activeCategoryName ?? 'Visa');
  $personName = $account->name ?? $rider->name ?? '—';
@endphp
<form action="{{ route($installmentStoreRoute ?? 'Installments.createInstallmentPlan') }}" method="POST" id="formajax" class="installment-plan-form visa-installment-form">
    @csrf
    <input type="hidden" name="rider_id" value="{{ $account->id }}">
    @if(!empty($branchId))
    <input type="hidden" name="branch_id" value="{{ $branchId }}">
    @endif

    <div class="modal-body visa-inst-body">
        @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @if(empty($branchId) && (empty($branches) || $branches->isEmpty()))
        <div class="alert alert-warning">
            This rider has no branch. Assign a branch on the rider profile before creating an installment plan.
        </div>
        @endif

        <div class="visa-inst-rider">
            <div class="visa-inst-rider-label">Rider Information</div>
            <div class="visa-inst-rider-name">{{ $personName }} — {{ $categoryName }}</div>
            @if($branch)
            <div class="visa-inst-rider-meta">Branch: {{ $branch->name }}@if($branch->code) - {{ $branch->code }}@endif</div>
            @elseif(!empty($branches) && $branches->isNotEmpty())
            <div class="form-group mb-0 mt-2">
                <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                <select name="branch_id" id="branch_id" class="form-select visa-inst-input" required>
                    <option value="">Select branch</option>
                    @foreach($branches as $branchOption)
                    <option value="{{ $branchOption->id }}">{{ $branchOption->name }}@if($branchOption->code) - {{ $branchOption->code }}@endif</option>
                    @endforeach
                </select>
            </div>
            @else
            <div class="text-danger small mt-1">No branch is assigned to this rider. Add a branch on the rider profile first.</div>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label for="reference_number" class="form-label">Reference Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control visa-inst-input" id="reference_number" name="reference_number" placeholder="xxx" required>
                    <small class="form-text text-muted">Reference number for this installment plan</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label for="number_of_installments" class="form-label">Number of Installments <span class="text-danger">*</span></label>
                    <select class="form-control visa-inst-input" id="number_of_installments" name="number_of_installments" required>
                        <option value="">Select installments</option>
                        @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ $i }} Installment{{ $i > 1 ? 's' : '' }}</option>
                        @endfor
                    </select>
                    <small class="form-text text-muted">Select the number of installments (e.g., 3, 6, 12)</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label for="total_amount" class="form-label">Total Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" class="form-control visa-inst-input" id="total_amount" name="total_amount" required>
                    <small class="form-text text-muted">Enter total amount (e.g., 12,000)</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label for="billing_month" class="form-label">Starting Billing Month <span class="text-danger">*</span></label>
                    <input type="month" class="form-control visa-inst-input" id="billing_month" name="billing_month" value="{{ date('Y-m') }}" required>
                    <small class="form-text text-muted">Select the first billing month</small>
                </div>
            </div>
        </div>

        <div class="visa-inst-amounts" id="installment-inputs-section" style="display: none;">
            <div class="visa-inst-amounts-hd">
                Individual Installment Amounts
                <span>(Editable — System will auto-adjust remaining installments)</span>
            </div>
            <div class="row g-3" id="installment-inputs"></div>
            <div class="visa-inst-summary">
                <div class="visa-inst-sum is-total">
                    <i class="ti ti-cash"></i>
                    <div>
                        <em>Total Amount</em>
                        <b>{{ $currencyCode }} <span id="total-display">0.00</span></b>
                    </div>
                </div>
                <div class="visa-inst-sum is-remain">
                    <i class="ti ti-scale"></i>
                    <div>
                        <em>Remaining Balance</em>
                        <b>{{ $currencyCode }} <span id="remaining-balance">0.00</span></b>
                    </div>
                </div>
            </div>
        </div>

        <div class="visa-inst-preview" id="installment-preview-section" style="display: none;">
            <div class="visa-inst-preview-hd">Installment Preview</div>
            <div id="installment-preview"></div>
        </div>
    </div>

    <div class="action-btn visa-inst-actions">
        <button type="button" class="visa-inst-cancel" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="rider-btn visa-inst-save" id="submitBtn" disabled
            @if(empty($branchId) && (empty($branches) || $branches->isEmpty()))
            title="Assign a branch to this rider first"
            @endif>
            <i class="ti ti-plus"></i>Create Installment Plan
        </button>
    </div>
</form>

<script>
    $(document).ready(function() {
        var currencyCode = @json($currencyCode);
        var installmentAmounts = [];
        var totalAmount = 0;
        var numberOfInstallments = 0;
        var modal = document.getElementById('modalTop');
        if (modal) {
            modal.classList.add('visa-installment-modal');
            var header = modal.querySelector('.modal-header');
            if (header) {
                if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
                    window.NbWaveBanner.applyModal(header, { plus: true });
                } else {
                    header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
                }
            }
        }

        function generateInstallmentInputs() {
            var totalAmountValue = parseFloat($('#total_amount').val());
            var numberOfInstallmentsValue = parseInt($('#number_of_installments').val(), 10);
            var billingMonth = $('#billing_month').val();

            if (!totalAmountValue || !numberOfInstallmentsValue || !billingMonth) {
                $('#installment-inputs-section').hide();
                $('#installment-preview-section').hide();
                $('#submitBtn').prop('disabled', true);
                return;
            }

            totalAmount = totalAmountValue;
            numberOfInstallments = numberOfInstallmentsValue;

            var equalAmount = totalAmount / numberOfInstallments;
            installmentAmounts = new Array(numberOfInstallments).fill(equalAmount);

            var html = '';
            for (var i = 0; i < numberOfInstallments; i++) {
                var currentDate = new Date(billingMonth + '-01');
                currentDate.setMonth(currentDate.getMonth() + i);
                var formattedMonth = currentDate.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'long'
                });

                html += ''
                    + '<div class="col-md-6 col-lg-4">'
                    +   '<div class="form-group mb-0">'
                    +     '<label for="installment_' + i + '" class="form-label">Installment ' + (i + 1) + '</label>'
                    +     '<div class="input-group visa-inst-money">'
                    +       '<span class="input-group-text">' + currencyCode + '</span>'
                    +       '<input type="number" step="0.01" min="0" class="form-control visa-inst-input installment-input"'
                    +         ' id="installment_' + i + '" data-index="' + i + '"'
                    +         ' value="' + equalAmount.toFixed(2) + '" placeholder="0.00">'
                    +     '</div>'
                    +     '<small class="form-text text-muted">Billing: ' + formattedMonth + '</small>'
                    +   '</div>'
                    + '</div>';
            }

            $('#installment-inputs').html(html);
            $('#installment-inputs-section').show();
            updateTotals();
            generatePreview();
        }

        function adjustRemainingInstallments(changedIndex, newAmount) {
            if (numberOfInstallments <= 1) return;

            installmentAmounts[changedIndex] = parseFloat(newAmount) || 0;
            var remainingBalance = totalAmount - installmentAmounts[changedIndex];
            var remainingInstallments = [];
            for (var i = 0; i < numberOfInstallments; i++) {
                if (i !== changedIndex) remainingInstallments.push(i);
            }
            if (!remainingInstallments.length) return;

            var amountPerInstallment = remainingBalance / remainingInstallments.length;
            var roundedAmount = Math.floor(amountPerInstallment * 100) / 100;

            remainingInstallments.forEach(function(index, i) {
                if (i === remainingInstallments.length - 1) {
                    var usedAmount = installmentAmounts[changedIndex] + (roundedAmount * (remainingInstallments.length - 1));
                    var lastAmount = totalAmount - usedAmount;
                    installmentAmounts[index] = lastAmount;
                    $('#installment_' + index).val(lastAmount.toFixed(2));
                } else {
                    installmentAmounts[index] = roundedAmount;
                    $('#installment_' + index).val(roundedAmount.toFixed(2));
                }
            });

            updateTotals();
            generatePreview();
        }

        function updateTotals() {
            var currentTotal = installmentAmounts.reduce(function(sum, amount) { return sum + amount; }, 0);
            var remainingBalance = totalAmount - currentTotal;

            $('#total-display').text(currentTotal.toFixed(2));
            $('#remaining-balance').text(remainingBalance.toFixed(2));

            var $remain = $('#remaining-balance').closest('.visa-inst-sum');
            $remain.removeClass('is-ok is-warn is-bad');
            if (Math.abs(remainingBalance) < 0.01) {
                $remain.addClass('is-ok');
            } else if (remainingBalance > 0) {
                $remain.addClass('is-warn');
            } else {
                $remain.addClass('is-bad');
            }
        }

        function generatePreview() {
            var billingMonth = $('#billing_month').val();
            if (!billingMonth || !installmentAmounts.length) {
                $('#installment-preview-section').hide();
                return;
            }

            var html = '<div class="table-responsive"><table class="table visa-inst-table mb-0">';
            html += '<thead><tr><th>#</th><th>Billing Month</th><th>Amount</th><th>Status</th></tr></thead><tbody>';

            for (var i = 0; i < numberOfInstallments; i++) {
                var currentDate = new Date(billingMonth + '-01');
                currentDate.setMonth(currentDate.getMonth() + i);
                var formattedMonth = currentDate.toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'long'
                });
                html += '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td>' + formattedMonth + '</td>'
                    + '<td>' + currencyCode + ' ' + installmentAmounts[i].toFixed(2) + '</td>'
                    + '<td><span class="visa-inst-pill">Pending</span></td>'
                    + '</tr>';
            }

            var currentTotal = installmentAmounts.reduce(function(sum, amount) { return sum + amount; }, 0);
            html += '</tbody><tfoot><tr><td colspan="2"><strong>Total</strong></td>'
                + '<td colspan="2"><strong>' + currencyCode + ' ' + currentTotal.toFixed(2) + '</strong></td></tr></tfoot>'
                + '</table></div>';

            $('#installment-preview').html(html);
            $('#installment-preview-section').show();

            var remainingBalance = totalAmount - currentTotal;
            $('#submitBtn').prop('disabled', Math.abs(remainingBalance) >= 0.01);
        }

        $('#number_of_installments, #total_amount, #billing_month').on('change input', function() {
            generateInstallmentInputs();
        });

        $(document).off('input.visaInst', '.installment-input').on('input.visaInst', '.installment-input', function() {
            var index = parseInt($(this).data('index'), 10);
            var newAmount = parseFloat($(this).val()) || 0;
            if (newAmount < 0) {
                $(this).val('0.00');
                return;
            }
            adjustRemainingInstallments(index, newAmount);
        });

        $('#formajax.installment-plan-form').on('submit', function(e) {
            var $form = $(this);
            var totalAmountValue = parseFloat($('#total_amount').val());
            var numberOfInstallmentsValue = parseInt($('#number_of_installments').val(), 10);
            var billingMonth = $('#billing_month').val();
            var branchId = $form.find('[name="branch_id"]').val();

            if (!branchId) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('Please select or assign a branch before creating the installment plan.');
                return false;
            }

            if (!totalAmountValue || !numberOfInstallmentsValue || !billingMonth) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('Please fill in all required fields.');
                return false;
            }

            if (totalAmountValue <= 0) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('Total amount must be greater than zero.');
                return false;
            }

            if (numberOfInstallmentsValue <= 0 || numberOfInstallmentsValue > 12) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('Number of installments must be between 1 and 12.');
                return false;
            }

            var currentTotal = installmentAmounts.reduce(function(sum, amount) { return sum + amount; }, 0);
            var remainingBalance = totalAmountValue - currentTotal;
            var roundedDifference = Math.round(remainingBalance * 100) / 100;

            if (Math.abs(roundedDifference) <= 0.05 && installmentAmounts.length > 0) {
                var lastIndex = installmentAmounts.length - 1;
                installmentAmounts[lastIndex] = Math.round((installmentAmounts[lastIndex] + roundedDifference) * 100) / 100;
            } else if (Math.abs(roundedDifference) > 0.05) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('The sum of all installments must equal the total amount. Please adjust the installment amounts.');
                return false;
            }

            $form.find('input[name^="installment_amounts"]').remove();
            installmentAmounts.forEach(function(amount, index) {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'installment_amounts[' + index + ']',
                    value: amount.toFixed(2)
                }).appendTo($form);
            });

            $('#submitBtn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-2"></i>Creating...');
        });
    });
</script>
