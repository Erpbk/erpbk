@php
  $__companySlug = $__companySlug ?? \App\Support\CompanyRouteContext::slug();
@endphp
@forelse ($transactions as $t)
@php
  $voucherNo = '—';
  $voucherUrl = null;
  $voucherTitle = null;
  if ($t->voucher) {
    $type = $t->voucher->voucher_type ?? 'V';
    $voucherNo = $type . '-' . str_pad($t->voucher->id, 4, '0', STR_PAD_LEFT);
    $params = ['voucher' => $t->voucher->id];
    if (!empty($__companySlug)) {
      $params['company_slug'] = $__companySlug;
    }
    $voucherUrl = route('vouchers.show', $params);
    $voucherTitle = $type . ' #' . $voucherNo;
  } elseif (!empty($t->trans_code)) {
    $voucherNo = $t->trans_code;
  }
@endphp
<tr>
  <td class="text-nowrap">{{ \App\Helpers\Common::DateFormat($t->trans_date) }}</td>
  <td class="text-nowrap">
    @if($voucherUrl)
    <a href="javascript:void(0);"
       class="coa-vch-link show-voucher-panel"
       data-action="{{ $voucherUrl }}"
       data-title="{{ $voucherTitle }}"
       data-collapse-sidebar="1">{{ $voucherNo }}</a>
    @else
    {{ $voucherNo }}
    @endif
  </td>
  <td>{{ $t->narration ?: '--' }}</td>
  <td>{{ $t->reference_type ?? 'Journal' }}</td>
  <td class="text-end">{{ $t->debit > 0 ? number_format($t->debit, 2) : '—' }}</td>
  <td class="text-end">{{ $t->credit > 0 ? number_format($t->credit, 2) : '—' }}</td>
</tr>
@empty
<tr><td colspan="6" class="text-center text-muted py-3">No entries for this page.</td></tr>
@endforelse
