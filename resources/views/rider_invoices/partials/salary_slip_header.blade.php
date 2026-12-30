{{--
  Rider salary-slip header (centered company + blue title bar with meta chips).
  Expected: $settings, $invoiceTitle, $invoiceNumber, $invoiceDateLabel, $billingLabel
  Optional: $invoiceSubtitle, $brand, $isPdf, $companyHeaderAlign, $headerWithBorder
--}}
@php
$invoiceDateLabel = $invoiceDateLabel ?? '';
$billingLabel = $billingLabel ?? '';
$invoiceSubtitle = $invoiceSubtitle ?? 'Riders - Invoice';
$numberLabel = $numberLabel ?? 'Invoice No';
$dateLabel = $dateLabel ?? 'Date';
$billingStampLabel = $billingStampLabel ?? 'Billing';
$accent = '#2F5FCF';
$nbNavy = '#1E4B8E';
$nbBlue = '#2F5FCF';
$nbBlue2 = '#4A84E8';
$nbGrad = "linear-gradient(90deg, {$nbNavy} 0%, {$nbBlue} 55%, {$nbBlue2} 100%)";
$gold = '#F2A900';

$logoSrc = null;
if (!empty($brand['logo_src']) && !empty($isPdf)) {
    $logoSrc = $brand['logo_src'];
} elseif (!empty($settings['company_logo']) && Storage::disk('public')->exists($settings['company_logo'])) {
    if (!empty($isPdf)) {
        $absolute = Storage::disk('public')->path($settings['company_logo']);
        if (is_string($absolute) && is_file($absolute)) {
            $mime = @mime_content_type($absolute) ?: 'image/png';
            $logoSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolute));
        }
    } else {
        $logoSrc = storage_url($settings['company_logo']);
    }
}

[, $plHeader] = app(\App\Services\Voucher\VoucherSignatureResolver::class)
    ->layoutPartsForCompany(\App\Support\CompanyContext::id());
$companyHeaderAlign = $companyHeaderAlign ?? 'center';
$headerAlign = in_array($companyHeaderAlign, ['left', 'center', 'right'], true)
    ? (string) $companyHeaderAlign
    : 'center';
$headerWithBorder = (bool) ($headerWithBorder ?? false);
$plHeader = is_array($plHeader)
    ? array_merge($plHeader, [
        'align' => $headerAlign,
        'line' => $headerWithBorder ? true : ($plHeader['line'] ?? false),
    ])
    : ['align' => $headerAlign, 'line' => $headerWithBorder];
$isPdfMode = !empty($isPdf);
$forceCenterStack = $headerAlign === 'center';
@endphp

