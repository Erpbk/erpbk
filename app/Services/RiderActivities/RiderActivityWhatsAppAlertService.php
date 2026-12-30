<?php

namespace App\Services\RiderActivities;

use App\Models\Company;
use App\Models\Customers;
use App\Models\liveactivities;
use App\Models\NotificationDelivery;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Models\WhatsAppTemplate;
use App\Services\Attendance\RiderRosterService;
use App\Services\Notifications\CompanyNotificationChannels;
use App\Services\WhatsApp\Context\WhatsAppContextBuilderRegistry;
use App\Services\WhatsApp\WhatsAppTemplateBindingService;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\AppTimezone;
use App\Support\CompanyContext;
use App\Support\PhoneNumber;
use App\Support\WhatsApp\WhatsAppSendContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RiderActivityWhatsAppAlertService
{
    public const LIVE_LATE_TRIGGER = 'rider_activity:late';

    public const LIVE_LATE_GRACE_MINUTES = 15;

    /** @var list<string> */
    private const LIVE_BLOCK_ROSTER_VALUES = ['Week off', 'Accident', 'Suspended', 'Absent'];

    /** @var list<string> */
    public const LIVE_LATE_REQUIRED_INJECTS = [
        'rider_name',
        'rider_code',
        'duty_date',
        'duty_time',
        'hours',
        'fleet_supervisor',
        'company_name',
    ];

    public function __construct(
        private readonly RiderActivityInsightCardsService $insights,
        private readonly WhatsAppTemplateBindingService $bindings,
        private readonly WhatsAppContextBuilderRegistry $contexts,
        private readonly WhatsAppTemplateInjector $injector,
        private readonly LiveManualUpdateService $liveManual,
        private readonly RiderRosterService $roster
    ) {
    }

    /**
     * Build filter payload for one alert type using the submitted parameters.
     *
     * @return array{
     *   mode: string,
     *   alert_type: string,
     *   date: string|null,
     *   types: array<string, list<array<string, mixed>>>,
     *   bindings: array<string, array<string, mixed>>,
     *   params: array<string, mixed>
     * }
     */
    public function filterPayload(Request $request, string $mode = 'activities'): array
    {
        $mode = in_array($mode, ['activities', 'summary', 'live'], true) ? $mode : 'activities';
        $typeDefs = $this->alertTypeDefs($mode);
        $validKeys = collect($typeDefs)->pluck('key')->all();
        $alertType = trim((string) $request->input('alert_type', ''));
        if ($alertType === '' || ! in_array($alertType, $validKeys, true)) {
            $alertType = (string) ($validKeys[0] ?? 'abs');
        }

        $projectId = $request->filled('project_id')
            ? (int) $request->input('project_id')
            : ($request->filled('customer_id') ? (int) $request->input('customer_id') : null);
        $supervisor = trim((string) $request->input('fleet_supervisor', ''));
        $hoursTarget = (float) ($request->input('hours_target') ?: RiderActivityInsightCardsService::HOURS_TARGET);
        $ordersTarget = (int) ($request->input('orders_target') ?: RiderActivityInsightCardsService::ORDERS_TARGET);
        $daysThreshold = max(1, (int) ($request->input('days_threshold') ?: RiderActivityInsightCardsService::ABSENT_DAYS_THRESHOLD));
        $companyId = (int) (CompanyContext::id() ?? 0);
        // Live alerts are always for today; activities/summary date filter max is yesterday.
        $alertDate = $mode === 'live'
            ? AppTimezone::nowForCompany($companyId > 0 ? $companyId : null)->copy()->startOfDay()
            : $this->parseAlertDate($request->input('alert_date'));

        $companyName = $companyId > 0
            ? (string) (Company::query()->whereKey($companyId)->value('name') ?? '')
            : '';

        $resolved = $this->resolveRidersForAlert(
            $mode,
            $alertType,
            $projectId,
            $supervisor !== '' ? $supervisor : null,
            $daysThreshold,
            $hoursTarget,
            $ordersTarget,
            $alertDate
        );

        $referenceDate = $resolved['reference_date'];
        $matched = $resolved['rows']; // list of [id, days_absent?, hours?, orders?]
        $alertDateIso = $alertDate?->toDateString() ?? $referenceDate;
        $includeAlreadySent = in_array(
            strtolower((string) $request->input('include_already_sent', '0')),
            ['1', 'true', 'yes'],
            true
        );

        $riderIds = array_values(array_unique(array_map(fn ($r) => (int) $r['id'], $matched)));
        $trigger = 'rider_activity:'.$alertType;
        $shiftStarts = $this->shiftStartsFromMatched($matched);
        $alreadySentIds = ($companyId > 0 && $riderIds !== [])
            ? $this->alreadySentRiderIds(
                $companyId,
                $trigger,
                $riderIds,
                $alertDateIso,
                $projectId,
                $supervisor !== '' ? $supervisor : null,
                $shiftStarts
            )
            : [];
        $alreadySentSet = array_fill_keys($alreadySentIds, true);
        $excludedAlreadySent = 0;

        if (! $includeAlreadySent && $alreadySentSet !== []) {
            $before = count($matched);
            $matched = array_values(array_filter(
                $matched,
                fn ($r) => ! isset($alreadySentSet[(int) $r['id']])
            ));
            $excludedAlreadySent = $before - count($matched);
            $riderIds = array_values(array_unique(array_map(fn ($r) => (int) $r['id'], $matched)));
        }

        $riders = $riderIds === []
            ? collect()
            : Riders::query()
                ->whereIn('id', $riderIds)
                ->get([
                    'id', 'rider_id', 'name', 'fleet_supervisor', 'customer_id',
                    'personal_contact', 'company_contact', 'image_name',
                ])
                ->keyBy('id');

        $customerIds = $riders->pluck('customer_id')->filter()->unique()->values()->all();
        $projectNames = $customerIds === []
            ? collect()
            : Customers::query()->whereIn('id', $customerIds)->pluck('name', 'id');

        $lastWorked = $this->insights->lastWorkedMap($riderIds);

        $bindings = [];
        $typesPayload = [];
        $template = null;
        $triggerKeys = array_map(fn ($type) => 'rider_activity:'.$type['key'], $typeDefs);
        $resolvedBindings = $this->bindings->resolveMany($triggerKeys);
        foreach ($typeDefs as $type) {
            $typeTrigger = 'rider_activity:'.$type['key'];
            $bindingResolved = $resolvedBindings[$typeTrigger] ?? [
                'ready' => false,
                'message' => null,
                'template' => null,
            ];
            $boundTemplate = ($bindingResolved['ready'] ?? false) && ($bindingResolved['template'] instanceof WhatsAppTemplate)
                ? $bindingResolved['template']
                : null;
            if (
                $typeTrigger === self::LIVE_LATE_TRIGGER
                && $boundTemplate
                && ! $this->injector->hasFullyMappedVariables($boundTemplate, self::LIVE_LATE_REQUIRED_INJECTS)
            ) {
                $boundTemplate = null;
                $bindingResolved['ready'] = false;
                $bindingResolved['message'] = 'Map every late_for_duty variable in Admin → WhatsApp Templates before sending.';
            }
            $bindings[$type['key']] = [
                'trigger' => $typeTrigger,
                'bound' => $boundTemplate !== null,
                'template_id' => $boundTemplate?->id,
                'template_label' => $boundTemplate?->displayLabel(),
                'message' => $bindingResolved['message'] ?? null,
                'body_preview' => $boundTemplate?->body_preview,
            ];
            $typesPayload[$type['key']] = [];
        }
        $template = ! empty($bindings[$alertType]['bound'])
            ? (($resolvedBindings[$trigger]['template'] ?? null) instanceof WhatsAppTemplate
                ? $resolvedBindings[$trigger]['template']
                : null)
            : null;

        $rows = [];
        foreach ($matched as $meta) {
            $rider = $riders->get((int) $meta['id']);
            if (! $rider) {
                continue;
            }
            $row = $this->riderRow(
                $rider,
                $lastWorked,
                $companyName,
                $referenceDate,
                isset($meta['days_absent']) ? (int) $meta['days_absent'] : $daysThreshold,
                (string) ($projectNames[(int) ($rider->customer_id ?? 0)] ?? '')
            );
            if (isset($meta['hours'])) {
                $row['hours'] = (string) $meta['hours'];
            }
            if (isset($meta['orders'])) {
                $row['orders'] = (string) $meta['orders'];
            }
            if (isset($meta['duty_date'])) {
                $row['duty_date'] = (string) $meta['duty_date'];
            }
            if (isset($meta['duty_time'])) {
                $row['duty_time'] = (string) $meta['duty_time'];
            }
            if (isset($meta['shift_start'])) {
                $row['shift_start'] = (string) $meta['shift_start'];
            }
            if (in_array($alertType, ['hrs'], true)) {
                $row['target'] = (string) $hoursTarget;
            } elseif (in_array($alertType, ['ord'], true)) {
                $row['target'] = (string) $ordersTarget;
            }
            $rows[] = $this->withPreview($row, $trigger, $template, $companyName);
        }
        usort($rows, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        $typesPayload[$alertType] = $rows;

        return [
            'mode' => $mode,
            'alert_type' => $alertType,
            'date' => $referenceDate,
            'types' => $typesPayload,
            'bindings' => $bindings,
            'excluded_already_sent' => $excludedAlreadySent,
            'params' => [
                'project_id' => $projectId,
                'fleet_supervisor' => $supervisor !== '' ? $supervisor : null,
                'hours_target' => $hoursTarget,
                'orders_target' => $ordersTarget,
                'days_threshold' => $daysThreshold,
                'alert_date' => $alertDateIso,
            ],
        ];
    }

    /**
     * Stable fingerprint for one rider-activity alert send (company + trigger + rider + params).
     */
    public function alertDedupeKey(
        int $companyId,
        string $triggerKey,
        int $riderId,
        ?string $alertDate,
        ?int $projectId = null,
        ?string $supervisor = null,
        ?string $shiftStart = null
    ): string {
        $parts = [
            (string) $companyId,
            $triggerKey,
            (string) $riderId,
            (string) ($alertDate ?: ''),
            (string) ($projectId ?: 0),
            mb_strtolower(trim((string) ($supervisor ?? ''))),
        ];
        $shiftStart = trim((string) ($shiftStart ?? ''));
        if ($shiftStart !== '') {
            $parts[] = $shiftStart;
        }

        return hash('sha256', implode('|', $parts));
    }

    /**
     * @param  list<int>  $riderIds
     * @param  array<int, string>  $shiftStartByRider
     * @return list<int>
     */
    public function alreadySentRiderIds(
        int $companyId,
        string $triggerKey,
        array $riderIds,
        ?string $alertDate,
        ?int $projectId = null,
        ?string $supervisor = null,
        array $shiftStartByRider = []
    ): array {
        $riderIds = array_values(array_unique(array_filter(array_map('intval', $riderIds))));
        if ($companyId <= 0 || $riderIds === [] || $triggerKey === '') {
            return [];
        }

        $keyByRider = [];
        foreach ($riderIds as $riderId) {
            $keyByRider[$riderId] = $this->alertDedupeKey(
                $companyId,
                $triggerKey,
                $riderId,
                $alertDate,
                $projectId,
                $supervisor,
                $shiftStartByRider[$riderId] ?? null
            );
        }

        // Treat in-flight (pending) the same as sent so Filter/Send cannot double-queue.
        $sentKeys = NotificationDelivery::query()
            ->where('company_id', $companyId)
            ->where('channel', CompanyNotificationChannels::CHANNEL_WHATSAPP)
            ->whereIn('status', [
                NotificationDelivery::STATUS_SENT,
                NotificationDelivery::STATUS_PENDING,
            ])
            ->where('provider_response->source', 'rider_activity_alert')
            ->whereIn('provider_response->dedupe_key', array_values($keyByRider))
            ->pluck('provider_response')
            ->map(fn ($payload) => is_array($payload) ? (string) ($payload['dedupe_key'] ?? '') : '')
            ->filter()
            ->unique()
            ->all();

        if ($sentKeys === []) {
            return [];
        }

        $sentKeySet = array_fill_keys($sentKeys, true);
        $out = [];
        foreach ($keyByRider as $riderId => $key) {
            if (isset($sentKeySet[$key])) {
                $out[] = (int) $riderId;
            }
        }

        return $out;
    }

    public function hasAlreadySentAlert(
        int $companyId,
        string $triggerKey,
        int $riderId,
        ?string $alertDate,
        ?int $projectId = null,
        ?string $supervisor = null,
        ?string $shiftStart = null
    ): bool {
        $shiftStarts = $shiftStart !== null && trim($shiftStart) !== ''
            ? [$riderId => trim($shiftStart)]
            : [];

        return $this->alreadySentRiderIds(
            $companyId,
            $triggerKey,
            [$riderId],
            $alertDate,
            $projectId,
            $supervisor,
            $shiftStarts
        ) !== [];
    }

    /**
     * @return array{ready: bool, message?: string, template?: WhatsAppTemplate|null, connection_id?: int|null}
     */
    public function lateForDutyCount(Request $request): int
    {
        $projectId = $request->filled('project_id')
            ? (int) $request->input('project_id')
            : ($request->filled('customer_id') ? (int) $request->input('customer_id') : null);
        $supervisor = trim((string) $request->input('fleet_supervisor', ''));
        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $activeRiders = $this->activeRidersScoped($projectId, $supervisor !== '' ? $supervisor : null);

        return count($this->filterLateForDuty($activeRiders, $companyId));
    }

    /**
     * Rebuild late-for-duty inject fields when a failed send has no stored snapshot.
     *
     * @return array<string, mixed>
     */
    public function lateRetrySnapshot(int $riderId): array
    {
        $rider = Riders::query()->find($riderId);
        if (! $rider) {
            return [];
        }

        $companyId = (int) ($rider->company_id ?: (CompanyContext::id() ?? 0)) ?: null;
        $companyName = $companyId
            ? (string) (Company::query()->whereKey($companyId)->value('name') ?? '')
            : '';
        $matched = $this->filterLateForDuty(collect([$rider]), $companyId);
        $meta = $matched[0] ?? $this->lateDutyFieldsForRider($rider, $companyId);
        $phoneRaw = $rider->company_contact ?: $rider->personal_contact;
        $phone = PhoneNumber::toWhatsAppDigits(is_string($phoneRaw) ? $phoneRaw : null);

        return array_merge([
            'id' => (int) $rider->id,
            'code' => (string) ($rider->rider_id ?? $rider->id),
            'name' => (string) $rider->name,
            'sup' => (string) ($rider->fleet_supervisor ?? ''),
            'phone' => PhoneNumber::isValidWhatsAppDigits($phone) ? $phone : '',
            'company_name' => $companyName,
        ], is_array($meta) ? $meta : []);
    }

    public function resolveLiveLateTemplate(): array
    {
        $resolved = $this->bindings->resolve(self::LIVE_LATE_TRIGGER);
        $template = ($resolved['template'] ?? null) instanceof WhatsAppTemplate
            ? $resolved['template']
            : null;

        if (! ($resolved['ready'] ?? false) || ! $template) {
            return $resolved;
        }

        if (! $this->injector->hasFullyMappedVariables($template, self::LIVE_LATE_REQUIRED_INJECTS)) {
            return [
                'ready' => false,
                'message' => 'Map every late_for_duty variable in Admin → WhatsApp Templates before sending.',
                'binding' => $resolved['binding'] ?? null,
                'template' => $template,
                'connection_id' => $resolved['connection_id'] ?? null,
            ];
        }

        return $resolved;
    }

    /**
     * @return list<array{key: string, label: string, match: list<string>}>
     */
    public function alertTypeDefs(string $mode): array
    {
        return match ($mode) {
            'live' => [
                ['key' => 'late', 'label' => 'Late for duty', 'match' => ['late']],
            ],
            'summary' => [
                ['key' => 'off', 'label' => 'Not working', 'match' => ['off']],
                ['key' => 'hrs', 'label' => 'Less than 10 hours', 'match' => ['low_hours', 'hrs']],
                ['key' => 'ord', 'label' => 'Less than 15 orders', 'match' => ['low_orders', 'ord']],
            ],
            default => [
                ['key' => 'abs', 'label' => 'Absent', 'match' => ['abs']],
                ['key' => 'off', 'label' => 'Not working', 'match' => ['off']],
                ['key' => 'hrs', 'label' => 'Duty hours not completed', 'match' => ['low_hours', 'hrs']],
                ['key' => 'ord', 'label' => 'Daily target not met', 'match' => ['low_orders', 'ord']],
            ],
        };
    }

    public function buildContextForRider(array $riderRow, string $companyName = '', string $triggerKey = 'rider_activity:abs'): ?WhatsAppSendContext
    {
        return $this->contexts->build($triggerKey, [
            'rider' => $riderRow,
            'company_name' => $companyName !== '' ? $companyName : ($riderRow['company_name'] ?? null),
        ]);
    }

    /**
     * @return array{reference_date: string|null, rows: list<array<string, mixed>>}
     */
    private function resolveRidersForAlert(
        string $mode,
        string $alertType,
        ?int $projectId,
        ?string $supervisor,
        int $daysThreshold,
        float $hoursTarget,
        int $ordersTarget,
        ?Carbon $alertDate = null
    ): array {
        $activeRiders = $this->activeRidersScoped($projectId, $supervisor);
        $activeIds = $activeRiders->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($mode === 'live') {
            $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
            $reference = AppTimezone::nowForCompany($companyId)->copy()->startOfDay();

            return [
                'reference_date' => $reference->toDateString(),
                'rows' => $alertType === 'late'
                    ? $this->filterLateForDuty($activeRiders, $companyId)
                    : [],
            ];
        }

        $usesAlertDate = in_array($alertType, ['abs', 'off', 'hrs', 'ord'], true);
        if ($usesAlertDate) {
            // Date filter max is yesterday; never resolve activities alerts against today/future.
            $yesterday = Carbon::yesterday()->startOfDay();
            $reference = $alertDate?->copy()->startOfDay() ?: $yesterday;
            if ($reference->greaterThan($yesterday)) {
                $reference = $yesterday->copy();
            }
        } else {
            $reference = $this->insights->resolveReferenceDate(request());
            $yesterday = Carbon::yesterday()->startOfDay();
            if ($reference->greaterThan($yesterday)) {
                $reference = $yesterday->copy();
            }
        }
        $refStr = $reference->toDateString();
        $byRider = $this->dayActivityByRider($reference, false, $activeIds);
        $needsLastWorked = in_array($alertType, ['abs', 'off'], true);
        $lastWorked = $needsLastWorked
            ? $this->insights->lastWorkedMap($activeIds)
            : collect();

        if ($alertType === 'abs') {
            $rows = [];
            foreach ($activeRiders as $rider) {
                $id = (int) $rider->id;
                $worked = (($byRider[$id]->login_hr ?? 0) > 0) || (($byRider[$id]->delivered_orders ?? 0) > 0);
                if ($worked) {
                    continue;
                }
                $days = $this->daysOff($lastWorked->get($id), $reference);
                $rows[] = ['id' => $id, 'days_absent' => max(1, $days)];
            }

            return ['reference_date' => $refStr, 'rows' => $rows];
        }

        if ($alertType === 'off') {
            $minDays = $daysThreshold;
            $rows = [];
            foreach ($activeRiders as $rider) {
                $id = (int) $rider->id;
                $days = $this->daysOff($lastWorked->get($id), $reference);
                if ($days < $minDays) {
                    continue;
                }
                $rows[] = ['id' => $id, 'days_absent' => $days];
            }

            return ['reference_date' => $refStr, 'rows' => $rows];
        }

        if ($alertType === 'hrs') {
            return [
                'reference_date' => $refStr,
                'rows' => $this->filterLowHours($activeRiders, $byRider, $hoursTarget),
            ];
        }

        if ($alertType === 'ord') {
            return [
                'reference_date' => $refStr,
                'rows' => $this->filterLowOrders($activeRiders, $byRider, $ordersTarget),
            ];
        }

        return ['reference_date' => $refStr, 'rows' => []];
    }

    /**
     * @param  Collection<int, Riders>  $activeRiders
     * @param  array<int, object>  $byRider
     * @return list<array<string, mixed>>
     */
    private function filterLowHours(Collection $activeRiders, array $byRider, float $hoursTarget): array
    {
        $rows = [];
        foreach ($activeRiders as $rider) {
            $id = (int) $rider->id;
            $hours = (float) ($byRider[$id]->login_hr ?? 0);
            $orders = (int) ($byRider[$id]->delivered_orders ?? 0);
            if ($hours <= 0 || $hours >= $hoursTarget) {
                continue;
            }
            $rows[] = ['id' => $id, 'hours' => $hours, 'orders' => $orders];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Riders>  $activeRiders
     * @param  array<int, object>  $byRider
     * @return list<array<string, mixed>>
     */
    private function filterLowOrders(Collection $activeRiders, array $byRider, int $ordersTarget): array
    {
        $rows = [];
        foreach ($activeRiders as $rider) {
            $id = (int) $rider->id;
            $hours = (float) ($byRider[$id]->login_hr ?? 0);
            $orders = (int) ($byRider[$id]->delivered_orders ?? 0);
            if ($hours <= 0 || $orders >= $ordersTarget) {
                continue;
            }
            $rows[] = ['id' => $id, 'orders' => $orders, 'hours' => $hours];
        }

        return $rows;
    }

    private function parseAlertDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            $date = Carbon::parse(trim($value))->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
        $yesterday = Carbon::yesterday()->startOfDay();
        // Activities/summary date filter may not be today or later.
        if ($date->greaterThan($yesterday)) {
            return $yesterday;
        }

        return $date;
    }

    private function daysOff(mixed $lastWorkedRaw, Carbon $referenceDate): int
    {
        if (! $lastWorkedRaw) {
            return 99;
        }
        try {
            $lastDate = Carbon::parse($lastWorkedRaw)->startOfDay();
        } catch (\Throwable $e) {
            return 99;
        }
        if ($lastDate->equalTo($referenceDate)) {
            return 0;
        }

        return max(1, (int) $lastDate->diffInDays($referenceDate));
    }

    /**
     * @return array<int, object{rider_id:int,login_hr:float,delivered_orders:int}>
     */
    /**
     * @param  list<int>|null  $riderIds
     * @return array<int, object>
     */
    private function dayActivityByRider(Carbon $date, bool $live, ?array $riderIds = null): array
    {
        if (is_array($riderIds) && $riderIds === []) {
            return [];
        }

        $query = $live
            ? liveactivities::query()->whereDate('date', $date->toDateString())
            : RiderActivities::query()->whereDate('date', $date->toDateString());

        $query->whereNotNull('rider_id');
        if (is_array($riderIds)) {
            $query->whereIn('rider_id', $riderIds);
        }

        $rows = $query->get(['id', 'rider_id', 'customer_id', 'login_hr', 'delivered_orders']);
        $currentProjectByRider = Riders::query()
            ->whereIn('id', $rows->pluck('rider_id')->unique()->filter()->all() ?: [0])
            ->pluck('customer_id', 'id');

        $out = [];
        foreach ($rows->groupBy('rider_id') as $riderId => $group) {
            $wanted = (int) ($currentProjectByRider[(int) $riderId] ?? 0);
            $picked = $group->first(function ($row) use ($wanted) {
                $rowProject = (int) ($row->customer_id ?? 0);

                return $wanted > 0 && $rowProject === $wanted;
            }) ?? $group->first(function ($row) use ($wanted) {
                $rowProject = (int) ($row->customer_id ?? 0);

                return $wanted <= 0 || $rowProject <= 0;
            });
            if (! $picked) {
                continue;
            }
            $out[(int) $riderId] = (object) [
                'rider_id' => (int) $riderId,
                'login_hr' => (float) ($picked->login_hr ?? 0),
                'delivered_orders' => (int) ($picked->delivered_orders ?? 0),
            ];
        }

        return $out;
    }

    /**
     * @return Collection<int, Riders>
     */
    private function activeRidersScoped(?int $projectId, ?string $supervisor): Collection
    {
        $query = Riders::query();
        Riders::applyCurrentStatusFilter($query, 'Active');
        if ($projectId) {
            $query->where('customer_id', $projectId);
        }
        if ($supervisor) {
            $query->where('fleet_supervisor', $supervisor);
        }

        return $query->get(['id', 'customer_id', 'fleet_supervisor', 'name', 'rider_id', 'company_id', 'branch_id']);
    }

    /**
     * @param  Collection<int, Riders>  $activeRiders
     * @return list<array<string, mixed>>
     */
    private function filterLateForDuty(Collection $activeRiders, ?int $companyId): array
    {
        if ($activeRiders->isEmpty()) {
            return [];
        }

        $riderProjectMap = [];
        foreach ($activeRiders as $rider) {
            $riderProjectMap[(int) $rider->id] = $rider->customer_id ? (int) $rider->customer_id : null;
        }

        $dutyToday = [];
        $dutyYesterday = [];
        $shiftsToday = [];
        $shiftsYesterday = [];
        $projects = [];
        foreach ($riderProjectMap as $riderId => $projectId) {
            $projects[(int) ($projectId ?? 0)][] = (int) $riderId;
        }
        foreach ($projects as $projectId => $riderIds) {
            $subset = [];
            foreach ($riderIds as $riderId) {
                $subset[$riderId] = $projectId > 0 ? $projectId : null;
            }
            $projectToday = $projectId > 0
                ? AppTimezone::now(AppTimezone::forProject($projectId, $companyId))->copy()->startOfDay()
                : AppTimezone::nowForCompany($companyId)->copy()->startOfDay();
            $projectYesterday = $projectToday->copy()->subDay();
            $dutyToday += $this->roster->todayDutyByRider($subset, $projectToday, $companyId);
            $dutyYesterday += $this->roster->todayDutyByRider($subset, $projectYesterday, $companyId);
            $shiftsToday += $this->liveManual->rosterShiftsForRiders($riderIds, $subset, $projectToday, $companyId);
            $shiftsYesterday += $this->liveManual->rosterShiftsForRiders($riderIds, $subset, $projectYesterday, $companyId);
        }

        $dates = [];
        $nowByRider = [];
        foreach ($activeRiders as $rider) {
            $tz = AppTimezone::forRiderDuty($rider);
            $now = AppTimezone::now($tz);
            $nowByRider[(int) $rider->id] = $now;
            $dates[$now->toDateString()] = true;
            $dates[$now->copy()->subDay()->toDateString()] = true;
        }

        $liveByRiderDate = [];
        $dateList = array_keys($dates);
        $liveRows = liveactivities::query()
            ->whereIn('rider_id', array_keys($riderProjectMap))
            ->where(function ($q) use ($dateList) {
                foreach ($dateList as $i => $date) {
                    if ($i === 0) {
                        $q->whereDate('date', $date);
                    } else {
                        $q->orWhereDate('date', $date);
                    }
                }
            })
            ->orderBy('id')
            ->get([
                'id', 'rider_id', 'customer_id', 'date', 'login_hr', 'delivered_orders', 'login_at', 'logout_at', 'live_status',
                'online_minutes', 'online_saved_at', 'sessions_json', 'shifts', 'shift_attendance',
                'status_manual', 'orders_manual',
            ]);
        foreach ($liveRows as $row) {
            try {
                $date = Carbon::parse($row->date)->toDateString();
            } catch (\Throwable $e) {
                continue;
            }
            $wanted = (int) ($riderProjectMap[(int) $row->rider_id] ?? 0);
            $rowProject = (int) ($row->customer_id ?? 0);
            if ($wanted > 0 && $rowProject > 0 && $rowProject !== $wanted) {
                continue;
            }
            $liveByRiderDate[(int) $row->rider_id][$date] = $row;
        }

        $out = [];
        foreach ($activeRiders as $rider) {
            $matched = $this->lateMatchForRider(
                $rider,
                $nowByRider[(int) $rider->id],
                $dutyToday,
                $dutyYesterday,
                $shiftsToday,
                $shiftsYesterday,
                $liveByRiderDate
            );
            if ($matched !== null) {
                $out[] = $matched;
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lateDutyFieldsForRider(Riders $rider, ?int $companyId): ?array
    {
        $id = (int) $rider->id;
        $projectId = $rider->customer_id ? (int) $rider->customer_id : 0;
        $map = [$id => $projectId > 0 ? $projectId : null];
        $tz = AppTimezone::forRiderDuty($rider);
        $now = AppTimezone::now($tz);
        $today = $now->copy()->startOfDay();
        $yesterday = $today->copy()->subDay();
        $liveByRiderDate = [];
        $rows = liveactivities::query()
            ->where('rider_id', $id)
            ->where(function ($q) use ($today, $yesterday) {
                $q->whereDate('date', $today->toDateString())
                    ->orWhereDate('date', $yesterday->toDateString());
            })
            ->orderBy('id')
            ->get();
        foreach ($rows as $row) {
            try {
                $rowProject = (int) ($row->customer_id ?? 0);
                if ($projectId > 0 && $rowProject > 0 && $rowProject !== $projectId) {
                    continue;
                }
                $liveByRiderDate[$id][Carbon::parse($row->date)->toDateString()] = $row;
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $this->lateMatchForRider(
            $rider,
            $now,
            $this->roster->todayDutyByRider($map, $today, $companyId),
            $this->roster->todayDutyByRider($map, $yesterday, $companyId),
            $this->liveManual->rosterShiftsForRiders([$id], $map, $today, $companyId),
            $this->liveManual->rosterShiftsForRiders([$id], $map, $yesterday, $companyId),
            $liveByRiderDate,
            false
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $dutyToday
     * @param  array<int, array<string, mixed>>  $dutyYesterday
     * @param  array<int, list<array<string, mixed>>>  $shiftsToday
     * @param  array<int, list<array<string, mixed>>>  $shiftsYesterday
     * @param  array<int, array<string, liveactivities>>  $liveByRiderDate
     * @return array<string, mixed>|null
     */
    private function lateMatchForRider(
        Riders $rider,
        Carbon $now,
        array $dutyToday,
        array $dutyYesterday,
        array $shiftsToday,
        array $shiftsYesterday,
        array $liveByRiderDate,
        bool $requireLate = true
    ): ?array {
        $id = (int) $rider->id;
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $todayLive = $liveByRiderDate[$id][$today] ?? null;
        $yesterdayLive = $liveByRiderDate[$id][$yesterday] ?? null;

        $todayDuty = $this->rosterValue($dutyToday[$id] ?? null);
        $yesterdayDuty = $this->rosterValue($dutyYesterday[$id] ?? null);
        $todayEffective = $this->liveManual->effectiveShiftsForRow(
            $todayLive,
            $shiftsToday[$id] ?? [],
            $todayDuty
        );
        $yesterdayEffective = $this->liveManual->effectiveShiftsForRow(
            $yesterdayLive,
            $shiftsYesterday[$id] ?? [],
            $yesterdayDuty
        );

        $picked = $this->pickRunningDutyShift($todayEffective, $yesterdayEffective, $now);
        if ($picked === null) {
            return null;
        }

        $current = $picked['shift'];
        $fromYesterday = (bool) $picked['from_yesterday'];
        $shiftDate = $fromYesterday ? $yesterday : $today;
        $rosterValue = $fromYesterday ? $yesterdayDuty : $todayDuty;
        $live = $fromYesterday ? $yesterdayLive : $todayLive;
        if ($this->isBlockedLiveDuty($rosterValue)) {
            return null;
        }
        $manualStatus = strtolower(trim((string) ($live?->status_manual ?? '')));
        if (in_array($manualStatus, LiveManualUpdateService::BLOCK_STATUSES, true)) {
            return null;
        }
        if (($current['attendance'] ?? 'auto') === 'no') {
            return null;
        }

        $lateMinutes = $this->liveManual->minutesSinceShiftStart($current, $now);
        if ($requireLate && ($lateMinutes === null || $lateMinutes < self::LIVE_LATE_GRACE_MINUTES)) {
            return null;
        }
        $dutyShifts = $fromYesterday ? $yesterdayEffective : $todayEffective;
        if ($requireLate && $this->riderLoggedInForShift(
            [$todayLive, $yesterdayLive],
            $current,
            $now,
            $shiftDate,
            $this->isFirstShiftOfDay($dutyShifts, $current)
        )) {
            return null;
        }

        $shiftStart = (string) ($current['start'] ?? '');
        $hoursLate = $this->formatHoursLate((int) ($lateMinutes ?? 0));

        return [
            'id' => $id,
            'hours' => $hoursLate,
            'duty_date' => Carbon::parse($shiftDate)->format('d M Y'),
            'duty_time' => $this->liveManual->formatHmDisplay($shiftStart),
            'shift_start' => $shiftStart,
        ];
    }

    /**
     * Prefer today's running shift; after midnight, keep yesterday's overnight shift.
     *
     * @param  list<array<string, mixed>>  $todayShifts
     * @param  list<array<string, mixed>>  $yesterdayShifts
     * @return array{shift: array<string, mixed>, from_yesterday: bool}|null
     */
    public function pickRunningDutyShift(array $todayShifts, array $yesterdayShifts, Carbon $now): ?array
    {
        $current = $this->liveManual->runningShiftAt($todayShifts, $now);
        if ($current !== null) {
            return ['shift' => $current, 'from_yesterday' => false];
        }

        $yesterdayCurrent = $this->liveManual->runningShiftAt($yesterdayShifts, $now);
        if ($yesterdayCurrent !== null && $this->shiftIsOvernight($yesterdayCurrent)) {
            return ['shift' => $yesterdayCurrent, 'from_yesterday' => true];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $shift
     */
    public function shiftIsOvernight(array $shift): bool
    {
        if (! empty($shift['end_next_day'])) {
            return true;
        }
        $start = (string) ($shift['start'] ?? '');
        $end = (string) ($shift['end'] ?? '');

        return $start !== '' && $end !== '' && $end <= $start;
    }

    /**
     * @param  list<liveactivities|null>  $liveRows
     * @param  array<string, mixed>  $shift
     */
    public function riderLoggedInForShift(
        array $liveRows,
        array $shift,
        Carbon $now,
        string $shiftDate,
        bool $firstShiftOfDay
    ): bool {
        $shiftStart = $this->shiftStartAt($shift, $now, $shiftDate);
        $shiftEnd = $this->shiftEndAt($shift, $shiftStart);

        foreach ($liveRows as $row) {
            if (! $row) {
                continue;
            }
            if (strtolower((string) ($row->live_status ?? '')) !== 'online') {
                continue;
            }
            if ($this->liveRowCoversShift($row, $shift, $now, $shiftDate)) {
                return true;
            }
        }

        foreach ($liveRows as $row) {
            if (! $row) {
                continue;
            }
            if ($this->loginAtOnOrAfter($row->login_at ?? null, $shiftStart)) {
                return true;
            }
            if ($this->sessionsOverlapShift($row, $shiftStart, $shiftEnd, $now)) {
                return true;
            }
        }

        if (! $firstShiftOfDay) {
            return false;
        }

        foreach ($liveRows as $row) {
            if (! $row) {
                continue;
            }
            try {
                $rowDate = Carbon::parse($row->date)->toDateString();
            } catch (\Throwable $e) {
                $rowDate = '';
            }
            if ($rowDate !== '' && $rowDate !== $shiftDate) {
                continue;
            }
            if (((float) ($row->login_hr ?? 0)) > 0 || $this->liveManual->liveOnlineMinutes($row, $now) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $shift
     */
    private function liveRowCoversShift(liveactivities $row, array $shift, Carbon $now, string $shiftDate): bool
    {
        try {
            $rowDate = Carbon::parse($row->date)->toDateString();
        } catch (\Throwable $e) {
            $rowDate = '';
        }
        if ($rowDate === '' || $rowDate === $shiftDate) {
            return true;
        }

        return $this->shiftIsOvernight($shift)
            && $now->toDateString() !== $shiftDate
            && $rowDate === $now->toDateString();
    }

    /**
     * @param  list<array<string, mixed>>  $shifts
     * @param  array<string, mixed>  $current
     */
    public function isFirstShiftOfDay(array $shifts, array $current): bool
    {
        $currentStart = (string) ($current['start'] ?? '');
        foreach ($shifts as $shift) {
            $start = (string) ($shift['start'] ?? '');
            if ($start !== '' && $currentStart !== '' && $start < $currentStart) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>|null  $dutyMeta
     */
    private function rosterValue(?array $dutyMeta): ?string
    {
        $value = is_string($dutyMeta['value'] ?? null) ? trim((string) $dutyMeta['value']) : null;

        return $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $shift
     */
    private function shiftStartAt(array $shift, Carbon $now, string $shiftDate): Carbon
    {
        $start = Carbon::parse($shiftDate.' '.(string) ($shift['start'] ?? '00:00'), $now->getTimezone());
        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $startMin = ((int) $start->format('G')) * 60 + (int) $start->format('i');
        if ($this->shiftIsOvernight($shift) && $nowMin < $startMin && $now->toDateString() === $shiftDate) {
            return $start->copy()->subDay();
        }

        return $start;
    }

    /**
     * @param  array<string, mixed>  $shift
     */
    private function shiftEndAt(array $shift, Carbon $shiftStart): Carbon
    {
        $end = $shiftStart->copy()->setTimeFromTimeString((string) ($shift['end'] ?? '00:00'));
        if ($this->shiftIsOvernight($shift) || $end->lessThanOrEqualTo($shiftStart)) {
            $end->addDay();
        }

        return $end;
    }

    private function loginAtOnOrAfter(mixed $loginAt, Carbon $shiftStart): bool
    {
        if ($loginAt === null || $loginAt === '') {
            return false;
        }
        try {
            $at = $loginAt instanceof Carbon ? $loginAt->copy() : Carbon::parse($loginAt);
        } catch (\Throwable $e) {
            return false;
        }

        return $at->greaterThanOrEqualTo($shiftStart);
    }

    private function sessionsOverlapShift(liveactivities $row, Carbon $shiftStart, Carbon $shiftEnd, Carbon $now): bool
    {
        $sessions = $row->sessions_json;
        if (! is_array($sessions) || $sessions === []) {
            return false;
        }
        $rowDate = null;
        try {
            $rowDate = Carbon::parse($row->date)->toDateString();
        } catch (\Throwable $e) {
            $rowDate = $shiftStart->toDateString();
        }
        foreach ($sessions as $session) {
            if (! is_array($session)) {
                continue;
            }
            $login = $session['login'] ?? $session['start'] ?? null;
            $logout = $session['logout'] ?? $session['end'] ?? null;
            if ($login === null || $login === '') {
                continue;
            }
            try {
                $start = $this->sessionTimeOnDate((string) $login, $rowDate, $now);
                $end = ($logout !== null && $logout !== '')
                    ? $this->sessionTimeOnDate((string) $logout, $rowDate, $now)
                    : $now->copy();
            } catch (\Throwable $e) {
                continue;
            }
            if ($end->lessThan($start)) {
                $end->addDay();
            }
            if ($start->lt($shiftEnd) && $end->gt($shiftStart)) {
                return true;
            }
        }

        return false;
    }

    private function sessionTimeOnDate(string $value, string $date, Carbon $now): Carbon
    {
        if (preg_match('/\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return Carbon::parse($value, $now->getTimezone());
        }

        return Carbon::parse($date.' '.$value, $now->getTimezone());
    }

    private function isBlockedLiveDuty(?string $rosterValue): bool
    {
        if ($rosterValue === null || $rosterValue === '') {
            return false;
        }
        foreach (self::LIVE_BLOCK_ROSTER_VALUES as $blocked) {
            if (strcasecmp($rosterValue, $blocked) === 0) {
                return true;
            }
        }

        return false;
    }

    private function formatHoursLate(int $lateMinutes): string
    {
        $hours = round(max(0, $lateMinutes) / 60, 1);
        if (fmod($hours, 1.0) === 0.0) {
            return (string) (int) $hours;
        }

        return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');
    }

    /**
     * @param  list<array<string, mixed>>  $matched
     * @return array<int, string>
     */
    public function shiftStartsFromMatched(array $matched): array
    {
        $out = [];
        foreach ($matched as $row) {
            $id = (int) ($row['id'] ?? 0);
            $start = trim((string) ($row['shift_start'] ?? ''));
            if ($id > 0 && $start !== '') {
                $out[$id] = $start;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function withPreview(
        array $row,
        string $trigger,
        ?WhatsAppTemplate $template,
        string $companyName
    ): array {
        $row['preview_text'] = null;
        $row['preview_ok'] = false;
        $row['missing_injects'] = [];
        $row['missing_inject_labels'] = [];
        $row['preview_error'] = null;

        if (! $template) {
            return $row;
        }

        $context = $this->buildContextForRider($row, $companyName, $trigger);
        if (! $context) {
            $row['preview_error'] = 'Could not build message context for this rider.';

            return $row;
        }

        // Rider alerts fill blank injects with "-" so preview/send still work.
        $payload = $this->injector->previewPayload($template, $context, '-');
        $row['preview_ok'] = (bool) ($payload['ok'] ?? false);
        $row['preview_text'] = $payload['text'] ?? null;
        $row['missing_injects'] = $payload['missing_injects'] ?? [];
        $row['missing_inject_labels'] = $payload['missing_inject_labels'] ?? [];
        $row['preview_error'] = $payload['error'] ?? null;

        return $row;
    }

    /**
     * @param  Collection<int, object>|null  $lastWorked
     * @return array<string, mixed>
     */
    private function riderRow(
        $rider,
        $lastWorked,
        string $companyName,
        ?string $referenceDate,
        int $daysAbsent,
        string $projectName = ''
    ): array {
        $phoneRaw = $rider->company_contact ?: $rider->personal_contact;
        $phone = PhoneNumber::toWhatsAppDigits(is_string($phoneRaw) ? $phoneRaw : null);
        $last = $lastWorked?->get((int) $rider->id);
        $lastDate = $last ? date('d M Y', strtotime((string) $last)) : null;
        if ($last && $referenceDate) {
            try {
                $daysAbsent = max(1, (int) Carbon::parse($last)->startOfDay()
                    ->diffInDays(Carbon::parse($referenceDate)->startOfDay()));
            } catch (\Throwable $e) {
                // keep provided daysAbsent
            }
        }

        $initials = collect(preg_split('/\s+/', trim((string) $rider->name)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');

        $alertDateDisplay = null;
        if ($referenceDate) {
            try {
                $alertDateDisplay = Carbon::parse($referenceDate)->format('d M Y');
            } catch (\Throwable $e) {
                $alertDateDisplay = $referenceDate;
            }
        }

        $imageName = trim((string) ($rider->image_name ?? ''));
        $photo = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
            ? (storage_url('profile/'.$imageName) ?: null)
            : null;

        return [
            'id' => (int) $rider->id,
            'code' => (string) ($rider->rider_id ?? $rider->id),
            'name' => (string) $rider->name,
            'sup' => (string) ($rider->fleet_supervisor ?? ''),
            'project_name' => $projectName,
            'phone' => PhoneNumber::isValidWhatsAppDigits($phone) ? $phone : '',
            'ini' => $initials !== '' ? $initials : 'R',
            'photo' => $photo,
            'activities_url' => route('rider.activities', (int) $rider->id, absolute: false),
            'days_absent' => $daysAbsent,
            'last_date' => $lastDate ?: '—',
            'last_worked_date' => $lastDate,
            'alert_date' => $alertDateDisplay,
            'company_name' => $companyName,
        ];
    }
}
