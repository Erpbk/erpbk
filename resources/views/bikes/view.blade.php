@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title','Bikes')

@push('third_party_stylesheets')
<link href="https://fonts.googleapis.com/css2?family=Rockwell:wght@400;700&display=swap" rel="stylesheet">
<style>
  .bike-plate-wrap {
    display: flex;
    justify-content: center;
    margin: 0.75rem 0 0.35rem;
  }

  .number-plate {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 6px;
    font-family: 'Rockwell', 'Rockwell Condensed', 'Bodoni MT', serif;
    font-weight: bold;
    text-align: center;
    min-width: 160px;
    max-width: 100%;
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
    border: 1px solid #000;
    background: linear-gradient(to bottom, #fff, #f0f0f0);
    color: #000;
    position: relative;
    box-sizing: border-box;
  }

  .plate-arabic-corner,
  .plate-bike-code-corner {
    position: absolute;
    top: 5px;
    font-size: 0.85rem;
    font-weight: 600;
    line-height: 1;
    color: #000;
    max-width: 40%;
    word-break: break-word;
  }

  .plate-arabic-corner { left: 16px; text-align: left; }
  .plate-bike-code-corner { right: 16px; text-align: right; text-transform: uppercase; }

  .number-plate .plate-number {
    font-size: 1.35rem;
    letter-spacing: 1px;
    margin-top: 12px;
    margin-bottom: 4px;
    font-weight: 800;
    line-height: 1.2;
  }

  .number-plate .plate-emirate-english {
    font-size: 0.75rem;
    text-transform: uppercase;
    font-weight: 600;
    line-height: 1;
  }

  .bike-actions-compact {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.4rem;
    align-items: stretch;
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid #eef0f3;
  }

  .bike-actions-compact .btn,
  .bike-actions-compact .btn.btn-sm {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    height: 100%;
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    padding: 0.3rem 0.45rem !important;
    font-size: 0.62rem !important;
    font-weight: 600 !important;
    line-height: 1.15 !important;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    border-radius: 0.35rem !important;
  }

  /* Odd last button spans full row so both columns stay aligned */
  .bike-actions-compact .btn:last-child:nth-child(odd) {
    grid-column: 1 / -1;
  }

  .bike-actions-compact .btn i {
    font-size: 0.72rem !important;
    margin: 0 !important;
    flex: 0 0 auto;
  }

  .bike-info-section.card {
    background: transparent;
    border: 0 !important;
    box-shadow: none !important;
  }

  .bike-info-section > .card,
  .bike-info-section .card.card-action {
    background: #fff !important;
    border: 1px solid #d8daf0 !important;
    border-top: 3px solid #e3e4f9 !important;
    border-radius: 0.9rem;
    box-shadow: 0 2px 14px rgba(16, 24, 40, 0.06);
    overflow: hidden;
  }

  /* Section titles like voucher "PAID TO" banner (same as rider view) */
  .bike-info-section .card-header,
  .bike-info-section .card.card-action > .card-header,
  .bike-info-section .card-action .card-header {
    background: #e3e4f9 !important;
    border-top: 0 !important;
    border-bottom: 1px solid #d8daf0 !important;
    border-radius: 0 !important;
    padding: 0.7rem 1.15rem !important;
    color: var(--company-brand-primary, #4338ca) !important;
    font-size: 0.72rem !important;
    margin: 0 !important;
  }

  .bike-info-section .card-header b,
  .bike-info-section .card-action-title,
  .bike-info-section h5.card-action-title {
    display: block !important;
    width: 100%;
    margin: 0 !important;
    font-weight: 700 !important;
    font-size: 0.72rem !important;
    line-height: 1.3 !important;
    letter-spacing: 0.45px !important;
    text-transform: uppercase !important;
    color: var(--company-brand-primary, #4338ca) !important;
  }

  .bike-info-section .card-header b::before,
  .bike-info-section .card-action-title::before {
    content: none !important;
    display: none !important;
  }

  .bike-info-section .bike-info-fields,
  .bike-info-section .card-body > .row {
    --bike-info-gap-x: 0.75rem;
    display: flex;
    flex-wrap: wrap;
    align-items: stretch;
    gap: 0.85rem var(--bike-info-gap-x);
    margin-left: 0;
    margin-right: 0;
  }

  .bike-info-section .bike-info-field,
  .bike-info-section .card-body > .row > .form-group {
    flex: 1 1 calc((100% - (3 * var(--bike-info-gap-x))) / 4);
    width: auto;
    max-width: 100%;
    min-width: min(100%, max-content);
    margin: 0;
    padding-left: 0 !important;
    padding-right: 0 !important;
    box-sizing: border-box;
  }

  .bike-info-section .bike-info-field.is-full-row,
  .bike-info-section .card-body > .row > .form-group.col-md-12 {
    flex: 1 1 100%;
    width: 100%;
    min-width: 100%;
    max-width: 100%;
  }

  .bike-info-section .form-group label,
  .bike-info-section .bike-info-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 600 !important;
    color: #6b7280;
    margin-bottom: 0.28rem;
  }

  .bike-info-section .form-group > p,
  .bike-info-section .bike-info-field-value {
    display: block;
    width: 100%;
    min-width: max-content;
    max-width: 100%;
    margin: 0;
    padding: 0.5rem 0.75rem;
    background: linear-gradient(90deg, #cfe0f8 0%, #e8eff9 42%, #f8fafc 100%);
    border: 1px solid #d5e2f2;
    border-left: 3px solid #3b6fd9;
    border-radius: 0.55rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-sizing: border-box;
  }

  /* Match rider profile tabs: blue labels, active chip, navy underline. */
  .content-wrapper .bike-profile-tabs .card {
    width: 100% !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    border-radius: 0 !important;
  }

  .bike-view-layout > .order-2 > .bike-profile-tabs {
    width: calc(100% + 19.2px) !important;
    max-width: none !important;
    margin-left: -9.6px !important;
    margin-right: -9.6px !important;
  }

  .bike-profile-tabs .card-body {
    display: flex !important;
    align-items: center !important;
    min-height: 40px !important;
    padding: 4px 0 2px !important;
    max-width: 100% !important;
    overflow: hidden !important;
  }

  .bike-profile-tabs #mainNavigation {
    display: flex !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 2px !important;
    max-width: 100% !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
    padding-bottom: 4px !important;
    scrollbar-width: none !important;
  }

  .bike-profile-tabs #mainNavigation::-webkit-scrollbar {
    display: none !important;
    height: 0 !important;
  }

  .bike-profile-tabs .nav-pills .nav-link {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
    height: 31px !important;
    min-height: 31px !important;
    padding: 6px 4px !important;
    border: 1px solid transparent !important;
    border-radius: 10px !important;
    background: none !important;
    box-shadow: none !important;
    color: #2563EB !important;
    font-size: 13.25px !important;
    font-weight: 600 !important;
    line-height: 1.2 !important;
    white-space: nowrap !important;
    text-decoration: none !important;
  }

  .bike-profile-tabs .nav-pills .nav-link::after {
    content: none !important;
    display: none !important;
  }

  .bike-profile-tabs .nav-pills .nav-link:hover {
    background: #EFF6FF !important;
    color: #2563EB !important;
    border-color: transparent !important;
  }

  .bike-profile-tabs .nav-pills .nav-link.active,
  .bike-profile-tabs .nav-pills .nav-link.active:hover {
    color: #2563EB !important;
    font-weight: 700 !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    border: 1px solid #C9DAFB !important;
    border-radius: 10px !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }

  .bike-profile-tabs .nav-pills .nav-link.active::after,
  .bike-profile-tabs .nav-pills .nav-link.active:hover::after {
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

  .bike-profile-tabs .nav-pills .nav-link i,
  .bike-profile-tabs .nav-pills .nav-link i::before {
    color: inherit !important;
    width: 15px !important;
    height: 15px !important;
    font-size: 15px !important;
    line-height: 1 !important;
    margin-right: 0 !important;
  }

  @keyframes pulse {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
    70% { transform: scale(1.02); box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
  }

  .bike-expiry-badge,
  .entity-view-card .user_list_content .bike-expiry-badge {
    display: inline-block;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #fff;
  }

  .bike-expiry-badge.is-expired {
    background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
    animation: pulse 1s infinite;
  }

  .bike-expiry-badge.is-expiring {
    background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
    animation: pulse 1.5s infinite;
  }

  @media (max-width: 991.98px) {
    .bike-info-section .bike-info-field,
    .bike-info-section .card-body > .row > .form-group {
      flex-basis: calc((100% - var(--bike-info-gap-x)) / 2);
    }
  }

  @media (max-width: 575.98px) {
    .bike-info-section .bike-info-field,
    .bike-info-section .card-body > .row > .form-group {
      flex-basis: 100%;
      width: 100%;
      min-width: 100%;
    }

    .bike-actions-compact {
      grid-template-columns: 1fr;
    }

    .bike-actions-compact .btn:last-child:nth-child(odd) {
      grid-column: auto;
    }
  }
</style>
@endpush

@section('content')
@include('partials.entity_profile_styles')
<style>
  /* Bike sidebar matches the rider profile card */
  .bike-view-layout .entity-view-card {
    background: #fff !important;
    border: 1px solid #C5D0E6 !important;
    border-radius: 12px !important;
    box-shadow: 0 2px 10px rgba(30, 64, 175, 0.08) !important;
    overflow: hidden;
    padding: 0 14px 18px !important;
  }
  .bike-view-layout .entity-view-card > .user-avatar-section,
  .bike-view-layout .entity-view-card > .card-body {
    padding-left: 0 !important;
    padding-right: 0 !important;
    padding-top: 0 !important;
  }
  .bike-view-layout .entity-view-card-hero {
    display: block !important;
    background: #fff !important;
    min-height: 0 !important;
    padding: 0 !important;
    border-bottom: 0 !important;
    position: relative !important;
  }
  .bike-view-layout .entity-view-card-hero::before {
    display: none !important;
  }
  .bike-view-layout .entity-view-card-top {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    gap: 8px;
    margin: 0 0 8px !important;
    padding-top: 8px !important;
    min-height: 40px;
  }
  .bike-view-layout .entity-view-card-top-start {
    display: flex !important;
    align-items: center !important;
    gap: 6px;
    position: relative !important;
  }
  .bike-view-layout .entity-view-card-edit {
    width: 28px !important;
    height: 28px !important;
    border: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    color: #B8C2D3 !important;
    border-radius: 0 !important;
  }
  .bike-view-layout .entity-view-card-edit:hover {
    color: #2563EB !important;
    background: transparent !important;
  }
  .bike-view-layout .entity-view-card-status {
    position: static !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-end !important;
    justify-content: center !important;
    gap: 1px !important;
    line-height: 1.15;
  }
  .bike-view-layout .entity-view-card-active {
    background: #22C55E !important;
    color: #fff !important;
    font-weight: 700 !important;
    font-size: 11px !important;
    border-radius: 20px !important;
    padding: 3px 10px !important;
    box-shadow: none !important;
    border: 0 !important;
  }
  .bike-view-layout .entity-view-card-active.is-inactive {
    background: #94a3b8 !important;
  }
  .bike-view-layout .entity-view-card-active.is-vacation {
    background: #f59e0b !important;
  }
  .bike-view-layout .entity-view-card-id,
  .bike-view-layout .bike-view-card-days {
    display: block !important;
    text-align: right !important;
    color: #8A97AD !important;
    font-size: 10.5px !important;
    margin-top: 2px !important;
    font-weight: 500 !important;
  }
  .bike-view-layout .entity-view-card-photo-wrap {
    width: min(220px, 100%) !important;
    height: auto !important;
    margin: 6px auto 10px !important;
    position: relative !important;
  }
  .bike-view-layout .bike-hero-plate {
    width: 100%;
    height: auto;
    border-radius: 0;
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    box-sizing: border-box;
  }
  .bike-view-layout .bike-hero-plate .bike-plate-wrap {
    margin: 0;
    width: 100%;
  }
  .bike-view-layout .bike-hero-plate .number-plate {
    width: 100%;
    min-width: 0;
    padding: 14px 10px 12px;
  }
  .bike-view-layout .bike-hero-plate .number-plate .plate-number {
    font-size: 1.85rem;
    margin-top: 14px;
  }
  .bike-view-layout .bike-hero-plate .plate-arabic-corner,
  .bike-view-layout .bike-hero-plate .plate-bike-code-corner {
    font-size: 0.95rem;
  }
  .bike-view-layout .bike-hero-plate .number-plate .plate-emirate-english {
    font-size: 0.82rem;
  }
  .bike-view-layout .entity-view-card .user-avatar-section > .card-body,
  .bike-view-layout .entity-view-card .user-avatar-section > .card-body.pt-3 {
    padding-top: 0 !important;
    padding-bottom: 0.35rem !important;
  }
  .bike-view-layout .entity-view-card .user-info {
    text-align: center !important;
    margin-bottom: 0.35rem !important;
  }
  .bike-view-layout .entity-view-card .user-info h6 {
    text-align: center;
    font-weight: 700 !important;
    font-size: 16px !important;
    line-height: 1.3 !important;
    color: #0F1E36 !important;
    margin: 0 !important;
  }
  .bike-view-layout .entity-view-card .user-info .entity-view-card-id {
    text-align: center !important;
    color: #51627F !important;
    font-size: 13px !important;
    margin: 4px 0 0 !important;
    font-weight: 600 !important;
  }
  .bike-view-layout .entity-view-card .user-info .bike-view-card-code {
    text-align: center !important;
    color: #8A97AD !important;
    font-size: 12px !important;
    margin: 4px 0 16px !important;
    font-weight: 500 !important;
  }
  .bike-view-layout .entity-view-card-section-title {
    position: relative !important;
    isolation: isolate;
    overflow: hidden !important;
    display: block !important;
    width: 100% !important;
    background-color: #2F5FCF !important;
    background-image: linear-gradient(90deg, #1E4B8E, #2F5FCF 55%, #4A84E8) !important;
    color: #fff !important;
    border: 0 !important;
    border-left: 4px solid #F2A900 !important;
    border-radius: 8px !important;
    padding: 10px 12px !important;
    font-size: 11.5px !important;
    font-weight: 700 !important;
    letter-spacing: 0.06em !important;
    margin: 0 0 12px !important;
    text-transform: uppercase !important;
  }
  .bike-view-layout .entity-view-card-section-title::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 70%;
    pointer-events: none;
    z-index: -1;
    background:
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 30 C100 5 200 55 300 30 S500 5 600 30 V60 H0Z' fill='rgba(255,255,255,0.16)'/%3E%3C/svg%3E") 0 100%/600px 100% repeat-x,
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 40 C150 20 150 60 300 40 S450 20 600 40 V60 H0Z' fill='rgba(255,255,255,0.13)'/%3E%3C/svg%3E") 0 100%/600px 80% repeat-x;
    animation: efdWave 5s linear infinite;
  }
  .bike-view-layout .entity-view-card .user_list {
    display: flex !important;
    gap: 10px !important;
    align-items: flex-end !important;
    margin-bottom: 9px !important;
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
  }
  .bike-view-layout .entity-view-card .user_list .icons {
    width: 28px !important;
    height: 28px !important;
    flex: 0 0 28px !important;
    margin-top: 0 !important;
    margin-bottom: 3px !important;
    border-radius: 50% !important;
    background: #F1F4F9 !important;
    color: #7C8AA3 !important;
  }
  .bike-view-layout .entity-view-card .user_list .icons i {
    font-size: 14px !important;
  }
  .bike-view-layout .entity-view-card .user_list_content span {
    display: block !important;
    font-size: 11px !important;
    color: #51627F !important;
    font-weight: 600 !important;
    margin-bottom: 2px !important;
  }
  .bike-view-layout .entity-view-card .user_list_content b {
    background: #fff !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 7px !important;
    padding: 6px 10px !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    word-break: break-word !important;
    color: #0F1E36 !important;
  }
  .bike-view-layout .bike-actions-compact {
    margin-top: 4px !important;
  }
  .bike-info-section .card.card-action,
  .bike-info-section > .card {
    border: 1px solid #d8daf0 !important;
    border-top: 3px solid #e3e4f9 !important;
  }
  .bike-info-section .card-header {
    background: #e3e4f9 !important;
  }
  .bike-actions-compact {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    gap: 0.4rem !important;
  }
  .bike-actions-compact .btn {
    width: 100% !important;
    padding: 0.3rem 0.45rem !important;
    font-size: 0.62rem !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
  }

  .bike-info-section .bike-category-header,
  .bike-info-section .card-header.bike-category-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: nowrap !important;
    gap: 0.5rem !important;
    background: #e3e4f9 !important;
    border-bottom: 1px solid #d8daf0 !important;
    padding: 0.45rem 0.85rem !important;
    min-height: 2.1rem;
  }

  .bike-info-section .bike-category-header b {
    margin: 0 !important;
    flex: 1 1 auto;
    min-width: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .bike-category-header-actions {
    display: inline-flex;
    align-items: center;
    flex: 0 0 auto;
    margin-left: auto;
  }

  .bike-header-btn,
  .bike-info-section .bike-header-btn.btn,
  .bike-info-section .bike-header-btn.btn-sm {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.2rem;
    padding: 0.15rem 0.4rem !important;
    font-size: 0.62rem !important;
    font-weight: 600 !important;
    line-height: 1.15 !important;
    border-radius: 0.3rem !important;
    min-height: 0 !important;
    white-space: nowrap;
  }

  .bike-header-btn i {
    font-size: 0.7rem !important;
    margin: 0 !important;
  }

  .bike-header-muted {
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.92);
    white-space: nowrap;
  }

  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .card {
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
  }

  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .card-body {
    padding: 4px 0 2px !important;
  }

  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .nav-pills .nav-link {
    color: #2563EB !important;
    background: none !important;
    border: 1px solid transparent !important;
    border-radius: 10px !important;
    font-weight: 600 !important;
  }

  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .nav-pills .nav-link:hover {
    color: #2563EB !important;
    background: #EFF6FF !important;
  }

  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .nav-pills .nav-link.active,
  .bike-view-layout .bike-profile-tabs.entity-profile-tabs .nav-pills .nav-link.active:hover {
    color: #2563EB !important;
    font-weight: 700 !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    border: 1px solid #C9DAFB !important;
    border-radius: 10px !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }

  /* core.css locks #cardBody to a fixed height; bike tabs should size to their content. */
  .bike-view-layout #cardBody.bike-info-section {
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    overflow: visible !important;
    background: transparent !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    padding: 0 !important;
  }

  .bike-view-layout #cardBody > .card,
  .bike-view-layout #cardBody .card-action > .card,
  .bike-view-layout #cardBody .bike-info-group > .card {
    border: 1px solid #C5D0E6 !important;
    border-radius: 12px !important;
    box-shadow: none !important;
    overflow: hidden !important;
    background: #fff !important;
    margin-bottom: 0 !important;
  }

  .bike-view-layout #cardBody .card > .card-body.table-responsive,
  .bike-view-layout #cardBody .card > .table-responsive,
  .bike-view-layout #cardBody .table-responsive {
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }

  .bike-view-layout #cardBody table,
  .bike-view-layout #cardBody table thead,
  .bike-view-layout #cardBody table thead th,
  .bike-view-layout #cardBody table thead th:first-child,
  .bike-view-layout #cardBody table thead th:last-child {
    border-radius: 0 !important;
  }

  .bike-view-layout #cardBody .card > .card-header,
  .bike-view-layout #cardBody .bike-category-header {
    position: relative !important;
    isolation: isolate;
    overflow: hidden !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
    background-color: #2F5FCF !important;
    background-image: linear-gradient(90deg, #1E4B8E, #2F5FCF 55%, #4A84E8) !important;
    color: #fff !important;
    border: 0 !important;
    border-left: 4px solid #F2A900 !important;
    border-radius: 8px 8px 0 0 !important;
    padding: 10px 12px !important;
    margin: 0 !important;
    min-height: 42px;
  }

  .bike-view-layout #cardBody .card > .card-header::after,
  .bike-view-layout #cardBody .bike-category-header::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 70%;
    pointer-events: none;
    z-index: 0;
    background:
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 30 C100 5 200 55 300 30 S500 5 600 30 V60 H0Z' fill='rgba(255,255,255,0.16)'/%3E%3C/svg%3E") 0 100%/600px 100% repeat-x,
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 60' preserveAspectRatio='none'%3E%3Cpath d='M0 40 C150 20 150 60 300 40 S450 20 600 40 V60 H0Z' fill='rgba(255,255,255,0.13)'/%3E%3C/svg%3E") 0 100%/600px 80% repeat-x;
    animation: efdWave 5s linear infinite;
  }

  .bike-view-layout #cardBody .card > .card-header > *,
  .bike-view-layout #cardBody .bike-category-header > * {
    position: relative;
    z-index: 1;
  }

  .bike-view-layout #cardBody .card > .card-header,
  .bike-view-layout #cardBody .card > .card-header h5,
  .bike-view-layout #cardBody .card > .card-header b,
  .bike-view-layout #cardBody .card > .card-header i,
  .bike-view-layout #cardBody .bike-category-header b {
    color: #fff !important;
  }

  .bike-view-layout #cardBody .card > .card-header .bike-header-btn,
  .bike-view-layout #cardBody .card > .card-header .bike-header-btn i,
  .bike-view-layout #cardBody .card > .card-header .btn,
  .bike-view-layout #cardBody .card > .card-header .btn i,
  .bike-view-layout #cardBody .bike-category-header .bike-header-btn,
  .bike-view-layout #cardBody .bike-category-header .bike-header-btn i {
    color: #2563EB !important;
  }

  .bike-view-layout #cardBody .card > .card-header h5,
  .bike-view-layout #cardBody .bike-category-header b {
    margin: 0 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    letter-spacing: 0.04em !important;
    text-transform: uppercase !important;
  }

  .bike-view-layout #cardBody .bike-info-group > .card {
    border-top: 0 !important;
  }

  .bike-view-layout #cardBody .bike-files-pending {
    margin-left: 8px;
    color: rgba(255, 255, 255, 0.86) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    text-transform: none !important;
    letter-spacing: 0 !important;
  }

  .bike-view-layout #cardBody .bike-info-group > .card > .card-header b {
    font-size: 15px !important;
    font-weight: 800 !important;
    letter-spacing: 0 !important;
    text-transform: none !important;
  }

  .bike-view-layout #cardBody .bike-info-fields {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)) !important;
    gap: 14px 16px !important;
  }

  .bike-view-layout #cardBody .bike-info-fields > .bike-info-field,
  .bike-view-layout #cardBody .bike-info-fields > .form-group {
    width: auto !important;
    max-width: none !important;
    min-width: 0 !important;
    flex: none !important;
  }
