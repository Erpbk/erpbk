<!doctype html>
<html lang="en">
<head>
@php
    $voucher_type = \App\Helpers\General::VoucherType($voucher->voucher_type ?? '');
    $voucherBadgeTitle = str_ends_with(strtolower(trim((string) $voucher_type)), 'voucher')
        ? $voucher_type
        : trim($voucher_type . ' Voucher');
    $voucherNo = ($voucher->voucher_type ?? '') . '-' . str_pad((string) ($voucher->id ?? 0), 4, '0', STR_PAD_LEFT);
    $settings = company_table('settings')->pluck('value', 'name')->toArray();
    $brand = is_array($brand ?? null) ? $brand : (is_array($companyBrand ?? null) ? $companyBrand : []);
    if (empty($brand['primary_color'])) {
        $brand = array_merge(
            app(\App\Services\Agreements\AgreementPdfBranding::class)
                ->forCompany(\App\Support\CompanyContext::id()),
            $brand
        );
    }
    $companyName = $settings['company_name'] ?? ($brand['name'] ?? config('app.name'));
    $vf = static fn (string $f): bool => field_visible('voucher', $f);
    $createdByName = 'N/A';
    if (!empty($voucher->Created_By)) {
        $createdByName = \App\Models\User::query()->where('id', $voucher->Created_By)->value('name') ?? 'N/A';
    }
    $voucherDate = $vf('trans_date') && !empty($voucher->trans_date)
        ? $voucher->trans_date
        : '—';
    $voucherDateLabel = ($voucherDate !== '—' && $voucherDate)
        ? (is_string($voucherDate) ? $voucherDate : \Illuminate\Support\Carbon::parse($voucherDate)->format('d M Y'))
        : '';
    $billingMonth = ($vf('billing_month') && !empty($voucher->billing_month))
        ? date('M-Y', strtotime($voucher->billing_month))
        : '—';
    $creationDate = !empty($voucher->created_at)
        ? \Illuminate\Support\Carbon::parse($voucher->created_at)->format('d-M-Y')
        : '—';
    $amount = (float) ($voucher->amount ?? 0);
    if ($amount < 0.00001 && $voucher->relationLoaded('transactions')) {
        $amount = (float) $voucher->transactions->sum('debit');
    }
    $amountInWords = '—';
    if ($amount > 0.00001) {
        $words = \App\Helpers\Account::convertNumberToWord(number_format($amount, 2, '.', ''));
        $amountInWords = is_string($words) && $words !== ''
            ? ucwords(strtolower($words)) . ' Only'
            : '—';
    }
    $remarks = trim((string) ($voucher->remarks ?? ''));
    $__generics = ['journal voucher', 'salary payment', 'advance payment', 'advance loan', 'payment', 'payments voucher', 'payment voucher', 'receipt', 'receipt voucher'];
    $__isGenericNarr = static function (string $text) use ($__generics, $voucher_type): bool {
        $n = trim($text);
        if ($n === '' || $n === '—' || $n === '-') {
            return true;
        }
        $lower = mb_strtolower($n);

        return in_array($lower, $__generics, true) || strcasecmp($n, (string) $voucher_type) === 0;
    };
    $__lineNarrations = ($voucher->relationLoaded('transactions') ? $voucher->transactions : collect())
        ->map(static fn ($t) => trim((string) ($t->narration ?? '')))
        ->filter(static fn ($n) => $n !== '' && $n !== '-' && $n !== '—')
        ->unique(static fn ($n) => mb_strtolower($n))
        ->values();
    $__meaningful = $__lineNarrations->reject(static fn (string $n) => $__isGenericNarr($n))->values();
    $__preferred = $__meaningful->isNotEmpty() ? $__meaningful : $__lineNarrations;
    if ($__preferred->isNotEmpty() && $__isGenericNarr($remarks)) {
        $remarks = $__preferred->count() === 1 ? (string) $__preferred->first() : $__preferred->implode('; ');
    } elseif ($remarks === '' && $__preferred->isNotEmpty()) {
        $remarks = $__preferred->count() === 1 ? (string) $__preferred->first() : $__preferred->implode('; ');
    }
    $isPrint = request()->boolean('print') || (bool) request()->get('print');
    $currency = $settings['currency'] ?? (\App\Helpers\Common::getSetting('currency') ?? 'AED');
    $money = static fn ($n) => number_format((float) $n, 2);
    $approvalStatus = '—';
    if (!empty($voucher->approved_by) || optional($voucher)->is_approved) {
        $approvalStatus = 'Approved';
    } elseif (!empty($voucher->rejected_by)) {
        $approvalStatus = 'Rejected';
    } elseif (method_exists($voucher, 'approvalStatusLabel')) {
        $approvalStatus = $voucher->approvalStatusLabel() ?: 'Pending';
    }
    $invoiceTitle = strtoupper($voucherBadgeTitle);
    $invoiceSubtitle = trim(($voucher->voucher_type ?? '') . ' · Voucher');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $voucher_type }} # {{ $voucherNo }}</title>
