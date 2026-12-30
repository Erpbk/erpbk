@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Customer Detail')

@section('content')
@include('partials.entity_profile_styles')
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
@include('riders.partials.design_modals')
<style>
  .customer-profile-page .entity-view-card-edit {
    display: inline-flex !important;
  }
  .customer-profile-page .entity-info-field label,
  .customer-profile-page .rider-info-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 600 !important;
    color: #6b7280;
    margin-bottom: 0.28rem;
  }
  .customer-profile-page .entity-info-field p,
  .customer-profile-page .rider-info-field-value {
    display: flex;
    align-items: center;
    width: 100%;
    min-height: 38px;
    margin: 0;
    padding: 8px 12px;
    background: #fff !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 7px;
    font-size: 13.5px;
    font-weight: 600;
    color: #0F1E36;
    line-height: 1.35;
    box-sizing: border-box;
  }
  .customer-profile-page .rider-info-fields {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)) !important;
    gap: 14px 16px !important;
  }
  .customer-profile-page .rider-info-field.is-full-row {
    grid-column: 1 / -1;
  }
  .customer-profile-page .rider-info-group > .card {
    background: #fff;
    border: 1px solid #d8daf0 !important;
    border-radius: 0.9rem;
    box-shadow: 0 2px 14px rgba(16, 24, 40, 0.06);
    margin-bottom: 1rem;
    overflow: hidden;
  }
  .customer-profile-page .rider-info-group > .card > .card-header {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border-left: 5px solid #F2A900 !important;
    border-radius: 16px 16px 0 0;
    padding: 8px 14px;
    color: #fff;
  }
  .customer-profile-page .rider-info-group > .card > .card-header b {
    color: #fff !important;
    font-weight: 800;
    font-size: 15px;
  }
  .customer-profile-page.rider-prof .rider-info-section .rider-info-group > .card > .card-header .edit-btn,
  .customer-profile-page.rider-prof .rider-info-section .rider-info-group > .card > .card-header .btn {
    position: relative;
    z-index: 1;
    margin-left: auto;
    background: #fff !important;
    border: 0 !important;
    color: #1E4B8E !important;
    border-radius: 8px;
    font-weight: 700;
    box-shadow: none !important;
  }
  .customer-profile-page.rider-prof .rider-info-section .rider-info-group > .card > .card-header .edit-btn i,
  .customer-profile-page.rider-prof .rider-info-section .rider-info-group > .card > .card-header .btn i {
    color: #1E4B8E !important;
  }
  .customer-profile-page .customer-tab-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 14px 16px 8px;
    background: #fff;
  }
  .customer-profile-page .customer-tab-toolbar .form-control,
  .customer-profile-page .customer-tab-search {
    min-width: 220px;
    max-width: 280px;
    height: 38px;
    background: #fff !important;
    color: #0F1E36 !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 7px !important;
    box-shadow: none !important;
  }
  .customer-profile-page .customer-tab-toolbar .btn-outline-secondary {
    height: 38px;
    border-color: #D5DEEC;
    color: #51627F;
  }
  .customer-profile-page .customer-ledger-filters {
    display: flex;
    align-items: flex-end;
    justify-content: flex-end;
    gap: 12px;
    flex-wrap: wrap;
    width: 100%;
  }
  .customer-profile-page .customer-ledger-filters label {
    display: block;
    margin: 0 0 4px;
    color: #51627F;
    font-size: 11.5px;
    font-weight: 600;
  }
  .customer-profile-page .customer-ledger-filters .form-control {
    width: 160px;
    height: 38px;
    background: #fff;
    border: 1px solid #D5DEEC;
    border-left: 3px solid #2F5FCF;
    border-radius: 7px;
  }
  .customer-profile-page .customer-ledger-filters .btn-primary {
    height: 38px;
    background: #2F5FCF;
    border-color: #2F5FCF;
    font-weight: 700;
  }
  .customer-profile-page #cardBody .dataTables_wrapper .dt-buttons,
  .customer-profile-page #cardBody .dataTables_wrapper .dataTables_filter {
    padding: 8px 16px 0;
  }
  .customer-profile-page #cardBody .dataTables_wrapper .dataTables_filter label {
    color: #51627F;
    font-weight: 600;
  }
  .customer-profile-page #cardBody .dataTables_wrapper .dataTables_filter input {
    height: 38px;
    margin-left: 8px;
    border: 1px solid #D5DEEC;
    border-left: 3px solid #2F5FCF;
    border-radius: 7px;
  }
  .customer-profile-page #cardBody table thead th {
    padding: 10px 6px !important;
    font-size: 11px !important;
    letter-spacing: 0.02em !important;
    white-space: normal !important;
    line-height: 1.25;
  }
  .customer-profile-page #cardBody .table-responsive,
  .customer-profile-page #cardBody .rl-tbox {
    overflow-x: auto !important;
  }
  .customer-profile-page #cardBody table {
    width: 100% !important;
    min-width: 0 !important;
  }
  .customer-profile-page .rider-mcard {
    margin-bottom: 12px;
  }
  .customer-profile-page .rider-docs-file-icon {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.55rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    flex-shrink: 0;
  }
  .customer-profile-page .rider-docs-file-icon.is-missing {
    color: #94a3b8;
  }
  .customer-profile-page .rider-docs-file-icon i {
    font-size: 1.05rem;
  }
  .customer-profile-page .rider-docs-name {
    color: #0f172a;
    text-decoration: none;
    display: block;
    line-height: 1.25;
    font-weight: 600;
  }
  .customer-profile-page #customer-ledger-card .dt-buttons,
  .customer-profile-page .rider-mcard .dataTables_filter {
    display: none !important;
  }
  .customer-profile-page .rider-mbar .rider-field {
    height: 34px;
    min-height: 34px;
  }
  .customer-profile-page #cardBody .dataTables_wrapper .row {
    margin-left: 0;
    margin-right: 0;
    align-items: center;
  }
