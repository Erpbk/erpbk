@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Rider Profile')

@section('content')
@include('partials.entity_profile_styles')
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v={{ @filemtime(public_path('css/rider-profile-demo.css')) ?: time() }}">
@include('riders.partials.design_modals')
<style>
  .myform .required:after {
    content: " *";
    color: red;
    font-weight: 200;
  }

  @media print {
    body .content {
      font-size: 18px !important;
    }
  }

  /* Status Cards Styling */
  .status-card {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px solid #dee2e6;
    border-radius: 12px;
    padding: 16px;
    min-width: 180px;
    flex: 1;
    max-width: 220px;
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
  }

  .status-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
  }

  .status-card.active {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border-color: #28a745;
    color: white;
  }

  .absconder-card.active {
    background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
    border-color: #dc3545;
  }

  .flowup-card.active {
    background: linear-gradient(135deg, #007bff 0%, #6f42c1 100%);
    border-color: #007bff;
  }

  .llicense-card.active {
    background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%);
    border-color: #17a2b8;
  }

  .status-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
  }

  .status-card:hover::before {
    left: 100%;
  }

  .status-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    margin-bottom: 12px;
    font-size: 20px;
  }

  .status-card.active .status-icon {
    background: rgba(255, 255, 255, 0.3);
  }

  .status-content {
    margin-bottom: 12px;
  }

  .status-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 4px;
    color: #495057;
  }

  .status-card.active .status-title {
    color: white;
  }

  .status-subtitle {
    font-size: 12px;
    color: #6c757d;
    font-weight: 500;
  }

  .status-card.active .status-subtitle {
    color: rgba(255, 255, 255, 0.9);
  }

  .status-toggle {
    display: flex;
    align-items: center;
  }

  .status-checkbox {
    display: none;
  }

  .toggle-switch {
    position: relative;
    width: 50px;
    height: 24px;
    background: #ccc;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.3s ease;
  }

  .toggle-slider {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    transition: transform 0.3s ease;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
  }

  .status-checkbox:checked+.toggle-switch {
    background: #28a745;
  }

  .status-checkbox:checked+.toggle-switch .toggle-slider {
    transform: translateX(26px);
  }

  .absconder-card .status-checkbox:checked+.toggle-switch {
    background: #dc3545;
  }

  .flowup-card .status-checkbox:checked+.toggle-switch {
    background: #007bff;
  }

  .llicense-card .status-checkbox:checked+.toggle-switch {
    background: #17a2b8;
  }

  .walker-card .status-checkbox:checked+.toggle-switch {
    background: #ff9800;
  }

  .vacation-card.active {
    background: linear-gradient(135deg, #00bcd4 0%, #009688 100%);
    border-color: #009688;
  }

  .vacation-card .status-checkbox:checked+.toggle-switch {
    background: #009688;
  }

  .pro-card.active {
    background: linear-gradient(135deg, #2196f3 0%, #00bcd4 100%);
    border-color: #2196f3;
  }

  .pro-card .status-checkbox:checked+.toggle-switch {
    background: #2196f3;
  }

  .cancel-card.active {
    background: linear-gradient(135deg, #607d8b 0%, #455a64 100%);
    border-color: #607d8b;
  }

  .cancel-card .status-checkbox:checked+.toggle-switch {
    background: #607d8b;
  }

  /* Disabled state: only one option selectable at a time */
  .status-card.disabled {
    opacity: 0.6;
    pointer-events: none;
    cursor: not-allowed;
  }

  .status-card.disabled .toggle-switch {
    cursor: not-allowed;
  }

  /* Loading state */
  .status-card.loading {
    opacity: 0.7;
    pointer-events: none;
  }

  .status-card.loading .toggle-switch {
    animation: pulse 1s infinite;
  }

  @keyframes pulse {
    0% {
      opacity: 1;
    }

    50% {
      opacity: 0.5;
    }

    100% {
      opacity: 1;
    }
  }

  /* Responsive design */
  @media (max-width: 768px) {
    .status-card {
      min-width: 150px;
      max-width: 180px;
      padding: 12px;
      flex: 1;
    }

    .status-title {
      font-size: 14px;
    }

    .status-subtitle {
      font-size: 11px;
    }
  }

  @media (max-width: 576px) {
    .status-card {
      min-width: 140px;
      max-width: 160px;
      padding: 10px;
    }

    .status-title {
      font-size: 13px;
    }

    .status-subtitle {
      font-size: 10px;
    }

    .status-icon {
      width: 35px;
      height: 35px;
      font-size: 18px;
    }
  }

  .rider-tab-count-badge,
  .rider-inventory-count-badge {
    min-width: 1.1rem;
    padding: 0.15rem 0.4rem;
    margin: 0;
    font-size: 0.8rem;
    line-height: 1.2;
    white-space: nowrap;
  }

  .rider-profile-tabs,
  .rider-profile-tabs .card,
  .rider-profile-tabs .card-body,
  .rider-profile-tabs #mainNavigation,
  .rider-profile-tabs #mainNavigation .nav-item,
  .rider-profile-tabs #mainNavigation .nav-link {
    overflow: visible;
  }

  /* Full-width view nav sits above profile + content on all breakpoints */
  .rider-view-nav-wrap {
    position: sticky;
    top: 0;
    z-index: 1000;
    width: 100%;
  }

  .rider-view-nav-card {
    z-index: 1;
    border: 1px solid #e8ecf1;
    border-radius: 0.75rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
    background: #fff;
  }

  .rider-view-nav-inner {
    align-items: center !important;
    justify-content: flex-start !important;
    flex-wrap: nowrap !important;
    gap: 0.2rem;
    width: 100%;
  }

  .rider-view-nav-scroll {
    /* Both axes must be non-visible; otherwise CSS computes overflow-y to auto and shows a scrollbar. */
    overflow: hidden !important;
    flex: 0 1 auto;
    /* grow with tabs only — don't stretch and leave a gap before ⋯ */
    width: auto;
    max-width: calc(100% - 2.35rem);
    min-width: 0;
    /* Keep top-notification badges inside the tab bar. */
    padding-top: 0.85rem;
    margin-top: -0.15rem;
    scrollbar-width: none;
    -ms-overflow-style: none;
  }

  .rider-view-nav-scroll::-webkit-scrollbar {
    display: none;
    width: 0;
    height: 0;
  }

  .rider-view-nav-scroll #mainNavigation {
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

  .rider-view-nav-scroll #mainNavigation .nav-item {
    flex: 0 0 auto;
    min-width: 0;
    max-width: none;
    white-space: nowrap;
    margin: 0 !important;
  }

  .rider-view-nav-scroll #mainNavigation.nav-pills .nav-link,
  .rider-profile-tabs .nav-pills .nav-link {
    margin: 0 !important;
  }

  /*
   * Profile tabs: inactive = plain blue text; hover = soft blue; active = raised chip.
   * Match the Files active chip look only on .active.
   */
  .rider-prof .rider-profile-tabs #mainNavigation .nav-link,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link {
    position: relative !important;
    width: auto !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
    padding: 6px 4px !important;
    height: 31px !important;
    min-height: 31px !important;
    max-height: 31px !important;
    box-sizing: border-box !important;
    font-size: 13.25px !important;
    font-weight: 600 !important;
    line-height: 1.2 !important;
    white-space: nowrap !important;
    overflow: visible !important;
    color: #2563EB !important;
    background: none !important;
    border: 1px solid transparent !important;
    border-radius: 10px !important;
    box-shadow: none !important;
    text-decoration: none !important;
  }

  .rider-prof .rider-profile-tabs #mainNavigation .nav-link::after,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link::after,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link::after {
    content: none !important;
    display: none !important;
  }

  .rider-prof .rider-profile-tabs #mainNavigation .nav-link:hover,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link:hover,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link:hover {
    color: #2563EB !important;
    background: #EFF6FF !important;
    border-color: transparent !important;
    box-shadow: none !important;
  }

  .rider-prof .rider-profile-tabs #mainNavigation .nav-link.active,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link.active,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link.active,
  .rider-prof .rider-profile-tabs #mainNavigation .nav-link.active:hover,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link.active:hover,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link.active:hover {
    color: #2563EB !important;
    font-weight: 700 !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    border: 1px solid #C9DAFB !important;
    border-radius: 10px !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }

  .rider-prof .rider-profile-tabs #mainNavigation .nav-link.active::after,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link.active::after,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link.active::after,
  .rider-prof .rider-profile-tabs #mainNavigation .nav-link.active:hover::after,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link.active:hover::after,
  .rider-prof .rider-profile-tabs .nav-pills .nav-link.active:hover::after {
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

  .rider-prof .rider-profile-tabs #mainNavigation .nav-link i,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link i,
  .rider-prof .rider-profile-tabs #mainNavigation .nav-link i::before,
  .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link i::before {
    color: inherit !important;
  }

  /* Keep icons readable and consistent; overflow JS moves tabs to dropdown when space is tight. */
  .rider-view-nav-scroll #mainNavigation .nav-link i,
  .rider-view-nav-scroll #mainNavigation .nav-link i.ti,
  .rider-view-nav-scroll #mainNavigation .nav-link i.ti-sm,
  .rider-view-nav-scroll #mainNavigation .nav-link i[class*="ti-"] {
    display: inline-flex !important;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 15px;
    height: 15px;
    font-size: 15px !important;
    line-height: 1 !important;
    margin-right: 0 !important;
  }

  .rider-view-nav-scroll #mainNavigation .nav-link .me-1_5,
  .rider-view-nav-scroll #mainNavigation .nav-link .me-1 {
    margin-right: 0 !important;
  }

  .rider-nav-overflow-menu .overflow-nav-item i,
  .rider-nav-overflow-menu .overflow-nav-item i.ti-sm {
    font-size: 1.05rem !important;
    width: 1.15rem;
    line-height: 1;
  }

  /* Inline overflow dots — same row as tabs */
  .rider-view-nav-inner>.rider-nav-overflow-dropdown {
    flex: 0 0 auto;
    align-self: center;
    margin-top: 0.55rem;
    /* align with tab text under badge padding */
  }

  .rider-view-nav-inner>.rider-nav-overflow-dropdown[hidden] {
    display: none !important;
  }

  .rider-view-nav-inner>.rider-nav-overflow-dropdown:not([hidden]) {
    display: inline-flex !important;
  }

  .rider-nav-more-btn {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    padding: 0 !important;
    border-radius: 0.45rem !important;
    border: 1px solid #dbe3ef !important;
    background: #fff !important;
    color: #475569 !important;
    line-height: 1 !important;
    box-shadow: none !important;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
  }

  .rider-nav-more-btn:hover,
  .rider-nav-more-btn:focus,
  .rider-nav-more-btn[aria-expanded="true"] {
    background: #eff4fb !important;
    border-color: #1e4b8e !important;
    color: #1e4b8e !important;
  }

  .rider-nav-more-btn i {
    font-size: 1.15rem;
    line-height: 1;
  }

  .rider-nav-overflow-menu {
    min-width: 220px;
    padding: 0.4rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.6rem;
    z-index: 2000 !important;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14) !important;
  }

  .rider-nav-overflow-menu #overflowItems {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
  }

  .rider-nav-overflow-menu .overflow-nav-item {
    display: flex !important;
    align-items: center;
    gap: 0.55rem;
    padding: 0.55rem 0.75rem !important;
    border-radius: 0.45rem;
    font-size: 0.875rem !important;
    font-weight: 500;
    line-height: 1.3;
    color: #1e293b !important;
    text-decoration: none !important;
    white-space: nowrap;
  }

  .rider-nav-overflow-menu .overflow-nav-item:hover,
  .rider-nav-overflow-menu .overflow-nav-item:focus {
    background: #f1f5f9 !important;
    color: #1e4b8e !important;
  }

  .rider-nav-overflow-menu .overflow-nav-item.active {
    background: #eff4fb !important;
    color: #1e4b8e !important;
    font-weight: 650;
  }

  .rider-nav-overflow-menu .overflow-nav-item i {
    flex-shrink: 0;
    width: 1.15rem;
    font-size: 1.05rem !important;
    text-align: center;
    color: inherit;
    opacity: 1;
  }

  .rider-nav-overflow-menu .overflow-nav-label {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* Mobile + tablet: polished top bar above rider card/form */
  @media (max-width: 1199.98px) {
    .rider-view-layout {
      row-gap: 0.75rem;
    }

    .rider-view-nav-wrap {
      margin-bottom: 0.25rem;
    }

    .rider-view-nav-card {
      border-radius: 0.85rem;
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
      border-color: #e2e8f0;
    }

    .rider-view-nav-card .card-body {
      padding: 0.55rem 0.75rem !important;
      padding-top: 1.25rem !important;
    }

    .rider-profile-tabs #mainNavigation {
      gap: 2px !important;
    }

    .rider-nav-more-btn {
      width: 1.75rem;
      height: 1.75rem;
    }
  }

  @media (min-width: 768px) and (max-width: 1199.98px) {
    .rider-view-nav-card .card-body {
      padding: 0.65rem 1rem !important;
      padding-top: 1.3rem !important;
    }

    .rider-profile-tabs .nav-pills .nav-link,
    .rider-profile-tabs #mainNavigation .nav-link {
      padding: 6px 4px !important;
      height: 31px !important;
      font-size: 13.25px !important;
      line-height: 1.2 !important;
    }

    .rider-profile-tabs #mainNavigation .nav-link i {
      font-size: 15px !important;
      width: 15px;
      height: 15px;
    }
  }

  /* Room for notification badges sitting on top of tabs. */
  .rider-profile-tabs .card-body {
    padding-top: 1.35rem !important;
  }

  .rider-profile-tabs #mainNavigation .nav-link {
    position: relative;
  }

  .rider-profile-tabs #mainNavigation .nav-item:hover,
  .rider-profile-tabs #mainNavigation .nav-item:has(> .nav-link.active) {
    z-index: 8;
  }

  /* Notification-style badges: float on top-right of each tab. */
  .rider-profile-tabs #mainNavigation .nav-link>.rider-tab-badges,
  .rider-profile-tabs #mainNavigation .nav-link>.rider-tab-count-badge,
  .rider-profile-tabs #mainNavigation .nav-link>.rider-inventory-count-badge,
  .rider-profile-tabs #mainNavigation .nav-link>.rider-expired-count-dot,
  .rider-profile-tabs #mainNavigation .nav-link>.rider-expired-docs-bubble {
    position: absolute !important;
    top: -0.55rem !important;
    right: -0.15rem !important;
    left: auto !important;
    bottom: auto !important;
    transform: none !important;
    margin: 0 !important;
    z-index: 6;
    pointer-events: auto;
    flex-shrink: 0;
  }

  .rider-profile-tabs #mainNavigation .nav-link .rider-tab-badges {
    display: inline-flex;
    flex-wrap: nowrap;
    justify-content: flex-end;
    align-items: center;
    gap: 0.15rem;
    overflow: visible;
    white-space: nowrap;
  }

  /* Overflow dropdown: keep badges inline next to the menu label. */
  #overflowItems .rider-tab-badges,
  #overflowItems .rider-tab-count-badge,
  #overflowItems .rider-inventory-count-badge,
  #overflowItems .rider-expired-count-dot,
  #overflowItems .rider-expired-docs-bubble,
  #overflowItems .rider-doc-status-bubble {
    position: static !important;
    transform: none !important;
    top: auto !important;
    right: auto !important;
    left: auto !important;
    bottom: auto !important;
    display: inline-flex;
    vertical-align: middle;
    margin-left: 0.15rem !important;
    box-shadow: none;
  }

  #overflowItems .rider-tab-badges {
    gap: 0.2rem;
    margin-left: 0.35rem !important;
  }

  .nav-link.rider-expired-count-link {
    position: relative;
  }

  .rider-expired-count-dot {
    min-width: 1.15rem;
    height: 1.15rem;
    padding: 0 0.28rem;
    border-radius: 999px;
    background: #e53935;
    color: #fff;
    font-size: 0.65rem;
    font-weight: 700;
    line-height: 1.15rem;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 0 2px #fff;
  }

  .rider-expired-docs-bubble {
    background: #e53935;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    white-space: nowrap;
    padding: 0.2rem 0.45rem;
    border-radius: 0.4rem;
    line-height: 1.2;
    pointer-events: none;
    z-index: 20;
    box-shadow: 0 4px 12px rgba(229, 57, 53, 0.28);
  }

  @media (max-width: 768px) {
    .rider-profile-tabs .card-body {
      padding-top: 1.2rem !important;
    }

    .rider-tab-count-badge,
    .rider-inventory-count-badge {
      font-size: 0.7rem;
      padding: 0.12rem 0.32rem;
      min-width: 1rem;
    }

    .rider-profile-tabs #mainNavigation .nav-link>.rider-tab-badges,
    .rider-profile-tabs #mainNavigation .nav-link>.rider-tab-count-badge,
    .rider-profile-tabs #mainNavigation .nav-link>.rider-inventory-count-badge,
    .rider-profile-tabs #mainNavigation .nav-link>.rider-expired-count-dot,
    .rider-profile-tabs #mainNavigation .nav-link>.rider-expired-docs-bubble {
      top: -0.45rem !important;
      right: -0.1rem !important;
    }
  }

  @media (max-width: 480px) {
    .rider-profile-tabs .card-body {
      padding-top: 1.1rem !important;
    }
  }

  .entity-view-card .rider-view-card-star {
    position: static;
    color: #cbd5e1;
    font-size: 1.2rem;
    opacity: 1;
    cursor: pointer;
    transition: color 0.2s ease;
    z-index: 3;
  }

  .entity-view-card .rider-view-card-star:hover {
    color: #f59e0b;
  }

  .entity-view-card .rider-view-card-star.is-favorited {
    color: #fbbf24;
    opacity: 1;
  }

  .entity-view-card .rider-view-card-days {
    color: #94a3b8;
    font-size: 0.7rem;
    font-weight: 600;
    line-height: 1.2;
  }

  .entity-view-card .user_list_content .is-whatsapp,
  .entity-view-card .user_list_content .is-whatsapp a {
    color: #16a34a;
  }

  .entity-view-card #rider-status-cards {
    margin-top: 0.9rem;
    padding-top: 0.9rem;
    border-top: 1px solid #eef0f3;
    display: flex;
    flex-direction: column;
    gap: 0.95rem;
  }

  /* Confirm / Activate status — same shell as riders list rl-ov / rl-modal */
  #riderTopOptionDateModal.rl-ov,
  #riderActiveStatusModal.rl-ov {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.35);
    z-index: 1090;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    font-family: Inter, system-ui, sans-serif;
  }
  #riderTopOptionDateModal.rl-ov[hidden],
  #riderActiveStatusModal.rl-ov[hidden] {
    display: none !important;
  }
  #riderTopOptionDateModal .rl-modal,
  #riderActiveStatusModal .rl-modal {
    background: #fff;
    border: 1px solid #bfdbfe;
    border-radius: 14px;
    box-shadow: 0 20px 50px rgba(30, 58, 138, 0.25);
    width: min(420px, 100%);
    max-height: calc(100vh - 32px);
    display: flex;
    flex-direction: column;
    color: #1e293b;
    overflow: hidden;
  }
  /* Wave header — same as Labor Information / rider card headers */
  #riderTopOptionDateModal .mh,
  #riderActiveStatusModal .mh {
    --nb-navy: #1E4B8E;
    --nb-blue: #2F5FCF;
    --nb-blue2: #4A84E8;
    position: relative;
    overflow: hidden;
    isolation: isolate;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border: 0;
    border-bottom: 0;
    border-left: 5px solid #F2A900;
    border-radius: 0;
    color: #fff;
    background-color: var(--nb-blue);
    background-image: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%);
    background-repeat: no-repeat;
    background-size: 100% 100%;
  }
  #riderTopOptionDateModal .mh::after,
  #riderActiveStatusModal .mh::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 65%;
    pointer-events: none;
    z-index: 0;
    background:
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 30 C100 5 200 55 300 30 S500 5 600 30 V60 H0Z' fill='rgba(255,255,255,0.16)'/%3E%3C/svg%3E") 0 100%/600px 100% repeat-x,
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 40 C150 20 150 60 300 40 S450 20 600 40 V60 H0Z' fill='rgba(255,255,255,0.13)'/%3E%3C/svg%3E") 0 100%/600px 80% repeat-x;
    animation: efdWave 5s linear infinite;
  }
  #riderTopOptionDateModal .mh > *,
  #riderActiveStatusModal .mh > * {
    position: relative;
    z-index: 1;
  }
  #riderTopOptionDateModal .mh h3,
  #riderActiveStatusModal .mh h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    color: #fff;
  }
  #riderTopOptionDateModal .x,
  #riderActiveStatusModal .x {
    all: unset;
    box-sizing: border-box;
    cursor: pointer;
    width: 30px;
    height: 30px;
    border: 1px solid rgba(255, 255, 255, 0.45);
    border-radius: 8px;
    text-align: center;
    line-height: 28px;
    color: #fff;
    background: rgba(255, 255, 255, 0.12);
  }
  #riderTopOptionDateModal .x:hover,
  #riderActiveStatusModal .x:hover {
    background: rgba(255, 255, 255, 0.22);
  }
  #riderTopOptionDateModal .mb,
  #riderActiveStatusModal .mb {
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  #riderTopOptionDateModal .mf,
  #riderActiveStatusModal .mf {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    padding: 12px 18px;
    border-top: 1px solid #e0ecff;
  }
  #riderTopOptionDateModal .mf .r,
  #riderActiveStatusModal .mf .r {
    display: flex;
    gap: 8px;
    margin-left: auto;
  }
  #riderTopOptionDateModal .sect,
  #riderActiveStatusModal .sect {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #1e3a8a;
    margin-bottom: 6px;
  }
  #riderTopOptionDateModal .rider-status-confirm-copy,
  #riderActiveStatusModal .rider-status-confirm-copy {
    margin: 0;
    font-size: 13px;
    line-height: 1.5;
    color: #475569;
  }
  #riderTopOptionDateModal .rider-status-confirm-date,
  #riderActiveStatusModal .rider-status-confirm-date,
  #riderActiveStatusModal .rider-status-confirm-select {
    display: block;
    width: 100%;
    margin-top: 0;
    height: 38px;
    border-radius: 10px;
    border: 1px solid #93C5FD;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    padding: 0 12px;
    font: 13px Inter, system-ui, sans-serif;
    color: #1e293b;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    outline: none;
    appearance: none;
  }
  #riderActiveStatusModal .rider-status-confirm-select {
    padding-right: 36px;
    background-image:
      linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%),
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%231E4B8E' d='M1.4 0.6L6 5.2 10.6 0.6 12 2 6 8 0 2z'/%3E%3C/svg%3E");
    background-repeat: no-repeat, no-repeat;
    background-position: 0 0, right 14px center;
    background-size: 100% 100%, 12px 8px;
    cursor: pointer;
  }
  #riderTopOptionDateModal .rider-status-confirm-date {
    margin-top: 8px;
  }
  #riderTopOptionDateModal .rider-status-confirm-date:focus,
  #riderActiveStatusModal .rider-status-confirm-date:focus,
  #riderActiveStatusModal .rider-status-confirm-select:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(147, 197, 253, 0.45);
  }
  #riderTopOptionDateModal .rl-ghost,
  #riderTopOptionDateModal .rl-btn,
  #riderActiveStatusModal .rl-ghost,
  #riderActiveStatusModal .rl-btn {
    height: 34px;
    min-width: 88px;
    border-radius: 9px;
    font: 600 12px Inter, system-ui, sans-serif;
    padding: 0 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    appearance: none;
  }
  #riderTopOptionDateModal .rl-ghost,
  #riderActiveStatusModal .rl-ghost {
    border: 1px solid #bfdbfe;
    background: #fff;
    color: #1e3a8a;
  }
  #riderTopOptionDateModal .rl-ghost:hover,
  #riderActiveStatusModal .rl-ghost:hover {
    background: #eef4ff;
    border-color: #93c5fd;
  }
  #riderTopOptionDateModal .rl-btn,
  #riderActiveStatusModal .rl-btn {
    position: relative;
    border: 1px solid #2F5FCF;
    background: linear-gradient(135deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
    color: #fff;
    box-shadow: 0 6px 14px rgba(30, 75, 142, 0.28);
  }
  #riderTopOptionDateModal .rl-btn:hover,
  #riderActiveStatusModal .rl-btn:hover {
    background: linear-gradient(135deg, #1A427C 0%, #274FBA 55%, #3F78DB 100%);
  }

  /* Status group headers — same wave bar as Labor Information card-header */
  .entity-view-card #rider-status-cards .rider-status-group-label,
  .entity-view-card .entity-view-card-section-title.rider-status-wave-head {
    --nb-navy: #1E4B8E;
    --nb-blue: #2F5FCF;
    --nb-blue2: #4A84E8;
    position: relative;
    overflow: hidden;
    isolation: isolate;
    display: block;
    width: 100%;
    margin: 0 0 0.55rem;
    padding: 8px 12px !important;
    border: 0 !important;
    border-radius: 12px 12px 0 0 !important;
    border-left: 5px solid #F2A900 !important;
    color: #fff !important;
    background-color: var(--nb-blue) !important;
    background-image: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%) !important;
    background-repeat: no-repeat !important;
    background-size: 100% 100% !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    letter-spacing: 0.01em !important;
    text-transform: none !important;
    line-height: 1.25;
    box-shadow: 0 4px 12px rgba(30, 75, 142, 0.18);
  }

  .entity-view-card #rider-status-cards .rider-status-group-label::before,
  .entity-view-card .entity-view-card-section-title.rider-status-wave-head::before {
    display: none !important;
    content: none !important;
  }

  .entity-view-card #rider-status-cards .rider-status-group-label::after,
  .entity-view-card .entity-view-card-section-title.rider-status-wave-head::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 65%;
    pointer-events: none;
    z-index: 0;
    background:
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 30 C100 5 200 55 300 30 S500 5 600 30 V60 H0Z' fill='rgba(255,255,255,0.16)'/%3E%3C/svg%3E") 0 100%/600px 100% repeat-x,
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 40 C150 20 150 60 300 40 S450 20 600 40 V60 H0Z' fill='rgba(255,255,255,0.13)'/%3E%3C/svg%3E") 0 100%/600px 80% repeat-x;
    animation: efdWave 5s linear infinite;
  }

  .entity-view-card #rider-status-cards .rider-status-group {
    background: #fff;
    border: 1px solid #e3ebf5;
    border-radius: 12px;
    overflow: hidden;
    margin: 0;
    padding: 0 0 0.45rem;
    box-shadow: 0 2px 8px rgba(16, 24, 40, 0.04);
  }

  .entity-view-card #rider-status-cards .rider-status-group-label {
    margin-bottom: 0.45rem;
    border-radius: 11px 11px 0 0 !important;
  }

  .entity-view-card .entity-view-card-section-title.rider-status-wave-head {
    margin-top: 18px !important;
    margin-bottom: 0.75rem !important;
    border-radius: 12px !important;
  }

  .entity-view-card #rider-status-cards .rider-status-group-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.4rem;
    padding: 0 0.45rem;
  }

  /* Last odd card spans full width (e.g. Travel Ban) */
  .entity-view-card #rider-status-cards .rider-status-group-grid>.status-card:last-child:nth-child(odd) {
    grid-column: 1 / -1;
  }

  .entity-view-card #rider-status-cards .status-card {
    min-width: 0;
    max-width: none;
    width: 100%;
    flex: unset;
    padding: 0;
    background: #fff;
    border: 1px solid #e3ebf5;
    border-left: 4px solid #F2A900;
    border-radius: 0.55rem;
    box-shadow: none;
    color: #1e293b;
    overflow: hidden;
    cursor: pointer;
  }

  .entity-view-card #rider-status-cards .status-card-main {
    display: grid;
    grid-template-columns: auto 1fr auto;
    grid-template-areas:
      "icon spacer toggle"
      "content content content";
    align-items: center;
    column-gap: 0.35rem;
    row-gap: 0.2rem;
    padding: 0.4rem 0.5rem 0.45rem;
  }

  .entity-view-card #rider-status-cards .status-card:hover {
    transform: none;
    background: #f8fafc;
    border-color: #c5d0de;
    border-left-color: #F2A900;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
  }

  .entity-view-card #rider-status-cards .status-card.active {
    background: linear-gradient(135deg, #1e4b8e 0%, #2a5fa8 100%);
    border-color: #1e4b8e;
    border-left-color: #F2A900;
    box-shadow: 0 4px 12px rgba(30, 75, 142, 0.22);
    color: #fff;
  }

  .entity-view-card #rider-status-cards .status-card::before {
    display: none;
  }

  .entity-view-card #rider-status-cards .status-icon {
    grid-area: icon;
    flex: 0 0 1.55rem;
    width: 1.55rem;
    height: 1.55rem;
    font-size: 0.85rem;
    margin-bottom: 0;
    border-radius: 0.4rem;
    background: transparent;
    color: #3b6fd9;
    border: 0;
  }

  .entity-view-card #rider-status-cards .status-card.active .status-icon {
    background: transparent;
    border-color: transparent;
    color: #fff;
  }

  .entity-view-card #rider-status-cards .status-content {
    grid-area: content;
    min-width: 0;
    margin-bottom: 0;
  }

  .entity-view-card #rider-status-cards .status-title {
    font-size: 0.84rem;
    font-weight: 700;
    line-height: 1.25;
    color: #1e293b;
    margin-bottom: 0.1rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .entity-view-card #rider-status-cards .status-subtitle {
    font-size: 0.68rem;
    font-weight: 500;
    color: #94a3b8;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .entity-view-card #rider-status-cards .status-card.active .status-title {
    color: #fff;
  }

  .entity-view-card #rider-status-cards .status-card.active .status-subtitle {
    color: rgba(255, 255, 255, 0.75);
  }

  .entity-view-card #rider-status-cards .status-toggle {
    grid-area: toggle;
    flex: 0 0 auto;
    margin: 0;
    justify-self: end;
  }

  .entity-view-card #rider-status-cards .toggle-switch {
    width: 36px;
    height: 20px;
    background: #d1d9e6;
    border-radius: 999px;
  }

  .entity-view-card #rider-status-cards .toggle-slider {
    top: 2px;
    left: 2px;
    width: 16px;
    height: 16px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.2);
  }

  .entity-view-card #rider-status-cards .status-checkbox:checked+.toggle-switch {
    background: rgba(255, 255, 255, 0.92);
  }

  .entity-view-card #rider-status-cards .status-checkbox:checked+.toggle-switch .toggle-slider {
    background: #1e4b8e;
    transform: translateX(16px);
  }

  .entity-view-card #rider-status-cards .status-card:not(.active) .status-checkbox:checked+.toggle-switch {
    background: #3b6fd9;
  }

  .entity-view-card #rider-status-cards .status-card:not(.active) .status-checkbox:checked+.toggle-switch .toggle-slider {
    background: #fff;
  }

  .entity-view-card #rider-status-cards .status-card.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f1f5f9;
  }

  .entity-view-card #rider-status-cards.is-locked .rider-profile-status-card:not([data-card-id="travel_ban"]) {
    cursor: not-allowed;
  }

  .entity-view-card #rider-status-cards.is-locked .rider-profile-status-card:not([data-card-id="travel_ban"]):not(.active) {
    opacity: 0.72;
    background: #f8fafc;
  }

  .entity-view-card #rider-status-cards.is-locked .rider-profile-status-card:not([data-card-id="travel_ban"]) .status-toggle {
    pointer-events: none;
    opacity: 0.75;
  }

  @media (max-width: 575.98px) {
    .entity-view-card #rider-status-cards .rider-status-group-grid {
      grid-template-columns: 1fr;
    }

    .entity-view-card #rider-status-cards .rider-status-group-grid>.status-card:last-child:nth-child(odd) {
      grid-column: auto;
    }
  }

  /* Nav tab colors live in rider-profile-demo.css (Upload blue chip style). */

  .rider-info-section.card {
    background: transparent;
    border: 0;
    box-shadow: none;
  }

  .rider-info-section .rider-info-group>.card,
  .rider-info-section [data-rfp-entity="rider"]>.card {
    background: #fff;
    border: 1px solid #d8daf0 !important;
    border-top: 3px solid #e3e4f9 !important;
    border-radius: 0.9rem;
    box-shadow: 0 2px 14px rgba(16, 24, 40, 0.06);
    margin-bottom: 1rem;
    overflow: hidden;
  }

  /* Section titles — match shared compact nb-wave-banner */
  .rider-info-section .rider-info-group>.card>.card-header,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-header {
    background: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%) !important;
    border-top: 0 !important;
    border-bottom: 0 !important;
    border-left: 5px solid #F2A900 !important;
    border-radius: 16px 16px 0 0;
    padding: 8px 14px;
    color: #fff;
    font-size: 15px;
    margin: 0;
  }

  .rider-info-section .rider-info-group>.card>.card-header b,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-header b {
    display: block;
    width: 100%;
    margin: 0;
    font-weight: 800;
    font-size: 15px;
    line-height: 1.3;
    letter-spacing: 0;
    text-transform: none;
    color: #fff !important;
  }

  .rider-info-section .rider-info-group>.card>.card-header b::before,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-header b::before {
    content: none;
    display: none;
  }

  .rider-info-section .rider-info-group>.card>.card-body,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-body {
    padding: 0.85rem 1.25rem 1.2rem;
  }

  .rider-info-section .rider-info-fields {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)) !important;
    gap: 14px 16px !important;
    align-items: stretch;
    margin-left: 0;
    margin-right: 0;
  }

  .rider-info-section .rider-info-group .card-body:not(.edit-form)>.row,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-body:not(.edit-form)>.row {
    --rider-info-gap-x: 0.75rem;
    display: flex;
    flex-wrap: wrap;
    align-items: stretch;
    gap: 0.85rem var(--rider-info-gap-x);
    margin-left: 0;
    margin-right: 0;
  }

  .rider-info-section .rider-info-field {
    display: flex;
    flex-direction: column;
    width: auto;
    max-width: none;
    min-width: 0;
    height: 100%;
    margin: 0;
    padding-left: 0 !important;
    padding-right: 0 !important;
    box-sizing: border-box;
  }

  .rider-info-section .rider-info-field .rider-info-field-value {
    flex: 1 1 auto;
  }

  .rider-info-section .rider-info-group .card-body:not(.edit-form)>.row>.form-group,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-body:not(.edit-form)>.row>.form-group {
    flex: 1 1 calc((100% - (3 * var(--rider-info-gap-x))) / 4);
    width: auto;
    max-width: 100%;
    min-width: min(100%, max-content);
    margin: 0;
    padding-left: 0 !important;
    padding-right: 0 !important;
    box-sizing: border-box;
  }

  .rider-info-section .rider-info-field.is-multiline,
  .rider-info-section .rider-info-field.is-full-row {
    grid-column: 1 / -1;
  }

  .rider-info-section .rider-info-group .card-body:not(.edit-form)>.row>.form-group.col-md-12,
  .rider-info-section [data-rfp-entity="rider"]>.card>.card-body:not(.edit-form)>.row>.form-group.col-md-12 {
    flex: 1 1 100%;
    width: 100%;
    max-width: 100%;
    min-width: 100%;
  }

  @media (min-width: 1000px) and (max-width: 1500px) {
    .rider-prof .rider-profile-tabs #mainNavigation .nav-link,
    .rider-prof .rider-view-nav-scroll #mainNavigation .nav-link,
    .rider-prof .rider-profile-tabs .nav-pills .nav-link {
      padding: 6px 4px !important;
      height: 31px !important;
      font-size: 13.25px !important;
      line-height: 1.2 !important;
    }
  }

  @media (max-width: 575.98px) {

    .rider-info-section .rider-info-field,
    .rider-info-section .rider-info-group .card-body:not(.edit-form)>.row>.form-group,
    .rider-info-section [data-rfp-entity="rider"]>.card>.card-body:not(.edit-form)>.row>.form-group {
      flex-basis: 100%;
      width: 100%;
      min-width: 100%;
      max-width: 100%;
    }
  }

  .rider-info-field label,
  .rider-info-section .card-body:not(.edit-form) .form-group label {
    display: block;
    font-size: 0.72rem;
    font-weight: 600 !important;
    color: #6b7280;
    margin-bottom: 0.28rem;
    letter-spacing: 0.01em;
  }

  .rider-info-field-value,
  .rider-info-section .card-body:not(.edit-form) .form-group>p {
    display: flex;
    align-items: center;
    width: 100%;
    min-width: 0;
    max-width: 100%;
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
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-sizing: border-box;
  }

  .rider-info-field.is-multiline .rider-info-field-value,
  .rider-info-field.is-full-row .rider-info-field-value,
  .rider-info-section .card-body:not(.edit-form) .form-group.col-md-12>p {
    width: 100%;
    min-width: 0;
    white-space: normal;
    overflow: visible;
    word-break: break-word;
  }

  .rider-info-field-value .rider-doc-expiry-badge,
  .rider-info-section .card-body:not(.edit-form) .form-group>p .rider-doc-expiry-badge {
    white-space: nowrap;
  }
