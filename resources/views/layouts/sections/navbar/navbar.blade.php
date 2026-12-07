@php
$containerNav = ($configData['contentLayout'] === 'compact') ? 'container-xxl' : 'container-fluid';
$navbarDetached = ($navbarDetached ?? '');
$isAdminRoute = request()->routeIs('admin.*');
$adminUser = auth('admin')->user();
$isAdminSession = $isAdminRoute && (bool) $adminUser;
$companySlug = request()->route('company_slug') ?? session('company_slug');
$logoutAction = $isAdminSession
    ? route('admin.logout')
    : ($companySlug ? route('company.logout', ['company_slug' => $companySlug]) : route('logout'));
$homeLink = $isAdminSession
? route('admin.dashboard')
: ($companySlug ? route('home', ['company_slug' => $companySlug]) : url('/'));
$showWhatsAppNav = false;
$whatsAppUnreadCount = 0;
$hqOpsTimezone = \App\Support\AppTimezone::FALLBACK;
if (! $isAdminSession && Auth::check() && ! empty($companySlug)) {
    $waCompanyId = (int) (\App\Support\CompanyContext::id() ?? 0);
    $hqOpsTimezone = \App\Support\AppTimezone::forCompany($waCompanyId ?: null);
    $showWhatsAppNav = \App\Support\WhatsApp\WhatsAppCompanyAccess::menuVisible($waCompanyId)
        && Auth::user()->can('whatsapp_view');
    if ($showWhatsAppNav) {
        $whatsAppUnreadCount = app(\App\Services\WhatsApp\WhatsAppInboxService::class)
            ->unreadTotal(Auth::user(), $waCompanyId);
    }
}
@endphp

