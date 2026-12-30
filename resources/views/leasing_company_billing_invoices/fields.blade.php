<script src="{{ asset('js/modal_custom.js') }}"></script>
@php
$currencyCode = \App\Helpers\Currency::code();
$invItemsCols = '2.2fr .7fr .9fr .7fr .9fr 1fr .5fr';
$selectedCustomer = isset($cloneFromInvoice) ? $cloneFromInvoice->customer_id : (isset($invoice) ? $invoice->customer_id : (isset($bikeRentCustomer) && $bikeRentCustomer ? $bikeRentCustomer->id : null));
$isClone = isset($cloneFromInvoice);
$calculatedSubtotal = 0;
$calculatedVat = 0;
if(isset($invoice)) {
    foreach($invoice->items as $item) {
        $prorated = $item->rental_amount * (($item->days ?? 1) / 30);
        $taxAmt = $prorated * ($item->tax_rate / 100);
        $calculatedSubtotal += $prorated;
        $calculatedVat += $taxAmt;
    }
}
$calculatedTotal = $calculatedSubtotal + $calculatedVat;
@endphp

@include('invoices.partials.invoice_form_styles', ['invItemsCols' => $invItemsCols])

@php
$attachmentPath = isset($invoice) ? ($invoice->attachment ?? null) : null;
$attachmentUrl = ($attachmentPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($attachmentPath))
  ? storage_url($attachmentPath)
  : null;
$attachmentName = $attachmentPath ? basename((string) $attachmentPath) : null;
$attachmentIsPdf = $attachmentName
  ? str_ends_with(strtolower($attachmentName), '.pdf')
  : false;
@endphp

