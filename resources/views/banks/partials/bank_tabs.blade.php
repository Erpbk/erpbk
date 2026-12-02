@php
  $entityExpiry = \App\Support\EntityExpiry::countsFor('bank', $banks);
@endphp
<div class="nav-align-top rider-profile-tabs loan-profile-tabs mb-3">
  <div class="card rider-view-nav-card loan-view-nav-card">
    <div class="card-body p-2">
      <div class="d-flex align-items-center flex-nowrap rider-view-nav-inner loan-view-nav-inner gap-2">
        <div class="rider-view-nav-scroll loan-view-nav-scroll flex-grow-1" style="min-width:0;">
          <ul class="nav nav-pills flex-nowrap mb-0" id="bankMainNavigation">
            <li class="nav-item">
              <a class="nav-link @if(Route::is('banks.show')) active @endif" href="{{ route('banks.show', $banks->id) }}">
                <i class="ti ti-user-check ti-sm me-1_5"></i>Information
                @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['info_expired'], 'expiringCount' => $entityExpiry['info_expiring']])
              </a>
            </li>
            @can('cash_&_banks_banks_view')
            <li class="nav-item">
              <a class="nav-link @if(Route::is('bank.files')) active @endif" href="{{ route('bank.files', $banks->id) }}">
                <i class="ti ti-file-upload ti-sm me-1_5"></i>Documents
                @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['files_expired'], 'expiringCount' => $entityExpiry['files_expiring']])
              </a>
            </li>
            @endcan
            <li class="nav-item">
              <a class="nav-link @if(Route::is('bank.ledger')) active @endif" href="{{ route('bank.ledger', $banks->id) }}">
                <i class="ti ti-book ti-sm me-1_5"></i>Ledger
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link @if(Route::is('banks.receipts')) active @endif" href="{{ route('banks.receipts', $banks->id) }}">
                <i class="ti ti-receipt ti-sm me-1_5"></i>Receipts
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link @if(Route::is('banks.payments')) active @endif" href="{{ route('banks.payments', $banks->id) }}">
                <i class="ti ti-cash ti-sm me-1_5"></i>Payments
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link @if(Route::is('banks.cheques')) active @endif" href="{{ route('banks.cheques', $banks->id) }}">
                <i class="ti ti-file-check ti-sm me-1_5"></i>Cheques
              </a>
            </li>
          </ul>
        </div>
        <a href="{{ route('banks.index') }}" class="rider-btn flex-shrink-0">
          <i class="ti ti-arrow-left"></i> Back
        </a>
      </div>
    </div>
  </div>
</div>
