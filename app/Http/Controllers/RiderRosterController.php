<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Customers;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Models\liveactivities;
use App\Services\Attendance\RiderRosterService;
use App\Services\RiderActivities\LiveManualUpdateService;
use App\Services\RiderActivities\RiderActivityInsightCardsService;
use App\Support\AppTimezone;
use App\Support\CompanyContext;
use App\Support\ExcelDate;
use App\Support\ExcelSlashDateFormat;
use App\Support\CompanyGlobalPreferences;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class RiderRosterController extends Controller
{
    public function __construct(
        private RiderRosterService $roster
    ) {
        $this->middleware('auth');
        $this->middleware('permission:riders_attendance_view')->only(['index', 'export', 'activities']);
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

        // Default = All Projects (no project_id). Explicit 0 / "all" also means all.
        $rawProject = $request->get('project_id');
        $projectId = null;
        if ($rawProject !== null && $rawProject !== '' && ! in_array((string) $rawProject, ['0', 'all'], true)) {
            $projectId = (int) $rawProject;
            if ($projectId <= 0) {
                $projectId = null;
            }
        }

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }
        $date = Carbon::parse($rawDate);

        $viewMode = $request->get('view_mode', 'ten_days') ?: 'ten_days';
        if (! in_array($viewMode, ['week', 'ten_days', 'month'], true)) {
            $viewMode = 'ten_days';
        }
        $viewStart = max(1, (int) $request->get('view_start', 1));

        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        // Wide buffer so previous/next week arrows can move across many months without dying at the edge.
        $rangeStart = $monthStart->copy()->subMonths(6)->startOfMonth();
        $rangeEnd = $monthEnd->copy()->addMonths(4)->endOfMonth();

        $activeRiders = $this->roster->projectRiders($projectId, true);
        $riderIds = $activeRiders->pluck('id')->map(fn($id) => (int) $id)->all();

        $settings = $this->roster->settingsMap($projectId, $riderIds);
        $cells = $this->roster->cellsMap($projectId, $riderIds, $rangeStart, $rangeEnd);
        $importSettings = $projectId
            ? (new \App\Services\Attendance\RosterImportMappingService)->resolve($projectId)
            : \App\Services\Attendance\RosterImportMappingService::defaultsForProject(null);
        $duty = $this->projectDutyRequirements((int) ($projectId ?? 0), $importSettings);
        $minHours = $duty['min_hours'];
        $maxShifts = (int) ($importSettings['max_shifts_per_day'] ?? 4);
        $shifts = $this->roster->shiftsMap($projectId, $riderIds, $rangeStart, $rangeEnd, $minHours);
        $orders = $this->roster->ordersMap($riderIds, $rangeStart, $rangeEnd);
        $favourites = ($projectId && Auth::id())
            ? $this->roster->favouriteRiderIds((int) Auth::id(), $projectId)
            : [];

        $allProjectIds = $projects->pluck('id')->map(fn($id) => (int) $id)->all();
        $rosterCounts = $this->roster->rosterCountsByProject($allProjectIds);

        $projectName = $projectId
            ? (string) ($projects->firstWhere('id', $projectId)->name ?? 'Project')
            : 'All Projects';

        $maxOff = $this->roster->maxOff($activeRiders);
        $online = max(0, $activeRiders->count() - $maxOff);

        $payloadRiders = $activeRiders->map(function (Riders $r) use ($settings, $cells, $orders, $favourites, $shifts) {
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
                'designation' => (($desig = trim((string) $r->resolvedDesignation())) !== '' && $desig !== '-')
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

        $fleetSupervisors = $payloadRiders
            ->pluck('fleet_supervisor')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $projectsPayload = $projects->map(function ($p) use ($rosterCounts, $activeRiders, $projectId) {
            $countRiders = $projectId && (int) $p->id === (int) $projectId
                ? $activeRiders->count()
                : null;

            return [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'has_roster' => ((int) ($rosterCounts[(int) $p->id] ?? 0)) > 0,
                'rider_count' => $countRiders,
            ];
        })->values();

        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $opsTimezone = AppTimezone::forCompany($companyId);
        $todayKey = AppTimezone::now($opsTimezone)->toDateString();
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
        ], static fn($v) => $v !== null && $v !== '');
        $insightRequest = Request::create($request->url(), 'GET', $insightQuery);
        $insightCards = collect(app(RiderActivityInsightCardsService::class)->cards($insightRequest))
            ->reject(static fn($card) => ! empty($card['hidden_in_demo']))
            ->map(static function ($card) use ($insightLabels, $insightClasses) {
                $key = (string) ($card['key'] ?? '');

                return [
                    'key' => $key,
                    'count' => is_numeric($card['count'] ?? null) ? (0 + $card['count']) : ($card['count'] ?? 0),
                    'label' => $insightLabels[$key] ?? (string) ($card['title'] ?? 'Metric'),
                    'title' => (string) ($card['title'] ?? ($insightLabels[$key] ?? 'Metric')),
                    'class' => $insightClasses[$key] ?? '',
                    'rider_ids' => array_values(array_map('intval', $card['rider_ids'] ?? [])),
                ];
            })
            ->values()
            ->all();

        $boot = [
            'project_id' => $projectId,
            'project_name' => $projectName,
            'ops_timezone' => $opsTimezone,
            'projects' => $projectsPayload,
            'date' => $date->format('Y-m-d'),
            'today' => $todayKey,
            'view_mode' => $viewMode,
            'view_start' => $viewStart,
            'range_start' => $rangeStart->format('Y-m-d'),
            'range_end' => $rangeEnd->format('Y-m-d'),
            'month_start' => $monthStart->format('Y-m-d'),
            'month_end' => $monthEnd->format('Y-m-d'),
            'max_off' => $maxOff,
            'online' => $online,
            'active_count' => $activeRiders->count(),
            'has_roster_data' => $projectId
                ? $this->roster->projectHasRoster($projectId)
                : $this->roster->anyProjectHasRoster($allProjectIds),
            'station' => '',
            'values' => $this->roster->allowedValues(),
            'weekdays' => RiderRosterService::WEEKDAYS,
            'riders' => $payloadRiders,
            'fleet_supervisors' => $fleetSupervisors,
            'insight_cards' => $insightCards,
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
                'shifts' => route('attendance.roster.shifts', ['riderId' => '__RIDER__', 'date' => '__DATE__']),
                'export' => route('attendance.roster.export', array_filter([
                    'project_id' => $projectId,
                    'date' => $date->format('Y-m-d'),
                ])),
                'summary' => route('attendance.summary', ['user_type' => 'rider']),
                'report' => route('attendance.index', ['ref_type' => 'rider']),
                'riderActivities' => safe_route('rider.activities', ['id' => '__RIDER__'], 'riders/activities/__RIDER__'),
                'sendEmail' => safe_route('rider.sendemail', ['id' => '__RIDER__'], 'riders/sendemail/__RIDER__'),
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
        ];

        return view('attendance.roster', [
            'userType' => 'rider',
            'projectId' => $projectId,
            'projectName' => $projectName,
            'projects' => $projects,
            'projectAttendanceCards' => $projectAttendanceCards,
            'fleetSupervisors' => $fleetSupervisors,
            'date' => $date,
            'viewMode' => $viewMode,
            'boot' => $boot,
            'minHoursPerDay' => $minHours,
            'rosterExportUrl' => route('attendance.roster.export', array_filter([
                'project_id' => $projectId,
                'date' => $date->format('Y-m-d'),
            ])),
            'canEditManual' => (bool) auth()->user()?->can('riders_live_activities_create'),
        ]);
    }

    /**
     * Bulk Live Activities (today) + Rider Activities (past) for the roster window.
     */
    public function activities(Request $request, LiveManualUpdateService $manual)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $rawProject = $request->get('project_id');
        $projectId = null;
        if ($rawProject !== null && $rawProject !== '' && ! in_array((string) $rawProject, ['0', 'all'], true)) {
            $projectId = (int) $rawProject;
            if ($projectId <= 0) {
                $projectId = null;
            }
        }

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

        $riders = $this->roster->projectRiders($projectId, true);
        $riderIds = $riders->pluck('id')->map(fn($id) => (int) $id)->all();
        $projectMap = [];
        foreach ($riders as $r) {
            $projectMap[(int) $r->id] = $projectId ?: ((int) ($r->customer_id ?? 0) ?: null);
        }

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
            $dutyMetaByRider = $this->roster->todayDutyByRider($projectMap);
            $rosterShiftsByRider = $manual->rosterShiftsForRiders(
                $riderIds,
                $projectMap,
                Carbon::parse($opsToday, $opsTimezone)->startOfDay()
            );
            $liveRows = liveactivities::query()
                ->whereIn('rider_id', $riderIds)
                ->whereDate('date', $opsToday)
                ->get()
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
                    'duty_html' => $manual->dutyHtml($resolved),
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
                    ->get();
                foreach ($rows as $row) {
                    $rid = (string) ((int) $row->rider_id);
                    $ymd = Carbon::parse($row->date)->toDateString();
                    if ($ymd >= $opsToday) {
                        continue;
                    }
                    $hours = round((float) ($row->login_hr ?? 0), 1);
                    $orders = (int) ($row->delivered_orders ?? 0);
                    $dayStatus = $customer
                        ? $customer->resolveActivityDayStatus($hours, (float) $orders, $minHours)
                        : $this->resolveRiderActivityDayStatus($hours, (float) $orders, $minHours);
                    $ontimeRaw = (float) ($row->ontime_orders_percentage ?? 0);
                    $ontimePct = $ontimeRaw > 0 && $ontimeRaw <= 1
                        ? round($ontimeRaw * 100, 1)
                        : round($ontimeRaw, 1);
                    $activities[$rid][$ymd] = [
                        'status' => $dayStatus,
                        'hours' => $hours,
                        'orders' => $orders,
                        'rejected' => (int) ($row->rejected_orders ?? 0),
                        'ontime' => $ontimePct . '%',
                        'min_hours' => $minHours,
                        'min_orders' => $duty['min_orders'],
                        'duty_req_mode' => $duty['mode'],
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
        if ($hours <= 0 && $orders <= 0) {
            return 'absent';
        }

        if ($hours >= $minHours) {
            return 'present';
        }

        return 'invalid';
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
        $cardRiders = $this->roster->projectRiders(null);
        if ($cardRiders->isEmpty() || $projects->isEmpty()) {
            return collect();
        }

        $todayAttByRider = Attendance::where('ref_type', 'rider')
            ->whereDate('date', $todayKey)
            ->whereIn('ref_id', $cardRiders->pluck('id'))
            ->get(['ref_id', 'status'])
            ->keyBy('ref_id');

        $projectNames = $projects->keyBy('id');

        return $cardRiders
            ->groupBy(fn($rider) => (int) ($rider->customer_id ?: 0))
            ->map(function ($group, $customerId) use ($todayAttByRider, $projectNames, $projectId) {
                $customerId = (int) $customerId;
                if ($customerId <= 0 || ! $projectNames->has($customerId)) {
                    return null;
                }

                $present = 0;
                $absent = 0;
                foreach ($group as $rider) {
                    $status = $todayAttByRider[$rider->id]->status ?? null;
                    if (in_array($status, ['present', 'late', 'half day'], true)) {
                        $present++;
                    } elseif ($status === 'absent') {
                        $absent++;
                    }
                }

                return [
                    'id' => $customerId,
                    'name' => (string) $projectNames[$customerId]->name,
                    'present' => $present,
                    'absent' => $absent,
                    'sel' => $projectId !== null && (int) $projectId === $customerId,
                ];
            })
            ->filter()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function updateCell(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
            'date' => 'required|date',
            'value' => 'nullable|string|max:64',
            'range_end' => 'nullable|date',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $rangeEnd = Carbon::parse(
            $data['range_end']
                ?? $this->roster->weekOffRangeEnd(Carbon::parse($data['date']))->format('Y-m-d')
        );

        try {
            // Status / single-value edits clear multi-shift rows for that day.
            $this->roster->clearShiftsForDate((int) $data['rider_id'], $data['date']);

            $result = $this->roster->setCell(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['date'],
                $data['value'] ?? null,
                $rangeEnd
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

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
            'shifts' => 'present|array|max:8',
            'shifts.*.start_time' => 'required|string|max:16',
            'shifts.*.end_time' => 'required|string|max:16',
            'shifts.*.zone' => 'nullable|string|max:255',
            'shifts.*.end_next_day' => 'sometimes|boolean',
        ]);

        // Prefer body rider_id; fall back to route {riderId}. Also accept legacy {rider}.
        $rawRider = $data['rider_id'] ?? $riderId ?: $request->route('rider');
        $rider = $this->resolveRosterRider($rawRider);
        if (! $rider) {
            return response()->json(['success' => false, 'message' => 'Rider not found.'], 404);
        }
        $resolvedRiderId = (int) $rider->id;

        try {
            $rosterDate = $this->normalizeRosterDate($data['date'] ?? $date);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $this->assertRiderInProject((int) $data['project_id'], $resolvedRiderId);

        $importSettings = (new \App\Services\Attendance\RosterImportMappingService)->resolve((int) $data['project_id']);
        $duty = $this->projectDutyRequirements((int) $data['project_id'], $importSettings);
        $minHours = $duty['min_hours'];
        $maxShifts = (int) ($importSettings['max_shifts_per_day'] ?? 4);

        try {
            $payload = $this->roster->replaceShifts(
                (int) $data['project_id'],
                $resolvedRiderId,
                $rosterDate,
                $data['shifts'],
                $minHours,
                $maxShifts,
                Auth::id()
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

        $cells = $this->roster->cellsMap(
            (int) $data['project_id'],
            [$resolvedRiderId],
            Carbon::parse($rosterDate)->startOfMonth()->subMonths(6),
            Carbon::parse($rosterDate)->endOfMonth()->addMonths(4)
        );

        return response()->json([
            'success' => true,
            'cells' => $cells[$resolvedRiderId] ?? [],
            'shifts' => $payload,
            'toast' => 'Shifts saved',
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
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $from = Carbon::parse($data['from_date'] ?? now()->addDay()->format('Y-m-d'))->startOfDay();
        // Week-off regen always uses +30 days inside setWeekOffDay (ignores longer client range_end).
        $rangeEnd = $this->roster->weekOffRangeEnd($from);

        try {
            $result = $this->roster->setWeekOffDay(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['week_off_day'] ?? null,
                $from,
                $rangeEnd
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