<div class="inv-form-wrap leasing-billing-invoice-fields" style="--inv-items-cols: {{ $invItemsCols }}">
    <div class="rider-dz-card rider-dz-details">
        <h4><span>Invoice details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="row g-3 text-start align-items-start">
                <div class="col-md-7">
                    <div class="row g-3">
                        <div class="form-group col-md-6">
                            <label class="form-label">Invoice Date</label>
                            <input type="date" class="form-control" value="{{ isset($cloneFromInvoice) ? $cloneFromInvoice->inv_date : (isset($invoice) ? \Carbon\Carbon::parse($invoice->inv_date)->format('Y-m-d') : date('Y-m-d')) }}" name="inv_date" placeholder="Invoice Date">
                        </div>
                        <div class="form-group col-md-6">
                            <label class="form-label">Billing Month</label>
                            <input type="month" name="billing_month" class="form-control" value="{{ isset($nextBillingMonth) ? $nextBillingMonth : (isset($invoice) && $invoice->billing_month ? date('Y-m', strtotime($invoice->billing_month)) : date('Y-m')) }}" id="billing_month" />
                        </div>
                        <div class="form-group {{ (isset($invoice) || isset($cloneFromInvoice)) ? 'col-md-6' : 'col-12' }}">
                            <label class="form-label">Reference Number <span class="text-danger">*</span></label>
                            <input type="text" name="reference_number" class="form-control" value="{{ isset($cloneFromInvoice) ? '' : (isset($invoice) ? $invoice->reference_number : '') }}" placeholder="Reference No." required>
                        </div>
                        @if(isset($invoice) || isset($cloneFromInvoice))
                        <div class="form-group col-md-6">
                            <label class="form-label">Invoice Number <span class="text-danger">*</span></label>
                            <input type="text" name="customer_invoice_number" class="form-control" value="{{ isset($cloneFromInvoice) ? '' : (isset($invoice) ? $invoice->customer_invoice_number : '') }}" placeholder="Invoice No." required>
                        </div>
                        @endif
                        <div class="form-group col-12">
                            <label class="form-label">Customer</label>
                            {!! Form::select('customer_id', $bikeRentCustomers, $selectedCustomer, ['class' => 'form-control select2', 'id' => 'billing_invoice_customer_id', 'disabled' => $isClone]) !!}
                            @if($isClone)
                            <input type="hidden" name="customer_id" value="{{ $selectedCustomer }}">
                            <small class="text-muted">Customer is locked when cloning an invoice.</small>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-5 si-attachment-col">
                    @include('partials.universal_document_upload', [
                      'name' => 'attachment',
                      'id' => 'leasing_billing_invoice_attachment',
                      'label' => 'Attachment',
                      'required' => false,
                      'accept' => '.pdf,.jpg,.jpeg,.png,.doc,.docx,image/jpeg,image/png,application/pdf',
                      'labelClass' => 'form-label',
                      'showHint' => true,
                      'compact' => true,
                      'variant' => 'dropzone',
                      'uploadLabel' => 'Upload',
                      'existingUrl' => $attachmentUrl,
                      'existingName' => $attachmentName,
                      'existingIsPdf' => $attachmentIsPdf,
                    ])
                    @if($attachmentUrl)
                    <span class="rider-dz-chip">✓ Current file</span>
                    <a class="rider-dz-view" href="{{ $attachmentUrl }}" target="_blank" rel="noopener">View file</a>
                    <span class="rider-dz-note">Upload only if you want to replace it</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Description</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            {!! Form::textarea('descriptions', isset($cloneFromInvoice) ? $cloneFromInvoice->descriptions : null, ['class' => 'form-control', 'placeholder' => 'Descriptions', 'rows' => 3]) !!}
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Item details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-items-head">
                    <span>Bike</span>
                    <span>Days</span>
                    <span>Monthly Rate</span>
                    <span>VAT %</span>
                    <span>VAT Amount</span>
                    <span>Amount</span>
                    <span>Action</span>
                </div>
                <div id="rows-container">
                    @isset($invoice)
                    @foreach($invoice->items as $item)
                    @php
                    $proratedEdit = $item->rental_amount * (($item->days ?? 1) / 30);
                    $taxAmtEdit = $proratedEdit * ($item->tax_rate / 100);
                    $lineTotalEdit = $proratedEdit + $taxAmtEdit;
                    @endphp
                    <div class="row mt-1 invoice-item-row">
                        <div class="col-md-3 form-group">
                            {!! Form::select('bike_id[]', $bikes, $item->bike_id, ['class' => 'form-control select2 bike-select', 'required' => true]) !!}
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="days[]" value="{{ $item->days ?? 1 }}" class="form-control days" min="1" step="1" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="1">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="number" name="rental_amount[]" value="{{ $item->rental_amount }}" class="form-control rate" step="0.01" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="0.00">
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="tax_rate[]" value="{{ $item->tax_rate }}" class="form-control tax" step="0.01" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="5">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="text" class="form-control tax_amount_display" readonly value="{{ number_format($taxAmtEdit, 2) }}" data-numeric-value="{{ $taxAmtEdit }}" placeholder="0.00">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="text" class="form-control amount" readonly value="{{ number_format($lineTotalEdit, 2) }}" data-numeric-value="{{ $lineTotalEdit }}">
                        </div>
                        <div class="form-group col-md-1 d-flex align-items-center justify-content-center">
                            <a href="javascript:void(0);" class="btn-remove-row" title="Remove"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                    @endforeach
                    @endisset

                    @isset($cloneItems)
                    @foreach($cloneItems as $item)
                    <div class="row mt-1 invoice-item-row">
                        <div class="col-md-3 form-group">
                            {!! Form::select('bike_id[]', $bikes ?? [], $item['bike_id'], ['class' => 'form-control select2 bike-select', 'required' => true]) !!}
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="days[]" value="{{ $item['days'] }}" class="form-control days" min="1" step="1" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="1">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="number" name="rental_amount[]" value="{{ $item['rental_amount'] }}" class="form-control rate" step="0.01" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="0.00">
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="tax_rate[]" value="{{ $item['tax_rate'] }}" class="form-control tax" step="0.01" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="5">
                        </div>
                        <div class="col-md-2 form-group">
                            @php
                            $proratedClone = $item['rental_amount'] * ($item['days'] / 30);
                            $taxAmtClone = $proratedClone * ($item['tax_rate'] / 100);
                            $lineTotalClone = $proratedClone + $taxAmtClone;
                            @endphp
                            <input type="text" class="form-control tax_amount_display" readonly value="{{ number_format($taxAmtClone, 2) }}" data-numeric-value="{{ $taxAmtClone }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="text" class="form-control amount" readonly value="{{ number_format($lineTotalClone, 2) }}" data-numeric-value="{{ $lineTotalClone }}">
                        </div>
                        <div class="form-group col-md-1 d-flex align-items-center justify-content-center">
                            <a href="javascript:void(0);" class="btn-remove-row" title="Remove"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                    @endforeach
                    @endisset

                    @if(!isset($invoice) && !isset($cloneItems))
                    <div class="row mt-1 invoice-item-row">
                        <div class="col-md-3 form-group">
                            {!! Form::select('bike_id[]', $bikes ?? [], null, ['class' => 'form-control select2 bike-select', 'required' => true]) !!}
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="days[]" class="form-control days" min="1" step="1" value="1" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="1">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="number" name="rental_amount[]" class="form-control rate" step="0.01" value="0" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="0.00">
                        </div>
                        <div class="col-md-1 form-group">
                            <input type="number" name="tax_rate[]" class="form-control tax" step="0.01" value="{{ \App\Helpers\Common::getSetting('vat_percentage') ?? 5 }}" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);" placeholder="5">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="text" class="form-control tax_amount_display" readonly value="0.00" data-numeric-value="0">
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="text" class="form-control amount" readonly value="0.00" data-numeric-value="0">
                        </div>
                        <div class="form-group col-md-1 d-flex align-items-center justify-content-center">
                            <a href="javascript:void(0);" class="btn-remove-row" title="Remove"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                    @endif
                </div>
            <div class="mt-2">
                <button type="button" id="add-new-row" class="btn inv-add-item btn-sm">
                    <i class="fa fa-plus"></i> Add Item
                </button>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Totals &amp; notes</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-totals-area">
                <div class="inv-totals-notes">
                    @include('invoices.partials.invoice_note_fields', [
                        'defaultsModule' => 'leasing_company_billing_invoices',
                        'invoice' => $invoice ?? $cloneFromInvoice ?? null,
                        'render' => 'note',
                        'asTotalsNotes' => true,
                    ])
                </div>
                <div class="inv-totals">
                    <div class="inv-summary-row">
                        <span>Subtotal (excl. VAT)</span>
                        <span class="inv-summary-value"><span id="subtotal_display">{{ number_format($calculatedSubtotal, 2, '.', '') }}</span></span>
                    </div>
                    <div class="inv-summary-row">
                        <span>VAT Amount</span>
                        <span class="inv-summary-value"><span id="vat_total_display">{{ number_format($calculatedVat, 2, '.', '') }}</span></span>
                    </div>
                    <div class="inv-summary-row inv-summary-total">
                        <span>Total Due</span>
                        <span class="inv-summary-value"><span id="total_display">{{ number_format($calculatedTotal, 2, '.', '') }}</span> {{ $currencyCode }}</span>
                    </div>
                    <input type="hidden" name="subtotal" id="subtotal" value="{{ number_format($calculatedSubtotal, 2, '.', '') }}">
                    <input type="hidden" name="vat_total" id="vat_total" value="{{ number_format($calculatedVat, 2, '.', '') }}">
                    <input type="hidden" name="total_amount_display" id="total" value="{{ number_format($calculatedTotal, 2, '.', '') }}">
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Terms &amp; conditions</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            @include('invoices.partials.invoice_note_fields', [
                'defaultsModule' => 'leasing_company_billing_invoices',
                'invoice' => $invoice ?? $cloneFromInvoice ?? null,
                'render' => 'terms',
            ])
        </div>
    </div>
