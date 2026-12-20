@include('rider_inventory._modal_chrome')
<form id="changeInventoryStatusForm" class="ri-inv-form" data-ri-modal-sub="{{ $assignment->inventoryItem->name ?? 'Inventory item' }}" action="{{ route('RiderInventory.changeStatusStore', $assignment->id) }}" method="POST">
    @csrf
    <div class="ri-inv-meta">
        <div class="ri-inv-chip"><span>Item</span><b>{{ $assignment->inventoryItem->name ?? '-' }}</b></div>
        <div class="ri-inv-chip"><span>Rider</span><b>{{ $assignment->rider->name ?? '-' }}</b></div>
        <div class="ri-inv-chip">
            <span>Current Status</span>
            <b>{{ $assignment->status === 'returned' ? 'Returned' : ($assignment->status === 'returned_to_customer' ? 'Returned to Customer' : 'Lost') }}</b>
        </div>
    </div>

    <div class="form-group mb-3">
        <label for="target_status" class="required">Change To</label>
        <select name="target_status" id="target_status" class="form-control" required>
            <option value="">Select new status</option>
            @foreach($availableStatuses as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group mb-3" id="event_date_group" style="display: none;">
        <label for="event_date" class="required" id="event_date_label">Date</label>
        <input type="date" name="event_date" id="event_date" class="form-control"
            value="{{ ($assignment->return_date ?? $assignment->loss_date)?->format('Y-m-d') ?? date('Y-m-d') }}">
    </div>

    <div class="ri-inv-note d-none" id="lost_status_warning">
        Changing to <strong>Lost</strong> will debit
        <strong>{{ number_format($assignment->lineTotal(), 2) }}</strong>
        to the rider and create an Inventory Loss (IL) voucher.
    </div>

    <div class="ri-inv-note is-info d-none" id="assigned_status_note">
        The item will be reverted to <strong>Assigned</strong>. Any loss voucher or return contract linked only to this item will be removed.
    </div>

    <div class="form-group mb-3">
        <label for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks" class="form-control" rows="3">{{ $assignment->remarks }}</textarea>
    </div>

    <div class="ri-inv-actions">
        <button type="submit" class="ri-inv-btn">Update Status</button>
    </div>
</form>

<script>
(function () {
    const $form = $('#changeInventoryStatusForm');
    const $target = $('#target_status');
    const $dateGroup = $('#event_date_group');
    const $dateInput = $('#event_date');
    const $dateLabel = $('#event_date_label');
    const $lostWarning = $('#lost_status_warning');
    const $assignedNote = $('#assigned_status_note');

    function updateStatusFields() {
        const status = $target.val();
        $lostWarning.addClass('d-none');
        $assignedNote.addClass('d-none');

        if (status === 'returned' || status === 'lost') {
            $dateGroup.show();
            $dateInput.prop('required', true);
            $dateLabel.text(status === 'lost' ? 'Loss Date' : 'Return Date');
        } else {
            $dateGroup.hide();
            $dateInput.prop('required', false);
        }

        if (status === 'lost') {
            $lostWarning.removeClass('d-none');
        } else if (status === 'assigned') {
            $assignedNote.removeClass('d-none');
        }
    }

    $target.on('change', updateStatusFields);

    $form.on('submit', function (e) {
        e.preventDefault();

        const status = $target.val();
        if (status === 'lost' && !confirm('Confirm status change to Lost? This will charge the rider and create an IL voucher.')) {
            return;
        }
        if (status === 'assigned' && !confirm('Revert this item to Assigned status? Related voucher or return contract data for this item will be cleared.')) {
            return;
        }

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function () {
                window.location.reload();
            },
            error: function (xhr) {
                const message = xhr.responseJSON?.message
                    || (xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join('\n') : null)
                    || 'Failed to change inventory status.';
                alert(message);
            }
        });
    });
})();
</script>
