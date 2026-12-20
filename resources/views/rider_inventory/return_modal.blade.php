@php $openQty = max(1, (int) ($assignment->qty ?? 1)); @endphp
@include('rider_inventory._modal_chrome')
<form id="returnInventoryForm" class="ri-inv-form" data-ri-modal-sub="{{ $assignment->inventoryItem->name ?? 'Inventory item' }}" action="{{ route('RiderInventory.returnStore', $assignment->id) }}" method="POST">
    @csrf
    <div class="ri-inv-meta">
        <div class="ri-inv-chip"><span>Item</span><b>{{ $assignment->inventoryItem->name ?? '-' }}</b></div>
        <div class="ri-inv-chip"><span>Rider</span><b>{{ $assignment->rider->name ?? '-' }}</b></div>
        <div class="ri-inv-chip"><span>Open Qty</span><b>{{ $openQty }}</b></div>
    </div>
    <div class="form-group mb-3">
        <label for="return_qty" class="required">Return Qty</label>
        <input type="number" name="qty" id="return_qty" class="form-control"
            value="{{ $openQty }}" min="1" max="{{ $openQty }}" required
            {{ $openQty === 1 ? 'readonly' : '' }}>
        @if($openQty > 1)
        <small class="text-muted">You can return part of the assigned quantity; the rest stays assigned.</small>
        @endif
    </div>
    <div class="form-group mb-3">
        <label for="return_date" class="required">Return Date</label>
        <input type="date" name="return_date" id="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
    </div>
    <div class="form-group mb-3">
        <label for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks" class="form-control" rows="3"></textarea>
    </div>
    <div class="ri-inv-actions">
        <button type="submit" class="ri-inv-btn is-warn">Mark Returned</button>
    </div>
</form>

<script>
$('#returnInventoryForm').on('submit', function (e) {
    e.preventDefault();
    const form = $(this);
    $.ajax({
        url: form.attr('action'),
        method: 'POST',
        data: form.serialize(),
        success: function () {
            window.location.reload();
        },
        error: function (xhr) {
            alert(xhr.responseJSON?.message || 'Failed to return inventory item.');
        }
    });
});
</script>