<!-- Navbar -->
@if(isset($navbarDetached) && $navbarDetached == 'navbar-detached')
<nav class="layout-navbar {{$containerNav}} navbar navbar-expand-xl {{$navbarDetached}} align-items-center bg-navbar-theme" id="layout-navbar">
  @endif
  @if(isset($navbarDetached) && $navbarDetached == '')
  <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="{{$containerNav}}">
      @endif

      <!--  Brand demo (display only for navbar-full and hide on below xl) -->
      @if(isset($navbarFull))
      <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">
        <a href="{{ $homeLink }}" class="app-brand-link gap-2">
          <span class="app-brand-logo demo">
            @include('_partials.macros',["height"=>20])
          </span>
          <span class="app-brand-text demo menu-text fw-bold">{{config('variables.templateName')}}</span>
        </a>
      </div>
      @endif

      <!-- ! Not required for layout-without-menu -->
      @if(!isset($navbarHideToggle))
      <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ?' d-xl-none ' : '' }}">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
          <i class="ti ti-menu-2 ti-sm"></i>
        </a>
      </div>
      @endif

      <div class="navbar-nav-right d-flex align-items-center flex-grow-1 min-w-0 flex-nowrap" id="navbar-collapse">

        @if($configData['hasCustomizer'] == true)
        <!-- Style Switcher -->
        <div class="navbar-nav align-items-center flex-shrink-0">
          <div class="nav-item dropdown-style-switcher dropdown me-2 me-xl-0">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
              <i class='ti ti-md'></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-start dropdown-styles">
              <li>
                <a class="dropdown-item" href="javascript:void(0);" data-theme="light">
                  <span class="align-middle"><i class='ti ti-sun me-2'></i>Light</span>
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="javascript:void(0);" data-theme="dark">
                  <span class="align-middle"><i class="ti ti-moon me-2"></i>Dark</span>
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="javascript:void(0);" data-theme="system">
                  <span class="align-middle"><i class="ti ti-device-desktop me-2"></i>System</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
        <!--/ Style Switcher -->
        @endif

        @if(!$isAdminSession && Auth::check() && !empty($companySlug))
        {{-- Fixed alerts count + scrolling ticker (ticker absolute so it cannot push icons). --}}
        <div class="nav-notification-banner-wrap me-2 me-lg-3" id="nav-notification-banner-wrap">
          <div class="nav-notification-banner__summary" id="nav-notification-banner-summary" title="Alerts">
            <span class="nav-notification-banner__summary-count" id="nav-notification-banner-count">0</span>
            <span class="nav-notification-banner__summary-label">Alerts</span>
          </div>
          <div class="nav-notification-banner__scroller">
            <div class="nav-notification-banner d-none" id="nav-notification-banner" aria-live="polite">
              <div class="nav-notification-banner__viewport" id="nav-notification-banner-viewport">
                <div class="nav-notification-banner__track" id="nav-notification-banner-track"></div>
              </div>
            </div>
          </div>
        </div>
        @endif

        <ul class="navbar-nav flex-row align-items-center flex-shrink-0{{ (!$isAdminSession && Auth::check() && !empty($companySlug)) ? '' : ' ms-auto' }}" id="navbar-nav-icons">

          @if(!$isAdminSession && Auth::check() && !empty($companySlug))
          <li class="nav-item me-2 me-lg-3" id="nav-hq-clock-item">
            <span class="nav-hq-clock" id="navHqClock" data-tz="{{ $hqOpsTimezone }}" title="{{ $hqOpsTimezone }} (Head Office)">
              <i class="nav-hq-clock-dot" aria-hidden="true"></i>
              <span class="nav-hq-clock-label">Live</span>
              <b class="nav-hq-clock-time">—:—</b>
            </span>
          </li>
          @endif

          @if($showWhatsAppNav)
          <li class="nav-item me-2 me-lg-3 position-relative" id="nav-whatsapp">
            <a class="nav-link position-relative nav-whatsapp-link"
               href="{{ route('whatsapp.inbox.index', ['company_slug' => $companySlug]) }}"
               title="WhatsApp"
               aria-label="WhatsApp">
              <i class="ti ti-brand-whatsapp ti-md text-success"></i>
              <span class="badge rounded-pill bg-danger badge-notifications position-absolute top-0 start-100 translate-middle{{ $whatsAppUnreadCount > 0 ? '' : ' d-none' }}"
                    style="font-size:0.65rem;"
                    id="nav-whatsapp-badge">{{ $whatsAppUnreadCount > 99 ? '99+' : $whatsAppUnreadCount }}</span>
            </a>
          </li>
          @endif

          @if(!$isAdminSession && Auth::check())
          <li class="nav-item navbar-dropdown dropdown-notifications dropdown me-2 me-lg-3 position-relative" id="nav-notifications">
            <a class="nav-link dropdown-toggle hide-arrow position-relative" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
              <i class="ti ti-bell ti-md"></i>
              <span class="badge rounded-pill bg-danger badge-notifications position-absolute top-0 start-100 translate-middle d-none" style="font-size:0.65rem;" id="nav-notification-badge">0</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end py-0" style="min-width: 24rem; max-width: 28rem;">
              <li class="dropdown-header d-flex align-items-center justify-content-between">
                <span class="fw-medium">{{ __('Notifications') }}</span>
                <a href="{{ route('notifications.index', ['company_slug' => $companySlug]) }}" class="small">{{ __('View all') }}</a>
              </li>
              <li><hr class="dropdown-divider my-0"></li>
              <li>
                <div id="nav-notification-list" class="list-group list-group-flush" style="max-height: 26rem; overflow-y: auto;">
                  <div class="list-group-item text-muted small">{{ __('Loading…') }}</div>
                </div>
              </li>
              <li><hr class="dropdown-divider my-0"></li>
              <li class="dropdown-footer text-center py-2">
                <form action="{{ route('notifications.read-all', ['company_slug' => $companySlug]) }}" method="post" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-link">{{ __('Mark all as read') }}</button>
                </form>
              </li>
            </ul>
          </li>
          @endif

          <li class="nav-item me-2 me-lg-3">
            @if(!$isAdminSession && Auth::check() && Auth::user()->isAdmin())
            <a
              class="nav-link"
              href="{{ $companySlug ? route('settings-panel.index', ['company_slug' => $companySlug]) : url('/') }}"
              target="_blank"
              rel="noopener"
              title="{{ __('Settings') }}">
              <i class="ti ti-settings ti-md"></i>
            </a>
            @endif
          </li>

          <!-- User -->
          <li class="nav-item navbar-dropdown dropdown-user dropdown">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
              <div class="avatar avatar-online">
                @php
                if ($isAdminSession) {
                $image_name = 'default.png';
                } elseif (Auth::check() && auth()->user()->image_name) {
                $image_name = auth()->user()->image_name;
                } else {
                $image_name = 'default.png';
                }
                @endphp
                <img src="{{ user_avatar_url($image_name) }}" alt class="h-auto rounded-circle">
              </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a class="dropdown-item" href="{{ $isAdminSession ? route('admin.dashboard') : (Route::has('profile.show') ? route('profile.show') : 'javascript:void(0);') }}">
                  <div class="d-flex">
                    <div class="flex-shrink-0 me-3">
                      <div class="avatar avatar-online">
                        <img src="{{ user_avatar_url($image_name) }}" alt class="h-auto rounded-circle">
                      </div>
                    </div>
                    <div class="flex-grow-1">
                      <span class="fw-medium d-block">
                        @if ($isAdminSession)
                        {{ $adminUser->name }}
                        @elseif (Auth::check())
                        {{ Auth::user()->name }}
                        @else
                        John Doe
                        @endif
                      </span>
                      <small class="text-muted">
                        @if ($isAdminSession)
                        {{ $adminUser->roles->pluck('name')->first() ?? __('Admin') }}
                        @elseif (Auth::check())
                        {{ Auth::user()->roles->pluck('name','name')->first() }}
                        @endif
                      </small>
                    </div>
                  </div>
                </a>
              </li>
              <li>
                <div class="dropdown-divider"></div>
              </li>
              @if (!$isAdminSession)
              <li>
                <a class="dropdown-item" href="{{route('profile') }}">
                  <i class="ti ti-user-check me-2 ti-sm"></i>
                  <span class="align-middle">My Profile</span>
                </a>
              </li>
              @endif
              @if (Auth::check())
              {{-- <li>
                <a class="dropdown-item" href="{{ route('api-tokens.index') }}">
              <i class='ti ti-key me-2 ti-sm'></i>
              <span class="align-middle">API Tokens</span>
              </a>
          </li> --}}
          @endif
          {{-- <li>
                <a class="dropdown-item" href="javascript:void(0);">
                  <span class="d-flex align-items-center align-middle">
                    <i class="flex-shrink-0 ti ti-credit-card me-2 ti-sm"></i>
                    <span class="flex-grow-1 align-middle">Billing</span>
                    <span class="flex-shrink-0 badge badge-center rounded-pill bg-label-danger w-px-20 h-px-20">2</span>
                  </span>
                </a>
              </li> --}}

          <li>
            <div class="dropdown-divider"></div>
          </li>
          @if ($isAdminSession || Auth::check())
          <li>
            <form method="POST" action="{{ $logoutAction }}" class="d-inline w-100">
              @csrf
              <button type="submit" class="dropdown-item border-0 bg-transparent w-100 text-start">
                <i class='ti ti-logout me-2'></i>
                <span class="align-middle">Logout</span>
              </button>
            </form>
          </li>
          @else
          <li>
            <a class="dropdown-item" href="{{ \App\Support\CompanyAuthRedirect::url(request()) }}">
              <i class='ti ti-login me-2'></i>
              <span class="align-middle">Login</span>
            </a>
          </li>
          @endif
        </ul>
        </li>
        <!--/ User -->
        </ul>
      </div>

      @if(!isset($navbarDetached))
    </div>
    @endif
  </nav>
  <!-- / Navbar -->
