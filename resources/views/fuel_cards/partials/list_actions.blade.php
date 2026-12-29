@php
  $fuelActCount = 0;
@endphp
<div class="rl-dd">
  <button type="button" class="rl-btn" id="actBtn" aria-haspopup="true" aria-expanded="false">
    Actions
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" id="chev">
      <path d="m6 9 6 6 6-6" />
    </svg>
  </button>
  <div class="rl-menu" id="actMenu" hidden role="menu">
    <div class="rl-menu-hd">
      <span class="rl-menu-hd-bar" aria-hidden="true"></span>
      <b>Actions</b>
    </div>
    <div class="rl-menu-body">
      @can('fuel_cards_card_create')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add Fuel Card" data-action="{{ route('fuelCards.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
        <span><b>Add Fuel Card</b><small>Add a new Fuel Card</small></span>
      </a>
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="md" data-title="Import Fuel Cards" data-action="{{ route('fuelCards.import') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
        <span><b>Import Fuel Cards</b><small>Upload fuel cards from a file</small></span>
      </a>
      @endcan
      @can('fuel_cards_card_edit')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Activate / Deactivate Fuel Cards" data-action="{{ route('fuelCards.activateDeactivate') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16"/><circle cx="8" cy="12" r="3"/></svg>
        <span><b>Activate/Deactivate</b><small>Activate or deactivate selected cards</small></span>
      </a>
      @endcan
      @can('fuel_cards_export_data_create')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi" href="{{ route('fuelCards.export') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 12v6M9 15l3 3 3-3"/></svg>
        <span><b>Export Fuel Cards</b><small>Download fuel cards</small></span>
      </a>
      @endcan
      @can('fuel_cards_companies_create')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add New Fuel Company" data-action="{{ route('fuelCompanies.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14"/></svg>
        <span><b>Add Fuel Company</b><small>Create a new fuel company</small></span>
      </a>
      @endcan
      @if(user_can('fuel_cards_companies_create') || user_can('fuel_cards_companies_edit'))
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Fuel Company Top-Up" data-action="{{ route('fuelCompanies.topUp.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="12" rx="2"/><path d="M3 11h18"/></svg>
        <span><b>Company Top-Up</b><small>Top-Up a fuel company account</small></span>
      </a>
      @endif
      @can('fuel_cards_transactions_create')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="lg" data-title="Add Fuel Transaction" data-action="{{ route('fuel_data.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
        <span><b>Add Transaction</b><small>Add a new Fuel Transaction</small></span>
      </a>
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="xl" data-title="Import Fuel Data" data-action="{{ route('fuel_data.import') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
        <span><b>Import Fuel Data</b><small>Import fuel transactions from file</small></span>
      </a>
      @endcan
      @can('fuel_cards_transactions_delete')
      @php $fuelActCount++; @endphp
      <a role="menuitem" class="mi show-modal" href="javascript:void(0);" data-size="md" data-title="Delete Monthly Data" data-action="{{ route('fuel_data.deleteMonthlyForm') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V5h6v2M8 7v12h8V7"/></svg>
        <span><b>Delete Monthly Data</b><small>Remove fuel data for a billing month</small></span>
      </a>
      @endcan
    </div>
    <div class="rl-menu-ft">Fuel · {{ $fuelActCount }} actions</div>
  </div>
</div>
