<?php

namespace App\Services\RiderActivities;

use App\Models\Customers;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Models\liveactivities;
use App\Services\Attendance\RiderRosterService;
use App\Services\Module\TopBarListingService;
use App\Support\AppTimezone;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calculated Rider Activities insight cards + project ticker stats.
 * Values recompute from imported rider_activities on every listing request.
 */
class RiderActivityInsightCardsService
{
    public const KEY_TOTAL = 'total';

    public const KEY_ABSENT = 'abs';

    public const KEY_OFF_2 = 'off2';

    public const KEY_OFF_4 = 'off4';

    public const KEY_OFF_6 = 'off6';

    public const KEY_NOT_WORKED = 'not_worked';

    public const KEY_LOW_HOURS = 'low_hours';

    public const KEY_HIGH_REJECTIONS = 'high_rejections';

    public const KEY_LOW_ORDERS = 'low_orders';

    public const KEY_PERFECT = 'perfect';

    public const KEY_PRESENT = 'pres';

    public const KEY_LIVE_ABSENT = 'labs';

    public const HOURS_TARGET = 10.0;

    public const ORDERS_TARGET = 15;

    /** Daily rejected-orders threshold ("Daily Limit Exceeded"). */
    public const DAILY_REJECTION_LIMIT = 1;

    public const ABSENT_DAYS_THRESHOLD = 2;

