@php
    $isPdf = !empty($isPdf);
    $isPrint = $isPdf || request()->boolean('print');
    $brand = $brand ?? [];
    if (empty($brand['primary_color']) || empty($brand['primary_soft']) || empty($brand['border_color'])) {
        $brand = array_merge(
            app(\App\Services\Agreements\AgreementPdfBranding::class)
                ->colorPalette(\App\Support\CompanyContext::id()),
            $brand
        );
    }
    $money = $formatMoney ?? static fn ($n) => \App\Helpers\Currency::format((float) $n);
    $showNotes = !empty($settings['show_internal_notes']) && trim((string) ($internalNotes ?? '')) !== '';
    $showSignature = !empty($settings['show_signature']);
    $voucherNo = $voucherNo ?? ($referenceNo ?? '—');
    $invoiceNumbers = collect($allocations ?? [])
        ->pluck('invoice_number')
        ->map(static fn ($n) => trim((string) $n))
        ->filter()
        ->unique()
        ->values();
    $invoiceDisplay = $invoiceNumbers->isNotEmpty() ? $invoiceNumbers->implode(', ') : '—';
    $companyTrn = trim((string) ($companyTrn ?? (\App\Helpers\Common::getSetting('vat_number') ?? '')));
    $companyPhone = trim((string) ($companyPhone ?? ($brand['phone'] ?? '')));
    $companyEmail = trim((string) ($companyEmail ?? ($brand['email'] ?? '')));
    $companyAddress = trim((string) ($companyAddress ?? ($brand['address'] ?? '')));
    $payeeDisplay = trim((string) ($payeeName ?? ''));
    $payeeFontSize = null;
    $payeeLen = mb_strlen($payeeDisplay);
    if ($payeeLen > 40) {
        $payeeFontSize = $isPdf ? '8.5px' : '10px';
    } elseif ($payeeLen > 32) {
        $payeeFontSize = $isPdf ? '9.5px' : '11px';
    } elseif ($payeeLen > 26) {
        $payeeFontSize = $isPdf ? '10.5px' : '12px';
    }
    $partyCardTitle = $partyCardTitle ?? 'Paid To';
    $detailCardTitle = $detailCardTitle ?? 'Payment Detail';
    $modeLabel = $modeLabel ?? 'Payment Mode';
    $typeLabel = $typeLabel ?? 'Payment Type';
    $paidByLabel = $paidByLabel ?? 'Paid By';
    $totalPaidLabel = $totalPaidLabel ?? 'Total Paid Amount';
    $documentTitle = $documentTitle ?? 'Payments Voucher';
    $settings = $settings ?? company_table('settings')->pluck('value', 'name')->toArray();
    $invoiceTitle = strtoupper((string) $documentTitle);
    $invoiceSubtitle = trim((string) ($paymentType ?? 'Payments Voucher'));
    $paymentDateLabel = $paymentDate ?? '';
    $billingStamp = $billingMonth ?? '—';
    [$printLayout, $plHeader, $plPos] = app(\App\Services\Voucher\VoucherSignatureResolver::class)
        ->layoutPartsFor((string) ($payment->voucher->voucher_type ?? ($voucherTypeCode ?? 'PV')));
@endphp

@include('invoices.partials.tax_invoice_styles')
@include('rider_invoices.partials.salary_slip_styles', [
    'brand' => $brand,
    'isPdf' => $isPrint,
])
@include('vouchers.partials.document_shell_styles', ['isPdf' => $isPrint])
@include('vouchers.partials.print_layout_styles', [
    'printLayout' => $printLayout,
    'plPos' => $plPos,
    'isPdf' => $isPrint,
])

