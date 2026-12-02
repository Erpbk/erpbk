@php
  $isActive = (int) ($banks->status ?? 0) === 1;
  $bankBranch = $banks->getAttributes()['branch'] ?? null;
  $companyBranch = $banks->branch_name ?? null;
  $initial = strtoupper(substr((string) ($banks->name ?: 'B'), 0, 1));
  if (!empty($banks->account_id)) {
    $balanceAmount = (float) str_replace(',', '', (string) \App\Helpers\Accounts::getBalance($banks->account_id));
  } else {
    $balanceAmount = (float) ($banks->balance ?? 0);
  }
@endphp
<aside class="lp-side" id="bankSide">
  <div class="lp-st {{ $isActive ? 'st-active' : 'st-closed' }}">
    <span>{{ $isActive ? 'Active' : 'Inactive' }}</span>
  </div>

  <div class="lp-logo" aria-hidden="true">
    <div class="ph"><b>{{ $initial }}</b>Bank Account</div>
  </div>

  <div class="lp-name">{{ $banks->name ?: 'Bank' }}</div>
  <div class="lp-no">{{ $banks->account_no ?: '—' }}</div>
  <h6 class="lp-bh entity-view-card-section-title">Basic Information</h6>

  <div class="lp-kv"><i class="ti ti-credit-card"></i><div><small>Account Type</small><b>{{ $banks->account_type ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-user"></i><div><small>Account Title</small><b>{{ $banks->title ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-hash"></i><div><small>Account No</small><b>{{ $banks->account_no ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-building"></i><div><small>Bank Branch</small><b>{{ $bankBranch ?: '—' }}</b></div></div>
  @if($companyBranch)
  <div class="lp-kv"><i class="ti ti-map-pin"></i><div><small>Company Branch</small><b>{{ $companyBranch }}</b></div></div>
  @endif
  <div class="lp-kv"><i class="ti ti-world"></i><div><small>IBAN</small><b>{{ $banks->iban ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-code"></i><div><small>SWIFT</small><b>{{ $banks->swift ?: '—' }}</b></div></div>
  <div class="lp-kv"><i class="ti ti-cash"></i><div><small>Balance</small><b>{!! \App\Helpers\Currency::format($balanceAmount, 2) !!}</b></div></div>
</aside>