<style>
.ri-ss-company {
    width: 100%;
    margin: 0 0 {{ $isPdfMode ? '4px' : '12px' }};
    --rpv-blue: {{ $accent }};
}
.ri-ss-company .rpv-print-hdr {
    {{ $headerWithBorder
        ? 'margin: 0 0 '.($isPdfMode ? '8px' : '12px').' !important;'
        : 'margin: 0 !important; padding: 0 !important; border-bottom: 0 !important; min-height: 0 !important;' }}
    {{ ($isPdfMode && $forceCenterStack) ? 'display: block !important; text-align: center !important; gap: 0 !important;' : '' }}
}
.ri-ss-company .rpv-print-hdr-logo {
    {{ ($isPdfMode && $forceCenterStack) ? 'display: block !important; text-align: center !important; margin: 0 auto 2px !important;' : '' }}
}
.ri-ss-company .rpv-print-hdr-logo img {
    {{ ($isPdfMode && $forceCenterStack) ? 'display: inline-block !important; margin: 0 auto !important; max-height: 44px !important;' : 'max-height: 52px !important;' }}
}
.ri-ss-company .rpv-print-hdr-text {
    {{ ($isPdfMode && $forceCenterStack) ? 'display: block !important; width: 100% !important; text-align: center !important;' : 'text-align: center !important;' }}
}
.ri-ss-company .rpv-company {
    color: {{ $headerWithBorder ? $accent : '#0f172a' }} !important;
    font-weight: 800;
}
.ri-ss-bar {
    display: table;
    width: 100%;
    table-layout: fixed;
    border-collapse: separate;
    background-color: {{ $nbBlue }} !important;
    background-image: {{ $nbGrad }} !important;
    border-radius: 6px;
    margin: 0 0 {{ $isPdfMode ? '6px' : '14px' }};
    overflow: visible;
    border-left: 4px solid {{ $gold }};
    box-shadow: none;
    box-sizing: border-box;
}
.ri-ss-bar-title,
.ri-ss-bar-meta {
    display: table-cell;
    vertical-align: middle;
    padding: {{ $isPdfMode ? '6px 8px' : '12px 16px' }};
}
.ri-ss-bar-title {
    width: 42%;
    text-align: left;
    padding-left: {{ $isPdfMode ? '12px' : '16px' }};
}
.ri-ss-bar-meta {
    width: 58%;
    text-align: right;
}
.ri-ss-h1 {
    margin: 0;
    font-size: {{ $isPdfMode ? '16px' : '22px' }};
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #ffffff;
    line-height: 1.15;
}
.ri-ss-h2 {
    margin: {{ $isPdfMode ? '2px' : '4px' }} 0 0;
    font-size: {{ $isPdfMode ? '9px' : '12px' }};
    font-weight: 600;
    color: #e8efff;
    line-height: 1.2;
}
.ri-ss-chips {
    border-collapse: separate;
    border-spacing: {{ $isPdfMode ? '6px' : '8px' }} 0;
    margin-left: auto;
}
.ri-ss-chip,
html body .modal table.ri-ss-chips td.ri-ss-chip,
html body .offcanvas table.ri-ss-chips td.ri-ss-chip,
html body .right-side-modal table.ri-ss-chips td.ri-ss-chip {
    background: rgba(255, 255, 255, 0.16) !important;
    background-color: rgba(255, 255, 255, 0.16) !important;
    border: 1px solid rgba(255, 255, 255, 0.28);
    border-radius: {{ $isPdfMode ? '4px' : '8px' }};
    padding: {{ $isPdfMode ? '4px 8px' : '6px 10px' }};
    text-align: left;
    vertical-align: top;
    min-width: {{ $isPdfMode ? '72px' : '96px' }};
}
.ri-ss-chip .v {
    display: block;
    font-size: {{ $isPdfMode ? '10px' : '13px' }};
    font-weight: 800;
    color: #ffffff;
    line-height: 1.2;
    white-space: nowrap;
}
.ri-ss-chip .k {
    display: block;
    margin-top: 2px;
    font-size: {{ $isPdfMode ? '7.5px' : '9px' }};
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #dbe7ff;
    line-height: 1.2;
    white-space: nowrap;
}
</style>

<div class="ri-ss-company">
    @include('vouchers.partials.print_company_header', [
        'plHeader' => $plHeader,
        'companyName' => ucwords((string) ($settings['company_name'] ?? ($brand['name'] ?? ''))),
        'logoSrc' => $logoSrc,
        'companyPhone' => $settings['company_phone'] ?? ($brand['phone'] ?? ''),
        'companyEmail' => $settings['company_email'] ?? ($brand['email'] ?? ''),
        'companyAddress' => isset($settings['company_address'])
            ? ucwords((string) $settings['company_address'])
            : ucwords((string) ($brand['address'] ?? '')),
        'companyTrn' => $settings['vat_number'] ?? ($brand['trn'] ?? ($brand['vat_number'] ?? '')),
        'headerWithBorder' => $headerWithBorder,
    ])
</div>

<div class="ri-ss-bar">
    <div class="ri-ss-bar-title">
        <div class="ri-ss-h1">{{ $invoiceTitle }}</div>
        @if($invoiceSubtitle !== '')
        <div class="ri-ss-h2">{{ $invoiceSubtitle }}</div>
        @endif
    </div>
    <div class="ri-ss-bar-meta">
        <table class="ri-ss-chips" cellpadding="0" cellspacing="0" align="right">
            <tr>
                <td class="ri-ss-chip">
                    <span class="v">{{ $invoiceNumber }}</span>
                    <span class="k">{{ $numberLabel }}</span>
                </td>
                @if($invoiceDateLabel !== '')
                <td class="ri-ss-chip">
                    <span class="v">{{ $invoiceDateLabel }}</span>
                    <span class="k">{{ $dateLabel }}</span>
                </td>
                @endif
                @if($billingLabel !== '')
                <td class="ri-ss-chip">
                    <span class="v">{{ $billingLabel }}</span>
                    <span class="k">{{ $billingStampLabel }}</span>
                </td>
                @endif
            </tr>
        </table>
    </div>
</div>
