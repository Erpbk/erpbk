@extends($layout ?? 'layouts.app')

@section('title', __('Notifications'))

@section('content')
@php
    $triggerLabels = [
        'scheduled' => __('Scheduled'),
        'condition' => __('Condition'),
        'event' => __('Event'),
    ];
    $triggerBadge = [
        'scheduled' => 'bg-label-info',
        'condition' => 'bg-label-warning',
        'event' => 'bg-label-primary',
    ];
@endphp

<style>
  .nr-page-header { margin-bottom: 1.5rem; }
  .nr-tabs-card {
    border: 0;
    box-shadow: 0 0.125rem 0.5rem rgba(34, 48, 62, 0.08);
    overflow: hidden;
  }
  .nr-tabs-card .nav-tabs {
    padding: 0.75rem 1rem 0;
    gap: 0.25rem;
    border-bottom: 1px solid rgba(67, 89, 113, 0.12);
    background: linear-gradient(180deg, rgba(105, 108, 255, 0.05), transparent);
    flex-wrap: wrap;
  }
  .nr-tabs-card .nav-tabs .nav-link {
    border: 0;
    border-bottom: 2px solid transparent;
    border-radius: 0.5rem 0.5rem 0 0;
    color: #697a8d;
    font-weight: 500;
    padding: 0.7rem 1rem;
  }
  .nr-tabs-card .nav-tabs .nav-link:hover { color: #696cff; background: rgba(105, 108, 255, 0.06); }
  .nr-tabs-card .nav-tabs .nav-link.active {
    color: #696cff;
    background: transparent;
    border-bottom-color: #696cff;
  }
  .nr-rule {
    border: 1px solid rgba(67, 89, 113, 0.12);
    border-radius: 0.75rem;
    background: var(--bs-body-bg, #fff);
    transition: border-color .15s ease, opacity .15s ease;
  }
  .nr-rule:hover { border-color: rgba(105, 108, 255, 0.35); }
  /* Mute only the closed-card chrome — never haze the open form/fields/buttons. */
  .nr-rule.is-disabled:not(.is-open) .nr-rule-head { opacity: 0.72; }
  .nr-rule.is-disabled { background: rgba(67, 89, 113, 0.03); }
  .nr-rule.is-open,
  .nr-rule.is-open .nr-rule-body,
  .nr-rule.is-open .nr-rule-actions,
  .nr-rule.is-open .nr-footer { opacity: 1; }
  .nr-rule-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem 1rem;
    padding: 0.85rem 1.1rem;
  }
  .nr-rule.is-open .nr-rule-head {
    border-bottom: 1px solid rgba(67, 89, 113, 0.08);
  }
  .nr-rule-toggle {
    flex: 1 1 14rem;
    min-width: 0;
    border: 0;
    background: transparent;
    padding: 0;
    text-align: left;
    color: inherit;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
  }
  .nr-rule-toggle:focus-visible { outline: 2px solid rgba(105, 108, 255, 0.45); outline-offset: 2px; border-radius: 0.35rem; }
  .nr-rule-toggle .nr-chevron {
    flex-shrink: 0;
    margin-top: 0.15rem;
    color: #697a8d;
    transition: transform .2s ease;
  }
  .nr-rule-toggle[aria-expanded="true"] .nr-chevron { transform: rotate(180deg); }
  .nr-rule-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem 1rem;
  }
  .nr-rule-body { padding: 1.25rem; }
  .nr-section-title {
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #384551;
    margin-bottom: 0.65rem;
  }
  .nr-rule-actions .form-check-label,
  .nr-rule-body .form-check-label {
    color: #212529;
  }
  .nr-rule-actions .form-check-input:disabled ~ .form-check-label,
  .nr-rule-body .form-check-input:disabled ~ .form-check-label {
    color: #212529;
    opacity: 1;
  }
  .nr-chip-group { display: flex; flex-wrap: wrap; gap: 0.5rem; }
  .nr-chip { position: relative; margin: 0; }
  .nr-chip input { position: absolute; opacity: 0; pointer-events: none; }
  .nr-chip span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.4rem 0.8rem;
    border-radius: 999px;
    border: 1px solid rgba(67, 89, 113, 0.2);
    background: #fff;
    color: #566a7f;
    font-size: 0.875rem;
    cursor: pointer;
    user-select: none;
    transition: all .15s ease;
  }
  .nr-chip input:checked + span {
    border-color: rgba(105, 108, 255, 0.55);
    background: rgba(105, 108, 255, 0.1);
    color: #696cff;
    font-weight: 600;
  }
  .nr-summary { display: flex; flex-wrap: wrap; gap: 0.4rem; margin-top: 0.45rem; }
  .nr-summary .badge { font-weight: 500; }
  .nr-footer {
    display: flex;
    justify-content: flex-end;
    padding-top: 1rem;
    margin-top: 0.25rem;
    border-top: 1px dashed rgba(67, 89, 113, 0.15);
  }
  .nr-hint { font-size: 0.8125rem; color: #a1acb8; margin-top: 0.35rem; }
  .nr-user-box {
    border: 1px solid #d9dee3;
    border-radius: 0.5rem;
    overflow: hidden;
    background: #fff;
  }
  .nr-user-box-search {
    border: 0;
    border-bottom: 1px solid #d9dee3;
    border-radius: 0;
    box-shadow: none !important;
  }
  .nr-user-list {
    max-height: 200px;
    overflow-y: auto;
    padding: 0.35rem;
  }
  .nr-user-item {
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
    padding: 0.55rem 0.65rem;
    border-radius: 0.375rem;
    margin: 0;
    cursor: pointer;
  }
  .nr-user-item:hover { background: rgba(105, 108, 255, 0.06); }
  .nr-user-item.is-disabled { opacity: 0.55; cursor: not-allowed; }
  .nr-user-item.is-disabled:hover { background: transparent; }
  .nr-user-item .form-check-input { margin-top: 0.2rem; flex-shrink: 0; }
  .nr-user-meta { min-width: 0; }
  .nr-user-meta .name { font-weight: 500; line-height: 1.25; }
  .nr-user-meta .email { font-size: 0.8125rem; color: #a1acb8; word-break: break-all; }
  .nr-user-empty { padding: 1rem; text-align: center; color: #a1acb8; font-size: 0.875rem; }
  .nr-panel {
    border: 1px solid rgba(67, 89, 113, 0.12);
    border-radius: 0.65rem;
    padding: 0.85rem;
    height: 100%;
    background: rgba(67, 89, 113, 0.02);
  }
  .nr-panel.is-disabled {
    opacity: 0.75;
    background: rgba(67, 89, 113, 0.04);
  }
  .nr-panel-title {
    font-size: 0.875rem;
    font-weight: 600;
    margin-bottom: 0.15rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
  }
  .nr-panel-desc {
    font-size: 0.75rem;
    color: #a1acb8;
    margin-bottom: 0.65rem;
  }
  .nr-panel-blocked {
    font-size: 0.8125rem;
    color: #a1acb8;
    line-height: 1.45;
    padding: 0.55rem 0.1rem 0.25rem;
  }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="nr-page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div>
            <h4 class="mb-1">{{ __('Notifications') }}</h4>
            <p class="text-muted mb-0">
                {{ __('Choose who gets in-app alerts, email, or both. Delivery channels follow the panels you fill.') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('settings-panel.email-accounts.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ti ti-mail me-1"></i>{{ __('Email accounts') }}
            </a>
            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="ti ti-bell me-1"></i>{{ __('Open inbox') }}
            </a>
        </div>
    </div>

    @include('settings.notifications._tabs', ['activeNotificationTab' => 'rules'])

    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center" role="alert">
            <i class="ti ti-check me-2"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <div class="fw-medium mb-1">{{ __('Could not save some settings') }}</div>
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if($availableChannels === [])
        <div class="alert alert-warning d-flex align-items-start gap-2">
            <i class="ti ti-alert-triangle ti-md mt-1"></i>
            <div>{{ __('No notification channels are enabled for this company. Contact the platform administrator.') }}</div>
        </div>
    @endif

    @php
        $requestedModule = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) request('module', ''));
        $moduleKeys = array_keys((array) $typesByModule);
        $activeModule = in_array($requestedModule, $moduleKeys, true)
            ? $requestedModule
            : ($moduleKeys[0] ?? null);
    @endphp

    @if($moduleKeys === [])
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="ti ti-bell-off ti-lg mb-2 d-block"></i>
                {{ __('No notification types are registered yet.') }}
            </div>
        </div>
    @else
    <div class="card nr-tabs-card">
        <ul class="nav nav-tabs" role="tablist">
            @foreach($typesByModule as $moduleKey => $moduleTypes)
                @php
                    $tabId = 'nr-tab-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $moduleKey);
                    $isActiveTab = $moduleKey === $activeModule;
                @endphp
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $isActiveTab ? 'active' : '' }}"
                            id="{{ $tabId }}-btn"
                            data-bs-toggle="tab"
                            data-bs-target="#{{ $tabId }}"
                            data-module-key="{{ $moduleKey }}"
                            role="tab"
                            aria-controls="{{ $tabId }}"
                            aria-selected="{{ $isActiveTab ? 'true' : 'false' }}">
                        {{ __($registry->moduleLabel($moduleKey)) }}
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content card-body">
            @foreach($typesByModule as $moduleKey => $moduleTypes)
                @php
                    $tabId = 'nr-tab-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $moduleKey);
                    $isActiveTab = $moduleKey === $activeModule;
                @endphp
                <div class="tab-pane fade {{ $isActiveTab ? 'show active' : '' }}"
                     id="{{ $tabId }}"
                     role="tabpanel"
                     aria-labelledby="{{ $tabId }}-btn"
                     tabindex="0">
                    <div class="d-flex flex-column gap-3">
                        @foreach($moduleTypes as $typeKey => $typeDef)
                            @php
                                $rule = $rulesByKey->get($typeKey);
                                if (!$rule) { continue; }
                                $config = is_array($rule->config) ? $rule->config : ($typeDef['default_config'] ?? []);
                                $daysBefore = $config['days_before'] ?? [3];
                                $configUi = (string) ($typeDef['config_ui'] ?? '');
                                $hoursBefore = (int) ($config['hours_before'] ?? ($typeDef['default_config']['hours_before'] ?? 2));
                                $ruleProjectIds = array_values(array_map('intval', $config['project_ids'] ?? []));
                                $activeProjects = $activeProjects ?? collect();
                                $remindOptions = is_array($typeDef['remind_options'] ?? null) ? $typeDef['remind_options'] : [];
                                $remindIntervals = array_values(array_map('strval', $config['remind_intervals'] ?? ($typeDef['default_config']['remind_intervals'] ?? ['once'])));
                                $displayBanner = !empty($config['display_banner']);
                                $ruleStatuses = array_values(array_map('strval', $config['statuses'] ?? ($typeDef['default_config']['statuses'] ?? [])));
                                $statusOptions = array_values(array_map('strval', $typeDef['status_options'] ?? []));
                                $riderDirect = ! empty($typeDef['rider_direct']) || ! empty($typeDef['rider_direct_whatsapp']);
                                $recipientConfig = \App\Services\Notifications\RecipientBuckets::normalize(
                                    is_array($rule->recipient_config) ? $rule->recipient_config : []
                                );
                                $inAppIds = $recipientConfig['in_app_user_ids'];
                                $emailIds = $recipientConfig['email_user_ids'];
                                $whatsappIds = $recipientConfig['whatsapp_user_ids'];
                                $externalEmails = $recipientConfig['emails'];
                                $moduleUsers = $usersByModule[$moduleKey] ?? collect();
                                $selectedAccountId = array_key_exists('email_account_id', $config)
                                    ? (int) $config['email_account_id']
                                    : null;
                                $selectedWhatsAppConnectionId = array_key_exists('whatsapp_connection_id', $config)
                                    ? (int) $config['whatsapp_connection_id']
                                    : null;
                                $inAppEntitled = ! empty($inAppEntitled);
                                $emailEntitled = ! empty($emailEntitled);
                                $whatsappEntitled = ! empty($whatsappEntitled);
                                $emailAccounts = $emailAccounts ?? collect();
                                $whatsappConnections = $whatsappConnections ?? collect();
                                $whatsappBindingsByTrigger = $whatsappBindingsByTrigger ?? [];
                                $waTriggerKey = 'notification:'.(string) $rule->type_key;
                                $waBinding = $whatsappEntitled ? ($whatsappBindingsByTrigger[$waTriggerKey] ?? null) : null;
                                $waTemplateBound = $whatsappEntitled && ! empty($waBinding['bound']);
                                $ruleChannels = array_values(array_map('strval', is_array($rule->channels) ? $rule->channels : []));
                                $whatsappChannelUsable = $whatsappEntitled && $waTemplateBound && $whatsappConnections->isNotEmpty();
                                // Never on by default — only after the user has saved channel choices.
                                $channelsConfigured = ! empty($config['channels_configured']);
                                $channelEmailOn = $channelsConfigured && $emailEntitled && in_array('email', $ruleChannels, true);
                                $channelWhatsappOn = $channelsConfigured && $whatsappChannelUsable && in_array('whatsapp', $ruleChannels, true);
                                $riderDirectCanEnable = $emailEntitled || $whatsappEntitled;
                                $trigger = $typeDef['trigger'] ?? 'event';
                                $fromSummary = __('Not set');
                                if ($emailEntitled) {
                                    $selectedAccount = $selectedAccountId
                                        ? $emailAccounts->firstWhere('id', $selectedAccountId)
                                        : null;
                                    if ($selectedAccountId === 0) {
                                        $fromSummary = __('System default') . ($defaultFromEmail ? ' ('.$defaultFromEmail.')' : '');
                                    } elseif ($selectedAccount) {
                                        $accName = trim((string) ($selectedAccount->display_name ?? ''));
                                        $accEmail = trim((string) ($selectedAccount->email ?? ''));
                                        $fromSummary = $accName !== '' ? $accName.' ('.$accEmail.')' : $accEmail;
                                    }
                                }
                                $inAppCount = count($inAppIds ?? []);
                                $emailCount = count($emailIds ?? []) + count($externalEmails ?? []);
                                $whatsappCount = count($whatsappIds ?? []);
                                $ruleCollapseId = 'nr-rule-' . $rule->id;
                            @endphp
                            <div class="nr-rule {{ $rule->enabled ? '' : 'is-disabled' }}" data-rule-card="{{ $rule->id }}">
                                <form method="post" action="{{ route('settings-panel.notification-rules.update', $rule) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="return_module" value="{{ $moduleKey }}">

                                    <div class="nr-rule-head">
                                        <button type="button"
                                                class="nr-rule-toggle"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#{{ $ruleCollapseId }}"
                                                aria-expanded="false"
                                                aria-controls="{{ $ruleCollapseId }}">
                                            <div class="min-w-0">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <h6 class="mb-0">{{ __($typeDef['label'] ?? $typeKey) }}</h6>
                                                    <span class="badge {{ $triggerBadge[$trigger] ?? 'bg-label-secondary' }}">
                                                        {{ $triggerLabels[$trigger] ?? ucfirst($trigger) }}
                                                    </span>
                                                    <span class="badge {{ $rule->enabled ? 'bg-label-success' : 'bg-label-secondary' }}" data-enabled-badge>
                                                        {{ $rule->enabled ? __('On') : __('Off') }}
                                                    </span>
                                                    @if(! $riderDirect && $displayBanner)
                                                        <span class="badge bg-label-info">
                                                            <i class="ti ti-marquee-2 me-1"></i>{{ __('Banner') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="nr-summary">
                                                    @if($configUi === 'hours_before_projects')
                                                        <span class="badge bg-label-secondary">
                                                            <i class="ti ti-clock me-1"></i>
                                                            {{ __('Hours') }}: ≤ {{ $hoursBefore }}
                                                        </span>
                                                        <span class="badge bg-label-secondary">
                                                            <i class="ti ti-building me-1"></i>
                                                            @if($ruleProjectIds === [])
                                                                {{ __('All projects') }}
                                                            @else
                                                                {{ count($ruleProjectIds) }} {{ __('projects') }}
                                                            @endif
                                                        </span>
                                                    @elseif(($typeDef['trigger'] ?? '') === 'scheduled' && !empty($daysBefore))
                                                        <span class="badge bg-label-secondary">
                                                            <i class="ti ti-calendar-event me-1"></i>
                                                            {{ __('Days') }}:
                                                            {{ collect($daysBefore)->map(fn ($d) => (int) $d === 0 ? __('Today') : $d)->implode(', ') }}
                                                        </span>
                                                    @endif
                                                    @if($remindOptions !== [] && $remindIntervals !== [])
                                                        <span class="badge bg-label-secondary text-truncate" style="max-width: 16rem;"
                                                              title="{{ collect($remindIntervals)->map(fn ($k) => __($remindOptions[$k] ?? $k))->implode(', ') }}">
                                                            <i class="ti ti-bell-ringing me-1"></i>
                                                            {{ __('Remind') }}:
                                                            {{ collect($remindIntervals)->map(fn ($k) => __($remindOptions[$k] ?? $k))->implode(', ') }}
                                                        </span>
                                                    @endif
                                                    @if($statusOptions !== [] && $ruleStatuses !== [])
                                                        <span class="badge bg-label-secondary text-truncate" style="max-width: 14rem;" title="{{ implode(', ', $ruleStatuses) }}">
                                                            <i class="ti ti-flag me-1"></i>{{ implode(', ', $ruleStatuses) }}
                                                        </span>
                                                    @endif
                                                    @if($riderDirect)
                                                        @if($emailEntitled && $channelEmailOn)
                                                            <span class="badge bg-label-warning"><i class="ti ti-mail me-1"></i>{{ __('Email') }}</span>
                                                        @endif
                                                        @if($whatsappEntitled && $channelWhatsappOn)
                                                            <span class="badge bg-label-success"><i class="ti ti-brand-whatsapp me-1"></i>{{ __('WhatsApp') }}</span>
                                                        @endif
                                                    @else
                                                        @if($inAppCount)
                                                            <span class="badge bg-label-info">
                                                                <i class="ti ti-bell me-1"></i>{{ $inAppCount }}
                                                            </span>
                                                        @endif
                                                        @if($emailCount)
                                                            <span class="badge bg-label-warning">
                                                                <i class="ti ti-mail me-1"></i>{{ $emailCount }}
                                                            </span>
                                                        @endif
                                                        @if($whatsappCount)
                                                            <span class="badge bg-label-success">
                                                                <i class="ti ti-brand-whatsapp me-1"></i>{{ $whatsappCount }}
                                                            </span>
                                                        @endif
                                                        @if($emailEntitled)
                                                            <span class="badge bg-label-secondary text-truncate" style="max-width: 16rem;" title="{{ $fromSummary }}">
                                                                <i class="ti ti-send me-1"></i>{{ $fromSummary }}
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                            <i class="ti ti-chevron-down ti-md nr-chevron"></i>
                                        </button>
                                        <div class="nr-rule-actions">
                                            @unless($riderDirect)
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" role="switch"
                                                           id="banner_{{ $rule->id }}" name="display_banner" value="1"
                                                           @checked($displayBanner)>
                                                    <label class="form-check-label" for="banner_{{ $rule->id }}">{{ __('Display Banner') }}</label>
                                                </div>
                                            @endunless
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                       id="enabled_{{ $rule->id }}" name="enabled" value="1"
                                                       @checked($rule->enabled && (! $riderDirect || $riderDirectCanEnable))
                                                       @disabled($riderDirect && ! $riderDirectCanEnable)
                                                       data-rule-enable="{{ $rule->id }}">
                                                <label class="form-check-label" for="enabled_{{ $rule->id }}">{{ __('Enabled') }}</label>
                                            </div>
                                        </div>
                                    </div>
                                    @if($riderDirect && ! $riderDirectCanEnable)
                                        <div class="px-3 pb-2">
                                            <div class="nr-hint text-warning mb-0">{{ __('No Email or WhatsApp channel is available for this company, so this rule cannot be enabled.') }}</div>
                                        </div>
                                    @endif

                                    <div id="{{ $ruleCollapseId }}" class="collapse" data-rule-collapse>
                                    <div class="nr-rule-body">
                                        <div class="row g-4">
                                            @if($configUi === 'hours_before_projects')
                                                <div class="col-12 col-md-4">
                                                    <div class="nr-section-title">{{ __('Notify when hours remaining ≤') }}</div>
                                                    <input type="number" min="1" max="48" step="1" class="form-control"
                                                           name="hours_before" id="hours_before_{{ $rule->id }}"
                                                           value="{{ old('hours_before', $hoursBefore) }}">
                                                    <div class="nr-hint">{{ __('Uses today’s first roster shift. Template hours = duty start minus now.') }}</div>
                                                </div>
                                                <div class="col-12 col-md-8">
                                                    <div class="nr-section-title">{{ __('Projects') }}</div>
                                                    <select class="form-select" name="project_ids[]" id="project_ids_{{ $rule->id }}" multiple size="6">
                                                        @foreach($activeProjects as $project)
                                                            <option value="{{ $project->id }}" @selected(in_array((int) $project->id, $ruleProjectIds, true))>
                                                                {{ $project->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="nr-hint">{{ __('Leave empty to include all active projects that have riders.') }}</div>
                                                </div>
                                            @elseif(($typeDef['trigger'] ?? '') === 'scheduled')
                                                <div class="col-12">
                                                    <div class="nr-section-title">{{ __('Remind before due') }}</div>
                                                    <div class="nr-chip-group">
                                                        @foreach([0, 1, 3, 5, 7, 14, 30] as $day)
                                                            <label class="nr-chip">
                                                                <input type="checkbox" name="days_before[]" value="{{ $day }}"
                                                                       id="day_{{ $rule->id }}_{{ $day }}"
                                                                       @checked(in_array($day, array_map('intval', (array) $daysBefore), true))>
                                                                <span>
                                                                    @if($day === 0)
                                                                        {{ __('Today') }}
                                                                    @else
                                                                        {{ $day }} {{ $day === 1 ? __('day') : __('days') }}
                                                                    @endif
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            @if($remindOptions !== [])
                                                <div class="col-12">
                                                    <div class="nr-section-title">{{ __('Remind me') }}</div>
                                                    <div class="nr-chip-group">
                                                        @foreach($remindOptions as $intervalKey => $intervalLabel)
                                                            <label class="nr-chip">
                                                                <input type="checkbox" name="remind_intervals[]" value="{{ $intervalKey }}"
                                                                       id="remind_{{ $rule->id }}_{{ $intervalKey }}"
                                                                       @checked(in_array($intervalKey, $remindIntervals, true))>
                                                                <span>{{ __($intervalLabel) }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    <div class="nr-hint">{{ __('Select one or more reminder schedules while the cheque stays overdue.') }}</div>
                                                </div>
                                            @endif

                                            @if($statusOptions !== [])
                                                <div class="col-12">
                                                    <div class="nr-section-title">{{ __('Cheque statuses') }}</div>
                                                    <div class="nr-chip-group">
                                                        @foreach($statusOptions as $status)
                                                            <label class="nr-chip">
                                                                <input type="checkbox" name="statuses[]" value="{{ $status }}"
                                                                       id="status_{{ $rule->id }}_{{ md5($status) }}"
                                                                       @checked(in_array($status, $ruleStatuses, true))>
                                                                <span>{{ $status }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    <div class="nr-hint">{{ __('Only cheques in these statuses are considered.') }}</div>
                                                </div>
                                            @endif

                                            @if($riderDirect)
                                                <div class="col-12">
                                                    <div class="nr-section-title">{{ __('Delivery channels') }}</div>
                                                    <div class="nr-hint mb-2">{{ __('Sent to each rider from roster data: WhatsApp uses company contact then personal contact; Email uses the rider email.') }}</div>
                                                    <div class="d-flex flex-wrap gap-4 mb-3">
                                                        @if($emailEntitled)
                                                            <div class="form-check form-switch mb-0">
                                                                <input class="form-check-input" type="checkbox" role="switch"
                                                                       id="channel_email_{{ $rule->id }}" name="channel_email" value="1"
                                                                       data-rider-channel-toggle="email"
                                                                       data-rider-channel-target="email_fields_{{ $rule->id }}"
                                                                       @checked($channelEmailOn)>
                                                                <label class="form-check-label" for="channel_email_{{ $rule->id }}">{{ __('Enable Email') }}</label>
                                                            </div>
                                                        @endif
                                                        @if($whatsappEntitled)
                                                            <div class="form-check form-switch mb-0">
                                                                <input class="form-check-input" type="checkbox" role="switch"
                                                                       id="channel_whatsapp_{{ $rule->id }}" name="channel_whatsapp" value="1"
                                                                       data-rider-channel-toggle="whatsapp"
                                                                       data-rider-channel-target="whatsapp_fields_{{ $rule->id }}"
                                                                       @checked($channelWhatsappOn)
                                                                       @disabled(! $whatsappChannelUsable)>
                                                                <label class="form-check-label" for="channel_whatsapp_{{ $rule->id }}">{{ __('Enable WhatsApp') }}</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    @if($whatsappEntitled && ! $waTemplateBound)
                                                        <div class="nr-hint text-warning mb-2">{{ __('No WhatsApp template bound for this notification. Bind it under Admin → WhatsApp Templates.') }}</div>
                                                    @endif
                                                    @if($whatsappEntitled && $whatsappConnections->isEmpty())
                                                        <div class="nr-hint text-warning mb-2">{{ __('No WhatsApp numbers are available for this company.') }}</div>
                                                    @endif
                                                </div>

                                                @if($emailEntitled)
                                                    <div class="col-12 col-lg-6" id="email_fields_{{ $rule->id }}" @style([ 'display: none' => ! $channelEmailOn ])>
                                                        <div class="nr-section-title">{{ __('Send email from') }}</div>
                                                        <select class="form-select" name="email_account_id" id="email_account_{{ $rule->id }}">
                                                            <option value="" @selected($selectedAccountId === null)>
                                                                {{ __('Select sender email…') }}
                                                            </option>
                                                            <option value="0" @selected($selectedAccountId === 0)>
                                                                {{ __('System default') }}@if($defaultFromEmail) ({{ $defaultFromEmail }})@endif
                                                            </option>
                                                            @foreach($emailAccounts as $account)
                                                                @php
                                                                    $accountName = trim((string) ($account->display_name ?? ''));
                                                                    $accountEmail = trim((string) ($account->email ?? ''));
                                                                    $accountLabel = $accountName !== ''
                                                                        ? $accountName.' ('.$accountEmail.')'
                                                                        : $accountEmail;
                                                                @endphp
                                                                <option value="{{ $account->id }}" @selected($selectedAccountId !== null && $selectedAccountId === (int) $account->id)>
                                                                    {{ $accountLabel }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                @endif

                                                @if($whatsappEntitled)
                                                    <div class="col-12 col-lg-6" id="whatsapp_fields_{{ $rule->id }}" @style([ 'display: none' => ! $channelWhatsappOn ])>
                                                        <div class="nr-section-title">{{ __('WhatsApp number') }}</div>
                                                        <select class="form-select" name="whatsapp_connection_id" id="whatsapp_connection_{{ $rule->id }}"
                                                                @disabled($whatsappConnections->isEmpty() || ! $waTemplateBound)>
                                                            <option value="" @selected($selectedWhatsAppConnectionId === null || $selectedWhatsAppConnectionId === 0)>
                                                                {{ __('Select WhatsApp number…') }}
                                                            </option>
                                                            @forelse($whatsappConnections as $waConnection)
                                                                <option value="{{ $waConnection->id }}" @selected($selectedWhatsAppConnectionId !== null && $selectedWhatsAppConnectionId === (int) $waConnection->id)>
                                                                    {{ $waConnection->displayLabel() }}
                                                                </option>
                                                            @empty
                                                                <option value="" disabled>{{ __('No WhatsApp numbers available') }}</option>
                                                            @endforelse
                                                        </select>
                                                    </div>
                                                @endif

                                                @if($inAppEntitled)
                                                    <div class="col-12">
                                                        <div class="nr-section-title">{{ __('Staff in-app inbox (optional)') }}</div>
                                                        <div class="nr-hint mb-2">{{ __('Also create notification-center rows for these users when a rider is reminded. Rider WhatsApp/email is unchanged.') }}</div>
                                                        <div class="nr-panel" style="max-width: 28rem;">
                                                            <div class="nr-panel-title"><i class="ti ti-bell"></i> {{ __('In-app') }}</div>
                                                            <div class="nr-panel-desc">{{ __('Inbox alert') }}</div>
                                                            @include('settings.notification_rules._user_picker', [
                                                                'ruleId' => $rule->id,
                                                                'panel' => 'in_app',
                                                                'inputName' => 'in_app_user_ids[]',
                                                                'moduleUsers' => $moduleUsers,
                                                                'selectedIds' => $inAppIds,
                                                            ])
                                                        </div>
                                                    </div>
                                                @endif
                                            @else
                                                @if($emailEntitled)
                                                    <div class="col-12 col-lg-6">
                                                        <div class="nr-section-title">{{ __('Send email from') }}</div>
                                                        <select class="form-select" name="email_account_id" id="email_account_{{ $rule->id }}">
                                                            <option value="" @selected($selectedAccountId === null)>
                                                                {{ __('Select sender email…') }}
                                                            </option>
                                                            <option value="0" @selected($selectedAccountId === 0)>
                                                                {{ __('System default') }}@if($defaultFromEmail) ({{ $defaultFromEmail }})@endif
                                                            </option>
                                                            @foreach($emailAccounts as $account)
                                                                @php
                                                                    $accountName = trim((string) ($account->display_name ?? ''));
                                                                    $accountEmail = trim((string) ($account->email ?? ''));
                                                                    $accountLabel = $accountName !== ''
                                                                        ? $accountName.' ('.$accountEmail.')'
                                                                        : $accountEmail;
                                                                @endphp
                                                                <option value="{{ $account->id }}" @selected($selectedAccountId !== null && $selectedAccountId === (int) $account->id)>
                                                                    {{ $accountLabel }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <div class="nr-hint">
                                                            {{ __('Used for Email recipients. System default uses MAIL_FROM_ADDRESS.') }}
                                                        </div>
                                                    </div>
                                                @endif

                                                @if($whatsappEntitled)
                                                    <div class="col-12 col-lg-6">
                                                        <div class="nr-section-title">{{ __('WhatsApp number') }}</div>
                                                        <select class="form-select" name="whatsapp_connection_id" id="whatsapp_connection_{{ $rule->id }}"
                                                                @disabled($whatsappConnections->isEmpty())>
                                                            <option value="" @selected($selectedWhatsAppConnectionId === null || $selectedWhatsAppConnectionId === 0)>
                                                                {{ __('None — do not send WhatsApp') }}
                                                            </option>
                                                            @forelse($whatsappConnections as $waConnection)
                                                                <option value="{{ $waConnection->id }}" @selected($selectedWhatsAppConnectionId !== null && $selectedWhatsAppConnectionId === (int) $waConnection->id)>
                                                                    {{ $waConnection->displayLabel() }}
                                                                </option>
                                                            @empty
                                                                <option value="" disabled>{{ __('No WhatsApp numbers available') }}</option>
                                                            @endforelse
                                                        </select>
                                                        <div class="nr-hint mt-1">
                                                            {{ __('WhatsApp is sent only when a number is selected here.') }}
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="col-12">
                                                    <div class="nr-section-title">{{ __('Recipients') }}</div>
                                                    <div class="nr-hint mb-2">
                                                        {{ __('Pick users per channel. The same user can be selected on more than one card. At least one recipient is required to enable this rule.') }}
                                                    </div>
                                                    @php
                                                        $recipientCol = collect([$inAppEntitled, $emailEntitled, $whatsappEntitled])->filter()->count() >= 3
                                                            ? 'col-md-4'
                                                            : 'col-md-6';
                                                    @endphp
                                                    <div class="row g-3" data-recipient-panels>
                                                        @if($inAppEntitled)
                                                            <div class="{{ $recipientCol }}">
                                                                <div class="nr-panel">
                                                                    <div class="nr-panel-title"><i class="ti ti-bell"></i> {{ __('In-app') }}</div>
                                                                    <div class="nr-panel-desc">{{ __('Inbox alert') }}</div>
                                                                    @include('settings.notification_rules._user_picker', [
                                                                        'ruleId' => $rule->id,
                                                                        'panel' => 'in_app',
                                                                        'inputName' => 'in_app_user_ids[]',
                                                                        'moduleUsers' => $moduleUsers,
                                                                        'selectedIds' => $inAppIds,
                                                                    ])
                                                                </div>
                                                            </div>
                                                        @endif

                                                        @if($emailEntitled)
                                                            <div class="{{ $recipientCol }}">
                                                                <div class="nr-panel">
                                                                    <div class="nr-panel-title"><i class="ti ti-mail"></i> {{ __('Email') }}</div>
                                                                    <div class="nr-panel-desc">{{ __('Users and external addresses') }}</div>
                                                                    @include('settings.notification_rules._user_picker', [
                                                                        'ruleId' => $rule->id,
                                                                        'panel' => 'email',
                                                                        'inputName' => 'email_user_ids[]',
                                                                        'moduleUsers' => $moduleUsers,
                                                                        'selectedIds' => $emailIds,
                                                                    ])
                                                                    <label class="form-label small mt-2 mb-1" for="emails_text_{{ $rule->id }}">{{ __('Extra emails') }}</label>
                                                                    <textarea class="form-control form-control-sm"
                                                                              name="emails_text"
                                                                              id="emails_text_{{ $rule->id }}"
                                                                              rows="2"
                                                                              placeholder="{{ __('one@example.com two@example.com') }}">{{ implode(' ', $externalEmails) }}</textarea>
                                                                    <div class="nr-hint">{{ __('Separate addresses with spaces only.') }}</div>
                                                                </div>
                                                            </div>
                                                        @endif

                                                        @if($whatsappEntitled)
                                                            <div class="{{ $recipientCol }}">
                                                                <div class="nr-panel{{ $waTemplateBound ? '' : ' is-disabled' }}">
                                                                    <div class="nr-panel-title"><i class="ti ti-brand-whatsapp"></i> {{ __('WhatsApp') }}</div>
                                                                    @if($waTemplateBound)
                                                                        <div class="nr-panel-desc">{{ __('Users with a phone number') }}</div>
                                                                        @include('settings.notification_rules._user_picker', [
                                                                            'ruleId' => $rule->id,
                                                                            'panel' => 'whatsapp',
                                                                            'inputName' => 'whatsapp_user_ids[]',
                                                                            'moduleUsers' => $moduleUsers,
                                                                            'selectedIds' => $whatsappIds,
                                                                        ])
                                                                    @else
                                                                        <div class="nr-panel-blocked">
                                                                            {{ __('No Whatsapp message set for this notification. Contact FleetValu Support') }}
                                                                        </div>
                                                                        @foreach($whatsappIds as $preservedWaUserId)
                                                                            <input type="hidden" name="whatsapp_user_ids[]" value="{{ (int) $preservedWaUserId }}">
                                                                        @endforeach
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="nr-footer">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="ti ti-device-floppy me-1"></i>{{ __('Save rule') }}
                                            </button>
                                        </div>
                                    </div>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

<script>
(function () {
  function initUserSearch(root) {
    root.querySelectorAll('[data-user-picker]').forEach(function (box) {
      var input = box.querySelector('[data-user-search]');
      var items = box.querySelectorAll('[data-user-label]');
      if (!input) return;
      input.addEventListener('input', function () {
        var q = (input.value || '').toLowerCase().trim();
        items.forEach(function (item) {
          var match = !q || (item.getAttribute('data-user-label') || '').indexOf(q) !== -1;
          item.style.display = match ? '' : 'none';
        });
      });
    });
  }

  function initEnableToggles(root) {
    root.querySelectorAll('[data-rule-enable]').forEach(function (toggle) {
      toggle.addEventListener('change', function () {
        var card = root.querySelector('[data-rule-card="' + toggle.getAttribute('data-rule-enable') + '"]');
        if (!card) return;
        card.classList.toggle('is-disabled', !toggle.checked);
        var badge = card.querySelector('[data-enabled-badge]');
        if (badge) {
          badge.textContent = toggle.checked ? @json(__('On')) : @json(__('Off'));
          badge.className = 'badge ' + (toggle.checked ? 'bg-label-success' : 'bg-label-secondary');
        }
      });
    });
  }

  function initRiderChannelToggles(root) {
    root.querySelectorAll('[data-rider-channel-toggle]').forEach(function (toggle) {
      var targetId = toggle.getAttribute('data-rider-channel-target');
      var panel = targetId ? document.getElementById(targetId) : null;
      var sync = function () {
        if (!panel) return;
        panel.style.display = toggle.checked ? '' : 'none';
        if (toggle.checked) {
          refreshSelect2(panel);
        }
      };
      toggle.addEventListener('change', sync);
      sync();
    });
  }

  function refreshSelect2(scope) {
    if (typeof window.initSettingsSelect2 === 'function') {
      window.initSettingsSelect2(scope || document, true);
    }
  }

  function initRuleCollapse(root) {
    root.querySelectorAll('[data-rule-collapse]').forEach(function (panel) {
      var card = panel.closest('[data-rule-card]');
      if (!card) return;
      panel.addEventListener('show.bs.collapse', function () {
        card.classList.add('is-open');
      });
      panel.addEventListener('shown.bs.collapse', function () {
        // Select2 breaks if first initialized while the panel was display:none.
        refreshSelect2(panel);
      });
      panel.addEventListener('hide.bs.collapse', function () {
        card.classList.remove('is-open');
      });
    });
  }

  function initModuleTabs(root) {
    root.querySelectorAll('[data-module-key]').forEach(function (btn) {
      btn.addEventListener('shown.bs.tab', function () {
        var key = btn.getAttribute('data-module-key') || '';
        if (key && window.history && window.history.replaceState) {
          var url = new URL(window.location.href);
          url.searchParams.set('module', key);
          window.history.replaceState({}, '', url.toString());
        }
        var target = btn.getAttribute('data-bs-target') || btn.getAttribute('href');
        var pane = target ? document.querySelector(target) : null;
        refreshSelect2(pane || root);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initUserSearch(document);
    initEnableToggles(document);
    initRiderChannelToggles(document);
    initRuleCollapse(document);
    initModuleTabs(document);
    // Open rule panels (and the active module tab) need a healthy Select2 pass.
    document.querySelectorAll('[data-rule-collapse].show').forEach(function (panel) {
      refreshSelect2(panel);
    });
  });
})();
</script>
@endsection
