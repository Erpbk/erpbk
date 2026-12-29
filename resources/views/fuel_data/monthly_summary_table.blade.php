@php
    $sort = $sort ?? 'billing_month';
    $dir = $dir ?? 'desc';
    $sortMark = function (string $key) use ($sort, $dir) {
        if ($sort !== $key) {
            return '⇅';
        }

        return $dir === 'asc' ? '↑' : '↓';
    };
    $sortClass = function (string $key) use ($sort, $dir) {
        $class = 'sorting';
        if ($sort === $key) {
            $class .= ' on sorted-' . $dir;
        }

        return $class;
    };
@endphp
<table class="table" id="dataTableBuilder">
    <thead class="text-center">
        <tr id="rlHead" role="row">
            <th class="{{ $sortClass('inv_id') }}" data-k="inv_id" title="Invoice #" tabindex="0">Invoice # <span class="ar">{{ $sortMark('inv_id') }}</span></th>
            <th class="{{ $sortClass('rider_name') }}" data-k="rider_name" title="Rider Name" tabindex="0">Rider Name <span class="ar">{{ $sortMark('rider_name') }}</span></th>
            <th class="{{ $sortClass('billing_month') }}" data-k="billing_month" title="Billing Month" tabindex="0">Billing Month <span class="ar">{{ $sortMark('billing_month') }}</span></th>
            <th class="{{ $sortClass('transaction_count') }}" data-k="transaction_count" title="Transaction Count" tabindex="0">Transaction Count <span class="ar">{{ $sortMark('transaction_count') }}</span></th>
            <th class="{{ $sortClass('total_qty') }}" data-k="total_qty" title="Total Quantity" tabindex="0">Total Quantity (L) <span class="ar">{{ $sortMark('total_qty') }}</span></th>
            <th class="{{ $sortClass('total_subtotal') }}" data-k="total_subtotal" title="Subtotal" tabindex="0">Subtotal ({{ \App\Helpers\Currency::code() }}) <span class="ar">{{ $sortMark('total_subtotal') }}</span></th>
            <th class="{{ $sortClass('total_vat') }}" data-k="total_vat" title="VAT" tabindex="0">VAT ({{ \App\Helpers\Currency::code() }}) <span class="ar">{{ $sortMark('total_vat') }}</span></th>
            <th class="{{ $sortClass('service_charges') }}" data-k="service_charges" title="Service Charges" tabindex="0">Srv. Charges ({{ \App\Helpers\Currency::code() }}) <span class="ar">{{ $sortMark('service_charges') }}</span></th>
            <th class="{{ $sortClass('total_amount') }}" data-k="total_amount" title="Total Amount" tabindex="0">Total Amount ({{ \App\Helpers\Currency::code() }}) <span class="ar">{{ $sortMark('total_amount') }}</span></th>
        </tr>
    </thead>
    <tbody id="rlBody">
        @forelse($data as $invoice)
        <tr class="text-center">
            <td>
                <a href="javascript:void(0);" data-action="{{ route('fuel_data.rider_monthly_summary', [$invoice->rider_id, $invoice->billing_month]) }}" class="show-modal-right" data-size="xl" data-title="Fuel Invoice for {{ \Carbon\Carbon::parse($invoice->billing_month)->format('M-Y') }}">
                    {{ $invoice->inv_id }}
                </a>
            </td>
            <td class="name text-start">
                @if($invoice->rider)
                    <x-entity-name-link
                        :name="$invoice->rider->name"
                        :code="$invoice->rider->rider_id"
                        :image-name="$invoice->rider->image_name ?? null"
                        :href="route('rider.ledger', $invoice->rider->id)"
                    />
                @else
                    N/A
                @endif
            </td>
            <td>{{ \Carbon\Carbon::parse($invoice->billing_month)->format('F Y') }}</td>
            <td>
                <span class="badge bg-info">{{ $invoice->transaction_count }}</span>
            </td>
            <td class="num">{{ number_format($invoice->total_qty, 2) }}</td>
            <td class="num">{{ number_format($invoice->total_subtotal, 2) }}</td>
            <td class="num">{{ number_format($invoice->total_vat, 2) }}</td>
            <td class="num">
                <span class="service-charge-amount">{{ number_format($invoice->service_charges ?? 0, 2) }}</span>
                @if(user_can('fuel_cards_transactions_edit') || user_can('fuel_create'))
                <a href="javascript:void(0);"
                   class="edit-service-charge ms-1"
                   title="Edit service charges"
                   data-rider-id="{{ $invoice->rider_id }}"
                   data-billing-month="{{ \Carbon\Carbon::parse($invoice->billing_month)->format('Y-m') }}"
                   data-amount="{{ number_format((float) ($invoice->service_charges ?? 0), 2, '.', '') }}">
                    <i class="fa fa-edit"></i>
                </a>
                @endif
            </td>
            <td class="num">
                <strong>{{ number_format($invoice->total_amount, 2) }}</strong>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="rl-empty text-muted py-4"><span class="rl-empty-msg">No invoice records found.</span></td>
        </tr>
        @endforelse
    </tbody>
    @if(($stats['invoice_count'] ?? 0) > 0)
    <tfoot>
        <tr>
            <th colspan="3" class="text-end">Total:</th>
            <th class="text-center">{{ number_format($stats['transaction_count'] ?? 0) }}</th>
            <th class="num">{{ number_format($stats['total_qty'] ?? 0, 2) }}</th>
            <th class="num">{{ number_format($stats['total_subtotal'] ?? 0, 2) }}</th>
            <th class="num">{{ number_format($stats['total_vat'] ?? 0, 2) }}</th>
            <th class="num">{{ number_format($stats['service_charges'] ?? 0, 2) }}</th>
            <th class="num">{{ number_format($stats['total_amount'] ?? 0, 2) }}</th>
        </tr>
    </tfoot>
    @endif
</table>