    /** @var list<array{0:string,1:string}> */
    private const PROJECT_PALETTE = [
        ['#3b3fd8', '#eef0ff'],
        ['#0284c7', '#e0f2fe'],
        ['#15803d', '#dcfce7'],
        ['#c2410c', '#ffedd5'],
        ['#be185d', '#fce7f3'],
        ['#7c3aed', '#f5f3ff'],
        ['#0f766e', '#ccfbf1'],
        ['#b45309', '#fef3c7'],
    ];

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return [
            self::KEY_TOTAL,
            self::KEY_ABSENT,
            self::KEY_OFF_2,
            self::KEY_OFF_4,
            self::KEY_OFF_6,
            self::KEY_NOT_WORKED,
            self::KEY_LOW_HOURS,
            self::KEY_HIGH_REJECTIONS,
            self::KEY_LOW_ORDERS,
            self::KEY_PERFECT,
            self::KEY_PRESENT,
            self::KEY_LIVE_ABSENT,
        ];
    }

    public static function keyFromOptionName(string $name): ?string
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        if (in_array($name, self::allKeys(), true)) {
            return $name;
        }

        $aliases = [
            'abs' => self::KEY_ABSENT,
            'absent' => self::KEY_ABSENT,
            'absent yesterday' => self::KEY_ABSENT,
            'off2' => self::KEY_OFF_2,
            'off 2-3 days' => self::KEY_OFF_2,
            'not working · 2–3 days' => self::KEY_OFF_2,
            'not working 2-3 days' => self::KEY_OFF_2,
            'off4' => self::KEY_OFF_4,
            'off 4-5 days' => self::KEY_OFF_4,
            'not working · 4–5 days' => self::KEY_OFF_4,
            'off6' => self::KEY_OFF_6,
            'off 6+ days' => self::KEY_OFF_6,
            'not working · 6+ days' => self::KEY_OFF_6,
            'hrs' => self::KEY_LOW_HOURS,
            'under 10 hours' => self::KEY_LOW_HOURS,
            'less than 10 hours' => self::KEY_LOW_HOURS,
            'ord' => self::KEY_LOW_ORDERS,
            'under 15 orders' => self::KEY_LOW_ORDERS,
            'less than 15 orders' => self::KEY_LOW_ORDERS,
            'pres' => self::KEY_PRESENT,
            'present today' => self::KEY_PRESENT,
            'labs' => self::KEY_LIVE_ABSENT,
            'absent today' => self::KEY_LIVE_ABSENT,
        ];

        $lower = strtolower($name);
        if (isset($aliases[$lower])) {
            return $aliases[$lower];
        }

        $labels = config('top_bar_filters.modules.activities.option_labels', []);
        foreach ($labels as $key => $label) {
            if (strcasecmp(trim((string) $label), $name) === 0 && in_array($key, self::allKeys(), true)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cards(?Request $request = null): array
    {
        $request = $request ?? request();
        $cacheKey = 'rider_activity_insight_cards';
        if ($request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $referenceDate = $this->resolveReferenceDate($request);
        $weekStart = $referenceDate->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $referenceDate->copy()->endOfWeek(Carbon::SUNDAY);
        $activeKey = trim((string) $request->input('insight_card', ''));
        $projectId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
        $supervisor = trim((string) $request->input('fleet_supervisor', ''));

        $activeRiders = $this->activeRidersScoped(
            $projectId,
            $supervisor !== '' ? $supervisor : null,
            $request,
            $referenceDate->copy()->startOfMonth(),
            $referenceDate->copy()->endOfMonth()
        );
        $currentProjectByRider = [];
        foreach ($activeRiders as $rider) {
            $currentProjectByRider[(int) $rider->id] = (int) ($rider->customer_id ?? 0);
        }
        $dayActivities = $this->activitiesForDate($referenceDate, $projectId, $currentProjectByRider);
        $byRider = $dayActivities->groupBy('rider_id')->map(function (Collection $rows) {
            $row = $rows->sortByDesc('id')->first();

            return (object) [
                'rider_id' => (int) $row->rider_id,
                'customer_id' => (int) ($row->customer_id ?? 0),
                'login_hr' => (float) ($row->login_hr ?? 0),
                'delivered_orders' => (int) ($row->delivered_orders ?? 0),
                'rejected_orders' => (int) ($row->rejected_orders ?? 0),
            ];
        });

        // Worked = any hours or orders; Off / absent only when both are zero.
        $workedToday = $byRider->filter(fn ($row) => $row->login_hr > 0 || $row->delivered_orders > 0)->keyBy('rider_id');
        $lastWorked = $this->lastWorkedMap($activeRiders->pluck('id')->map(fn ($id) => (int) $id)->all(), $projectId, $currentProjectByRider);
        // Off-streak cards are opened on the activities list — only count riders that
        // have at least one activity row so the banner count matches the table.
        $ridersWithActivitiesQuery = RiderActivities::query()
            ->whereNotNull('rider_id')
            ->whereIn('rider_id', $activeRiders->pluck('id'));
        if ($projectId) {
            $ridersWithActivitiesQuery->where('customer_id', $projectId);
        }
        $ridersWithActivities = $ridersWithActivitiesQuery
            ->distinct()
            ->pluck('rider_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $absent = collect();
        $off2 = collect();
        $off4 = collect();
        $off6 = collect();

        foreach ($activeRiders as $rider) {
            $riderId = (int) $rider->id;
            $last = $lastWorked->get($riderId);
            $lastDate = $last ? Carbon::parse($last)->startOfDay() : null;

            // Days since last work, not counting the reference day itself when they worked.
            if ($lastDate && $lastDate->equalTo($referenceDate)) {
                $daysOff = 0;
            } elseif ($lastDate) {
                $daysOff = max(1, $lastDate->diffInDays($referenceDate));
            } else {
                $daysOff = 99;
            }

            if (! $workedToday->has($riderId)) {
                $absent->push((object) [
                    'rider_id' => $riderId,
                    'days_absent' => max(1, $daysOff),
                    'last_login' => $lastDate?->toDateString(),
                ]);
            }

            // Skip riders with no activity history — they cannot appear in this listing.
            if (! $ridersWithActivities->has($riderId)) {
                continue;
            }

            if ($daysOff >= 6) {
                $off6->push((object) ['rider_id' => $riderId, 'days_absent' => $daysOff, 'last_login' => $lastDate?->toDateString()]);
            } elseif ($daysOff >= 4) {
                $off4->push((object) ['rider_id' => $riderId, 'days_absent' => $daysOff, 'last_login' => $lastDate?->toDateString()]);
            } elseif ($daysOff >= 2) {
                $off2->push((object) ['rider_id' => $riderId, 'days_absent' => $daysOff, 'last_login' => $lastDate?->toDateString()]);
            }
        }

        $scopedDay = $byRider->filter(function ($row) use ($activeRiders) {
            return $activeRiders->contains('id', $row->rider_id);
        });

        $customerIds = $activeRiders->pluck('customer_id')
            ->merge($byRider->pluck('customer_id'))
            ->filter()
            ->unique()
            ->all();
        $customersById = Customers::query()
            ->whereIn('id', $customerIds)
            ->get()
            ->keyBy('id');
        $customerForRider = function (int $riderId) use ($activeRiders, $byRider, $customersById, $projectId): ?Customers {
            $row = $byRider->get($riderId);
            $cid = (int) ($row->customer_id ?? 0);
            if ($cid <= 0) {
                $cid = $projectId ?: (int) (($activeRiders->firstWhere('id', $riderId)->customer_id ?? 0));
            }

            return $cid > 0 ? ($customersById->get($cid) ?: null) : null;
        };

        $lowHours = $scopedDay->filter(function ($row) use ($customerForRider) {
            if ($row->login_hr <= 0) {
                return false;
            }
            $customer = $customerForRider((int) $row->rider_id);
            $minHours = $customer
                ? $customer->effectiveDutyReqHours(self::HOURS_TARGET)
                : self::HOURS_TARGET;

            return $row->login_hr < $minHours;
        })->values();
        $highRejections = $scopedDay->filter(fn ($row) => $row->rejected_orders >= self::DAILY_REJECTION_LIMIT)->values();
        $lowOrders = $scopedDay->filter(function ($row) use ($customerForRider) {
            if ($row->login_hr <= 0 && $row->delivered_orders <= 0) {
                return false;
            }
            $customer = $customerForRider((int) $row->rider_id);
            $minOrders = $customer?->effectiveDutyReqOrders();
            if ($minOrders === null) {
                $minOrders = self::ORDERS_TARGET;
            }

            return $row->delivered_orders < $minOrders;
        })->values();
        $perfect = $scopedDay->filter(function ($row) use ($customerForRider) {
            if ((int) $row->rejected_orders !== 0) {
                return false;
            }
            $customer = $customerForRider((int) $row->rider_id);
            if ($customer) {
                return $customer->meetsDutyRequirements(
                    (float) $row->login_hr,
                    (float) $row->delivered_orders,
                    self::HOURS_TARGET
                );
            }

            return $row->login_hr >= self::HOURS_TARGET
                && $row->delivered_orders >= self::ORDERS_TARGET;
        })->values();

        $notWorked = $off2->concat($off4)->concat($off6)->unique('rider_id')->values();
        $weeklyRejectPct = $this->weeklyRejectionPercentage(
            $highRejections->pluck('rider_id')->all(),
            $weekStart,
            $weekEnd,
            $projectId,
            $currentProjectByRider
        );

        $avgHours = $lowHours->avg('login_hr') ?? 0.0;
        $avgOrders = $lowOrders->avg('delivered_orders') ?? 0.0;
        $scopeLabel = $this->scopeLabel($projectId);
        $presentCount = max(0, $activeRiders->count() - $absent->count());

        $cards = [
            $this->card(self::KEY_TOTAL, [
                'title' => 'Total active riders',
                'icon' => 'ti ti-users',
                'color' => 'blue',
                'count' => $activeRiders->count(),
                'criteria' => 'Active',
                'meta' => $presentCount . ' present · ' . $absent->count() . ' absent',
                'rider_ids' => $activeRiders->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_TOTAL,
                'action_label' => 'Show all active riders',
                'demo_variant' => 'blue',
            ]),
            $this->card(self::KEY_ABSENT, [
                'title' => 'Absent yesterday',
                'icon' => 'ti ti-user-off',
                'color' => 'rose',
                'count' => $absent->count(),
                'criteria' => 'No hours on ' . $referenceDate->format('d M'),
                'meta' => $referenceDate->format('d M') . ' · Project: ' . $scopeLabel,
                'rider_ids' => $absent->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_ABSENT,
                'action_label' => 'Show absent riders',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'rose',
            ]),
            $this->card(self::KEY_OFF_2, [
                'title' => 'Off 2-3 days',
                'icon' => 'ti ti-circle-minus',
                'color' => 'amber',
                'count' => $off2->count(),
                'criteria' => '2–3 Days Absent',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $off2->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_OFF_2,
                'action_label' => 'Show riders off 2–3 days',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'amber',
            ]),
            $this->card(self::KEY_OFF_4, [
                'title' => 'Off 4-5 days',
                'icon' => 'ti ti-circle-minus',
                'color' => 'orange',
                'count' => $off4->count(),
                'criteria' => '4–5 Days Absent',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $off4->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_OFF_4,
                'action_label' => 'Show riders off 4–5 days',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'orange',
            ]),
            $this->card(self::KEY_OFF_6, [
                'title' => 'Off 6+ days',
                'icon' => 'ti ti-circle-off',
                'color' => 'red',
                'count' => $off6->count(),
                'criteria' => '6+ Days Absent',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $off6->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_OFF_6,
                'action_label' => 'Show riders off 6+ days',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'red',
            ]),
            $this->card(self::KEY_NOT_WORKED, [
                'title' => 'Not Worked (2+ Days)',
                'icon' => 'ti ti-circle-off',
                'color' => 'danger',
                'count' => $notWorked->count(),
                'criteria' => '2+ Days Absent',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $notWorked->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_NOT_WORKED,
                'action_label' => 'Show absent riders',
                'reference_date' => $referenceDate->toDateString(),
                'hidden_in_demo' => true,
            ]),
            $this->card(self::KEY_LOW_HOURS, [
                'title' => 'Under 10 hours',
                'icon' => 'ti ti-alarm',
                'color' => 'violet',
                'count' => $lowHours->count(),
                'criteria' => 'Hours Completed < 10',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $lowHours->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_LOW_HOURS,
                'action_label' => 'Show riders below 10 hours',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'violet',
            ]),
            $this->card(self::KEY_LOW_ORDERS, [
                'title' => 'Under 15 orders',
                'icon' => 'ti ti-package',
                'color' => 'violet',
                'count' => $lowOrders->count(),
                'criteria' => 'Completed < Target',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $lowOrders->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_LOW_ORDERS,
                'action_label' => 'Show riders below target',
                'reference_date' => $referenceDate->toDateString(),
                'demo_variant' => 'violet',
            ]),
            $this->card(self::KEY_HIGH_REJECTIONS, [
                'title' => 'High Rejections',
                'icon' => 'ti ti-x',
                'color' => 'danger',
                'count' => $highRejections->count(),
                'criteria' => 'Daily Limit Exceeded',
                'meta' => 'Weekly Reject: ' . number_format($weeklyRejectPct, 0) . '%',
                'rider_ids' => $highRejections->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_HIGH_REJECTIONS,
                'action_label' => 'Show high rejection riders',
                'reference_date' => $referenceDate->toDateString(),
                'hidden_in_demo' => true,
            ]),
            $this->card(self::KEY_PERFECT, [
                'title' => 'Perfect Riders',
                'icon' => 'ti ti-star',
                'color' => 'success',
                'count' => $perfect->count(),
                'criteria' => '10+ Hours · 15+ Orders · 0 Rejections',
                'meta' => 'Top performers on ' . $referenceDate->format('d M Y'),
                'rider_ids' => $perfect->pluck('rider_id')->map(fn ($id) => (int) $id)->values()->all(),
                'active' => $activeKey === self::KEY_PERFECT,
                'action_label' => 'Show top performers',
                'reference_date' => $referenceDate->toDateString(),
                'hidden_in_demo' => true,
            ]),
        ];

        $request->attributes->set($cacheKey, $cards);

        return $cards;
    }

    /**
     * Live Activities insight cards (present / absent today).
     *
     * @return list<array<string, mixed>>
     */
    public function liveCards(?Request $request = null): array
    {
        $request = $request ?? request();
        $cacheKey = 'rider_live_insight_cards';
        if ($request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $projectId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
        $supervisor = trim((string) $request->input('fleet_supervisor', ''));
        $activeKey = trim((string) $request->input('insight_card', ''));
        $scopeLabel = $this->scopeLabel($projectId);
        $referenceDate = $this->resolveLiveReferenceDate($request);

        $activeRiders = $this->activeRidersScoped(
            $projectId,
            $supervisor !== '' ? $supervisor : null,
            $request,
            $referenceDate->copy()->startOfDay(),
            $referenceDate->copy()->endOfDay()
        );
        $riderIds = $activeRiders->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $refYmd = $referenceDate->toDateString();
        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $companyNow = AppTimezone::now(AppTimezone::forCompany($companyId));
        $rowIsTodayDefault = $refYmd === $companyNow->toDateString();

        $currentProjectByRider = [];
        foreach ($activeRiders as $rider) {
            $currentProjectByRider[(int) $rider->id] = (int) ($rider->customer_id ?? 0);
        }
        $liveRows = liveactivities::query()
            ->whereDate('date', $refYmd)
            ->whereIn('rider_id', $riderIds)
            ->orderBy('id')
            ->get()
            ->filter(function ($row) use ($projectId, $currentProjectByRider) {
                $wanted = $projectId ?: ($currentProjectByRider[(int) $row->rider_id] ?? 0);
                $rowProject = (int) ($row->customer_id ?? 0);

                return $wanted <= 0 || $rowProject <= 0 || $rowProject === $wanted;
            });

        $liveByRider = $liveRows->keyBy(fn ($row) => (int) $row->rider_id);
        $inLive = $liveByRider->keys()->map(fn ($id) => (int) $id)->all();
        $notInLive = $activeRiders->filter(fn ($r) => ! in_array((int) $r->id, $inLive, true));

        $manual = app(LiveManualUpdateService::class);
        $rosterService = app(RiderRosterService::class);
        $riderProjectMap = [];
        foreach ($activeRiders as $rider) {
            $riderProjectMap[(int) $rider->id] = $projectId ?: ($rider->customer_id ? (int) $rider->customer_id : null);
        }
        $dutyByRider = $rosterService->todayDutyByRider(
            $riderProjectMap,
            $referenceDate->copy()->startOfDay(),
            $companyId
        );
        $rosterShiftsByRider = $manual->rosterShiftsForRiders(
            $riderIds,
            $riderProjectMap,
            $referenceDate->copy()->startOfDay(),
            $companyId
        );

        $presentIds = [];
        $absentIds = [];
        foreach ($activeRiders as $rider) {
            $rid = (int) $rider->id;
            $tz = AppTimezone::forRiderDuty($rider);
            $riderNow = AppTimezone::now($tz);
            $rowIsToday = $rowIsTodayDefault || $refYmd === $riderNow->toDateString();
            $resolved = $manual->resolve(
                $liveByRider->get($rid),
                $dutyByRider[$rid] ?? ['value' => null, 'has_roster' => false, 'label' => '—'],
                $rosterShiftsByRider[$rid] ?? [],
                $riderNow,
                $rowIsToday,
                $tz
            );
            if (! empty($resolved['counts_present'])) {
                $presentIds[] = $rid;
            } elseif (! empty($resolved['counts_absent'])) {
                $absentIds[] = $rid;
            }
        }

        $cards = [
            $this->card(self::KEY_TOTAL, [
                'title' => 'Total active riders',
                'icon' => 'ti ti-users',
                'color' => 'blue',
                'count' => $activeRiders->count(),
                'criteria' => 'Active',
                'meta' => $notInLive->count() . ' not in live data · ' . $scopeLabel,
                'rider_ids' => $riderIds,
                'active' => $activeKey === self::KEY_TOTAL,
                'action_label' => 'Show all active riders',
                'demo_variant' => 'blue',
            ]),
            $this->card(self::KEY_PRESENT, [
                'title' => 'Present today',
                'icon' => 'ti ti-user-check',
                'color' => 'green',
                'count' => count($presentIds),
                'criteria' => 'Present / Online / Idle / Late',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $presentIds,
                'active' => $activeKey === self::KEY_PRESENT,
                'action_label' => 'Show present riders',
                'reference_date' => $refYmd,
                'demo_variant' => 'green',
            ]),
            $this->card(self::KEY_LIVE_ABSENT, [
                'title' => 'Absent today',
                'icon' => 'ti ti-user-off',
                'color' => 'rose',
                'count' => count($absentIds),
                'criteria' => 'Absent / Offline incomplete',
                'meta' => 'Project: ' . $scopeLabel,
                'rider_ids' => $absentIds,
                'active' => $activeKey === self::KEY_LIVE_ABSENT,
                'action_label' => 'Show absent riders',
                'reference_date' => $refYmd,
                'demo_variant' => 'rose',
            ]),
        ];

        $request->attributes->set($cacheKey, $cards);

        return $cards;
    }

    /**
     * Project ticker cards for activities / live / summary.
     *
     * @return list<array<string, mixed>>
     */
    public function projectTicker(?Request $request = null, string $mode = 'activities'): array
    {
        $request = $request ?? request();
        $projectId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
        $selectedSupervisor = $request->filled('fleet_supervisor')
            ? trim((string) $request->input('fleet_supervisor'))
            : null;

        $riders = Riders::query()->get(['id', 'customer_id', 'fleet_supervisor', 'status']);
        $customers = Customers::query()
            ->whereIn('id', $riders->pluck('customer_id')->filter()->unique())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->keyBy('id');

        $projectBuckets = [];
        $supervisorBuckets = [];

        foreach ($riders as $rider) {
            $isActive = (int) ($rider->status ?? 0) === 1;
            $cid = (int) ($rider->customer_id ?? 0);
            if ($cid > 0 && $customers->has($cid)) {
                if (! isset($projectBuckets[$cid])) {
                    $projectBuckets[$cid] = [
                        'id' => $cid,
                        'name' => (string) $customers[$cid]->name,
                        'active' => 0,
                        'inactive' => 0,
                    ];
                }
                $projectBuckets[$cid][$isActive ? 'active' : 'inactive']++;
            }

            $sup = trim((string) ($rider->fleet_supervisor ?? ''));
            if ($sup !== '') {
                if (! isset($supervisorBuckets[$sup])) {
                    $supervisorBuckets[$sup] = [
                        'id' => $sup,
                        'name' => $sup,
                        'active' => 0,
                        'inactive' => 0,
                    ];
                }
                $supervisorBuckets[$sup][$isActive ? 'active' : 'inactive']++;
            }
        }

        $projectBuckets = array_values($projectBuckets);
        $supervisorBuckets = array_values($supervisorBuckets);
        usort($projectBuckets, fn ($a, $b) => ($b['active'] + $b['inactive']) <=> ($a['active'] + $a['inactive']));
        usort($supervisorBuckets, fn ($a, $b) => ($b['active'] + $b['inactive']) <=> ($a['active'] + $a['inactive']));

        $out = [];
        $i = 0;
        foreach ($projectBuckets as $b) {
            $palette = self::PROJECT_PALETTE[$i % count(self::PROJECT_PALETTE)];
            $out[] = [
                'type' => 'project',
                'id' => $b['id'],
                'name' => $b['name'],
                'category' => 'Project',
                'active' => $b['active'],
                'inactive' => $b['inactive'],
                'present' => $b['active'],
                'absent' => $b['inactive'],
                'orders' => 0,
                'hours' => 0,
                'color' => $palette[0],
                'bg' => $palette[1],
                'selected' => $projectId !== null && $projectId === (int) $b['id'],
            ];
            $i++;
        }
        foreach ($supervisorBuckets as $b) {
            $palette = self::PROJECT_PALETTE[$i % count(self::PROJECT_PALETTE)];
            $out[] = [
                'type' => 'supervisor',
                'id' => $b['id'],
                'name' => $b['name'],
                'category' => 'Fleet Supervisor',
                'active' => $b['active'],
                'inactive' => $b['inactive'],
                'present' => $b['active'],
                'absent' => $b['inactive'],
                'orders' => 0,
                'hours' => 0,
                'color' => $palette[0],
                'bg' => $palette[1],
                'selected' => $selectedSupervisor !== null
                    && strcasecmp($selectedSupervisor, (string) $b['id']) === 0,
            ];
            $i++;
        }

        return $out;
    }

    /**
     * Rider IDs matching a card key (for listing filters).
     *
     * @return list<int>
     */
    public function riderIdsForCard(string $key, ?Request $request = null): array
    {
        $cards = in_array($key, [self::KEY_PRESENT, self::KEY_LIVE_ABSENT], true)
            ? $this->liveCards($request)
            : $this->cards($request);

        foreach ($cards as $card) {
            if (($card['key'] ?? '') === $key) {
                return array_values(array_map('intval', $card['rider_ids'] ?? []));
            }
        }

        return [];
    }

    public function applyInsightFilter($query, Request $request, string $riderIdColumn = 'rider_id'): void
    {
        $key = trim((string) $request->input('insight_card', ''));
        if ($key === '' || $key === self::KEY_TOTAL) {
            return;
        }

        $this->applyInsightKeyFilter($query, $key, $request, $riderIdColumn);
    }

    public function applyInsightKeyFilter($query, string $key, Request $request, string $riderIdColumn = 'rider_id'): void
    {
        $key = trim($key);
        if ($key === '' || $key === self::KEY_TOTAL || ! in_array($key, self::allKeys(), true)) {
            return;
        }

        $ids = $this->riderIdsForCard($key, $request);
        if ($ids === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn($riderIdColumn, $ids);

        $card = null;
        foreach ((in_array($key, [self::KEY_PRESENT, self::KEY_LIVE_ABSENT], true) ? $this->liveCards($request) : $this->cards($request)) as $item) {
            if (($item['key'] ?? '') === $key) {
                $card = $item;
                break;
            }
        }

        $offStreakKeys = [
            self::KEY_OFF_2,
            self::KEY_OFF_4,
            self::KEY_OFF_6,
            self::KEY_NOT_WORKED,
        ];

        // Off-streak cards count unique riders; list one latest activity row each
        // so the table matches the banner count (not every historic day for those riders).
        // Use Eloquent so company / pending-deletion scopes match the listing query.
        if (in_array($key, $offStreakKeys, true)) {
            $projectId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
            $currentByRider = Riders::query()->whereIn('id', $ids)->pluck('customer_id', 'id');
            $latestIds = [];
            $seenRiders = [];
            RiderActivities::query()
                ->whereIn($riderIdColumn, $ids)
                ->orderByDesc('id')
                ->get(['id', 'rider_id', 'customer_id'])
                ->each(function ($row) use (&$latestIds, &$seenRiders, $projectId, $currentByRider) {
                    $rid = (int) $row->rider_id;
                    if (isset($seenRiders[$rid])) {
                        return;
                    }
                    $wanted = $projectId ?: (int) ($currentByRider[$rid] ?? 0);
                    $rowProject = (int) ($row->customer_id ?? 0);
                    if ($wanted > 0 && $rowProject > 0 && $rowProject !== $wanted) {
                        return;
                    }
                    $seenRiders[$rid] = true;
                    $latestIds[] = (int) $row->id;
                });

            if ($latestIds === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn(
                method_exists($query, 'getModel') ? $query->getModel()->getTable() . '.id' : 'id',
                $latestIds
            );

            return;
        }

        // Day-based cards always lock the listing to the card calculation date,
        // even when sidebar date fields are also present (AND composition).
        if ($key !== self::KEY_TOTAL && ! empty($card['reference_date'])) {
            $query->whereDate('date', $card['reference_date']);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function card(string $key, array $data): array
    {
        return array_merge([
            'key' => $key,
            'title' => '',
            'icon' => 'ti ti-info-circle',
            'color' => 'secondary',
            'count' => 0,
            'criteria' => '',
            'meta' => '',
            'rider_ids' => [],
            'active' => false,
            'action_label' => 'View riders',
            'hidden_in_demo' => false,
        ], $data);
    }

    public function resolveReferenceDate(Request $request): Carbon
    {
        // Freeze cohort date while an insight card is active.
        if ($request->filled('insight_card') && $request->filled('insight_ref_date')) {
            try {
                return Carbon::parse($request->input('insight_ref_date'))->startOfDay();
            } catch (\Throwable $e) {
                // fall through
            }
        }

        if ($request->filled('to_date')) {
            return Carbon::parse($request->to_date)->startOfDay();
        }
        if ($request->filled('from_date')) {
            return Carbon::parse($request->from_date)->startOfDay();
        }
        if ($request->filled('billing_month')) {
            try {
                $month = Carbon::parse($request->billing_month . '-01')->startOfMonth();
                $today = Carbon::today();
                if ($today->betweenIncluded($month, $month->copy()->endOfMonth())) {
                    return $today->copy()->subDay()->startOfDay();
                }

                return $month->copy()->endOfMonth()->startOfDay();
            } catch (\Throwable $e) {
                // fall through
            }
        }

        // Default insight basis: yesterday (or latest activity day if older).
        $yesterday = Carbon::yesterday()->startOfDay();
        $latest = RiderActivities::query()->max('date');
        if ($latest) {
            $latestDate = Carbon::parse($latest)->startOfDay();
            if ($latestDate->lessThan($yesterday)) {
                return $latestDate;
            }
        }

        return $yesterday;
    }

    public function resolveLiveReferenceDate(Request $request): Carbon
    {
        // Freeze cohort date while an insight card is active.
        if ($request->filled('insight_card') && $request->filled('insight_ref_date')) {
            try {
                return Carbon::parse($request->input('insight_ref_date'))->startOfDay();
            } catch (\Throwable $e) {
                // fall through
            }
        }

        if ($request->filled('to_date')) {
            return Carbon::parse($request->to_date)->startOfDay();
        }
        if ($request->filled('from_date')) {
            return Carbon::parse($request->from_date)->startOfDay();
        }

        $latest = liveactivities::query()->max('date');
        if ($latest) {
            return Carbon::parse($latest)->startOfDay();
        }

        return Carbon::today();
    }

    /**
     * @param  array<int, int>  $currentProjectByRider
     */
    private function activitiesForDate(Carbon $date, ?int $projectId = null, array $currentProjectByRider = []): Collection
    {
        return RiderActivities::query()
            ->whereDate('date', $date->toDateString())
            ->whereNotNull('rider_id')
            ->orderBy('id')
            ->get(['id', 'rider_id', 'customer_id', 'login_hr', 'delivered_orders', 'rejected_orders', 'date'])
            ->filter(function ($row) use ($projectId, $currentProjectByRider) {
                $wanted = $projectId ?: ($currentProjectByRider[(int) $row->rider_id] ?? 0);
                $rowProject = (int) ($row->customer_id ?? 0);

                return $wanted <= 0 || $rowProject <= 0 || $rowProject === $wanted;
            })
            ->values();
    }

    /**
     * Active riders for insight cohorts, scoped by sidebar / top-bar rider filters.
     *
     * @return Collection<int, Riders>
     */
    /**
     * @return list<int>
     */
    private function projectIdsFromRequest(?Request $request): array
    {
        if (! $request) {
            return [];
        }

        $raw = $request->input('customer_ids', $request->input('project_ids'));
        if ($raw === null || $raw === '') {
            $customer = $request->input('customer_id');
            if (is_string($customer) && str_contains($customer, ',')) {
                $raw = $customer;
            } else {
                return [];
            }
        }

        $parts = is_array($raw) ? $raw : (preg_split('/[,\s]+/', (string) $raw) ?: []);
        $ids = [];
        foreach ($parts as $part) {
            $id = (int) $part;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function activeRidersScoped(?int $projectId, ?string $supervisor, ?Request $request = null, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $request = $request ?? request();
        $query = Riders::query();
        Riders::applyCurrentStatusFilter($query, 'Active');
        $projectIds = $this->projectIdsFromRequest($request);
        $scopedProjectIds = $projectIds !== [] ? $projectIds : ($projectId ? [$projectId] : []);
        if ($scopedProjectIds !== []) {
            $query->where(function ($q) use ($scopedProjectIds, $from, $to) {
                $q->whereIn('customer_id', $scopedProjectIds);
                if ($from && $to) {
                    $activityIds = RiderActivities::query()
                        ->whereIn('customer_id', $scopedProjectIds)
                        ->whereDate('date', '>=', $from->toDateString())
                        ->whereDate('date', '<=', $to->toDateString())
                        ->distinct()
                        ->pluck('rider_id');
                    if ($activityIds->isNotEmpty()) {
                        $q->orWhereIn('id', $activityIds->all());
                    }
                    $liveIds = liveactivities::query()
                        ->whereIn('customer_id', $scopedProjectIds)
                        ->whereDate('date', '>=', $from->toDateString())
                        ->whereDate('date', '<=', $to->toDateString())
                        ->distinct()
                        ->pluck('rider_id');
                    if ($liveIds->isNotEmpty()) {
                        $q->orWhereIn('id', $liveIds->all());
                    }
                }
            });
        }
        if ($supervisor) {
            $query->where('fleet_supervisor', $supervisor);
        }

        if ($request->filled('rider_id')) {
            $query->where('id', (int) $request->input('rider_id'));
        }

        if ($request->filled('id')) {
            $query->where('rider_id', trim((string) $request->input('id')));
        }

        if ($request->filled('rider_top_option_id')) {
            app(TopBarListingService::class)->applyFilters($query, $request, 'riders');
        }

        return $query->get(['id', 'customer_id', 'fleet_supervisor', 'name', 'rider_id']);
    }

    /**
     * @return Collection<int, string>
     */
    /**
     * @param  list<int>|null  $riderIds  When set, only these riders are scanned.
     * @param  array<int, int>  $currentProjectByRider
     */
    public function lastWorkedMap(?array $riderIds = null, ?int $projectId = null, array $currentProjectByRider = []): Collection
    {
        if (is_array($riderIds) && $riderIds === []) {
            return collect();
        }

        $activitiesTable = (new RiderActivities)->getTable();
        $query = RiderActivities::query()
            ->select($activitiesTable.'.rider_id', DB::raw('MAX('.$activitiesTable.'.date) as last_login'))
            ->whereNotNull($activitiesTable.'.rider_id')
            ->where(function ($q) use ($activitiesTable) {
                $q->where($activitiesTable.'.login_hr', '>', 0)->orWhere($activitiesTable.'.delivered_orders', '>', 0);
            });
        if (is_array($riderIds)) {
            $query->whereIn($activitiesTable.'.rider_id', $riderIds);
        }
        if ($projectId) {
            $query->where(function ($q) use ($projectId, $activitiesTable) {
                $q->where($activitiesTable.'.customer_id', $projectId)->orWhereNull($activitiesTable.'.customer_id');
            });
        } else {
            $ridersTable = (new Riders)->getTable();
            $query->leftJoin($ridersTable.' as insight_riders', 'insight_riders.id', '=', $activitiesTable.'.rider_id')
                ->where(function ($q) use ($activitiesTable) {
                    $q->whereNull($activitiesTable.'.customer_id')
                        ->orWhereColumn($activitiesTable.'.customer_id', 'insight_riders.customer_id');
                });
        }

        return $query
            ->groupBy($activitiesTable.'.rider_id')
            ->pluck('last_login', 'rider_id');
    }

    private function scopeLabel(?int $projectId): string
    {
        if (! $projectId) {
            return 'All projects';
        }

        return (string) (Customers::query()->where('id', $projectId)->value('name') ?: 'All projects');
    }

    /**
     * @param  list<int>  $riderIds
     */
    private function weeklyRejectionPercentage(array $riderIds, Carbon $weekStart, Carbon $weekEnd, ?int $projectId = null, array $currentProjectByRider = []): float
    {
        if ($riderIds === []) {
            return 0.0;
        }

        $query = RiderActivities::query()
            ->whereIn('rider_id', $riderIds)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->whereDate('date', '<=', $weekEnd->toDateString());
        $rows = $query->get(['rider_id', 'customer_id', 'delivered_orders', 'rejected_orders'])
            ->filter(function ($row) use ($projectId, $currentProjectByRider) {
                $wanted = $projectId ?: ($currentProjectByRider[(int) $row->rider_id] ?? 0);
                $rowProject = (int) ($row->customer_id ?? 0);

                return $wanted <= 0 || $rowProject <= 0 || $rowProject === $wanted;
            });

        $delivered = (float) $rows->sum('delivered_orders');
        $rejected = (float) $rows->sum('rejected_orders');
        $denom = $delivered + $rejected;
        if ($denom <= 0) {
            return 0.0;
        }

        return round(($rejected / $denom) * 100, 1);
    }

    public function formatHours(float $hours): string
    {
        $hours = max(0, $hours);
        $h = (int) floor($hours);
        $m = (int) round(($hours - $h) * 60);
        if ($m === 60) {
            $h++;
            $m = 0;
        }

        return $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm';
    }

    /**
     * Count of riders matching alertable insight buckets (for Send Alerts badge).
     */
    public function alertsCount(?Request $request = null, string $mode = 'activities'): int
    {
        $cards = $mode === 'live' ? $this->liveCards($request) : $this->cards($request);
        $keys = $mode === 'live'
            ? [self::KEY_TOTAL]
            : ($mode === 'summary'
                ? [self::KEY_OFF_2, self::KEY_OFF_4, self::KEY_OFF_6, self::KEY_LOW_HOURS, self::KEY_LOW_ORDERS]
                : [self::KEY_ABSENT, self::KEY_OFF_2, self::KEY_OFF_4, self::KEY_OFF_6, self::KEY_LOW_HOURS, self::KEY_LOW_ORDERS]);

        $ids = [];
        foreach ($cards as $card) {
            if (! in_array($card['key'] ?? '', $keys, true)) {
                continue;
            }
            foreach ($card['rider_ids'] ?? [] as $id) {
                $ids[(int) $id] = true;
            }
        }

        return count($ids);
    }
}