@if(!$isAdminSession && Auth::check() && !empty($companySlug))
<style>
  /*
   * Company navbar — rider-profile blue + gold accent (matches bulletin design).
   * Banner wrap is a zero-intrinsic-width flex spacer; ticker is absolute.
   */
  #layout-navbar.layout-navbar {
    --nb-navy: #1E4B8E;
    --nb-blue: #2F5FCF;
    --nb-blue2: #4A84E8;
    --nb-gold: #F2A900;
    --nb-text: #0F1E36;
    --nb-muted: #51627F;
    height: 3.15rem !important;
    min-height: 3.15rem !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    background: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%) !important;
    background-color: var(--nb-navy) !important;
    border: 0 !important;
    border-left: 4px solid var(--nb-gold) !important;
    border-radius: 10px !important;
    box-shadow: 0 3px 10px rgba(47, 95, 207, .2) !important;
    color: #fff !important;
  }
  #layout-navbar.layout-navbar.navbar-detached {
    padding-left: .55rem !important;
    padding-right: .75rem !important;
  }
  #layout-navbar .layout-menu-toggle {
    margin-inline-end: .25rem !important;
  }
  #layout-navbar .layout-menu-toggle.me-3 {
    margin-inline-end: .25rem !important;
  }
  #layout-navbar .layout-menu-toggle .nav-link {
    margin-inline-end: 0 !important;
    padding-inline: .15rem !important;
  }
  #layout-navbar .layout-menu-toggle .nav-link,
  #layout-navbar .dropdown-style-switcher .nav-link {
    color: #fff !important;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
  }
  #layout-navbar .layout-menu-toggle .nav-link i {
    font-size: 1.35rem !important;
  }
  #layout-navbar .layout-menu-toggle .nav-link:hover,
  #layout-navbar .dropdown-style-switcher .nav-link:hover {
    color: #fff !important;
    opacity: .9;
  }
  #navbar-collapse.navbar-nav-right {
    flex-wrap: nowrap !important;
  }
  #navbar-nav-icons {
    flex: 0 0 auto !important;
    position: relative;
    z-index: 5;
    gap: 0;
  }
  #navbar-nav-icons > .nav-item {
    margin-inline-end: .45rem !important;
  }
  #navbar-nav-icons > .nav-item:last-child {
    margin-inline-end: 0 !important;
  }
  #navbar-nav-icons > .nav-item:not(.dropdown-user) > .nav-link {
    width: 2.1rem;
    height: 2.1rem;
    padding: 0 !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: .55rem;
    background: rgba(255, 255, 255, .22);
    color: #fff !important;
    border: 1px solid rgba(255, 255, 255, .18);
    transition: background .15s ease, transform .15s ease;
  }
  #navbar-nav-icons > .nav-item:not(.dropdown-user) > .nav-link:hover,
  #navbar-nav-icons > .nav-item:not(.dropdown-user) > .nav-link:focus {
    background: rgba(255, 255, 255, .32);
    color: #fff !important;
  }
  #navbar-nav-icons > .nav-item:not(.dropdown-user) > .nav-link i {
    color: inherit !important;
    font-size: 1.3rem !important;
  }
  #navbar-nav-icons > .nav-item.dropdown-user > .nav-link {
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
  }
  #nav-whatsapp .nav-whatsapp-link {
    background: #22C55E !important;
    border-color: rgba(255, 255, 255, .25) !important;
  }
  #nav-whatsapp .nav-whatsapp-link:hover,
  #nav-whatsapp .nav-whatsapp-link:focus {
    background: #16A34A !important;
  }
  #nav-whatsapp .nav-whatsapp-link i {
    color: #fff !important;
  }
  #navbar-nav-icons .avatar {
    width: 2.1rem;
    height: 2.1rem;
  }
  #navbar-nav-icons .avatar img {
    border: 2px solid rgba(255, 255, 255, .85);
  }
  .nav-notification-banner-wrap {
    flex: 1 1 0% !important;
    width: 0; /* ignore marquee content width; grow into leftover space only */
    min-width: 0 !important;
    position: relative;
    display: flex;
    align-items: center;
    gap: .45rem;
    height: 2.35rem;
    margin-top: auto;
    margin-bottom: auto;
  }
  .nav-notification-banner__summary {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    flex: 0 0 auto;
    height: 2rem;
    padding: 0 .7rem 0 .28rem;
    border-radius: 10px;
    background: rgba(255, 255, 255, .22);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, .55);
    border-left: 3px solid var(--nb-gold);
    z-index: 3;
  }
  .nav-notification-banner__summary-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1.45rem;
    height: 1.45rem;
    padding: 0 .3rem;
    border-radius: .4rem;
    background: var(--nb-gold);
    color: var(--nb-text);
    font-size: .82rem;
    font-weight: 800;
    line-height: 1;
  }
  .nav-notification-banner__summary-label {
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
    white-space: nowrap;
    color: #fff;
    text-shadow:
      0 0 2px rgba(255, 255, 255, .45),
      0 1px 1px rgba(255, 255, 255, .25);
  }
  .nav-notification-banner__scroller {
    position: relative;
    flex: 1 1 auto;
    min-width: 0;
    height: 100%;
    /* Soft fade at both edges so cards ease in/out instead of hard clipping. */
    -webkit-mask-image: linear-gradient(
      90deg,
      transparent 0,
      #000 1.35rem,
      #000 calc(100% - 1.35rem),
      transparent 100%
    );
    mask-image: linear-gradient(
      90deg,
      transparent 0,
      #000 1.35rem,
      #000 calc(100% - 1.35rem),
      transparent 100%
    );
  }
  .nav-notification-banner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    overflow: hidden;
    padding: 0;
    background: transparent;
    border: 0;
    border-radius: 0;
    box-shadow: none;
  }
  .nav-notification-banner.d-none {
    display: none !important;
  }
  .nav-notification-banner__viewport {
    position: relative;
    flex: 1 1 auto;
    min-width: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
  }
  .nav-notification-banner__track {
    position: absolute;
    top: 0;
    left: 0;
    display: inline-flex;
    align-items: center;
    height: 100%;
    white-space: nowrap;
    will-change: transform;
    padding-inline: .15rem;
    animation: nav-banner-marquee var(--banner-duration, 20s) linear infinite;
  }
  .nav-notification-banner__track:hover {
    animation-play-state: paused;
  }
  .nav-notification-banner__item {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    height: 1.4rem;
    max-width: 20rem;
    padding: 0 .4rem 0 .4rem;
    margin-inline-end: .4rem;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #BFDBFE;
    border-left: 3px solid var(--nb-gold);
    box-shadow: 0 1px 3px rgba(47, 95, 207, .12);
    font-size: .72rem;
    font-weight: 600;
    color: var(--nb-text);
    text-decoration: none;
    cursor: pointer;
  }
  .nav-notification-banner__title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    min-width: 0;
  }
  .nav-notification-banner__item.is-read {
    opacity: .78;
    font-weight: 500;
  }
  .nav-notification-banner__item:hover,
  .nav-notification-banner__item:focus {
    border-color: var(--nb-blue2);
    border-left-color: var(--nb-gold);
    box-shadow: 0 2px 8px rgba(47, 95, 207, .18);
    text-decoration: none;
    color: var(--nb-text);
  }
  .nav-notification-banner__item:last-child {
    margin-inline-end: 0;
  }
  .nav-notification-banner__dot {
    width: .42rem;
    height: .42rem;
    border-radius: 50%;
    background: var(--nb-blue);
    flex: 0 0 auto;
  }
  .nav-notification-banner__dot.is-warning,
  .nav-notification-banner__dot.is-tone-warning { background: var(--nb-gold); }
  .nav-notification-banner__dot.is-danger,
  .nav-notification-banner__dot.is-critical,
  .nav-notification-banner__dot.is-tone-critical { background: #EF4444; }
  .nav-notification-banner__dot.is-success { background: #22C55E; }
  .nav-notification-banner__dot.is-tone-info { background: var(--nb-blue); }
  .nav-notification-banner__badge {
    display: inline-flex;
    align-items: center;
    flex: 0 0 auto;
    height: 1.1rem;
    padding: 0 .4rem;
    border-radius: 999px;
    font-size: .58rem;
    font-weight: 700;
    letter-spacing: .02em;
    text-transform: uppercase;
    line-height: 1;
    white-space: nowrap;
  }
  .nav-notification-banner__badge.is-tone-critical {
    background: #EF4444;
    color: #fff;
  }
  .nav-notification-banner__badge.is-tone-warning {
    background: #FFF4D6;
    color: #A86B00;
  }
  .nav-notification-banner__badge.is-tone-info {
    background: #EFF6FF;
    color: var(--nb-navy);
  }
  .nav-notification-banner__dismiss {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.15rem;
    height: 1.15rem;
    margin-inline-start: -.05rem;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: transparent;
    color: var(--nb-muted);
    opacity: .85;
    font-size: 1.05rem;
    line-height: 1;
    cursor: pointer;
  }
  .nav-notification-banner__dismiss:hover,
  .nav-notification-banner__dismiss:focus {
    opacity: 1;
    color: #EF4444;
    background: rgba(81, 98, 127, .12);
    text-decoration: none;
  }
  /* Enter from right edge, exit past left edge, then repeat. */
  @keyframes nav-banner-marquee {
    from { transform: translateX(var(--banner-from, 100%)); }
    to { transform: translateX(var(--banner-to, -100%)); }
  }
  #nav-hq-clock-item {
    display: flex;
    align-items: center;
  }
  .nav-hq-clock {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 2.1rem;
    padding: 0 10px;
    border-radius: .55rem;
    background: rgba(34, 197, 94, .22);
    border: 1px solid rgba(187, 247, 208, .45);
    color: #fff;
    font: 600 12.5px/1 "Public Sans", system-ui, sans-serif;
    white-space: nowrap;
    user-select: none;
  }
  .nav-hq-clock-label {
    opacity: .9;
    font-weight: 600;
  }
  .nav-hq-clock-time {
    font-weight: 700;
    letter-spacing: .01em;
  }
  .nav-hq-clock-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #4ade80;
    box-shadow: 0 0 0 0 rgba(74, 222, 128, .55);
    animation: navHqLivePulse 1.6s ease-out infinite;
  }
  @keyframes navHqLivePulse {
    0% { box-shadow: 0 0 0 0 rgba(74, 222, 128, .55); }
    70% { box-shadow: 0 0 0 7px rgba(74, 222, 128, 0); }
    100% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
  }
  @media (max-width: 575.98px) {
    .nav-hq-clock-label { display: none; }
  }
