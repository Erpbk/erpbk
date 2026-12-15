@php
/**
 * Posted Transactions table (Account / Narration / Debit / Credit).
 *
 * By default hidden from print/PDF (payment & rider documents already show
 * formatted amounts). Pass includeInPrint=true for classic voucher print
 * (JV, EXP, etc.) where this table is the document body.
 *
 * @var \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection $transactions
 * @var object|null $finDetail Optional RTA fine detail for RFV narration enrichment
 * @var string|null $voucherType
 * @var bool $showPostedTransactions Force hide when false
 * @var bool $includeInPrint When true, render on print/PDF as well
 */
$showPostedTransactions = $showPostedTransactions ?? true;
$includeInPrint = !empty($includeInPrint);
$transactions = collect($transactions ?? []);
$voucherType = $voucherType ?? null;
$finDetail = $finDetail ?? ($fin_detail ?? null);

$totalDebit = 0.0;
$totalCredit = 0.0;
$currencyMark = \App\Helpers\Currency::mark();
@endphp

@if($showPostedTransactions && $transactions->isNotEmpty())
<div class="voucher-posted-transactions{{ $includeInPrint ? ' vpt-print-ready' : ' no-print' }}">
    <div class="vpt-header">Posted Transactions</div>
    <div class="table-responsive">
        <table class="vpt-table">
            <colgroup>
                <col class="col-account">
                <col class="col-narration">
                <col class="col-debit">
                <col class="col-credit">
            </colgroup>
            <thead>
                <tr>
                    <th class="vpt-col-account">Account</th>
                    <th class="vpt-col-narration">Narration</th>
                    <th class="vpt-col-debit">Debit</th>
                    <th class="vpt-col-credit">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $item)
                @php
                    $debit = (float) ($item->debit ?? 0);
                    $credit = (float) ($item->credit ?? 0);
                    $totalDebit += $debit;
                    $totalCredit += $credit;
                    $accountLabel = $item->account
                        ? trim(($item->account->account_code ? $item->account->account_code . '-' : '') . ($item->account->name ?? ''))
                        : '—';
                    $accountLabel = $accountLabel !== '' ? $accountLabel : '—';
                @endphp
                <tr>
                    <td class="vpt-col-account">{{ $accountLabel }}</td>
                    <td class="vpt-col-narration vpt-narration">
                        @if($voucherType === 'RFV' && $finDetail)
                            {!! $item->narration !!}
                            <strong>Ticket No:</strong> {{ $finDetail->ticket_no ?? '' }},
                            <strong>Bike:</strong> {{ $finDetail->plate_no ?? '' }}
                            @if(!empty($finDetail->trip_date))
                                {{ \Carbon\Carbon::parse($finDetail->trip_date)->format('d M Y') }}
                            @endif
                        @else
                            {!! $item->narration ?: '—' !!}
                        @endif
                    </td>
                    <td class="vpt-col-debit">{{ $debit > 0.00001 ? number_format($debit, 2) : '' }}</td>
                    <td class="vpt-col-credit">{{ $credit > 0.00001 ? number_format($credit, 2) : '' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="vpt-total-label">Total</td>
                    <td class="vpt-col-debit vpt-total-val"><span class="vpt-currency">{!! $currencyMark !!}</span>{{ number_format($totalDebit, 2) }}</td>
                    <td class="vpt-col-credit vpt-total-val"><span class="vpt-currency">{!! $currencyMark !!}</span>{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<style>
.voucher-posted-transactions {
    --vpt-blue: #1e4b8f;
    --vpt-soft: #eef4fc;
    --vpt-line: #c5d4eb;
    --vpt-radius: 10px;
    margin-top: 1.25rem;
    margin-bottom: 0.5rem;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
.voucher-posted-transactions .vpt-header {
    display: block;
    color: #ffffff !important;
    font-weight: 800;
    font-size: 0.72rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin: 0 0 0;
    padding: 8px 12px;
    background-color: #2F5FCF !important;
    background-image: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border-left: 4px solid #F2A900;
    border-radius: 6px 6px 0 0;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
.voucher-posted-transactions .table-responsive {
    border: 1px solid var(--vpt-line);
    border-top: none !important;
    border-radius: 0 0 var(--vpt-radius) var(--vpt-radius) !important;
    overflow: hidden;
    background: #fff;
}
.voucher-posted-transactions .vpt-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 0.88rem;
    color: #0f172a;
    margin-bottom: 0;
    border: none;
}
.voucher-posted-transactions .vpt-table col.col-account { width: 34%; }
.voucher-posted-transactions .vpt-table col.col-narration { width: 40%; }
.voucher-posted-transactions .vpt-table col.col-debit,
.voucher-posted-transactions .vpt-table col.col-credit { width: 13%; }
.voucher-posted-transactions .vpt-table thead th,
.voucher-posted-transactions .vpt-table tbody td,
.voucher-posted-transactions .vpt-table tfoot td {
    padding: 0.65rem 0.75rem !important;
    box-sizing: border-box;
    vertical-align: middle;
}
.voucher-posted-transactions .vpt-table thead th {
    background: var(--vpt-blue) !important;
    color: #ffffff !important;
    font-weight: 700;
    font-size: 0.72rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    border: none;
    white-space: nowrap;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
.voucher-posted-transactions .vpt-table tbody td,
.voucher-posted-transactions .vpt-table tfoot td {
    border-bottom: 1px solid #e2e8f0;
    background: #fff;
    vertical-align: top;
}
.voucher-posted-transactions .vpt-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
.voucher-posted-transactions .vpt-table tbody tr:last-child td {
    border-bottom: 1px solid #cbd5e1;
}
/* Keep header + body + footer cells aligned column-by-column */
.voucher-posted-transactions .vpt-table .vpt-col-account,
.voucher-posted-transactions .vpt-table .vpt-col-narration {
    text-align: left !important;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: break-word !important;
    vertical-align: top;
    line-height: 1.35;
}
.voucher-posted-transactions .vpt-table .vpt-col-debit,
.voucher-posted-transactions .vpt-table .vpt-col-credit {
    text-align: right !important;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    vertical-align: top;
}
.voucher-posted-transactions .vpt-narration {
    color: #334155;
}
.voucher-posted-transactions .vpt-table .text-end {
    text-align: right !important;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.voucher-posted-transactions .vpt-table tfoot td {
    border-top: 2px solid var(--vpt-blue);
    border-bottom: none;
    background: var(--vpt-soft) !important;
    padding-top: 0.65rem;
    padding-bottom: 0.65rem;
}
.voucher-posted-transactions .vpt-total-label,
.voucher-posted-transactions .vpt-total-val {
    font-weight: 800;
    color: #0f172a;
}
.voucher-posted-transactions .vpt-table tfoot .vpt-total-label {
    text-align: right !important;
}
.voucher-posted-transactions .vpt-currency {
    display: inline-flex;
    align-items: center;
    margin-right: 0.28em;
    font-size: 0.9em;
    font-weight: 700;
    color: inherit;
    vertical-align: baseline;
}
.voucher-posted-transactions .vpt-currency .app-currency-icon {
    display: inline-block;
    height: 0.9em;
    width: auto;
    max-width: 1.4em;
    object-fit: contain;
    vertical-align: -0.12em;
}
@if($includeInPrint)
@media print {
    .voucher-posted-transactions.vpt-print-ready,
    .voucher-posted-transactions.vpt-print-ready * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }
    .voucher-posted-transactions.vpt-print-ready .table-responsive {
        border-radius: var(--vpt-radius) !important;
        overflow: hidden;
    }
    .voucher-posted-transactions.vpt-print-ready .vpt-table thead th {
        background: var(--vpt-blue) !important;
        color: #ffffff !important;
    }
    .voucher-posted-transactions.vpt-print-ready .vpt-table tbody tr:nth-child(even) td {
        background: #f8fafc !important;
    }
    .voucher-posted-transactions.vpt-print-ready .vpt-table tfoot td {
        background: var(--vpt-soft) !important;
    }
}
@else
@media print {
    .voucher-posted-transactions,
    .no-print.voucher-posted-transactions {
        display: none !important;
    }
}
@endif
</style>
@endif
