<div class="table-responsive">
    <table class="table rir-table">
        <thead>
            <tr>
                <th>Voucher No.</th>
                <th>Date</th>
                <th>Rider Name</th>
                <th>Inventory Item</th>
                <th>Amount</th>
                <th>Remarks</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $voucher)
            @php $assignment = $assignments[$voucher->ref_id] ?? null; @endphp
            <tr>
                <td>{{ $voucher->trans_code ?? $voucher->id }}</td>
                <td class="rir-nowrap">{{ $voucher->trans_date ? \Illuminate\Support\Carbon::parse($voucher->trans_date)->format('Y-m-d') : '-' }}</td>
                <td>{{ $assignment?->rider?->name ?? '-' }}</td>
                <td>{{ $assignment?->inventoryItem?->name ?? '-' }}</td>
                <td>{{ number_format((float) $voucher->amount, 2) }}</td>
                <td>{{ $voucher->remarks ?? '-' }}</td>
                <td>
                    @can('riders_inventory_view')
                    <a href="javascript:void(0);" class="btn btn-sm btn-outline-primary show-modal"
                        data-action="{{ route('vouchers.show', $voucher->id) }}"
                        data-size="xl" data-title="Inventory Loss Voucher">
                        View
                    </a>
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No inventory loss vouchers found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
