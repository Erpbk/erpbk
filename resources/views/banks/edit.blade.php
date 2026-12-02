@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Edit Bank Account')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v={{ @filemtime(public_path('css/loan-module.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
<style>
  .bank-form-page .bank-form-hint {
    display: block;
    margin-top: 6px;
    font-size: 11.5px;
    color: #64748b;
    line-height: 1.35;
  }
  .bank-form-page .bank-form-check {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 38px;
    padding: 0 4px;
  }
  .bank-form-page .bank-form-check input[type="checkbox"] {
    width: 16px;
    height: 16px;
    min-height: 16px;
    accent-color: #2f5fcf;
    border: 0;
    padding: 0;
  }
  .bank-form-page .bank-form-check label {
    margin: 0;
    font: 600 13px/1.2 Inter, system-ui, sans-serif;
    color: #0f1e36;
  }
  .bank-form-page.rider-prof .card {
    border: 1px solid #e2e8f2;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: none;
  }
  .bank-form-page.rider-prof .card > .card-header {
    margin: 0;
  }
  .bank-form-page.rider-prof .card > .card-body {
    padding: 16px;
  }
  .bank-form-page.rider-prof .card > .card-body .lp-f {
    padding: 0;
  }
</style>
@endpush

@section('content')
@php
  $isActive = (int) ($banks->status ?? 0) === 1;
  $initial = strtoupper(substr((string) ($banks->name ?: 'B'), 0, 1));
@endphp
<div data-soft-nav-fragment="banks-edit" class="loan-module loan-prof bank-prof rider-prof bank-form-page pt-3">
  @include('flash::message')
  <div class="lp-grid">
    <aside class="lp-side">
      <div class="lp-st {{ $isActive ? 'st-active' : 'st-closed' }}">
        <span>{{ $isActive ? 'Active' : 'Inactive' }}</span>
      </div>
      <div class="lp-logo" style="cursor:default;margin-top:58px">
        <div class="ph"><b>{{ $initial }}</b>Bank Account</div>
      </div>
      <div class="lp-name">{{ $banks->name ?: 'Bank' }}</div>
      <div class="lp-no">{{ $banks->account_no ?: '—' }}</div>
      <h6 class="lp-bh entity-view-card-section-title">Basic Information</h6>
      <div class="lp-kv"><i class="ti ti-pencil"></i><div><small>Mode</small><b>Editing account</b></div></div>
    </aside>
    <div class="lp-main">
      <div class="nav-align-top loan-profile-tabs mb-3">
        <div class="card loan-view-nav-card">
          <div class="card-body p-2">
            <div class="d-flex align-items-center flex-nowrap loan-view-nav-inner gap-2">
              <div class="loan-view-nav-scroll flex-grow-1" style="min-width:0;">
                <ul class="nav nav-pills flex-nowrap mb-0">
                  <li class="nav-item"><span class="nav-link active"><i class="ti ti-user-check ti-sm me-1_5"></i>Information</span></li>
                  <li class="nav-item"><a class="nav-link" href="{{ route('bank.files', $banks->id) }}"><i class="ti ti-file-upload ti-sm me-1_5"></i>Documents</a></li>
                  <li class="nav-item"><a class="nav-link" href="{{ route('bank.ledger', $banks->id) }}"><i class="ti ti-book ti-sm me-1_5"></i>Ledger</a></li>
                  <li class="nav-item"><a class="nav-link" href="{{ route('banks.receipts', $banks->id) }}"><i class="ti ti-receipt ti-sm me-1_5"></i>Receipts</a></li>
                  <li class="nav-item"><a class="nav-link" href="{{ route('banks.payments', $banks->id) }}"><i class="ti ti-cash ti-sm me-1_5"></i>Payments</a></li>
                  <li class="nav-item"><a class="nav-link" href="{{ route('banks.cheques', $banks->id) }}"><i class="ti ti-file-check ti-sm me-1_5"></i>Cheques</a></li>
                </ul>
              </div>
              <a href="{{ route('banks.show', $banks->id) }}" class="loan-btn flex-shrink-0"><i class="ti ti-arrow-left"></i> Back</a>
            </div>
          </div>
        </div>
      </div>

      {!! Form::model($banks, ['route' => ['banks.update', $banks->id], 'method' => 'patch', 'id' => 'bankEditForm']) !!}
        @include('banks.fields')
      {!! Form::close() !!}
    </div>
  </div>
  <div class="lp-bar">
    <a href="{{ route('banks.show', $banks->id) }}" class="loan-btn">Cancel</a>
    <button type="submit" form="bankEditForm" class="loan-btn green"><i class="ti ti-check"></i> Save Changes</button>
  </div>
</div>
@endsection