@include('invoices.partials.tax_invoice_styles')
@include('rider_invoices.partials.salary_slip_styles', [
    'brand' => $brand,
    'isPdf' => $isPrint,
])
@include('vouchers.partials.document_shell_styles', ['isPdf' => $isPrint])
<style>
  html, body {
    margin: 0;
    padding: 0;
    background: {{ $isPrint ? '#fff' : '#f1f5f9' }};
    color: #0f172a;
    font-family: 'Segoe UI', DejaVu Sans, Arial, Helvetica, sans-serif;
  }
  body { padding: {{ $isPrint ? '0' : '20px 16px 28px' }}; }
  .vd-toolbar {
    max-width: 920px;
    margin: 0 auto 12px;
    text-align: right;
  }
  .vd-toolbar .btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: 12.5px;
    padding: 6px 12px;
    border: 1px solid #cbd5e1;
    background: #fff;
    cursor: pointer;
  }
  .cv-print-footer { display: none; }
  @page { size: A4; margin: 10mm; }
  @media print {
    body { padding: 0; background: #fff !important; }
    .vd-toolbar, .no-print { display: none !important; }
    .cv-print-footer {
      display: flex !important;
      position: fixed;
      bottom: 0; left: 0; right: 0;
      font-size: 11px;
      color: #475569;
      border-top: 1px solid #cbd5e1;
      padding: 6px 10mm 0;
      justify-content: space-between;
      background: #fff;
    }
  }
</style>
</head>
<body>
@isset($voucher)
<div class="vd-toolbar no-print">
  <button type="button" class="btn" onclick="window.print()">Print / PDF</button>
</div>

    @include('vouchers.partials.flag_note', ['flagVoucher' => $voucher])

@php
  $signatureResolver = app(\App\Services\Voucher\VoucherSignatureResolver::class);
  $signatureSlots = $signatureSlots
      ?? $signatureResolver->slotsForVoucherModule(
          (string) ($voucher->voucher_type ?? ''),
          $voucher->company_id ?? null,
          ! empty($voucher->Created_By) ? (int) $voucher->Created_By : null
      );
  [$printLayout, $plHeader, $plPos] = $signatureResolver
      ->layoutPartsFor((string) ($voucher->voucher_type ?? ''));
@endphp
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
        'invoiceDateLabel' => $voucherDateLabel,
        'billingLabel' => $approvalStatus,
        'numberLabel' => 'Voucher No',
        'dateLabel' => 'Date',
        'billingStampLabel' => 'Status',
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
              <div class="party-title">Voucher Details</div>
              <div class="party-grid">
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Voucher No</td>
                    <td class="v" width="68%"><div class="party-val">{{ $voucherNo }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Voucher Type</td>
                    <td class="v" width="68%"><div class="party-val">{{ $voucher_type }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Created By</td>
                    <td class="v" width="68%"><div class="party-val">{{ $createdByName }}</div></td>
                  </tr>
                </table>
              </div>
            </div>
          </td>
          <td class="parties-gap" width="2%">&nbsp;</td>
          <td class="parties-cell" width="49%" valign="top">
            <div class="party alt">
              <div class="party-title">Dates &amp; Period</div>
              <div class="party-grid">
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Voucher Date</td>
                    <td class="v" width="68%"><div class="party-val">{{ $voucherDate }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Billing Month</td>
                    <td class="v" width="68%"><div class="party-val">{{ $billingMonth }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Creation Date</td>
                    <td class="v" width="68%"><div class="party-val">{{ $creationDate }}</div></td>
                  </tr>
                </table>
              </div>
            </div>
          </td>
        </tr>
      </table>

      <div class="desc">
        <span class="t">Narration / Description</span>
        <p>{{ $remarks !== '' ? $remarks : '—' }}</p>
      </div>

      @php
        $fin_detail = ($voucher->voucher_type ?? '') === 'RFV'
            ? company_table('rta_fines')->where('id', $voucher->ref_id)->first()
            : null;
        $txRows = $voucher->relationLoaded('transactions')
            ? $voucher->transactions
            : collect();
      @endphp

      <div class="tbl-wrap tbl-wrap-items">
        <table class="items-table" width="100%" cellpadding="0" cellspacing="0">
          <thead>
            <tr>
              <th class="ctr">S.No</th>
              <th>Account</th>
              <th>Narration</th>
              <th class="num">Debit</th>
              <th class="num">Credit</th>
            </tr>
          </thead>
          <tbody>
            @forelse($txRows as $tx)
            <tr>
              <td class="ctr">{{ $loop->iteration }}</td>
              <td class="acc">
                {{ trim(($tx->account->account_code ?? '') . '-' . ($tx->account->name ?? ''), '-') ?: '—' }}
              </td>
              <td class="nar">{{ $tx->narration ?: '—' }}</td>
              <td class="num">{{ (float) $tx->debit > 0 ? $money($tx->debit) : '—' }}</td>
              <td class="num">{{ (float) $tx->credit > 0 ? $money($tx->credit) : '—' }}</td>
            </tr>
            @empty
            <tr>
              <td colspan="5" class="ctr text-muted">No transaction lines</td>
            </tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr class="accent-total">
              <td colspan="3" style="text-align:right;">Total</td>
              <td class="num">{{ $currency }} {{ $money($txRows->sum('debit')) }}</td>
              <td class="num">{{ $currency }} {{ $money($txRows->sum('credit')) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      @if($amountInWords !== '—')
      <div class="vd-words">
        <span class="t">Amount in Words</span>
        <p>{{ $amountInWords }}</p>
      </div>
      @endif

      @if(!$isPrint)
      @include('vouchers.partials.posted_transactions', [
        'transactions' => $voucher->transactions,
        'voucherType' => $voucher->voucher_type,
        'finDetail' => $fin_detail,
        'showPostedTransactions' => true,
        'includeInPrint' => false,
      ])
      @endif

      @if($plPos === 'bottom')
      <div class="rpv-sig-push" aria-hidden="true"></div>
      @endif
      @if($signatureSlots->isNotEmpty())
      @include('vouchers.partials.signature_block', [
        'signatureSlots' => $signatureSlots,
        'signatureVariant' => 'cv',
        'signaturePerRow' => 3,
      ])
      @else
      <table class="rpv-sigs" width="100%" cellpadding="0" cellspacing="0" style="margin-top:28px;border-collapse:separate;border-spacing:12px 0;">
        <tr>
          <td style="width:33.33%;text-align:center;vertical-align:bottom;">
            <div style="border-top:1px solid #94a3b8;margin:36px 8px 10px;"></div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#475569;">Prepared By</div>
          </td>
          <td style="width:33.33%;text-align:center;vertical-align:bottom;">
            <div style="border-top:1px solid #94a3b8;margin:36px 8px 10px;"></div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#475569;">Checked By</div>
          </td>
          <td style="width:33.33%;text-align:center;vertical-align:bottom;">
            <div style="border-top:1px solid #94a3b8;margin:36px 8px 10px;"></div>
            <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#475569;">Authorized By</div>
          </td>
        </tr>
      </table>
      @endif
    </div>
  </div>
</div>

<div class="cv-print-footer">
  <span>Printed date: {{ now()->format('d-M-Y') }}</span>
  <span>Printed by: {{ auth()->user()->name ?? 'System' }}</span>
</div>
@else
<div style="color:#b91c1c;padding:24px;">No Voucher found</div>
@endisset

@if($isPrint ?? false)
<script>
  window.onload = function () { window.print(); };
</script>
@endif
</body>
</html>
