{{-- Shared company letterhead for rider print/PDF documents --}}
@php
  $lhCompany = $printCompany ?? [];
  $lhName = trim((string) ($lhCompany['name'] ?? 'Company'));
  $lhBrand = trim((string) ($lhCompany['brand'] ?? ''));
  if ($lhBrand === '') {
    $lhBrand = explode(' ', $lhName)[0] ?: 'Company';
  }
  $lhTagline = trim((string) ($lhCompany['tagline'] ?? 'FAST DELIVERY'));
  $lhLogo = trim((string) ($lhCompany['logo_src'] ?? $lhCompany['logo'] ?? ''));
  $lhLines = array_values(array_filter([
    !empty($lhCompany['trn']) ? 'TRN: ' . $lhCompany['trn'] : null,
    !empty($lhCompany['tel']) ? 'Tel: ' . $lhCompany['tel'] : null,
    !empty($lhCompany['email']) ? 'Email: ' . $lhCompany['email'] : null,
    !empty($lhCompany['address']) ? $lhCompany['address'] : null,
  ]));
@endphp
<div class="print-letterhead">
  <div class="print-lh-logo">
    @if($lhLogo !== '')
      <img src="{{ $lhLogo }}" alt="{{ $lhName }}">
    @else
      <div class="print-lh-brand">{{ strtoupper($lhBrand) }}</div>
      <div class="print-lh-tag">{{ strtoupper($lhTagline) }}</div>
    @endif
  </div>
  <div class="print-lh-co">
    <h1>{{ $lhName }}</h1>
    @foreach($lhLines as $line)
      <div>{{ $line }}</div>
    @endforeach
  </div>
  <div class="print-lh-right"></div>
</div>
