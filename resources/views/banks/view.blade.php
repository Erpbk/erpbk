@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', isset($banks) ? (($banks->name ?? 'Bank').' — Profile') : 'Bank Detail')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v={{ @filemtime(public_path('css/loan-module.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
<style>
  /* Soft-nav host + rider tab card language */
  .bank-prof.rider-prof .lp-logo { cursor: default; }
  .bank-prof.rider-prof .lp-logo .ph b { font-size: 28px; }
  /* Sidebar Basic Information matches riders blue gradient + gold accent */
  .bank-prof.rider-prof .lp-side .lp-bh.entity-view-card-section-title {
    background: linear-gradient(90deg, var(--navy, #1E4B8E), var(--blue, #2F5FCF)) !important;
    color: #fff !important;
    border: 0 !important;
    border-left: 4px solid var(--gold, #F2A900) !important;
    border-radius: 8px !important;
    font-size: 11.5px !important;
    font-weight: 700 !important;
    letter-spacing: 0.06em !important;
    text-transform: uppercase !important;
    padding: 10px 12px !important;
    margin: 0 0 12px !important;
  }
  .bank-prof.rider-prof .entity-info-section,
  .bank-prof.rider-prof #cardBody.card,
  .bank-prof.rider-prof #cardBody.rider-info-section {
    border: 0;
    box-shadow: none;
    background: transparent;
    padding: 0;
  }

  /* Alias rider nav styles onto #bankMainNavigation (soft-nav hook id) */
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation {
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: stretch;
    justify-content: flex-start;
    width: max-content;
    max-width: 100%;
    gap: 2px !important;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link {
    position: relative !important;
    width: auto !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
    padding: 7px 12px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    line-height: 1.25 !important;
    white-space: nowrap !important;
    overflow: visible !important;
    color: #2563EB !important;
    background: none !important;
    border: 1px solid transparent !important;
    border-radius: 9px !important;
    box-shadow: none !important;
    text-decoration: none !important;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link::after,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link::after {
    content: none !important;
    display: none !important;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link:hover,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link:hover {
    color: #2563EB !important;
    background: #EFF6FF !important;
    border-color: transparent !important;
    box-shadow: none !important;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link.active,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link.active,
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link.active:hover,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link.active:hover {
    color: #2563EB !important;
    font-weight: 700 !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    border: 1px solid #C9DAFB !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link.active::after,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link.active::after,
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link.active:hover::after,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link.active:hover::after {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    left: -1px !important;
    right: -1px !important;
    bottom: -1px !important;
    height: 9px !important;
    border: 0 !important;
    border-bottom: 4px solid #1E4B8E !important;
    border-left: 1.5px solid #1E4B8E !important;
    border-right: 1.5px solid #1E4B8E !important;
    border-radius: 0 0 10px 10px !important;
    pointer-events: none !important;
    background: none !important;
  }
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link i,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link i,
  .bank-prof.rider-prof .rider-profile-tabs #bankMainNavigation .nav-link i::before,
  .bank-prof.rider-prof .rider-view-nav-scroll #bankMainNavigation .nav-link i::before {
    color: inherit !important;
  }

  /* Soft-nav loader lives on #cardBody so the tab navbar stays uncovered */
  .bank-prof #cardBody.rider-info-section {
    position: relative;
  }
  .banks-profile-nav-loading {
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
  .banks-profile-nav-loading.is-on { display: flex; }
  .banks-profile-nav-loading .spinner-border {
    width: 2.5rem;
    height: 2.5rem;
  }

  /*
   * Generic .rider-tw / .table-responsive use overflow:hidden, which clips wide
   * receipts/payments/cheques tables. Allow scroll so columns/rows stay reachable.
   */
  .bank-prof.rider-prof #bank-payments-card .rider-tw.table-responsive,
  .bank-prof.rider-prof #bank-payments-card .rider-tw,
  .bank-prof.rider-prof #bank-payments-card .table-responsive,
  .bank-prof.rider-prof #bank-payments-card .rl-tbox,
  .bank-prof.rider-prof #bank-receipts-card .rider-tw.table-responsive,
  .bank-prof.rider-prof #bank-receipts-card .rider-tw,
  .bank-prof.rider-prof #bank-receipts-card .table-responsive,
  .bank-prof.rider-prof #bank-receipts-card .rl-tbox,
  .bank-prof.rider-prof #bank-cheques-card .rider-tw.table-responsive,
  .bank-prof.rider-prof #bank-cheques-card .rider-tw,
  .bank-prof.rider-prof #bank-cheques-card .table-responsive,
  .bank-prof.rider-prof #bank-cheques-card .rl-tbox {
    overflow-x: auto !important;
    overflow-y: auto !important;
    max-width: 100% !important;
    -webkit-overflow-scrolling: touch;
  }
  .bank-prof.rider-prof #bank-payments-card .rider-tw .table,
  .bank-prof.rider-prof #bank-payments-card .rl-tbox .table,
  .bank-prof.rider-prof #bank-receipts-card .rider-tw .table,
  .bank-prof.rider-prof #bank-receipts-card .rl-tbox .table,
  .bank-prof.rider-prof #bank-cheques-card .rider-tw .table,
  .bank-prof.rider-prof #bank-cheques-card .rl-tbox .table {
    width: 100% !important;
    min-width: 100% !important;
  }

  /* Match ledger narration wrap on receipts / payments / cheques */
  .bank-prof.rider-prof #bank-payments-card .rl-tbox thead th.desc,
  .bank-prof.rider-prof #bank-payments-card .rl-tbox tbody td.desc,
  .bank-prof.rider-prof #bank-receipts-card .rl-tbox thead th.desc,
  .bank-prof.rider-prof #bank-receipts-card .rl-tbox tbody td.desc,
  .bank-prof.rider-prof #bank-cheques-card .rl-tbox thead th.desc,
  .bank-prof.rider-prof #bank-cheques-card .rl-tbox tbody td.desc {
    white-space: normal !important;
    word-break: break-word;
    overflow-wrap: anywhere;
    text-align: left !important;
    line-height: 1.35;
    min-width: 180px;
    max-width: 320px;
    width: 28%;
  }
</style>
@endpush

@section('content')
{{-- rider-prof enables rider-profile-demo card/info styles; bank-prof is soft-nav host --}}
<div class="module-list loan-module loan-prof bank-prof rider-prof pt-3"
     data-bank-id="{{ $banks->id ?? '' }}">
  @include('flash::message')
  @isset($banks)
  <div class="lp-grid">
    @include('banks.partials.bank_sidebar', ['banks' => $banks])
    <div class="lp-main">
      @include('banks.partials.bank_tabs', ['banks' => $banks])
      <div id="cardBody" class="rider-info-section">
        @yield('page_content')
      </div>
    </div>
  </div>
  @else
    <div class="text-center mt-5">
      <h3>Bank not found</h3>
    </div>
  @endisset
</div>
@endsection

@push('page-scripts')
<script src="{{ asset('js/banks-profile-nav.js') }}?v={{ @filemtime(public_path('js/banks-profile-nav.js')) ?: time() }}"></script>
@endpush