</style>
<script>
(function () {
  var el = document.getElementById('navHqClock');
  if (!el) return;
  var tz = el.getAttribute('data-tz') || 'Asia/Dubai';

  function tick() {
    try {
      var parts = new Intl.DateTimeFormat('en-US', {
        timeZone: tz,
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
      }).formatToParts(new Date());
      var get = function (t) {
        return (parts.find(function (p) { return p.type === t; }) || {}).value || '';
      };
      var timeEl = el.querySelector('.nav-hq-clock-time');
      if (timeEl) timeEl.textContent = get('hour') + ':' + get('minute') + ' ' + get('dayPeriod');
      el.setAttribute('title', tz + ' (Head Office)');
      el.setAttribute('data-tz', tz);
    } catch (err) {}
  }

  window.applyNavHqTimezone = function (nextTz) {
    if (!nextTz || typeof nextTz !== 'string') return;
    tz = nextTz;
    tick();
  };

  // Pick up timezone changes saved in Settings (same tab or other tabs).
  window.addEventListener('storage', function (e) {
    if (e.key !== 'erpbk:ops_timezone' || !e.newValue) return;
    try {
      var payload = JSON.parse(e.newValue);
      if (payload && payload.tz) window.applyNavHqTimezone(payload.tz);
    } catch (err) {}
  });

  tick();
  setInterval(tick, 15000);
})();
</script>
<script>
(function () {
  var badge = document.getElementById('nav-notification-badge');
  var waBadge = document.getElementById('nav-whatsapp-badge');
  var list = document.getElementById('nav-notification-list');
  var bannerWrap = document.getElementById('nav-notification-banner-wrap');
  var bannerEl = document.getElementById('nav-notification-banner');
  var bannerTrack = document.getElementById('nav-notification-banner-track');
  var bannerViewport = document.getElementById('nav-notification-banner-viewport');
  var bannerSummary = document.getElementById('nav-notification-banner-summary');
  var bannerCountEl = document.getElementById('nav-notification-banner-count');

  var countUrl = @json(route('notifications.unread-count', ['company_slug' => $companySlug]));
  var dropdownUrl = @json(route('notifications.dropdown', ['company_slug' => $companySlug]));
  var bannersUrl = @json(route('notifications.banners', ['company_slug' => $companySlug]));
  var waCountUrl = @json($showWhatsAppNav ? route('whatsapp.inbox.unread_count', ['company_slug' => $companySlug]) : null);
  var csrf = @json(csrf_token());

  var COUNT_BASE_MS = 45000;
  var COUNT_MAX_MS = 180000;
  var BANNER_BASE_MS = 45000;
  var BANNER_MAX_MS = 180000;
  var countPollMs = COUNT_BASE_MS;
  var bannerPollMs = BANNER_BASE_MS;
  var countTimer = null;
  var bannerTimer = null;
  var lastNotifCount = null;
  var lastWaCount = {{ (int) $whatsAppUnreadCount }};
  var countsInFlight = false;
  var bannersInFlight = false;
  var countsQueuedForce = false;
  var bannersQueuedForce = false;

  function escapeHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function setBadge(el, n) {
    if (!el) return;
    n = parseInt(n, 10) || 0;
    if (n > 0) {
      el.textContent = n > 99 ? '99+' : String(n);
      el.classList.remove('d-none');
    } else {
      el.classList.add('d-none');
    }
  }

  function scheduleCountPoll() {
    if (countTimer) clearTimeout(countTimer);
    countTimer = setTimeout(function () {
      refreshCounts({ fromPoll: true });
    }, countPollMs);
  }

  function scheduleBannerPoll() {
    if (!bannerEl || !bannerTrack) return;
    if (bannerTimer) clearTimeout(bannerTimer);
    bannerTimer = setTimeout(function () {
      refreshBanners({ fromPoll: true });
    }, bannerPollMs);
  }

  function bumpPollMs(current, max) {
    return Math.min(max, Math.round(current * 1.5));
  }

  function refreshCounts(opts) {
    opts = opts || {};
    if (document.hidden && !opts.force) {
      if (opts.fromPoll) scheduleCountPoll();
      return;
    }
    if (countsInFlight) {
      if (opts.force) countsQueuedForce = true;
      if (opts.fromPoll) scheduleCountPoll();
      return;
    }
    countsInFlight = true;

    var jobs = [];
    if (badge) {
      jobs.push(
        fetch(countUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (data) { return parseInt(data.count || 0, 10) || 0; })
          .catch(function () { return lastNotifCount; })
      );
    } else {
      jobs.push(Promise.resolve(lastNotifCount));
    }
    if (waBadge && waCountUrl) {
      jobs.push(
        fetch(waCountUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (data) { return parseInt(data.count || 0, 10) || 0; })
          .catch(function () { return lastWaCount; })
      );
    } else {
      jobs.push(Promise.resolve(lastWaCount));
    }

    Promise.all(jobs).then(function (vals) {
      var notifN = vals[0];
      var waN = vals[1];
      var changed = false;
      if (badge && notifN != null) {
        if (lastNotifCount !== notifN) changed = true;
        lastNotifCount = notifN;
        setBadge(badge, notifN);
      }
      if (waBadge && waN != null) {
        if (lastWaCount !== waN) changed = true;
        lastWaCount = waN;
        setBadge(waBadge, waN);
      }
      countPollMs = changed ? COUNT_BASE_MS : bumpPollMs(countPollMs, COUNT_MAX_MS);
    }).finally(function () {
      countsInFlight = false;
      if (countsQueuedForce) {
        countsQueuedForce = false;
        refreshCounts({ force: true });
        return;
      }
      scheduleCountPoll();
    });
  }

  function refreshCount() {
    refreshCounts({ force: true });
  }

  function severityClass(sev) {
    sev = String(sev || 'info').toLowerCase();
    if (sev === 'critical') return 'is-critical';
    if (sev === 'warning' || sev === 'danger' || sev === 'success') return 'is-' + sev;
    return '';
  }

  function bannerToneClass(tone) {
    tone = String(tone || '').toLowerCase();
    if (tone === 'critical' || tone === 'danger') return 'is-tone-critical';
    if (tone === 'warning') return 'is-tone-warning';
    return 'is-tone-info';
  }

  function updateBannerSummary(items) {
    if (!bannerSummary || !bannerCountEl) return;
    // Fixed leftmost count — all bulletin items, even when zero / no ticker cards.
    bannerCountEl.textContent = String((items || []).length);
    bannerSummary.classList.remove('d-none');
  }

  var lastBannerKey = '';
  var bannerItems = [];

  function bannerItemsKey(items) {
    return (items || []).map(function (item) {
      return String(item.id) + ':' + (item.is_unread ? '1' : '0');
    }).join(',');
  }

  function findBannerItem(id) {
    id = String(id);
    for (var i = 0; i < bannerItems.length; i++) {
      if (String(bannerItems[i].id) === id) return bannerItems[i];
    }
    return null;
  }

  function clearBannerTrack() {
    lastBannerKey = '';
    bannerItems = [];
    bannerTrack.innerHTML = '';
    bannerTrack.style.animation = '';
    bannerEl.classList.add('d-none');
    updateBannerSummary([]);
  }

  function applyBannerMetrics() {
    var trackW = Math.max(bannerTrack.scrollWidth, 1);
    var viewW = Math.max(
      (bannerViewport && bannerViewport.clientWidth) || bannerEl.clientWidth || bannerWrap.clientWidth || 400,
      1
    );
    bannerEl.style.setProperty('--banner-from', viewW + 'px');
    bannerEl.style.setProperty('--banner-to', (-trackW) + 'px');
    // ~40px/s — readable single-pass marquee.
    var duration = Math.max(12, (viewW + trackW) / 40);
    bannerEl.style.setProperty('--banner-duration', duration + 's');
    bannerTrack.style.animation = '';
  }

  function bindBannerItemHandlers() {
    bannerTrack.querySelectorAll('[data-banner-dismiss-id]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var id = btn.getAttribute('data-banner-dismiss-id');
        var item = findBannerItem(id);
        if (!item || !item.mark_dismiss_url) return;
        var row = btn.closest('.nav-notification-banner__item');
        btn.disabled = true;
        fetch(item.mark_dismiss_url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest'
          },
          credentials: 'same-origin'
        }).finally(function () {
          // Remove in place — keep the marquee running (no restart from the right).
          if (row && row.parentNode) {
            row.parentNode.removeChild(row);
          }
          bannerItems = bannerItems.filter(function (n) {
            return String(n.id) !== String(id);
          });
          lastBannerKey = bannerItemsKey(bannerItems);
          updateBannerSummary(bannerItems);
          if (!bannerItems.length) {
            clearBannerTrack();
          }
          // Leave animation running so the marquee does not jump back to the right.
          refreshCount();
          refreshDropdown();
        });
      });
    });

    bannerTrack.querySelectorAll('[data-banner-id]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (e.target && e.target.closest && e.target.closest('[data-banner-dismiss-id]')) {
          return;
        }
        e.preventDefault();
        var item = findBannerItem(el.getAttribute('data-banner-id'));
        if (!item) return;
        var url = item.mark_read_url;
        var open = function () {
          item.is_unread = false;
          el.classList.add('is-read');
          lastBannerKey = bannerItemsKey(bannerItems);
          openNotificationAction(item);
        };
        if (!url) {
          open();
          return;
        }
        fetch(url, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest'
          },
          credentials: 'same-origin'
        }).finally(open);
      });
    });
  }

  function renderBannerItems(items) {
    bannerItems = items.slice();
    lastBannerKey = bannerItemsKey(bannerItems);

    var html = bannerItems.map(function (item) {
      var readClass = item.is_unread ? '' : ' is-read';
      var banner = item.banner || null;
      var text = banner && banner.text ? banner.text : item.title;
      var tone = banner && banner.tone ? banner.tone : item.severity;
      var toneClass = bannerToneClass(tone);
      var dotClass = banner ? toneClass : severityClass(item.severity);
      var badgeHtml = '';
      if (banner && banner.badge) {
        badgeHtml = '<span class="nav-notification-banner__badge ' + toneClass + '">' +
          escapeHtml(banner.badge) +
          '</span>';
      }
      return '<span class="nav-notification-banner__item' + readClass + '" data-banner-id="' + escapeHtml(item.id) + '" role="button" tabindex="0">' +
        '<span class="nav-notification-banner__dot ' + dotClass + '"></span>' +
        '<span class="nav-notification-banner__title">' + escapeHtml(text) + '</span>' +
        badgeHtml +
        '<button type="button" class="nav-notification-banner__dismiss" data-banner-dismiss-id="' + escapeHtml(item.id) + '" title="Dismiss" aria-label="Dismiss">&times;</button>' +
        '</span>';
    }).join('');

    bannerTrack.style.animation = 'none';
    bannerTrack.innerHTML = html;
    bannerEl.classList.remove('d-none');
    updateBannerSummary(bannerItems);
    bindBannerItemHandlers();

    requestAnimationFrame(function () {
      applyBannerMetrics();
    });
  }

  function refreshBanners(opts) {
    opts = opts || {};
    if (!bannerWrap || !bannerEl || !bannerTrack) {
      return;
    }
    if (document.hidden && !opts.force) {
      if (opts.fromPoll) scheduleBannerPoll();
      return;
    }
    if (bannersInFlight) {
      if (opts.force) bannersQueuedForce = true;
      if (opts.fromPoll) scheduleBannerPoll();
      return;
    }
    bannersInFlight = true;
    var prevKey = lastBannerKey;
    fetch(bannersUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var items = data.items || [];
        if (!items.length) {
          clearBannerTrack();
          bannerPollMs = prevKey === '' ? bumpPollMs(bannerPollMs, BANNER_MAX_MS) : BANNER_BASE_MS;
          return;
        }

        // Keep the same seamless loop running until the set of notifications changes
        // (item dismissed elsewhere, unread state change, or a new one arrives).
        var key = bannerItemsKey(items);
        if (key === lastBannerKey && !bannerEl.classList.contains('d-none')) {
          bannerPollMs = bumpPollMs(bannerPollMs, BANNER_MAX_MS);
          return;
        }

        renderBannerItems(items);
        bannerPollMs = BANNER_BASE_MS;
      }).catch(function () {
        bannerPollMs = bumpPollMs(bannerPollMs, BANNER_MAX_MS);
      }).finally(function () {
        bannersInFlight = false;
        if (bannersQueuedForce) {
          bannersQueuedForce = false;
          refreshBanners({ force: true });
          return;
        }
        scheduleBannerPoll();
      });
  }

  function openNotificationAction(item) {
    var action = item.action_url || '';
    var mode = item.action_mode || 'navigate';
    if (!action) {
      refreshCount();
      refreshBanners();
      refreshDropdown();
      return;
    }

    // Close the bell dropdown before opening a record.
    var dropdownToggle = document.querySelector('#nav-notifications > a');
    if (dropdownToggle && window.bootstrap && bootstrap.Dropdown) {
      var dd = bootstrap.Dropdown.getInstance(dropdownToggle);
      if (dd) dd.hide();
    }

    if (mode === 'modal' && window.jQuery) {
      var $btn = window.jQuery('<a href="javascript:void(0);" class="show-modal d-none"></a>');
      $btn.attr('data-action', action);
      $btn.attr('data-size', item.action_size || 'xl');
      $btn.attr('data-title', item.action_title || item.title || 'Details');
      window.jQuery('body').append($btn);
      $btn.trigger('click');
      $btn.remove();
      refreshCount();
      refreshBanners();
      return;
    }

    window.location.href = action;
  }

  function refreshDropdown() {
    if (!list) return;
    fetch(dropdownUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var items = data.items || [];
        if (!items.length) {
          list.innerHTML = '<div class="list-group-item text-muted small">No notifications yet.</div>';
          return;
        }
        list.innerHTML = items.map(function (item) {
          var unread = item.is_unread ? ' list-group-item-warning' : '';
          var body = item.body
            ? '<div class="text-muted small mt-1" style="white-space: normal; overflow-wrap: anywhere;">' + escapeHtml(item.body) + '</div>'
            : '';
          var openHint = item.action_url
            ? '<div class="text-primary small mt-1">' + (item.action_mode === 'modal' ? 'Open record' : 'Open') + '</div>'
            : '';
          return '<button type="button" class="list-group-item list-group-item-action text-start' + unread + '" data-notification-id="' + escapeHtml(item.id) + '">' +
            '<div class="fw-medium" style="white-space: normal; overflow-wrap: anywhere;">' + escapeHtml(item.title) + '</div>' +
            body + openHint +
            '</button>';
        }).join('');

        list.querySelectorAll('[data-notification-id]').forEach(function (el, idx) {
          el.addEventListener('click', function () {
            var item = items[idx];
            if (!item) return;
            var url = item.mark_read_url;
            fetch(url, {
              method: 'POST',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
              },
              credentials: 'same-origin'
            }).finally(function () {
              refreshBanners();
              openNotificationAction(item);
            });
          });
        });
      }).catch(function () {
        list.innerHTML = '<div class="list-group-item text-muted small">Unable to load notifications.</div>';
      });
  }

  // Seed WhatsApp badge from server; notifications still need first fetch.
  if (waBadge) setBadge(waBadge, lastWaCount);
  refreshCounts({ force: true });
  refreshBanners({ force: true });

  var toggle = document.querySelector('#nav-notifications > a');
  if (toggle) {
    toggle.addEventListener('show.bs.dropdown', refreshDropdown);
  }

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) return;
    countPollMs = COUNT_BASE_MS;
    bannerPollMs = BANNER_BASE_MS;
    refreshCounts({ force: true });
    refreshBanners({ force: true });
  });

  // Inbox marks threads read — refresh badge without waiting for the next poll.
  window.addEventListener('wa:unread-changed', function () {
    countPollMs = COUNT_BASE_MS;
    refreshCounts({ force: true });
  });
})();
</script>
@endif
