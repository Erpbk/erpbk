<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\FuelCards;
use App\Models\FuelData;
use App\Models\Riders;
use App\Models\Bikes;
use Flash;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Traits\GlobalPagination;
use App\Imports\FuelDataImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\DeleteRequestService;
use App\Services\FuelMonthlyLedgerService;
use App\Support\SoftNavigation;
use App\Helpers\Number;


class FuelDataController extends Controller
{
    use GlobalPagination;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!user_can('fuel_view')) {
            abort(403, 'Unauthorized action.');
        }
        // Use global pagination trait
        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = FuelData::query()
            ->orderBy('billing_month', 'desc')
            ->with(['card', 'rider', 'bike']);
        $query->whereHas('card');
        if ($request->filled('rider_id')) {
            $query->where('rider_id', $request->rider_id);
        }

        if ($request->filled('billing_month')) {
            // Stored as first-of-month date (Y-m-01); month input sends Y-m
            $query->whereDate('billing_month', $request->billing_month . '-01');
        }
        if ($request->filled('trans_no')) {
            $query->where('trans_no', 'like', '%' . $request->trans_no . '%');
        }
        if ($request->filled('card_no')) {
            $query->where('card_no', 'like', '%' . $request->card_no . '%');
        }
        if ($request->filled('bike_no')) {
            $query->where('bike_no', 'like', '%' . $request->bike_no . '%');
        }
        if ($request->filled('from_date')) {
            $query->whereDate('trans_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('trans_date', '<=', $request->to_date);
        }
        if ($request->filled('date')) {
            $query->whereDate('trans_date', '=', $request->date);
        }
        if ($request->filled('quick_search')) {
            $search = trim((string) $request->input('quick_search'));
            $query->where(function ($q) use ($search) {
                $q->where('trans_no', 'like', '%' . $search . '%')
                    ->orWhere('card_no', 'like', '%' . $search . '%')
                    ->orWhere('bike_no', 'like', '%' . $search . '%')
                    ->orWhereHas('rider', function ($rq) use ($search) {
                        $rq->where('rider_id', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $dailyLimitFilter = strtolower(trim((string) $request->input('card_limit_daily', '')));
        if (in_array($dailyLimitFilter, ['over_limit', 'under_limit'], true)) {
            $query->whereDailyLimitStatus($dailyLimitFilter);
        }

        // Apply pagination using the trait
        $data = $this->applyPagination($query, $paginationParams);
        if (SoftNavigation::isListFilterAjax($request)) {
            $tableData = view('fuel_data.table', [
                'data' => $data,
            ])->render();
            $paginationLinks = view('components.riders-demo-pagination', [
                'paginator' => $data,
                'entityLabel' => 'transactions',
            ])->render();
            return response()->json([
                'success' => true,
                'html' => $tableData,
                'tableData' => $tableData,
                'pagination' => $paginationLinks,
                'paginationLinks' => $paginationLinks,
                'stats' => [
                    'total' => $data->total(),
                ],
            ]);
        }

        return view('fuel_data.index', [
            'data' => $data,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!user_can('fuel_create')) {
            abort(403, 'Unauthorized action.');
        }
        $data = null;
        return view('fuel_data.create', compact('data'));
    }

    /**
     * Store a newly created fuel invoice item.
     */
    public function store(Request $request)
    {
        // Validate the request
        $request->validate([
            'trans_no' => 'required|string|max:255|unique:fuel_data,trans_no',
            'trans_date' => 'required|date',
            'auth_code' => 'required|string|max:255',
            'site' => 'required|string|max:255',
            'billing_month' => 'required|date_format:Y-m',
            'bike_no' => 'nullable|string|exists:bikes,plate',
            'card_no' => 'required|string|exists:fuel_cards,card_number',
            'product' => 'required|string|max:255',
            'qty' => 'required|numeric|min:0.01',
            'price' => 'required|numeric|min:0.01',
            'vat_amount' => 'required|numeric|min:0',
            'subtotal' => 'nullable|numeric',
            'total' => 'nullable|numeric',
        ], [
            'trans_no.unique' => 'This transaction number already exists.',
            'bike_no.exists' => 'Selected bike number does not exist.',
            'card_no.exists' => 'Selected card number does not exist.',
        ]);

        $card = FuelCards::where('card_number', $request->card_no)->first();
        $bike = Bikes::where('plate', $request->bike_no)->first();
        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid card number.'
            ], 400);
        }
        $rider = $card->findRiderForDate(Carbon::parse($request->trans_date)->format('Y-m-d'));
        if (!$rider) {
            return response()->json([
                'success' => false,
                'message' => 'No rider found for the selected card on the transaction date.'
            ], 400);
        }
        try {
            DB::beginTransaction();

            // Calculate values if not provided
            $subtotal = $request->subtotal ?? ($request->qty * $request->price);
            $total = $request->total ?? ($subtotal + $request->vat_amount);
            $billingMonth = $request->billing_month . '-01';

            // Store individual fuel line (shown on monthly invoice)
            $fuelData = FuelData::create([
                'trans_no' => $request->trans_no,
                'trans_date' => $request->trans_date,
                'billing_month' => $billingMonth,
                'rider_id' => $rider->id,
                'bike_no' => $bike->plate ?? null,
                'card_no' => $card->card_number,
                'auth_code' => $request->auth_code,
                'site' => $request->site,
                'product' => $request->product,
                'qty' => $request->qty,
                'price' => $request->price,
                'subtotal' => $subtotal,
                'vat_amount' => $request->vat_amount,
                'total' => $total,
            ]);

            // Ledger: one monthly set of totals for this rider+invoice month.
            // Service charge is the highest charge among cards used that month.
            app(FuelMonthlyLedgerService::class)->sync(
                (int) $rider->id,
                $billingMonth
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Fuel Transaction added successfully.',
                'reload' => true
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to add fuel transaction.' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($company_slug, string $id)
    {
        $data = FuelData::find($id);
        $summary = $data->getMonthlySummary();
        return view('fuel_data.show', compact('summary'));
    }

    /**
     * Display the specified resource.
     */
    public function show2($company_slug, $rider_id, $billing_month)
    {
        $billingMonthDate = Carbon::parse($billing_month)->startOfMonth()->toDateString();
        $data = FuelMonthlyLedgerService::constrainBillingMonth(
            FuelData::where('rider_id', $rider_id),
            $billingMonthDate
        )
            ->orderBy('id')
            ->first();

        if (! $data) {
            abort(404, 'Fuel invoice not found.');
        }

        $summary = $data->getMonthlySummary();

        return view('fuel_data.show', compact('summary'));
    }

    /**
     * Show the form for editing the specified resource.
     */

    public function monthlySummary(Request $request)
    {
        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $billingMonth = $this->resolvedMonthlySummaryBillingMonth($request);
        $sort = (string) $request->input('sort', 'billing_month');
        $dir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedSorts = [
            'inv_id',
            'rider_name',
            'billing_month',
            'transaction_count',
            'total_qty',
            'total_subtotal',
            'total_vat',
            'service_charges',
            'total_amount',
        ];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'billing_month';
        }

        $query = $this->monthlySummaryGroupedQuery($request, $billingMonth);
        $needsComputedSort = in_array($sort, ['inv_id', 'rider_name', 'service_charges', 'total_amount'], true);

        $statRows = (clone $query)->get();
        $chargeMap = FuelMonthlyLedgerService::postedServiceChargesForRows($statRows);
        $this->attachMonthlySummaryCharges($statRows, $chargeMap);

        $stats = [
            'billing_month_label' => $billingMonth !== ''
                ? Carbon::parse($billingMonth . '-01')->format('M Y')
                : 'All',
            'invoice_count' => $statRows->count(),
            'transaction_count' => (int) $statRows->sum('transaction_count'),
            'total_qty' => (float) $statRows->sum('total_qty'),
            'total_subtotal' => (float) $statRows->sum('total_subtotal'),
            'total_vat' => (float) $statRows->sum('total_vat'),
            'service_charges' => (float) $statRows->sum('service_charges'),
            'total_amount' => (float) $statRows->sum('total_amount'),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $total = $statRows->count();
        $perPage = $paginationParams['is_all']
            ? max($total, 1)
            : (int) $paginationParams['per_page_numeric'];

        if ($needsComputedSort || $paginationParams['is_all']) {
            $this->attachMonthlySummaryRiders($statRows);
            $sorted = $this->sortMonthlySummaryRows($statRows, $sort, $dir);
            $pageItems = $paginationParams['is_all']
                ? $sorted
                : $sorted->forPage($page, $perPage)->values();
        } else {
            $this->applyMonthlySummarySqlSort($query, $sort, $dir);
            $pageQuery = $query->with(['rider:id,rider_id,name,image_name']);
            $pageItems = $paginationParams['is_all']
                ? $pageQuery->get()
                : $pageQuery->forPage($page, $perPage)->get();
            $this->attachMonthlySummaryCharges($pageItems, $chargeMap);
        }

        $data = new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $paginationParams['is_all'] ? 1 : $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        if (SoftNavigation::isListFilterAjax($request)) {
            $tableHtml = view('fuel_data.monthly_summary_table', [
                'data' => $data,
                'stats' => $stats,
                'sort' => $sort,
                'dir' => $dir,
            ])->render();
            $paginationHtml = view('components.riders-demo-pagination', [
                'paginator' => $data,
                'entityLabel' => 'invoices',
            ])->render();

            return response()->json([
                'success' => true,
                'html' => $tableHtml,
                'pagination' => $paginationHtml,
                'stats' => [
                    'billing_month_label' => $stats['billing_month_label'],
                    'invoice_count' => number_format((int) $stats['invoice_count']),
                    'transaction_count' => number_format((int) $stats['transaction_count']),
                    'total_qty' => Number::format($stats['total_qty'] ?? 0),
                    'total_subtotal' => Number::format($stats['total_subtotal'] ?? 0),
                    'total_vat' => Number::format($stats['total_vat'] ?? 0),
                    'service_charges' => Number::format($stats['service_charges'] ?? 0),
                    'total_amount' => Number::format($stats['total_amount'] ?? 0),
                ],
                'tableData' => $tableHtml,
                'paginationLinks' => $paginationHtml,
            ]);
        }

        return view('fuel_data.monthly_summary', [
            'data' => $data,
            'stats' => $stats,
            'sort' => $sort,
            'dir' => $dir,
            'billingMonth' => $billingMonth,
        ]);
    }

    /**
     * AJAX Select2 search for the monthly invoices rider filter.
     */
    public function searchRiders(Request $request)
    {
        $term = trim((string) $request->input('q', $request->input('term', '')));
        if ($term === '') {
            return response()->json(['results' => []]);
        }

        $like = '%' . $term . '%';
        $riders = Riders::query()
            ->select('id', 'rider_id', 'name')
            ->where(function ($q) use ($like) {
                $q->where('rider_id', 'like', $like)
                    ->orWhere('name', 'like', $like);
            })
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->map(fn (Riders $rider) => [
                'id' => $rider->id,
                'text' => trim(($rider->rider_id ?? '') . '-' . ($rider->name ?? ''), '-'),
            ])
            ->values()
            ->all();

        return response()->json(['results' => $riders]);
    }

    private function resolvedMonthlySummaryBillingMonth(Request $request): string
    {
        if ($request->exists('billing_month')) {
            $value = trim((string) $request->input('billing_month', ''));
            if ($value === '') {
                return '';
            }

            return preg_match('/^\d{4}-\d{2}$/', $value) ? $value : now()->format('Y-m');
        }

        return now()->format('Y-m');
    }

    private function monthlySummaryGroupedQuery(Request $request, string $billingMonth)
    {
        $query = FuelData::query()->select(
            'inv_id',
            'rider_id',
            DB::raw('DATE_FORMAT(billing_month, "%Y-%m") as billing_month'),
            DB::raw('COUNT(*) as transaction_count'),
            DB::raw('SUM(qty) as total_qty'),
            DB::raw('SUM(subtotal) as total_subtotal'),
            DB::raw('SUM(vat_amount) as total_vat'),
            DB::raw('SUM(total) as total_amount'),
            DB::raw('MIN(trans_date) as first_transaction'),
            DB::raw('MAX(trans_date) as last_transaction')
        )
            ->groupBy('inv_id', 'rider_id', 'billing_month');

        if ($billingMonth !== '') {
            FuelMonthlyLedgerService::constrainBillingMonth($query, $billingMonth . '-01');
        }
        if ($request->filled('rider_id')) {
            $query->where('rider_id', $request->rider_id);
        }
        if ($request->filled('quick_search')) {
            $search = trim((string) $request->quick_search);
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('inv_id', 'like', '%' . $search . '%')
                    ->orWhereHas('rider', function ($riderQuery) use ($search) {
                        $riderQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('rider_id', 'like', '%' . $search . '%');
                    });

                if (preg_match('/^\d{4}-\d{2}$/', $search)) {
                    [$start, $end] = FuelMonthlyLedgerService::billingMonthRange($search . '-01');
                    $searchQuery->orWhereBetween('billing_month', [$start, $end]);
                } else {
                    $searchQuery->orWhereRaw('DATE_FORMAT(billing_month, "%Y-%m") like ?', ['%' . $search . '%'])
                        ->orWhereRaw('DATE_FORMAT(billing_month, "%M %Y") like ?', ['%' . $search . '%']);
                }
            });
        }

        return $query;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\FuelData>  $rows
     * @param  array<string, float>  $chargeMap
     */
    private function attachMonthlySummaryCharges($rows, array $chargeMap): void
    {
        foreach ($rows as $summary) {
            $monthKey = $this->monthlySummaryMonthKey($summary);
            $posted = $chargeMap[((int) $summary->rider_id) . '|' . $monthKey] ?? 0.0;
            $summary->service_charges = $posted;
            $summary->total_amount = (float) ($summary->getAttributes()['total_amount'] ?? 0) + (float) $posted;
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\FuelData>  $rows
     */
    private function attachMonthlySummaryRiders($rows): void
    {
        $riderIds = $rows->pluck('rider_id')->filter()->unique()->values();
        if ($riderIds->isEmpty()) {
            return;
        }

        $riders = Riders::query()
            ->select('id', 'rider_id', 'name', 'image_name')
            ->whereIn('id', $riderIds)
            ->get()
            ->keyBy('id');

        foreach ($rows as $summary) {
            $summary->setRelation('rider', $riders->get($summary->rider_id));
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\FuelData>  $rows
     * @return \Illuminate\Support\Collection<int, \App\Models\FuelData>
     */
    private function sortMonthlySummaryRows($rows, string $sort, string $dir)
    {
        return $rows->sortBy(function ($row) use ($sort) {
            return match ($sort) {
                'inv_id' => (int) preg_replace('/\D/', '', (string) $row->inv_id),
                'rider_name' => strtolower((string) ($row->rider->name ?? '')),
                'transaction_count' => (int) $row->transaction_count,
                'total_qty' => (float) $row->total_qty,
                'total_subtotal' => (float) $row->total_subtotal,
                'total_vat' => (float) $row->total_vat,
                'service_charges' => (float) ($row->service_charges ?? 0),
                'total_amount' => (float) $row->total_amount,
                default => (string) $row->billing_month,
            };
        }, SORT_REGULAR, $dir === 'desc')->values();
    }

    private function monthlySummaryMonthKey($summary): string
    {
        $raw = $summary->getAttributes()['billing_month'] ?? $summary->billing_month;
        $value = trim((string) $raw);
        if ($value === '') {
            return '';
        }

        return Carbon::parse(strlen($value) === 7 ? $value . '-01' : $value)->format('Y-m');
    }

    private function applyMonthlySummarySqlSort($query, string $sort, string $dir): void
    {
        $column = match ($sort) {
            'transaction_count' => 'transaction_count',
            'total_qty' => 'total_qty',
            'total_subtotal' => 'total_subtotal',
            'total_vat' => 'total_vat',
            default => 'billing_month',
        };

        $query->orderBy($column, $dir)->orderBy('inv_id', $dir);
    }

    /**
     * Manually update the posted monthly service charge for a rider invoice.
     */
    public function updateServiceCharges(Request $request)
    {
        if (! user_can('fuel_cards_transactions_edit') && ! user_can('fuel_create')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to update fuel service charges.',
            ], 403);
        }

        $validated = $request->validate([
            'rider_id' => 'required|integer|exists:riders,id',
            'billing_month' => 'required|date_format:Y-m',
            'service_charges' => 'required|numeric|min:0',
        ]);

        $billingMonth = $validated['billing_month'] . '-01';
        $riderId = (int) $validated['rider_id'];
        $hasFuelRows = FuelData::where('rider_id', $riderId)
            ->whereDate('billing_month', $billingMonth)
            ->exists();

        if (! $hasFuelRows) {
            return response()->json([
                'success' => false,
                'message' => 'No fuel transactions found for this rider and billing month.',
            ], 404);
        }

        try {
            DB::beginTransaction();
            app(FuelMonthlyLedgerService::class)->sync(
                $riderId,
                $billingMonth,
                (float) $validated['service_charges']
            );
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Service charges updated successfully.',
                'reload' => true,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update service charges. ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($company_slug, string $id)
    {
        if (!user_can('fuel_create')) {
            abort(403, 'Unauthorized action.');
        }
        $data = FuelData::find($id);
        return view('fuel_data.edit', compact('data'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $company_slug, string $id)
    {
        // Validate the request
        $request->validate([
            'trans_no' => 'required|string|max:255|unique:fuel_data,trans_no,' . $id,
            'trans_date' => 'required|date',
            'auth_code' => 'required|string|max:255',
            'site' => 'required|string|max:255',
            'billing_month' => 'required|date_format:Y-m',
            'bike_no' => 'required|string|exists:bikes,plate',
            'card_no' => 'required|string|exists:fuel_cards,card_number',
            'product' => 'required|string|max:255',
            'qty' => 'required|numeric|min:0.01',
            'price' => 'required|numeric|min:0.01',
            'vat_amount' => 'required|numeric|min:0',
            'subtotal' => 'nullable|numeric',
            'total' => 'nullable|numeric',
        ], [
            'trans_no.unique' => 'This transaction number already exists.',
            'bike_no.exists' => 'Selected bike number does not exist.',
            'card_no.exists' => 'Selected card number does not exist.',
        ]);

        $card = FuelCards::where('card_number', $request->card_no)->first();
        $bike = Bikes::where('plate', $request->bike_no)->first();
        $fuelData = FuelData::find($id);
        if (!$fuelData) {
            return response()->json([
                'success' => false,
                'message' => 'Fuel transaction not found.'
            ], 404);
        }
        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid card number.'
            ], 400);
        }
        $rider = $card->findRiderForDate(Carbon::parse($request->trans_date)->format('Y-m-d'));
        if (!$rider) {
            return response()->json([
                'success' => false,
                'message' => 'No rider found for the selected card on the transaction date.'
            ], 400);
        }
        try {
            DB::beginTransaction();

            // Calculate values if not provided
            $subtotal = $request->subtotal ?? ($request->qty * $request->price);
            $total = $request->total ?? ($subtotal + $request->vat_amount);
            $request['billing_month'] = $request->billing_month . '-01';
            $request['rider_id'] = $rider->id;
            $request['subtotal'] = $subtotal;
            $request['total'] = $total;
            $previousRiderId = (int) $fuelData->rider_id;
            $previousBillingMonth = Carbon::parse($fuelData->billing_month)->startOfMonth()->toDateString();

            $fuelData->fill($request->all());
            if ($fuelData->isDirty()) {
                $fuelData->save();
            } else {
                return response()->json([
                    'success' => true,
                    'message' => 'No changes detected to update.',
                    'reload' => false
                ], 200);
            }

            $newBillingMonth = Carbon::parse($fuelData->billing_month)->startOfMonth()->toDateString();
            $newRiderId = (int) $fuelData->rider_id;

            // Re-sync monthly ledger totals (old month if rider/month changed, then current)
            $ledger = app(FuelMonthlyLedgerService::class);
            if ($previousRiderId !== $newRiderId || $previousBillingMonth !== $newBillingMonth) {
                $ledger->sync($previousRiderId, $previousBillingMonth);
            }
            $ledger->sync($newRiderId, $newBillingMonth);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Fuel Transaction added successfully.',
                'reload' => true
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to add fuel transaction.' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Soft-delete a fuel transaction (recycle bin). Ledger sync runs only when the
     * row was actually soft-deleted; pending delete-approval syncs on approve.
     */
    public function destroy($company_slug, string $id)
    {
        if (!user_can('fuel_cards_transactions_delete') && !user_can('fuel_delete')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete fuel transactions.',
            ], 403);
        }

        try {
            DB::beginTransaction();

            $fuelData = FuelData::find($id);

            if (!$fuelData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fuel transaction not found.',
                ], 404);
            }

            $riderId = (int) $fuelData->rider_id;
            $billingMonth = Carbon::parse($fuelData->billing_month)->startOfMonth()->toDateString();

            $fuelData->delete(); // Soft delete — may only queue a delete request
            $queued = (bool) request()->attributes->get('delete_approval_created');

            // Pending approval leaves the row active; sync then runs in
            // DeleteRequestService::finalizeApprovedFuelDataDeletion.
            if (!$queued) {
                app(FuelMonthlyLedgerService::class)->sync($riderId, $billingMonth);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'queued' => $queued,
                'message' => delete_outcome_message(
                    'Fuel transaction',
                    route('settings-panel.trash.index') . '?module=fuel_data'
                ),
                'reload' => true,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete fuel transaction: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show form to delete fuel data for a billing month (optional rider and
     * fuel company filters).
     */
    public function deleteMonthlyForm()
    {
        if (! user_can('fuel_cards_transactions_delete') && ! user_can('fuel_delete')) {
            abort(403, 'Unauthorized action.');
        }

        $riders = \App\Models\Riders::query()
            ->orderBy('rider_id')
            ->get(['id', 'rider_id', 'name']);

        // Inactive companies are included: their historical transactions still exist.
        $fuelCompanies = \App\Models\FuelCompany::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('fuel_data.delete_monthly', compact('riders', 'fuelCompanies'));
    }

    /**
     * Soft-delete fuel data for a billing month (optional rider / fuel company).
     * Bulk soft-delete goes straight to the recycle bin (no per-row approval queue)
     * and rebuilds monthly ledger totals for each affected rider.
     */
    public function deleteMonthly(Request $request)
    {
        if (! user_can('fuel_cards_transactions_delete') && ! user_can('fuel_delete')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete fuel transactions.',
            ], 403);
        }

        $request->validate([
            'billing_month' => 'required|date_format:Y-m',
            'rider_id' => 'nullable|exists:riders,id',
            'fuel_company_id' => 'nullable|exists:fuel_companies,id',
        ], [
            'billing_month.required' => 'Billing month is required.',
            'billing_month.date_format' => 'Billing month must be a valid month.',
        ]);

        $billingMonth = Carbon::createFromFormat('Y-m', $request->billing_month)->startOfMonth()->toDateString();
        $riderId = $request->filled('rider_id') ? (int) $request->rider_id : null;
        $fuelCompanyId = $request->filled('fuel_company_id') ? (int) $request->fuel_company_id : null;
        // withTrashed so the confirmation message still names a retired company.
        $fuelCompanyName = $fuelCompanyId
            ? \App\Models\FuelCompany::withTrashed()->whereKey($fuelCompanyId)->value('name')
            : null;

        try {
            DB::beginTransaction();

            $query = FuelData::query()->whereDate('billing_month', $billingMonth);
            if ($riderId) {
                $query->where('rider_id', $riderId);
            }
            if ($fuelCompanyId) {
                $query->whereHas('card', function ($cardQuery) use ($fuelCompanyId) {
                    $cardQuery->where('fuel_company_id', $fuelCompanyId);
                });
            }

            $affectedRiderIds = (clone $query)->distinct()->pluck('rider_id')->map(fn ($id) => (int) $id)->all();
            $deletedCount = (clone $query)->count();

            $scopeSuffix = ($riderId ? ' and rider' : '')
                . ($fuelCompanyName ? ' and ' . $fuelCompanyName . ' cards' : '');

            if ($deletedCount === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fuel data found for the selected month' . $scopeSuffix . '.',
                ], 404);
            }

            // Mass soft-delete skips model events (and the per-row approval queue).
            // Bypass is set explicitly so intent is clear if events are ever fired.
            DeleteRequestService::bypass(true);
            try {
                $query->delete();
            } finally {
                DeleteRequestService::bypass(false);
            }

            $ledger = app(FuelMonthlyLedgerService::class);
            foreach ($affectedRiderIds as $affectedRiderId) {
                $ledger->sync($affectedRiderId, $billingMonth);
            }

            DB::commit();

            $monthLabel = Carbon::parse($billingMonth)->format('F Y');
            $scope = 'for ' . ($riderId ? 'the selected rider' : 'all riders')
                . ($fuelCompanyName ? ' on ' . $fuelCompanyName . ' cards' : '')
                . ' in ' . $monthLabel;

            return response()->json([
                'success' => true,
                'message' => "Moved {$deletedCount} fuel transaction(s) {$scope} to the Recycle Bin.",
                'reload' => true,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete monthly fuel data: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function import(Request $request)
    {
        if ($request->isMethod('get')) {
            return view('fuel_data.import');
        }

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            $import = new FuelDataImport();

            Excel::import($import, $request->file('file'));

            $result = [
                'success_count' => $import->getSuccessCount(),
                'failed_count' => count($import->getFailedRows()),
                'total_rows' => $import->getTotalRows(),
                'failed_rows' => $import->getFailedRows()
            ];

            // Return JSON response for AJAX
            return response()->json([
                'success' => true,
                'message' => 'Import completed successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            \Log::error('Import error: ' . $e->getMessage());

            // Return JSON error for AJAX
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download import template
     */
    public function downloadTemplate()
    {
        $headers = [
            'Transaction No',
            'Transaction Date',
            'Customer Code',
            'customer Name',
            'Group Code',
            'Group Name',
            'Plate No',
            'Chassis',
            'Odometer',
            'Transaction Type',
            'Service Charge Description',
            'Origin',
            'VIP/Card Number',
            'Auth Code',
            'Status',
            'Site',
            'LOB',
            'Product Name',
            'Quantity',
            'Unit Price',
            'Amount Without VAT',
            'VAT Amount',
            'Total Amount',
            'Card Name',
            'Employee',
            'Remarks'
        ];

        $callback = function () use ($headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);

            // Sample data
            fputcsv($file, [
                '321433001',
                '2024-04-15 14:30:00',
                '3000048785',
                'DELIVERY SERVICE L L C-BRANCH OF ABU DHABI',
                'EX-G',
                'DELIVERY SERVICE L L C-BRANCH OF ABU DHABI Group',
                '1-DXB-13310',
                'XMBJHBBY5JH',
                '15000',
                'Purchase',
                '',
                'Select Prestige Dr',
                '7001048785267928',
                'AUTH123',
                'Completed',
                '1021',
                'FUEL',
                'SPECIAL',
                '10',
                '28.50',
                '285',
                '14.25',
                '299.25',
                'DELIVERY SERVICE L L C-BRANCH OF ABU DHABI',
                'John Doe',
                'Sample remark'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="fuel_data_import_template.csv"'
        ]);
    }
}
