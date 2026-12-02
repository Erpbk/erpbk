@php
  $isFav = in_array((int) $loan->id, auth()->user()->favorite_loan_ids ?? [], true);
  $logo = $loan->logoUrl();
  $initial = strtoupper(substr((string) ($loan->bank_name ?: 'L'), 0, 1));
@endphp
<aside class="lp-side" id="loanSide"
       data-toggle-favorite="{{ route('loans.toggleFavorite', $loan->id) }}"
       data-csrf="{{ csrf_token() }}">
  <button type="button" class="lp-fav {{ $isFav ? 'on' : '' }}" id="loanFavBtn" title="Favorite">{{ $isFav ? '★' : '☆' }}</button>
  <div class="lp-st {{ $loan->statusChipClass() }}">
    <span>{{ ucfirst($loan->status) }}</span>
    @if($loan->maturity_date)
    <small>Maturity {{ $loan->maturity_date->format('d M Y') }}</small>
    @endif
  </div>

  <label class="lp-logo">
    @can('loans_edit')
    <input type="file" accept="image/*" hidden id="loanLogoInput" data-upload="{{ route('loans.uploadLogo', $loan->id) }}">
    @endcan
    @if($logo)
      <img src="{{ $logo }}" alt="Bank logo">
    @else
      <div class="ph"><b>{{ $initial }}</b>Upload Bank Logo</div>
    @endif
    @can('loans_edit')
    <span class="lp-cam"><i class="ti ti-camera"></i></span>
    @endcan
  </label>

  <div class="lp-name">{{ $loan->bank_name ?: 'Bank Loan' }}</div>
  <div class="lp-no">{{ $loan->loan_number }}</div>
  <h6 class="lp-bh entity-view-card-section-title">Basic Information</h6>

  <div class="lp-kv"><i class="ti ti-building-bank"></i><div><small>Receiving Account</small><b>{{ $loan->receivingBank?->name ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-credit-card"></i><div><small>Repayment Account</small><b>{{ $loan->payingBank?->name ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-map-pin"></i><div><small>Branch</small><b>{{ $loan->branch?->name ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-currency-dirham"></i><div><small>Loan Amount</small><b>{{ number_format((float) $loan->principal_amount, 2) }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-calendar"></i><div><small>Monthly EMI</small><b>{{ $loan->emi_amount ? number_format((float) $loan->emi_amount, 2) : '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-hourglass"></i><div><small>Maturity</small><b>{{ $loan->maturity_date?->format('d M Y') ?: '—' }}</b></div></div>
</aside>
