@php
    $activeEmailTab = $activeEmailTab ?? 'settings';
    $settingsCompanySlug = $settingsCompanySlug
        ?? (request()->route('company_slug') ?? session('company_slug'));
    $isEmailAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp

<style>
  .email-settings-tabs {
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
  .email-settings-tabs .nav-link {
    border: 0;
    border-radius: 0.55rem;
    color: #697a8d;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
  }
  .email-settings-tabs .nav-link:hover {
    color: #696cff;
    background: rgba(105, 108, 255, 0.06);
  }
  .email-settings-tabs .nav-link.active {
    color: #fff;
    background: #696cff;
  }
  .email-settings-tabs .nav-link i {
    font-size: 1rem;
    vertical-align: -0.1em;
  }
</style>

<ul class="nav email-settings-tabs" role="tablist">
  <li class="nav-item" role="presentation">
    <a href="{{ route('settings-panel.email-settings.edit', ['company_slug' => $settingsCompanySlug]) }}"
       class="nav-link {{ $activeEmailTab === 'settings' ? 'active' : '' }}">
      <i class="ti ti-mail me-1"></i>{{ __('Settings') }}
    </a>
  </li>
  @if($isEmailAdmin)
  <li class="nav-item" role="presentation">
    <a href="{{ route('settings-panel.email-accounts.index', ['company_slug' => $settingsCompanySlug]) }}"
       class="nav-link {{ $activeEmailTab === 'accounts' ? 'active' : '' }}">
      <i class="ti ti-mailbox me-1"></i>{{ __('Accounts') }}
    </a>
  </li>
  @endif
</ul>