</style>
@php
  $companySlug = request()->route('company_slug');
  $emirateCode = strtolower(trim($bikes->emirates ?? ''));
  $plateNumber = $bikes->plate ?? '00000';
  $bikeCode = $bikes->bike_code ?? 'N/A';
  $emiratesData = [
    'dxb' => ['arabic' => 'دبي', 'english' => 'DUBAI'],
    'auh' => ['arabic' => 'أبوظبي', 'english' => 'ABU DHABI'],
    'shj' => ['arabic' => 'الشارقة', 'english' => 'SHARJAH'],
    'rak' => ['arabic' => 'رأس الخــيمة', 'english' => 'RAS AL KHAIMAH'],
    'fuj' => ['arabic' => 'الفجيرة', 'english' => 'FUJAIRAH'],
    'ajm' => ['arabic' => 'عجمان', 'english' => 'AJMAN'],
    'uaq' => ['arabic' => 'أم القيوين', 'english' => 'UMM AL QUWAIN'],
    '-' => ['arabic' => 'غير محدد', 'english' => 'UNSPECIFIED'],
  ];
  $currentEmirate = $emiratesData[$emirateCode] ?? $emiratesData['-'];
  $roadStatus = $bikes->road_status ?? ['label' => 'Unknown', 'class' => 'road-offroad', 'days' => null, 'title' => ''];
  $roadLabel = (string) ($roadStatus['label'] ?? 'Unknown');
  $roadLower = strtolower($roadLabel);
  $isOnRoad = str_contains($roadLower, 'on road') || $roadLower === 'active';
  $statusClass = $isOnRoad ? '' : (str_contains($roadLower, 'vacation') ? 'is-vacation' : 'is-inactive');

  $rider = $bikes->rider;
  $company = $bikes->rentalCompany;
  $assigneeName = $rider->name ?? $company->name ?? 'Not Assigned';
  if ($rider) {
    $riderCode = trim((string) ($rider->rider_id ?? ''));
    $riderPhoto = '';
    $imgName = trim((string) ($rider->image_name ?? ''));
    if ($imgName !== '' && ! in_array(strtolower($imgName), ['default.png', 'default.jpg'], true)) {
      $riderPhoto = (string) (storage_url('profile/' . $imgName) ?: '');
    }
    $riderInitials = collect(preg_split('/\s+/', trim((string) $assigneeName)))
      ->filter()
      ->take(2)
      ->map(static fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
      ->implode('');
    $riderInitials = $riderInitials !== '' ? $riderInitials : 'R';
    $assigneeHtml = '<a href="' . e(route('riders.show', $rider->id)) . '"'
      . ' class="emp-name-link"'
      . ' target="_blank" rel="noopener noreferrer"'
      . ' data-hv-id="' . e($riderCode) . '"'
      . ' data-hv-name="' . e($assigneeName) . '"'
      . ' data-hv-photo="' . e($riderPhoto) . '"'
      . ' data-hv-initials="' . e($riderInitials) . '">'
      . e($assigneeName) . '</a>';
  } elseif ($company) {
    $assigneeRoute = ($company->customer_type ?? '') === 'garage'
      ? route('garage_customer.bikes', $company->id)
      : route('bikeRentCompanies.bikes', $company->id);
    $assigneeHtml = '<a href="' . e($assigneeRoute) . '">' . e($assigneeName) . '</a>';
  } else {
    $assigneeHtml = e($assigneeName);
  }

  $branchValue = $bikes->branch
    ? trim($bikes->branch->name . ' ( ' . $bikes->branch->code . ' )')
    : null;
  $leasingValue = $bikes->leasingCompany->name ?? null;

  $expiryRaw = $bikes->expiry_date ?? null;
  $expiryDate = $expiryRaw ? \Carbon\Carbon::parse($expiryRaw)->format('d M Y') : null;
  $isExpired = false;
  $isExpiring = false;
  if ($expiryRaw) {
    $expiry = \Carbon\Carbon::parse($expiryRaw)->startOfDay();
    $now = \Carbon\Carbon::now()->startOfDay();
    if ($expiry->lt($now)) {
      $isExpired = true;
    } elseif ($expiry->diffInDays($now) <= 30) {
      $isExpiring = true;
    }
  }
  if ($expiryDate && $isExpired) {
    $expiryHtml = '<span class="bike-expiry-badge is-expired">' . e($expiryDate) . '</span>';
  } elseif ($expiryDate && $isExpiring) {
    $expiryHtml = '<span class="bike-expiry-badge is-expiring">' . e($expiryDate) . ' (SOON!)</span>';
  } else {
    $expiryHtml = e($expiryDate ?: 'N/A');
  }

  $bikeWarehouse = (string) ($bikes->warehouse ?? '');
  $warehousesHideLeasingReturnBtn = ['Active', 'Absconded', 'Theft', 'Total Loss'];
  $leasedReturnCompleted = \Illuminate\Support\Facades\Schema::hasColumn('bikes', 'leased_return_date')
    && !empty($bikes->leased_return_date);
  $showLeasingReturnToCompany = !empty($bikes->company)
    && \Illuminate\Support\Facades\Schema::hasColumn('bikes', 'leased_return_by')
    && !in_array($bikeWarehouse, $warehousesHideLeasingReturnBtn, true)
    && !$leasedReturnCompleted;
  $hideAssignForWarehouse = ['Total Loss'];
  $showAssignRiderBlock = !in_array($bikeWarehouse, $hideAssignForWarehouse, true);
  $showChangeProject = !empty($bikes->rider_id)
    && strtolower($bikeWarehouse) === 'active'
    && !$leasedReturnCompleted;

  $leasingReturnHtml = null;
  if (\Illuminate\Support\Facades\Schema::hasColumn('bikes', 'leased_return_by')) {
    $lrDisplay = $bikes->leasedReturnDisplay();
    $lrByFmt = $bikes->leased_return_by ? \Carbon\Carbon::parse($bikes->leased_return_by)->format('d M Y') : null;
    $lrDoneFmt = $bikes->leased_return_date ? \Carbon\Carbon::parse($bikes->leased_return_date)->format('d M Y') : null;
    $parts = ['<span class="badge ' . e($lrDisplay['badge']) . '">' . e($lrDisplay['label']) . '</span>'];
    if (\Illuminate\Support\Facades\Schema::hasColumn('bikes', 'leased_return_company_id') && $bikes->leased_return_company_id && $bikes->leasedReturnCompany) {
      $parts[] = '<div>Return to: ' . e($bikes->leasedReturnCompany->name) . '</div>';
    }
    if ($lrByFmt) {
      $parts[] = '<div>Return by: ' . e($lrByFmt) . '</div>';
    }
    if ($lrDoneFmt) {
      $parts[] = '<div>Returned: ' . e($lrDoneFmt) . '</div>';
    }
    if (!$lrByFmt && !$lrDoneFmt) {
      $parts[] = '<span class="text-muted">No dates recorded</span>';
    }
    $leasingReturnHtml = implode('', $parts);
  }
@endphp

<div class="row mb-5 bike-view-layout">
  <div class="col-xl-3 col-md-5 col-lg-5 order-1">
    <x-entity-profile-card
      icon="ti ti-motorbike"
      :is-active="$isOnRoad"
      :status-label="$roadLabel"
      :status-class="$statusClass"
      :name="$plateNumber"
      :subtitle="$bikes->model_type ?? 'Vehicle'"
      :edit-href="user_can('bikes_bike_edit') ? route('bikes.edit', $bikes->id) : null"
      edit-title="Edit Vehicle Details"
      section-title="Basic Information">
      <x-slot name="statusExtra">
        @if(($roadStatus['days'] ?? null) !== null)
          <small class="bike-view-card-days" title="Days since status change">
            {{ (int) $roadStatus['days'] }} {{ (int) $roadStatus['days'] === 1 ? 'day' : 'days' }}
          </small>
        @endif
      </x-slot>

      <x-slot name="heroVisual">
        <div class="bike-hero-plate">
          <div class="bike-plate-wrap">
            <div class="number-plate">
              @if($currentEmirate)
                <div class="plate-arabic-corner">{{ $currentEmirate['arabic'] }}</div>
              @endif
              @if($bikeCode !== 'N/A')
                <div class="plate-bike-code-corner">{{ $bikeCode }}</div>
              @endif
              <div class="plate-number">{{ $plateNumber }}</div>
              @if($currentEmirate)
                <div class="plate-emirate-english">{{ $currentEmirate['english'] }}</div>
              @endif
            </div>
          </div>
        </div>
      </x-slot>

      <x-slot name="meta">
        @if($bikeCode !== 'N/A' && $bikeCode !== '')
          <div class="bike-view-card-code">{{ $bikeCode }}</div>
        @endif
      </x-slot>

      <x-entity-profile-info-row icon="ti ti-building" label="Branch" :value="$branchValue" />
      <x-entity-profile-info-row icon="ti ti-user" label="Driver / Customer" :value="$assigneeHtml" :html="true" />
      <x-entity-profile-info-row icon="ti ti-building-community" label="Leasing Company" :value="$leasingValue" />
      <x-entity-profile-info-row icon="ti ti-calendar-stats" label="Vehicle Expiry" :value="$expiryHtml" :html="true" />
      @if($leasingReturnHtml)
        <x-entity-profile-info-row icon="ti ti-arrow-back-up" label="Leasing return" :value="$leasingReturnHtml" :html="true" />
      @endif

      <x-slot name="footer">
        <div class="bike-actions-compact">
          @can('bikes_bike_edit')
            <a href="{{ route('bikes.edit', $bikes->id) }}"
              class="btn btn-primary btn-sm">
              <i class="ti ti-edit"></i><span>Edit</span>
            </a>
          @endcan
          @canany(['bikes_assign_edit', 'bikes_assign_create', 'bikes_bike_edit'])
            @if($showLeasingReturnToCompany)
              <a href="javascript:void(0);"
                class="btn btn-primary btn-sm show-modal"
                data-size="lg"
                data-title="Return to leasing company — {{ $bikes->plate }}"
                data-action="{{ route('bikes.leasingReturn', $bikes->id) }}">
                <i class="ti ti-building"></i><span>Return</span>
              </a>
            @endif
          @endcanany
          @canany(['bikes_assign_create', 'bikes_assign_edit'])
            @if($showAssignRiderBlock)
              @if($bikes->rider_id || $bikes->rental_company_id)
                <a href="javascript:void(0);"
                  class="btn btn-warning btn-sm show-modal"
                  data-size="xl"
                  data-title="Assigned Rider Details"
                  data-action="{{ route('bikes.assignrider', $bikes->id) }}">
                  <i class="ti ti-user-check"></i><span>Status</span>
                </a>
                @if($showChangeProject)
                  <a href="javascript:void(0);"
                    class="btn btn-primary btn-sm show-modal"
                    data-size="md"
                    data-title="Change Project — {{ $bikes->plate }}"
                    data-action="{{ route('bikes.change_project', $bikes->id) }}">
                    <i class="ti ti-arrows-exchange"></i><span>Change Project</span>
                  </a>
                @endif
              @else
                <a href="javascript:void(0);"
                  class="btn btn-success btn-sm show-modal"
                  data-size="xl"
                  data-title="Assign Rider to Vehicle #{{ $bikes->plate }}"
                  data-action="{{ route('bikes.assign_rider', $bikes->id) }}">
                  <i class="ti ti-user-plus"></i><span>Assign</span>
                </a>
              @endif
            @endif
          @endcanany
        </div>
      </x-slot>
    </x-entity-profile-card>
  </div>

  <div class="col-xl-9 col-md-7 col-lg-7 order-2 position-relative">
    <div class="nav-align-top bike-profile-tabs entity-profile-tabs mb-3 mb-md-4">
      <div class="card">
        <div class="card-body p-2">
          <ul class="nav nav-pills flex-nowrap mb-0" id="mainNavigation">
            <li class="nav-item">
              <a class="nav-link @if(Route::is('bikes.show')) active @endif" href="{{ route('bikes.show', $bikes->id) }}">
                <i class="ti ti-motorbike ti-sm me-1_5"></i>Vehicle
              </a>
            </li>
            @can('bikes_assign_view')
            <li class="nav-item">
              <a href="{{ route('bikeHistories.index', ['bike_id' => $bikes->id]) }}" class="nav-link @if(Route::is('bikeHistories.index')) active @endif">
                <i class="ti ti-history ti-sm me-1_5"></i>History
              </a>
            </li>
            @endcan
            @can('bikes_documents_view')
            <li class="nav-item">
              <a href="{{ route('bikes.files', $bikes->id) }}" class="nav-link @if(Route::is('bikes.files')) active @endif">
                <i class="ti ti-file-upload ti-sm me-1_5"></i>Files
              </a>
            </li>
            @endcan
            @can('bikes_maintenance_view')
            <li class="nav-item">
              <a href="{{ route('bikes.maintenance', $bikes->id) }}" class="nav-link @if(Route::is('bikes.maintenance')) active @endif">
                <i class="ti ti-tool ti-sm me-1_5"></i>Maintenance
              </a>
            </li>
            @endcan
            @can('bikes_bike_view')
            <li class="nav-item">
              <a href="{{ route('bikes.fines', $bikes->id) }}" class="nav-link @if(Route::is('bikes.fines')) active @endif">
                <i class="ti ti-receipt ti-sm me-1_5"></i>Fines
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('bikes.saliks', $bikes->id) }}" class="nav-link @if(Route::is('bikes.saliks')) active @endif">
                <i class="ti ti-road ti-sm me-1_5"></i>Saliks
              </a>
            </li>
            @endcan
            @can('bikes_registration_view')
            @php
              $bikeRegistrationExpenseAccountId = \App\Models\BikeRegistrationAccount::where('bike_id', $bikes->id)->value('id');
            @endphp
            @if($bikeRegistrationExpenseAccountId)
            <li class="nav-item">
              <a href="{{ route('BikeRegistration.generatentries', $bikeRegistrationExpenseAccountId) }}" class="nav-link @if(Route::is('BikeRegistration.generatentries')) active @endif">
                <i class="ti ti-id ti-sm me-1_5"></i>Registration
              </a>
            </li>
            @endif
            @endcan
          </ul>
        </div>
      </div>
    </div>

    <div class="card bike-info-section mb-5" id="cardBody" style="margin-top: 0; position: relative;">
      @yield('page_content')
    </div>
  </div>
</div>
@endsection
