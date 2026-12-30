<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Customers;
use App\Models\Employee;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Services\Attendance\AttendanceImportMappingService;
use App\Services\Attendance\RiderAttendanceActivitySync;
use App\Services\Rider\RiderHistoricalIdResolver;
use App\Services\RiderActivities\RiderActivityInsightCardsService;
use App\Support\RiderActivityProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AttendanceController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:employees_attendance_view|riders_attendance_view')->only('index', 'summary', 'export', 'exportSummary');
        $this->middleware('permission:employees_attendance_create|riders_attendance_create|employees_attendance_edit|riders_attendance_edit')->only('upsertMark');
        $this->middleware('permission:employees_attendance_create|riders_attendance_create')->only('create', 'store', 'bulkMark', 'import', 'importTemplate');
        $this->middleware('permission:employees_attendance_edit|riders_attendance_edit')->only('edit', 'update');
        $this->middleware('permission:employees_attendance_delete|riders_attendance_delete')->only('destroy', 'clearMark');
    }
    /**
     * Display a listing of attendance records.
     */
    public function index(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $refType = $request->get('ref_type', $request->get('user_type', 'employee')) ?: 'employee';
        $request->merge(['ref_type' => $refType]);

        if ($request->boolean('import')) {
            return redirect()->route('attendance.import', ['ref_type' => $refType]);
        }

        $viewMode = $request->get('view_mode', 'month') ?: 'month';
        if (! in_array($viewMode, ['week', 'ten_days', 'month'], true)) {
            $viewMode = 'month';
        }
        $forceCalendar = $request->boolean('force_calendar') && in_array($viewMode, ['week', 'ten_days', 'month'], true);
        if ($forceCalendar) {
            $anchor = $request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('date'))
                ? Carbon::parse($request->get('date'))
                : now();
            if ($viewMode === 'week') {
                $windowStart = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
                $windowEnd = $anchor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            } elseif ($viewMode === 'ten_days') {
                $windowStart = $anchor->copy()->subDays(9)->startOfDay();
                $windowEnd = $anchor->copy()->endOfDay();
            } else {
                $windowStart = $anchor->copy()->startOfMonth()->startOfDay();
                $windowEnd = $anchor->copy()->endOfMonth()->endOfDay();
            }
            $request->merge([
                'from_date' => $windowStart->format('Y-m-d'),
                'to_date' => $windowEnd->format('Y-m-d'),
                'billing_month' => $windowStart->format('Y-m'),
            ]);
        }

        $billingMonth = $this->applyBillingMonthFilter($request);

        $query = Attendance::with('user');
        $this->applyAttendanceListFilters($query, $request);

        $query->orderBy('date', 'desc');

        $attendances = $query->get();

        Riders::hydrateEmploymentStatusDays(
            $attendances->where('ref_type', 'rider')->map->user
        );

        ['projects' => $projects, 'fleetSupervisors' => $fleetSupervisors] = $this->riderFilterOptions();
        $formProjects = $this->attendanceProjectOptions();

        $reportKpis = [
            'total' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'leave' => $attendances->where('status', 'on leave')->count(),
            'half' => $attendances->where('status', 'half day')->count(),
            'weekend' => $attendances->where('status', 'weekend')->count(),
            'accident' => $attendances->where('status', 'accident')->count(),
        ];

        $monthStart = $request->filled('from_date')
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $monthEnd = $request->filled('to_date')
            ? Carbon::parse($request->get('to_date'))->endOfDay()
            : Carbon::createFromFormat('Y-m', $billingMonth)->endOfMonth();
        if ($request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('date'))) {
            if ($viewMode === 'month' && ! $forceCalendar && ! $request->filled('from_date')) {
                $monthStart = Carbon::parse($request->get('date'))->startOfMonth();
                $monthEnd = Carbon::parse($request->get('date'))->endOfMonth();
            }
        }

        $refIdFilter = $request->get('ref_id', $request->get('user_id', 'all')) ?: 'all';
        $projectId = $request->get('project_id');
        $fleetSupervisor = $request->get('fleet_supervisor');
        $users = $this->getUsersForSummary(
            $refType,
            $refIdFilter,
            $projectId,
            $fleetSupervisor,
            $refType === 'rider',
            $refType === 'rider' ? $monthStart->format('Y-m-d') : null,
            $refType === 'rider' ? $monthEnd->format('Y-m-d') : null
        );

        $attendancesByUser = $attendances
            ->where('ref_type', $refType)
            ->groupBy('ref_id');

        $ordersByRider = collect();
        if ($refType === 'rider' && $users->isNotEmpty()) {
            $ordersByRider = RiderActivities::query()
                ->whereIn('rider_id', $users->pluck('id'))
                ->whereBetween('date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
                ->selectRaw('rider_id, SUM(COALESCE(delivered_orders, 0)) as orders_total')
                ->groupBy('rider_id')
                ->pluck('orders_total', 'rider_id');
        }

        $summaryInsightCards = [];
        $insightCard = trim((string) $request->get('insight_card', ''));
        $personSheets = [];
        if ($refType === 'rider') {
            $insightRequest = Request::create('/', 'GET', array_filter([
                'customer_id' => $projectId ?: null,
                'fleet_supervisor' => $fleetSupervisor ?: null,
                'insight_card' => $insightCard !== '' ? $insightCard : null,
            ], fn ($value) => $value !== null && $value !== ''));
            $insightService = app(RiderActivityInsightCardsService::class);
            $summaryCardKeys = [
                RiderActivityInsightCardsService::KEY_OFF_2,
                RiderActivityInsightCardsService::KEY_OFF_4,
                RiderActivityInsightCardsService::KEY_OFF_6,
                RiderActivityInsightCardsService::KEY_LOW_HOURS,
                RiderActivityInsightCardsService::KEY_LOW_ORDERS,
            ];
            $summaryInsightCards = collect($insightService->cards($insightRequest))
                ->filter(fn ($card) => in_array($card['key'] ?? '', $summaryCardKeys, true))
                ->values()
                ->all();
            $insightRiderIds = null;
            if ($insightCard !== '' && in_array($insightCard, $summaryCardKeys, true)) {
                $insightRiderIds = $insightService->riderIdsForCard($insightCard, $insightRequest);
            } else {
                $insightCard = '';
            }
            $personSheets = $this->riderSummaryReportRows($users, $monthStart, $monthEnd, $insightRiderIds);
        }
        foreach ($refType === 'rider' ? [] : $users as $user) {
            $group = collect($attendancesByUser->get($user->id, []));
            $byDate = [];
            foreach ($group as $row) {
                $key = $row->date instanceof Carbon
                    ? $row->date->format('Y-m-d')
                    : Carbon::parse($row->date)->format('Y-m-d');
                $byDate[$key] = $row->status;
            }
            $presentCount = $group->where('status', 'present')->count();
            $lateCount = $group->where('status', 'late')->count();
            $halfCount = $group->where('status', 'half day')->count();
            $absentCount = $group->where('status', 'absent')->count();
            $leaveCount = $group->where('status', 'on leave')->count();
            $weekendCount = $group->where('status', 'weekend')->count();
            $accidentCount = $group->where('status', 'accident')->count();
            $totalDays = $presentCount + $lateCount + $halfCount + $absentCount + $leaveCount + $weekendCount + $accidentCount;
            if ($totalDays < 1) {
                continue;
            }
            $credited = $presentCount + $lateCount + ($halfCount * 0.5);
            $workingDays = max(0, $totalDays - $weekendCount);
            $pct = $workingDays > 0 ? (int) round(($credited / $workingDays) * 100) : 0;
            $attOrders = (int) $group->sum(fn ($row) => (int) ($row->total_orders ?? 0));
            $actOrders = $refType === 'rider' ? (int) ($ordersByRider[$user->id] ?? 0) : 0;
            $orders = $actOrders > 0 ? $actOrders : $attOrders;
            $photo = null;
            if ($refType === 'rider') {
                $imageName = trim((string) ($user->image_name ?? ''));
                if ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true)) {
                    $photo = storage_url('profile/' . $imageName) ?: null;
                }
            } elseif ($refType === 'employee' && method_exists($user, 'getProfileImageUrlAttribute')) {
                $photo = $user->profile_image_url;
            } elseif (! empty($user->profile_image)) {
                $photo = url('/storage/' . ltrim(str_replace('\\', '/', (string) $user->profile_image), '/'));
            }

            $supervisor = $refType === 'rider' ? trim((string) ($user->fleet_supervisor ?? '')) : '';
            if ($refType === 'rider' && method_exists($user, 'resolvedDesignation')) {
                $desigRaw = trim((string) $user->resolvedDesignation());
                $designation = ($desigRaw !== '' && $desigRaw !== '-') ? $desigRaw : '';
            } else {
                $designation = trim((string) ($user->designation ?? ''));
            }

            $personSheets[] = [
                'ref_type' => $refType,
                'ref_id' => $user->id,
                'name' => $user->name,
                'code' => $user->employee_id ?? $user->rider_id ?? '',
                'fleet_supervisor' => $supervisor,
                'designation' => $designation,
                'photo' => $photo,
                'status' => $user->status ?? null,
                'display_status' => $user->display_status ?? null,
                'employment_status_days' => $user->employment_status_days ?? null,
                'last_employment_status_change_date' => $user->last_employment_status_change_date ?? null,
                'present' => $presentCount,
                'late' => $lateCount,
                'absent' => $absentCount,
                'leave' => $leaveCount,
                'half' => $halfCount,
                'weekend' => $weekendCount,
                'accident' => $accidentCount,
                'orders' => $orders,
                'total' => $totalDays,
                'pct' => $pct,
                'by_date' => $byDate,
            ];
        }

        // Keep name order stable for the report table
        usort($personSheets, function ($a, $b) {
            $byName = strcasecmp((string) $a['name'], (string) $b['name']);
            if ($byName !== 0) {
                return $byName;
            }

            return strcmp((string) ($a['date_from'] ?? ''), (string) ($b['date_from'] ?? ''));
        });

        $activeRiderCount = 0;
        if ($refType === 'rider') {
            $activeRiderCount = $users->unique('id')->filter(function ($rider) {
                $label = strtolower(trim((string) (Riders::currentStatusDisplay($rider)['label'] ?? '')));

                return str_contains($label, 'active') && ! str_contains($label, 'inactive');
            })->count();
        }
        $maxOffPerDay = max(0, (int) ceil($activeRiderCount / 7));
        $onlineCapacity = max(0, $activeRiderCount - $maxOffPerDay);

        return view('attendance.index', compact(
            'attendances',
            'projects',
            'formProjects',
            'fleetSupervisors',
            'reportKpis',
            'personSheets',
            'monthStart',
            'monthEnd',
            'billingMonth',
            'refType',
            'viewMode',
            'maxOffPerDay',
            'onlineCapacity',
            'activeRiderCount',
            'summaryInsightCards',
            'insightCard'
        ));
    }

    /**
     * One consolidated rider-summary row per rider for the report date window.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Riders>  $users
     * @param  list<int>|null  $insightRiderIds
     * @return list<array<string, mixed>>
     */
    private function riderSummaryReportRows($users, Carbon $from, Carbon $to, ?array $insightRiderIds): array
    {
        if ($insightRiderIds !== null) {
            $allowed = array_fill_keys(array_map('intval', $insightRiderIds), true);
            $users = $users->filter(fn ($user) => isset($allowed[(int) $user->id]))->values();
        }

        $userIds = $users->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($userIds === []) {
            return [];
        }

        $activities = RiderActivities::query()
            ->with(['rider' => function ($query) {
                $query->withTrashed()->with('customer');
            }, 'project'])
            ->whereIn('rider_id', $userIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->orderBy('date')
            ->get()
            ->groupBy('rider_id');

        $projectFilter = request()->filled('project_id') ? (int) request()->get('project_id') : 0;
        $stintProjectIds = $activities->flatten(1)->pluck('customer_id')->filter()->unique()->all();
        $customerNames = Customers::query()
            ->whereIn('id', array_values(array_unique(array_merge(
                $users->pluck('customer_id')->filter()->all(),
                $stintProjectIds
            ))))
            ->pluck('name', 'id');
        $customersById = Customers::query()
            ->whereIn('id', array_values(array_unique(array_filter($stintProjectIds))))
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($users as $user) {
            $group = collect($activities->get($user->id, []));
            if ($group->isEmpty()) {
                continue;
            }

            foreach (\App\Support\RiderActivityProject::stints($group) as $stint) {
                $stintProjectId = (int) ($stint['customer_id'] ?? 0);
                if ($projectFilter > 0 && $stintProjectId !== $projectFilter) {
                    continue;
                }
                $stintRows = collect($stint['rows']);
                $validDays = 0;
                $invalidDays = 0;
                $offDays = 0;
                $validActivities = collect();
                $customer = $stintProjectId > 0
                    ? ($customersById->get($stintProjectId) ?? null)
                    : ($user->customer ?? null);
                foreach ($stintRows as $activity) {
                    $orders = (float) ($activity->delivered_orders ?? 0);
                    $hours = (float) ($activity->login_hr ?? 0);
                    $dayCustomer = $customer ?: ($activity->rider->customer ?? null);
                    $dayStatus = Customers::validDayLabel($dayCustomer, $hours, $orders);
                    if ($dayStatus === 'Valid') {
                        $validDays++;
                        $validActivities->push($activity);
                    } elseif ($dayStatus === 'Invalid') {
                        $invalidDays++;
                    } else {
                        $offDays++;
                    }
                }

                $avgOntime = $validActivities->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage');
                $imageName = trim((string) ($user->image_name ?? ''));
                $photo = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
                    ? (storage_url('profile/' . $imageName) ?: null)
                    : null;
                $projectName = trim((string) ($customerNames[$stintProjectId] ?? ($customerNames[$user->customer_id] ?? '')));

                $rows[] = [
                    'ref_type' => 'rider',
                    'ref_id' => $user->id,
                    'name' => $user->name,
                    'code' => $user->rider_id ?? '',
                    'fleet_supervisor' => trim((string) ($user->fleet_supervisor ?? '')),
                    'designation' => '',
                    'project' => $projectName,
                    'photo' => $photo,
                    'status' => $user->status ?? null,
                    'display_status' => $user->display_status ?? null,
                    'employment_status_days' => $user->employment_status_days ?? null,
                    'last_employment_status_change_date' => $user->last_employment_status_change_date ?? null,
                    'date_from' => $stint['date_from'],
                    'date_to' => $stint['date_to'],
                    'ontime' => $avgOntime ? round((float) $avgOntime, 2) : 0,
                    'hours' => round((float) $validActivities->sum('login_hr'), 2),
                    'rejected' => (int) $validActivities->sum('rejected_orders'),
                    'delivered' => (int) $validActivities->sum('delivered_orders'),
                    'valid' => $validDays,
                    'invalid' => $invalidDays,
                    'off' => $offDays,
                    'orders' => (int) $validActivities->sum('delivered_orders'),
                    'present' => 0,
                    'late' => 0,
                    'absent' => 0,
                    'leave' => 0,
                    'half' => 0,
                    'weekend' => 0,
                    'accident' => 0,
                    'total' => $validDays + $invalidDays + $offDays,
                    'pct' => 0,
                    'by_date' => [],
                ];
            }
        }

        usort($rows, function ($a, $b) {
            $byName = strcasecmp((string) $a['name'], (string) $b['name']);
            if ($byName !== 0) {
                return $byName;
            }

            return strcmp((string) ($a['date_from'] ?? ''), (string) ($b['date_from'] ?? ''));
        });

        return $rows;
    }

    /**
     * Show the form for creating a new attendance record.
     */
    public function create($company_slug, $refType)
    {
        if ($refType) {
            $refTypes = $refType;
            $refId = request()->get('ref_id');
            $date = request()->get('date', date('Y-m-d'));
            $projects = $this->attendanceProjectOptions();
            $defaultCustomerId = request()->filled('project_id') ? (int) request()->get('project_id') : null;

            return view('attendance.create', compact('refTypes', 'refId', 'date', 'projects', 'defaultCustomerId'));
        }
        $projects = $this->attendanceProjectOptions();
        $defaultCustomerId = request()->filled('project_id') ? (int) request()->get('project_id') : null;

        return view('attendance.create', compact('projects', 'defaultCustomerId'));
    }

    /**
     * Store a newly created attendance record.
     */
    public function store(Request $request)
    {
        $rules = [
            'ref_type' => 'required|in:employee,rider',
            'ref_id' => 'required',
            'date' => 'required|date',
            'check_in' => 'nullable',
            'check_out' => 'nullable|after:check_in',
            'status' => 'required|in:present,absent,late,half day,weekend,on leave,accident',
            'notes' => 'nullable|string|max:500'
        ];
        if ($request->ref_type === 'employee') {
            $rules['ref_id'] .= '|exists:employees,id';
        } else {
            $rules['ref_id'] .= '|exists:riders,id';
        }
        if ($request->status === 'present' || $request->status === 'late' || $request->status === 'half day') {
            $rules['check_in'] = 'required';
        }
        if ($request->ref_type === 'rider') {
            $rules = array_merge($rules, $this->riderAttendanceMetricRules(), $this->riderAttendanceProjectRules());
        }
        $validated = $request->validate($rules);
        if (($validated['ref_type'] ?? '') === 'rider') {
            $validated = $this->applyRiderMetricDefaults($validated);
        }
        $activityProjectId = RiderActivityProject::normalizeId($validated['customer_id'] ?? null);
        $validated = $this->stripAttendanceNonColumns($validated);
        // Validate that the reference ID exists in the appropriate table
        if ($validated['ref_type'] === 'employee') {
            $exists = Employee::where('id', $validated['ref_id'])->exists();
            $typeName = 'Employee';
        } else {
            $exists = Riders::where('id', $validated['ref_id'])->exists();
            $typeName = 'Rider';
        }

        if (!$exists) {
            return response()->json(['success' => false, 'message' => "Selected {$typeName} does not exist."]);
        }

        // Check if attendance already exists for this user on this date
        $existing = Attendance::where('ref_id', $validated['ref_id'])
            ->where('ref_type', $validated['ref_type'])
            ->whereDate('date', $validated['date'])
            ->first();

        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Attendance record already exists for this user on this date.']);
        }

        $validated['branch_id'] = $this->resolveBranchIdForAttendance(
            $validated['ref_type'],
            (int) $validated['ref_id']
        );

        $attendance = Attendance::create($validated);

        if ($validated['ref_type'] === 'rider') {
            RiderAttendanceActivitySync::syncActivityFromAttendance(
                (int) $validated['ref_id'],
                $validated['date'],
                RiderAttendanceActivitySync::syncDataFromAttendance($attendance, $request->all()),
                $activityProjectId
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Attendance record created successfully.',
        ]);
    }

    /**
     * Display the specified attendance record.
     */
    public function show($company_slug, Attendance $attendance)
    {
        $attendance->load('user');
        return view('attendance.show', compact('attendance'));
    }

    /**
     * Show the form for editing the specified attendance record.
     */
    public function edit($company_slug, Attendance $attendance)
    {
        $attendance->load('user');
        $refType = $attendance->ref_type;
        $employees = collect();
        $riders = collect();

        $riderActivity = null;
        if ($refType == 'employee') {
            $employees = Employee::all();
        } else {
            $riders = Riders::all();
            $riderActivity = $this->activityForAttendanceEdit($attendance);
        }
        $projects = $this->attendanceProjectOptions();

        return view('attendance.edit', compact('attendance', 'refType', 'employees', 'riders', 'riderActivity', 'projects'));
    }

    /**
     * Update the specified attendance record.
     */
    public function update(Request $request, $company_slug, Attendance $attendance)
    {
        $rules = [
            'ref_type' => 'required|in:employee,rider',
            'ref_id' => 'required|integer',
            'date' => 'required|date',
            'check_out' => 'nullable|after:check_in',
            'status' => 'required|in:present,absent,late,half day,weekend,on leave,accident',
            'notes' => 'nullable|string|max:500'
        ];
        if ($request->status === 'present' || $request->status === 'late' || $request->status === 'half day') {
            $rules['check_in'] = 'required';
        } else {
            $rules['check_in'] = 'nullable';
        }
        if ($request->ref_type === 'rider') {
            $rules = array_merge($rules, $this->riderAttendanceMetricRules(), $this->riderAttendanceProjectRules());
        }
        $validated = $request->validate($rules);
        if (($validated['ref_type'] ?? '') === 'rider') {
            $validated = $this->applyRiderMetricDefaults($validated);
        }
        $activityProjectId = RiderActivityProject::normalizeId($validated['customer_id'] ?? null);
        $validated = $this->stripAttendanceNonColumns($validated);

        // Validate that the reference ID exists in the appropriate table
        if ($validated['ref_type'] === 'employee') {
            $exists = Employee::where('id', $validated['ref_id'])->exists();
            $typeName = 'Employee';
        } else {
            $exists = Riders::where('id', $validated['ref_id'])->exists();
            $typeName = 'Rider';
        }

        if (!$exists) {
            return response()->json(['success' => false, 'message' => "Selected {$typeName} does not exist."]);
        }

        // Check if attendance already exists for another record
        $existing = Attendance::where('ref_id', $validated['ref_id'])
            ->where('ref_type', $validated['ref_type'])
            ->whereDate('date', $validated['date'])
            ->where('id', '!=', $attendance->id)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Another attendance record already exists for this user on this date.'
            ]);
        }

        $validated['branch_id'] = $this->resolveBranchIdForAttendance(
            $validated['ref_type'],
            (int) $validated['ref_id']
        );

        $attendance->update($validated);

        if ($validated['ref_type'] === 'rider') {
            RiderAttendanceActivitySync::syncActivityFromAttendance(
                (int) $validated['ref_id'],
                $validated['date'],
                RiderAttendanceActivitySync::syncDataFromAttendance($attendance, $request->all()),
                $activityProjectId
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Attendance record updated successfully.',
        ]);
    }

    /**
     * Remove the specified attendance record.
     */
    public function destroy($company_slug, Attendance $attendance)
    {
        try {
            $attendance->delete();
            return response()->json(['success' => true, 'message' => 'Attendance record deleted successfully.', 'reload' => true]);
        } catch (\Exception $e) {
            \Log::error('Failed to delete attendance record: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete attendance record.']);
        }
    }

    /**
     * Get users based on reference type (for AJAX requests)
     */
    public function getUsers($company_slug, $refType)
    {
        if ($refType === 'employee') {
            $users = Employee::query()
                ->select('id', 'name', 'employee_id')
                ->orderBy('name')
                ->get()
                ->map(fn($u) => [
                    'id' => $u->id,
                    'name' => trim($u->name . (! empty($u->employee_id) ? ' (' . $u->employee_id . ')' : '')),
                ]);
        } else {
            $users = Riders::query()
                ->select('id', 'name', 'rider_id', 'customer_id')
                ->orderBy('name')
                ->get()
                ->map(fn($u) => [
                    'id' => $u->id,
                    'name' => trim($u->name . (! empty($u->rider_id) ? ' (' . $u->rider_id . ')' : '')),
                    'customer_id' => $u->customer_id ? (int) $u->customer_id : null,
                ]);
        }

        return response()->json($users);
    }

    /**
     * Mark bulk attendance (admin function)
     */
    public function bulkMark(Request $request)
    {
        try {
            $validated = $request->validate([
                'ref_type' => 'required|in:employee,rider',
                'date' => 'required|date',
                'attendances' => 'required|array|min:1',
                'attendances.*.ref_id' => 'required|integer',
                'attendances.*.ref_type' => 'required|in:employee,rider',
                'attendances.*.status' => 'required|in:present,absent,late,half day,on leave,weekend,accident',
                'attendances.*.check_in' => 'nullable',
                'attendances.*.check_out' => 'nullable',
                'attendances.*.notes' => 'nullable|string|max:500',
                'attendances.*.total_orders' => $request->ref_type === 'rider' ? 'required|integer|min:0' : 'nullable|integer|min:0',
                'attendances.*.working_hours' => $request->ref_type === 'rider' ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
                'attendances.*.rejected_orders' => 'nullable|integer|min:0',
                'attendances.*.cancelled_orders' => 'nullable|integer|min:0',
                'attendances.*.ontime_orders_percentage' => 'nullable|numeric|min:0|max:100',
                'attendances.*.customer_id' => $request->ref_type === 'rider' ? 'required|integer|exists:customers,id' : 'nullable|integer|exists:customers,id',
            ]);

            $successCount = 0;
            $results = [];

            foreach ($validated['attendances'] as $attendanceData) {
                // Skip if ref_type doesn't match
                if ($attendanceData['ref_type'] !== $validated['ref_type']) {
                    continue;
                }

                // Prepare data
                $data = [
                    'ref_id' => $attendanceData['ref_id'],
                    'ref_type' => $attendanceData['ref_type'],
                    'date' => $validated['date'],
                    'status' => $attendanceData['status'],
                    'notes' => $attendanceData['notes'] ?? null,
                ];

                // Add time fields if provided
                if (!empty($attendanceData['check_in'])) {
                    $data['check_in'] = $attendanceData['check_in'];;
                }

                if (!empty($attendanceData['check_out'])) {
                    $data['check_out'] = $attendanceData['check_out'];
                }

                if ($attendanceData['ref_type'] === 'rider') {
                    $attendanceData = $this->applyRiderMetricDefaults($attendanceData);
                    $metricData = RiderAttendanceActivitySync::metricDataFromRequest($attendanceData);
                    foreach (RiderAttendanceActivitySync::RIDER_METRIC_KEYS as $metricKey) {
                        if (array_key_exists($metricKey, $metricData)) {
                            $data[$metricKey] = $metricData[$metricKey];
                        }
                    }
                    $data['cancelled_orders'] = (int) ($attendanceData['cancelled_orders'] ?? 0);
                    $data['rejected_orders'] = (int) ($attendanceData['rejected_orders'] ?? 0);
                    $data['total_orders'] = (int) ($attendanceData['total_orders'] ?? 0);
                    $data['working_hours'] = (float) ($attendanceData['working_hours'] ?? 0);
                }

                $data['branch_id'] = $this->resolveBranchIdForAttendance(
                    $attendanceData['ref_type'],
                    (int) $attendanceData['ref_id']
                );

                // Check if exists
                $existing = Attendance::where([
                    'ref_id' => $attendanceData['ref_id'],
                    'ref_type' => $attendanceData['ref_type'],
                    'date' => $validated['date']
                ])->first();

                // Update or create
                $attendance = Attendance::updateOrCreate(
                    [
                        'ref_id' => $attendanceData['ref_id'],
                        'ref_type' => $attendanceData['ref_type'],
                        'date' => $validated['date']
                    ],
                    $data
                );

                if ($attendanceData['ref_type'] === 'rider') {
                    RiderAttendanceActivitySync::syncActivityFromAttendance(
                        (int) $attendanceData['ref_id'],
                        $validated['date'],
                        RiderAttendanceActivitySync::syncDataFromAttendance($attendance, $attendanceData),
                        $attendanceData['customer_id'] ?? null
                    );
                }

                $successCount++;

                // Store result for this user
                $results[] = [
                    'user_id' => $attendanceData['ref_id'],
                    'action' => $existing ? 'updated' : 'created',
                    'status' => $attendanceData['status']
                ];
            }

            // Return JSON response for AJAX
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "{$successCount} attendance records marked successfully.",
                    'count' => $successCount,
                    'results' => $results
                ]);
            }

            // Return redirect response for normal form submission
            return redirect()->back()
                ->with('success', "{$successCount} attendance records marked successfully.");
        } catch (\Exception $e) {
            \Log::error('Error marking bulk attendance: ' . $e->getMessage(), ['stack' => $e->getTraceAsString()]);
            // Return JSON error response for AJAX
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Server error: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Error marking attendance: ' . $e->getMessage())
                ->withInput();
        }
    }


    /**
     * Show / process CSV attendance import (Employee Name, Date, Status, Check In, Check Out).
     */
    public function import(Request $request, AttendanceImportMappingService $mappingService)
    {
        $refType = $request->input('ref_type', $request->input('user_type', 'employee'));
        if (! in_array($refType, ['employee', 'rider'], true)) {
            $refType = 'employee';
        }

        if ($request->isMethod('post')) {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
                'ref_type' => 'required|in:employee,rider',
            ]);

            $refType = $request->input('ref_type');
            $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
            $mapping = $mappingService->resolveForImport($refType, $projectId);

            try {
                $rawRows = $mappingService->readUploadedRows($request->file('file'));
            } catch (\InvalidArgumentException $e) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
                }

                return back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                $msg = 'Unable to read uploaded file.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->with('error', $msg);
            }

            $mappedRows = $mappingService->mapRows(
                $rawRows,
                $mapping['column_mappings'],
                $mapping['header_rows_to_skip']
            );

            $imported = 0;
            $skipped = 0;
            $phpDateFormat = \App\Support\CompanyGlobalPreferences::phpDateFormat();
            $slashOrder = str_starts_with($phpDateFormat, 'm')
                ? \App\Support\ExcelSlashDateFormat::ORDER_MDY
                : \App\Support\ExcelSlashDateFormat::ORDER_DMY;
            $riderIdResolver = $refType === 'rider' ? new RiderHistoricalIdResolver() : null;

            foreach ($mappedRows as $row) {
                $name = $row['name'];
                $date = $row['date'];
                $statusRaw = strtolower(trim((string) $row['status']));
                $checkIn = $row['check_in'];
                $checkOut = $row['check_out'];

                if ($name === '' || $date === '' || $statusRaw === '') {
                    $skipped++;
                    continue;
                }

                $parsedDate = \App\Support\ExcelDate::parse($date, $slashOrder);
                if (! $parsedDate) {
                    try {
                        $parsedDate = Carbon::createFromFormat($phpDateFormat, $date);
                    } catch (\Throwable $e) {
                        $parsedDate = null;
                    }
                }
                if (! $parsedDate) {
                    $skipped++;
                    continue;
                }
                $dateVal = $parsedDate->format('Y-m-d');

                if ($refType === 'employee') {
                    $person = Employee::query()->where(function ($q) use ($name) {
                        $q->where('name', $name)->orWhere('employee_id', $name);
                    })->first();
                } else {
                    $person = Riders::query()->where(function ($q) use ($name) {
                        $q->where('name', $name)->orWhere('rider_id', $name);
                    })->first();
                    if (! $person && $riderIdResolver) {
                        $person = $riderIdResolver->resolve($name, $dateVal);
                    }
                }

                if (! $person) {
                    $skipped++;
                    continue;
                }

                $status = $this->normalizeImportedAttendanceStatus($statusRaw);
                $payload = [
                    'ref_id' => $person->id,
                    'ref_type' => $refType,
                    'date' => $dateVal,
                    'status' => $status,
                    'branch_id' => $this->resolveBranchIdForAttendance($refType, $person->id),
                ];
                if ($checkIn !== '') {
                    $payload['check_in'] = $dateVal . ' ' . $checkIn;
                }
                if ($checkOut !== '') {
                    $payload['check_out'] = $dateVal . ' ' . $checkOut;
                }

                $attendance = Attendance::updateOrCreate(
                    [
                        'ref_id' => $person->id,
                        'ref_type' => $refType,
                        'date' => $dateVal,
                    ],
                    $payload
                );
                if ($refType === 'rider') {
                    $syncData = RiderAttendanceActivitySync::syncDataFromAttendance($attendance);
                    $hasMetrics = array_key_exists('total_orders', $syncData)
                        || array_key_exists('working_hours', $syncData)
                        || array_key_exists('rejected_orders', $syncData)
                        || array_key_exists('cancelled_orders', $syncData);
                    if ($hasMetrics) {
                        RiderAttendanceActivitySync::syncActivityFromAttendance(
                            (int) $person->id,
                            $dateVal,
                            $syncData,
                            $projectId ?: ($person->customer_id ?? null)
                        );
                    }
                }
                $imported++;
            }

            $redirectParams = array_filter([
                'user_type' => $refType,
                'project_id' => $projectId,
            ]);
            $message = "Imported {$imported} attendance row(s). Skipped {$skipped}.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'redirect' => route('attendance.summary', $redirectParams),
                ]);
            }

            return redirect()
                ->route('attendance.summary', $redirectParams)
                ->with('success', $message);
        }

        $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
        $importPeople = $this->getUsersForSummary($refType, 'all', $projectId);
        $importProject = null;
        if ($refType === 'rider' && $projectId) {
            $importProject = company_table('customers')
                ->where('id', $projectId)
                ->first(['id', 'name']);
        }

        $mapping = $mappingService->resolveForImport($refType, $projectId);
        $fieldLabels = AttendanceImportMappingService::fieldLabels();
        $companySlug = $request->route('company_slug') ?? session('company_slug');
        $importSettingsUrl = null;
        if ($companySlug) {
            $importSettingsUrl = route('settings-panel.excel-import-mappings.index', array_filter([
                'company_slug' => $companySlug,
                'module' => $mapping['module_key'],
                'scope_id' => $refType === 'rider' ? $projectId : null,
            ]));
        }

        return view('attendance.import', compact(
            'refType',
            'importPeople',
            'projectId',
            'importProject',
            'mapping',
            'fieldLabels',
            'importSettingsUrl'
        ));
    }

    public function importTemplate(Request $request, AttendanceImportMappingService $mappingService)
    {
        $refType = $request->get('ref_type', $request->get('user_type', 'employee')) ?: 'employee';
        if (! in_array($refType, ['employee', 'rider'], true)) {
            $refType = 'employee';
        }
        $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
        $people = $this->getUsersForSummary($refType, 'all', $projectId);
        $phpDateFormat = \App\Support\CompanyGlobalPreferences::phpDateFormat();
        $today = now()->format($phpDateFormat);
        $mapping = $mappingService->resolveForImport($refType, $projectId);
        $labels = AttendanceImportMappingService::fieldLabels();
        if ($refType === 'rider') {
            $labels['name'] = 'Rider Name';
        } else {
            $labels['name'] = 'Employee Name';
        }

        // Build a sparse header row so columns land on the mapped Excel letters.
        $maxCol = max(array_values($mapping['column_mappings']) ?: [5]);
        $header = array_fill(0, $maxCol, '');
        foreach ($mapping['column_mappings'] as $field => $col) {
            $header[max(1, (int) $col) - 1] = $labels[$field] ?? $field;
        }

        $filename = 'attendance-import-template-' . $refType . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($people, $today, $header, $mapping) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $header);

            $writePerson = function ($name) use ($handle, $today, $mapping) {
                $maxCol = max(array_values($mapping['column_mappings']) ?: [5]);
                $row = array_fill(0, $maxCol, '');
                if (isset($mapping['column_mappings']['name'])) {
                    $row[$mapping['column_mappings']['name'] - 1] = $name;
                }
                if (isset($mapping['column_mappings']['date'])) {
                    $row[$mapping['column_mappings']['date'] - 1] = $today;
                }
                fputcsv($handle, $row);
            };

            if ($people->isEmpty()) {
                $writePerson('Example Name');
            } else {
                foreach ($people as $person) {
                    $writePerson($person->name);
                }
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export attendance to CSV
     */
    public function export(Request $request)
    {
        $this->applyBillingMonthFilter($request);

        $query = Attendance::with('user');
        $this->applyAttendanceListFilters($query, $request, false);

        $attendances = $query->orderBy('date', 'desc')->get();

        $filename = 'attendance_export_' . now()->format('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($attendances) {

            $handle = fopen('php://output', 'w');

            if ($attendances->isEmpty()) {

                fputcsv($handle, ['No records found for the selected criteria.']);
            } else {

                fputcsv($handle, ['Type', 'ID', 'Name', 'Date', 'Check In', 'Check Out', 'Status', 'Total Orders', 'Working Hours', 'Cancelled Orders', 'Rejected Orders', 'Notes', 'Created At']);

                foreach ($attendances as $attendance) {

                    $id = '';

                    if ($attendance->ref_type === 'employee') {
                        $id = $attendance->user->employee_id ?? '';
                    } else {
                        $id = $attendance->user->rider_id ?? '';
                    }

                    fputcsv($handle, [
                        ucfirst($attendance->ref_type),
                        $id,
                        $attendance->user->name ?? 'N/A',
                        $attendance->date->format('Y-m-d'),
                        $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('h:i:s A') : '-',
                        $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('h:i:s A') : '-',
                        ucfirst($attendance->status),
                        $attendance->ref_type === 'rider' ? ($attendance->total_orders ?? '-') : '-',
                        $attendance->ref_type === 'rider' ? ($attendance->working_hours ?? '-') : '-',
                        $attendance->ref_type === 'rider' ? ($attendance->cancelled_orders ?? '-') : '-',
                        $attendance->ref_type === 'rider' ? ($attendance->rejected_orders ?? '-') : '-',
                        $attendance->notes,
                        $attendance->created_at->format('Y-m-d H:i:s')
                    ]);
                }
            }

            fclose($handle);
        }, $filename);
    }

    public function summary(Request $request)
    {
        $userType = $request->get('user_type', $request->get('ref_type', 'employee')) ?: 'employee';
        if (! in_array($userType, ['employee', 'rider'], true)) {
            $userType = 'employee';
        }
        if ($request->boolean('import')) {
            return redirect()->route('attendance.import', ['ref_type' => $userType]);
        }
        $usersId = $request->input('user_id', $request->input('ref_id', 'all'));
        if ($usersId === null || $usersId === '' || $usersId === 'all') {
            $usersId = 'all';
        }
        $projectId = $request->get('project_id');
        $fleetSupervisor = $request->get('fleet_supervisor');
        $viewMode = $request->get('view_mode', 'ten_days') ?: 'ten_days';
        $viewStart = max(1, (int) $request->get('view_start', 1));
        $statusFilter = $this->normalizeAttendanceStatus($request->get('status'));
        $fromDate = $request->filled('from_date') ? $request->get('from_date') : null;
        $toDate = $request->filled('to_date') ? $request->get('to_date') : null;
        $filterDate = $request->filled('filter_date') ? $request->get('filter_date') : null;

        // Full Month / Week / 10 Days links omit From/To. If those dates are still present,
        // treat as custom range — unless force_calendar=1 is passed with a window mode.
        $calendarModes = ['week', 'ten_days', 'month'];
        $forceCalendar = $request->boolean('force_calendar') && in_array($viewMode, $calendarModes, true);
        if ($forceCalendar) {
            $fromDate = null;
            $toDate = null;
            $filterDate = null;
        }

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = $filterDate ?: now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }

        $date = Carbon::parse($rawDate);
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();
        $daysInMonth = $date->daysInMonth;

        if (!$fromDate && !$toDate && $filterDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
            $fromDate = $filterDate;
            $toDate = $filterDate;
            $date = Carbon::parse($filterDate);
            $startOfMonth = $date->copy()->startOfMonth();
            $endOfMonth = $date->copy()->endOfMonth();
            $daysInMonth = $date->daysInMonth;
        }

        $isCustomRange = filled($fromDate) || filled($toDate);
        if ($isCustomRange) {
            $viewMode = 'range';
        }
        $rangeStart = $isCustomRange
            ? Carbon::parse($fromDate ?: $startOfMonth)
            : $startOfMonth;
        $rangeEnd = $isCustomRange
            ? Carbon::parse($toDate ?: $endOfMonth)
            : $endOfMonth;
        if ($rangeStart->gt($rangeEnd)) {
            [$rangeStart, $rangeEnd] = [$rangeEnd->copy(), $rangeStart->copy()];
        }
        if ($rangeStart->diffInDays($rangeEnd) > 62) {
            $rangeEnd = $rangeStart->copy()->addDays(62);
        }

        // Riders attendance sheet defaults to Active riders only.
        $users = $this->getUsersForSummary(
            $userType,
            $usersId,
            $projectId,
            $fleetSupervisor,
            $userType === 'rider',
            $userType === 'rider' ? $rangeStart->format('Y-m-d') : null,
            $userType === 'rider' ? $rangeEnd->format('Y-m-d') : null
        );
        $filterUsers = $usersId === 'all'
            ? $users
            : $this->getUsersForSummary(
                $userType,
                'all',
                $projectId,
                $fleetSupervisor,
                $userType === 'rider',
                $userType === 'rider' ? $rangeStart->format('Y-m-d') : null,
                $userType === 'rider' ? $rangeEnd->format('Y-m-d') : null
            );
        ['projects' => $projects, 'fleetSupervisors' => $fleetSupervisors] = $this->riderFilterOptions();
        $formProjects = $this->attendanceProjectOptions();

        // Get attendance for the visible range (scoped to user type)
        $attendances = Attendance::where('ref_type', $userType)
            ->whereBetween('date', [$rangeStart->format('Y-m-d'), $rangeEnd->format('Y-m-d')])
            ->get();

        // Group attendances by ref_id for easier access
        $attendancesByUser = [];
        foreach ($attendances as $attendance) {
            $userId = $attendance->ref_id;
            if (!isset($attendancesByUser[$userId])) {
                $attendancesByUser[$userId] = [];
            }
            // Use date as key for easy lookup
            $dateKey = $attendance->date instanceof Carbon
                ? $attendance->date->format('Y-m-d')
                : Carbon::parse($attendance->date)->format('Y-m-d');

            $attendancesByUser[$userId][$dateKey] = $attendance;
        }

        $riderActivitiesByUser = [];
        if ($userType === 'rider' && $users->isNotEmpty()) {
            $activities = RiderActivities::query()
                ->whereIn('rider_id', $users->pluck('id'))
                ->whereBetween('date', [$rangeStart->format('Y-m-d'), $rangeEnd->format('Y-m-d')])
                ->orderBy('date')
                ->get(['id', 'rider_id', 'customer_id', 'date', 'ontime_orders_percentage']);

            foreach ($activities as $activity) {
                $activityDate = $activity->date instanceof Carbon
                    ? $activity->date->format('Y-m-d')
                    : Carbon::parse($activity->date)->format('Y-m-d');

                $projectKey = (int) ($activity->customer_id ?? 0);
                $riderActivitiesByUser[$activity->rider_id][$activityDate][$projectKey] = $activity;
            }

            $users = $this->expandRiderSummaryStints($users, $activities, $projectId ? (int) $projectId : null);
        }

        $days = [];
        $dates = [];
        $windowSize = 10;
        $windowEnd = $daysInMonth;

        if ($isCustomRange) {
            $viewMode = 'range';
            $viewStart = 1;
            for ($currentDate = $rangeStart->copy(); $currentDate->lte($rangeEnd); $currentDate->addDay()) {
                $dateString = $currentDate->format('Y-m-d');
                $dates[] = $dateString;
                $days[] = [
                    'number' => $currentDate->format('j'),
                    'date' => $dateString,
                    'day_name' => $currentDate->format('D'),
                    'is_weekend' => $currentDate->isWeekend(),
                    'is_today' => $currentDate->isToday(),
                ];
            }
            $windowSize = max(1, count($dates));
            $windowEnd = $windowSize;
            $hasPrevWindow = false;
            $hasNextWindow = false;
            $prevStart = 1;
            $nextStart = 1;
        } else {
            if ($viewMode === 'week') {
                $windowSize = 7;
            } elseif ($viewMode === 'month') {
                $windowSize = $daysInMonth;
                $viewStart = 1;
            } else {
                $viewMode = 'ten_days';
            }
            $viewStart = min($viewStart, $daysInMonth);
            $windowEnd = min($viewStart + $windowSize - 1, $daysInMonth);

            for ($day = $viewStart; $day <= $windowEnd; $day++) {
                $currentDate = $startOfMonth->copy()->addDays($day - 1);
                $dateString = $currentDate->format('Y-m-d');
                $dates[] = $dateString;
                $days[] = [
                    'number' => $day,
                    'date' => $dateString,
                    'day_name' => $currentDate->format('D'),
                    'is_weekend' => $currentDate->isWeekend(),
                    'is_today' => $currentDate->isToday(),
                ];
            }
            $prevStart = max(1, $viewStart - $windowSize);
            $nextStart = min(max(1, $daysInMonth - $windowSize + 1), $viewStart + $windowSize);
            $hasPrevWindow = $viewStart > 1;
            $hasNextWindow = $windowEnd < $daysInMonth;
        }

        // Prepare user attendance data
        foreach ($users as $user) {
            $attendance_data = [];
            $user->total_present = 0;
            $user->total_absent = 0;
            $user->total_late = 0;
            $user->total_halfday = 0;
            $user->total_weekend = 0;
            $user->total_leave = 0;
            $user->total_unmarked = 0;

            // Get attendances for this user
            $userAttendances = $attendancesByUser[$user->id] ?? [];

            foreach ($dates as $dateString) {
                $stintDates = $user->stint_dates ?? null;
                if (is_array($stintDates) && ! in_array($dateString, $stintDates, true)) {
                    $attendance_data[$dateString] = [
                        'exists' => false,
                        'status' => null,
                        'outside_stint' => true,
                    ];
                    continue;
                }
                if (isset($userAttendances[$dateString])) {
                    $attendance = $userAttendances[$dateString];
                    $ontime = null;
                    if ($user->type === 'rider') {
                        $dayRows = $riderActivitiesByUser[$user->id][$dateString] ?? [];
                        $stintProjectId = (int) ($user->stint_customer_id ?? 0);
                        $activityRow = $stintProjectId > 0
                            ? ($dayRows[$stintProjectId] ?? $dayRows[0] ?? null)
                            : (collect($dayRows)->first());
                        if ($activityRow) {
                            $ontime = $activityRow->ontime_orders_percentage;
                        }
                    }

                    $attendance_data[$dateString] = [
                        'exists' => true,
                        'id' => $attendance->id,
                        'status' => $attendance->status,
                        'check_in' => $attendance->check_in ? Carbon::parse($attendance->check_in)->format('h:i A') : null,
                        'check_out' => $attendance->check_out ? Carbon::parse($attendance->check_out)->format('h:i A') : null,
                        'notes' => $attendance->notes,
                        'total_orders' => $attendance->total_orders,
                        'working_hours' => $attendance->working_hours,
                        'cancelled_orders' => $attendance->cancelled_orders,
                        'rejected_orders' => $attendance->rejected_orders,
                        'ontime_orders_percentage' => $ontime,
                    ];

                    // Count totals
                    switch ($attendance->status) {
                        case 'present':
                            $user->total_present++;
                            break;
                        case 'absent':
                            $user->total_absent++;
                            break;
                        case 'late':
                            $user->total_late++;
                            $user->total_present++;
                            break;
                        case 'half day':
                            $user->total_halfday++;
                            $user->total_present++;
                            break;
                        case 'weekend':
                            $user->total_weekend++;
                            break;
                        case 'on leave':
                            $user->total_leave++;
                            break;
                        case 'accident':
                            $user->total_absent++;
                            break;
                    }
                } else {
                    $attendance_data[$dateString] = [
                        'exists' => false,
                        'status' => null
                    ];
                    $user->total_unmarked++;
                }
            }
            $user->attendance_data = $attendance_data;
        }

        $rawStatus = trim((string) $request->get('status', ''));
        if ($rawStatus === 'unmarked') {
            $users = $users->filter(function ($user) {
                foreach ($user->attendance_data ?? [] as $row) {
                    if (empty($row['exists'])) {
                        return true;
                    }
                }
                return false;
            })->values();
            $statusFilter = 'unmarked';
        } elseif ($statusFilter) {
            $users = $users->filter(function ($user) use ($statusFilter) {
                foreach ($user->attendance_data ?? [] as $row) {
                    if (($row['status'] ?? null) === $statusFilter) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        // Calculate summary statistics
        $summary = [
            'total_present' => $users->sum('total_present'),
            'total_absent' => $users->sum('total_absent'),
            'total_late' => $users->sum('total_late'),
            'total_halfday' => $users->sum('total_halfday'),
            'total_weekend' => $users->sum('total_weekend'),
            'total_leave' => $users->sum('total_leave'),
            'total_unmarked' => $users->sum('total_unmarked')
        ];

        $uniqueUserCount = $userType === 'rider'
            ? $users->pluck('id')->unique()->count()
            : $users->count();
        $totalUsers = $uniqueUserCount;
        $totalDays = count($dates);
        $monthTotalDays = $daysInMonth;
        $totalAttendances = 0;
        foreach ($users as $slotUser) {
            foreach ($dates as $slotDate) {
                if (! empty($slotUser->attendance_data[$slotDate]['outside_stint'])) {
                    continue;
                }
                $totalAttendances++;
            }
        }
        $presentRate = 0;
        $absentRate = 0;
        $unmarkRate = 0;

        if ($totalAttendances > 0) {
            $presentRate = round(($summary['total_present'] / $totalAttendances) * 100);
            $absentRate = round(($summary['total_absent'] / $totalAttendances) * 100);
            $unmarkRate = round(($summary['total_unmarked'] / $totalAttendances) * 100);
        }
        $prevMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        $branchTabs = collect();
        if ($userType === 'employee') {
            $branchTabs = $users
                ->groupBy(fn($u) => $u->branch_id ?: 0)
                ->map(function ($group, $branchId) {
                    $first = $group->first();

                    return [
                        'id' => (int) $branchId,
                        'name' => $branchId
                            ? (string) ($first->branch->name ?? 'Branch')
                            : 'No branch',
                        'count' => $group->count(),
                    ];
                })
                ->sortBy('name')
                ->values();
        }
        $selectedBranchId = $request->filled('branch_id') ? (int) $request->get('branch_id') : null;
        if ($selectedBranchId !== null) {
            $users = $users->filter(function ($user) use ($selectedBranchId) {
                return (int) ($user->branch_id ?: 0) === $selectedBranchId;
            })->values();
            $totalUsers = $userType === 'rider'
                ? $users->pluck('id')->unique()->count()
                : $users->count();
        }

        $todayKey = now()->format('Y-m-d');
        $todayPresent = 0;
        $todayLate = 0;
        $todayAbsent = 0;
        $todayUnmarked = 0;
        $todayStatusByUser = null;
        $hasTodayInWindow = in_array($todayKey, $dates, true);
        $kpiUsers = $userType === 'rider'
            ? $users->unique('id')->values()
            : $users;
        if (! $hasTodayInWindow && $kpiUsers->isNotEmpty()) {
            $todayStatusByUser = Attendance::where('ref_type', $userType)
                ->whereDate('date', $todayKey)
                ->whereIn('ref_id', $kpiUsers->pluck('id'))
                ->get(['ref_id', 'status'])
                ->keyBy('ref_id');
        }
        foreach ($kpiUsers as $user) {
            if ($todayStatusByUser !== null) {
                $status = $todayStatusByUser[$user->id]->status ?? null;
                if ($status === null || $status === '') {
                    $todayUnmarked++;
                    continue;
                }
            } else {
                $row = $user->attendance_data[$todayKey] ?? null;
                if (! $row || empty($row['exists']) || ! empty($row['outside_stint'])) {
                    $todayUnmarked++;
                    continue;
                }
                $status = $row['status'] ?? '';
            }
            match ($status) {
                'present' => $todayPresent++,
                'late' => $todayLate++,
                'absent' => $todayAbsent++,
                default => null,
            };
        }
        $todayKpis = [
            'total' => $totalUsers,
            'present' => $todayPresent,
            'late' => $todayLate,
            'absent' => $todayAbsent,
            'unmarked' => $todayUnmarked,
        ];

        $projectAttendanceCards = collect();
        if ($userType === 'rider') {
            $cardRiders = $this->getUsersForSummary('rider', 'all', null, $fleetSupervisor);
            $todayAttByRider = $cardRiders->isEmpty()
                ? collect()
                : Attendance::where('ref_type', 'rider')
                ->whereDate('date', $todayKey)
                ->whereIn('ref_id', $cardRiders->pluck('id'))
                ->get(['ref_id', 'status'])
                ->keyBy('ref_id');
            $projectNames = ($projects ?? collect())->keyBy('id');
            $projectAttendanceCards = $cardRiders
                ->groupBy(fn($rider) => (int) ($rider->customer_id ?: 0))
                ->map(function ($group, $customerId) use ($todayAttByRider, $projectNames, $projectId) {
                    $customerId = (int) $customerId;
                    // Skip orphan customer_ids (project deleted / not in Project module)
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
                        'sel' => $projectId !== null && $projectId !== '' && (int) $projectId === $customerId,
                    ];
                })
                ->filter()
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return view('attendance.summary', compact(
            'users',
            'filterUsers',
            'days',
            'date',
            'userType',
            'usersId',
            'projectId',
            'fleetSupervisor',
            'projects',
            'formProjects',
            'fleetSupervisors',
            'viewMode',
            'viewStart',
            'summary',
            'presentRate',
            'absentRate',
            'unmarkRate',
            'totalAttendances',
            'totalUsers',
            'totalDays',
            'monthTotalDays',
            'prevMonth',
            'nextMonth',
            'prevStart',
            'nextStart',
            'hasPrevWindow',
            'hasNextWindow',
            'statusFilter',
            'fromDate',
            'toDate',
            'isCustomRange',
            'filterDate',
            'todayKpis',
            'branchTabs',
            'selectedBranchId',
            'projectAttendanceCards'
        ));
    }

    /**
     * Create or update a single day attendance mark (HTML-demo mark modal).
     */
    public function upsertMark(Request $request)
    {
        $rules = [
            'ref_type' => 'required|in:employee,rider',
            'ref_id' => 'required|integer',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late,half day,weekend,on leave,accident',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'notes' => 'nullable|string|max:500',
        ];
        if ($request->input('ref_type') === 'rider') {
            $rules = array_merge($rules, $this->riderAttendanceMetricRules(), $this->riderAttendanceProjectRules());
        }

        $validated = $request->validate($rules);
        if (($validated['ref_type'] ?? '') === 'rider') {
            $validated = $this->applyRiderMetricDefaults($validated);
        }

        if ($validated['ref_type'] === 'employee') {
            abort_unless(Employee::where('id', $validated['ref_id'])->exists(), 404);
        } else {
            abort_unless(Riders::where('id', $validated['ref_id'])->exists(), 404);
        }

        $date = Carbon::parse($validated['date'])->format('Y-m-d');
        $checkIn = null;
        $checkOut = null;
        if (! empty($validated['check_in'])) {
            $checkIn = Carbon::parse($date . ' ' . $validated['check_in'])->format('Y-m-d H:i:s');
        }
        if (! empty($validated['check_out'])) {
            $checkOut = Carbon::parse($date . ' ' . $validated['check_out'])->format('Y-m-d H:i:s');
        }

        $payload = [
            'status' => $validated['status'],
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'notes' => $validated['notes'] ?? null,
            'branch_id' => $this->resolveBranchIdForAttendance($validated['ref_type'], (int) $validated['ref_id']),
        ];

        if ($validated['ref_type'] === 'rider') {
            $payload['total_orders'] = (int) ($validated['total_orders'] ?? 0);
            $payload['working_hours'] = (float) ($validated['working_hours'] ?? 0);
            $payload['cancelled_orders'] = (int) ($validated['cancelled_orders'] ?? 0);
            $payload['rejected_orders'] = (int) ($validated['rejected_orders'] ?? 0);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'ref_id' => (int) $validated['ref_id'],
                'ref_type' => $validated['ref_type'],
                'date' => $date,
            ],
            $payload
        );

        $activitySync = $payload;
        if ($validated['ref_type'] === 'rider' && $request->filled('ontime_orders_percentage')) {
            $activitySync['ontime_orders_percentage'] = (float) $request->input('ontime_orders_percentage');
        }

        if ($validated['ref_type'] === 'rider') {
            RiderAttendanceActivitySync::syncActivityFromAttendance(
                (int) $validated['ref_id'],
                $date,
                RiderAttendanceActivitySync::syncDataFromAttendance($attendance, $activitySync),
                $validated['customer_id'] ?? null
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Attendance saved.',
            'attendance' => [
                'id' => $attendance->id,
                'status' => $attendance->status,
                'check_in' => $attendance->check_in ? Carbon::parse($attendance->check_in)->format('H:i') : null,
                'check_out' => $attendance->check_out ? Carbon::parse($attendance->check_out)->format('H:i') : null,
                'notes' => $attendance->notes,
                'total_orders' => $attendance->total_orders,
                'working_hours' => $attendance->working_hours,
                'cancelled_orders' => $attendance->cancelled_orders,
                'rejected_orders' => $attendance->rejected_orders,
                'ontime_orders_percentage' => $activitySync['ontime_orders_percentage'] ?? null,
            ],
        ]);
    }

    public function clearMark(Request $request)
    {
        $validated = $request->validate([
            'ref_type' => 'required|in:employee,rider',
            'ref_id' => 'required|integer',
            'date' => 'required|date',
        ]);

        $date = Carbon::parse($validated['date'])->format('Y-m-d');
        $deleted = Attendance::where('ref_id', (int) $validated['ref_id'])
            ->where('ref_type', $validated['ref_type'])
            ->whereDate('date', $date)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $deleted ? 'Attendance cleared.' : 'Nothing to clear.',
            'cleared' => (bool) $deleted,
        ]);
    }

    /**
     * Get users for summary based on type
     */
    /**
     * One calendar row per consecutive project stint.
     *
     * @param  \Illuminate\Support\Collection<int, mixed>  $users
     * @param  \Illuminate\Support\Collection<int, \App\Models\RiderActivities>  $activities
     * @return \Illuminate\Support\Collection<int, mixed>
     */
    private function expandRiderSummaryStints($users, $activities, ?int $projectFilter = null)
    {
        $byRider = $activities->groupBy('rider_id');
        $projectNames = Customers::query()
            ->whereIn('id', $activities->pluck('customer_id')->filter()->unique()->all())
            ->pluck('name', 'id');
        $expanded = collect();
        foreach ($users as $user) {
            $group = collect($byRider->get($user->id, []));
            if ($group->isEmpty()) {
                if ($projectFilter && (int) ($user->customer_id ?? 0) !== $projectFilter) {
                    continue;
                }
                $row = clone $user;
                $row->stint_customer_id = (int) ($user->customer_id ?? 0) ?: null;
                $row->stint_project_name = trim((string) ($projectNames[$user->customer_id] ?? ''));
                $row->stint_dates = null;
                $expanded->push($row);
                continue;
            }
            foreach (\App\Support\RiderActivityProject::stints($group) as $stint) {
                $stintProjectId = (int) ($stint['customer_id'] ?? 0);
                if ($projectFilter && $stintProjectId !== $projectFilter) {
                    continue;
                }
                $row = clone $user;
                $row->stint_customer_id = $stintProjectId ?: null;
                $row->stint_project_name = trim((string) ($projectNames[$stintProjectId] ?? ''));
                $row->stint_dates = array_values(array_unique($stint['dates']));
                $expanded->push($row);
            }
        }

        return $expanded->values();
    }

    private function getUsersForSummary($userType, $userId, $projectId = null, $fleetSupervisor = null, bool $activeRidersOnly = false, ?string $activityFrom = null, ?string $activityTo = null)
    {
        $users = null;

        if ($userType === 'employee') {
            if ($userId === 'all') {
                $users = Employee::with('branch')->select('id', 'name', 'employee_id', 'branch_id', 'designation', 'status')
                    ->get()
                    ->map(function ($item) {
                        $item->type = 'employee';
                        $item->type_label = 'Employee';
                        $item->type_badge_class = 'bg-primary';
                        return $item;
                    });
            } else {
                $users = Employee::with('branch')->where('id', $userId)
                    ->get()
                    ->map(function ($item) {
                        $item->type = 'employee';
                        $item->type_label = 'Employee';
                        $item->type_badge_class = 'bg-primary';
                        return $item;
                    });
            }
        }

        if ($userType === 'rider') {
            $riderQuery = Riders::with(['branch', 'bikes:id,rider_id,vehicle_type']);

            if (!empty($projectId)) {
                $riderQuery->where(function ($q) use ($projectId, $activityFrom, $activityTo) {
                    $q->where('customer_id', $projectId);
                    if ($activityFrom && $activityTo) {
                        $q->orWhereIn('id', RiderActivities::query()
                            ->where('customer_id', (int) $projectId)
                            ->whereBetween('date', [$activityFrom, $activityTo])
                            ->select('rider_id'));
                    }
                });
            }

            if (!empty($fleetSupervisor)) {
                $riderQuery->where('fleet_supervisor', $fleetSupervisor);
            }

            $riderCols = [
                'id',
                'name',
                'rider_id',
                'status',
                'rider_status',
                'display_status',
                'image_name',
                'branch_id',
                'designation',
                'customer_id',
                'fleet_supervisor',
            ];
            if ($userId === 'all') {
                $users = $riderQuery->select($riderCols)
                    ->get()
                    ->map(function ($item) {
                        $item->type = 'rider';
                        $item->type_label = 'Rider';
                        $item->type_badge_class = 'bg-success';
                        return $item;
                    });
            } else {
                $users = $riderQuery->where('id', $userId)
                    ->select($riderCols)
                    ->get()
                    ->map(function ($item) {
                        $item->type = 'rider';
                        $item->type_label = 'Rider';
                        $item->type_badge_class = 'bg-success';
                        return $item;
                    });
            }
        }

        // Sort by name and reset keys
        $users = collect($users)->sortBy('name')->values();

        if ($userType === 'rider' && $activeRidersOnly) {
            $activityRiderIds = [];
            if ($activityFrom && $activityTo) {
                $activityQuery = RiderActivities::query()
                    ->whereBetween('date', [$activityFrom, $activityTo]);
                if (! empty($projectId)) {
                    $activityQuery->where('customer_id', (int) $projectId);
                }
                $activityRiderIds = $activityQuery->distinct()->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
            }
            $activityKeep = array_fill_keys($activityRiderIds, true);
            $users = $users->filter(function ($rider) use ($activityKeep) {
                $label = strtolower(trim((string) (Riders::currentStatusDisplay($rider)['label'] ?? '')));

                return $label === 'active' || isset($activityKeep[(int) $rider->id]);
            })->values();
        }

        if ($userType === 'rider') {
            Riders::hydrateEmploymentStatusDays($users);
        }

        return $users;
    }

    /**
     * Export summary to Excel/CSV
     */
    public function exportSummary(Request $request)
    {
        $selectedDate = $request->get('date', now()->format('Y-m-d'));
        if (is_string($selectedDate) && preg_match('/^\d{4}-\d{2}$/', $selectedDate)) {
            $selectedDate .= '-01';
        }
        $userType = $request->get('user_type', $request->get('ref_type', 'employee')) ?: 'employee';
        $usersId = $request->get('user_id', $request->get('ref_id', 'all')) ?: 'all';
        $projectId = $request->get('project_id');
        $fleetSupervisor = $request->get('fleet_supervisor');
        $statusFilter = $this->normalizeAttendanceStatus($request->get('status'));
        $fromDate = $request->filled('from_date') ? $request->get('from_date') : null;
        $toDate = $request->filled('to_date') ? $request->get('to_date') : null;
        $filterDate = $request->filled('filter_date') ? $request->get('filter_date') : null;

        if (!$fromDate && !$toDate && $filterDate) {
            $fromDate = $filterDate;
            $toDate = $filterDate;
            $selectedDate = $filterDate;
        }

        $date = Carbon::parse($selectedDate ?: now()->format('Y-m-d'));
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();
        $daysInMonth = $date->daysInMonth;
        $rangeStart = $fromDate ? Carbon::parse($fromDate) : $startOfMonth;
        $rangeEnd = $toDate ? Carbon::parse($toDate) : $endOfMonth;
        if ($rangeStart->gt($rangeEnd)) {
            [$rangeStart, $rangeEnd] = [$rangeEnd->copy(), $rangeStart->copy()];
        }

        $users = $this->getUsersForSummary(
            $userType,
            $usersId,
            $projectId,
            $fleetSupervisor,
            false,
            $userType === 'rider' ? $rangeStart->format('Y-m-d') : null,
            $userType === 'rider' ? $rangeEnd->format('Y-m-d') : null
        );

        $userIds = $users->pluck('id');

        // Only fetch relevant attendance records
        $attendances = Attendance::whereBetween('date', [$rangeStart->format('Y-m-d'), $rangeEnd->format('Y-m-d')])
            ->where('ref_type', $userType)
            ->whereIn('ref_id', $userIds)
            ->when($statusFilter, fn($query) => $query->where('status', $statusFilter))
            ->get();

        if ($userType === 'rider' && $users->isNotEmpty()) {
            $exportActivities = RiderActivities::query()
                ->whereIn('rider_id', $userIds)
                ->whereBetween('date', [$rangeStart->format('Y-m-d'), $rangeEnd->format('Y-m-d')])
                ->orderBy('date')
                ->get(['id', 'rider_id', 'customer_id', 'date']);
            $users = $this->expandRiderSummaryStints($users, $exportActivities, $projectId ? (int) $projectId : null);
        }

        // Build fast lookup array
        $attendanceMap = [];
        foreach ($attendances as $att) {
            $key = $att->ref_type . '_' . $att->ref_id . '_' . $att->date->format('Y-m-d');
            $attendanceMap[$key] = $att->status;
        }

        // Build days list once
        $days = [];
        for ($current = $rangeStart->copy(); $current->lte($rangeEnd); $current->addDay()) {
            $days[] = $current->format('Y-m-d');
        }

        $filename = 'attendance_summary_' . $rangeStart->format('Y_m_d') . '_' . $rangeEnd->format('Y_m_d') . '.csv';

        return response()->streamDownload(function () use ($users, $days, $attendanceMap, $userType) {

            $handle = fopen('php://output', 'w');

            // Excel UTF-8 support
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $header = ['ID', 'Name', 'Type'];
            if ($userType === 'rider') {
                $header[] = 'Project';
            }

            foreach ($days as $day) {
                $header[] = Carbon::parse($day)->format('d D');
            }

            $header[] = 'Total Present';
            $header[] = 'Total Late';
            $header[] = 'Total Half-Day';

            fputcsv($handle, $header);

            foreach ($users as $user) {

                $row = [
                    $user->id,
                    $user->name,
                    $user->type_label
                ];
                if ($userType === 'rider') {
                    $row[] = trim((string) ($user->stint_project_name ?? ''));
                }

                $totalPresent = 0;
                $totalLate = 0;
                $totalHalfday = 0;

                foreach ($days as $day) {
                    $stintDates = $user->stint_dates ?? null;
                    if (is_array($stintDates) && ! in_array($day, $stintDates, true)) {
                        $row[] = '';
                        continue;
                    }

                    $key = $user->type . '_' . $user->id . '_' . $day;

                    if (isset($attendanceMap[$key])) {

                        switch ($attendanceMap[$key]) {

                            case 'present':
                                $row[] = "Present";
                                $totalPresent++;
                                break;

                            case 'absent':
                                $row[] = 'Absent';
                                break;

                            case 'late':
                                $row[] = 'Late';
                                $totalPresent++;
                                $totalLate++;
                                break;

                            case 'half day':
                                $row[] = 'Half Day';
                                $totalPresent++;
                                $totalHalfday++;
                                break;

                            case 'weekend':
                                $row[] = 'Weekend';
                                break;

                            case 'on leave':
                                $row[] = 'On Leave';
                                break;

                            case 'accident':
                                $row[] = 'Accident';
                                break;

                            default:
                                $row[] = '-';
                        }
                    } else {
                        $row[] = '-';
                    }
                }

                $row[] = $totalPresent;
                $row[] = $totalLate;
                $row[] = $totalHalfday;

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename);
    }

    /**
     * Resolve billing month (YYYY-MM) and fill From/To when they are empty.
     */
    private function applyBillingMonthFilter(Request $request): string
    {
        $billingMonth = trim((string) $request->get('billing_month', ''));
        if ($billingMonth === '' || ! preg_match('/^\d{4}-\d{2}$/', $billingMonth)) {
            if ($request->filled('from_date')) {
                $billingMonth = Carbon::parse($request->get('from_date'))->format('Y-m');
            } elseif ($request->filled('date') && preg_match('/^\d{4}-\d{2}/', (string) $request->get('date'))) {
                $billingMonth = substr((string) $request->get('date'), 0, 7);
            } else {
                $billingMonth = now()->format('Y-m');
            }
        }

        if (! $request->filled('from_date') && ! $request->filled('to_date')) {
            $billingStart = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
            $billingEnd = $billingStart->copy()->endOfMonth();
            $request->merge([
                'from_date' => $billingStart->format('Y-m-d'),
                'to_date' => $billingEnd->format('Y-m-d'),
            ]);
        }

        return $billingMonth;
    }

    /**
     * Shared list/export filters for the attendance report.
     */
    private function applyAttendanceListFilters($query, Request $request, bool $defaultToCurrentMonth = true): void
    {
        $exactDate = $request->get('date');
        if (is_string($exactDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $exactDate)) {
            $query->whereDate('date', $exactDate);
        } else {
            if ($request->filled('from_date')) {
                $query->whereDate('date', '>=', $request->from_date);
            }
            if ($request->filled('to_date')) {
                $query->whereDate('date', '<=', $request->to_date);
            }
            if ($defaultToCurrentMonth && !$request->filled('from_date') && !$request->filled('to_date')) {
                $query->currentMonth();
            }
        }

        $refType = $request->get('ref_type', $request->get('user_type'));
        if (filled($refType)) {
            $query->where('ref_type', $refType);
        }

        $refId = $request->get('ref_id', $request->get('user_id'));
        if (filled($refId) && $refId !== 'all') {
            $query->where('ref_id', $refId);
        }

        $status = $this->normalizeAttendanceStatus($request->get('status'));
        if ($status) {
            $query->where('status', $status);
        }

        if (strtolower((string) $refType) === 'rider' && ($request->filled('project_id') || $request->filled('fleet_supervisor'))) {
            $riderQuery = Riders::query();
            if ($request->filled('project_id')) {
                $projectId = (int) $request->project_id;
                $from = $request->filled('from_date') ? $request->from_date : null;
                $to = $request->filled('to_date') ? $request->to_date : null;
                $riderQuery->where(function ($q) use ($projectId, $from, $to) {
                    $q->where('customer_id', $projectId);
                    $activityIds = RiderActivities::query()->where('customer_id', $projectId);
                    if ($from) {
                        $activityIds->whereDate('date', '>=', $from);
                    }
                    if ($to) {
                        $activityIds->whereDate('date', '<=', $to);
                    }
                    $q->orWhereIn('id', $activityIds->select('rider_id'));
                });
            }
            if ($request->filled('fleet_supervisor')) {
                $riderQuery->where('fleet_supervisor', $request->fleet_supervisor);
            }
            $query->where('ref_type', 'rider')->whereIn('ref_id', $riderQuery->pluck('id'));
        }
    }

    private function normalizeAttendanceStatus(?string $status): ?string
    {
        $status = trim((string) $status);
        if ($status === '') {
            return null;
        }
        if ($status === 'half-day') {
            return 'half day';
        }

        return $status;
    }

    private function normalizeImportedAttendanceStatus(?string $status): string
    {
        $raw = strtolower(trim((string) $status));
        $map = [
            'p' => 'present',
            'present' => 'present',
            'l' => 'late',
            'late' => 'late',
            'late in' => 'late',
            'a' => 'absent',
            'absent' => 'absent',
            'v' => 'on leave',
            'leave' => 'on leave',
            'on leave' => 'on leave',
            'h' => 'half day',
            'half' => 'half day',
            'half day' => 'half day',
            'half-day' => 'half day',
            'w' => 'weekend',
            'weekend' => 'weekend',
            'off' => 'weekend',
            'x' => 'accident',
            'accident' => 'accident',
        ];

        return $map[$raw] ?? 'present';
    }

    /**
     * @return array{projects: \Illuminate\Support\Collection, fleetSupervisors: \Illuminate\Support\Collection}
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

        $fromRiders = company_table('riders')
            ->whereNotNull('fleet_supervisor')
            ->where('fleet_supervisor', '!=', '')
            ->distinct()
            ->orderBy('fleet_supervisor')
            ->pluck('fleet_supervisor');

        $fromDropdown = collect();
        $dropdownRow = company_table('dropdowns')
            ->where(function ($query) {
                $query->where('label', 'Fleet Supervisor')
                    ->orWhere('name', 'Fleet Supervisor')
                    ->orWhere('key', 'fleet_supervisor');
            })
            ->whereNotNull('values')
            ->first();
        if ($dropdownRow && $dropdownRow->values) {
            $decoded = json_decode($dropdownRow->values, true);
            if (is_array($decoded)) {
                $fromDropdown = collect($decoded);
            }
        }

        return [
            'projects' => company_table('customers')
                ->whereIn('id', $projectIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'fleetSupervisors' => $fromRiders
                ->merge($fromDropdown)
                ->map(fn($value) => trim((string) $value))
                ->filter()
                ->unique()
                ->sort()
                ->values(),
        ];
    }

    private function resolveBranchIdForAttendance(string $refType, int $refId): ?int
    {
        if ($refType === 'rider') {
            $branchId = Riders::where('id', $refId)->value('branch_id');

            return $branchId !== null ? (int) $branchId : null;
        }

        if ($refType === 'employee') {
            $branchId = Employee::where('id', $refId)->value('branch_id');

            return $branchId !== null ? (int) $branchId : null;
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function riderAttendanceMetricRules(): array
    {
        return [
            'total_orders' => 'required|integer|min:0',
            'working_hours' => 'required|numeric|min:0',
            'rejected_orders' => 'nullable|integer|min:0',
            'cancelled_orders' => 'nullable|integer|min:0',
            'ontime_orders_percentage' => 'nullable|numeric|min:0|max:100',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function riderAttendanceProjectRules(): array
    {
        return [
            'customer_id' => 'required|integer|exists:customers,id',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function stripAttendanceNonColumns(array $validated): array
    {
        unset($validated['customer_id'], $validated['ontime_orders_percentage']);

        return $validated;
    }

    private function attendanceProjectOptions()
    {
        return Customers::query()->orderBy('name')->get(['id', 'name']);
    }

    private function activityForAttendanceEdit(Attendance $attendance): ?RiderActivities
    {
        $rows = RiderActivities::query()
            ->where('rider_id', $attendance->ref_id)
            ->whereDate('date', $attendance->date)
            ->orderByDesc('id')
            ->get();
        if ($rows->isEmpty()) {
            return null;
        }

        $wanted = RiderActivityProject::normalizeId(request()->get('customer_id') ?: request()->get('project_id'));
        if (! $wanted) {
            $rider = $attendance->user instanceof Riders ? $attendance->user : Riders::query()->find($attendance->ref_id);
            $wanted = RiderActivityProject::forRider($rider);
        }
        if ($wanted) {
            $match = $rows->first(fn ($row) => RiderActivityProject::normalizeId($row->customer_id) === $wanted)
                ?? $rows->first(fn ($row) => RiderActivityProject::normalizeId($row->customer_id) === null);
            if ($match) {
                return $match;
            }
        }

        return $rows->first();
    }

    /**
     * Cancelled / rejected default to 0 when left blank; user may override.
     * Zero orders + zero hours forces Absent for riders.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyRiderMetricDefaults(array $validated): array
    {
        $validated['cancelled_orders'] = (int) ($validated['cancelled_orders'] ?? 0);
        $validated['rejected_orders'] = (int) ($validated['rejected_orders'] ?? 0);

        if (array_key_exists('total_orders', $validated)) {
            $validated['total_orders'] = (int) ($validated['total_orders'] ?? 0);
        }
        if (array_key_exists('working_hours', $validated)) {
            $validated['working_hours'] = (float) ($validated['working_hours'] ?? 0);
        }

        $orders = (int) ($validated['total_orders'] ?? 0);
        $hours = (float) ($validated['working_hours'] ?? 0);
        $status = strtolower(trim((string) ($validated['status'] ?? '')));
        if (
            $orders <= 0
            && $hours <= 0
            && in_array($status, ['present', 'late', 'half day', ''], true)
        ) {
            $validated['status'] = 'absent';
        }

        return $validated;
    }
}
