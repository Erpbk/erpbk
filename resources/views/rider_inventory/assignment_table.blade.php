@php
    $manageActions = $manageActions ?? true;
@endphp
<table class="table dataTable no-footer" id="dataTableBuilder">
    <thead class="text-center">
        <tr>
            <th>Item</th>
            <th>Customer</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Total</th>
            <th>Assigned</th>
            <th>Assigned By</th>
            <th>Status</th>
            <th>Return / Loss</th>
            <th>Returned To</th>
            <th>Returned to Customer</th>
            <th>IL Voucher</th>
            <th>Remarks</th>
            @if($manageActions)
            <th>Actions</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse($assignments as $row)
        <tr data-id="{{ $row->id }}">
            <td>{{ $row->inventoryItem->name ?? '-' }}</td>
            <td>
                @if($row->customer_id && $row->customer)
                <a href="{{ route('customer.inventory', $row->customer_id) }}">
                    {{ $row->customer->name }}{{ $row->customer->company_name ? ' — ' . $row->customer->company_name : '' }}
                </a>
                @else
                —
                @endif
            </td>
            <td>{{ (int) ($row->qty ?? 1) }}</td>
            <td>{{ number_format((float) $row->amount, 2) }}</td>
            <td>{{ number_format($row->lineTotal(), 2) }}</td>
            <td>{{ $row->assigned_date?->format('Y-m-d') }}</td>
            <td>{{ $row->assignedByUser->name ?? '-' }}</td>
            <td>
                @if($row->status === 'assigned')
                <span class="ri-pill a">Assigned</span>
                @elseif($row->status === 'returned')
                <span class="ri-pill g">Returned</span>
                @elseif($row->status === 'returned_to_customer')
                <span class="ri-pill c">Returned to Customer</span>
                @else
                <span class="ri-pill r">Lost</span>
                @endif
            </td>
            <td>
                @if($row->return_date)
                {{ $row->return_date->format('Y-m-d') }}
                @elseif($row->loss_date)
                {{ $row->loss_date->format('Y-m-d') }}
                @else
                —
                @endif
            </td>
            <td>
                @if($row->status === 'lost')
                {{ $row->lostByUser->name ?? '-' }}
                @elseif(in_array($row->status, ['returned', 'returned_to_customer'], true))
                {{ $row->returnedByUser->name ?? '-' }}
                @else
                —
                @endif
            </td>
            <td>
                {{ $row->returned_to_customer?->format('Y-m-d') ?? '—' }}
            </td>
            @if($row->voucher_id)
            <td>
                <a href="javascript:void(0);" class=" show-modal"
                    data-action="{{ route('vouchers.show', $row->voucher_id) }}"
                    data-size="xl" data-title="Inventory Loss Voucher">
                    {{ ($row->voucher_id ? 'IL-' : '—' ) . $row->voucher_id }}
                </a>
            </td>
            @else
            <td>—</td>
            @endif
            <td class="small">{{ $row->remarks ?? '-' }}</td>
            @if($manageActions)
            <td>
                @php
                    $returnContractId = null;
                    if ($row->return_contract_number) {
                        $returnContractId = \App\Models\RiderInventoryContract::where('contract_number', $row->return_contract_number)->value('id');
                    }
                    $showAssignedMenu = $row->isAssigned() && (auth()->user()->can('riders_inventory_edit') || auth()->user()->can('riders_inventory_delete'));
                    $showClosedMenu = in_array($row->status, ['returned', 'lost', 'returned_to_customer'], true) && auth()->user()->can('riders_inventory_edit');
                @endphp
                @if($showAssignedMenu || $showClosedMenu)
                <div class="dropdown ri-opt">
                    <button type="button" class="ri-opt-btn" aria-haspopup="true" aria-expanded="false" aria-label="Actions">
                        <span aria-hidden="true">⋯</span>
                    </button>
                    <div class="ri-opt-menu" role="menu">
                        @if($showAssignedMenu)
                            @can('riders_inventory_edit')
                            <a role="menuitem" href="javascript:void(0);" class="ri-opt-item show-modal"
                                data-action="{{ route('RiderInventory.editForm', $row->id) }}"
                                data-size="md" data-title="Edit Inventory Assignment">Edit</a>
                            <a role="menuitem" href="javascript:void(0);" class="ri-opt-item is-warn show-modal"
                                data-action="{{ route('RiderInventory.returnForm', $row->id) }}"
                                data-size="md" data-title="Return Inventory Item">Return</a>
                            <a role="menuitem" href="javascript:void(0);" class="ri-opt-item is-danger show-modal"
                                data-action="{{ route('RiderInventory.lostForm', $row->id) }}"
                                data-size="md" data-title="Mark as Lost">Lost</a>
                            @endcan
                            @can('riders_inventory_delete')
                            <button type="button" role="menuitem" class="ri-opt-item is-danger"
                                onclick='confirmDelete(@json(route('RiderInventory.destroyAssignment', $row->id)))'>Delete</button>
                            @endcan
                        @else
                            <a role="menuitem" href="javascript:void(0);" class="ri-opt-item show-modal"
                                data-action="{{ route('RiderInventory.changeStatusForm', $row->id) }}"
                                data-size="md" data-title="Change Inventory Status">Change Status</a>
                            @if($returnContractId)
                            <a role="menuitem" href="{{ route('RiderInventory.returnContractDocument', $returnContractId) }}"
                                class="ri-opt-item" target="_blank">Contract</a>
                            @endif
                        @endif
                    </div>
                </div>
                @else
                —
                @endif
            </td>
            @endif
        </tr>
        @empty
        <tr>
            <td colspan="{{ $manageActions ? 14 : 13 }}" class="text-center text-muted py-4">No inventory assignments for this rider.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@if($manageActions)
@include('delete_requests._pending_table_script', ['items' => $assignments])
@endif
