@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', isset($supplier) ? (($supplier->name ?? 'Supplier').' — Profile') : 'Supplier Profile')

@section('content')
@include('partials.entity_profile_styles')
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
@php
  $isActive = isset($supplier) && ((int) ($supplier->status ?? 0) === 1 || $supplier->status === 'Active' || $supplier->status === true);
  $supplierPhone = isset($supplier) ? ($supplier->contact_number ?? $supplier->phone ?? null) : null;
  $supplierCompany = isset($supplier) ? ($supplier->company_name ?? null) : null;
  $supplierBranch = null;
  if (isset($supplier) && filled($supplier->branch_id)) {
    $supplierBranch = company_table('branches')->where('id', $supplier->branch_id)->value('name')
      ?? $supplier->branch_id;
  } elseif (isset($supplier) && ($supplier->branch_id === null || $supplier->branch_id === '' || (int) $supplier->branch_id === 0)) {
    $supplierBranch = 'All';
  }
  $entityExpiry = isset($supplier)
    ? \App\Support\EntityExpiry::countsFor('supplier', $supplier)
    : ['info_expired' => 0, 'info_expiring' => 0, 'files_expired' => 0, 'files_expiring' => 0];
@endphp
<style>
  .supplier-prof.rider-prof .entity-info-section,
  .supplier-prof.rider-prof #cardBody.card,
  .supplier-prof.rider-prof #cardBody.rider-info-section {
    border: 0;
    box-shadow: none;
    background: transparent;
  }
  .supplier-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn {
    margin-left: auto;
    flex-shrink: 0;
    z-index: 1;
    gap: 6px !important;
    padding: 7px 12px !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    border-radius: 10px !important;
    min-height: 0 !important;
    height: 34px !important;
    box-sizing: border-box !important;
  }
  .supplier-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > i,
  .supplier-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > .ti {
    font-size: 15px !important;
  }
  .supplier-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn::after {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    left: -1px !important;
    right: -1px !important;
    bottom: -1px !important;
    height: 9px !important;
    border: 0 !important;
    border-bottom: 4px solid #2563EB !important;
    border-left: 1.5px solid #2563EB !important;
    border-right: 1.5px solid #2563EB !important;
    border-radius: 0 0 10px 10px !important;
    pointer-events: none !important;
  }
  .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
  .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-multiline {
    grid-column: 1 / span 2 !important;
  }
  .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-half-row .rider-info-field-value,
  .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-multiline .rider-info-field-value {
    display: block !important;
    align-items: flex-start !important;
    white-space: pre-wrap !important;
    overflow: visible !important;
    text-overflow: unset !important;
    word-break: break-word !important;
    min-height: 38px !important;
    line-height: 1.45 !important;
  }
  @media (max-width: 575.98px) {
    .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
    .supplier-prof.rider-prof .rider-info-section .rider-info-field.is-multiline {
      grid-column: 1 / -1 !important;
    }
  }
  .supplier-profile-actions {
    padding: 0.65rem 0.75rem !important;
  }
  .supplier-profile-actions-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: flex-end;
    width: 100%;
  }
</style>

<div class="row mb-5 rider-view-layout supplier-prof rider-prof">
  <div class="col-xl-3 col-md-5 col-lg-5 order-1 order-md-0">
    @isset($supplier)
    <x-entity-profile-card
      icon="ti ti-truck"
      :is-active="$isActive"
      :status-label="$isActive ? 'Active' : 'Inactive'"
      :name="$supplier->name"
      :subtitle="$supplier->email"
      :edit-url="route('suppliers.edit', $supplier->id)"
      edit-title="Edit Supplier"
      edit-size="xl"
    >
      <x-entity-profile-info-row icon="ti ti-phone" label="Phone" :value="$supplierPhone" value-class="is-phone" />
      <x-entity-profile-info-row icon="ti ti-mail" label="Email" :value="$supplier->email" />
      @if($supplierCompany)
      <x-entity-profile-info-row icon="ti ti-building" label="Company" :value="$supplierCompany" />
      @endif
      <x-entity-profile-info-row icon="ti ti-receipt" label="TRN" :value="$supplier->tax_number" />
      <x-entity-profile-info-row icon="ti ti-map-pin" label="Address" :value="$supplier->address" />
      @if($supplierBranch !== null && $supplierBranch !== '')
      <x-entity-profile-info-row icon="ti ti-git-branch" label="Branch" :value="$supplierBranch" />
      @endif
    </x-entity-profile-card>
    @endisset
  </div>

  <div class="col-xl-9 col-md-7 col-lg-7 order-0 order-md-1 position-relative">
    @isset($supplier)
    <div class="col-12 order-0 rider-view-nav-wrap">
      <div class="nav-align-top rider-profile-tabs mb-3 mb-md-4">
        <div class="card rider-view-nav-card">
          <div class="card-body p-2">
            <div class="d-flex align-items-center flex-nowrap rider-view-nav-inner">
              <div class="rider-view-nav-scroll" style="min-width: 0;">
                <ul class="nav nav-pills flex-nowrap mb-0" id="mainNavigation">
                  <li class="nav-item nav-priority-1">
                    <a class="nav-link @if(Route::is('suppliers.show')) active @endif" href="{{ route('suppliers.show', $supplier->id) }}">
                      <i class="ti ti-user-check ti-sm me-1_5"></i>Information
                      @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['info_expired'], 'expiringCount' => $entityExpiry['info_expiring']])
                    </a>
                  </li>
                  @can('suppliers_ledger_view')
                  <li class="nav-item nav-priority-2">
                    <a class="nav-link @if(Route::is('suppliers.ledger')) active @endif" href="{{ route('suppliers.ledger', $supplier->id) }}">
                      <i class="ti ti-file ti-sm me-1_5"></i>Ledger
                    </a>
                  </li>
                  @endcan
                  @can('suppliers_documents_view')
                  <li class="nav-item nav-priority-3">
                    <a class="nav-link @if(Route::is('suppliers.document')) active @endif" href="{{ route('suppliers.document', $supplier->id) }}">
                      <i class="ti ti-file-upload ti-sm me-1_5"></i>Documents
                      @include('riders._document_status_badges', ['expiredCount' => $entityExpiry['files_expired'], 'expiringCount' => $entityExpiry['files_expiring']])
                    </a>
                  </li>
                  @endcan
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    @endisset

    <div class="rider-info-section mb-5" id="cardBody" style="margin-top: 12px; position: relative;">
      @yield('page_content')
    </div>

    @isset($supplier)
    @if(Route::is('suppliers.show'))
    <div class="card-footer border-top fixed-footer mt-3 supplier-profile-actions rider-profile-actions">
      <div class="supplier-profile-actions-grid rider-profile-actions-grid">
        @can('suppliers_supplier_edit')
        <a href="javascript:void(0);"
           class="rider-btn show-modal"
           data-size="xl"
           data-title="Edit Supplier"
           data-action="{{ route('suppliers.edit', $supplier->id) }}">
          <i class="ti ti-pencil"></i>Edit
        </a>
        @endcan
        @can('suppliers_documents_view')
        <a href="{{ route('suppliers.document', $supplier->id) }}" class="rider-btn">
          <i class="ti ti-file-upload"></i>Documents
        </a>
        @endcan
        @can('suppliers_ledger_view')
        <a href="{{ route('suppliers.ledger', $supplier->id) }}" class="rider-btn">
          <i class="ti ti-book"></i>Ledger
        </a>
        @endcan
      </div>
    </div>
    @endif
    @endisset
  </div>
</div>
@include('partials.entity_profile_nav_script')
@endsection
