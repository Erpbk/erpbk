@if(isset($invoice) && $invoice->items->count())
@php
    $invoicePurchaseIds = $invoice->inventoryPurchases->pluck('id')->all();
@endphp
@foreach($invoice->items as $itm)
@php
    $purchase = $invoice->inventoryPurchases->values()->get($loop->index);
    $isLocked = $purchase && $purchase->isUsed() && ! $purchase->canReassignUsage($invoicePurchaseIds);
@endphp
<div class="row mb-2 {{ $isLocked ? 'inventory-used' : 'item-row' }}">
    <div class="col-md-3 form-group">
        @if($isLocked)
        <input type="hidden" name="item_ids[]" value="{{ $itm->item_id }}">
        @endif
        <select @if(!$isLocked) name="item_ids[]" @endif class="form-select item select2" {{ $isLocked ? 'disabled' : '' }} required>
            <option value="">Select Item</option>
            @foreach($items as $item)
            <option value="{{ $item->id }}"
                data-price="{{ $item->cost ?? 0 }}"
                data-vat="{{ $item->vat ?? 0 }}"
                {{ $itm->item_id == $item->id ? 'selected' : '' }}>
                {{ $item->name }}
            </option>
            @endforeach
        </select>
        @if($isLocked)
        <small class="text-muted">Stock used — item, qty and cost are locked</small>
        @endif
    </div>
    <div class="col-md-1 form-group">
        <input type="number" name="item_qty[]" value="{{ $itm->qty }}" class="form-control qty" min="0.01" step="any" {{ $isLocked ? 'readonly' : '' }} required>
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="item_rate[]" value="{{ $itm->rate }}" class="form-control rate" step="any" {{ $isLocked ? 'readonly' : '' }} required>
    </div>
    <div class="col-md-1 form-group">
        <input type="number" name="item_vat[]" value="{{ $itm->tax }}" class="form-control vat" min="0" max="100" step="any">
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="item_vatAmount[]" value="{{ $itm->tax_amount }}" class="form-control vat_amount" readonly>
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="items_total[]" value="{{ $itm->total_amount }}" class="form-control amount" readonly>
    </div>
    <div class="form-group col-md-1 d-flex align-items-center justify-content-center">
        @if(!$isLocked)
        <a href="javascript:void(0);" class="btn-remove-row remove-row" title="Remove"><i class="fa fa-trash"></i></a>
        @endif
    </div>
</div>
@endforeach
@else
<div class="row mb-2 item-row">
    <div class="col-md-3 form-group">
        <select name="item_ids[]" class="form-select item select2" required>
            <option value="">Select Item</option>
            @foreach($items as $item)
            <option value="{{ $item->id }}"
                data-price="{{ $item->cost ?? 0 }}"
                data-vat="{{ $item->vat ?? 0 }}">
                {{ $item->name }}
            </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1 form-group">
        <input type="number" name="item_qty[]" value="1" class="form-control qty" min="0.01" step="any" onkeyup="supplier_calculate_price(this);" onchange="supplier_calculate_price(this);" required>
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="item_rate[]" value="0" class="form-control rate" step="any" onkeyup="supplier_calculate_price(this);" onchange="supplier_calculate_price(this);" required>
    </div>
    <div class="col-md-1 form-group">
        <input type="number" name="item_vat[]" value="0" class="form-control vat" min="0" max="100" step="any" onkeyup="supplier_calculate_price(this);" onchange="supplier_calculate_price(this);">
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="item_vatAmount[]" value="0" class="form-control vat_amount" readonly>
    </div>
    <div class="col-md-2 form-group">
        <input type="number" name="items_total[]" value="0" class="form-control amount" readonly>
    </div>
    <div class="form-group col-md-1 d-flex align-items-center justify-content-center">
        <a href="javascript:void(0);" class="btn-remove-row remove-row" title="Remove"><i class="fa fa-trash"></i></a>
    </div>
</div>
@endif
