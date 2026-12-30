<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AppliesModuleTopBarFilters;
use App\Http\Requests\CreateRiderActivitiesRequest;
use App\Http\Requests\UpdateRiderActivitiesRequest;
use App\Imports\ImportRiderActivities;
use App\Imports\ImportLiveActivities;
use App\Models\Customers;
use App\Models\RiderActivities;
use App\Models\RiderShiftChange;
use App\Models\liveactivities;
use App\Models\Riders;
use App\Services\RiderActivities\LiveAttendanceResolver;
use App\Services\RiderActivities\LiveManualUpdateService;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\RiderActivities\RiderActivityImportMappingService;
use App\Services\RiderActivities\RiderActivityInsightCardsService;
use App\Repositories\RiderActivitiesRepository;
use App\Support\AppTimezone;
use App\Support\CompanyContext;
use App\Support\RiderActivityProject;
use Illuminate\Support\Facades\DB;
use App\Traits\GlobalPagination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;

class RiderActivitiesController extends AppBaseController
{
    use AppliesModuleTopBarFilters, GlobalPagination;

    /** @var RiderActivitiesRepository */
    private $riderActivitiesRepository;

    public function __construct(RiderActivitiesRepository $riderActivitiesRepo)
    {
        $this->riderActivitiesRepository = $riderActivitiesRepo;
        $this->middleware('permission:riders_activities_view')->only('index', 'show', 'whatsappFilter', 'whatsappSend');
        $this->middleware('permission:riders_activities_create')->only('create', 'store');
        $this->middleware('permission:riders_activities_edit')->only('edit', 'update');
        $this->middleware('permission:riders_activities_edit|riders_activities_create')->only('import', 'importErrors', 'importPage');
        $this->middleware('permission:riders_activities_delete')->only('destroy');
        $this->middleware('permission:riders_live_activities_view')->only(
            'liveactivities',
            'liveimportactivities',
            'liveImportPage',
            'whatsappFilter',
            'whatsappSend',
            'liveManualToday'
        );
        $this->middleware('permission:riders_live_activities_create')->only(
            'liveimportactivities',
            'liveimportErrors',
            'liveImportPage',
            'saveLiveShiftChange',
            'resetLiveShiftChange',
            'saveLiveManual',
            'resetLiveManual'
        );
        $this->middleware('permission:riders_activities_edit|riders_activities_create|riders_live_activities_create')->only('previewImport');
    }

    /**
     * WhatsApp alerts drawer: load all riders for filter params (browser filters by alert type).
     */
    public function whatsappFilter(Request $request, \App\Services\RiderActivities\RiderActivityWhatsAppAlertService $alerts)
    {
        $mode = (string) $request->input('mode', 'activities');
        $payload = $alerts->filterPayload($request, $mode);

        return response()->json($payload);
    }