</style>
@php
$rider = $riders ?? $rider ?? null;
if(isset($riders)){
$result = $riders->toArray();
}
if(isset($result)){
$account = App\Models\ExpenseAccount::where('rider_id', $result['id'])
->whereNotNull('renewal_category_id')
->orderByDesc('id')
->first()
?? App\Models\ExpenseAccount::where('rider_id', $result['id'])->orderByDesc('id')->first();
}
$companySlug = request()->route('company_slug');
$inventoryTabRider = (isset($riders) && $riders instanceof \App\Models\Riders)
? $riders
: ((isset($rider) && $rider instanceof \App\Models\Riders) ? $rider : null);
$riderAssignedItemCount = ($inventoryTabRider && \App\Support\CompanyModuleVisibility::enabled('rider_inventory'))
? $inventoryTabRider->currentlyAssignedItemCount()
: 0;

$riderDocumentFrontend = [];
$riderExistingDocuments = [];
$riderDocumentDefinitions = [];
$riderDocumentFiles = [];
$riderExpiredDocumentCount = 0;
$riderExpiringDocumentCount = 0;
$riderInfoExpiredCount = 0;
$riderInfoExpiringCount = 0;
$riderFilesExpiredCount = 0;
$riderFilesExpiringCount = 0;
$riderVisaExpiredCount = 0;
$riderVisaExpiringCount = 0;
$riderTopViewCategories = collect();
if ($inventoryTabRider instanceof \App\Models\Riders) {
$riderDocumentFrontend = \App\Support\RiderDocumentReplacement::frontendConfig($inventoryTabRider);
$riderExistingDocuments = $riderDocumentFrontend['existing'] ?? [];
$riderDocumentDefinitions = \App\Support\RiderDocumentReplacement::definitions();
$riderDocumentFiles = $riderDocumentFrontend['files'] ?? [];
$riderExpiredDocumentCount = \App\Support\RiderDocumentReplacement::totalExpiredCountForRider($inventoryTabRider);
$riderExpiringDocumentCount = \App\Support\RiderDocumentReplacement::totalExpiringCountForRider($inventoryTabRider, 30);
$riderInfoExpiredCount = \App\Support\RiderDocumentReplacement::expiredCountForRider($inventoryTabRider);
$riderInfoExpiringCount = \App\Support\RiderDocumentReplacement::expiringCountForRider($inventoryTabRider, 30);
$riderFilesExpiredCount = \App\Support\RiderDocumentReplacement::expiredFilesCountForRider($inventoryTabRider);
$riderFilesExpiringCount = \App\Support\RiderDocumentReplacement::expiringFilesCountForRider($inventoryTabRider, 30);
$visaExpiryCounts = \App\Support\EntityExpiry::visaExpenseCounts((int) $inventoryTabRider->id, null, 30);
$riderVisaExpiredCount = $visaExpiryCounts['expired'];
$riderVisaExpiringCount = $visaExpiryCounts['expiring'];
}