</style>
@php
  $customer = $customer ?? $bikeRentCompany ?? null;
  $isActive = (int) ($customer?->status ?? 0) === 1;
  $isBikeRental = ($customer?->customer_type ?? null) === 'bike_rental';
  $editUrl = $customer ? route('bikeRentCompanies.edit', $customer->id) : null;
  $fileType = $isBikeRental ? 'rentCompany' : 'garage';
  $entityExpiry = isset($customer)
    ? \App\Support\EntityExpiry::countsFor($fileType, $customer)
    : ['info_expired' => 0, 'info_expiring' => 0, 'files_expired' => 0, 'files_expiring' => 0];
@endphp
@php
  $printCompany = view()->shared('currentCompany');
  $printLogo = trim((string) ($companyLogoUrl ?? ''));
  if ($printLogo === '' && !empty($printCompany?->logo)) {
    $printLogo = \App\Support\PublicStorageDisk::url($printCompany->logo) ?: storage_url($printCompany->logo);
  }
  $printBrand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
  if ($printBrand === '') {
    $printBrand = explode(' ', trim((string) ($printCompany->name ?? 'Company')))[0] ?: 'Company';
  }
  $customerPrintMeta = [
    'company' => [
      'name' => trim((string) ($printCompany->name ?? \App\Helpers\Common::getSetting('company_name') ?? config('app.name') ?? 'Company')),
      'brand' => $printBrand,
      'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
      'logo' => $printLogo,
      'trn' => trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? $printCompany->ntn_number ?? '')),
      'tel' => trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? '')),
      'email' => trim((string) (\App\Helpers\Common::getSetting('company_email') ?? '')),
      'address' => trim((string) (\App\Helpers\Common::getSetting('company_address') ?? '')),
    ],
    'rider' => [
      'name' => trim((string) ($customer->name ?? '')),
      'id' => trim((string) ($customer->id ?? '')),
      'project' => ($customer->party_type ?? '') === 'individual' ? 'Individual' : 'Company',
      'bike' => trim((string) ($customer->company_contact ?? '')) ?: '—',
      'nationality' => trim((string) ($customer->email ?? '')) ?: '—',
      'doj' => ((int) ($customer->status ?? 0) === 1) ? 'Active' : 'Inactive',
      'phone' => trim((string) ($customer->address ?? '')) ?: '—',
    ],
    'labels' => [
      'name' => 'Customer Name',
      'id' => 'Customer ID',
      'project' => 'Type',
      'bike' => 'Contact',
      'nationality' => 'Email',
      'doj' => 'Status',
      'phone' => 'Address',
    ],
    'issued' => now()->format('d-M-Y'),
  ];
