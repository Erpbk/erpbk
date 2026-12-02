{{-- Clear payments / receipts linked to this cheque (rider invoice payment table layout) --}}
@php
$paymentVouchers = collect($paymentVouchers ?? []);
$__companySlug = \App\Support\CompanyRouteContext::slug();
$chequeDue = (float) ($finalAmount ?? $amount ?? 0);
$isPayableCheque = isset($cheque) ? $cheque->isPayable() : true;

$vouchersOrdered = $paymentVouchers
    ->sortBy(function ($voucher) {
        return ($voucher->trans_date ?? '1970-01-01').'-'.str_pad((string) $voucher->id, 10, '0', STR_PAD_LEFT);
    })
    ->values();

$runningPaid = 0.0;
$balancesById = [];
foreach ($vouchersOrdered as $voucher) {
    $runningPaid = round($runningPaid + (float) $voucher->amount, 2);
    $balancesById[$voucher->id] = round($chequeDue - $runningPaid, 2);
}

$voucherIds = $paymentVouchers->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
$docIdsByVoucher = collect();
if ($voucherIds !== []) {
    if ($isPayableCheque) {
        $docIdsByVoucher = \App\Models\Payment::query()
            ->whereIn('voucher_id', $voucherIds)
            ->pluck('id', 'voucher_id');
    } else {
        $docIdsByVoucher = \App\Models\Receipt::query()
            ->whereIn('voucher_id', $voucherIds)
            ->pluck('id', 'voucher_id');
    }
}
@endphp
@if($paymentVouchers->isNotEmpty())
<div class="tbl-wrap tbl-wrap-card tbl-wrap-payments" style="margin-top: {{ !empty($isPdf) ? '6px' : '14px' }};">
    <div class="card-section-title">Payment Vouchers</div>
    <table class="items-table">
        <thead>
            <tr>
                <th class="secondary-header col-header">Date</th>
                <th class="secondary-header col-header">Voucher No</th>
                <th class="secondary-header col-header">Type</th>
                <th class="secondary-header col-header">Reference / Remarks</th>
                <th class="secondary-header col-header">Paid Amount</th>
                <th class="secondary-header col-header">Balance</th>
            </tr>
        </thead>
        <tbody>
        @foreach($paymentVouchers as $voucher)
        @php
            $linkedDocId = $docIdsByVoucher[$voucher->id] ?? null;
            if ($linkedDocId) {
                $voucherViewAction = $isPayableCheque
                    ? route('payments.show', array_filter([
                        'payment' => $linkedDocId,
                        'company_slug' => $__companySlug,
                    ]))
                    : route('receipts.show', array_filter([
                        'receipt' => $linkedDocId,
                        'company_slug' => $__companySlug,
                    ]));
                $voucherViewClass = 'show-voucher-panel';
                $voucherDocTitle = $isPayableCheque ? 'Payment Voucher' : 'Receipt Voucher';
            } else {
                $voucherViewAction = route('vouchers.show', array_filter([
                    'voucher' => $voucher->id,
                    'company_slug' => $__companySlug,
                ]));
                $voucherViewClass = 'show-voucher-panel';
                $voucherDocTitle = 'Voucher';
            }
        @endphp
        <tr>
            <td style="text-align: center;">{{ $voucher->trans_date ? \App\Helpers\Common::DateFormat($voucher->trans_date) : '—' }}</td>
            <td style="text-align: center;">
                @if(empty($isPdf))
                <a href="javascript:void(0);"
                    class="{{ $voucherViewClass }}"
                    data-size="xl"
                    data-title="{{ $voucherDocTitle }} {{ $voucher->formatted_id }}"
                    data-action="{{ $voucherViewAction }}"
                    data-collapse-sidebar="1"
                    data-list-url="{{ route('vouchers.list-sidebar', array_filter(['company_slug' => $__companySlug])) }}"
                >
                    {{ $voucher->formatted_id }}
                </a>
                @else
                {{ $voucher->formatted_id }}
                @endif
            </td>
            <td style="text-align: center;">{{ $voucher->voucher_type ?: '—' }}</td>
            <td style="text-align: center;">
                {{ $voucher->reference_number ?: ($voucher->remarks ?: '—') }}
            </td>
            <td style="text-align: center;">{{ number_format((float) $voucher->amount, 2) }}</td>
            <td style="text-align: center;">{{ number_format((float) ($balancesById[$voucher->id] ?? ($balanceAmount ?? 0)), 2) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