@endphp
@php
$printMetaRider = $riders ?? null;
if (!$printMetaRider && isset($result) && is_array($result)) {
$printMetaRider = (object) $result;
}
$printMetaCompany = view()->shared('currentCompany') ?? null;
$printMetaBike = '—';
if ($printMetaRider) {
$printMetaBike = trim((string) ($printMetaRider->bike_number ?? ''));
if ($printMetaBike === '' && is_object($printMetaRider) && method_exists($printMetaRider, 'bikes')) {
$assignedPrintBike = $printMetaRider->bikes()->orderByDesc('id')->first();
$printMetaBike = trim((string) (
optional($assignedPrintBike)->plate
?: (optional($assignedPrintBike)->bike_code ?: '')
));
}
if ($printMetaBike === '') {
$printMetaBike = '—';
}
}
$printMetaNationality = trim((string) ($printMetaRider->nationality_name ?? ''));
if ($printMetaNationality === '' && !empty($printMetaRider->nationality)) {
$printMetaNationality = trim((string) (company_table('countries')->where('id', $printMetaRider->nationality)->value('name') ?? ''));
}
if ($printMetaNationality === '') {
$printMetaNationality = '—';
}
$printMetaProject = trim((string) (optional($printMetaRider->customer ?? null)->name ?? ($result['customer_name'] ?? '')));
if ($printMetaProject === '' && isset($result['customer_id'])) {
$printMetaProject = trim((string) (company_table('customers')->where('id', $result['customer_id'])->value('name') ?? ''));
}
if ($printMetaProject === '') {
$printMetaProject = '—';
}
$printMetaLogo = trim((string) ($companyLogoUrl ?? ''));
if ($printMetaLogo === '' && !empty($printMetaCompany?->logo)) {
$printMetaLogo = \App\Support\PublicStorageDisk::url($printMetaCompany->logo) ?: storage_url($printMetaCompany->logo);
}
$printMetaBrand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
if ($printMetaBrand === '') {
$printMetaBrand = trim((string) ($printMetaCompany->name ?? 'Company'));
$printMetaBrand = explode(' ', $printMetaBrand)[0] ?: 'Company';
}
$riderPrintMeta = [
'company' => [
'name' => trim((string) ($printMetaCompany->name ?? \App\Helpers\Common::getSetting('company_name') ?? config('app.name') ?? 'Company')),
'brand' => $printMetaBrand,
'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
'logo' => $printMetaLogo,
'trn' => trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? $printMetaCompany->ntn_number ?? '')),
'tel' => trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? '')),
'email' => trim((string) (\App\Helpers\Common::getSetting('company_email') ?? '')),
'address' => trim((string) (\App\Helpers\Common::getSetting('company_address') ?? '')),
],
'rider' => [
'name' => trim((string) ($printMetaRider->name ?? '')),
'id' => trim((string) ($printMetaRider->rider_id ?? $printMetaRider->id ?? '')),
'project' => $printMetaProject,
'bike' => $printMetaBike,
'nationality' => $printMetaNationality,
'doj' => !empty($printMetaRider->doj) ? \App\Helpers\General::DateFormat($printMetaRider->doj) : '—',
'phone' => trim((string) ($printMetaRider->personal_contact ?? $printMetaRider->company_contact ?? '—')) ?: '—',
],
'issued' => now()->format('d-M-Y'),
];
@endphp
<script type="application/json" id="rider-print-meta">
  @json($riderPrintMeta)