</div>

<script>
    window.leasing_getDaysInMonth = function() {
        return 30;
    };

    window.leasing_calculate_price = function(el) {
        var row = $(el).closest('.invoice-item-row');
        var monthlyRate = parseFloat(row.find('.rate').val()) || 0;
        var days = parseInt(row.find('.days').val(), 10) || 1;
        var daysInMonth = leasing_getDaysInMonth();
        if (daysInMonth < 1) daysInMonth = 30;
        days = Math.min(Math.max(1, days), daysInMonth);
        var prorated = monthlyRate * (days / daysInMonth);
        var taxPct = parseFloat(row.find('.tax').val()) || 0;
        var taxAmt = prorated * (taxPct / 100);
        var total = prorated + taxAmt;
        row.find('.tax_amount_display').val(taxAmt.toFixed(2)).data('numeric-value', taxAmt);
        row.find('.amount').val(total.toFixed(2)).data('numeric-value', total);
        leasing_getTotal();
    };

    window.leasing_getTotal = function() {
        var subtotal = 0;
        var vat = 0;
        var total = 0;
        $('#rows-container .invoice-item-row').each(function() {
            var tax = parseFloat($(this).find('.tax_amount_display').data('numeric-value')) || 0;
            var lineTotal = parseFloat($(this).find('.amount').data('numeric-value')) || 0;
            vat += tax;
            total += lineTotal;
            subtotal += (lineTotal - tax);
        });
        $('#subtotal').val(subtotal.toFixed(2));
        $('#vat_total').val(vat.toFixed(2));
        $('#total').val(total.toFixed(2));
        $('#subtotal_display').text(subtotal.toFixed(2));
        $('#vat_total_display').text(vat.toFixed(2));
        $('#total_display').text(total.toFixed(2));
    };

    $(document).ready(function() {
        var defaultTax = {{ \App\Helpers\Common::getSetting('vat_percentage') ?? 5 }};
        var rentalByCompany = @json($rentalAmountByCompany ?? []);
        var $modalBody = $('#formajax').closest('.modal-body');
        if ($modalBody.length === 0) $modalBody = $('#modalTopbody');
        if ($.fn.select2) {
            $('#billing_invoice_customer_id').select2({
                dropdownParent: $modalBody.length ? $modalBody : $('body'),
                width: '100%'
            });
            $('.bike-select').each(function() {
                if (!$(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2({
                        dropdownParent: $modalBody.length ? $modalBody : $('body'),
                        width: '100%'
                    });
                }
            });
        }

        $('#billing_invoice_customer_id').on('change', function() {
            var id = $(this).val();
            var rate = rentalByCompany[id] || 0;
            $('.rate').val(rate);
            $('#rows-container .invoice-item-row').each(function() {
                leasing_calculate_price($(this).find('.rate')[0]);
            });
        });

        $('#billing_month').on('change', function() {
            $('#rows-container .invoice-item-row').each(function() {
                leasing_calculate_price($(this).find('.rate')[0]);
            });
        });

        $(document).on('click', '.btn-remove-row', function() {
            $(this).closest('.invoice-item-row').remove();
            leasing_getTotal();
        });

        var leasingBikesOptions = @json($bikes ?? []);
        $('#add-new-row').off('click').on('click', function() {
            var opts = '<option value="">Select Bike</option>';
            for (var id in leasingBikesOptions) {
                opts += '<option value="' + id + '">' + leasingBikesOptions[id] + '</option>';
            }
            var html = '<div class="row mt-1 invoice-item-row">' +
                '<div class="col-md-3 form-group"><select name="bike_id[]" class="form-control select2 bike-select" required>' + opts + '</select></div>' +
                '<div class="col-md-1 form-group"><input type="number" name="days[]" class="form-control days" min="1" value="1" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);"></div>' +
                '<div class="col-md-2 form-group"><input type="number" name="rental_amount[]" class="form-control rate" step="0.01" value="0" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);"></div>' +
                '<div class="col-md-1 form-group"><input type="number" name="tax_rate[]" class="form-control tax" step="0.01" value="' + defaultTax + '" onkeyup="leasing_calculate_price(this);" onchange="leasing_calculate_price(this);"></div>' +
                '<div class="col-md-2 form-group"><input type="text" class="form-control tax_amount_display" readonly value="0.00" data-numeric-value="0"></div>' +
                '<div class="col-md-2 form-group"><input type="text" class="form-control amount" readonly value="0.00" data-numeric-value="0"></div>' +
                '<div class="form-group col-md-1 d-flex align-items-center justify-content-center"><a href="javascript:void(0);" class="btn-remove-row" title="Remove"><i class="fa fa-trash"></i></a></div>' +
                '</div>';
            $('#rows-container').append(html);
            if ($.fn.select2) {
                var $parent = $('#formajax').closest('.modal-body');
                if ($parent.length === 0) $parent = $('#modalTopbody');
                $('#rows-container .invoice-item-row:last .bike-select').select2({
                    dropdownParent: $parent.length ? $parent : $('body'),
                    width: '100%'
                });
            }
        });

        leasing_getTotal();
    });
</script>
