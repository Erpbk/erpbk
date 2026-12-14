@php
$items = \App\Models\Items::dropdown('supplier');
$items = $items->merge(\App\Models\Items::dropdown('garage'));
$garages = \App\Models\Garages::where('status',1)->where('garage_type' , 'internal')->get();
$currencyCode = \App\Helpers\Currency::code();
$invItemsCols = '2.2fr .7fr .9fr .7fr .9fr 1fr .5fr';
$isOrder = ($type ?? '') === 'order';
@endphp

@include('invoices.partials.invoice_form_styles', ['invItemsCols' => $invItemsCols])

<input type="hidden" name="type" value="{{ $type }}">

@if($isOrder)
<div class="inv-form-wrap supplier-po-fields" style="--inv-items-cols: {{ $invItemsCols }}">
    <div class="rider-dz-card rider-dz-details">
        <h4><span>Order details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="row g-3 text-start">
                <div class="form-group col-md-6">
                    <label class="form-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                    <select class="form-control select2" id="supplier_id" name="supplier_id" required>
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}"
                            {{ isset($invoice) && $invoice->supplier_id == $supplier->id ? 'selected' : '' }}
                            {{ isset($supplier_id) && $supplier_id == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label class="form-label" for="order_date">Order Date <span class="text-danger">*</span></label>
                    {!! Form::date('order_date', isset($invoice) ? $invoice->order_date?->format('Y-m-d') : null, ['class' => 'form-control', 'id' => 'order_date', 'required' => true]) !!}
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Description</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            {!! Form::textarea('descriptions', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Descriptions']) !!}
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Item details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-items-head">
                <span>Item</span>
                <span>Qty</span>
                <span>Rate ({{ $currencyCode }})</span>
                <span>VAT %</span>
                <span>VAT Amount</span>
                <span>Total ({{ $currencyCode }})</span>
                <span>Action</span>
            </div>
            <div id="rows-container">
                @include('supplier_invoices.partials.item_rows', [
                    'items' => $items,
                    'invoice' => $invoice ?? null,
                ])
            </div>
            <div class="mt-2">
                <button type="button" id="add-new-row" class="btn inv-add-item btn-sm">
                    <i class="fa fa-plus"></i> Add Item
                </button>
            </div>
            <div class="append-line"></div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Totals &amp; notes</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-totals-area">
                <div class="inv-totals-notes">
                    @include('invoices.partials.invoice_note_fields', [
                        'defaultsModule' => 'supplier_invoices',
                        'invoice' => $supplierInvoice ?? $invoice ?? null,
                        'render' => 'note',
                        'asTotalsNotes' => true,
                    ])
                </div>
                <div class="inv-totals">
                    <div class="inv-summary-row">
                        <span>Subtotal (excl. VAT)</span>
                        <span class="inv-summary-value"><span id="subtotal_display">0.00</span></span>
                    </div>
                    <div class="inv-summary-row">
                        <span>VAT Amount</span>
                        <span class="inv-summary-value"><span id="vat_total_display">0.00</span></span>
                    </div>
                    <div class="inv-summary-row inv-summary-total">
                        <span>Total Due</span>
                        <span class="inv-summary-value"><span id="total_display">0.00</span> {{ $currencyCode }}</span>
                    </div>
                    <input type="hidden" name="subtotal" id="subtotal" value="0">
                    <input type="hidden" name="vat_total" id="vat_total" value="0">
                    <input type="hidden" name="total_amount" id="total" value="0">
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Terms &amp; conditions</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            @include('invoices.partials.invoice_note_fields', [
                'defaultsModule' => 'supplier_invoices',
                'invoice' => $supplierInvoice ?? $invoice ?? null,
                'render' => 'terms',
            ])
        </div>
    </div>
</div>
@else
{{-- Generate / edit supplier invoice (same modal chrome as purchase order) --}}
<div class="inv-form-wrap supplier-invoice-fields" style="--inv-items-cols: {{ $invItemsCols }}">
    <div class="rider-dz-card rider-dz-details">
        <h4><span>Invoice details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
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
            <div class="row g-3 text-start align-items-start">
                <div class="col-md-7">
                    <div class="row g-3">
                        <div class="form-group col-12">
                            <label class="form-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                            <select class="form-control select2" id="supplier_id" name="supplier_id" required>
                                <option value="">Select Supplier</option>
                                @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    {{ isset($invoice) && $invoice->supplier_id == $supplier->id ? 'selected' : '' }}
                                    {{ isset($supplier_id) && $supplier_id == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="form-label" for="inv_date">Invoice Date <span class="text-danger">*</span></label>
                            {!! Form::date('inv_date', isset($invoice) ? $invoice->inv_date?->format('Y-m-d') : null, ['class' => 'form-control', 'id' => 'inv_date', 'required' => true]) !!}
                        </div>
                        <div class="form-group col-md-6">
                            <label class="form-label" for="billing_month">Billing Month <span class="text-danger">*</span></label>
                            {!! Form::month('billing_month', isset($invoice) ? $invoice->billing_month?->format('Y-m') : null, ['class' => 'form-control', 'id' => 'billing_month', 'required' => true]) !!}
                        </div>
                        <div class="form-group col-12">
                            <label class="form-label" for="garage_id">Garage <span class="text-danger">*</span></label>
                            <select class="form-control select2" id="garage_id" name="garage_id" required>
                                <option value="">Select Garage</option>
                                @foreach($garages as $garage)
                                <option value="{{ $garage->id }}"
                                    {{ isset($invoice) && $invoice->garage_id == $garage->id ? 'selected' : '' }}>
                                    {{ $garage->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-5 si-attachment-col">
                    @include('partials.universal_document_upload', [
                      'name' => 'attachment',
                      'id' => 'supplier_invoice_attachment',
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
                    <small class="text-muted">Max: 5MB</small>
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Description</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            {!! Form::textarea('descriptions', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Descriptions']) !!}
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Item details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-items-head">
                <span>Item</span>
                <span>Qty</span>
                <span>Rate ({{ $currencyCode }})</span>
                <span>VAT %</span>
                <span>VAT Amount</span>
                <span>Total ({{ $currencyCode }})</span>
                <span>Action</span>
            </div>
            <div id="rows-container">
                @include('supplier_invoices.partials.item_rows', [
                    'items' => $items,
                    'invoice' => $invoice ?? null,
                ])
            </div>
            <div class="mt-2">
                <button type="button" id="add-new-row" class="btn inv-add-item btn-sm">
                    <i class="fa fa-plus"></i> Add Item
                </button>
            </div>
            <div class="append-line"></div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Totals &amp; notes</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            <div class="inv-totals-area">
                <div class="inv-totals-notes">
                    @include('invoices.partials.invoice_note_fields', [
                        'defaultsModule' => 'supplier_invoices',
                        'invoice' => $supplierInvoice ?? $invoice ?? null,
                        'render' => 'note',
                        'asTotalsNotes' => true,
                    ])
                </div>
                <div class="inv-totals">
                    <div class="inv-summary-row">
                        <span>Subtotal (excl. VAT)</span>
                        <span class="inv-summary-value"><span id="subtotal_display">0.00</span></span>
                    </div>
                    <div class="inv-summary-row">
                        <span>VAT Amount</span>
                        <span class="inv-summary-value"><span id="vat_total_display">0.00</span></span>
                    </div>
                    <div class="inv-summary-row inv-summary-total">
                        <span>TOTAL DUE</span>
                        <span class="inv-summary-value"><span id="total_display">0.00</span> {{ $currencyCode }}</span>
                    </div>
                    <input type="hidden" name="subtotal" id="subtotal" value="0">
                    <input type="hidden" name="vat_total" id="vat_total" value="0">
                    <input type="hidden" name="total_amount" id="total" value="0">
                </div>
            </div>
        </div>
    </div>

    <div class="rider-dz-card rider-dz-details mt-3">
        <h4><span>Terms &amp; conditions</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
            @include('invoices.partials.invoice_note_fields', [
                'defaultsModule' => 'supplier_invoices',
                'invoice' => $supplierInvoice ?? $invoice ?? null,
                'render' => 'terms',
            ])
        </div>
    </div>
</div>
@endif

<script>
    $(document).ready(function() {
        function syncSummaryDisplay() {
            var subtotal = parseFloat($('#subtotal').val()) || 0;
            var vat = parseFloat($('#vat_total').val()) || 0;
            var total = parseFloat($('#total').val()) || 0;
            $('#subtotal_display').text(subtotal.toFixed(2));
            $('#vat_total_display').text(vat.toFixed(2));
            $('#total_display').text(total.toFixed(2));
        }

        if (typeof window.setTotal === 'function' && !window.setTotal._invPatched) {
            var originalSetTotal = window.setTotal;
            window.setTotal = function() {
                originalSetTotal.apply(this, arguments);
                syncSummaryDisplay();
            };
            window.setTotal._invPatched = true;
        }

        $('.select2').select2({
            dropdownParent: $('#modalTopbody'),
            allowClear: true
        });
        $('#garage_id').select2({
            dropdownParent: $('#modalTopbody'),
            allowClear: true
        });
        $('#rows-container .row').each(function() {
            setItemTotal($(this));
        });
        setTotal();
        syncSummaryDisplay();

        $(document).on('click', '#add-new-row', function () {
            setTimeout(function () {
                var $last = $('#rows-container .row:last');
                $last.removeClass('inventory-used').addClass('item-row');
                $last.find('select.item').prop('disabled', false).attr('name', 'item_ids[]');
                $last.find('input[type="hidden"][name="item_ids[]"]').remove();
                $last.find('.qty, .rate').prop('readonly', false);
                $last.find('small.text-muted').remove();
                if (!$last.find('.btn-remove-row').length) {
                    $last.find('.col-md-1.d-flex').append('<a href="javascript:void(0);" class="btn-remove-row remove-row" title="Remove"><i class="fa fa-trash"></i></a>');
                }
                syncSummaryDisplay();
            }, 0);
        });
    });
</script>