</script>
<div class="row mb-5 rider-view-layout rider-prof rider-profile-page">
  <div class="col-xl-3 col-md-5 col-lg-5 order-1">
    @isset($result)
    @php
    $profile = company_table('files')
    ->where('type', 'rider')
    ->where('type_id', $result['id'])
    ->where(function ($query) {
    $query->where('name', 'LIKE', '%photo%')
    ->orWhere('name', 'LIKE', '%Photo%')
    ->orWhere('name', 'LIKE', '%picture%')
    ->orWhere('name', 'LIKE', '%Picture%')
    ->orWhere('name', 'LIKE', '%profile%')
    ->orWhere('name', 'LIKE', '%Profile%');
    })
    ->first();
    $image_name = null;
    if (!empty($result['image_name'])) {
    $image_name = storage_url('profile/'.$result['image_name']);
    } elseif (isset($profile)) {
    $image_name = storage_url($profile->type .'/'. $profile->type_id .'/'. $profile->file_name);
    }
    $riderInitials = collect(preg_split('/\s+/', trim((string) ($result['name'] ?? ''))))
    ->filter()
    ->take(2)
    ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
    ->implode('') ?: 'R';
    $riderTopViewCategories = \App\Models\RiderTopCategory::with(['options' => function ($q) {
    $q->where('is_active', 1)->orderBy('display_order')->orderBy('id');
    }])->where('show_in_view_cards', 1)->orderBy('display_order')->orderBy('id')->get()
    ->filter(function ($category) {
    $column = trim((string) ($category->rider_column ?? ''));
    // Dynamic rider_status cards removed; employment cards are fixed below.
    if ($column === 'rider_status' || $column === 'status') {
    return false;
    }
    if (\App\Support\RoleFieldAccess::isAdmin() || ! \App\Services\Permissions\TopBarPermissionSync::isEnforced()) {
    return true;
    }
    return \App\Services\Permissions\TopBarPermissionSync::canAccessCategory('riders', $category);
    })->map(function ($category) {
    $category->setRelation(
    'options',
    \App\Services\Permissions\TopBarOptionPermissionSync::filterOptions('riders', $category->options)
    );
    return $category;
    })->filter(fn ($cat) => $cat->options->isNotEmpty())->values();
    $profileStatusRider = isset($rider) && $rider instanceof \App\Models\Riders
    ? $rider
    : \App\Models\Riders::find($result['id'] ?? 0);
    $visibleProfileCards = $profileStatusRider
    ? \App\Services\Rider\RiderEmploymentStatusService::visibleCardIds($profileStatusRider)
    : [];
    $profileCardsLocked = $profileStatusRider
    ? \App\Services\Rider\RiderEmploymentStatusService::profileCardsLocked($profileStatusRider)
    : false;
    $activeProfileCardId = trim((string) ($result['rider_status_option'] ?? ($profileStatusRider->rider_status_option ?? '')));
    if ($profileCardsLocked && $activeProfileCardId === '' && (int) ($result['status'] ?? ($profileStatusRider->status ?? 0)) === \App\Services\Rider\RiderEmploymentStatusService::STATUS_ACTIVE) {
    $activeProfileCardId = \App\Services\Rider\RiderEmploymentStatusService::CARD_ACTIVE;
    }
    if ($activeProfileCardId === '' && (int) ($result['status'] ?? ($profileStatusRider->status ?? 0)) === \App\Services\Rider\RiderEmploymentStatusService::STATUS_ABSCONDED) {
    $activeProfileCardId = \App\Services\Rider\RiderEmploymentStatusService::CARD_ABSCONDER;
    }
    $travelBanOn = \App\Services\Rider\RiderEmploymentStatusService::isTravelBanOverlay(
    $result['display_status'] ?? ($profileStatusRider->display_status ?? null)
    );
    $profileCardMeta = [
    \App\Services\Rider\RiderEmploymentStatusService::CARD_ACTIVE => ['title' => 'Active', 'subtitle' => 'Activate rider', 'icon' => 'ti ti-user-check'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_CANCEL => ['title' => 'Cancel', 'subtitle' => 'Visa canceled', 'icon' => 'ti ti-ban'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_LEARNER_LICENSE => ['title' => 'Learner License', 'subtitle' => 'Learning license', 'icon' => 'ti ti-certificate'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_ABSCONDER => ['title' => 'Absconder', 'subtitle' => 'Rider absconded', 'icon' => 'ti ti-user-off'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_TRAVEL_BAN => ['title' => 'Travel Ban', 'subtitle' => 'Travel restricted', 'icon' => 'ti ti-plane-off'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_VACATION => ['title' => 'Vacation', 'subtitle' => 'On vacation', 'icon' => 'ti ti-beach'],
    \App\Services\Rider\RiderEmploymentStatusService::CARD_ACCIDENT => ['title' => 'Accident', 'subtitle' => 'Accident hold', 'icon' => 'ti ti-car-crash'],
    ];
    $activeCustomersForStatus = \App\Models\Customers::query()->active()->orderBy('name')->pluck('name', 'id');
    $employmentBadge = \App\Models\Riders::employmentStatusDisplay($result['status'] ?? null);
    $currentStatusBadge = \App\Models\Riders::currentStatusDisplay(
    $profileStatusRider ?? ($result['status'] ?? null),
    $result['display_status'] ?? null
    );
    $statusDaysInfo = \App\Models\Riders::resolveEmploymentStatusDays(isset($rider) ? $rider : ($result ?? null));
    $statusDaysTitle = !empty($statusDaysInfo['changed_at'])
    ? 'Status changed on ' . \Carbon\Carbon::parse($statusDaysInfo['changed_at'])->format('d M Y')
    : 'Days in current status';
    $isFavorited = isset($rider) && auth()->check()
    ? in_array($rider->id, auth()->user()->favorite_rider_ids ?? [], true)
    : false;
    $employmentLabel = $currentStatusBadge['label'] ?? ($employmentBadge['label'] ?? 'Inactive');
    $employmentLower = strtolower($employmentLabel);
    $employmentStatusClass = $employmentLower === 'active' ? '' : ($employmentLower === 'vacation' ? 'is-vacation' : 'is-inactive');
    $cardPhone = $result['personal_contact'] ?? $result['company_contact'] ?? null;
    $cardEmail = $result['email'] ?? null;
    $cardNationality = $rider?->country?->name
    ?? (isset($result['nationality']) ? (company_table('countries')->where('id', $result['nationality'])->first()->name ?? null) : null);
    $cardDob = !empty($result['dob'] ?? null) ? \App\Helpers\General::DateFormat($result['dob']) : null;
    $cardAge = null;
    $dobRaw = trim((string) ($result['dob'] ?? $rider?->dob ?? ''));
    if ($dobRaw !== '' && $dobRaw !== '0000-00-00') {
    try {
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $dobRaw)) {
    $dobDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($dobRaw, 0, 10))->startOfDay();
    } elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $dobRaw)) {
    $dobDate = \Carbon\Carbon::createFromFormat('d-m-Y', $dobRaw)->startOfDay();
    } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $dobRaw)) {
    $dobDate = \Carbon\Carbon::createFromFormat('d/m/Y', $dobRaw)->startOfDay();
    } else {
    $dobDate = \Carbon\Carbon::parse($dobRaw)->startOfDay();
    }
    if ($dobDate->isValid() && ! $dobDate->isFuture()) {
    $years = (int) $dobDate->age;
    $cardAge = $years . ($years === 1 ? ' Year' : ' Years');
    }
    } catch (\Throwable $e) {
    $cardAge = null;
    }
    }
    $cardDoj = !empty($result['doj'] ?? null) ? \App\Helpers\General::DateFormat($result['doj']) : null;
    $cardProject = $rider?->customer?->name ?? null;
    $cardAddress = $result['address']
    ?? $rider?->address
    ?? $rider?->emirate_hub
    ?? $rider?->customer?->address
    ?? null;
    if ($cardAddress === '') {
    $cardAddress = null;
    }
    $cardBalance = !empty($result['account_id'])
    ? (App\Helpers\Accounts::getBalance($result['account_id']) . ' ' . \App\Helpers\Currency::code())
    : ('0.00 ' . \App\Helpers\Currency::code());
    $assignedBike = $rider?->bikes ?? null;
    $cardBike = $assignedBike
    ? (method_exists($assignedBike, 'emiratesPlateLabel')
    ? $assignedBike->emiratesPlateLabel()
    : ($assignedBike->plate ?? null))
    : null;
    if ($cardBike === '') {
    $cardBike = null;
    }
    $whatsappHtml = 'N/A';
    if ($rider?->sim?->number) {
    $phone = preg_replace('/[^0-9]/', '', $rider->sim->number);
    if (strpos($phone, '971') === 0) {
    $whatsappNumber = '+' . $phone;
    $displayNumber = '0' . substr($phone, 3);
    } else {
    $whatsappNumber = '+971' . ltrim($phone, '0');
    $displayNumber = '0' . ltrim($phone, '0');
    }
    $whatsappHtml = '<a href="https://wa.me/' . $whatsappNumber . '" target="_blank">' . e($displayNumber) . '</a>';
    }
    @endphp
    <script>
      var loadFile = function(event) {
        var image = document.getElementById("output");
        var initials = document.getElementById("entity-profile-initials");
        if (image && event.target.files && event.target.files[0]) {
          image.src = URL.createObjectURL(event.target.files[0]);
          image.classList.remove('d-none');
          if (initials) initials.classList.add('d-none');
        }
      };
    </script>
    <x-entity-profile-card
      icon="ti ti-motorbike"
      :photo="$image_name"
      :initials="$riderInitials"
      :is-active="$employmentLower === 'active'"
      :status-label="$employmentLabel"
      :status-class="$employmentStatusClass"
      status-id="rider-hero-status-badge"
      :name="$result['name'] ?? 'not-set'"
      :subtitle="$result['rider_id'] ?? 'not-set'"
      :edit-href="user_can('riders_rider_edit') ? route('riders.edit', ['company_slug' => $companySlug, 'rider' => $result['id']]) : null"
      edit-title="Edit Rider Details"
      section-title="Basic Information">
      <x-slot name="heroStart">
        <i class="ti {{ $isFavorited ? 'ti-star-filled' : 'ti-star' }} rider-view-card-star {{ $isFavorited ? 'is-favorited' : '' }}"
          id="rider-favorite-star"
          data-rider-id="{{ $result['id'] ?? '' }}"
          title="{{ $isFavorited ? 'Remove from favorites' : 'Add to favorites' }}"></i>
      </x-slot>
      <x-slot name="statusExtra">
        <small class="rider-view-card-days" id="rider-status-days" title="{{ $statusDaysTitle }}" @if(($statusDaysInfo['days'] ?? null)===null) style="display:none" @endif>
          @if(($statusDaysInfo['days'] ?? null) !== null)
          {{ (int) $statusDaysInfo['days'] }} {{ (int) $statusDaysInfo['days'] === 1 ? 'day' : 'days' }}
          @endif
        </small>
      </x-slot>
      <x-slot name="photoAction">
        @can('riders_rider_edit')
        <button type="button" class="entity-view-card-camera" id="edit-icon" title="Upload photo" aria-label="Upload photo">
          <i class="ti ti-camera"></i>
        </button>
        @endcan
      </x-slot>
      <x-slot name="afterHero">
        <div id="photo-upload-form" class="mt-2 text-center" style="display: none;">
          <form action="{{ route('rider_picture_upload', ['company_slug' => request()->route('company_slug'), 'id' => $result['id']]) }}" method="POST" enctype="multipart/form-data" id="formajax2">
            @csrf
            <div class="button-wrapper">
              <label for="upload" class="btn btn-sm btn-outline-primary me-2 mb-2" tabindex="0">
                <span class="d-none d-sm-inline">Change Photo</span>
                <i class="ti ti-upload d-sm-none"></i>
                <input type="file" id="upload" name="image_name" class="account-file-input" hidden accept="image/png, image/jpeg" onchange="loadFile(event)" />
              </label>
              <button type="submit" class="btn btn-sm btn-primary mb-2">Upload</button>
            </div>
          </form>
        </div>
      </x-slot>

      <x-entity-profile-info-row icon="ti ti-phone" label="Phone" :value="$cardPhone" value-class="is-phone" />
      <x-entity-profile-info-row icon="ti ti-brand-whatsapp" label="WhatsApp" :value="$whatsappHtml" :html="true" value-class="is-whatsapp" />
      <x-entity-profile-info-row icon="ti ti-mail" label="Email" :value="$cardEmail" />
      <x-entity-profile-info-row icon="ti ti-motorbike" label="Bike Number" :value="$cardBike" />
      <x-entity-profile-info-row icon="ti ti-briefcase" label="Project / Client" :value="$cardProject" />
      <x-entity-profile-info-row icon="ti ti-cash-banknote" label="Balance" :value="$cardBalance" />
      <x-entity-profile-info-row icon="ti ti-flag" label="Nationality" :value="$cardNationality" />
      <x-entity-profile-info-row icon="ti ti-calendar" label="Date of Birth" :value="$cardDob" />
      <x-entity-profile-info-row icon="ti ti-cake" label="Age" :value="$cardAge" />
      <x-entity-profile-info-row icon="ti ti-calendar-due" label="Date of Joining" :value="$cardDoj" />

      <x-slot name="footer">
        <h6 class="entity-view-card-section-title rider-status-wave-head">Rider Status</h6>
        <div id="rider-status-cards" data-rider-id="{{ $result['id'] ?? '' }}" @if($profileCardsLocked) data-profile-cards-locked="1" class="is-locked" @endif>
          @if(count($visibleProfileCards) > 0)
          <div class="rider-status-group">
            <div class="rider-status-group-label">Employment</div>
            <div class="rider-status-group-grid">
              @foreach($visibleProfileCards as $cardId)
              @php
              $meta = $profileCardMeta[$cardId] ?? ['title' => $cardId, 'subtitle' => '', 'icon' => 'ti ti-flag'];
              $isTravelBanCard = $cardId === \App\Services\Rider\RiderEmploymentStatusService::CARD_TRAVEL_BAN;
              $isSelected = $isTravelBanCard ? $travelBanOn : ($activeProfileCardId === $cardId);
              $cardLocked = $profileCardsLocked && ! $isTravelBanCard;
              @endphp
              <div class="status-card rider-profile-status-card {{ $isSelected ? 'active' : '' }}"
                id="rider-status-card-{{ $cardId }}"
                data-card-id="{{ $cardId }}"
                data-rider-id="{{ $result['id'] ?? '' }}">
                <div class="status-card-main">
                  <div class="status-icon">
                    <i class="{{ $meta['icon'] }}"></i>
                  </div>
                  <div class="status-content">
                    <div class="status-title">{{ $meta['title'] }}</div>
                    <div class="status-subtitle" data-default-subtitle="{{ $meta['subtitle'] }}">{{ $isSelected ? 'Assigned' : $meta['subtitle'] }}</div>
                  </div>
                  <div class="status-toggle">
                    <input type="checkbox"
                      class="status-checkbox rider-profile-status-checkbox"
                      id="rider-profile-status-{{ $cardId }}-{{ $result['id'] ?? '' }}"
                      data-card-id="{{ $cardId }}"
                      data-rider-id="{{ $result['id'] ?? '' }}"
                      {{ $isSelected ? 'checked' : '' }}
                      {{ $cardLocked ? 'disabled' : '' }}>
                    <label for="rider-profile-status-{{ $cardId }}-{{ $result['id'] ?? '' }}" class="toggle-switch">
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>
              </div>
              @endforeach
            </div>
          </div>
          @endif

          @foreach($riderTopViewCategories as $category)
          @php $riderTopColumn = trim((string)($category->rider_column ?? '')); @endphp
          <div class="rider-status-group">
            <div class="rider-status-group-label">{{ $category->name }}</div>
            <div class="rider-status-group-grid">
              @foreach($category->options as $option)
              @php
              $isSelected = $riderTopColumn !== ''
              && array_key_exists($riderTopColumn, $result)
              && (string)($result[$riderTopColumn] ?? '') === (string)$option->name;
              @endphp
              <div class="status-card rider-top-option-card {{ $isSelected ? 'active' : '' }}"
                data-rider-id="{{ $result['id'] ?? '' }}"
                data-option-id="{{ $option->id }}"
                data-column="{{ $riderTopColumn }}"
                data-value="{{ $option->name }}"
                data-category="{{ $category->name }}">
                <div class="status-card-main">
                  <div class="status-icon">
                    <i class="ti ti-flag"></i>
                  </div>
                  <div class="status-content">
                    <div class="status-title">{{ $option->name }}</div>
                    <div class="status-subtitle">{{ $isSelected ? 'Assigned' : 'Tap to set' }}</div>
                  </div>
                  <div class="status-toggle">
                    <input type="checkbox"
                      class="status-checkbox rider-top-option-checkbox"
                      id="rider-top-option-{{ $option->id }}-{{ $result['id'] ?? '' }}"
                      data-rider-id="{{ $result['id'] ?? '' }}"
                      data-option-id="{{ $option->id }}"
                      data-column="{{ $riderTopColumn }}"
                      data-value="{{ $option->name }}"
                      {{ $isSelected ? 'checked' : '' }}>
                    <label for="rider-top-option-{{ $option->id }}-{{ $result['id'] ?? '' }}" class="toggle-switch">
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>
              </div>
              @endforeach
            </div>
          </div>
          @endforeach
        </div>

      </x-slot>
    </x-entity-profile-card>

    <div class="rl-ov" id="riderActiveStatusModal" hidden>
      <div class="rl-modal sm" role="dialog" aria-modal="true" aria-labelledby="riderActiveStatusModalLabel" onclick="event.stopPropagation()">
        <div class="mh">
          <h3 id="riderActiveStatusModalLabel">Activate rider</h3>
          <button type="button" class="x" data-close-active-status aria-label="Close">×</button>
        </div>
        <div class="mb">
          <p class="rider-status-confirm-copy">Select job and project to set the rider Active.</p>
          <div>
            <label for="riderActiveDesignation" class="sect">Job <span class="text-danger">*</span></label>
            <select id="riderActiveDesignation" class="rider-status-confirm-select">
              <option value="">Select</option>
              @foreach(\App\Services\Rider\RiderEmploymentStatusService::ACTIVE_DESIGNATIONS as $desig)
              <option value="{{ $desig }}">{{ $desig }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label for="riderActiveCustomerId" class="sect">Project <span class="text-danger">*</span></label>
            <select id="riderActiveCustomerId" class="rider-status-confirm-select">
              <option value="">Select</option>
              @foreach($activeCustomersForStatus as $custId => $custName)
              <option value="{{ $custId }}">{{ $custName }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="mf">
          <span></span>
          <div class="r">
            <button type="button" class="rl-ghost" data-close-active-status>Cancel</button>
            <button type="button" class="rl-btn" id="riderActiveStatusSave">Save</button>
          </div>
        </div>
      </div>
    </div>

    <div class="rl-ov" id="riderTopOptionDateModal" hidden>
      <div class="rl-modal sm" role="dialog" aria-modal="true" aria-labelledby="riderTopOptionDateModalLabel" onclick="event.stopPropagation()">
        <div class="mh">
          <h3 id="riderTopOptionDateModalLabel">Confirm status</h3>
          <button type="button" class="x" data-close aria-label="Close">×</button>
        </div>
        <div class="mb">
          <p class="rider-status-confirm-copy">Choose the effective date for <strong id="riderTopOptionModalStatusName">—</strong>. Dates after today are not allowed.</p>
          <div>
            <label for="riderTopOptionEffectiveDate" class="sect">Effective date <span class="text-danger">*</span></label>
            <input type="date" class="rider-status-confirm-date" id="riderTopOptionEffectiveDate" required autocomplete="off">
          </div>
        </div>
        <div class="mf">
          <span></span>
          <div class="r">
            <button type="button" class="rl-ghost" data-close>Cancel</button>
            <button type="button" class="rl-btn" id="riderTopOptionDateSave">Save</button>
          </div>
        </div>
      </div>
    </div>
    @endisset
  </div>
  {{-- Full-width view tabs: always first (top) on mobile/tablet; desktop keeps them above the content column via order --}}

  <div class="col-xl-9 col-md-7 col-lg-7 order-2 position-relative">
    <div class="col-12 order-0 rider-view-nav-wrap">
      <div class="nav-align-top rider-profile-tabs mb-3 mb-md-4 @if(($riderExpiredDocumentCount ?? 0) > 0) has-expired-docs @endif">
        <div class="card rider-view-nav-card">
          <div class="card-body p-2">
            <div class="d-flex align-items-center flex-nowrap rider-view-nav-inner">
              <div class="rider-view-nav-scroll" style="min-width: 0;">
                <ul class="nav nav-pills flex-nowrap mb-0" id="mainNavigation">
                  <!-- Priority navigation items (always visible when possible) -->
                  <li class="nav-item nav-priority-1">
                    <a class="nav-link rider-expired-count-link @if((Route::is('riders.show') || Route::is('riders.create')) && !Route::is('VisaExpense.*') && !Route::is('LicenseExpense.*') && !Route::is('LegalCase.*') && !Route::is('Installments.*')) active @endif"
                      href="@isset($result['id']){{route('riders.show',$result['id'])}}@else#@endif">
                      <i class="ti ti-user-check ti-sm me-1_5"></i>Information
                      @include('riders._document_status_badges', ['expiredCount' => $riderInfoExpiredCount ?? 0, 'expiringCount' => $riderInfoExpiringCount ?? 0])
                    </a>
                  </li>

                  @isset($result)
                  @can('riders_timeline_view')
                  <li class="nav-item nav-priority-2">
                    <a class="nav-link @if(Route::is('rider.timeline')) active @endif"
                      href="{{route('rider.timeline',$result['id'])}}">
                      <i class="ti ti-timeline ti-sm me-1_5"></i>Timeline
                    </a>
                  </li>
                  <li class="nav-item nav-priority-2">
                    <a class="nav-link @if(Route::is('rider.history')) active @endif"
                      href="{{route('rider.history',$result['id'])}}">
                      <i class="ti ti-history ti-sm me-1_5"></i>History
                    </a>
                  </li>
                  @endcan

                  @if(\App\Support\CompanyModuleVisibility::enabled('rider_inventory'))
                  <li class="nav-item nav-priority-2">
                    <a class="nav-link @if(Route::is('rider.inventory')) active @endif"
                      href="{{ route('rider.inventory', $result['id']) }}">
                      <i class="ti ti-package ti-sm me-1_5"></i>
                      Inventory
                      @if($riderAssignedItemCount > 0)
                      <span class="badge rounded-pill bg-danger rider-inventory-count-badge"
                        title="Rider Inventory {{ $riderAssignedItemCount }}">
                        {{ $riderAssignedItemCount }}
                      </span>
                      @endif
                    </a>
                  </li>
                  @endif

                  @can('riders_documents_view')
                  <li class="nav-item nav-priority-3" @if(($riderExpiredDocumentCount ?? 0)> 0) style="z-index: 5;" @endif>
                    <a class="nav-link rider-expired-count-link @if(Route::is('rider.files')) active @endif"
                      href="{{route('rider.files',$result['id'])}}">
                      <i class="ti ti-file-upload ti-sm me-1_5"></i>Files
                      @include('riders._document_status_badges', ['expiredCount' => $riderFilesExpiredCount ?? 0, 'expiringCount' => $riderFilesExpiringCount ?? 0])
                    </a>
                  </li>
                  @endcan

                  @can('riders_invoices_view')
                  <li class="nav-item nav-priority-4">
                    <a class="nav-link @if(Route::is('rider.invoices')) active @endif"
                      href="{{route('rider.invoices',$result['id'])}}">
                      <i class="ti ti-file-invoice ti-sm me-1_5"></i>Invoices
                    </a>
                  </li>
                  @endcan

                  {{-- Salary / items & prices (route rider.items still active) --}}
                  @canany(['item_view', 'items_item_view', 'riders_rider_view'])
                  <li class="nav-item nav-priority-4">
                    <a class="nav-link @if(Route::is('rider.items')) active @endif"
                      href="{{ route('rider.items', $result['id']) }}">
                      <i class="ti ti-cash-banknote ti-sm me-1_5"></i>Salary
                    </a>
                  </li>
                  @endcanany

                  @if(\App\Support\CompanyModuleVisibility::enabled('visa_expense'))
                  @if(\App\Support\VisaExpenseAccess::visibleInRiderTab())
                  @isset($result)
                  @php
                  // Prefer a dedicated visa expense account (module=visa / renewal category).
                  $visaExpenseAccount = ($account ?? null) && (($account->module ?? 'visa') === 'visa')
                  ? $account
                  : null;
                  $visaExpenseAccount = $visaExpenseAccount
                  ?? company_table('expense_accounts')
                  ->where('rider_id', $result['id'])
                  ->where('module', 'visa')
                  ->orderByDesc('id')
                  ->first()
                  ?? company_table('expense_accounts')
                  ->where('rider_id', $result['id'])
                  ->whereNotNull('renewal_category_id')
                  ->orderByDesc('id')
                  ->first();
                  @endphp
                  @if($visaExpenseAccount)
                  <li class="nav-item nav-priority-5" @if(($riderVisaExpiredCount ?? 0)> 0 || ($riderVisaExpiringCount ?? 0) > 0) style="z-index: 5;" @endif>
                    <a class="nav-link rider-expired-count-link @if(Route::is('VisaExpense.generatentries') || Route::is('VisaExpense.showForRider') || Route::is('Installments.installmentPlan')) active @endif"
                      href="{{ \App\Support\VisaRenewalCategoryService::generatentriesUrl($visaExpenseAccount->id, $visaExpenseAccount->rider_id ?? $result['id']) }}">
                      <i class="ti ti-file-invoice ti-sm me-1_5"></i>Visa Expense
                      @include('riders._document_status_badges', [
                      'expiredCount' => $riderVisaExpiredCount ?? 0,
                      'expiringCount' => $riderVisaExpiringCount ?? 0,
                      ])
                    </a>
                  </li>
                  @endif
                  @endif
                  @endif
                  @endif


                  @can('legal_case_view')
                  @if(\App\Support\CompanyModuleVisibility::enabled('legal_case'))
                  @php
                  $legalCaseAccount = company_table('legal_case_accounts')->where('rider_id', $result['id'])->first();
                  @endphp
                  @if($legalCaseAccount)
                  <li class="nav-item nav-priority-5">
                    <a class="nav-link @if(Route::is('LegalCase.generatentries')) active @endif"
                      href="{{ route('LegalCase.generatentries', $legalCaseAccount->id) }}">
                      <i class="ti ti-scale ti-sm me-1_5"></i>Legal Case
                    </a>
                  </li>
                  @endif
                  @endif
                  @endcan

                  @can('riders_ledger_view')
                  <li class="nav-item nav-priority-7">
                    <a class="nav-link @if(Route::is('rider.ledger')) active @endif"
                      href="{{route('rider.ledger',$result['id'])}}">
                      <i class="ti ti-file ti-sm me-1_5"></i>Ledger
                    </a>
                  </li>
                  @endcan

                  @can('riders_activities_view')
                  <li class="nav-item nav-priority-8">
                    <a class="nav-link @if(Route::is('rider.activities')) active @endif"
                      href="{{route('rider.activities',$result['id'])}}">
                      <i class="ti ti-motorbike ti-sm me-1_5"></i>Activities
                    </a>
                  </li>
                  @endcan

                  @can('email_view')
                  <li class="nav-item nav-priority-9">
                    <a class="nav-link @if(Route::is('rider.emails')) active @endif"
                      href="{{route('rider.emails',$result['id'])}}">
                      <i class="ti ti-mail ti-sm me-1_5"></i>Emails
                    </a>
                  </li>
                  @endcan

                  @endisset
                </ul>
              </div>

              <!-- Dots dropdown: holds tabs that do not fit on one line -->
              <div class="dropdown rider-nav-overflow-dropdown" id="riderNavOverflowDropdown" hidden>
                <button class="btn rider-nav-more-btn"
                  type="button" id="actiondropdown" data-bs-toggle="dropdown" data-bs-display="static"
                  aria-haspopup="true" aria-expanded="false" title="More tabs" aria-label="More tabs">
                  <i class="ti ti-dots"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm rider-nav-overflow-menu" aria-labelledby="actiondropdown" id="dropdownMenu">
                  <div id="overflowItems"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card rider-info-section mb-5" id="cardBody" style="margin-top: 0; position: relative;">
      @yield('page_content')
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Responsive Navigation Handler
    class ResponsiveNavigation {
      constructor() {
        this.mainNav = document.getElementById('mainNavigation');
        this.overflowContainer = document.getElementById('overflowItems');
        this.dropdownButton = document.getElementById('actiondropdown');
        this.dropdownWrap = document.getElementById('riderNavOverflowDropdown');
        this.allNavItems = [];
        this.isUpdating = false;
        this.lastSignature = '';
        this.init();
      }

      init() {
        if (!this.mainNav || !this.overflowContainer || !this.dropdownButton) {
          return;
        }

        // Keep original DOM order, with priority used only for overflow decisions.
        this.allNavItems = Array.from(this.mainNav.querySelectorAll('.nav-item')).map((item, index) => {
          const priorityClass = Array.from(item.classList).find(cls => cls.startsWith('nav-priority-'));
          const priority = priorityClass ? parseInt(priorityClass.split('-')[2], 10) : 999;
          const link = item.querySelector('.nav-link');
          return {
            element: item,
            priority: priority,
            order: index,
            isActive: link ? link.classList.contains('active') : false,
            label: this.extractLabel(link)
          };
        });

        this.handleResize();

        let resizeTimeout;
        const scheduleResize = () => {
          if (this.isUpdating) return;
          clearTimeout(resizeTimeout);
          resizeTimeout = setTimeout(() => this.handleResize(), 100);
        };

        window.addEventListener('resize', scheduleResize);

        // Browser zoom changes visualViewport without always firing window.resize.
        if (window.visualViewport) {
          window.visualViewport.addEventListener('resize', scheduleResize);
        }

        window.addEventListener('load', () => {
          setTimeout(() => this.handleResize(), 200);
        });

        // Observe the outer bar (stable width) — not the scroll wrap that shrinks when ⋯ appears.
        if (typeof ResizeObserver !== 'undefined') {
          const observeTarget = this.mainNav.closest('.rider-view-nav-inner') ||
            this.mainNav.closest('.rider-view-nav-card') ||
            this.mainNav.parentElement;
          if (observeTarget) {
            this.resizeObserver = new ResizeObserver(scheduleResize);
            this.resizeObserver.observe(observeTarget);
          }
        }
      }

      extractLabel(link) {
        if (!link) return '';
        const clone = link.cloneNode(true);
        clone.querySelectorAll(
          'i, .rider-tab-badges, .rider-tab-count-badge, .rider-inventory-count-badge, .rider-expired-count-dot, .rider-expired-docs-bubble, .badge, .rider-doc-status-bubble'
        ).forEach((el) => el.remove());
        return (clone.textContent || '').replace(/\s+/g, ' ').trim();
      }

      handleResize() {
        if (this.isUpdating) return;
        this.isUpdating = true;
        this.resetNavigation();
        requestAnimationFrame(() => {
          requestAnimationFrame(() => {
            try {
              this.redistributeItems();
            } finally {
              this.isUpdating = false;
            }
          });
        });
      }

      resetNavigation() {
        this.overflowContainer.innerHTML = '';
        this.mainNav.innerHTML = '';
        this.allNavItems
          .slice()
          .sort((a, b) => a.order - b.order)
          .forEach(item => {
            const link = item.element.querySelector('.nav-link');
            item.isActive = !!(link && link.classList.contains('active'));
            item.element.hidden = false;
            item.element.style.display = '';
            this.mainNav.appendChild(item.element);
          });

        if (this.dropdownWrap) {
          this.dropdownWrap.hidden = true;
        }
      }

      redistributeItems() {
        const navInner = this.mainNav.closest('.rider-view-nav-inner');
        const scrollWrap = this.mainNav.closest('.rider-view-nav-scroll');
        const measureBox = navInner || scrollWrap || this.mainNav.closest('.card-body');
        if (!measureBox) return;

        const dropdownReserve = 44;
        const safetyMargin = 8;
        // Use the full inner bar width so showing/hiding ⋯ does not change the budget mid-cycle.
        const availableWidth = measureBox.clientWidth;

        const itemWidths = this.allNavItems.map(item => ({
          item,
          width: this.getItemWidth(item.element)
        }));

        const totalWidth = itemWidths.reduce((sum, entry) => sum + entry.width, 0);
        const visibleItems = [];
        const overflowItems = [];

        if (totalWidth <= availableWidth - safetyMargin) {
          itemWidths
            .slice()
            .sort((a, b) => a.item.order - b.item.order)
            .forEach(entry => visibleItems.push(entry.item));
        } else {
          const fitWidth = Math.max(64, availableWidth - dropdownReserve - safetyMargin);
          let usedWidth = 0;

          const ordered = itemWidths
            .slice()
            .sort((a, b) => {
              if (a.item.isActive !== b.item.isActive) {
                return a.item.isActive ? -1 : 1;
              }
              if (a.item.priority !== b.item.priority) {
                return a.item.priority - b.item.priority;
              }
              return a.item.order - b.item.order;
            });

          ordered.forEach(entry => {
            if (usedWidth + entry.width <= fitWidth) {
              usedWidth += entry.width;
              visibleItems.push(entry.item);
            } else {
              overflowItems.push(entry.item);
            }
          });

          if (visibleItems.length === 0 && this.allNavItems.length > 0) {
            visibleItems.push(this.allNavItems[0]);
            overflowItems.length = 0;
            this.allNavItems.slice(1).forEach(item => overflowItems.push(item));
          }

          visibleItems.sort((a, b) => a.order - b.order);
          overflowItems.sort((a, b) => a.order - b.order);
        }

        const signature = visibleItems.map(i => i.order).join(',') + '|' + overflowItems.map(i => i.order).join(',');
        if (signature === this.lastSignature && this.overflowContainer.childNodes.length === overflowItems.length) {
          // Still ensure dropdown visibility matches.
          this.setDropdownVisible(overflowItems.length > 0);
          return;
        }
        this.lastSignature = signature;
        this.updateNavigation(visibleItems, overflowItems);
      }

      getItemWidth(element) {
        const width = element.getBoundingClientRect().width;
        if (width > 0) {
          return Math.ceil(width) + 2;
        }
        const prevDisplay = element.style.display;
        element.style.display = 'flex';
        const fallback = Math.ceil(element.getBoundingClientRect().width) + 2;
        element.style.display = prevDisplay;
        return Math.max(fallback, 48);
      }

      setDropdownVisible(visible) {
        if (!this.dropdownWrap) return;
        this.dropdownWrap.hidden = !visible;
      }

      updateNavigation(visibleItems, overflowItems) {
        this.mainNav.innerHTML = '';
        visibleItems.forEach(item => {
          item.element.hidden = false;
          this.mainNav.appendChild(item.element);
        });

        this.overflowContainer.innerHTML = '';

        if (overflowItems.length > 0) {
          this.setDropdownVisible(true);

          overflowItems.forEach(item => {
            // Keep original tab nodes out of the bar, but retain them for later resets.
            if (item.element.parentNode) {
              item.element.parentNode.removeChild(item.element);
            }
            this.overflowContainer.appendChild(this.createDropdownItem(item));
          });
        } else {
          this.setDropdownVisible(false);
        }
      }

      createDropdownItem(navItem) {
        const link = navItem.element.querySelector('.nav-link');
        const href = link ? link.getAttribute('href') : '#';
        const icon = link ? link.querySelector('i') : null;
        const text = navItem.label || this.extractLabel(link) || 'Tab';
        const isActive = !!(link && link.classList.contains('active'));
        const isActionItem = navItem.element.classList.contains('nav-action-item');

        const dropdownItem = document.createElement('a');
        dropdownItem.className = `dropdown-item overflow-nav-item${isActive ? ' active' : ''}`;
        dropdownItem.href = href || '#';
        dropdownItem.setAttribute('role', 'menuitem');

        if (isActionItem && link) {
          ['data-action', 'data-size', 'data-title'].forEach((attr) => {
            const value = link.getAttribute(attr);
            if (value) dropdownItem.setAttribute(attr, value);
          });
          if (link.classList.contains('show-modal')) {
            dropdownItem.classList.add('show-modal');
          }
        }

        if (icon) {
          const iconClone = icon.cloneNode(true);
          iconClone.classList.remove('me-1_5', 'me-1', 'ti-sm');
          dropdownItem.appendChild(iconClone);
        }

        const label = document.createElement('span');
        label.className = 'overflow-nav-label';
        label.textContent = text;
        dropdownItem.appendChild(label);

        if (link) {
          const badges = link.querySelectorAll(
            '.rider-tab-badges, .rider-tab-count-badge, .rider-inventory-count-badge, .rider-expired-count-dot, .rider-expired-docs-bubble'
          );
          badges.forEach((badge) => {
            dropdownItem.appendChild(badge.cloneNode(true));
          });
        }

        return dropdownItem;
      }
    }

    // Initialize responsive navigation
    const responsiveNav = new ResponsiveNavigation();

    // Force initial calculation after a short delay to ensure all styles are loaded
    setTimeout(() => {
      responsiveNav.handleResize();
    }, 500);

    // Fixed employment profile status cards
    const profileStatusUrlTemplate = "{{ route('riders.setProfileStatusCard', ['id' => '__RID__']) }}";
    let profileStatusRequestInFlight = false;
    let pendingActiveStatusCheckbox = null;
    const riderActiveStatusModalEl = document.getElementById('riderActiveStatusModal');

    function syncProfileStatusCards(primaryCardId, travelBanOn) {
      const container = document.getElementById('rider-status-cards');
      if (!container) return;
      const primary = primaryCardId || null;
      const banOn = !!travelBanOn;
      container.querySelectorAll('.rider-profile-status-card').forEach((card) => {
        const cardId = card.getAttribute('data-card-id');
        const checkbox = card.querySelector('.rider-profile-status-checkbox');
        const subtitle = card.querySelector('.status-subtitle');
        const isActive = cardId === 'travel_ban' ? banOn : (primary && cardId === primary);
        card.classList.toggle('active', !!isActive);
        if (checkbox) checkbox.checked = !!isActive;
        if (subtitle) {
          subtitle.textContent = isActive ? 'Assigned' : (subtitle.dataset.defaultSubtitle || subtitle.textContent);
        }
      });
    }

    function readProfileCardSelection() {
      const container = document.getElementById('rider-status-cards');
      let primary = null;
      let travelBanOn = false;
      if (!container) return { primary: null, travelBanOn: false };
      container.querySelectorAll('.rider-profile-status-checkbox:checked').forEach((cb) => {
        const id = cb.getAttribute('data-card-id');
        if (id === 'travel_ban') travelBanOn = true;
        else if (!primary) primary = id;
      });
      return { primary: primary, travelBanOn: travelBanOn };
    }

    function openActiveStatusModal(checkbox) {
      pendingActiveStatusCheckbox = checkbox;
      if (!riderActiveStatusModalEl) {
        showNotification('Activate dialog is unavailable', 'error');
        if (checkbox) checkbox.checked = false;
        return;
      }
      const desig = document.getElementById('riderActiveDesignation');
      const cust = document.getElementById('riderActiveCustomerId');
      if (desig) desig.value = '';
      if (cust) cust.value = '';
      riderActiveStatusModalEl.hidden = false;
    }

    function closeActiveStatusModal(revertCheckbox) {
      if (riderActiveStatusModalEl) riderActiveStatusModalEl.hidden = true;
      if (revertCheckbox && pendingActiveStatusCheckbox) {
        pendingActiveStatusCheckbox.checked = false;
      }
      pendingActiveStatusCheckbox = null;
    }

    function submitProfileStatusCard(checkbox, on, extra) {
      const riderId = checkbox.getAttribute('data-rider-id');
      const cardId = checkbox.getAttribute('data-card-id');
      const card = checkbox.closest('.status-card');
      if (!riderId || !cardId || !card) {
        showNotification('Rider ID not found', 'error');
        return Promise.resolve(false);
      }
      const subtitle = card.querySelector('.status-subtitle');
      card.classList.add('loading');
      if (subtitle) subtitle.textContent = 'Updating...';

      const body = Object.assign({
        card_id: cardId,
        on: !!on
      }, extra || {});

      return fetch(profileStatusUrlTemplate.replace('__RID__', riderId), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
          },
          body: JSON.stringify(body)
        })
        .then(async (response) => {
          const data = await response.json().catch(() => ({}));
          if (response.ok && data.success) {
            const primaryId = data.primary_card_id != null
              ? data.primary_card_id
              : (data.rider_status_option || null);
            const travelBanOn = typeof data.travel_ban_on === 'boolean'
              ? data.travel_ban_on
              : (String(data.display_status || '').toLowerCase() === 'travel ban');
            syncProfileStatusCards(primaryId, travelBanOn);
            refreshRiderSidebarBadges(Object.assign({
              column: 'display_status',
              value: data.display_status
            }, data));
            if (data.designation) {
              const designationBadge = document.getElementById('rider-designation-badge');
              if (designationBadge) designationBadge.textContent = data.designation;
            }
            showNotification(data.message, 'success');
            return true;
          }
          let msg = data.message || 'Unknown error';
          if (data.errors) {
            const flat = Object.values(data.errors).flat();
            if (flat.length) msg = flat.join(' ');
          }
          showNotification(msg, 'error');
          return false;
        })
        .catch((error) => {
          console.error('Error:', error);
          showNotification('An error occurred while updating status', 'error');
          return false;
        })
        .finally(() => {
          card.classList.remove('loading');
        });
    }

    if (riderActiveStatusModalEl) {
      riderActiveStatusModalEl.addEventListener('click', function(e) {
        if (e.target === riderActiveStatusModalEl || e.target.closest('[data-close-active-status]')) {
          e.preventDefault();
          closeActiveStatusModal(true);
        }
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && riderActiveStatusModalEl && !riderActiveStatusModalEl.hidden) {
          closeActiveStatusModal(true);
        }
      });
      document.getElementById('riderActiveStatusSave')?.addEventListener('click', function() {
        const checkbox = pendingActiveStatusCheckbox;
        if (!checkbox) return;
        const designation = (document.getElementById('riderActiveDesignation') || {}).value || '';
        const customerId = (document.getElementById('riderActiveCustomerId') || {}).value || '';
        if (!designation || !customerId) {
          showNotification('Please select designation and project', 'error');
          return;
        }
        if (profileStatusRequestInFlight) return;
        profileStatusRequestInFlight = true;
        submitProfileStatusCard(checkbox, true, {
          designation: designation,
          customer_id: parseInt(customerId, 10)
        }).then((ok) => {
          if (ok) {
            closeActiveStatusModal(false);
          } else {
            checkbox.checked = false;
          }
        }).finally(() => {
          profileStatusRequestInFlight = false;
        });
      });
    }

    const statusCardsContainerForProfile = document.getElementById('rider-status-cards');
    if (statusCardsContainerForProfile) {
      statusCardsContainerForProfile.addEventListener('click', function(e) {
        const toggleArea = e.target.closest('.status-toggle');
        if (!toggleArea || !statusCardsContainerForProfile.contains(toggleArea)) return;
        const checkbox = toggleArea.querySelector('.rider-profile-status-checkbox');
        if (!checkbox) return;

        e.preventDefault();
        e.stopPropagation();
        const cardId = checkbox.getAttribute('data-card-id');
        const isTravelBan = cardId === 'travel_ban';
        const cardsLocked = statusCardsContainerForProfile.getAttribute('data-profile-cards-locked') === '1';
        if (checkbox.disabled || (cardsLocked && !isTravelBan)) {
          return;
        }
        if (profileStatusRequestInFlight) return;

        const turningOn = !checkbox.checked;

        if (turningOn && cardId === 'active') {
          checkbox.checked = false;
          openActiveStatusModal(checkbox);
          return;
        }

        profileStatusRequestInFlight = true;
        const previousSelection = readProfileCardSelection();
        submitProfileStatusCard(checkbox, turningOn, {}).then((ok) => {
          if (!ok) {
            syncProfileStatusCards(previousSelection.primary, previousSelection.travelBanOn);
          }
        }).finally(() => {
          profileStatusRequestInFlight = false;
        });
      }, true);
    }

    // Rider Top view cards — per-column updates (matches employee profile cards)
    function syncRiderTopOptionCards(column) {
      const container = document.getElementById('rider-status-cards');
      if (!container) return;
      container.querySelectorAll('.rider-top-option-card[data-column="' + column + '"]').forEach((card) => {
        const checkbox = card.querySelector('.rider-top-option-checkbox');
        const subtitle = card.querySelector('.status-subtitle');
        const isActive = !!(checkbox && checkbox.checked);
        card.classList.toggle('active', isActive);
        if (subtitle) {
          subtitle.textContent = isActive ? 'Assigned' : 'Tap to set';
        }
      });
    }

    function refreshRiderSidebarBadges(data) {
      const designationBadge = document.getElementById('rider-designation-badge');
      const statusValueBadge = document.getElementById('rider-status-value-badge');
      const statusDaysEl = document.getElementById('rider-status-days');
      const heroBadge = document.getElementById('rider-hero-status-badge');
      if (designationBadge && data.column === 'designation') {
        designationBadge.textContent = data.value || '—';
      }
      const currentLabel = data.status_label || data.display_status || data.employment_label || 'Inactive';
      if (heroBadge) {
        heroBadge.textContent = currentLabel;
        heroBadge.classList.remove('is-inactive', 'is-vacation');
        const employmentLower = String(currentLabel).toLowerCase();
        if (employmentLower === 'vacation') {
          heroBadge.classList.add('is-vacation');
        } else if (employmentLower !== 'active') {
          heroBadge.classList.add('is-inactive');
        }
      }
      if (statusValueBadge) {
        let text = currentLabel;
        const days = data.employment_status_days;
        if (days !== null && days !== undefined && days !== '') {
          const dayNum = parseInt(days, 10);
          if (!Number.isNaN(dayNum)) {
            text = currentLabel + ' ' + dayNum + (dayNum === 1 ? ' day' : ' days');
          }
        }
        statusValueBadge.textContent = text;
        statusValueBadge.className = 'badge ' + (data.status_badge || data.employment_badge || 'bg-label-danger');
      }
      if (statusDaysEl) {
        const days = data.employment_status_days;
        if (days === null || days === undefined || days === '') {
          statusDaysEl.style.display = 'none';
          statusDaysEl.textContent = '';
        } else {
          const dayNum = parseInt(days, 10);
          statusDaysEl.textContent = dayNum + (dayNum === 1 ? ' day' : ' days');
          statusDaysEl.style.display = '';
          if (data.last_employment_status_change_date) {
            statusDaysEl.title = 'Status changed on ' + data.last_employment_status_change_date;
          } else {
            statusDaysEl.title = 'Days in current status';
          }
        }
      }
    }

    function submitRiderTopOptionRequest(checkbox, requestOptionId, effectiveDate, isClear) {
      const riderId = checkbox.getAttribute('data-rider-id');
      const column = checkbox.getAttribute('data-column');
      const card = checkbox.closest('.status-card');
      if (!riderId || !card || !column) {
        showNotification('Rider ID not found', 'error');
        return Promise.resolve(false);
      }
      const subtitle = card.querySelector('.status-subtitle');
      card.classList.add('loading');
      if (subtitle) subtitle.textContent = 'Updating...';

      const setOptionUrlTemplate = "{{ route('riders.setRiderTopOption', ['id' => '__RID__']) }}";
      const setOptionUrl = setOptionUrlTemplate.replace('__RID__', riderId);
      const body = isClear ? {
        clear_option_id: requestOptionId
      } : {
        option_id: requestOptionId,
        effective_date: effectiveDate
      };

      return fetch(setOptionUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
          },
          body: JSON.stringify(body)
        })
        .then(async (response) => {
          const data = await response.json().catch(() => ({}));
          if (response.ok && data.success) {
            if (isClear) {
              checkbox.checked = false;
            } else {
              statusCardsContainer.querySelectorAll('.rider-top-option-card[data-column="' + column + '"]').forEach((c) => {
                const cb = c.querySelector('.rider-top-option-checkbox');
                if (cb && cb !== checkbox) cb.checked = false;
              });
              checkbox.checked = true;
            }
            syncRiderTopOptionCards(column);
            refreshRiderSidebarBadges(data);
            showNotification(data.message, 'success');
            return true;
          }
          let msg = data.message || 'Unknown error';
          if (data.errors) {
            const flat = Object.values(data.errors).flat();
            if (flat.length) msg = flat.join(' ');
          }
          showNotification(msg, 'error');
          return false;
        })
        .catch((error) => {
          console.error('Error:', error);
          showNotification('An error occurred while updating status', 'error');
          return false;
        })
        .finally(() => {
          card.classList.remove('loading');
        });
    }

    const statusCardsContainer = document.getElementById('rider-status-cards');
    const riderTopOptionDateModalEl = document.getElementById('riderTopOptionDateModal');
    let pendingRiderTopOptionCheckbox = null;
    let riderTopOptionRequestInFlight = false;

    function riderTopOptionTodayYmd() {
      const t = new Date();
      const y = t.getFullYear();
      const m = String(t.getMonth() + 1).padStart(2, '0');
      const d = String(t.getDate()).padStart(2, '0');
      return y + '-' + m + '-' + d;
    }

    function openRiderTopOptionDateModal() {
      if (!riderTopOptionDateModalEl) {
        showNotification('Date dialog is unavailable', 'error');
        pendingRiderTopOptionCheckbox = null;
        return;
      }
      riderTopOptionDateModalEl.hidden = false;
    }

    function closeRiderTopOptionDateModal() {
      if (riderTopOptionDateModalEl) riderTopOptionDateModalEl.hidden = true;
      pendingRiderTopOptionCheckbox = null;
    }

    if (riderTopOptionDateModalEl) {
      riderTopOptionDateModalEl.addEventListener('click', function(e) {
        // Backdrop click, or Cancel / × (data-close)
        if (e.target === riderTopOptionDateModalEl || e.target.closest('[data-close]')) {
          e.preventDefault();
          closeRiderTopOptionDateModal();
        }
      });
      riderTopOptionDateModalEl.querySelectorAll('[data-close]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          closeRiderTopOptionDateModal();
        });
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && riderTopOptionDateModalEl && !riderTopOptionDateModalEl.hidden) {
          closeRiderTopOptionDateModal();
        }
      });
    }

    if (statusCardsContainer) {
      statusCardsContainer.addEventListener('click', function(e) {
        const toggleArea = e.target.closest('.status-toggle');
        if (!toggleArea || !statusCardsContainer.contains(toggleArea)) return;
        const checkbox = toggleArea.querySelector('.rider-top-option-checkbox');
        if (!checkbox) return;

        const optionId = parseInt(checkbox.getAttribute('data-option-id') || '0', 10);
        if (!optionId) return;

        if (checkbox.checked) {
          e.preventDefault();
          e.stopPropagation();
          if (riderTopOptionRequestInFlight) return;
          riderTopOptionRequestInFlight = true;
          submitRiderTopOptionRequest(checkbox, optionId, null, true).then((ok) => {
            if (!ok) {
              checkbox.checked = true;
              syncRiderTopOptionCards(checkbox.getAttribute('data-column'));
            }
          }).finally(() => {
            riderTopOptionRequestInFlight = false;
          });
          return;
        }

        e.preventDefault();
        e.stopPropagation();
        pendingRiderTopOptionCheckbox = checkbox;
        const card = checkbox.closest('.status-card');
        const titleEl = card ? card.querySelector('.status-title') : null;
        const nameEl = document.getElementById('riderTopOptionModalStatusName');
        if (nameEl) nameEl.textContent = (titleEl && titleEl.textContent) ? titleEl.textContent.trim() : 'Status';
        const dateInput = document.getElementById('riderTopOptionEffectiveDate');
        const today = riderTopOptionTodayYmd();
        if (dateInput) {
          dateInput.max = today;
          dateInput.value = today;
        }
        openRiderTopOptionDateModal();
      }, true);

      document.getElementById('riderTopOptionDateSave')?.addEventListener('click', function() {
        const checkbox = pendingRiderTopOptionCheckbox;
        if (!checkbox) return;
        const dateInput = document.getElementById('riderTopOptionEffectiveDate');
        const effectiveDate = dateInput ? dateInput.value : '';
        const today = riderTopOptionTodayYmd();
        if (!effectiveDate) {
          showNotification('Please select an effective date', 'error');
          return;
        }
        if (effectiveDate > today) {
          showNotification('Future dates are not allowed', 'error');
          return;
        }
        const optionId = parseInt(checkbox.getAttribute('data-option-id') || '0', 10);
        submitRiderTopOptionRequest(checkbox, optionId, effectiveDate, false).then((ok) => {
          if (ok) closeRiderTopOptionDateModal();
        });
      });

      statusCardsContainer.addEventListener('change', function(e) {
        const checkbox = e.target;
        if (!checkbox.classList.contains('rider-top-option-checkbox')) return;
        if (checkbox.checked || riderTopOptionRequestInFlight) return;

        const optionId = parseInt(checkbox.getAttribute('data-option-id') || '0', 10);
        if (!optionId) {
          showNotification('Option ID not found', 'error');
          checkbox.checked = true;
          return;
        }

        riderTopOptionRequestInFlight = true;
        submitRiderTopOptionRequest(checkbox, optionId, null, true).then((ok) => {
          if (!ok) {
            checkbox.checked = true;
            syncRiderTopOptionCards(checkbox.getAttribute('data-column'));
          }
        }).finally(() => {
          riderTopOptionRequestInFlight = false;
        });
      });
    }

    // Toggle favorite rider
    const favoriteStar = document.getElementById('rider-favorite-star');
    if (favoriteStar) {
      favoriteStar.addEventListener('click', function() {
        const riderId = this.getAttribute('data-rider-id');
        if (!riderId) {
          showNotification('Rider ID not found', 'error');
          return;
        }

        const isFavorited = this.classList.contains('is-favorited');
        const toggleFavoriteUrlTemplate = "{{ route('riders.toggleFavorite', ['id' => '__RID__']) }}";
        const toggleFavoriteUrl = toggleFavoriteUrlTemplate.replace('__RID__', riderId);

        fetch(toggleFavoriteUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              if (data.favorited) {
                this.classList.add('is-favorited', 'ti-star-filled');
                this.classList.remove('ti-star');
                this.setAttribute('title', 'Remove from favorites');
              } else {
                this.classList.remove('is-favorited', 'ti-star-filled');
                this.classList.add('ti-star');
                this.setAttribute('title', 'Add to favorites');
              }
              showNotification(data.message, 'success');
            } else {
              showNotification(data.message || 'Failed to update favorite', 'error');
            }
          })
          .catch(error => {
            console.error('Favorite toggle error:', error);
            showNotification('An error occurred while updating favorite', 'error');
          });
      });
    }

    function showNotification(message, type) {
      if (typeof toastr === 'undefined') return;
      if (type === 'success') {
        toastr.success(message);
      } else {
        toastr.error(message);
      }
    }

    // Add responsive navigation styles
    const navStyle = document.createElement('style');
    navStyle.textContent = `
      /* Responsive Navigation Styles */
      .nav-align-top {
        width: 100%;
        max-width: 100%;
      }
      
      .nav-align-top .card {
        width: 100%;
        max-width: 100%;
        border-radius: 0.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: visible;
      }
      
      .nav-align-top .card-body {
        padding: 0.75rem 1rem !important;
        overflow: visible;
      }

      .nav-align-top.rider-profile-tabs .card-body {
        padding-top: 1.35rem !important;
      }
      
      #mainNavigation {
        display: flex;
        flex-wrap: nowrap;
        overflow: visible;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 0;
        width: max-content;
        max-width: 100%;
        justify-content: flex-start;
      }
      
      #mainNavigation .nav-item {
        flex: 0 0 auto;
        min-width: 0;
        white-space: nowrap;
        display: flex;
      }
      
      #mainNavigation .nav-link {
        width: auto;
        justify-content: center;
        padding: 0.3rem 0.45rem;
        font-size: 0.78rem;
        border-radius: 0.375rem;
        text-decoration: none;
        display: flex;
        align-items: center;
        position: relative;
        overflow: visible;
        white-space: nowrap;
        transition: color 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
      }
      
      .overflow-nav-item {
        display: flex !important;
        align-items: center;
        gap: 0.55rem;
        color: #1e293b !important;
      }
      
      .overflow-nav-item.active {
        background: #eff4fb !important;
        color: #1e4b8e !important;
      }
      
      .overflow-nav-item i {
        width: 1.15rem;
        height: 1.15rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem !important;
      }
      
      .permanent-action {
        border-top: 1px solid var(--bs-border-color);
        margin-top: 0.25rem;
        padding-top: 0.5rem;
      }
      
      .permanent-action:first-of-type {
        border-top: none;
        margin-top: 0;
        padding-top: 0.25rem;
      }
      
      /* Action items styling */
      .nav-action-item .nav-link {
        background-color: var(--bs-secondary-bg);
        border: 1px solid var(--bs-border-color);
        color: var(--bs-secondary-color);
        transition: all 0.2s ease;
      }
      
      .nav-action-item .nav-link:hover {
        background-color: var(--bs-primary);
        color: white;
        border-color: var(--bs-primary);
        transform: translateY(-1px);
      }
      
      /* Let JavaScript handle responsive behavior dynamically */
      .nav-item {
        display: flex !important; /* Override any CSS hiding */
      }
      
      /* Overflow more button stays inline with tabs (no gap) */
      .rider-view-nav-scroll {
        flex: 0 1 auto !important;
        width: auto !important;
      }

      .rider-nav-overflow-dropdown {
        flex-shrink: 0 !important;
        margin-left: 0.15rem;
      }

      .rider-nav-overflow-dropdown[hidden] {
        display: none !important;
      }

      .rider-nav-overflow-dropdown:not([hidden]) {
        display: inline-flex !important;
        align-items: center;
      }

      .rider-nav-more-btn {
        flex-shrink: 0 !important;
      }

      .rider-nav-overflow-menu {
        max-height: 400px;
        overflow-y: auto;
        margin-top: 0.25rem;
      }
      
      /* Ensure dropdown stays within viewport */
      .dropdown-menu-end {
        right: 0 !important;
        left: auto !important;
      }
      
      /* Loading state for navigation */
      .nav-loading {
        opacity: 0.7;
        pointer-events: none;
      }
      
      /* Better spacing for icons in dropdown */
      .dropdown-item i {
        width: 20px;
        text-align: center;
      }
      
      /* Highlight active items in dropdown */
      .rider-nav-overflow-menu .dropdown-item.active,
      .rider-nav-overflow-menu .overflow-nav-item.active {
        background: #eff4fb !important;
        color: #1e4b8e !important;
      }
      
      /* Make navigation more compact on smaller screens — keep icons readable; overflow JS handles fit. */
      @media (max-width: 768px) {
        .nav-align-top .card-body {
          padding: 0.5rem !important;
        }

        .nav-align-top.rider-profile-tabs .card-body {
          padding-top: 1.2rem !important;
        }
        
        #mainNavigation .nav-link {
          padding: 0.3rem 0.4rem !important;
          font-size: 0.78rem !important;
        }
        
        #mainNavigation .nav-link i,
        #mainNavigation .nav-link i.ti-sm {
          display: inline-flex !important;
          font-size: 1rem !important;
          margin-right: 0 !important;
        }
        
        .nav-action-item .nav-link {
          padding: 0.3rem 0.4rem !important;
          font-size: 0.78rem !important;
        }

        .rider-nav-more-btn {
          width: 1.65rem;
          height: 1.65rem;
        }
      }
      
      /* Extra small screens - only essential items */
      @media (max-width: 480px) {
        .nav-align-top .card-body {
          padding: 0.25rem 0.5rem !important;
        }

        .nav-align-top.rider-profile-tabs .card-body {
          padding-top: 1.1rem !important;
        }
        
        #mainNavigation .nav-link {
          padding: 0.22rem 0.28rem !important;
          font-size: 0.68rem;
        }
        
        #mainNavigation .nav-link i {
          margin-right: 0.08rem !important;
        }
        
        .dropdown-menu {
          min-width: 160px;
          font-size: 0.8rem;
        }
      }
      
      /* Very small screens */
      @media (max-width: 380px) {
        #mainNavigation .nav-link {
          padding: 0.2rem 0.3rem !important;
          font-size: 0.7rem;
        }
        
        #mainNavigation .nav-link i {
          display: none; /* Hide icons on very small screens */
        }

        .rider-nav-more-btn {
          width: 1.55rem;
          height: 1.55rem;
        }
      }
      
      /* Ensure smooth transitions */
      .nav-item {
        transition: all 0.3s ease;
      }
      
      /* Visual separator between nav and action items */
      .nav-action-item:first-of-type {
        margin-left: 0.5rem;
        position: relative;
      }
      
      .nav-action-item:first-of-type::before {
        content: '';
        position: absolute;
        left: -0.25rem;
        top: 50%;
        transform: translateY(-50%);
        width: 1px;
        height: 20px;
        background-color: var(--bs-border-color);
      }
      
      /* Improve dropdown visibility on mobile */
      @media (max-width: 576px) {
        .dropdown-menu {
          right: 0 !important;
          left: auto !important;
          min-width: 200px;
          font-size: 0.875rem;
        }
        
        .dropdown-item {
          padding: 0.5rem 1rem;
        }
        
        .dropdown-header {
          font-size: 0.75rem;
          padding: 0.25rem 1rem;
        }
      }
    `;
    document.head.appendChild(navStyle);
  });
</script>

@include('riders.action-buttons')
@include('riders._document_replacement_script')
<script>
  (function () {
    function fillRiderInfoLast() {
      document.querySelectorAll('.rider-info-section .rider-info-fields').forEach(function (grid) {
        var fields = Array.prototype.slice.call(grid.querySelectorAll(':scope > .rider-info-field'));
        fields.forEach(function (field) { field.style.gridColumn = ''; });
        if (!fields.length) return;
        var cols = getComputedStyle(grid).gridTemplateColumns.split(' ').filter(Boolean).length;
        if (!cols) return;
        var last = fields[fields.length - 1];
        if (last.classList.contains('is-full-row') || last.classList.contains('is-multiline')) return;
        var remainder = fields.filter(function (field) {
          return !field.classList.contains('is-full-row') && !field.classList.contains('is-multiline');
        }).length % cols;
        if (remainder) last.style.gridColumn = 'span ' + (cols - remainder + 1);
      });
    }
    fillRiderInfoLast();
    window.addEventListener('resize', fillRiderInfoLast);
  })();
</script>

@endsection