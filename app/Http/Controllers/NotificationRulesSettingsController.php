<?php

namespace App\Http\Controllers;

use App\Models\Customers;
use App\Models\EmailAccount;
use App\Models\NotificationRule;
use App\Models\User;
use App\Services\Notifications\CompanyNotificationChannels;
use App\Services\Notifications\NotificationModuleAccess;
use App\Services\Notifications\NotificationRuleService;
use App\Services\Notifications\NotificationTypeRegistry;
use App\Services\Notifications\RecipientBuckets;
use App\Services\WhatsApp\WhatsAppTemplateBindingService;
use App\Support\CompanyContext;
use App\Support\CompanyQuery;
use App\Support\RoleFieldAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NotificationRulesSettingsController extends Controller
{
    public function index(
        string $company_slug,
        NotificationTypeRegistry $registry,
        NotificationRuleService $ruleService,
        NotificationModuleAccess $moduleAccess
    ) {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $companyId = (int) CompanyContext::id();
        abort_if($companyId <= 0, 403);

        $rules = $ruleService->ensureDefaultsForCompany($companyId);
        $rulesByKey = collect($rules)->keyBy('type_key');
        $typesByModule = $moduleAccess->typesByModuleFor(auth()->user());
        $availableChannels = CompanyNotificationChannels::enabledFor($companyId);
        $channelLabels = [
            'in_app' => __('In-App'),
            'email' => __('Email'),
            'whatsapp' => __('WhatsApp'),
        ];
        $emailEntitled = in_array('email', $availableChannels, true);
        $inAppEntitled = in_array('in_app', $availableChannels, true);
        $whatsappEntitled = in_array('whatsapp', $availableChannels, true);

        $companyUsers = User::query()
            ->where('company_id', $companyId)
            ->with(['roles.permissions', 'permissions'])
            ->orderByRaw("COALESCE(NULLIF(name, ''), email, username, id)")
            ->get(['id', 'name', 'email', 'username', 'first_name', 'last_name', 'phone', 'company_contact']);

        $usersByModule = [];
        foreach ($typesByModule as $moduleKey => $moduleTypes) {
            $usersByModule[$moduleKey] = $this->usersWithModuleAccess(
                $companyUsers,
                (string) $moduleKey,
                is_array($moduleTypes) ? $moduleTypes : []
            );
        }

        $emailAccounts = $emailEntitled
            ? EmailAccount::query()
                ->where('company_id', $companyId)
                ->active()
                ->orderBy('email')
                ->get(['id', 'email', 'display_name', 'status'])
            : collect();

        $whatsappConnections = $whatsappEntitled
            ? app(\App\Services\WhatsApp\WhatsAppConnectionService::class)
                ->getConnectionsVisibleToCompany($companyId)
            : collect();

        $whatsappBindingsByTrigger = [];
        if ($whatsappEntitled) {
            $bindingService = app(WhatsAppTemplateBindingService::class);
            foreach ($rulesByKey as $typeKey => $rule) {
                $trigger = 'notification:'.(string) $typeKey;
                $resolved = $bindingService->resolve($trigger);
                $whatsappBindingsByTrigger[$trigger] = [
                    'trigger' => $trigger,
                    'bound' => (bool) ($resolved['ready'] ?? false),
                    'template_label' => $resolved['template']?->displayLabel(),
                    'message' => $resolved['message'] ?? null,
                ];
            }
        }

        $defaultFromEmail = (string) config('mail.from.address');
        $defaultFromName = (string) config('mail.from.name');

        $activeProjects = Customers::query()
            ->active()
            ->whereIn('id', CompanyQuery::table('riders')
                ->whereNotNull('customer_id')
                ->where('customer_id', '!=', '')
                ->distinct()
                ->pluck('customer_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('settings.notification_rules.index', compact(
            'typesByModule',
            'registry',
            'rulesByKey',
            'availableChannels',
            'channelLabels',
            'emailEntitled',
            'inAppEntitled',
            'whatsappEntitled',
            'usersByModule',
            'emailAccounts',
            'whatsappConnections',
            'whatsappBindingsByTrigger',
            'defaultFromEmail',
            'defaultFromName',
            'activeProjects'
        ));
    }

    public function update(
        Request $request,
        string $company_slug,
        NotificationRule $notificationRule,
        NotificationRuleService $ruleService,
        NotificationTypeRegistry $registry
    ) {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $companyId = (int) CompanyContext::id();
        abort_if((int) $notificationRule->company_id !== $companyId, 403);

        $availableChannels = CompanyNotificationChannels::enabledFor($companyId);
        $emailEntitled = in_array('email', $availableChannels, true);
        $inAppEntitled = in_array('in_app', $availableChannels, true);
        $whatsappEntitled = in_array('whatsapp', $availableChannels, true);
        $typeDef = $registry->get($notificationRule->type_key) ?? [];
        $moduleKey = (string) ($typeDef['module'] ?? '');

        $waTriggerKey = 'notification:'.(string) $notificationRule->type_key;
        $waTemplateBound = $whatsappEntitled
            && (bool) (app(WhatsAppTemplateBindingService::class)->resolve($waTriggerKey)['ready'] ?? false);

        $companyUsers = User::query()
            ->where('company_id', $companyId)
            ->with(['roles.permissions', 'permissions'])
            ->get(['id', 'name', 'email', 'username', 'first_name', 'last_name', 'phone', 'company_contact']);

        $moduleUsers = $this->usersWithModuleAccess(
            $companyUsers,
            $moduleKey,
            [$notificationRule->type_key => $typeDef]
        );
        $allowedUserIds = $moduleUsers->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Only resolve WhatsApp-capable phones when a template is bound for this rule.
        $whatsappCapableIds = [];
        if ($waTemplateBound) {
            $whatsappCapableIds = $moduleUsers
                ->filter(fn (User $u) => $u->whatsappPhone() !== null)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $accountIds = EmailAccount::query()
            ->where('company_id', $companyId)
            ->active()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $whatsappConnectionIds = app(\App\Services\WhatsApp\WhatsAppConnectionService::class)
            ->getConnectionsVisibleToCompany($companyId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $enabled = $request->boolean('enabled');
        $displayBanner = $request->boolean('display_banner');
        $riderDirect = ! empty($typeDef['rider_direct']) || ! empty($typeDef['rider_direct_whatsapp']);

        $remindOptionKeys = array_keys($typeDef['remind_options'] ?? []);

        $activeProjectIds = Customers::query()
            ->active()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'display_banner' => 'nullable|boolean',
            'channel_email' => 'nullable|boolean',
            'channel_whatsapp' => 'nullable|boolean',
            'days_before' => 'nullable|array',
            'days_before.*' => 'integer|min:0|max:365',
            'hours_before' => 'nullable|integer|min:1|max:48',
            'project_ids' => 'nullable|array',
            'project_ids.*' => ['integer', Rule::in($activeProjectIds)],
            'remind_intervals' => 'nullable|array',
            'remind_intervals.*' => ['string', Rule::in($remindOptionKeys)],
            'in_app_user_ids' => 'nullable|array',
            'in_app_user_ids.*' => ['integer', Rule::in($allowedUserIds)],
            'email_user_ids' => 'nullable|array',
            'email_user_ids.*' => ['integer', Rule::in($allowedUserIds)],
            'whatsapp_user_ids' => 'nullable|array',
            'whatsapp_user_ids.*' => $waTemplateBound
                ? ['integer', Rule::in($whatsappCapableIds)]
                : ['integer', Rule::in($allowedUserIds)],
            'emails' => 'nullable|array',
            'emails.*' => 'nullable|string|max:255',
            'email_account_id' => ['nullable', Rule::in(array_merge(['', '0', 0], $accountIds))],
            'whatsapp_connection_id' => ['nullable', Rule::in(array_merge(['', '0', 0], $whatsappConnectionIds))],
            'statuses' => 'nullable|array',
            'statuses.*' => ['string', Rule::in($typeDef['status_options'] ?? [])],
        ]);

        $config = is_array($notificationRule->config) ? $notificationRule->config : ($typeDef['default_config'] ?? []);
        $configUi = (string) ($typeDef['config_ui'] ?? '');
        $channels = [];
        $buckets = RecipientBuckets::normalize([]);

        if ($riderDirect) {
            $wantEmail = $emailEntitled && $request->boolean('channel_email');
            $wantWhatsapp = $whatsappEntitled && $request->boolean('channel_whatsapp');
            if ($wantEmail) {
                $channels[] = 'email';
            }
            if ($wantWhatsapp) {
                $channels[] = 'whatsapp';
            }

            if ($enabled && $channels === []) {
                throw ValidationException::withMessages([
                    'channel_whatsapp' => __('Enable Email and/or WhatsApp before enabling this rule.'),
                ]);
            }

            if ($wantWhatsapp) {
                if ($whatsappConnectionIds === []) {
                    throw ValidationException::withMessages([
                        'whatsapp_connection_id' => __('No WhatsApp numbers are available for this company.'),
                    ]);
                }
                if (! $waTemplateBound) {
                    throw ValidationException::withMessages([
                        'channel_whatsapp' => __('Bind the upcoming duty WhatsApp template before enabling WhatsApp.'),
                    ]);
                }
                $connectionId = isset($validated['whatsapp_connection_id']) && $validated['whatsapp_connection_id'] !== ''
                    ? (int) $validated['whatsapp_connection_id']
                    : 0;
                if ($connectionId <= 0) {
                    throw ValidationException::withMessages([
                        'whatsapp_connection_id' => __('Select a WhatsApp number to send from.'),
                    ]);
                }
                $config['whatsapp_connection_id'] = $connectionId;
            } else {
                unset($config['whatsapp_connection_id']);
            }

            if ($wantEmail) {
                if (! array_key_exists('email_account_id', $validated) || $validated['email_account_id'] === null || $validated['email_account_id'] === '') {
                    throw ValidationException::withMessages([
                        'email_account_id' => __('Select a sender email for Email notifications.'),
                    ]);
                }
                $config['email_account_id'] = (int) $validated['email_account_id'];
            } else {
                unset($config['email_account_id']);
            }

            unset($config['display_banner'], $config['whatsapp_template_id'], $config['template_name'], $config['template_language']);
            // Mark that channel toggles were set by the user (never auto-on from defaults).
            $config['channels_configured'] = true;

            // Optional staff in-app inbox copies (rider WhatsApp/email stay rider-direct).
            $buckets = RecipientBuckets::normalize([
                'in_app_user_ids' => $inAppEntitled ? ($validated['in_app_user_ids'] ?? []) : [],
                'email_user_ids' => [],
                'whatsapp_user_ids' => [],
                'emails' => [],
            ]);
        } else {
            $existingBuckets = RecipientBuckets::normalize(
                is_array($notificationRule->recipient_config) ? $notificationRule->recipient_config : []
            );
            $whatsappUserIds = ! $whatsappEntitled
                ? []
                : ($waTemplateBound
                    ? ($validated['whatsapp_user_ids'] ?? [])
                    : ($validated['whatsapp_user_ids'] ?? $existingBuckets['whatsapp_user_ids']));

            $buckets = RecipientBuckets::normalize([
                'in_app_user_ids' => $inAppEntitled ? ($validated['in_app_user_ids'] ?? []) : [],
                'email_user_ids' => $emailEntitled ? ($validated['email_user_ids'] ?? []) : [],
                'whatsapp_user_ids' => $whatsappUserIds,
                'emails' => $emailEntitled ? ($validated['emails'] ?? []) : [],
            ]);

            if ($emailEntitled && $request->filled('emails_text')) {
                $raw = preg_split('/\s+/', (string) $request->input('emails_text'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $buckets = RecipientBuckets::normalize(array_merge($buckets, [
                    'emails' => array_merge($buckets['emails'], $raw),
                ]));
            }

            if ($enabled && ! RecipientBuckets::hasAnyRecipient($buckets)) {
                throw ValidationException::withMessages([
                    'in_app_user_ids' => __('Select at least one recipient before enabling this rule.'),
                ]);
            }

            if ($emailEntitled) {
                if (! array_key_exists('email_account_id', $validated) || $validated['email_account_id'] === null || $validated['email_account_id'] === '') {
                    unset($config['email_account_id']);
                } else {
                    $config['email_account_id'] = (int) $validated['email_account_id'];
                }
            }

            if ($whatsappEntitled) {
                if (! array_key_exists('whatsapp_connection_id', $validated) || $validated['whatsapp_connection_id'] === null || $validated['whatsapp_connection_id'] === '') {
                    unset($config['whatsapp_connection_id']);
                } else {
                    $config['whatsapp_connection_id'] = (int) $validated['whatsapp_connection_id'];
                }
                unset($config['whatsapp_template_id'], $config['template_name'], $config['template_language']);
            }

            $config['display_banner'] = $displayBanner;
        }

        if ($configUi === 'hours_before_projects') {
            $config['hours_before'] = max(1, (int) ($validated['hours_before'] ?? ($typeDef['default_config']['hours_before'] ?? 2)));
            $projects = array_values(array_unique(array_map('intval', $validated['project_ids'] ?? [])));
            $projects = array_values(array_intersect($projects, $activeProjectIds));
            $config['project_ids'] = $projects;
        } elseif (($typeDef['trigger'] ?? null) === 'scheduled' && array_key_exists('days_before', $validated)) {
            $days = array_values(array_unique(array_map('intval', $validated['days_before'] ?? [])));
            sort($days);
            $config['days_before'] = $days !== [] ? $days : [3];
        }

        if (! empty($typeDef['remind_options'])) {
            $intervals = array_values(array_unique(array_map('strval', $validated['remind_intervals'] ?? [])));
            $intervals = array_values(array_intersect($intervals, $remindOptionKeys));
            $config['remind_intervals'] = $intervals !== []
                ? $intervals
                : ($typeDef['default_config']['remind_intervals'] ?? ['once']);
        }

        if (! empty($typeDef['status_options'])) {
            $statuses = array_values(array_unique(array_map('strval', $validated['statuses'] ?? [])));
            $allowedStatuses = $typeDef['status_options'];
            $statuses = array_values(array_intersect($statuses, $allowedStatuses));
            $config['statuses'] = $statuses !== []
                ? $statuses
                : ($typeDef['default_config']['statuses'] ?? ['Issued']);
        }

        $updatePayload = [
            'enabled' => $enabled,
            'config' => $config,
            'recipient_config' => $buckets,
        ];
        if ($riderDirect) {
            $updatePayload['channels'] = $channels;
        }

        $ruleService->updateRule($notificationRule, $updatePayload);

        $returnModule = trim((string) $request->input('return_module', ''));
        $returnModule = preg_replace('/[^a-zA-Z0-9_-]/', '', $returnModule) ?: null;

        return redirect()
            ->route(
                'settings-panel.notification-rules.index',
                array_filter(['module' => $returnModule])
            )
            ->with('success', __('Notification rule updated.'));
    }

    public function availableChannels(string $company_slug)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $companyId = (int) CompanyContext::id();

        return response()->json([
            'channels' => CompanyNotificationChannels::enabledFor($companyId),
        ]);
    }

    /**
     * Users who can access the notification's module (view permission / admin),
     * or who match the type's default role/permission strategies when no module tree exists.
     *
     * @param  Collection<int, User>  $users
     * @param  array<string, array<string, mixed>>  $moduleTypes
     * @return Collection<int, User>
     */
    private function usersWithModuleAccess(Collection $users, string $moduleKey, array $moduleTypes): Collection
    {
        $entityKey = RoleFieldAccess::entityKeyFromModuleKey($moduleKey);
        if ($entityKey !== null) {
            return $users
                ->filter(fn (User $user) => RoleFieldAccess::userCanAccessModule($entityKey, $user))
                ->values();
        }

        $roles = [];
        $permissions = [];
        foreach ($moduleTypes as $typeDef) {
            $strategies = $typeDef['default_recipient_config']['strategies'] ?? [];
            if (! is_array($strategies)) {
                continue;
            }
            foreach ($strategies as $strategy) {
                $strategy = (string) $strategy;
                if (str_starts_with($strategy, 'role:')) {
                    $roles[] = substr($strategy, 5);
                } elseif (str_starts_with($strategy, 'permission:')) {
                    $permissions[] = substr($strategy, 11);
                }
            }
        }
        $roles = array_values(array_unique(array_filter($roles)));
        $permissions = array_values(array_unique(array_filter($permissions)));

        if ($roles === [] && $permissions === []) {
            return $users->values();
        }

        return $users->filter(function (User $user) use ($roles, $permissions) {
            try {
                if ($user->isAdmin()) {
                    return true;
                }
            } catch (\Throwable $e) {
                // fall through
            }

            if ($roles !== []) {
                try {
                    if ($user->hasAnyRole($roles)) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    // fall through
                }
            }

            foreach ($permissions as $permission) {
                if (RoleFieldAccess::userCan($permission, $user)) {
                    return true;
                }
            }

            return false;
        })->values();
    }
}
