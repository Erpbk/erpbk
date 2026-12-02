@php
$running_total = 0;
$ledger_deductions = $ledger_deductions ?? [];
$ledger_additions = $ledger_additions ?? [];
$vatRate = $invoice_applies_vat ? $invoice_vat_rate : 0;
$qtyText = static fn ($qty) => (float) $qty == 0
? '-'
: rtrim(rtrim(number_format((float) $qty, 2), '0'), '.');
$invPdf = $invPdf ?? [];
$thStyle = !empty($invPdf['th']) ? ' style="' . e($invPdf['th']) . '"' : '';
@endphp

<div class="tbl-wrap tbl-wrap-items"@if(!empty($isPdf)) style="border:1px solid {{ ($brand['border_color'] ?? '#c5d8f0') }};margin:0 0 8px 0;overflow:hidden;"@endif>
<table class="items-table items-table-main"@if(!empty($isPdf)) style="width:100%;border-collapse:collapse;margin:0;"@endif>
    <colgroup>
        <col style="width:3%">
        <col style="width:34%">
        <col style="width:7%">
        <col style="width:6%">
        <col style="width:9%">
        <col style="width:10%">
        <col style="width:6%">
        <col style="width:10%">
        <col style="width:15%">
    </colgroup>
    <thead>
        <tr>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Sr.</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Product / Service Description</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>FMO</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Qty</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Rate</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Amount</th>
            <th colspan="2" class="secondary-header"{!! $thStyle !!}>VAT</th>
            <th rowspan="2" class="secondary-header"{!! $thStyle !!}>Total</th>
        </tr>
        <tr>
            <th class="secondary-header"{!! $thStyle !!}>Rate</th>
            <th class="secondary-header"{!! $thStyle !!}>Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($riderInvoice->items as $key => $val)
        @php
        $rowAmount = round((float) $val->amount, 2);
        $vatAmtRow = $invoice_applies_vat ? round($rowAmount * $vatRate / 100, 2) : 0;
        $running_total = round($running_total + $rowAmount + $vatAmtRow, 2);
        @endphp
        <tr>
            <td>{{ $key + 1 }}</td>
            <td>{{ $val->riderInv_item }} {{ \App\Models\Items::where('id', $val->item_id)->value('name') }}</td>
            <td>{{ strtoupper(date('M\'y', strtotime($riderInvoice->billing_month))) }}</td>
            <td class="num">{{ $qtyText($val->qty) }}</td>
            <td class="num">{{ (float) $val->rate == 0 ? '-' : number_format((float) $val->rate, 2) }}</td>
            <td class="num" style="text-align: center;">{{ number_format($rowAmount, 2) }}</td>
            <td>{{ number_format($vatRate, 0) }}%</td>
            <td class="num" style="text-align: center;">{{ number_format($vatAmtRow, 2) }}</td>
            <td class="num" style="font-weight: 700;text-align: center;">{{ number_format($running_total, 2) }}</td>
        </tr>
        @endforeach
        <tr class="accent-total">
            <td colspan="8" style="text-align: right; padding: 8px 10px;">ITEMS TOTAL</td>
            <td class="num" style="padding: 8px 10px; font-size: 13px; text-align: right !important;">{!! \App\Helpers\Currency::format($items_total, 2) !!}</td>
        </tr>
    </tbody>
</table>
</div>

<div class="tbl-wrap tbl-wrap-card">
    <div class="card-section-title">DEDUCTIONS</div>
<table class="items-table">
    <tbody>
        @if($rider_balance > 0)
        <tr>
            <td colspan="4" style="text-align: left;">Previous Balance (Deduction)</td>
            <td class="num">-{{ number_format(abs($rider_balance), 2) }}</td>
        </tr>
        @endif
        @forelse($ledger_deductions as $deduction)
        <tr>
            <td colspan="4" style="text-align: left;">{{ $deduction['label'] }}</td>
            <td class="num">-{{ number_format($deduction['amount'], 2) }}</td>
        </tr>
        @empty
        @if($rider_balance <= 0)
            <tr>
            <td colspan="5" style="text-align: center;">No ledger deductions for this billing month</td>
            </tr>
            @endif
            @endforelse
            <tr class="accent-total">
                <td colspan="4" style="text-align: left; padding: 9px 12px;">TOTAL DEDUCTIONS</td>
                <td class="num" style="padding: 9px 12px; font-size: 13px; text-align: right !important; text-transform: none;">{!! \App\Helpers\Currency::format(-1 * abs((float) $total_deductions), 2) !!}</td>
            </tr>
    </tbody>
</table>
</div>

@if(($rider_balance < 0) || count($ledger_additions)> 0)
    <div class="tbl-wrap tbl-wrap-card">
        <div class="card-section-title">ADDITIONS</div>
    <table class="items-table">
        <tbody>
            @if($rider_balance < 0)
                <tr>
                <td colspan="4" style="text-align: left;">Previous Balance (Addition)</td>
                <td class="num" style="text-align: right !important;">{{ number_format(abs($rider_balance), 2) }}</td>
                </tr>
                @endif
                @foreach($ledger_additions as $addition)
                <tr>
                    <td colspan="4" style="text-align: left;">{{ $addition['label'] }}</td>
                    <td class="num" style="text-align: right !important;">{{ number_format($addition['amount'], 2) }}</td>
                </tr>
                @endforeach
                <tr class="accent-total">
                    <td colspan="4" style="text-align: left; padding: 9px 12px;">TOTAL ADDITIONS</td>
                    <td class="num" style="padding: 9px 12px; font-size: 13px; text-align: right !important; text-transform: none;">{!! \App\Helpers\Currency::format($total_additions, 2) !!}</td>
                </tr>
        </tbody>
    </table>
    </div>
@endif
