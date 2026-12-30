<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Customers;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Models\Roster;
use App\Models\liveactivities;
use App\Support\RiderActivityProject;
use App\Services\Attendance\RiderRosterService;
use App\Services\Rider\RiderEmploymentStatusService;
use App\Services\RiderActivities\LiveAttendanceResolver;
use App\Services\RiderActivities\LiveManualUpdateService;
use App\Services\RiderActivities\RiderActivityInsightCardsService;
use App\Support\AppTimezone;
use App\Support\CompanyContext;
use App\Support\ExcelDate;
use App\Support\ExcelSlashDateFormat;
use App\Support\CompanyGlobalPreferences;
use App\Support\SoftNavigation;
use App\Traits\GlobalPagination;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RiderRosterController extends Controller
{
    use GlobalPagination;

    public function __construct(
        private RiderRosterService $roster
    ) {
        $this->middleware('auth');
        $this->middleware('permission:riders_attendance_view')->only(['index', 'export', 'activities', 'insightRiders']);
        $this->middleware('permission:riders_attendance_create|riders_attendance_edit')->only([
            'updateCell',
            'updateWeekOff',
            'toggleFavourite',
            'import',
            'importTemplate',
            'updateShifts',
        ]);
    }

    public function index(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        ['projects' => $projects] = $this->riderFilterOptions();

        $projectIds = $this->resolveProjectIds($request);
        $projectId = count($projectIds) === 1 ? $projectIds[0] : null;
        $scopeProjectIds = $projectId ? [] : $projectIds;

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }
        $date = Carbon::parse($rawDate);

        $viewMode = $request->get('view_mode', 'fifteen_days') ?: 'fifteen_days';
        // Legacy bookmark: ten_days → fifteen_days
        if ($viewMode === 'ten_days') {
            $viewMode = 'fifteen_days';
        }
        if (! in_array($viewMode, ['week', 'fifteen_days', 'month'], true)) {
            $viewMode = 'fifteen_days';
        }
        $viewStart = max(1, (int) $request->get('view_start', 1));

        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $opsTimezone = AppTimezone::forCompany($companyId);
        $todayKey = AppTimezone::now($opsTimezone)->toDateString();

        $customRange = $this->customRosterDateRange($request);
        if ($customRange) {
            [$rangeStart, $rangeEnd] = $customRange;
            $date = $rangeStart->copy();
            $monthStart = $rangeStart->copy()->startOfMonth();
            $monthEnd = $rangeEnd->copy()->endOfMonth();
        } else {
            $monthStart = $date->copy()->startOfMonth();
            $monthEnd = $date->copy()->endOfMonth();
            [$rangeStart, $rangeEnd] = $this->visibleDataRange($date, $viewMode, $todayKey);
        }

        $activeCount = $this->roster->countActiveProjectRiders($projectId, $scopeProjectIds);
        $maxOff = max(0, (int) ceil($activeCount / 7));
        $online = max(0, $activeCount - $maxOff);
        $weekOffCounts = $this->roster->weekOffCountsByDay($projectId, $scopeProjectIds);

        $importSettings = $projectId
            ? (new \App\Services\Attendance\RosterImportMappingService)->resolve($projectId)
            : \App\Services\Attendance\RosterImportMappingService::defaultsForProject(null);
        $duty = $this->projectDutyRequirements((int) ($projectId ?? 0), $importSettings);
        $minHours = $duty['min_hours'];
        // Boot payload: form allows many blocks; keep import setting for display/import only.
        $maxShifts = max(48, (int) ($importSettings['max_shifts_per_day'] ?? 0));

        $focusYmd = $date->format('Y-m-d');
        if ($viewMode !== 'month' && $date->toDateString() === $todayKey) {
            $focusYmd = $todayKey;
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $listQuery = $this->roster->projectRidersQuery($projectId, true, false, $scopeProjectIds);
        $this->applyRosterListFilters($listQuery, $request, $projectId, $rangeStart, $rangeEnd, $focusYmd, $minHours, $scopeProjectIds);
        $listQuery->orderBy('name');

        /** @var LengthAwarePaginator $ridersPaginator */
        $ridersPaginator = $this->applyPagination($listQuery, $paginationParams);
        if (method_exists($ridersPaginator, 'appends')) {
            $ridersPaginator->appends($request->query());
        }

        $pageRiders = collect($ridersPaginator->items());
        Riders::hydrateEmploymentStatusDays($pageRiders);
        $riderIds = $pageRiders->pluck('id')->map(fn ($id) => (int) $id)->all();

        $settings = $this->roster->settingsMap($projectId, $riderIds);
        $cells = $this->roster->cellsMap($projectId, $riderIds, $rangeStart, $rangeEnd);
        $shifts = $this->roster->shiftsMap($projectId, $riderIds, $rangeStart, $rangeEnd, $minHours);

        // Attendance orders only for today/future — past days come from activities overlay.
        $ordersFrom = Carbon::parse($todayKey, $opsTimezone)->startOfDay();
        if ($ordersFrom->lt($rangeStart)) {
            $ordersFrom = $rangeStart->copy();
        }
        $orders = $ordersFrom->lte($rangeEnd)
            ? $this->roster->ordersMap($riderIds, $ordersFrom, $rangeEnd)
            : [];

        $favouriteProjectIds = $projectId ? [$projectId] : $scopeProjectIds;
        $favourites = [];
        if ($favouriteProjectIds !== [] && Auth::id()) {
            foreach ($favouriteProjectIds as $favProjectId) {
                $favourites = array_merge($favourites, $this->roster->favouriteRiderIds((int) Auth::id(), (int) $favProjectId));
            }
            $favourites = array_values(array_unique($favourites));
        }

        $allProjectIds = $projects->pluck('id')->map(fn ($id) => (int) $id)->all();
        $rosterCounts = $this->roster->rosterCountsByProject($allProjectIds);

        if ($projectId) {
            $projectName = (string) ($projects->firstWhere('id', $projectId)->name ?? 'Project');
        } elseif (count($projectIds) > 1) {
            $projectName = count($projectIds).' Projects';
        } else {
            $projectName = 'All Projects';
        }

        $payloadRiders = $pageRiders->map(function (Riders $r) use ($settings, $cells, $orders, $favourites, $shifts) {
            $status = Riders::currentStatusDisplay($r);
            $imageName = trim((string) ($r->image_name ?? ''));
            $photoUrl = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
                ? (storage_url('profile/' . $imageName) ?: null)
                : null;

            $statusDays = Riders::resolveEmploymentStatusDays($r);

            return [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'rider_id' => (string) ($r->rider_id ?? ''),
                'customer_id' => (int) ($r->customer_id ?? 0) ?: null,
                'active' => true,
                'status_label' => $status['label'] ?? 'Active',
                'status_days' => $statusDays['days'],
                'status_changed_at' => $statusDays['changed_at'] ?? null,
                'fleet_supervisor' => trim((string) ($r->fleet_supervisor ?? '')),
                'designation' => (($desig = trim((string) ($r->designation ?? ''))) !== '' && $desig !== '-')
                    ? $desig
                    : '',
                'photo' => $photoUrl,
                'profile_url' => safe_route('riders.show', ['rider' => $r->id], 'riders/' . $r->id),
                'week_off_day' => $settings[(int) $r->id]['week_off_day'] ?? null,
                'break_time' => $settings[(int) $r->id]['break_time'] ?? null,
                'cells' => $cells[(int) $r->id] ?? [],
                'shifts' => $shifts[(int) $r->id] ?? [],
                'orders' => $orders[(int) $r->id] ?? [],
                'favourite' => in_array((int) $r->id, $favourites, true),
            ];
        })->values();

        $fleetSupervisors = collect($this->roster->fleetSupervisorsForProject($projectId, $scopeProjectIds));
        $riderOptions = $this->roster->projectRiderOptions($projectId, $scopeProjectIds);

        $projectsPayload = $projects->map(function ($p) use ($rosterCounts, $activeCount, $projectId) {
            $countRiders = $projectId && (int) $p->id === (int) $projectId
                ? $activeCount
                : null;

            return [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'has_roster' => ((int) ($rosterCounts[(int) $p->id] ?? 0)) > 0,
                'rider_count' => $countRiders,
            ];
        })->values();

        $projectAttendanceCards = $this->buildProjectAttendanceCards($projects, $projectId, $todayKey);

        $insightLabels = [
            RiderActivityInsightCardsService::KEY_TOTAL => 'Active Riders',
            RiderActivityInsightCardsService::KEY_ABSENT => 'Absent',
            RiderActivityInsightCardsService::KEY_OFF_2 => 'Off 2-3 Days',
            RiderActivityInsightCardsService::KEY_OFF_4 => 'Off 4-5 Days',
            RiderActivityInsightCardsService::KEY_OFF_6 => 'Off 6+ Days',
            RiderActivityInsightCardsService::KEY_LOW_HOURS => 'Under 10 Hours',
            RiderActivityInsightCardsService::KEY_LOW_ORDERS => 'Under 15 Orders',
            RiderActivityInsightCardsService::KEY_PRESENT => 'Present',
            RiderActivityInsightCardsService::KEY_LIVE_ABSENT => 'Absent',
            RiderActivityInsightCardsService::KEY_NOT_WORKED => 'Not Worked',
            RiderActivityInsightCardsService::KEY_HIGH_REJECTIONS => 'High Rejections',
            RiderActivityInsightCardsService::KEY_PERFECT => 'Perfect Riders',
        ];
        $insightClasses = [
            RiderActivityInsightCardsService::KEY_TOTAL => 'is-info',
            RiderActivityInsightCardsService::KEY_ABSENT => 'is-danger',
            RiderActivityInsightCardsService::KEY_OFF_2 => 'is-warning',
            RiderActivityInsightCardsService::KEY_OFF_4 => 'is-warning',
            RiderActivityInsightCardsService::KEY_OFF_6 => 'is-danger',
            RiderActivityInsightCardsService::KEY_LOW_HOURS => 'is-warning',
            RiderActivityInsightCardsService::KEY_LOW_ORDERS => 'is-warning',
            RiderActivityInsightCardsService::KEY_PRESENT => 'is-success',
            RiderActivityInsightCardsService::KEY_LIVE_ABSENT => 'is-danger',
            RiderActivityInsightCardsService::KEY_PERFECT => 'is-success',
            RiderActivityInsightCardsService::KEY_HIGH_REJECTIONS => 'is-danger',
        ];
        $insightQuery = array_filter([
            'customer_id' => $projectId,
            'customer_ids' => count($projectIds) > 1 ? implode(',', $projectIds) : null,
        ], static fn ($v) => $v !== null && $v !== '');
        $insightRequest = Request::create($request->url(), 'GET', $insightQuery);
        $activeInsight = trim((string) $request->get('insight_card', ''));
        $insightCards = collect(app(RiderActivityInsightCardsService::class)->cards($insightRequest))
            ->reject(static fn ($card) => ! empty($card['hidden_in_demo']))
            ->map(static function ($card) use ($insightLabels, $insightClasses, $activeInsight) {
                $key = (string) ($card['key'] ?? '');

                return [
                    'key' => $key,
                    'count' => is_numeric($card['count'] ?? null) ? (0 + $card['count']) : ($card['count'] ?? 0),
                    'label' => $insightLabels[$key] ?? (string) ($card['title'] ?? 'Metric'),
                    'title' => (string) ($card['title'] ?? ($insightLabels[$key] ?? 'Metric')),
                    'class' => $insightClasses[$key] ?? '',
                    'active' => $activeInsight !== '' && $activeInsight === $key,
                ];
            })
            ->values()
            ->all();

        $jobFilterOptions = $this->rosterJobFilterOptions();

        $bootFilters = [
            'fleet' => trim((string) $request->input('fleet', $request->input('fleet_supervisor', ''))),
            'designation' => implode(',', $this->parseDesignationParam($request->input('designation', ''))),
            'favourite' => $request->boolean('favourite'),
            'assignment' => trim((string) $request->input('assignment', '')),
            'off_day' => trim((string) $request->input('off_day', '')),
            'break_time' => trim((string) $request->input('break_time', '')),
            'rider_id' => trim((string) $request->input('rider_id', '')),
            'date_from' => $customRange ? $rangeStart->format('Y-m-d') : trim((string) $request->input('date_from', '')),
            'date_to' => $customRange ? $rangeEnd->format('Y-m-d') : trim((string) $request->input('date_to', '')),
            'hour' => '',
            'under_min' => $request->boolean('under_min'),
            'q' => trim((string) $request->input('q', $request->input('quick_search', ''))),
        ];

        $boot = [
            'project_id' => $projectId,
            'project_ids' => $projectIds,
            'project_name' => $projectName,
            'ops_timezone' => $opsTimezone,
            'projects' => $projectsPayload,
            'date' => $date->format('Y-m-d'),
            'today' => $todayKey,
            'view_mode' => $viewMode,
            'view_start' => $viewStart,
            'custom_range' => (bool) $customRange,
            'range_start' => $rangeStart->format('Y-m-d'),
            'range_end' => $rangeEnd->format('Y-m-d'),
            'month_start' => $monthStart->format('Y-m-d'),
            'month_end' => $monthEnd->format('Y-m-d'),
            'max_off' => $maxOff,
            'online' => $online,
            'active_count' => $activeCount,
            'week_off_counts' => $weekOffCounts,
            'has_roster_data' => $projectId
                ? $this->roster->projectHasRoster($projectId)
                : $this->roster->anyProjectHasRoster($scopeProjectIds !== [] ? $scopeProjectIds : $allProjectIds),
            'station' => '',
            'values' => $this->roster->allowedValues(),
            'weekdays' => RiderRosterService::WEEKDAYS,
            'riders' => $payloadRiders,
            'rider_options' => $riderOptions,
            'fleet_supervisors' => $fleetSupervisors,
            'job_options' => $jobFilterOptions,
            'insight_cards' => $insightCards,
            'insight_card' => $activeInsight,
            'filters' => $bootFilters,
            'pagination' => [
                'page' => (int) $ridersPaginator->currentPage(),
                'per_page' => $paginationParams['is_all'] ? 'all' : (int) $ridersPaginator->perPage(),
                'total' => (int) $ridersPaginator->total(),
                'last_page' => (int) $ridersPaginator->lastPage(),
            ],
            'urls' => [
                'page' => route('attendance.roster'),
                'cell' => route('attendance.roster.cell'),
                'weekOff' => route('attendance.roster.weekOff'),
                'favourite' => route('attendance.roster.favourite'),
                'import' => route('attendance.roster.import'),
                'importTemplate' => route('attendance.roster.import.template', array_filter([
                    'project_id' => $projectId,
                ])),
                'advancedImport' => route('attendance.roster_import.page', array_filter([
                    'project_id' => $projectId,
                ])),
                'liveImport' => route('rider.live_activities_import_page'),
                'unifiedImport' => route('rider.activities_import_page', array_filter([
                    'customer_id' => $projectId,
                    'module' => 'rider',
                    'from_roster' => 1,
                ])),
                'activities' => route('attendance.roster.activities'),
                'insightRiders' => route('attendance.roster.insightRiders'),
                'shifts' => route('attendance.roster.shifts', ['riderId' => '__RIDER__', 'date' => '__DATE__']),
                'export' => route('attendance.roster.export', array_filter([
                    'project_id' => $projectId,
                    'date' => $date->format('Y-m-d'),
                ])),
                'summary' => route('attendance.summary', ['user_type' => 'rider']),
                'report' => route('attendance.index', ['ref_type' => 'rider']),
                'riderActivities' => safe_route('rider.activities', ['id' => '__RIDER__'], 'riders/activities/__RIDER__'),
                'sendEmail' => safe_route('rider.sendemail', ['id' => '__RIDER__'], 'riders/sendemail/__RIDER__'),
                'timeline' => safe_route('rider.job_status', ['id' => '__RIDER__'], 'riders/job_status/__RIDER__'),
            ],
            'min_hours_per_day' => $minHours,
            'min_orders_per_day' => $duty['min_orders'],
            'duty_req_mode' => $duty['mode'],
            'max_shifts_per_day' => $maxShifts,
            'csrf' => csrf_token(),
            'can_import' => auth()->user()
                && (auth()->user()->can('riders_attendance_create') || auth()->user()->can('riders_attendance_edit')),
            'can_edit_live_manual' => (bool) auth()->user()?->can('riders_live_activities_create'),
            'can_email' => (bool) auth()->user()?->can('email_create'),
            'can_timeline' => (bool) auth()->user()?->can('riders_timeline_create'),
        ];

        $alertsCount = 0;
        if (auth()->user()?->can('riders_activities_view')) {
            $alertsCount = app(RiderActivityInsightCardsService::class)->alertsCount($request, 'activities');
        }

        $viewData = [
            'userType' => 'rider',
            'projectId' => $projectId,
            'projectName' => $projectName,
            'projects' => $projects,
            'projectAttendanceCards' => $projectAttendanceCards,
            'fleetSupervisors' => $fleetSupervisors,
            'jobFilterOptions' => $jobFilterOptions,
            'alertsCount' => $alertsCount,
            'date' => $date,
            'viewMode' => $viewMode,
            'boot' => $boot,
            'ridersPaginator' => $ridersPaginator,
            'minHoursPerDay' => $minHours,
            'rosterExportUrl' => route('attendance.roster.export', array_filter([
                'project_id' => $projectId,
                'date' => $date->format('Y-m-d'),
            ])),
            'canEditManual' => (bool) auth()->user()?->can('riders_live_activities_create'),
        ];

        if (SoftNavigation::wantsAttendanceRosterFragment($request)) {
            return view('attendance.partials.content.roster_grid', $viewData);
        }

        return view('attendance.roster', $viewData);
    }

    /**
     * Bulk Live Activities (today) + Rider Activities (past) for the roster window.
     */
    public function activities(Request $request, LiveManualUpdateService $manual, LiveAttendanceResolver $attendanceResolver)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $projectIds = $this->resolveProjectIds($request);
        $projectId = count($projectIds) === 1 ? $projectIds[0] : null;

        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $opsTimezone = AppTimezone::forCompany($companyId);
        $opsToday = AppTimezone::now($opsTimezone)->toDateString();
        $from = trim((string) $request->get('from', $opsToday));
        $to = trim((string) $request->get('to', $opsToday));
        try {
            $fromDate = Carbon::parse($from, $opsTimezone)->startOfDay();
            $toDate = Carbon::parse($to, $opsTimezone)->startOfDay();
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid from/to date.'], 422);
        }
        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $hasRiderIdsParam = $request->exists('rider_ids');
        $requestedIds = $this->parseRiderIdsParam($request->input('rider_ids'));
        $allowedQuery = $this->roster->projectRidersQuery($projectId, true, false, $projectId ? [] : $projectIds);
        // When the grid sends rider_ids (even empty), stay scoped to that page.
        if ($hasRiderIdsParam) {
            $allowedQuery->whereIn('id', $requestedIds !== [] ? $requestedIds : [0]);
        }
        $riders = $allowedQuery->orderBy('name')->get(['id', 'name', 'customer_id']);
        $riderIds = $riders->pluck('id')->map(fn ($id) => (int) $id)->all();
        $projectMap = [];
        foreach ($riders as $r) {
            $projectMap[(int) $r->id] = $projectId ?: ((int) ($r->customer_id ?? 0) ?: null);
        }
        $rosterProjectByRiderDate = [];
        if ($riderIds !== []) {
            $rosterRows = Roster::query()
                ->whereIn('rider_id', $riderIds)
                ->whereDate('date', '>=', $fromDate->toDateString())
                ->whereDate('date', '<=', $toDate->toDateString())
                ->get(['rider_id', 'project_id', 'date']);
            foreach ($rosterRows as $rosterRow) {
                $ymd = Carbon::parse($rosterRow->date)->toDateString();
                $rosterProjectByRiderDate[(int) $rosterRow->rider_id][$ymd] = RiderActivityProject::normalizeId($rosterRow->project_id);
            }
        }
        $wantedProjectFor = function (int $riderId, ?string $ymd = null) use ($projectId, $projectMap, $rosterProjectByRiderDate): ?int {
            if ($projectId) {
                return (int) $projectId;
            }
            if ($ymd && ! empty($rosterProjectByRiderDate[$riderId][$ymd])) {
                return (int) $rosterProjectByRiderDate[$riderId][$ymd];
            }

            return $projectMap[$riderId] ?? null;
        };

        $importSettings = $projectId
            ? (new \App\Services\Attendance\RosterImportMappingService)->resolve($projectId)
            : \App\Services\Attendance\RosterImportMappingService::defaultsForProject(null);
        $duty = $this->projectDutyRequirements((int) ($projectId ?? 0), $importSettings);
        $minHours = $duty['min_hours'];
        $customer = $duty['customer'];
        $dutyOpts = [
            'min_hours' => $minHours,
            'min_orders' => $duty['min_orders'],
            'mode' => $duty['mode'],
            'customer' => $customer,
        ];

        $live = [];
        if ($riderIds !== []) {
            $liveProjectMap = $projectMap;
            if (! $projectId) {
                foreach ($riders as $liveRider) {
                    $liveProjectMap[(int) $liveRider->id] = $wantedProjectFor((int) $liveRider->id, $opsToday);
                }
            }
            $dutyMetaByRider = $this->roster->todayDutyByRider($liveProjectMap);
            $rosterShiftsByRider = $manual->rosterShiftsForRiders(
                $riderIds,
                $liveProjectMap,
                Carbon::parse($opsToday, $opsTimezone)->startOfDay()
            );
            $liveRows = liveactivities::query()
                ->whereIn('rider_id', $riderIds)
                ->whereDate('date', $opsToday)
                ->orderBy('id')
                ->get()
                ->filter(function ($row) use ($wantedProjectFor, $opsToday) {
                    $rid = (int) $row->rider_id;
                    $wanted = $wantedProjectFor($rid, $opsToday);

                    return RiderActivityProject::rowMatches(
                        isset($row->customer_id) ? (int) $row->customer_id : null,
                        $wanted ? (int) $wanted : null,
                        $wanted ? (int) $wanted : null
                    );
                })
                ->keyBy(fn($row) => (int) $row->rider_id);
            $dubaiNow = AppTimezone::now($opsTimezone);

            foreach ($riders as $rider) {
                $rid = (int) $rider->id;
                $dutyMeta = $dutyMetaByRider[$rid]
                    ?? ['value' => null, 'has_roster' => false, 'label' => '—'];
                $rosterShifts = $rosterShiftsByRider[$rid] ?? [];
                $liveRow = $liveRows->get($rid);
                $resolved = $manual->resolve($liveRow, $dutyMeta, $rosterShifts, $dubaiNow, true, null, $dutyOpts);
                $live[(string) $rid] = [
                    'rider_id' => $rid,
                    'name' => (string) $rider->name,
                    'date' => $opsToday,
                    'resolved' => $resolved,
                    'card_html' => $manual->cardHtml($resolved),
                    'has_live_row' => $liveRow !== null,
                ];
            }
        }

        $activities = [];
        foreach ($riderIds as $rid) {
            $activities[(string) $rid] = [];
        }
        if ($riderIds !== [] && $fromDate->lt(Carbon::parse($opsToday, $opsTimezone)->startOfDay())) {
            $pastEnd = min(
                $toDate->copy(),
                Carbon::parse($opsToday, $opsTimezone)->subDay()->startOfDay()
            );
            if ($fromDate->lte($pastEnd)) {
                $rows = RiderActivities::query()
                    ->whereIn('rider_id', $riderIds)
                    ->whereDate('date', '>=', $fromDate->toDateString())
                    ->whereDate('date', '<=', $pastEnd->toDateString())
                    ->orderBy('id')
                    ->get();
                $activityDays = [];
                foreach ($rows as $row) {
                    $rid = (string) ((int) $row->rider_id);
                    $ymd = Carbon::parse($row->date)->toDateString();
                    if ($ymd >= $opsToday) {
                        continue;
                    }
                    $activityDays[$rid][$ymd] = true;
                    $wanted = $wantedProjectFor((int) $row->rider_id, $ymd);
                    if (! RiderActivityProject::rowMatches(
                        isset($row->customer_id) ? (int) $row->customer_id : null,
                        $wanted ? (int) $wanted : null,
                        $wanted ? (int) $wanted : null
                    )) {
                        continue;
                    }
                    $hours = round((float) ($row->login_hr ?? 0), 1);
                    $orders = (int) ($row->delivered_orders ?? 0);
                    $rowCustomer = $customer;
                    $rowMinHours = $minHours;
                    $rowMinOrders = $duty['min_orders'];
                    $rowMode = $duty['mode'];
                    if (! $projectId) {
                        $rowProjectId = RiderActivityProject::normalizeId($row->customer_id ?? $wanted);
                        if ($rowProjectId) {
                            $rowDuty = $this->projectDutyRequirements($rowProjectId, $importSettings);
                            $rowCustomer = $rowDuty['customer'];
                            $rowMinHours = $rowDuty['min_hours'];
                            $rowMinOrders = $rowDuty['min_orders'];
                            $rowMode = $rowDuty['mode'];
                        }
                    }
                    $dayStatus = $rowCustomer
                        ? $rowCustomer->resolveActivityDayStatus($hours, (float) $orders, $rowMinHours)
                        : $this->resolveRiderActivityDayStatus($hours, (float) $orders, $rowMinHours);
                    $ontimeRaw = (float) ($row->ontime_orders_percentage ?? 0);
                    $ontimePct = $ontimeRaw > 0 && $ontimeRaw <= 1
                        ? round($ontimeRaw * 100, 1)
                        : round($ontimeRaw, 1);
                    $loginDisplay = $attendanceResolver->formatLoginDisplay($row->login_at);
                    if ($loginDisplay === '—') {
                        $loginDisplay = null;
                    }
                    $logoutDisplay = $attendanceResolver->formatLoginDisplay($row->logout_at);
                    if ($logoutDisplay === '—') {
                        $logoutDisplay = null;
                    }

                    $activities[$rid][$ymd] = [
                        'status' => $dayStatus,
                        'hours' => $hours,
                        'orders' => $orders,
                        'rejected' => (int) ($row->rejected_orders ?? 0),
                        'ontime' => $ontimePct . '%',
                        'min_hours' => $rowMinHours,
                        'min_orders' => $rowMinOrders,
                        'duty_req_mode' => $rowMode,
                        'login' => $loginDisplay,
                        'logout' => $logoutDisplay,
                    ];
                }

                // Hollow activity rows (0h / 0 orders) still render as Absent on the roster.
                // Manual attendance Present + orders/hours must win so the sheet and roster agree.
                $attRows = Attendance::query()
                    ->where('ref_type', 'rider')
                    ->whereIn('ref_id', $riderIds)
                    ->whereDate('date', '>=', $fromDate->toDateString())
                    ->whereDate('date', '<=', $pastEnd->toDateString())
                    ->get(['ref_id', 'date', 'status', 'total_orders', 'working_hours', 'rejected_orders']);
                foreach ($attRows as $att) {
                    $rid = (string) ((int) $att->ref_id);
                    $ymd = $att->date instanceof Carbon
                        ? $att->date->toDateString()
                        : Carbon::parse($att->date)->toDateString();
                    if ($ymd >= $opsToday) {
                        continue;
                    }

                    $attHours = round((float) ($att->working_hours ?? 0), 1);
                    $attOrders = (int) ($att->total_orders ?? 0);
                    if ($attHours <= 0 && $attOrders <= 0) {
                        continue;
                    }

                    // Attendance has no project. Use it only when this rider/date has no activity row at all,
                    // so another project's hours cannot land on this project's past-day cards.
                    if (! empty($activityDays[$rid][$ymd])) {
                        continue;
                    }

                    $existing = $activities[$rid][$ymd] ?? null;
                    $existingHollow = $existing === null
                        || (
                            (float) ($existing['hours'] ?? 0) <= 0
                            && (int) ($existing['orders'] ?? 0) <= 0
                        );
                    if (! $existingHollow) {
                        continue;
                    }

                    $rowCustomer = $customer;
                    $rowMinHours = $minHours;
                    $rowMinOrders = $duty['min_orders'];
                    $rowMode = $duty['mode'];
                    if (! $projectId) {
                        $wantedAtt = $wantedProjectFor((int) $att->ref_id, $ymd);
                        $rowProjectId = RiderActivityProject::normalizeId($wantedAtt);
                        if ($rowProjectId) {
                            $rowDuty = $this->projectDutyRequirements($rowProjectId, $importSettings);
                            $rowCustomer = $rowDuty['customer'];
                            $rowMinHours = $rowDuty['min_hours'];
                            $rowMinOrders = $rowDuty['min_orders'];
                            $rowMode = $rowDuty['mode'];
                        }
                    }
                    $dayStatus = $rowCustomer
                        ? $rowCustomer->resolveActivityDayStatus($attHours, (float) $attOrders, $rowMinHours)
                        : $this->resolveRiderActivityDayStatus($attHours, (float) $attOrders, $rowMinHours);

                    $activities[$rid][$ymd] = [
                        'status' => $dayStatus,
                        'hours' => $attHours,
                        'orders' => $attOrders,
                        'rejected' => (int) ($att->rejected_orders ?? ($existing['rejected'] ?? 0)),
                        'ontime' => $existing['ontime'] ?? '0%',
                        'min_hours' => $rowMinHours,
                        'min_orders' => $rowMinOrders,
                        'duty_req_mode' => $rowMode,
                        'login' => $existing['login'] ?? null,
                        'logout' => $existing['logout'] ?? null,
                    ];
                }
            }
        }

        return response()->json([
            'today' => $opsToday,
            'live' => $live,
            'activities' => $activities,
            'duty' => [
                'min_hours' => $minHours,
                'min_orders' => $duty['min_orders'],
                'mode' => $duty['mode'],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $importSettings
     * @return array{min_hours: float, min_orders: ?int, mode: string, customer: ?Customers}
     */
    private function projectDutyRequirements(int $projectId, array $importSettings = []): array
    {
        $fallbackHours = (float) ($importSettings['min_hours_per_day'] ?? 11);
        $customer = $projectId > 0
            ? Customers::query()->find($projectId)
            : null;

        return [
            'min_hours' => $customer
                ? $customer->effectiveDutyReqHours($fallbackHours)
                : $fallbackHours,
            'min_orders' => $customer?->effectiveDutyReqOrders(),
            'mode' => $customer
                ? $customer->dutyReqModeNormalized()
                : Customers::DUTY_REQ_MODE_BOTH,
            'customer' => $customer,
        ];
    }

    private function resolveRiderActivityDayStatus(float $hours, float $orders, float $minHours = 11.0): string
    {
        // Fallback when no project customer is loaded — hours-only threshold.
        if ($hours <= 0 && $orders <= 0) {
            return 'absent';
        }

        return $hours >= $minHours ? 'present' : 'invalid';
    }

    public function export(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
        if (! $projectId) {
            return redirect()
                ->route('attendance.roster')
                ->with('error', 'Select a project before exporting the roster.');
        }

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }
        $date = Carbon::parse($rawDate);
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        $riders = $this->roster->projectRiders($projectId, true);
        $riderIds = $riders->pluck('id')->map(fn($id) => (int) $id)->all();
        $settings = $this->roster->settingsMap($projectId, $riderIds);
        $cells = $this->roster->cellsMap($projectId, $riderIds, $monthStart, $monthEnd);
        $importSettings = (new \App\Services\Attendance\RosterImportMappingService)->resolve($projectId);
        $shifts = $this->roster->shiftsMap(
            $projectId,
            $riderIds,
            $monthStart,
            $monthEnd,
            (float) ($importSettings['min_hours_per_day'] ?? 11)
        );

        $projectName = (string) (company_table('customers')->where('id', $projectId)->value('name') ?: 'project');
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', strtolower($projectName)) ?: 'project';
        $filename = 'roster-' . $safeName . '-' . $date->format('Y-m') . '.csv';
        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();

        return response()->streamDownload(function () use ($riders, $settings, $cells, $shifts, $monthStart, $monthEnd, $phpDateFormat) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, [
                'Date',
                'Rider Name',
                'Transporter ID',
                'Status',
                'Break Time',
                'Week Off Day',
                'Shift / Status',
                'Shift Count',
                'Shift Ranges',
                'Total Hours',
            ]);

            $cursor = $monthStart->copy();
            while ($cursor->lte($monthEnd)) {
                $ymd = $cursor->format('Y-m-d');
                $displayDate = $cursor->format($phpDateFormat);
                foreach ($riders as $rider) {
                    $riderId = (int) $rider->id;
                    $dayShifts = $shifts[$riderId][$ymd] ?? null;
                    $value = $cells[$riderId][$ymd] ?? null;
                    if (($value === null || $value === '') && empty($dayShifts['count'])) {
                        continue;
                    }
                    $setting = $settings[$riderId] ?? ['week_off_day' => null, 'break_time' => null];
                    $ranges = '';
                    if (! empty($dayShifts['shifts'])) {
                        $ranges = implode('; ', array_map(static function ($s) {
                            return substr((string) $s['start_time'], 0, 5) . '-' . substr((string) $s['end_time'], 0, 5);
                        }, $dayShifts['shifts']));
                    }
                    fputcsv($handle, [
                        $displayDate,
                        (string) $rider->name,
                        (string) ($rider->rider_id ?? ''),
                        'Active',
                        (string) ($setting['break_time'] ?? ''),
                        (string) ($setting['week_off_day'] ?? ''),
                        (string) ($value ?? ''),
                        (int) ($dayShifts['count'] ?? 0),
                        $ranges,
                        (string) ($dayShifts['total_hours'] ?? ''),
                    ]);
                }
                $cursor->addDay();
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection  $projects
     * @return \Illuminate\Support\Collection<int, array{id:int,name:string,present:int,absent:int,sel:bool}>
     */
    private function buildProjectAttendanceCards($projects, ?int $projectId, string $todayKey)
    {
        if ($projects->isEmpty()) {
            return collect();
        }

        $ridersTable = (new Riders)->getTable();
        $attTable = (new Attendance)->getTable();

        $activeBase = $this->roster->projectRidersQuery(null, true, false);
        $activeIds = (clone $activeBase)->pluck('id');
        if ($activeIds->isEmpty()) {
            return collect();
        }

        $countsByProject = (clone $activeBase)
            ->select([
                'customer_id',
                DB::raw('COUNT(*) as rider_count'),
            ])
            ->whereNotNull('customer_id')
            ->where('customer_id', '>', 0)
            ->groupBy('customer_id')
            ->pluck('rider_count', 'customer_id');

        $statusRows = Attendance::query()
            ->from($attTable)
            ->join($ridersTable, $ridersTable.'.id', '=', $attTable.'.ref_id')
            ->where($attTable.'.ref_type', 'rider')
            ->whereDate($attTable.'.date', $todayKey)
            ->whereIn($attTable.'.ref_id', $activeIds)
            ->whereNotNull($ridersTable.'.customer_id')
            ->where($ridersTable.'.customer_id', '>', 0)
            ->select([
                DB::raw($ridersTable.'.customer_id as customer_id'),
                DB::raw('SUM(CASE WHEN '.$attTable.".status IN ('present','late','half day') THEN 1 ELSE 0 END) as present_count"),
                DB::raw('SUM(CASE WHEN '.$attTable.".status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
            ])
            ->groupBy($ridersTable.'.customer_id')
            ->get()
            ->keyBy(fn ($row) => (int) $row->customer_id);

        $projectNames = $projects->keyBy('id');

        return $countsByProject
            ->map(function ($riderCount, $customerId) use ($statusRows, $projectNames, $projectId) {
                $customerId = (int) $customerId;
                if ($customerId <= 0 || ! $projectNames->has($customerId)) {
                    return null;
                }
                $row = $statusRows->get($customerId);

                return [
                    'id' => $customerId,
                    'name' => (string) $projectNames[$customerId]->name,
                    'present' => (int) ($row->present_count ?? 0),
                    'absent' => (int) ($row->absent_count ?? 0),
                    'sel' => $projectId !== null && (int) $projectId === $customerId,
                ];
            })
            ->filter()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Insight card rider IDs (lazy — not embedded in roster boot).
     */
    public function insightRiders(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $key = trim((string) $request->get('insight_card', ''));
        if ($key === '') {
            return response()->json(['rider_ids' => []]);
        }

        $projectIds = $this->resolveProjectIds($request);
        $projectId = count($projectIds) === 1 ? $projectIds[0] : null;
        $insightQuery = array_filter([
            'customer_id' => $projectId,
            'customer_ids' => count($projectIds) > 1 ? implode(',', $projectIds) : null,
            'insight_card' => $key,
        ], static fn ($v) => $v !== null && $v !== '');
        $insightRequest = Request::create($request->url(), 'GET', $insightQuery);
        $ids = app(RiderActivityInsightCardsService::class)->riderIdsForCard($key, $insightRequest);

        return response()->json(['rider_ids' => array_values(array_map('intval', $ids))]);
    }

    private function resolveProjectId(Request $request): ?int
    {
        $ids = $this->resolveProjectIds($request);

        return count($ids) === 1 ? $ids[0] : null;
    }

    /**
     * @return list<int>
     */
    private function resolveProjectIds(Request $request): array
    {
        $raw = $request->input('project_id', $request->input('project_ids'));
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $parts = is_array($raw) ? $raw : (preg_split('/[,\s]+/', (string) $raw) ?: []);
        $ids = [];
        foreach ($parts as $part) {
            if (in_array(strtolower(trim((string) $part)), ['', '0', 'all'], true)) {
                continue;
            }
            $id = (int) $part;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @return list<string>
     */
    private function parseDesignationParam(mixed $raw): array
    {
        $parts = is_array($raw) ? $raw : (preg_split('/\s*,\s*/', trim((string) $raw)) ?: []);
        $jobs = [];
        foreach ($parts as $part) {
            $job = trim((string) $part);
            if ($job === '' || strcasecmp($job, 'all') === 0) {
                continue;
            }
            $jobs[strtolower($job)] = $job;
        }

        return array_values($jobs);
    }

    /**
     * Explicit from/to dates take priority over week / 15-day / month windows.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    private function customRosterDateRange(Request $request): ?array
    {
        $fromRaw = trim((string) $request->input('date_from', ''));
        $toRaw = trim((string) $request->input('date_to', ''));
        if ($fromRaw === '' && $toRaw === '') {
            return null;
        }

        try {
            $from = Carbon::parse($fromRaw !== '' ? $fromRaw : $toRaw)->startOfDay();
            $to = Carbon::parse($toRaw !== '' ? $toRaw : $fromRaw)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /**
     * Visible roster data window (not the old −6 / +4 month buffer).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function visibleDataRange(Carbon $date, string $viewMode, string $todayKey): array
    {
        $anchor = $date->copy()->startOfDay();
        $today = Carbon::parse($todayKey)->startOfDay();

        if ($viewMode === 'month') {
            return [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()];
        }

        $len = $viewMode === 'week' ? 7 : 15;
        $back = $viewMode === 'week' ? 3 : 7;
        if ($anchor->equalTo($today)) {
            $start = $today->copy()->subDays($back);
        } else {
            $start = $anchor->copy();
        }
        $end = $start->copy()->addDays($len - 1);

        return [$start->copy()->subDays(7)->startOfDay(), $end->copy()->addDays(7)->startOfDay()];
    }

    /**
     * @return list<int>
     */
    private function parseRiderIdsParam(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_unique(array_filter(array_map('intval', $raw))));
        }
        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_unique(array_filter(array_map(
                'intval',
                preg_split('/[,\s]+/', $raw) ?: []
            ))));
        }

        return [];
    }

    /**
     * Job (designation) options for the roster filter sidebar.
     *
     * @return list<array{value: string, label: string}>
     */
    private function rosterJobFilterOptions(): array
    {
        $seen = [];
        $options = [];

        foreach (RiderEmploymentStatusService::ACTIVE_DESIGNATIONS as $job) {
            $job = trim((string) $job);
            if ($job === '') {
                continue;
            }
            $key = strtolower($job);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $options[] = ['value' => $job, 'label' => $job];
        }

        $fromDb = Riders::query()
            ->whereNotNull('designation')
            ->where('designation', '!=', '')
            ->distinct()
            ->orderBy('designation')
            ->pluck('designation');

        foreach ($fromDb as $job) {
            $job = trim((string) $job);
            if ($job === '') {
                continue;
            }
            $key = strtolower($job);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $options[] = ['value' => $job, 'label' => $job];
        }

        return $options;
    }

    private function applyRosterListFilters(
        Builder $query,
        Request $request,
        ?int $projectId,
        Carbon $rangeStart,
        Carbon $rangeEnd,
        string $focusYmd,
        float $minHours,
        array $projectIds = []
    ): void {
        $fleet = trim((string) $request->input('fleet', $request->input('fleet_supervisor', '')));
        if ($fleet !== '') {
            $query->where('fleet_supervisor', $fleet);
        }

        $designations = $this->parseDesignationParam($request->input('designation', ''));
        if ($designations !== []) {
            $query->whereIn('designation', $designations);
        }

        $favouriteProjectIds = $projectId ? [$projectId] : $projectIds;
        if ($request->boolean('favourite') && $favouriteProjectIds !== [] && Auth::id()) {
            $favIds = [];
            foreach ($favouriteProjectIds as $favProjectId) {
                $favIds = array_merge($favIds, $this->roster->favouriteRiderIds((int) Auth::id(), (int) $favProjectId));
            }
            $favIds = array_values(array_unique($favIds));
            $query->whereIn('id', $favIds !== [] ? $favIds : [0]);
        }

        if ($request->filled('rider_id')) {
            $query->where('id', (int) $request->input('rider_id'));
        }

        $q = trim((string) $request->input('q', $request->input('quick_search', '')));
        if ($q !== '') {
            $term = '%'.$q.'%';
            $query->where(function (Builder $inner) use ($term) {
                $inner->where('name', 'like', $term)
                    ->orWhere('rider_id', 'like', $term);
            });
        }

        $offDay = trim((string) $request->input('off_day', ''));
        if ($offDay !== '') {
            $settings = \App\Models\RosterRiderSetting::query()->select('rider_id', 'week_off_day');
            if ($projectId) {
                $settings->where('project_id', $projectId);
            }
            if ($offDay === '__none__') {
                $withOff = (clone $settings)
                    ->whereNotNull('week_off_day')
                    ->where('week_off_day', '!=', '')
                    ->pluck('rider_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if ($withOff !== []) {
                    $query->whereNotIn('id', $withOff);
                }
            } else {
                $ids = $settings->where('week_off_day', $offDay)->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
                $query->whereIn('id', $ids !== [] ? $ids : [0]);
            }
        }

        $breakTime = trim((string) $request->input('break_time', ''));
        if ($breakTime !== '') {
            $settings = \App\Models\RosterRiderSetting::query()->select('rider_id', 'break_time');
            if ($projectId) {
                $settings->where('project_id', $projectId);
            }
            if ($breakTime === '__none__') {
                $withBreak = (clone $settings)
                    ->whereNotNull('break_time')
                    ->where('break_time', '!=', '')
                    ->pluck('rider_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if ($withBreak !== []) {
                    $query->whereNotIn('id', $withBreak);
                }
            } elseif ($breakTime === '__any__') {
                $ids = $settings
                    ->whereNotNull('break_time')
                    ->where('break_time', '!=', '')
                    ->pluck('rider_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $query->whereIn('id', $ids !== [] ? $ids : [0]);
            } else {
                $ids = $settings->where('break_time', $breakTime)->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
                $query->whereIn('id', $ids !== [] ? $ids : [0]);
            }
        }

        $insightKey = trim((string) $request->input('insight_card', ''));
        if ($insightKey !== '' && $insightKey !== RiderActivityInsightCardsService::KEY_TOTAL) {
            $insightQuery = array_filter([
                'customer_id' => $projectId,
                'customer_ids' => count($projectIds) > 1 ? implode(',', $projectIds) : null,
                'insight_card' => $insightKey,
            ], static fn ($v) => $v !== null && $v !== '');
            $insightRequest = Request::create($request->url(), 'GET', $insightQuery);
            $ids = app(RiderActivityInsightCardsService::class)->riderIdsForCard($insightKey, $insightRequest);
            $query->whereIn('id', $ids !== [] ? $ids : [0]);
        }

        $assignment = trim((string) $request->input('assignment', ''));
        if ($assignment !== '') {
            $this->applyAssignmentFilter($query, $assignment, $projectId, $focusYmd, $minHours);
        }

        $underMin = $request->boolean('under_min');

        if ($underMin) {
            $this->applyRosterMarkFilters($query, $projectId, $rangeStart->copy(), $rangeEnd->copy(), null, true, $minHours, false);
        }
    }

    private function applyAssignmentFilter(Builder $query, string $assignment, ?int $projectId, string $focusYmd, float $minHours): void
    {
        $cellQuery = \App\Models\Roster::query()->whereDate('date', $focusYmd);
        if ($projectId) {
            $cellQuery->where('project_id', $projectId);
        }
        $shiftQuery = \App\Models\RosterShift::query()->whereDate('roster_date', $focusYmd);
        if ($projectId) {
            $shiftQuery->where('project_id', $projectId);
        }

        if ($assignment === 'shift') {
            $shiftIds = (clone $shiftQuery)->distinct()->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
            $cellShiftIds = (clone $cellQuery)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->where('value', 'not like', '%off%')
                ->get(['rider_id', 'value'])
                ->filter(function ($row) {
                    $v = trim((string) $row->value);

                    return (bool) preg_match('/^\d{1,2}:\d{2}\s*(AM|PM)$/i', $v);
                })
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_values(array_unique(array_merge($shiftIds, $cellShiftIds)));
            $query->whereIn('id', $ids !== [] ? $ids : [0]);

            return;
        }

        if ($assignment === 'off') {
            $ids = (clone $cellQuery)
                ->whereRaw('LOWER(TRIM(value)) = ?', ['week off'])
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $query->whereIn('id', $ids !== [] ? $ids : [0]);

            return;
        }

        if ($assignment === 'blank') {
            $marked = (clone $cellQuery)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $withShifts = (clone $shiftQuery)->distinct()->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
            $exclude = array_values(array_unique(array_merge($marked, $withShifts)));
            if ($exclude !== []) {
                $query->whereNotIn('id', $exclude);
            }

            return;
        }

        if ($assignment === 'other') {
            $ids = (clone $cellQuery)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->get(['rider_id', 'value'])
                ->filter(function ($row) {
                    $v = trim((string) $row->value);
                    if ($v === '' || strcasecmp($v, 'Week off') === 0) {
                        return false;
                    }

                    return ! (bool) preg_match('/^\d{1,2}:\d{2}\s*(AM|PM)$/i', $v);
                })
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $withShifts = (clone $shiftQuery)->distinct()->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
            $ids = array_values(array_diff($ids, $withShifts));
            $query->whereIn('id', $ids !== [] ? $ids : [0]);

            return;
        }

        if ($assignment === 'under_min') {
            $focus = Carbon::parse($focusYmd)->startOfDay();
            $this->applyRosterMarkFilters($query, $projectId, $focus, $focus, null, true, $minHours, false);

            return;
        }

        $ids = (clone $cellQuery)
            ->whereRaw('LOWER(TRIM(value)) = ?', [strtolower($assignment)])
            ->pluck('rider_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $query->whereIn('id', $ids !== [] ? $ids : [0]);
    }

    private function applyRosterMarkFilters(
        Builder $query,
        ?int $projectId,
        Carbon $from,
        Carbon $to,
        ?int $hour,
        bool $underMin,
        float $minHours,
        bool $requireAnyMark
    ): void {
        $ids = null;

        if ($requireAnyMark) {
            $cellIds = \App\Models\Roster::query()
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->distinct()
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $shiftIds = \App\Models\RosterShift::query()
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->whereBetween('roster_date', [$from->toDateString(), $to->toDateString()])
                ->distinct()
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_values(array_unique(array_merge($cellIds, $shiftIds)));
        }

        if ($hour !== null) {
            $hourIds = \App\Models\RosterShift::query()
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->whereBetween('roster_date', [$from->toDateString(), $to->toDateString()])
                ->whereRaw('HOUR(start_time) = ?', [$hour % 24])
                ->distinct()
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            // Also match legacy cell labels like "10:00 AM"
            $ampm = $hour >= 12 ? 'PM' : 'AM';
            $h12 = $hour % 12;
            if ($h12 === 0) {
                $h12 = 12;
            }
            $label = $h12.':00 '.$ampm;
            $cellHourIds = \App\Models\Roster::query()
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->where('value', $label)
                ->distinct()
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $hourIds = array_values(array_unique(array_merge($hourIds, $cellHourIds)));
            $ids = $ids === null ? $hourIds : array_values(array_intersect($ids, $hourIds));
        }

        if ($underMin) {
            $underIds = \App\Models\RosterShift::query()
                ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
                ->whereBetween('roster_date', [$from->toDateString(), $to->toDateString()])
                ->select('rider_id', 'roster_date', DB::raw('SUM(hours) as total_hours'))
                ->groupBy('rider_id', 'roster_date')
                ->havingRaw('SUM(hours) > 0 AND SUM(hours) < ?', [$minHours])
                ->pluck('rider_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
            $ids = $ids === null ? $underIds : array_values(array_intersect($ids, $underIds));
        }

        if ($ids !== null) {
            $query->whereIn('id', $ids !== [] ? $ids : [0]);
        }
    }

    public function updateCell(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
            'date' => 'required|date',
            'value' => 'nullable|string|max:64',
            'range_end' => 'nullable|date',
            // When clearing a status only, leave confirmed shifts intact.
            'keep_shifts' => 'sometimes|boolean',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $rangeEnd = Carbon::parse($data['range_end'] ?? Carbon::parse($data['date'])->endOfMonth()->addDays(45));
        $keepShifts = (bool) ($data['keep_shifts'] ?? false);
        $rawValue = $data['value'] ?? null;
        $clearing = $rawValue === null || trim((string) $rawValue) === '';

        try {
            // Setting a status / unassign clears shifts. Clearing status with keep_shifts does not.
            if (! $keepShifts) {
                $this->roster->clearShiftsForDate((int) $data['rider_id'], $data['date']);
            }

            $result = $this->roster->setCell(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['date'],
                $rawValue,
                $rangeEnd
            );

            if ($keepShifts && $clearing) {
                $restored = $this->roster->restoreCellFromShifts(
                    (int) $data['project_id'],
                    (int) $data['rider_id'],
                    $data['date']
                );
                if ($restored !== null) {
                    $result['cells'][$data['date']] = $restored;
                }
                $result['toast'] = 'Status cleared';
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        if ($keepShifts) {
            $day = Carbon::parse($data['date']);
            $map = $this->roster->shiftsMap(
                (int) $data['project_id'],
                [(int) $data['rider_id']],
                $day->copy()->startOfDay(),
                $day->copy()->endOfDay()
            );
            $payload = $map[(int) $data['rider_id']][$data['date']] ?? [
                'shifts' => [],
                'count' => 0,
                'total_hours' => 0,
                'under_min' => false,
                'min_hours' => 11,
            ];
            $result['shifts'] = [
                'date' => $data['date'],
                'payload' => $payload,
            ];
        } else {
            $result['shifts'] = [
                'date' => $data['date'],
                'payload' => [
                    'shifts' => [],
                    'count' => 0,
                    'total_hours' => 0,
                    'under_min' => false,
                    'min_hours' => 11,
                ],
            ];
        }

        return response()->json(['success' => true] + $result);
    }

    public function updateShifts(Request $request, $rider, string $date)
    {
        $rider = (int) $rider;

        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'nullable|integer',
            // Body date is preferred — route {date} has been mis-bound as rider id before,
            // and Eloquent's date cast treats numeric values as Unix timestamps (→ 1970-01-01).
            'date' => 'nullable|date_format:Y-m-d',
            // Roster editor: many same-day blocks allowed; last may end next calendar day.
            'shifts' => 'present|array|max:48',
            'shifts.*.start_time' => 'required|string|max:16',
            'shifts.*.end_time' => 'required|string|max:16',
            'shifts.*.zone' => 'nullable|string|max:255',
            'shifts.*.end_next_day' => 'sometimes|boolean',
            // How many calendar days (including start) to apply the same schedule.
            'apply_days' => 'sometimes|integer|min:1|max:60',
        ]);

        // Prefer body rider_id; fall back to route {riderId}. Also accept legacy {rider}.
        $rawRider = $data['rider_id'] ?? $rider ?: $request->route('rider');
        $riderModel = $this->resolveRosterRider($rawRider);
        if (! $riderModel) {
            return response()->json(['success' => false, 'message' => 'Rider not found.'], 404);
        }
        $resolvedRiderId = (int) $riderModel->id;

        try {
            $rosterDate = $this->normalizeRosterDate($data['date'] ?? $date);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $this->assertRiderInProject((int) $data['project_id'], $resolvedRiderId);

        $importSettings = (new \App\Services\Attendance\RosterImportMappingService)->resolve((int) $data['project_id']);
        $duty = $this->projectDutyRequirements((int) $data['project_id'], $importSettings);
        $minHours = $duty['min_hours'];
        // Manual roster form is not capped by import "max shifts / day" (often 4).
        $maxShifts = max(48, (int) ($importSettings['max_shifts_per_day'] ?? 0));
        $mergeAdjacent = (bool) ($importSettings['merge_adjacent'] ?? true);
        $mergeSameZoneOnly = (bool) ($importSettings['merge_same_zone_only'] ?? true);
        $applyDays = (int) ($data['apply_days'] ?? 1);

        try {
            $result = $this->roster->replaceShiftsAcrossDays(
                (int) $data['project_id'],
                $resolvedRiderId,
                $rosterDate,
                $data['shifts'],
                $applyDays,
                $minHours,
                $maxShifts,
                Auth::id(),
                $mergeAdjacent,
                $mergeSameZoneOnly
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            $friendly = 'Could not save shifts. Please refresh and try again.';
            if (str_contains($e->getMessage(), 'Duplicate') || (string) $e->getCode() === '23000') {
                $friendly = 'A shift already exists for this rider on that date. Refresh the roster and try again.';
            }

            return response()->json(['success' => false, 'message' => $friendly], 422);
        }

        $rangeEnd = Carbon::parse($rosterDate)->addDays(max(0, $applyDays - 1));
        $cells = $this->roster->cellsMap(
            (int) $data['project_id'],
            [$resolvedRiderId],
            Carbon::parse($rosterDate)->startOfMonth()->subMonths(6),
            $rangeEnd->copy()->endOfMonth()->addMonths(4)
        );

        return response()->json([
            'success' => true,
            'cells' => $cells[$resolvedRiderId] ?? [],
            'shifts' => $result['shifts'],
            'shifts_by_date' => $result['shifts_by_date'],
            'applied' => $result['applied'],
            'skipped' => $result['skipped'],
            'toast' => $result['toast'],
        ]);
    }

    public function updateWeekOff(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
            'week_off_day' => 'nullable|string|max:16',
            'from_date' => 'nullable|date',
            'range_end' => 'nullable|date',
            // 1 = this week only; N = mark that weekday for the next N weeks.
            'weeks' => 'nullable|integer|min:0|max:52',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $from = Carbon::parse($data['from_date'] ?? now()->format('Y-m-d'))->startOfDay();
        $rangeEnd = Carbon::parse($data['range_end'] ?? $from->copy()->addWeeks(52));
        $weeks = array_key_exists('weeks', $data) ? (int) $data['weeks'] : 1;
        // Clearing preferred day does not need cell marking.
        if (($data['week_off_day'] ?? null) === null || trim((string) ($data['week_off_day'] ?? '')) === '') {
            $weeks = 0;
        }

        try {
            $result = $this->roster->setWeekOffDay(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['week_off_day'] ?? null,
                $from,
                $rangeEnd,
                $weeks
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true] + $result);
    }

    public function toggleFavourite(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $on = $this->roster->toggleFavourite(
            (int) Auth::id(),
            (int) $data['project_id'],
            (int) $data['rider_id']
        );

        return response()->json(['success' => true, 'favourite' => $on]);
    }

    public function import(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('attendance.roster', array_filter([
                'project_id' => $request->get('project_id'),
                'import' => 1,
            ]));
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
            'project_id' => 'required|integer',
        ]);

        $projectId = (int) $request->input('project_id');
        $path = $request->file('file')->getRealPath();
        $ext = strtolower($request->file('file')->getClientOriginalExtension());

        $rows = [];
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (class_exists(\Maatwebsite\Excel\Facades\Excel::class)) {
                $import = new class implements \Maatwebsite\Excel\Concerns\ToArray {
                    public function array(array $array) {}
                };
                $sheet = \Maatwebsite\Excel\Facades\Excel::toArray($import, $request->file('file'));
                $rows = $sheet[0] ?? [];
            } else {
                return back()->with('error', 'Please upload a CSV file for roster import.');
            }
        } else {
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return back()->with('error', 'Unable to read uploaded file.');
            }
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }
            fclose($handle);
        }

        if ($rows === []) {
            return back()->with('error', 'Import file is empty.');
        }

        $header = array_map(fn($h) => strtolower(trim((string) $h)), array_shift($rows) ?: []);
        $col = function (array $aliases) use ($header): ?int {
            foreach ($aliases as $alias) {
                $i = array_search($alias, $header, true);
                if ($i !== false) {
                    return (int) $i;
                }
            }

            return null;
        };

        // Date, Rider Name, Transporter ID, Status, Break Time, Week Off Day, Shift / Status
        $iDate = $col(['date']);
        $iName = $col(['rider name', 'name', 'rider']);
        $iTid = $col(['transporter id', 'transporter_id', 'rider_id', 'rider id']);
        $iBreak = $col(['break time', 'break_time', 'break']);
        $iWo = $col(['week off day', 'week_off_day', 'off day', 'week off']);
        $iShift = $col(['shift / status', 'shift/status', 'shift', 'status', 'value']);

        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();
        $slashOrder = str_starts_with($phpDateFormat, 'm')
            ? ExcelSlashDateFormat::ORDER_MDY
            : ExcelSlashDateFormat::ORDER_DMY;

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row) || count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $name = $iName !== null ? trim((string) ($row[$iName] ?? '')) : '';
            $tid = $iTid !== null ? trim((string) ($row[$iTid] ?? '')) : '';
            $dateRaw = $iDate !== null ? trim((string) ($row[$iDate] ?? '')) : '';
            $break = $iBreak !== null ? trim((string) ($row[$iBreak] ?? '')) : null;
            $wo = $iWo !== null ? trim((string) ($row[$iWo] ?? '')) : null;
            $shift = $iShift !== null ? trim((string) ($row[$iShift] ?? '')) : null;

            if ($name === '' && $tid === '') {
                $skipped++;
                continue;
            }

            $riderQuery = Riders::query()->where('customer_id', $projectId);
            $rider = null;
            if ($tid !== '') {
                $rider = (clone $riderQuery)->where('rider_id', $tid)->first();
            }
            if (! $rider && $name !== '') {
                $rider = (clone $riderQuery)->where('name', $name)->first();
            }
            if (! $rider && $tid !== '') {
                $rider = Riders::query()->where('rider_id', $tid)->first();
            }
            if (! $rider && $name !== '') {
                $rider = Riders::query()->where('name', $name)->first();
            }

            if (! $rider) {
                $skipped++;
                continue;
            }

            $parsedDate = null;
            if ($dateRaw !== '') {
                $parsedDate = ExcelDate::parse($dateRaw, $slashOrder);
                if (! $parsedDate) {
                    try {
                        $parsedDate = Carbon::createFromFormat($phpDateFormat, $dateRaw);
                    } catch (\Throwable $e) {
                        $parsedDate = null;
                    }
                }
                if (! $parsedDate) {
                    try {
                        $parsedDate = Carbon::parse($dateRaw);
                    } catch (\Throwable $e) {
                        $parsedDate = null;
                    }
                }
            }

            $ok = $this->roster->importRow(
                $projectId,
                $rider,
                $parsedDate,
                $shift !== '' ? $shift : null,
                $wo !== '' ? $wo : null,
                $break !== '' ? $break : null
            );

            if ($ok) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        $message = "Imported {$imported} roster row(s). Skipped {$skipped}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'imported' => $imported,
                'skipped' => $skipped,
                'redirect' => route('attendance.roster', ['project_id' => $projectId]),
            ]);
        }

        return redirect()
            ->route('attendance.roster', ['project_id' => $projectId])
            ->with('success', $message);
    }

    public function importTemplate(Request $request)
    {
        $projectId = (int) $request->get('project_id');
        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();
        $today = now()->format($phpDateFormat);

        $riders = $projectId
            ? $this->roster->projectRiders($projectId)->take(5)
            : collect();

        $lines = [];
        $lines[] = ['Date', 'Rider Name', 'Transporter ID', 'Status', 'Break Time', 'Week Off Day', 'Shift / Status'];
        if ($riders->isEmpty()) {
            $lines[] = [$today, 'Sample Rider', 'SAMPLEID', 'Active', '8 to 9pm', 'Wednesday', '3:00 PM'];
        } else {
            foreach ($riders as $r) {
                $lines[] = [
                    $today,
                    $r->name,
                    $r->rider_id,
                    'Active',
                    '',
                    '',
                    '3:00 PM',
                ];
            }
        }

        $csv = '';
        foreach ($lines as $line) {
            $csv .= collect($line)->map(function ($v) {
                $v = (string) $v;
                if (str_contains($v, ',') || str_contains($v, '"')) {
                    return '"' . str_replace('"', '""', $v) . '"';
                }

                return $v;
            })->implode(',') . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="roster-import-template.csv"',
        ]);
    }

    /**
     * Force a calendar Y-m-d. Rejects numeric timestamps (Eloquent date cast would
     * turn rider id 2278 into 1970-01-01) and placeholder / empty values.
     */
    private function normalizeRosterDate(mixed $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw === '__DATE__' || strcasecmp($raw, 'undefined') === 0) {
            throw new InvalidArgumentException('Missing roster date. Refresh the page and try again.');
        }

        // Pure integers are Unix timestamps to Carbon/Eloquent — never valid roster days.
        if (preg_match('/^\d+$/', $raw)) {
            throw new InvalidArgumentException('Invalid roster date. Refresh the page and try again.');
        }

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
            throw new InvalidArgumentException('Invalid roster date format. Use YYYY-MM-DD.');
        }

        $year = (int) $m[1];
        if ($year < 2000 || $year > 2100) {
            throw new InvalidArgumentException('Invalid roster date. Refresh the page and try again.');
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $raw)->format('Y-m-d');
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Invalid roster date. Refresh the page and try again.');
        }
    }

    /**
     * Resolve roster rider from DB id or transporter/person code.
     */
    private function resolveRosterRider(mixed $raw): ?Riders
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw === '0' || $raw === '__RIDER__' || strcasecmp($raw, 'undefined') === 0) {
            return null;
        }

        if (ctype_digit($raw)) {
            $found = Riders::query()->find((int) $raw);
            if ($found) {
                return $found;
            }
        }

        return Riders::query()->where('rider_id', $raw)->first();
    }

    private function assertRiderInProject(int $projectId, int $riderId): void
    {
        if ($riderId <= 0) {
            abort(404, 'Rider not found.');
        }

        // Rider must exist in current company/branch scope. Project mismatch is allowed
        // (roster rows may predate a project reassignment).
        if (! Riders::query()->where('id', $riderId)->exists()) {
            abort(404, 'Rider not found.');
        }
    }

    /**
     * @return array{projects: \Illuminate\Support\Collection}
     */
    private function riderFilterOptions(): array
    {
        $projectIds = company_table('riders')
            ->whereNotNull('customer_id')
            ->where('customer_id', '!=', '')
            ->pluck('customer_id')
            ->unique()
            ->filter()
            ->values();

        return [
            'projects' => company_table('customers')
                ->whereIn('id', $projectIds)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
