@once
<style>
  .fuel-list-chrome {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin: 0 12px 12px;
  }
  .fuel-list-chrome .action-buttons {
    justify-content: flex-start;
    margin: 0;
  }
  .fuel-nav-tabs {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .content-wrapper:not(:has(.rider-prof)) a.btn.fuel-nav-tab.is-active:not(.btn-close):not(.page-link):not(.btn-success):not(.btn-danger):not(.btn-outline-danger):not(.btn-label-danger),
  .content-wrapper:not(:has(.rider-prof)) a.btn.fuel-nav-tab.is-active:not(.btn-close):not(.page-link):not(.btn-success):not(.btn-danger):not(.btn-outline-danger):hover {
    background: #2563EB !important;
    background-image: none !important;
    color: #fff !important;
    border-color: #2563EB !important;
    box-shadow: 0 1px 3px rgba(37, 99, 235, 0.28) !important;
  }
  .content-wrapper:not(:has(.rider-prof)) a.btn.fuel-nav-tab.is-active:not(.btn-close)::after {
    border-bottom-color: #1D4ED8 !important;
    border-left-color: #1D4ED8 !important;
    border-right-color: #1D4ED8 !important;
  }
  .content-wrapper#bodyloader {
    position: relative;
  }
  .fuel-content-nav-loading {
    display: none;
    position: absolute;
    inset: 0;
    z-index: 40;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(2px);
    pointer-events: all;
  }
  .fuel-content-nav-loading.is-on {
    display: flex;
  }
  .fuel-content-nav-loading .spinner-border {
    width: 2.5rem;
    height: 2.5rem;
  }
  .content-wrapper#bodyloader #loading-overlay.loading-overlay {
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    width: auto !important;
    height: auto !important;
    max-width: none !important;
    z-index: 35 !important;
    background: rgba(255, 255, 255, 0.72) !important;
    align-items: center;
    justify-content: center;
  }
</style>
@endonce
@php
  $fuelCardsActive = request()->routeIs('fuelCards.*');
  $fuelCompaniesActive = request()->routeIs('fuelCompanies.*');
  $fuelTransactionsActive = request()->routeIs('fuel_data.index');
  $fuelInvoicesActive = request()->routeIs('fuel_data.summary');
@endphp
<div class="fuel-nav-tabs">
    @can('fuel_cards_card_view')
    <a href="{{ route('fuelCards.index') }}"
       class="btn btn-pill fuel-nav-tab {{ $fuelCardsActive ? 'btn-primary is-active' : 'btn-outline-secondary' }}">
        Cards
    </a>
    @endcan
    @can('fuel_cards_companies_view')
    <a href="{{ route('fuelCompanies.index') }}"
       class="btn btn-pill fuel-nav-tab {{ $fuelCompaniesActive ? 'btn-primary is-active' : 'btn-outline-secondary' }}">
        Companies
    </a>
    @endcan
    @can('fuel_cards_transactions_view')
    <a href="{{ route('fuel_data.index') }}"
       class="btn btn-pill fuel-nav-tab {{ $fuelTransactionsActive ? 'btn-primary is-active' : 'btn-outline-secondary' }}">
        Transactions
    </a>
    <a href="{{ route('fuel_data.summary') }}"
       class="btn btn-pill fuel-nav-tab {{ $fuelInvoicesActive ? 'btn-primary is-active' : 'btn-outline-secondary' }}">
        Monthly Invoices
    </a>
    @endcan
</div>
