@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', isset($garages) ? (($garages->name ?? 'Garage').' — Profile') : 'Garage Profile')

@section('content')
@include('partials.entity_profile_styles')
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
@php
  $garages = $garages ?? $garage ?? null;
  $isActive = isset($garages) && ((int) ($garages->status ?? 0) === 1 || $garages->status === 'Active' || $garages->status === true);
  $garageType = (($garages?->garage_type ?? 'external') === 'internal') ? 'Internal' : 'External';
  $garageBranch = null;
  if (isset($garages) && filled($garages->branch_id)) {
    $garageBranch = company_table('branches')->where('id', $garages->branch_id)->value('name')
      ?? $garages->branch_id;
  } elseif (isset($garages) && ($garages->branch_id === null || $garages->branch_id === '' || (int) $garages->branch_id === 0)) {
    $garageBranch = 'All';
  }
  $garageExpiry = isset($garages)
    ? \App\Support\EntityExpiry::countsFor('garage', $garages)
    : ['info_expired' => 0, 'info_expiring' => 0, 'files_expired' => 0, 'files_expiring' => 0];
@endphp
<style>
  .garage-prof.rider-prof .entity-info-section,
  .garage-prof.rider-prof #cardBody.card,
  .garage-prof.rider-prof #cardBody.rider-info-section {
    border: 0;
    box-shadow: none;
    background: transparent;
  }
  .garage-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn {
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
  .garage-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > i,
  .garage-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > .ti {
    font-size: 15px !important;
  }
  .garage-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn::after {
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
  .garage-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
  .garage-prof.rider-prof .rider-info-section .rider-info-field.is-multiline {
    grid-column: 1 / span 2 !important;
  }
  .garage-prof.rider-prof .rider-info-section .rider-info-field.is-half-row .rider-info-field-value,
  .garage-prof.rider-prof .rider-info-section .rider-info-field.is-multiline .rider-info-field-value {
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
    .garage-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
    .garage-prof.rider-prof .rider-info-section .rider-info-field.is-multiline {
      grid-column: 1 / -1 !important;
    }
  }
  .garage-profile-actions {
    padding: 0.65rem 0.75rem !important;
  }
  .garage-profile-actions-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: flex-end;
    width: 100%;
  }
</style>

<div class="row mb-5 rider-view-layout garage-prof rider-prof">
  <div class="col-xl-3 col-md-5 col-lg-5 order-1 order-md-0">
    @isset($garages)
    <x-entity-profile-card
      icon="ti ti-building-warehouse"
      :is-active="$isActive"
      :status-label="$isActive ? 'Active' : 'Inactive'"
      :name="$garages->name"
      :subtitle="$garageType"
      :edit-url="route('garages.edit', $garages->id)"
      edit-title="Edit Garage"
      edit-size="xl"
    >
      <x-entity-profile-info-row icon="ti ti-user" label="Contact Person" :value="$garages->contact_person" />
      <x-entity-profile-info-row icon="ti ti-phone" label="Phone" :value="$garages->contact_number" value-class="is-phone" />
      <x-entity-profile-info-row icon="ti ti-map-pin" label="Address" :value="$garages->address" />
      <x-entity-profile-info-row icon="ti ti-notes" label="Detail" :value="$garages->detail" />
      @if($garageBranch !== null && $garageBranch !== '')
      <x-entity-profile-info-row icon="ti ti-git-branch" label="Branch" :value="$garageBranch" />
      @endif
    </x-entity-profile-card>
    @endisset
  </div>

  <div class="col-xl-9 col-md-7 col-lg-7 order-0 order-md-1 position-relative">
    @isset($garages)
    <div class="col-12 order-0 rider-view-nav-wrap">
      <div class="nav-align-top rider-profile-tabs mb-3 mb-md-4">
        <div class="card rider-view-nav-card">
          <div class="card-body p-2">
            <div class="d-flex align-items-center flex-nowrap rider-view-nav-inner">
              <div class="rider-view-nav-scroll" style="min-width: 0;">
                <ul class="nav nav-pills flex-nowrap mb-0" id="mainNavigation">
                  <li class="nav-item nav-priority-1">
                    <a class="nav-link @if(Route::is('garages.show')) active @endif" href="{{ route('garages.show', $garages->id) }}">
                      <i class="ti ti-user-check ti-sm me-1_5"></i>Information
                      @include('riders._document_status_badges', ['expiredCount' => $garageExpiry['info_expired'], 'expiringCount' => $garageExpiry['info_expiring']])
                    </a>
                  </li>
                  <li class="nav-item nav-priority-2">
                    <a class="nav-link @if(Route::is('garages.ledger')) active @endif" href="{{ route('garages.ledger', $garages->id) }}">
                      <i class="ti ti-file ti-sm me-1_5"></i>Ledger
                    </a>
                  </li>
                  <li class="nav-item nav-priority-3">
                    <a class="nav-link @if(Route::is('garages.files')) active @endif" href="{{ route('garages.files', $garages->id) }}">
                      <i class="ti ti-file-upload ti-sm me-1_5"></i>Documents
                      @include('riders._document_status_badges', ['expiredCount' => $garageExpiry['files_expired'], 'expiringCount' => $garageExpiry['files_expiring']])
                    </a>
                  </li>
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

    @isset($garages)
    @if(Route::is('garages.show'))
    <div class="card-footer border-top fixed-footer mt-3 garage-profile-actions rider-profile-actions">
      <div class="garage-profile-actions-grid rider-profile-actions-grid">
        @can('garages_garage_edit')
        <a href="javascript:void(0);"
           class="rider-btn show-modal"
           data-size="xl"
           data-title="Edit Garage"
           data-action="{{ route('garages.edit', $garages->id) }}">
          <i class="ti ti-pencil"></i>Edit
        </a>
        @endcan
        <a href="{{ route('garages.files', $garages->id) }}" class="rider-btn">
          <i class="ti ti-file-upload"></i>Documents
        </a>
        <a href="{{ route('garages.ledger', $garages->id) }}" class="rider-btn">
          <i class="ti ti-book"></i>Ledger
        </a>
      </div>
    </div>
    @endif
    @endisset
  </div>
</div>
@include('partials.entity_profile_nav_script')
@endsection