@endphp
<script type="application/json" id="rider-print-meta">@json($customerPrintMeta)</script>
<div class="row mb-5 rider-view-layout rider-prof rider-profile-page customer-profile-page">
  <div class="col-xl-3 col-md-5 col-lg-5 order-1 order-md-0">
    @isset($customer)
    <x-entity-profile-card
      icon="ti ti-building"
      :is-active="$isActive"
      :status-label="$isActive ? 'Active' : 'Inactive'"
      :name="$customer->name"
      :subtitle="$isBikeRental ? (($customer->party_type ?? '') === 'individual' ? 'Individual' : 'Company') : null"
      :edit-url="$editUrl"
      edit-title="Edit Customer Details"
    >
      <x-entity-profile-info-row icon="ti ti-phone" label="Contact" :value="$customer->company_contact" value-class="is-phone" />
      <x-entity-profile-info-row icon="ti ti-mail" label="Email" :value="$customer->email" />
      <x-entity-profile-info-row icon="ti ti-map-pin" label="Address" :value="$customer->address" />
      @if(($customer->party_type ?? null) === 'individual')
        <x-entity-profile-info-row icon="ti ti-id" label="Emirates ID" :value="$customer->emirates_id" />
        <x-entity-profile-info-row icon="ti ti-flag" label="Nationality" :value="$customer->nationality" />
        <x-entity-profile-info-row icon="ti ti-id-badge" label="License" :value="$customer->license_no" />
      @endif
    </x-entity-profile-card>
    @endisset
  </div>

  <div class="col-xl-9 col-md-7 col-lg-7 order-0 order-md-1 position-relative">
    @isset($customer)
    <x-entity-profile-tabs>
      <li class="nav-item nav-priority-1">
        <a class="nav-link @if(Route::is('bikeRentCompanies.show')) active @endif" href="{{ route('bikeRentCompanies.show', $customer->id) }}">
          <i class="ti ti-user-check ti-sm me-1_5"></i>Information
          @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['info_expired'], 'expiringCount' => $entityExpiry['info_expiring']])
        </a>
      </li>
      @canany(['bike_on_rent_documents_view', 'garages_documents_view'])
      <li class="nav-item nav-priority-2">
        <a class="nav-link @if(Route::is('bikeRentCompanies.files') || Route::is('garage_customer.files')) active @endif"
           href="{{ $isBikeRental ? route('bikeRentCompanies.files', $customer->id) : route('garage_customer.files', $customer->id) }}">
          <i class="ti ti-file-upload ti-sm me-1_5"></i>Documents
          @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['files_expired'], 'expiringCount' => $entityExpiry['files_expiring']])
        </a>
      </li>
      @endcanany
      <li class="nav-item nav-priority-3">
        <a class="nav-link @if(Route::is('bikeRentCompanies.bikes') || Route::is('garage_customer.bikes')) active @endif"
           href="{{ $isBikeRental ? route('bikeRentCompanies.bikes', $customer->id) : route('garage_customer.bikes', $customer->id) }}">
          <i class="ti ti-motorbike ti-sm me-1_5"></i>Vehicles
        </a>
      </li>
      @canany(['bike_on_rent_payments_view', 'garages_payments_view'])
      <li class="nav-item nav-priority-4">
        <a class="nav-link @if(Route::is('bikeRentCompanies.receipts') || Route::is('garage_customer.receipts')) active @endif"
           href="{{ $isBikeRental ? route('bikeRentCompanies.receipts', $customer->id) : route('garage_customer.receipts', $customer->id) }}">
          <i class="ti ti-receipt ti-sm me-1_5"></i>Receipts
        </a>
      </li>
      @endcanany
      @can('bike_on_rent_invoices_view')
      @if($isBikeRental)
      <li class="nav-item nav-priority-5">
        <a class="nav-link @if(Route::is('bikeRentCompanies.invoices')) active @endif" href="{{ route('bikeRentCompanies.invoices', $customer->id) }}">
          <i class="ti ti-file-invoice ti-sm me-1_5"></i>Invoices
        </a>
      </li>
      @endif
      @endcan
      @canany(['bike_on_rent_maintenance_view', 'garages_maintenance_view'])
      <li class="nav-item nav-priority-6">
        <a class="nav-link @if(Route::is('garage_customer.maintenances')) active @endif" href="{{ route('garage_customer.maintenances', $customer->id) }}">
          <i class="ti ti-tool ti-sm me-1_5"></i>Maintenances
        </a>
      </li>
      @endcanany
      @canany(['bike_on_rent_ledger_view', 'garages_ledger_view'])
      <li class="nav-item nav-priority-7">
        <a class="nav-link @if(Route::is('bikeRentCompanies.ledger') || Route::is('garage_customer.ledger')) active @endif"
           href="{{ $isBikeRental ? route('bikeRentCompanies.ledger', $customer->id) : route('garage_customer.ledger', $customer->id) }}">
          <i class="ti ti-file ti-sm me-1_5"></i>Ledger
        </a>
      </li>
      @endcanany
    </x-entity-profile-tabs>
    @endisset

    <div class="card entity-info-section rider-info-section mb-5" id="cardBody" style="margin-top: 12px; position: relative;">
      @yield('page_content')
    </div>
  </div>
</div>
@include('partials.entity_profile_nav_script')
@push('page-scripts')
<script>
  $(function () {
    $('#quickSearch').on('keyup', function () {
      var term = String($(this).val() || '').toLowerCase().trim();
      var $table = $('#cardBody table').first();
      if (!$table.length) return;
      if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
        $table.DataTable().search(term).draw();
        return;
      }
      $table.find('tbody tr').each(function () {
        var $row = $(this);
        var match = !term || $row.text().toLowerCase().indexOf(term) !== -1;
        $row.toggle(match);
      });
    });
  });
</script>
@endpush
@endsection