    /**
     * WhatsApp alerts drawer: queue Meta template sends for selected riders.
     */
    public function whatsappSend(Request $request, \App\Services\RiderActivities\RiderActivityWhatsAppAlertService $alerts)
    {
        $validated = $request->validate([
            'mode' => 'required|in:activities,summary,live',
            'alert_type' => 'required|string|max:32',
            'rider_ids' => 'required|array|min:1',
            'rider_ids.*' => 'integer',
            'whatsapp_connection_id' => 'required|integer|min:1',
            'project_id' => 'nullable|integer',
            'fleet_supervisor' => 'nullable|string|max:255',
            'alert_date' => 'nullable|date',
            'days_threshold' => 'nullable|integer|min:1|max:30',
            'hours_target' => 'nullable|numeric|min:0.5|max:24',
            'orders_target' => 'nullable|integer|min:1|max:200',
        ]);

        $mode = $validated['mode'];
        $alertType = $validated['alert_type'];
        $triggerKey = 'rider_activity:'.$alertType;

        // Include already-sent matches so we can count them separately; jobs still hard-skip.
        $request->merge(['include_already_sent' => '1']);
        $payload = $alerts->filterPayload($request, $mode);
        $allowed = collect($payload['types'][$alertType] ?? [])->keyBy('id');
        $binding = $payload['bindings'][$alertType] ?? null;
        if (empty($binding['bound'])) {
            return response()->json([
                'ok' => false,
                'message' => __('No Message template found for this alert type. Contact FleetValue Support team to resolve this issue.'),
            ], 422);
        }

        $companyId = (int) (\App\Support\CompanyContext::id() ?? 0);
        if ($companyId <= 0) {
            return response()->json(['ok' => false, 'message' => __('Company context required.')], 403);
        }

        $connectionId = (int) $validated['whatsapp_connection_id'];
        $actor = $request->user();
        $allowedIds = app(\App\Services\WhatsApp\WhatsAppConnectionService::class)
            ->getConnectionsForUserSend($actor, $companyId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if ($allowedIds === []) {
            return response()->json([
                'ok' => false,
                'message' => __('No WhatsApp number is allotted to you. Ask an admin to assign a number.'),
            ], 403);
        }
        if (! in_array($connectionId, $allowedIds, true)) {
            return response()->json([
                'ok' => false,
                'message' => __('Selected WhatsApp number is not allotted to you.'),
            ], 422);
        }

        $alertDate = isset($payload['params']['alert_date']) ? (string) $payload['params']['alert_date'] : null;
        $projectId = isset($payload['params']['project_id']) ? (int) $payload['params']['project_id'] : null;
        if ($projectId !== null && $projectId <= 0) {
            $projectId = null;
        }
        $supervisor = isset($payload['params']['fleet_supervisor'])
            ? (string) $payload['params']['fleet_supervisor']
            : null;
        if ($supervisor === '') {
            $supervisor = null;
        }

        $queued = 0;
        $skipped = 0;
        $alreadySent = 0;
        $selected = [];
        $phones = [];
        $candidateIds = [];
        foreach ($validated['rider_ids'] as $riderId) {
            $row = $allowed->get((int) $riderId);
            if (! $row) {
                $skipped++;
                continue;
            }
            if (empty($row['phone'])) {
                $skipped++;
                continue;
            }
            $candidateIds[] = (int) $riderId;
            $selected[] = ['id' => (int) $riderId, 'row' => $row];
            $phones[] = (string) $row['phone'];
        }

        $shiftStarts = [];
        foreach ($allowed as $id => $row) {
            $start = trim((string) ($row['shift_start'] ?? ''));
            if ($start !== '') {
                $shiftStarts[(int) $id] = $start;
            }
        }
        $alreadySentSet = array_fill_keys(
            $alerts->alreadySentRiderIds(
                $companyId,
                $triggerKey,
                $candidateIds,
                $alertDate,
                $projectId,
                $supervisor,
                $shiftStarts
            ),
            true
        );
        if ($alreadySentSet !== []) {
            $selected = array_values(array_filter(
                $selected,
                function (array $item) use ($alreadySentSet, &$alreadySent) {
                    if (isset($alreadySentSet[$item['id']])) {
                        $alreadySent++;

                        return false;
                    }

                    return true;
                }
            ));
            $phones = array_map(fn ($item) => (string) $item['row']['phone'], $selected);
        }

        // One query for all peers on this sender — jobs only recheck when hint says open.
        $openByPhone = $phones === []
            ? []
            : app(\App\Services\WhatsApp\WhatsAppInboxService::class)
                ->openWindowsForPeers($companyId, $connectionId, $phones);

        $actorId = (int) (auth()->id() ?? 0) ?: null;
        foreach ($selected as $item) {
            $row = $item['row'];
            $phone = (string) ($row['phone'] ?? '');
            $digits = \App\Support\PhoneNumber::toWhatsAppDigits($phone) ?? $phone;
            $preferFreeText = (bool) ($openByPhone[$digits] ?? false);
            $row['alert_date_iso'] = $alertDate;

            \App\Jobs\WhatsApp\SendRiderActivityWhatsAppJob::dispatch(
                $companyId,
                $triggerKey,
                (int) $item['id'],
                $row,
                $connectionId,
                $actorId,
                $preferFreeText,
                $alertDate,
                $projectId,
                $supervisor
            )->onQueue('notifications');
            $queued++;
        }

        $parts = [__('Queued :queued message(s)', ['queued' => $queued])];
        if ($alreadySent > 0) {
            $parts[] = __('already sent :n', ['n' => $alreadySent]);
        }
        if ($skipped > 0) {
            $parts[] = __('skipped :n', ['n' => $skipped]);
        }

        return response()->json([
            'ok' => true,
            'queued' => $queued,
            'skipped' => $skipped,
            'already_sent' => $alreadySent,
            'message' => implode('; ', $parts).'.',
        ]);
    }

    /**
     * Display a listing of the RiderActivities.
     */
    public function index(Request $request)
    {
        $isAllTab = $request->input('tab') === 'all';

        // Default: only Active riders (same as Live Activities).
        if (! $request->exists('bike_assignment_status')) {
            $request->merge(['bike_assignment_status' => 'Active']);
        }

        if ($isAllTab) {
            return $this->allRiderActivities($request);
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());

        $query = RiderActivities::query()
            ->with(['rider' => function ($q) {
                $q->withTrashed()->with('customer');
            }, 'project'])
            ->orderByDesc('date')
            ->orderByDesc('id');
        $query->whereHas('rider', function ($riderQuery) {
            $riderQuery->withTrashed();
        });
        if ($request->filled('id')) {
            // Rider codes are often alphanumeric (e.g. Amazon IDs) — never cast to int
            // (MySQL would coerce "A2M9..." to 0 and match the wrong rider).
            $rider = Riders::withTrashed()->where('rider_id', trim((string) $request->id))->first();
            if ($rider) {
                $query->where('rider_id', $rider->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if ($request->filled('rider_id')) {
            $rider = Riders::withTrashed()->where('id', trim($request->rider_id))->first();
            if ($rider) {
                $query->where('rider_id', $rider->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('from_date_range')) {
            if ($request->from_date_range === 'Today') {
                $query->whereDate('date', '>=', Carbon::today());
            } else if ($request->from_date_range === 'Yesterday') {
                $query->whereDate('date', '>=', Carbon::yesterday());
            } else if ($request->from_date_range === 'Last 7 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(7));
            } else if ($request->from_date_range === 'Last 30 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(30));
            } else if ($request->from_date_range === 'Last 90 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(90));
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->filled('billing_month')) {
            try {
                $month = $request->billing_month;
                $year = date('Y', strtotime($month . '-01'));
                $monthNum = date('m', strtotime($month . '-01'));
                $query->whereYear('date', $year)->whereMonth('date', $monthNum);
            } catch (\Throwable $th) {
                Log::warning('Invalid billing_month supplied for rider activities filter', [
                    'value' => $request->billing_month,
                    'error' => $th->getMessage(),
                ]);
            }
        }

        if ($request->filled('valid_day')) {
            $this->applyValidDayFilter($query, (string) $request->valid_day);
        }

        if ($request->filled('fleet_supervisor')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->withTrashed()->where('fleet_supervisor', $request->fleet_supervisor);
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->customer_id);
        }

        if ($request->filled('payout_type')) {
            $query->where('payout_type', $request->payout_type);
        }

        if ($request->filled('bike_assignment_status')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->withTrashed();
                if ($request->bike_assignment_status === 'Active') {
                    $q->whereHas('bikes', function ($q) {
                        $q->where('warehouse', 'Active');
                    });
                } elseif ($request->bike_assignment_status === 'Inactive') {
                    $q->whereDoesntHave('bikes', function ($q) {
                        $q->where('warehouse', 'Active');
                    });
                }
            });
        }

        if ($request->filled('quick_search')) {
            $term = '%' . trim((string) $request->quick_search) . '%';
            $query->whereHas('rider', function ($rq) use ($term) {
                $rq->withTrashed()->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('rider_id', 'like', $term)
                        ->orWhere('fleet_supervisor', 'like', $term);
                });
            });
        }

        $this->applyModuleTopBarFilters($query, $request, 'activities');
        $this->applyRiderSettingsTopBarFilter($query, $request);

        $insightService = app(RiderActivityInsightCardsService::class);
        $insightService->applyInsightFilter($query, $request);

        // Get all data for totals calculation (before pagination)
        $allData = (clone $query)->get();

        // Calculate totals from all filtered data
        $totals = [
            'working_days' => $allData->count(),
            'valid_days' => $allData->where('delivery_rating', 'Yes')->count(),
            'invalid_days' => $allData->where('delivery_rating', 'No')->count(),
            'off_days' => $allData->filter(function ($item) {
                return $item->delivery_rating != 'Yes' && $item->delivery_rating != 'No';
            })->count(),
            'total_orders' => $allData->sum('delivered_orders'),
            'total_rejected' => $allData->sum('rejected_orders'),
            'total_hours' => $allData->sum('login_hr'),
            'avg_ontime' => $allData->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage') ?? 0,
        ];

        // Convert average ontime to percentage
        $totals['avg_ontime'] = $totals['avg_ontime'] * 100;

        $data = $this->applyPagination($query, $paginationParams);

        if (method_exists($data, 'appends')) {
            $data->appends($request->query());
        }

        Riders::hydrateEmploymentStatusDays(
            collect(method_exists($data, 'items') ? $data->items() : $data)->map->rider
        );

        $riders = Riders::withTrashed()
            ->select('id', 'name', 'rider_id', 'status', 'fleet_supervisor', 'image_name')
            ->orderBy('name')
            ->get();

        $fleetSupervisors = Riders::withTrashed()
            ->whereNotNull('fleet_supervisor')
            ->where('fleet_supervisor', '!=', '')
            ->distinct()
            ->orderBy('fleet_supervisor')
            ->pluck('fleet_supervisor');

        $payoutTypes = RiderActivities::query()
            ->whereNotNull('payout_type')
            ->where('payout_type', '!=', '')
            ->distinct()
            ->orderBy('payout_type')
            ->pluck('payout_type');

        $customerIds = RiderActivities::query()
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id')
            ->merge(
                Riders::withTrashed()
                    ->whereNotNull('customer_id')
                    ->where('customer_id', '!=', '')
                    ->distinct()
                    ->pluck('customer_id')
            )
            ->unique()
            ->values();

        $projects = Customers::query()
            ->whereIn('id', $customerIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $isAllTab = false;
        $isConsolidated = false;
        $demoMode = 'activities';
        $insightCards = collect($insightService->cards($request))
            ->reject(fn ($card) => ! empty($card['hidden_in_demo']))
            ->values()
            ->all();
        $projectTicker = $insightService->projectTicker($request, 'activities');
        $alertsCount = $insightService->alertsCount($request, 'activities');
        $topBarData = $this->ridersTopBarViewData($request);
        $filterChips = $this->buildActivityFilterChips($request, $projects, $riders, $insightCards, $topBarData);

        if ($request->ajax()) {
            $tableData = view('rider_activities.table', [
                'data' => $data,
                'totals' => $totals,
                'isConsolidated' => false,
                'isAllTab' => false,
            ])->render();
            $paginationLinks = method_exists($data, 'links')
                ? $data->links('components.global-pagination')->render()
                : '';
            $insightBannerHtml = view('rider_activities.partials.insight_cards', [
                'insightCards' => $insightCards,
                'demoMode' => $demoMode,
                'projects' => $projects,
            ])->render();
            $filterChipsHtml = view('rider_activities.partials.filter_chips', [
                'filterChips' => $filterChips,
            ])->render();

            return response()->json([
                'tableData' => $tableData,
                'paginationLinks' => $paginationLinks,
                'totals' => $totals,
                'insightCards' => $insightCards,
                'insightBannerHtml' => $insightBannerHtml,
                'filterChipsHtml' => $filterChipsHtml,
                'alertsCount' => $alertsCount,
            ]);
        }

        $dubaiNow = $this->companyOpsNow();

        return view('rider_activities.index', array_merge(compact(
            'data',
            'riders',
            'fleetSupervisors',
            'payoutTypes',
            'totals',
            'projects',
            'isAllTab',
            'isConsolidated',
            'demoMode',
            'insightCards',
            'projectTicker',
            'alertsCount',
            'filterChips',
            'dubaiNow'
        ), $topBarData));
    }

    /**
     * All Rider Activities tab: one consolidated row per rider.
     */
    protected function allRiderActivities(Request $request)
    {
        // Default Active already merged in index(); keep if called directly.
        if (! $request->exists('bike_assignment_status')) {
            $request->merge(['bike_assignment_status' => 'Active']);
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $isConsolidated = true;

        $query = RiderActivities::query()
            ->with(['rider' => function ($q) {
                $q->withTrashed()->with('customer');
            }, 'project'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->whereHas('rider', function ($riderQuery) {
                // Include active and inactive riders (soft-deleted included).
                $riderQuery->withTrashed();
            });

        if ($request->filled('rider_id')) {
            $rider = Riders::withTrashed()->where('id', trim($request->rider_id))->first();
            if ($rider) {
                $query->where('rider_id', $rider->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->filled('billing_month')) {
            try {
                $month = $request->billing_month;
                $year = date('Y', strtotime($month . '-01'));
                $monthNum = date('m', strtotime($month . '-01'));
                $query->whereYear('date', $year)->whereMonth('date', $monthNum);
            } catch (\Throwable $th) {
                Log::warning('Invalid billing_month supplied for rider summary filter', [
                    'value' => $request->billing_month,
                    'error' => $th->getMessage(),
                ]);
            }
        }

        if ($request->filled('fleet_supervisor')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->withTrashed()->where('fleet_supervisor', $request->fleet_supervisor);
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->customer_id);
        }

        if ($request->filled('bike_assignment_status')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->withTrashed();
                if ($request->bike_assignment_status === 'Active') {
                    $q->whereHas('bikes', function ($bq) {
                        $bq->where('warehouse', 'Active');
                    });
                } elseif ($request->bike_assignment_status === 'Inactive') {
                    $q->whereDoesntHave('bikes', function ($bq) {
                        $bq->where('warehouse', 'Active');
                    });
                }
            });
        }

        if ($request->filled('rider_status')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->withTrashed();
                $status = strtolower(trim((string) $request->rider_status));
                if ($status === 'active') {
                    $q->where('status', 1);
                } elseif ($status === 'inactive') {
                    $q->where('status', '!=', 1)
                        ->whereNotIn('status', [4, 5]);
                } elseif ($status === 'vacation') {
                    $q->where('status', 4);
                } elseif ($status === 'absconded') {
                    $q->where('status', 5);
                }
            });
        }

        if ($request->filled('quick_search')) {
            $term = '%' . trim((string) $request->quick_search) . '%';
            $query->whereHas('rider', function ($rq) use ($term) {
                $rq->withTrashed()->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('rider_id', 'like', $term)
                        ->orWhere('fleet_supervisor', 'like', $term);
                });
            });
        }

        $this->applyModuleTopBarFilters($query, $request, 'activities');
        $this->applyRiderSettingsTopBarFilter($query, $request);

        $insightService = app(RiderActivityInsightCardsService::class);
        $insightService->applyInsightFilter($query, $request);

        $allData = (clone $query)->get();

        $validActivities = $allData->filter(function ($item) {
            return $this->resolveActivityDayStatus($item) === 'Valid';
        });

        $totals = [
            'working_days' => $validActivities->count(),
            'valid_days' => $validActivities->count(),
            'invalid_days' => $allData->filter(function ($item) {
                return $this->resolveActivityDayStatus($item) === 'Invalid';
            })->count(),
            'off_days' => $allData->filter(function ($item) {
                return $this->resolveActivityDayStatus($item) === 'Off';
            })->count(),
            'total_orders' => $validActivities->sum('delivered_orders'),
            'total_rejected' => $validActivities->sum('rejected_orders'),
            'total_hours' => $validActivities->sum('login_hr'),
            'avg_ontime' => ($validActivities->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage') ?? 0) * 100,
        ];

        $data = $this->buildConsolidatedRiderActivities($allData, $request, $paginationParams);

        Riders::hydrateEmploymentStatusDays(
            collect(method_exists($data, 'items') ? $data->items() : $data)->map->rider
        );

        $riders = Riders::withTrashed()
            ->select('id', 'name', 'rider_id', 'status', 'fleet_supervisor', 'image_name')
            ->orderBy('name')
            ->get();

        $fleetSupervisors = Riders::withTrashed()
            ->whereNotNull('fleet_supervisor')
            ->where('fleet_supervisor', '!=', '')
            ->distinct()
            ->orderBy('fleet_supervisor')
            ->pluck('fleet_supervisor');

        $customerIds = RiderActivities::query()
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id')
            ->merge(
                Riders::withTrashed()
                    ->whereNotNull('customer_id')
                    ->where('customer_id', '!=', '')
                    ->distinct()
                    ->pluck('customer_id')
            )
            ->unique()
            ->values();

        $projects = Customers::query()
            ->whereIn('id', $customerIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $payoutTypes = collect();
        $isAllTab = true;
        $demoMode = 'summary';
        $summaryCardKeys = [
            RiderActivityInsightCardsService::KEY_OFF_2,
            RiderActivityInsightCardsService::KEY_OFF_4,
            RiderActivityInsightCardsService::KEY_OFF_6,
            RiderActivityInsightCardsService::KEY_LOW_HOURS,
            RiderActivityInsightCardsService::KEY_LOW_ORDERS,
        ];
        $insightCards = collect($insightService->cards($request))
            ->filter(fn ($card) => in_array($card['key'] ?? '', $summaryCardKeys, true))
            ->map(function ($card) {
                $key = $card['key'] ?? '';
                if (in_array($key, [
                    RiderActivityInsightCardsService::KEY_LOW_HOURS,
                    RiderActivityInsightCardsService::KEY_LOW_ORDERS,
                ], true)) {
                    $scope = trim((string) preg_replace('/^.*Project:\s*/i', '', (string) ($card['meta'] ?? 'All projects')));
                    $card['meta'] = 'Avg per working day · ' . ($scope !== '' ? $scope : 'All projects');
                }

                return $card;
            })
            ->values()
            ->all();
        $projectTicker = $insightService->projectTicker($request, 'summary');
        $alertsCount = $insightService->alertsCount($request, 'summary');
        $topBarData = $this->ridersTopBarViewData($request);
        $filterChips = $this->buildActivityFilterChips($request, $projects, $riders, $insightCards, $topBarData);

        if ($request->ajax()) {
            $tableData = view('rider_activities.table', [
                'data' => $data,
                'totals' => $totals,
                'isConsolidated' => $isConsolidated,
                'isAllTab' => true,
                'hideDay' => true,
            ])->render();
            $paginationLinks = method_exists($data, 'links')
                ? $data->links('components.global-pagination')->render()
                : '';
            $insightBannerHtml = view('rider_activities.partials.insight_cards', [
                'insightCards' => $insightCards,
                'demoMode' => 'summary',
                'projects' => $projects,
            ])->render();
            $filterChipsHtml = view('rider_activities.partials.filter_chips', [
                'filterChips' => $filterChips,
            ])->render();

            return response()->json([
                'tableData' => $tableData,
                'paginationLinks' => $paginationLinks,
                'totals' => $totals,
                'isConsolidated' => $isConsolidated,
                'insightCards' => $insightCards,
                'insightBannerHtml' => $insightBannerHtml,
                'filterChipsHtml' => $filterChipsHtml,
                'alertsCount' => $alertsCount,
            ]);
        }

        $dubaiNow = $this->companyOpsNow();

        return view('rider_activities.index', array_merge(compact(
            'data',
            'riders',
            'fleetSupervisors',
            'payoutTypes',
            'totals',
            'projects',
            'isAllTab',
            'isConsolidated',
            'demoMode',
            'insightCards',
            'projectTicker',
            'alertsCount',
            'filterChips',
            'dubaiNow'
        ), $topBarData));
    }

    /**
     * Build one consolidated activity row per rider, then paginate.
     */
    protected function buildConsolidatedRiderActivities($activities, Request $request, array $paginationParams = [])
    {
        $perPage = (int) ($paginationParams['per_page_numeric'] ?? $paginationParams['per_page'] ?? $this->getDefaultPerPage());
        if ($perPage < 1) {
            $perPage = $this->getDefaultPerPage();
        }
        $page = max(1, (int) $request->get('page', 1));

        if ($activities->isEmpty()) {
            return new LengthAwarePaginator(
                [],
                0,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        }

        $dateFromFilter = $request->filled('from_date')
            ? Carbon::parse($request->from_date)->toDateString()
            : null;
        $dateToFilter = $request->filled('to_date')
            ? Carbon::parse($request->to_date)->toDateString()
            : null;

        $consolidatedRows = $activities
            ->groupBy(function ($row) {
                return (int) $row->rider_id.'|'.(int) ($row->customer_id ?? 0);
            })
            ->map(function ($riderActivities) use ($dateFromFilter, $dateToFilter) {
                $first = $riderActivities->first();
                $validDays = 0;
                $invalidDays = 0;
                $offDays = 0;
                $validActivities = collect();

                foreach ($riderActivities as $activity) {
                    $status = $this->resolveActivityDayStatus($activity);
                    if ($status === 'Valid') {
                        $validDays++;
                        $validActivities->push($activity);
                    } elseif ($status === 'Invalid') {
                        $invalidDays++;
                    } else {
                        $offDays++;
                    }
                }

                // Aggregate metrics from valid days only
                $avgOntime = $validActivities->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage');
                $dateFrom = $dateFromFilter ?: $riderActivities->min('date');
                $dateTo = $dateToFilter ?: $riderActivities->max('date');

                if ($dateFrom) {
                    $dateFrom = Carbon::parse($dateFrom)->toDateString();
                }
                if ($dateTo) {
                    $dateTo = Carbon::parse($dateTo)->toDateString();
                }

                $riderName = optional($first->rider)->name ?? '';

                return (object) [
                    'id' => $first->id,
                    'rider_id' => $first->rider_id,
                    'customer_id' => $first->customer_id,
                    'project' => $first->project ?? null,
                    'd_rider_id' => $first->d_rider_id,
                    'date' => $dateFrom ?: $first->date,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'is_consolidated' => true,
                    'activity_days' => $validDays,
                    'delivered_orders' => $validActivities->sum('delivered_orders'),
                    'rejected_orders' => $validActivities->sum('rejected_orders'),
                    'login_hr' => round((float) $validActivities->sum('login_hr'), 2),
                    'ontime_orders_percentage' => $avgOntime ? round((float) $avgOntime, 2) : null,
                    'delivery_rating' => null,
                    'valid_days_count' => $validDays,
                    'invalid_days_count' => $invalidDays,
                    'off_days_count' => $offDays,
                    'rider' => $first->rider,
                    'rider_name' => $riderName,
                ];
            })
            ->sortBy('rider_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $total = $consolidatedRows->count();
        $items = $consolidatedRows->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    /**
     * Resolve Valid / Invalid / Off status for an activity day.
     * Uses the rider's project (customer) Orders / Hours / Both|Either settings.
     */
    protected function resolveActivityDayStatus($activity): string
    {
        $orders = (float) ($activity->delivered_orders ?? 0);
        $hours = (float) ($activity->login_hr ?? 0);
        $customer = \App\Support\RiderActivityProject::customerForActivity($activity);

        return Customers::validDayLabel($customer, $hours, $orders);
    }

    /**
     * Filter activities by Valid Day using each rider's project duty requirements.
     */
    protected function applyValidDayFilter($query, string $validDay): void
    {
        if ($validDay === 'Off') {
            $query->where('login_hr', '<=', 0)->where('delivered_orders', '<=', 0);

            return;
        }

        $fallbackHours = 11.0;
        $activitiesTable = $query->getModel()->getTable();
        $ridersTable = (new Riders)->getTable();
        $customersTable = (new Customers)->getTable();
        $meetsSql = $this->customerDutyMeetsSqlExpression($activitiesTable, $customersTable, $fallbackHours);
        $companyId = CompanyContext::id();

        $exists = function ($sub) use ($ridersTable, $customersTable, $activitiesTable, $meetsSql, $companyId) {
            $sub->selectRaw('1')
                ->from($ridersTable)
                ->leftJoin($customersTable, "{$customersTable}.id", '=', DB::raw("COALESCE({$activitiesTable}.customer_id, {$ridersTable}.customer_id)"))
                ->whereColumn("{$ridersTable}.id", "{$activitiesTable}.rider_id")
                ->whereRaw($meetsSql);
            if ($companyId) {
                $sub->where("{$ridersTable}.company_id", $companyId);
            }
        };

        // Some activity (not Off).
        $query->where(function ($q) {
            $q->where('login_hr', '>', 0)->orWhere('delivered_orders', '>', 0);
        });

        if ($validDay === 'Yes') {
            $query->whereExists($exists);

            return;
        }

        if ($validDay === 'No') {
            $query->whereNotExists($exists);
        }
    }

    /**
     * SQL boolean expression mirroring Customers::meetsDutyRequirements (Both / Either).
     */
    protected function customerDutyMeetsSqlExpression(string $activitiesTable, string $customersTable, float $fallbackHours): string
    {
        $fallback = number_format((float) $fallbackHours, 2, '.', '');

        return "
            CASE
                WHEN {$customersTable}.id IS NULL
                  OR (
                    {$customersTable}.duty_req_hours IS NULL
                    AND {$customersTable}.duty_req_orders IS NULL
                  )
                    THEN {$activitiesTable}.login_hr >= {$fallback}
                WHEN {$customersTable}.duty_req_hours IS NOT NULL
                  AND {$customersTable}.duty_req_orders IS NOT NULL
                  AND LOWER(COALESCE({$customersTable}.duty_req_mode, 'both')) = 'either'
                    THEN (
                        {$activitiesTable}.login_hr >= {$customersTable}.duty_req_hours
                        OR {$activitiesTable}.delivered_orders >= {$customersTable}.duty_req_orders
                    )
                ELSE (
                    ({$customersTable}.duty_req_hours IS NULL OR {$activitiesTable}.login_hr >= {$customersTable}.duty_req_hours)
                    AND
                    ({$customersTable}.duty_req_orders IS NULL OR {$activitiesTable}.delivered_orders >= {$customersTable}.duty_req_orders)
                )
            END
        ";
    }

    /**
     * Top-bar listing payload from Rider Settings → Top Bar options.
     *
     * @return array<string, mixed>
     */
    protected function ridersTopBarViewData(Request $request): array
    {
        $listing = $this->moduleTopBarListingData($request, 'riders');
        $listing['topBarStatDefinitions'] = app(\App\Services\Module\TopBarListingService::class)
            ->statDefinitions('riders');

        return $listing;
    }

    /**
     * Filter activity / live rows by Rider Settings top-bar option (rider_top_option_id).
     */
    protected function applyRiderSettingsTopBarFilter($query, Request $request): void
    {
        if (! $request->filled('rider_top_option_id')) {
            return;
        }

        $ridersQuery = Riders::query();
        $this->applyModuleTopBarFilters($ridersQuery, $request, 'riders');
        $riderIds = $ridersQuery->pluck('id');

        if ($riderIds->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('rider_id', $riderIds);
    }

    /**
     * Active filter chips for the demo toolbar.
     *
     * @param  \Illuminate\Support\Collection|array  $projects
     * @param  \Illuminate\Support\Collection|array  $riders
     * @param  list<array<string, mixed>>  $insightCards
     * @param  array<string, mixed>  $topBarData
     * @return list<array{key:string,label:string,value:string}>
     */
    protected function buildActivityFilterChips(Request $request, $projects, $riders, array $insightCards = [], array $topBarData = []): array
    {
        $chips = [];
        $projects = collect($projects);
        $riders = collect($riders);

        if ($request->filled('rider_top_option_id')) {
            $optionId = (int) $request->input('rider_top_option_id');
            $optionTitle = (string) $optionId;
            foreach (($topBarData['topBarSliderCategories'] ?? collect()) as $category) {
                foreach (($category->options ?? []) as $option) {
                    if ((int) $option->id === $optionId) {
                        $optionTitle = (string) $option->name;
                        break 2;
                    }
                }
            }
            $chips[] = ['key' => 'rider_top_option_id', 'label' => 'Status', 'value' => $optionTitle];
        }

        if ($request->filled('insight_card')) {
            $key = (string) $request->input('insight_card');
            $title = collect($insightCards)->firstWhere('key', $key)['title'] ?? $key;
            $chips[] = ['key' => 'insight_card', 'label' => 'Insight', 'value' => (string) $title];
        }

        if ($request->filled('customer_id')) {
            $project = $projects->firstWhere('id', (int) $request->customer_id)
                ?: $projects->firstWhere('id', (string) $request->customer_id);
            $chips[] = [
                'key' => 'customer_id',
                'label' => 'Project',
                'value' => (string) ($project->name ?? $request->customer_id),
            ];
        }

        if ($request->filled('rider_id')) {
            $rider = $riders->firstWhere('id', (int) $request->rider_id)
                ?: $riders->firstWhere('id', (string) $request->rider_id);
            $chips[] = [
                'key' => 'rider_id',
                'label' => 'Rider',
                'value' => (string) ($rider->name ?? $request->rider_id),
            ];
        }

        if ($request->filled('id')) {
            $chips[] = ['key' => 'id', 'label' => 'Rider ID', 'value' => (string) $request->id];
        }

        if ($request->filled('from_date_range')) {
            $chips[] = ['key' => 'from_date_range', 'label' => 'Date', 'value' => (string) $request->from_date_range];
        }

        if ($request->filled('from_date')) {
            $chips[] = ['key' => 'from_date', 'label' => 'From', 'value' => (string) $request->from_date];
        }

        if ($request->filled('to_date')) {
            $chips[] = ['key' => 'to_date', 'label' => 'To', 'value' => (string) $request->to_date];
        }

        if ($request->filled('billing_month')) {
            $chips[] = ['key' => 'billing_month', 'label' => 'Month', 'value' => (string) $request->billing_month];
        }

        if ($request->filled('valid_day')) {
            $map = ['Yes' => 'Valid', 'No' => 'Invalid', 'Off' => 'Off'];
            $chips[] = [
                'key' => 'valid_day',
                'label' => 'Valid Day',
                'value' => $map[(string) $request->valid_day] ?? (string) $request->valid_day,
            ];
        }

        if ($request->filled('fleet_supervisor')) {
            $chips[] = ['key' => 'fleet_supervisor', 'label' => 'Supervisor', 'value' => (string) $request->fleet_supervisor];
        }

        if ($request->filled('bike_assignment_status')) {
            $chips[] = ['key' => 'bike_assignment_status', 'label' => 'Status', 'value' => (string) $request->bike_assignment_status];
        }

        if ($request->filled('rider_status')) {
            $chips[] = ['key' => 'rider_status', 'label' => 'Rider Status', 'value' => ucfirst((string) $request->rider_status)];
        }

        if ($request->filled('payout_type')) {
            $chips[] = ['key' => 'payout_type', 'label' => 'Payout', 'value' => (string) $request->payout_type];
        }

        if ($request->filled('quick_search')) {
            $chips[] = ['key' => 'quick_search', 'label' => 'Search', 'value' => (string) $request->quick_search];
        }

        return $chips;
    }

    /**
     * Show the form for creating a new RiderActivities.
     */
    public function create()
    {
        return view('rider_activities.create');
    }

    /**
     * Store a newly created RiderActivities in storage.
     */
    public function store(CreateRiderActivitiesRequest $request)
    {
        $input = $request->all();
        $input['customer_id'] = $this->customerIdForActivityInput($input);

        $this->riderActivitiesRepository->create($input);

        flash('Rider Activities saved successfully.')->success();

        return redirect(route('riderActivities.index'));
    }

    /**
     * Display the specified RiderActivities.
     */
    public function show($company_slug, $id)
    {
        $riderActivities = $this->riderActivitiesRepository->find($id);

        if (empty($riderActivities)) {
            flash('Rider Activities not found.')->error();

            return redirect(route('riderActivities.index'));
        }

        return view('rider_activities.show')->with('riderActivities', $riderActivities);
    }

    /**
     * Show the form for editing the specified RiderActivities.
     */
    public function edit($company_slug, $id)
    {
        $riderActivities = $this->riderActivitiesRepository->find($id);

        if (empty($riderActivities)) {
            flash('Rider Activities not found.')->error();

            return redirect(route('riderActivities.index'));
        }

        return view('rider_activities.edit')->with('riderActivities', $riderActivities);
    }

    /**
     * Update the specified RiderActivities in storage.
     */
    public function update($company_slug, $id, UpdateRiderActivitiesRequest $request)
    {
        $riderActivities = $this->riderActivitiesRepository->find($id);

        if (empty($riderActivities)) {
            flash('Rider Activities not found.')->error();

            return redirect(route('riderActivities.index'));
        }

        $input = $request->all();
        if (empty($input['customer_id']) && ! empty($riderActivities->customer_id)) {
            $input['customer_id'] = $riderActivities->customer_id;
        } else {
            $input['customer_id'] = $this->customerIdForActivityInput($input, $riderActivities);
        }
        $this->riderActivitiesRepository->update($input, $id);

        flash('Rider Activities updated successfully.')->success();

        return redirect(route('riderActivities.index'));
    }

    /**
     * Remove the specified RiderActivities from storage.
     *
     * @throws \Exception
     */
    public function destroy($company_slug, $id)
    {
        $riderActivities = $this->riderActivitiesRepository->find($id);

        if (empty($riderActivities)) {
            flash('Rider Activities not found.')->error();

            return redirect(route('riderActivities.index'));
        }

        $this->riderActivitiesRepository->delete($id);

        flash('Rider Activities deleted successfully.')->success();

        return redirect(route('riderActivities.index'));
    }

    /**
     * Handle Noon rider activities import.
     */
    public function import(Request $request, RiderActivityImportMappingService $importMappingService)
    {
        $customers = Customers::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $configuredCustomerIds = $importMappingService->getConfiguredCustomerIds(RiderActivityImportMappingService::TYPE_RIDER);

        if ($request->isMethod('post')) {
            return $this->processActivityImport(
                $request,
                $importMappingService,
                RiderActivityImportMappingService::TYPE_RIDER,
                'riderActivities.index'
            );
        }

        $summary = session('activities_import_summary');
        $defaultCustomerId = RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID;
        $importSettingsUrl = null;
        $companySlug = $request->route('company_slug') ?? session('company_slug');
        if ($companySlug) {
            $importSettingsUrl = route('settings-panel.rider-activity-import-settings.index', [
                'company_slug' => $companySlug,
                'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
            ]);
        }

        $fieldLabels = RiderActivityImportMappingService::fieldLabels();
        $previewConfigs = $importMappingService->previewConfigsForType(RiderActivityImportMappingService::TYPE_RIDER);
        $previewUrl = route('rider.activities_import_preview');

        return view('rider_activities.import', compact(
            'summary',
            'customers',
            'configuredCustomerIds',
            'defaultCustomerId',
            'importSettingsUrl',
            'fieldLabels',
            'previewConfigs',
            'previewUrl'
        ));
    }


    /**
     * Display last Rider Activities import errors.
     */
    public function importErrors(Request $request)
    {
        $summary = session('activities_import_summary', []);
        $errors = $summary['errors'] ?? [];
        $missingRecords = $summary['missing_records'] ?? [];

        // Apply date filters if provided
        if ($request->filled('from_date')) {
            $fromDate = $request->from_date;
            $missingRecords = array_filter($missingRecords, function ($record) use ($fromDate) {
                $recordDate = $record['date'] ?? null;
                if (!$recordDate || $recordDate == 'N/A') {
                    return false;
                }
                return strtotime($recordDate) >= strtotime($fromDate);
            });
        }

        if ($request->filled('to_date')) {
            $toDate = $request->to_date;
            $missingRecords = array_filter($missingRecords, function ($record) use ($toDate) {
                $recordDate = $record['date'] ?? null;
                if (!$recordDate || $recordDate == 'N/A') {
                    return false;
                }
                return strtotime($recordDate) <= strtotime($toDate);
            });
        }

        // Handle from_date_range shortcuts
        if ($request->filled('from_date_range')) {
            $fromDateRange = $request->from_date_range;
            $fromDate = null;

            if ($fromDateRange === 'Today') {
                $fromDate = Carbon::today()->toDateString();
            } else if ($fromDateRange === 'Yesterday') {
                $fromDate = Carbon::yesterday()->toDateString();
            } else if ($fromDateRange === 'Last 7 Days') {
                $fromDate = Carbon::today()->subDays(7)->toDateString();
            } else if ($fromDateRange === 'Last 30 Days') {
                $fromDate = Carbon::today()->subDays(30)->toDateString();
            } else if ($fromDateRange === 'Last 90 Days') {
                $fromDate = Carbon::today()->subDays(90)->toDateString();
            }

            if ($fromDate) {
                $missingRecords = array_filter($missingRecords, function ($record) use ($fromDate) {
                    $recordDate = $record['date'] ?? null;
                    if (!$recordDate || $recordDate == 'N/A') {
                        return false;
                    }
                    return strtotime($recordDate) >= strtotime($fromDate);
                });
            }
        }

        // Re-index arrays after filtering
        $missingRecords = array_values($missingRecords);

        return view('rider_activities.import_errors', [
            'summary' => $summary,
            'errors' => $errors,
            'missingRecords' => $missingRecords,
            'importType' => 'Rider Activities',
            'importRoute' => route('rider.activities_import'),
        ]);
    }

    /**
     * Display last Live Activities import errors.
     */
    public function liveimportErrors(Request $request)
    {
        $summary = session('activities_import_summary', []);
        $errors = $summary['errors'] ?? [];
        $missingRecords = $summary['missing_records'] ?? [];

        // Apply date filters if provided
        if ($request->filled('from_date')) {
            $fromDate = $request->from_date;
            $missingRecords = array_filter($missingRecords, function ($record) use ($fromDate) {
                $recordDate = $record['date'] ?? null;
                if (!$recordDate || $recordDate == 'N/A') {
                    return false;
                }
                return strtotime($recordDate) >= strtotime($fromDate);
            });
        }

        if ($request->filled('to_date')) {
            $toDate = $request->to_date;
            $missingRecords = array_filter($missingRecords, function ($record) use ($toDate) {
                $recordDate = $record['date'] ?? null;
                if (!$recordDate || $recordDate == 'N/A') {
                    return false;
                }
                return strtotime($recordDate) <= strtotime($toDate);
            });
        }

        // Handle from_date_range shortcuts
        if ($request->filled('from_date_range')) {
            $fromDateRange = $request->from_date_range;
            $fromDate = null;

            if ($fromDateRange === 'Today') {
                $fromDate = Carbon::today()->toDateString();
            } else if ($fromDateRange === 'Yesterday') {
                $fromDate = Carbon::yesterday()->toDateString();
            } else if ($fromDateRange === 'Last 7 Days') {
                $fromDate = Carbon::today()->subDays(7)->toDateString();
            } else if ($fromDateRange === 'Last 30 Days') {
                $fromDate = Carbon::today()->subDays(30)->toDateString();
            } else if ($fromDateRange === 'Last 90 Days') {
                $fromDate = Carbon::today()->subDays(90)->toDateString();
            }

            if ($fromDate) {
                $missingRecords = array_filter($missingRecords, function ($record) use ($fromDate) {
                    $recordDate = $record['date'] ?? null;
                    if (!$recordDate || $recordDate == 'N/A') {
                        return false;
                    }
                    return strtotime($recordDate) >= strtotime($fromDate);
                });
            }
        }

        // Re-index arrays after filtering
        $missingRecords = array_values($missingRecords);

        return view('rider_live_activities.import_errors', [
            'summary' => $summary,
            'errors' => $errors,
            'missingRecords' => $missingRecords,
            'importType' => 'Live Activities',
            'importRoute' => route('rider.live_activities_import'),
        ]);
    }
    public function liveactivities(Request $request)
    {
        // Default: only Active bike assignment + employment-Active riders.
        if (! $request->exists('bike_assignment_status')) {
            $request->merge(['bike_assignment_status' => 'Active']);
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());

        $query = liveactivities::query()
            ->with(['rider' => function ($q) {
                $q->with('customer');
            }, 'project'])
            ->orderByDesc('date')
            ->orderByDesc('id');
        // Match insight cards: hide employment Inactive / other non-Active statuses.
        $query->whereHas('rider', function ($q) {
            Riders::applyCurrentStatusFilter($q, 'Active');
        });
        if ($request->filled('id')) {
            $rider = Riders::where('rider_id', trim((string) $request->id))->first();
            if ($rider) {
                $query->where('rider_id', $rider->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('rider_id')) {
            $rider = Riders::where('id', trim($request->rider_id))->first();
            if ($rider) {
                $query->where('rider_id', $rider->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('from_date_range')) {
            if ($request->from_date_range === 'Today') {
                $query->whereDate('date', '>=', Carbon::today());
            } else if ($request->from_date_range === 'Yesterday') {
                $query->whereDate('date', '>=', Carbon::yesterday());
            } else if ($request->from_date_range === 'Last 7 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(7));
            } else if ($request->from_date_range === 'Last 30 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(30));
            } else if ($request->from_date_range === 'Last 90 Days') {
                $query->whereDate('date', '>=', Carbon::today()->subDays(90));
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->filled('billing_month')) {
            try {
                $month = $request->billing_month;
                $year = date('Y', strtotime($month . '-01'));
                $monthNum = date('m', strtotime($month . '-01'));
                $query->whereYear('date', $year)->whereMonth('date', $monthNum);
            } catch (\Throwable $th) {
                Log::warning('Invalid billing_month supplied for rider live activities filter', [
                    'value' => $request->billing_month,
                    'error' => $th->getMessage(),
                ]);
            }
        }

        if ($request->filled('valid_day')) {
            $this->applyValidDayFilter($query, (string) $request->valid_day);
        }

        if ($request->filled('fleet_supervisor')) {
            $query->whereHas('rider', function ($q) use ($request) {
                $q->where('fleet_supervisor', $request->fleet_supervisor);
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->customer_id);
        }

        if ($request->filled('payout_type')) {
            $query->where('payout_type', $request->payout_type);
        }

        if ($request->filled('bike_assignment_status')) {
            $query->whereHas('rider', function ($q) use ($request) {
                if ($request->bike_assignment_status === 'Active') {
                    $q->whereHas('bikes', function ($q) {
                        $q->where('warehouse', 'Active');
                    });
                } elseif ($request->bike_assignment_status === 'Inactive') {
                    $q->whereDoesntHave('bikes', function ($q) {
                        $q->where('warehouse', 'Active');
                    });
                }
            });
        }

        if ($request->filled('quick_search')) {
            $term = '%' . trim((string) $request->quick_search) . '%';
            $query->whereHas('rider', function ($rq) use ($term) {
                $rq->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('rider_id', 'like', $term)
                        ->orWhere('fleet_supervisor', 'like', $term);
                });
            });
        }

        $this->applyModuleTopBarFilters($query, $request, 'activities');
        $this->applyRiderSettingsTopBarFilter($query, $request);

        $insightService = app(RiderActivityInsightCardsService::class);
        $insightService->applyInsightFilter($query, $request);

        // Get all data for totals calculation (before pagination)
        $allData = (clone $query)->get();

        // Calculate totals from all filtered data
        $totals = [
            'total_orders' => $allData->sum('delivered_orders'),
            'total_rejected' => $allData->sum('rejected_orders'),
            'total_hours' => $allData->sum('login_hr'),
            'avg_ontime' => $allData->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage') ?? 0,
        ];

        $data = $this->applyPagination($query, $paginationParams);

        if (method_exists($data, 'appends')) {
            $data->appends($request->query());
        }

        Riders::hydrateEmploymentStatusDays(
            collect(method_exists($data, 'items') ? $data->items() : $data)->map->rider
        );

        $riders = Riders::select('id', 'name', 'rider_id', 'fleet_supervisor', 'image_name')
            ->orderBy('name')
            ->get();

        $fleetSupervisors = Riders::query()
            ->whereNotNull('fleet_supervisor')
            ->where('fleet_supervisor', '!=', '')
            ->distinct()
            ->orderBy('fleet_supervisor')
            ->pluck('fleet_supervisor');

        $payoutTypes = liveactivities::query()
            ->whereNotNull('payout_type')
            ->where('payout_type', '!=', '')
            ->distinct()
            ->orderBy('payout_type')
            ->pluck('payout_type');

        $customerIds = liveactivities::query()
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id')
            ->merge(
                Riders::query()
                    ->whereNotNull('customer_id')
                    ->where('customer_id', '!=', '')
                    ->distinct()
                    ->pluck('customer_id')
            )
            ->unique()
            ->values();

        $projects = Customers::query()
            ->whereIn('id', $customerIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $demoMode = 'live';
        $insightCards = collect($insightService->liveCards($request))
            ->reject(fn ($card) => ! empty($card['hidden_in_demo']))
            ->values()
            ->all();
        $projectTicker = $insightService->projectTicker($request, 'live');
        $alertsCount = app(\App\Services\RiderActivities\RiderActivityWhatsAppAlertService::class)
            ->lateForDutyCount($request);
        $topBarData = $this->ridersTopBarViewData($request);
        $filterChips = $this->buildActivityFilterChips($request, $projects, $riders, $insightCards, $topBarData);

        $rosterService = app(\App\Services\Attendance\RiderRosterService::class);
        $manualService = app(LiveManualUpdateService::class);
        $pageItems = collect(method_exists($data, 'items') ? $data->items() : $data);
        $riderProjectMap = [];
        foreach ($pageItems as $row) {
            $rider = $row->rider ?? null;
            if (! $rider || ! $rider->id) {
                continue;
            }
            $riderProjectMap[(int) $rider->id] = $rider->customer_id ? (int) $rider->customer_id : null;
        }
        $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        $rosterDutyByRider = $rosterService->todayDutyByRider($riderProjectMap, null, $companyId);
        $dubaiNow = $this->companyOpsNow($companyId);
        $rosterShiftsByRider = $manualService->rosterShiftsForRiders(
            array_keys($riderProjectMap),
            $riderProjectMap,
            null,
            $companyId
        );
        $canEditManual = auth()->user()?->can('riders_live_activities_create') ?? false;
        $liveImportPageUrl = route('rider.live_activities_import_page');
        $liveManualService = $manualService;

        if ($request->ajax()) {
            $tableData = view('rider_live_activities.table', [
                'data' => $data,
                'totals' => $totals,
                'rosterDutyByRider' => $rosterDutyByRider,
                'rosterShiftsByRider' => $rosterShiftsByRider,
                'liveManualService' => $liveManualService,
                'canEditManual' => $canEditManual,
                'dubaiNow' => $dubaiNow,
            ])->render();
            $paginationLinks = method_exists($data, 'links')
                ? $data->links('components.global-pagination')->render()
                : '';
            $insightBannerHtml = view('rider_activities.partials.insight_cards', [
                'insightCards' => $insightCards,
                'demoMode' => $demoMode,
                'projects' => $projects,
            ])->render();
            $filterChipsHtml = view('rider_activities.partials.filter_chips', [
                'filterChips' => $filterChips,
            ])->render();

            return response()->json([
                'tableData' => $tableData,
                'paginationLinks' => $paginationLinks,
                'totals' => $totals,
                'insightCards' => $insightCards,
                'insightBannerHtml' => $insightBannerHtml,
                'filterChipsHtml' => $filterChipsHtml,
                'alertsCount' => $alertsCount,
            ]);
        }

        $importSummary = session('activities_import_summary');

        return view('rider_live_activities.index', array_merge(compact(
            'data',
            'riders',
            'fleetSupervisors',
            'payoutTypes',
            'totals',
            'importSummary',
            'projects',
            'demoMode',
            'insightCards',
            'projectTicker',
            'alertsCount',
            'filterChips',
            'rosterDutyByRider',
            'rosterShiftsByRider',
            'liveManualService',
            'canEditManual',
            'dubaiNow',
            'liveImportPageUrl'
        ), $topBarData));
    }

    /**
     * Resolve Live Activities manual-update rider from route {rider} (db id or person code).
     * Always read route('rider') — do not trust positional args (company_slug comes first).
     */
    private function resolveLiveManualRider(Request $request): ?Riders
    {
        $raw = trim((string) $request->route('rider'));
        if ($raw === '' || $raw === '__RIDER__') {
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

    /**
     * GET rider + today Live Activities row + Roster shifts (read-only).
     */
    public function liveManualToday(Request $request, string $company_slug, LiveManualUpdateService $manual, $rider)
    {
        $riderModel = $this->resolveLiveManualRider($request);
        if (! $riderModel) {
            return response()->json(['message' => 'Rider not found.'], 404);
        }

        // Skip insight banner rebuild on open — that work is only needed after save/reset.
        return response()->json($this->liveManualPayload($riderModel, $manual, $request, false));
    }

    /**
     * Save manual Live Activities update. Never writes to roster.
     */
    public function saveLiveManual(Request $request, string $company_slug, LiveManualUpdateService $manual, $rider)
    {
        $riderModel = $this->resolveLiveManualRider($request);
        if (! $riderModel) {
            return response()->json(['message' => 'Rider not found.'], 404);
        }

        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'live_status' => 'nullable|in:online,offline',
            'online_minutes' => 'nullable|integer|min:0|max:1440',
            'online_time' => 'nullable|string|max:16',
            'went_offline_at' => 'nullable|string|max:8',
            'orders_manual' => 'nullable|integer|min:0',
            'shifts' => 'nullable|array|max:4',
            'shifts.*.start' => 'required_with:shifts|string',
            'shifts.*.end' => 'required_with:shifts|string',
            'shifts.*.zone' => 'nullable|string|max:191',
            'shifts.*.attendance' => 'nullable|in:auto,yes,part,no',
            'status_manual' => 'nullable|string|max:32',
            'area' => 'nullable|string|max:191',
            'alerts' => 'nullable|array',
            'alerts.*' => 'string|max:255',
            'note' => 'nullable|string|max:2000',
        ]);

        if (! array_key_exists('online_minutes', $validated) || $validated['online_minutes'] === null) {
            $parsed = $manual->parseOnlineInput($validated['online_time'] ?? null);
            if ($parsed !== null) {
                $validated['online_minutes'] = $parsed;
            }
        }

        try {
            $manual->save($riderModel, $validated['date'], $validated, auth()->id());
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'message' => collect($ve->errors())->flatten()->first() ?: 'Validation failed.',
                'errors' => $ve->errors(),
            ], 422);
        }

        return response()->json($this->liveManualPayload($riderModel, $manual, $request));
    }

    /**
     * Clear manual columns; keep imported + roster. Never writes to roster.
     */
    public function resetLiveManual(Request $request, string $company_slug, LiveManualUpdateService $manual, $rider)
    {
        $riderModel = $this->resolveLiveManualRider($request);
        if (! $riderModel) {
            return response()->json(['message' => 'Rider not found.'], 404);
        }

        $date = (string) $request->input('date', AppTimezone::nowForRiderDuty($riderModel)->toDateString());
        $manual->reset($riderModel, $date);

        return response()->json($this->liveManualPayload($riderModel, $manual, $request));
    }

    /**
     * @return array<string, mixed>
     */
    private function liveManualPayload(Riders $rider, LiveManualUpdateService $manual, Request $request, bool $includeCounts = true): array
    {
        $tz = AppTimezone::forRiderDuty($rider);
        $dubaiNow = AppTimezone::now($tz);
        $today = $dubaiNow->toDateString();
        $rosterService = app(\App\Services\Attendance\RiderRosterService::class);
        $projectMap = [(int) $rider->id => $rider->customer_id ? (int) $rider->customer_id : null];
        $dutyMeta = $rosterService->todayDutyByRider($projectMap, null, (int) ($rider->company_id ?? 0) ?: null)[(int) $rider->id]
            ?? ['value' => null, 'has_roster' => false, 'label' => '—'];
        $rosterShifts = $manual->rosterShiftsForRiders([(int) $rider->id], $projectMap, $dubaiNow->copy()->startOfDay())[(int) $rider->id] ?? [];

        $liveRowQuery = liveactivities::query()
            ->where('rider_id', (int) $rider->id)
            ->whereDate('date', $today);
        $liveProjectId = RiderActivityProject::forRider($rider);
        if ($liveProjectId) {
            $liveRowQuery->where(function ($q) use ($liveProjectId) {
                $q->where('customer_id', $liveProjectId)->orWhereNull('customer_id');
            });
        }
        $liveRow = $liveRowQuery->orderByDesc('id')->first();

        $resolved = $manual->resolve($liveRow, $dutyMeta, $rosterShifts, $dubaiNow, true, $tz);

        $payload = [
            'rider_id' => (int) $rider->id,
            'name' => $rider->name,
            'date' => $today,
            'resolved' => $resolved,
            'duty_html' => $manual->dutyHtml($resolved),
            'card_html' => $manual->cardHtml($resolved),
            'counts' => null,
        ];

        if (! $includeCounts) {
            return $payload;
        }

        $insightService = app(RiderActivityInsightCardsService::class);
        // Bust request cache so counts refresh after save.
        $request->attributes->remove('rider_live_insight_cards');
        $insightCards = $insightService->liveCards($request);
        $present = 0;
        $absent = 0;
        foreach ($insightCards as $card) {
            if (($card['key'] ?? null) === RiderActivityInsightCardsService::KEY_PRESENT) {
                $present = (int) ($card['count'] ?? 0);
            }
            if (($card['key'] ?? null) === RiderActivityInsightCardsService::KEY_LIVE_ABSENT) {
                $absent = (int) ($card['count'] ?? 0);
            }
        }

        $payload['counts'] = [
            'present' => $present,
            'absent' => $absent,
            'insightBannerHtml' => view('rider_activities.partials.insight_cards', [
                'insightCards' => $insightCards,
                'demoMode' => 'live',
                'projects' => collect(),
            ])->render(),
        ];

        return $payload;
    }

    /**
     * Save a today-only shift change for Live Activities. Never writes to roster.
     */
    public function saveLiveShiftChange(Request $request, LiveAttendanceResolver $resolver)
    {
        $validated = $request->validate([
            'rider_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'roster_time' => 'nullable|string|max:32',
            'status' => 'nullable|string|in:late,off,absent,accident,suspended,changed',
            'new_time' => 'nullable|string|max:32',
            'note' => 'nullable|string|max:2000',
        ]);

        $rider = Riders::query()->find((int) $validated['rider_id']);
        if (! $rider) {
            return response()->json(['message' => 'Rider not found.'], 404);
        }

        $today = AppTimezone::nowForRiderDuty($rider)->toDateString();
        if ($validated['date'] !== $today) {
            return response()->json(['message' => 'Shift changes are only allowed for today.'], 422);
        }

        $status = $validated['status'] ?: RiderShiftChange::STATUS_CHANGED;
        $isBlock = in_array($status, RiderShiftChange::BLOCK_STATUSES, true);
        $newTime = $isBlock ? null : ($validated['new_time'] ?? null);
        if (! $isBlock && $newTime) {
            $newTime = $resolver->normalizeDisplayTime($newTime);
        }

        $change = RiderShiftChange::query()->updateOrCreate(
            [
                'rider_id' => (int) $rider->id,
                'date' => $today,
            ],
            [
                'roster_time' => $validated['roster_time'] ?? null,
                'new_time' => $newTime,
                'status' => $status,
                'note' => $validated['note'] ?? null,
                'created_by' => auth()->id(),
            ]
        );

        return response()->json($this->liveShiftChangePayload($rider, $change, $resolver, $request));
    }

    /**
     * Reset today's shift change back to roster (delete override row). Never writes to roster.
     */
    public function resetLiveShiftChange(Request $request, LiveAttendanceResolver $resolver, int $rider, string $date)
    {
        $riderModel = Riders::query()->find($rider);
        if (! $riderModel) {
            return response()->json(['message' => 'Rider not found.'], 404);
        }

        $today = AppTimezone::nowForRiderDuty($riderModel)->toDateString();
        if ($date !== $today) {
            return response()->json(['message' => 'Shift changes are only allowed for today.'], 422);
        }

        RiderShiftChange::query()
            ->where('rider_id', (int) $riderModel->id)
            ->whereDate('date', $today)
            ->delete();

        return response()->json($this->liveShiftChangePayload($riderModel, null, $resolver, $request));
    }

    /**
     * @return array<string, mixed>
     */
    private function liveShiftChangePayload(
        Riders $rider,
        ?RiderShiftChange $change,
        LiveAttendanceResolver $resolver,
        Request $request
    ): array {
        $tz = AppTimezone::forRiderDuty($rider);
        $dubaiNow = AppTimezone::now($tz);
        $today = $dubaiNow->toDateString();
        $rosterService = app(\App\Services\Attendance\RiderRosterService::class);
        $dutyMap = $rosterService->todayDutyByRider([
            (int) $rider->id => $rider->customer_id ? (int) $rider->customer_id : null,
        ], null, (int) ($rider->company_id ?? 0) ?: null);
        $dutyMeta = $dutyMap[(int) $rider->id] ?? ['value' => null, 'has_roster' => false, 'label' => '—'];

        $liveRowQuery = liveactivities::query()
            ->where('rider_id', (int) $rider->id)
            ->whereDate('date', $today);
        $liveProjectId = RiderActivityProject::forRider($rider);
        if ($liveProjectId) {
            $liveRowQuery->where(function ($q) use ($liveProjectId) {
                $q->where('customer_id', $liveProjectId)->orWhereNull('customer_id');
            });
        }
        $liveRow = $liveRowQuery->orderByDesc('id')->first();

        $resolved = $resolver->resolve($liveRow, $dutyMeta, $change, $dubaiNow, true, $tz);

        $insightService = app(RiderActivityInsightCardsService::class);
        $insightCards = $insightService->liveCards($request);
        $present = 0;
        $absent = 0;
        foreach ($insightCards as $card) {
            if (($card['key'] ?? null) === RiderActivityInsightCardsService::KEY_PRESENT) {
                $present = (int) ($card['count'] ?? 0);
            }
            if (($card['key'] ?? null) === RiderActivityInsightCardsService::KEY_LIVE_ABSENT) {
                $absent = (int) ($card['count'] ?? 0);
            }
        }

        $insightBannerHtml = view('rider_activities.partials.insight_cards', [
            'insightCards' => $insightCards,
            'demoMode' => 'live',
            'projects' => collect(),
        ])->render();

        return [
            'duty_html' => $resolver->dutyHtml($resolved),
            'badge_html' => $resolver->badgeHtml($resolved),
            'row' => [
                'has_change' => $change ? '1' : '0',
                'shift_status' => $change?->status ?? '',
                'shift_note' => $change?->note ?? '',
                'shift_time' => $change?->new_time ?? '',
                'roster_label' => $resolved['roster_label'],
                'login' => $resolved['login_display'],
            ],
            'counts' => [
                'present' => $present,
                'absent' => $absent,
                'insightBannerHtml' => $insightBannerHtml,
            ],
            'present' => $present,
            'absent' => $absent,
        ];
    }

    public function liveimportactivities(Request $request, RiderActivityImportMappingService $importMappingService)
    {
        $customers = Customers::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $configuredCustomerIds = $importMappingService->getConfiguredCustomerIds(RiderActivityImportMappingService::TYPE_LIVE);

        if ($request->isMethod('post')) {
            return $this->processActivityImport(
                $request,
                $importMappingService,
                RiderActivityImportMappingService::TYPE_LIVE,
                'rider.liveactivities'
            );
        }

        $summary = session('activities_import_summary');
        $defaultCustomerId = RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID;
        $importSettingsUrl = null;
        $companySlug = $request->route('company_slug') ?? session('company_slug');
        if ($companySlug) {
            $importSettingsUrl = route('settings-panel.rider-activity-import-settings.index', [
                'company_slug' => $companySlug,
                'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
            ]);
        }

        $fieldLabels = RiderActivityImportMappingService::fieldLabels();
        $previewConfigs = $importMappingService->previewConfigsForType(RiderActivityImportMappingService::TYPE_LIVE);
        $previewUrl = route('rider.activities_import_preview');

        return view('rider_live_activities.import', compact(
            'summary',
            'customers',
            'configuredCustomerIds',
            'defaultCustomerId',
            'importSettingsUrl',
            'fieldLabels',
            'previewConfigs',
            'previewUrl'
        ));
    }

    /**
     * Unified import page (Rider Activities / Live Activities). Roster redirects.
     */
    public function importPage(Request $request, RiderActivityImportMappingService $importMappingService)
    {
        $module = strtolower(trim((string) $request->input(
            'module',
            $request->query('module', RiderActivityImportMappingService::TYPE_RIDER)
        )));
        if ($module === 'roster') {
            return redirect()->route('attendance.roster_import.page', array_filter([
                'company_slug' => $request->route('company_slug'),
                'project_id' => $request->input('customer_id', $request->query('customer_id', $request->query('project_id'))),
                'module' => 'roster',
            ]));
        }

        $importType = $module === RiderActivityImportMappingService::TYPE_LIVE
            ? RiderActivityImportMappingService::TYPE_LIVE
            : RiderActivityImportMappingService::TYPE_RIDER;
        $module = $importType;

        $customers = Customers::query()->orderBy('name')->get(['id', 'name']);
        $configuredCustomerIds = $importMappingService->getConfiguredCustomerIds($importType);

        if ($request->isMethod('post')) {
            return $this->processActivityImport(
                $request,
                $importMappingService,
                $importType,
                'rider.activities_import_page'
            );
        }

        $summary = session('activities_import_summary');
        $defaultCustomerId = (int) $request->query(
            'customer_id',
            $request->query('project_id', RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID)
        );
        if ($defaultCustomerId <= 0) {
            $defaultCustomerId = RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID;
        }
        $importSettingsUrl = null;
        $companySlug = $request->route('company_slug') ?? session('company_slug');
        // Mappings shortcut is admin/settings-only (gn_settings).
        if ($companySlug && auth()->user()?->can('gn_settings')) {
            $importSettingsUrl = route('settings-panel.rider-activity-import-settings.index', [
                'company_slug' => $companySlug,
                'import_type' => $importType,
            ]);
        }

        $fieldLabels = RiderActivityImportMappingService::fieldLabels();
        $previewConfigs = $importMappingService->previewConfigsForType($importType);
        $previewUrl = route('rider.activities_import_preview');
        $moduleOptions = [
            RiderActivityImportMappingService::TYPE_RIDER => 'Rider Activities',
            RiderActivityImportMappingService::TYPE_LIVE => 'Live Activities',
            'roster' => 'Roster',
        ];
        // Opened from Roster (project/customer in query) → back returns to Roster.
        // Otherwise fall back to the matching activities list.
        $fromRoster = $request->filled('customer_id')
            || $request->filled('project_id')
            || $request->boolean('from_roster');
        $moduleUrls = [
            RiderActivityImportMappingService::TYPE_RIDER => route('rider.activities_import_page', array_filter([
                'module' => 'rider',
                'customer_id' => $defaultCustomerId > 0 ? $defaultCustomerId : null,
                'from_roster' => $fromRoster ? 1 : null,
            ])),
            RiderActivityImportMappingService::TYPE_LIVE => route('rider.activities_import_page', array_filter([
                'module' => 'live',
                'customer_id' => $defaultCustomerId > 0 ? $defaultCustomerId : null,
                'from_roster' => $fromRoster ? 1 : null,
            ])),
            'roster' => route('attendance.roster_import.page', array_filter([
                'company_slug' => $companySlug,
                'project_id' => $defaultCustomerId > 0 ? $defaultCustomerId : null,
                'module' => 'roster',
            ])),
        ];
        $pageTitle = $importType === RiderActivityImportMappingService::TYPE_LIVE
            ? 'Import Live Activities'
            : 'Import Rider Activities';
        $pageSub = $importType === RiderActivityImportMappingService::TYPE_LIVE
            ? 'Bulk import live activities · Excel / CSV'
            : 'Bulk import rider activities · Excel / CSV';
        $formAction = route('rider.activities_import_page', array_filter([
            'module' => $module,
            'customer_id' => $defaultCustomerId > 0 ? $defaultCustomerId : null,
            'from_roster' => $fromRoster ? 1 : null,
        ]));
        if ($fromRoster) {
            $backUrl = route('attendance.roster', array_filter([
                'project_id' => $defaultCustomerId > 0 ? $defaultCustomerId : null,
            ]));
        } else {
            $backUrl = $importType === RiderActivityImportMappingService::TYPE_LIVE
                ? route('rider.liveactivities')
                : route('riderActivities.index');
        }

        return view('rider_activities.import_page', compact(
            'summary',
            'customers',
            'configuredCustomerIds',
            'defaultCustomerId',
            'importSettingsUrl',
            'fieldLabels',
            'previewConfigs',
            'previewUrl',
            'module',
            'moduleOptions',
            'moduleUrls',
            'pageTitle',
            'pageSub',
            'formAction',
            'backUrl',
            'importType',
            'fromRoster'
        ));
    }

    /**
     * Standalone page for live activities import (unified module entry).
     */
    public function liveImportPage(Request $request, RiderActivityImportMappingService $importMappingService)
    {
        return redirect()->route('rider.activities_import_page', array_filter([
            'module' => RiderActivityImportMappingService::TYPE_LIVE,
            'customer_id' => $request->query('customer_id', $request->query('project_id')),
            'from_roster' => $request->boolean('from_roster') || $request->filled('project_id') || $request->filled('customer_id')
                ? 1
                : null,
        ]));
    }

    public function previewImport(Request $request, RiderActivityImportMappingService $importMappingService)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        try {
            $preview = $importMappingService->previewUploadedFile($request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Could not read the Excel file. Please upload a valid .xlsx, .xls, or .csv file.',
            ], 422);
        }

        return response()->json($preview);
    }

    /**
     * Shared rider/live activity import runner with AJAX JSON or redirect responses.
     */
    protected function processActivityImport(
        Request $request,
        RiderActivityImportMappingService $importMappingService,
        string $importType,
        string $redirectRoute
    ) {
        $importType = RiderActivityImportMappingService::normalizeImportType($importType);
        $isLive = $importType === RiderActivityImportMappingService::TYPE_LIVE;
        $label = $isLive ? 'Live activities' : 'Rider activities';
        $settingsHint = $isLive
            ? 'Import is not configured for the selected project. Configure column mappings in Live Activity Import Settings first.'
            : 'Import is not configured for the selected project. Configure column mappings in Rider Activity Import Settings first.';

        try {
            // Prefer extensions over mimes: Windows/XAMPP often reports .xlsx as
            // application/zip or octet-stream, which fails Laravel's mimes rule.
            $request->validate([
                'file' => 'required|file|extensions:csv,xlsx,xls,xlsm|max:51200',
                'customer_id' => 'required|integer|exists:customers,id',
            ], [
                'file.required' => 'Please select a file to upload.',
                'file.extensions' => 'The file must be a CSV or Excel document.',
                'file.mimes' => 'The file must be a CSV or Excel document.',
                'customer_id.required' => 'Please select a project for this import.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            if ($this->wantsActivityImportAjax($request)) {
                $messages = collect($ve->errors())->flatten()->filter()->values()->all();

                return response()->json([
                    'success' => false,
                    'message' => ! empty($messages) ? implode(' | ', $messages) : 'Validation failed.',
                    'errors' => $ve->errors(),
                ], 422);
            }
            throw $ve;
        }

        $customerId = (int) $request->input('customer_id');

        if (! $importMappingService->isImportReady($customerId, $importType)) {
            if ($this->wantsActivityImportAjax($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $settingsHint,
                ], 422);
            }
            session()->flash('error', $settingsHint);

            return redirect()->route($redirectRoute);
        }

        session()->forget('activities_import_summary');

        $import = $isLive
            ? new ImportLiveActivities($customerId, $importMappingService)
            : new ImportRiderActivities($customerId, $importMappingService);

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return $this->activityImportFailureResponse(
                $request,
                $redirectRoute,
                $this->formatActivityImportValidationMessage($ve),
                session('activities_import_summary', [])
            );
        } catch (\Throwable $th) {
            $summary = session('activities_import_summary', []);
            $errors = $summary['errors'] ?? [];
            if (! empty($errors)) {
                $errorMessage = 'Import failed: ' . implode(' | ', $this->formatActivityImportErrorLines($errors));
            } else {
                $errorMessage = 'Import failed: ' . $th->getMessage();
            }

            return $this->activityImportFailureResponse($request, $redirectRoute, $errorMessage, $summary);
        }

        $summary = session('activities_import_summary', []);
        $errors = $summary['errors'] ?? [];
        $missingRecords = $summary['missing_records'] ?? [];
        $successCount = (int) ($summary['success'] ?? 0);

        if (! empty($errors)) {
            $errorMessage = 'Import failed: ' . implode(' | ', $this->buildActivityImportErrorMessages($summary));

            return $this->activityImportFailureResponse($request, $redirectRoute, $errorMessage, $summary);
        }

        if ($successCount === 0 && empty($missingRecords)) {
            $errorMessage = 'Import failed: No records were imported. Please check that your file contains valid data.';

            return $this->activityImportFailureResponse($request, $redirectRoute, $errorMessage, $summary);
        }

        if ($isLive) {
            $updated = (int) ($summary['updated'] ?? 0);
            $added = (int) ($summary['added'] ?? 0);
            $removed = (int) ($summary['removed'] ?? 0);
            $message = "Live Activities updated · {$updated} updated · {$added} added · {$removed} removed";
            if (! empty($missingRecords)) {
                $message .= '. ' . count($missingRecords) . ' record(s) skipped due to missing riders.';
            }
        } else {
            $message = "{$label} imported successfully. {$successCount} record(s) saved.";
            if (! empty($missingRecords)) {
                $message .= ' ' . count($missingRecords) . ' record(s) skipped (rider not found).';
            }
        }

        $redirectParams = [];
        $dateFrom = $summary['date_from'] ?? null;
        $dateTo = $summary['date_to'] ?? null;
        if (is_string($dateFrom) && $dateFrom !== '') {
            $redirectParams['from_date'] = $dateFrom;
        }
        if (is_string($dateTo) && $dateTo !== '') {
            $redirectParams['to_date'] = $dateTo;
        }

        $redirectUrl = route($redirectRoute, $redirectParams);

        if ($this->wantsActivityImportAjax($request)) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'summary' => [
                    'success' => $successCount,
                    'skipped' => (int) ($summary['skipped'] ?? 0),
                    'errors' => $errors,
                    'missing_records' => $missingRecords,
                    'customer_id' => $customerId,
                    'import_type' => $importType,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'redirect' => $redirectUrl,
            ]);
        }

        session()->flash('success', $message);

        return redirect()->to($redirectUrl);
    }

    protected function wantsActivityImportAjax(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    protected function activityImportFailureResponse(
        Request $request,
        string $redirectRoute,
        string $errorMessage,
        array $summary = []
    ) {
        if ($this->wantsActivityImportAjax($request)) {
            return response()->json([
                'success' => false,
                'message' => $errorMessage,
                'summary' => $summary,
            ], 422);
        }

        session()->flash('error', $errorMessage);

        return redirect()->route($redirectRoute);
    }

    /**
     * @return list<string>
     */
    protected function buildActivityImportErrorMessages(array $summary): array
    {
        $errors = $summary['errors'] ?? [];
        $unmatchedRiderIds = $summary['unmatched_rider_ids'] ?? [];
        if (empty($unmatchedRiderIds)) {
            foreach ($errors as $error) {
                if (($error['error_type'] ?? '') === 'Rider Not Found' && ! empty($error['rider_id'])) {
                    $unmatchedRiderIds[] = $error['rider_id'];
                }
            }
            $unmatchedRiderIds = array_values(array_unique($unmatchedRiderIds));
        }

        $errorMessages = [];
        if (! empty($unmatchedRiderIds)) {
            $listedIds = implode(', ', array_map(static fn ($id) => "'{$id}'", $unmatchedRiderIds));
            $errorMessages[] = 'The following rider_id(s) from the sheet do not exist or do not match any rider: ' . $listedIds . '.';
        }

        foreach ($errors as $error) {
            if (($error['error_type'] ?? '') === 'Rider Not Found') {
                continue;
            }
            $errorMessages[] = $this->formatActivityImportErrorLine($error);
        }

        if (empty($errorMessages)) {
            $errorMessages[] = 'Import validation failed.';
        }

        return $errorMessages;
    }

    /**
     * @return list<string>
     */
    protected function formatActivityImportErrorLines(array $errors): array
    {
        $lines = [];
        foreach ($errors as $error) {
            $lines[] = $this->formatActivityImportErrorLine($error);
        }

        return $lines;
    }

    protected function formatActivityImportErrorLine(array $error): string
    {
        $riderId = $error['rider_id'] ?? 'N/A';

        return 'Row(' . ($error['row'] ?? 'N/A') . ') - ' . ($error['error_type'] ?? 'Error') . ': '
            . ($error['message'] ?? '')
            . ($riderId !== 'N/A' ? ' (Rider ID: ' . $riderId . ')' : '');
    }

    protected function formatActivityImportValidationMessage(\Illuminate\Validation\ValidationException $ve): string
    {
        $summary = session('activities_import_summary', []);
        $unmatchedRiderIds = $summary['unmatched_rider_ids'] ?? [];
        $errors = $ve->errors();
        $fileErrors = is_array($errors['file'] ?? null) ? $errors['file'] : [];

        if (! empty($unmatchedRiderIds)) {
            $listedIds = implode(', ', array_map(static fn ($id) => "'{$id}'", $unmatchedRiderIds));
            $errorMessage = 'The following rider_id(s) from the sheet do not exist or do not match any rider: ' . $listedIds . '.';
            $otherErrors = array_values(array_filter($fileErrors, static function ($message) {
                return stripos($message, 'do not exist or do not match any rider') === false;
            }));
            if (! empty($otherErrors)) {
                $errorMessage .= ' | ' . implode(' | ', $otherErrors);
            }

            return 'Import failed: ' . $errorMessage;
        }

        if (! empty($fileErrors)) {
            return 'Import failed: ' . implode(' | ', $fileErrors);
        }

        $flat = collect($errors)->flatten()->filter()->values()->all();

        return 'Import failed: ' . (! empty($flat) ? implode(' | ', $flat) : 'Import validation failed');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function customerIdForActivityInput(array $input, $existing = null): ?int
    {
        $fromInput = RiderActivityProject::normalizeId($input['customer_id'] ?? null);
        if ($fromInput) {
            return $fromInput;
        }
        if ($existing && RiderActivityProject::normalizeId($existing->customer_id ?? null)) {
            return RiderActivityProject::normalizeId($existing->customer_id);
        }
        $riderId = (int) ($input['rider_id'] ?? ($existing->rider_id ?? 0));
        if ($riderId <= 0) {
            return null;
        }
        $rider = Riders::withTrashed()->find($riderId);

        return RiderActivityProject::forRider($rider);
    }

    private function companyOpsNow(?int $companyId = null): Carbon
    {
        $companyId = $companyId ?? ((int) (CompanyContext::id() ?? 0) ?: null);

        if (! class_exists(AppTimezone::class, false)) {
            $path = app_path('Support/AppTimezone.php');
            if (is_readable($path)) {
                require_once $path;
            }
        }

        if (class_exists(AppTimezone::class, false)) {
            return AppTimezone::nowForCompany($companyId);
        }

        // Last resort if the Support class file was not deployed yet.
        return Carbon::now('Asia/Dubai');
    }
}
