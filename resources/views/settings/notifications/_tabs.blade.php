@php
    $activeNotificationTab = $activeNotificationTab ?? 'preferences';
    $settingsCompanySlug = $settingsCompanySlug
        ?? (request()->route('company_slug') ?? session('company_slug'));
    $isNotificationAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp

<style>
  .notifications-settings-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
    margin-bottom: 1.25rem;
    padding: 0.35rem;
    border: 1px solid rgba(67, 89, 113, 0.12);
    border-radius: 0.75rem;
    background: var(--bs-body-bg, #fff);
    box-shadow: 0 0.1rem 0.35rem rgba(34, 48, 62, 0.05);
  }
  .notifications-settings-tabs .nav-link {
    border: 0;
    border-radius: 0.55rem;
    color: #697a8d;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
  }
  .notifications-settings-tabs .nav-link:hover {
    color: #696cff;
    background: rgba(105, 108, 255, 0.06);
  }
  .notifications-settings-tabs .nav-link.active {
    color: #fff;
    background: #696cff;
  }
  .notifications-settings-tabs .nav-link i {
    font-size: 1rem;
    vertical-align: -0.1em;
  }
</style>

<ul class="nav notifications-settings-tabs" role="tablist">
  <li class="nav-item" role="presentation">
    <a href="{{ route('settings-panel.notification-preferences.edit', ['company_slug' => $settingsCompanySlug]) }}"
       class="nav-link {{ $activeNotificationTab === 'preferences' ? 'active' : '' }}">
      <i class="ti ti-adjustments-alt me-1"></i>{{ __('My Notifications') }}
    </a>
  </li>
  @if($isNotificationAdmin)
  <li class="nav-item" role="presentation">
    <a href="{{ route('settings-panel.notification-rules.index', ['company_slug' => $settingsCompanySlug]) }}"
       class="nav-link {{ $activeNotificationTab === 'rules' ? 'active' : '' }}">
      <i class="ti ti-bell-ringing me-1"></i>{{ __('Rules') }}
    </a>
  </li>
  <li class="nav-item" role="presentation">
    <a href="{{ route('settings-panel.notification-logs.index', ['company_slug' => $settingsCompanySlug]) }}"
       class="nav-link {{ $activeNotificationTab === 'logs' ? 'active' : '' }}">
      <i class="ti ti-list-details me-1"></i>{{ __('Logs') }}
    </a>
  </li>
  @endif
</ul>