<div class="vd-ss-wrap">
  <div class="invoice-box invoice-layout-modern">
    <div class="band"></div>
    <div class="sheet rpv-sheet rpv-sheet--sig-{{ $plPos }}">
      @include('rider_invoices.partials.salary_slip_header', [
        'settings' => $settings,
        'brand' => $brand,
        'invoiceTitle' => $invoiceTitle,
        'invoiceSubtitle' => $invoiceSubtitle,
        'invoiceNumber' => $voucherNo,
        'invoiceDateLabel' => $paymentDateLabel,
        'billingLabel' => $billingStamp,
        'numberLabel' => 'Voucher No',
        'dateLabel' => 'Date',
        'billingStampLabel' => 'Billing',
        'isPdf' => $isPrint,
        'companyHeaderAlign' => 'left',
        'headerWithBorder' => true,
      ])

      <table class="parties-table" width="100%" cellpadding="0" cellspacing="0">
        <colgroup>
          <col style="width:49%">
          <col style="width:2%">
          <col style="width:49%">
        </colgroup>
        <tr>
          <td class="parties-cell" width="49%" valign="top">
            <div class="party">
              <div class="party-title">{{ $partyCardTitle }}</div>
              <div class="party-grid">
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Name</td>
                    <td class="v" width="68%">
                      <div class="party-val party-val-link"@if($payeeFontSize) style="font-size:{{ $payeeFontSize }};"@endif>
                        {{ $payeeDisplay !== '' ? $payeeDisplay : '—' }}
                      </div>
                    </td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">ID</td>
                    <td class="v" width="68%"><div class="party-val">{{ $riderCode ?? '—' }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Invoice No</td>
                    <td class="v" width="68%"><div class="party-val">{{ $invoiceDisplay }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Created By</td>
                    <td class="v" width="68%"><div class="party-val">{{ $createdBy ?? '—' }}</div></td>
                  </tr>
                </table>
              </div>
            </div>
          </td>
          <td class="parties-gap" width="2%">&nbsp;</td>
          <td class="parties-cell" width="49%" valign="top">
            <div class="party alt">
              <div class="party-title">{{ $detailCardTitle }}</div>
              <div class="party-grid">
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">{{ $modeLabel }}</td>
                    <td class="v" width="68%"><div class="party-val">{{ $paymentMode ?? '—' }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">{{ $typeLabel }}</td>
                    <td class="v" width="68%"><div class="party-val">{{ $paymentType ?? '—' }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Billing Month</td>
                    <td class="v" width="68%"><div class="party-val">{{ $billingMonth ?? '—' }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">{{ $paidByLabel }}</td>
                    <td class="v" width="68%"><div class="party-val">{{ $paidBy ?? '—' }}</div></td>
                  </tr>
                </table>
                @if((float) ($bankCharges ?? 0) > 0)
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Bank Charges</td>
                    <td class="v" width="68%"><div class="party-val">{{ $money($bankCharges) }}</div></td>
                  </tr>
                </table>
                @endif
              </div>
            </div>
          </td>
        </tr>
      </table>

      <div class="desc">
        <span class="t">Narration / Description</span>
        <p>{{ $narration ?? '—' }}</p>
      </div>

      <div class="tbl-wrap tbl-wrap-items">
        <table class="items-table" width="100%" cellpadding="0" cellspacing="0">
          <thead>
            <tr>
              <th class="ctr">S.No</th>
              <th>Invoice #</th>
              <th class="ctr">Billing Month</th>
              <th class="num">Amount Paid</th>
            </tr>
          </thead>
          <tbody>
            @forelse(($allocations ?? []) as $row)
            <tr>
              <td class="ctr">{{ $loop->iteration }}</td>
              <td>{{ $row['invoice_number'] ?? '—' }}</td>
              <td class="ctr">{{ $row['billing_month'] ?? '—' }}</td>
              <td class="num">{{ number_format((float) ($row['payment'] ?? 0), 2) }}</td>
            </tr>
            @empty
            <tr>
              <td colspan="4" class="ctr text-muted">No invoice allocation</td>
            </tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr class="accent-total">
              <td colspan="3" style="text-align:right;">{{ $totalPaidLabel }}</td>
              <td class="num">{{ $money($allocatedTotal ?? 0) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="vd-words">
        <span class="t">Amount in Words</span>
        <p>{{ $amountInWords ?? '—' }}</p>
      </div>

      @if(!$isPrint)
      <div class="vd-attach no-print">
        <span class="t">Attachments</span>
        <p>
        @if(!empty($attachmentUrl))
        <a href="{{ $attachmentUrl }}"
           class="vd-doc-link js-vc-doc-view"
           rel="noopener"
           data-file-url="{{ $attachmentUrl }}"
           data-file-name="{{ $attachmentName ?? 'attachment' }}"
           data-file-meta="{{ trim(($paymentType ?? 'Payment').' · '.($voucherNo ?? '')) }}"
           data-file-context="{{ $paymentType ?? 'this voucher' }}">{{ $attachmentName ?? 'View attachment' }}</a>
        @else
        No attachment
        @endif
        </p>
      </div>
      @endif

      @if($showNotes)
      <div class="desc" style="margin-top:14px;">
        <span class="t">{{ $settings['internal_notes_label'] ?? 'Internal Notes' }}</span>
        <p>{{ $internalNotes }}</p>
      </div>
      @endif

      @if(!$isPrint)
      @include('vouchers.partials.posted_transactions', [
        'transactions' => $postedTransactions ?? collect(),
        'voucherType' => $payment->voucher->voucher_type ?? 'PV',
        'showPostedTransactions' => true,
      ])
      @endif

      @php
        $configuredSignatureSlots = collect($signatureSlots ?? []);
      @endphp
      @if($plPos === 'bottom')
      <div class="rpv-sig-push" aria-hidden="true"></div>
      @endif
      @if($configuredSignatureSlots->isNotEmpty())
        @include('vouchers.partials.signature_block', [
          'signatureSlots' => $configuredSignatureSlots,
          'signatureVariant' => 'rpv',
          'signaturePerRow' => 4,
        ])
      @else
      <table class="rpv-sigs{{ $showSignature ? '' : ' rpv-sigs-print-only' }}" width="100%" cellpadding="0" cellspacing="0" style="margin-top:28px;{{ $showSignature ? '' : 'display:none;' }}">
        <tr>
          <td style="width:50%;text-align:center;vertical-align:bottom;padding:0 18px;">
            <div style="border-top:1px solid #94a3b8;margin:48px 8px 8px;"></div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#475569;">{{ $settings['payer_signature_label'] ?? 'Paid By' }}</div>
          </td>
          <td style="width:50%;text-align:center;vertical-align:bottom;padding:0 18px;">
            <div style="border-top:1px solid #94a3b8;margin:48px 8px 8px;"></div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#475569;">{{ $settings['rider_signature_label'] ?? 'Received By' }}</div>
          </td>
        </tr>
      </table>
      <style>@media print { .rpv-sigs-print-only { display: table !important; } }</style>
      @endif
    </div>
  </div>
</div>
