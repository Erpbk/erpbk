@php
    $openQty = max(1, (int) ($assignment->qty ?? 1));
    $unitAmount = (float) $assignment->amount;
@endphp
@include('rider_inventory._modal_chrome')
<form id="lostInventoryForm" class="ri-inv-form" data-ri-modal-sub="{{ $assignment->inventoryItem->name ?? 'Inventory item' }}" action="{{ route('RiderInventory.markLost', $assignment->id) }}" method="POST">
    @csrf
    <div class="ri-inv-note">
        Marking items as <strong>Lost</strong> will debit
        <strong id="lost-charge-preview">{{ number_format($unitAmount * $openQty, 2) }}</strong>
        to rider <strong>{{ $assignment->rider->name ?? '-' }}</strong>
        and generate an Inventory Loss (IL) voucher.
    </div>
    <div class="ri-inv-meta">
        <div class="ri-inv-chip"><span>Item</span><b>{{ $assignment->inventoryItem->name ?? '-' }}</b></div>
        <div class="ri-inv-chip"><span>Open Qty</span><b>{{ $openQty }}</b></div>
        <div class="ri-inv-chip"><span>Unit Price</span><b>{{ number_format($unitAmount, 2) }}</b></div>
    </div>
    <div class="form-group mb-3">
        <label for="lost_qty" class="required">Lost Qty</label>
        <input type="number" name="qty" id="lost_qty" class="form-control"
            value="{{ $openQty }}" min="1" max="{{ $openQty }}" required
            data-unit-amount="{{ $unitAmount }}"
            {{ $openQty === 1 ? 'readonly' : '' }}>
        @if($openQty > 1)
        <small class="text-muted">Partial loss is allowed; remaining qty stays assigned.</small>
        @endif
    </div>
    <div class="form-group mb-3">
        <label for="return_date" class="required">Loss Date</label>
        <input type="date" name="return_date" id="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
    </div>
    <div class="form-group mb-3">
        <label for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Reason for loss"></textarea>
    </div>
    <div class="ri-inv-actions">
        <button type="submit" class="ri-inv-btn is-danger">Mark as Lost &amp; Charge Rider</button>
    </div>
</form>

<script>
(function () {
    var qtyInput = document.getElementById('lost_qty');
    var preview = document.getElementById('lost-charge-preview');
    function updateChargePreview() {
        if (!qtyInput || !preview) return;
        var unit = parseFloat(qtyInput.getAttribute('data-unit-amount')) || 0;
        var qty = parseInt(qtyInput.value, 10) || 0;
        preview.textContent = (unit * qty).toFixed(2);
    }
    if (qtyInput) {
        qtyInput.addEventListener('input', updateChargePreview);
        qtyInput.addEventListener('change', updateChargePreview);
    }
})();

$('#lostInventoryForm').on('submit', function (e) {
    e.preventDefault();
    if (!confirm('Confirm inventory loss? This will charge the rider and create an IL voucher.')) {
        return;
    }
    const form = $(this);
    $.ajax({
        url: form.attr('action'),
        method: 'POST',
        data: form.serialize(),
        success: function () {
            window.location.reload();
        },
        error: function (xhr) {
            alert(xhr.responseJSON?.message || 'Failed to process inventory loss.');
        }
    });
});
</script>
