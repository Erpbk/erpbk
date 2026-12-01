@php
  $tab = $activeTab ?? 'overview';
  $planLocked = ! $loan->exists || ! $loan->hasBankAccountSaved();
@endphp
<div class="nav-align-top loan-profile-tabs mb-3">
  <div class="card loan-view-nav-card">
    <div class="card-body p-2">
      <div class="d-flex align-items-center flex-nowrap loan-view-nav-inner gap-2">
        <div class="loan-view-nav-scroll flex-grow-1" style="min-width:0;">
          <ul class="nav nav-pills flex-nowrap mb-0" id="loanMainNavigation">
            <li class="nav-item">
              <a class="nav-link {{ $tab === 'information' ? 'active' : '' }}"
                 href="{{ route('loans.show', $loan->id) }}?tab=information">
                <i class="ti ti-user-check ti-sm me-1_5"></i>Information
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link {{ $tab === 'plan' ? 'active' : '' }} {{ $planLocked ? 'disabled locked' : '' }}"
                 href="{{ $planLocked ? '#' : route('loans.show', $loan->id).'?tab=plan' }}"
                 title="{{ $planLocked ? 'Save bank information first' : '' }}"
                 @if($planLocked) aria-disabled="true" tabindex="-1" @endif>
                <i class="ti ti-calendar-event ti-sm me-1_5"></i>Installment Plan
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link {{ $tab === 'ledger' ? 'active' : '' }} {{ ! $loan->account_id ? 'disabled locked' : '' }}"
                 href="{{ $loan->account_id ? route('loans.ledger', $loan->id) : '#' }}"
                 title="{{ $loan->account_id ? '' : 'Available after disbursement' }}"
                 @if(! $loan->account_id) aria-disabled="true" tabindex="-1" @endif>
                <i class="ti ti-book ti-sm me-1_5"></i>Ledger
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link {{ $tab === 'documents' ? 'active' : '' }}"
                 href="{{ route('loan.files', $loan->id) }}">
                <i class="ti ti-file-upload ti-sm me-1_5"></i>Documents
              </a>
            </li>
          </ul>
        </div>
        <a href="{{ route('loans.index') }}" class="loan-btn flex-shrink-0">
          <i class="ti ti-arrow-left"></i> Back
        </a>
      </div>
    </div>
  </div>
</div>
