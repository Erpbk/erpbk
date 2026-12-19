<?php

namespace App\Http\Controllers;

use App\Exports\CustomizableVisaAccountsExport;
use App\Helpers\Account;
use App\Support\CompanyAuthRedirect;
use App\Support\GlobalAccounts;
use App\Helpers\Common;
use App\Http\Requests\StoreVisaExpenseRequest;
use App\Http\Requests\UpdateVisaExpenseRequest;
use App\Http\Controllers\Concerns\ManagesVisaInstallments;
use App\Http\Controllers\Concerns\ManagesExpenseEntryDeletion;
use App\Http\Controllers\AppBaseController;
use App\Models\UserTableSettings;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Bikes;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Riders;
use App\Models\visa_expenses;
use App\Models\Accounts;
use App\Models\Vouchers;
use App\Models\VoucherType;
use App\Models\LedgerEntry;
use App\Models\visa_installment_plan;
use App\Models\license_installment_plan;
use App\Models\Transactions;
use App\Models\VisaStatus;
use App\Models\ExpenseAccount;
use App\Repositories\VisaExpensesRepository;
use App\Services\DeleteRequestService;
use App\Services\Module\ModuleTopBarFieldValueResolver;
use App\Services\Module\TopBarListingService;
use App\Services\TransactionService;
use App\Support\VisaExpenseAccess;
use App\Support\VisaRenewalCategoryService;
use App\Support\LicenseCategoryService;
use App\Support\CompanyContext;
use App\Support\CompanyModuleVisibility;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Traits\GlobalPagination;
use App\Traits\TracksCascadingDeletions;
use App\Support\CompanyQuery;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use Flash;
use DB;

class VisaexpenseController extends AppBaseController
{
    use GlobalPagination, TracksCascadingDeletions, ManagesVisaInstallments, ManagesExpenseEntryDeletion;

    protected $visaRepo;
    public function __construct(VisaExpensesRepository $visaRepo)
    {
        $this->visaRepo = $visaRepo;
    }
    /**
     * Display a listing of the resource.
     */
    public function reports()
    {
        if (! VisaExpenseAccess::canManageAccounts('view')
            && ! VisaExpenseAccess::canManageEntries('view')) {
            abort(403, 'Unauthorized action.');
        }

        return app(ReportController::class)->people_report();
    }

    public function reportsData(Request $request)
    {
        if (! VisaExpenseAccess::canManageAccounts('view')
            && ! VisaExpenseAccess::canManageEntries('view')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return app(ReportController::class)->people_report_data($request);
    }

    public function index(Request $request)
    {
        if (!auth()->check()) {
            return redirect()->to(CompanyAuthRedirect::url($request))->with('error', 'Please log in to access this page.');
        }

        if (!VisaExpenseAccess::canManageAccounts('view')
            && !VisaExpenseAccess::canManageEntries('view')) {
            abort(403, 'Unauthorized action.');
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = $this->buildVisaAccountsIndexQuery($request);
        $sliderBaseQuery = clone $query;
        $this->applyVisaAccountsTopFilters($query, $request);

        $data = $this->paginateVisaAccountsByPerson($query, $paginationParams);
        $personTypeForm = $this->visaPersonTypeFormState();
        $renewalCategories = VisaRenewalCategoryService::activeOrdered();
        $wpsOptions = $this->resolveVisaWpsOptions();
        $accountStats = $this->buildVisaAccountStats($request, $renewalCategories, $wpsOptions);

        $topBarSliderCategories = app(TopBarListingService::class)->categoriesForListing('visa_expense');
        $visaStatuses = $this->resolveVisaExpenseTopStatuses();
        $visaStatusSliderCounts = $this->buildVisaStatusSliderCounts($sliderBaseQuery, $visaStatuses);

        $nextUnpaidVisaByAccountId = $this->mapNextUnpaidVisaExpensesForPage($data);
        $urgentVisaExpiryByAccountId = $this->mapUrgentVisaExpiryForPage($data);

        $selectedVisaStatus = null;
        if ($request->filled('visa_status_id')) {
            $selectedVisaStatus = $visaStatuses->firstWhere('id', (int) $request->visa_status_id)
                ?: VisaStatus::find($request->visa_status_id);
        }

        return view('visa_expenses.account_index', [
            'data' => $data,
            'riders' => collect(),
            'employees' => collect(),
            'personTargets' => $personTypeForm['personTargets'],
            'allowPersonTypeSelection' => $personTypeForm['allowPersonTypeSelection'],
            'defaultPersonType' => $personTypeForm['defaultPersonType'],
            'topBarSliderCategories' => $topBarSliderCategories,
            'visaStatuses' => $visaStatuses,
            'visaStatusSliderCounts' => $visaStatusSliderCounts,
            'selectedVisaStatus' => $selectedVisaStatus,
            'nextUnpaidVisaByAccountId' => $nextUnpaidVisaByAccountId,
            'urgentVisaExpiryByAccountId' => $urgentVisaExpiryByAccountId,
            'renewalCategories' => $renewalCategories,
            'wpsOptions' => $wpsOptions,
            'accountStats' => $accountStats,
            'visaHeadAccountConfigured' => VisaRenewalCategoryService::visaExpenseHeadAccountId() !== null,
            'tableColumns' => $this->visaAccountsTableColumns(),
        ]);
    }

    /**
     * Export visa expense accounts (one row per person, latest category) with column control.
     */
    public function exportCustomizableAccounts(Request $request)
    {
        if (!VisaExpenseAccess::canManageAccounts('view')
            && !VisaExpenseAccess::canManageEntries('view')) {
            abort(403, 'Unauthorized action.');
        }

        $visibleColumns = $request->input('visible_columns');
        $columnOrder = $request->input('column_order');
        $format = $request->input('format', 'excel');

        if (is_string($visibleColumns)) {
            $visibleColumns = json_decode($visibleColumns, true);
        }
        if (is_string($columnOrder)) {
            $columnOrder = json_decode($columnOrder, true);
        }

        if (empty($visibleColumns) || empty($columnOrder)) {
            $userSettings = UserTableSettings::getSettings(auth()->id(), 'visa_accounts_table');
            if ($userSettings) {
                $visibleColumns = $visibleColumns ?: $userSettings->visible_columns;
                $columnOrder = $columnOrder ?: $userSettings->column_order;
            }
        }

        $filters = [
            'name' => $request->input('name'),
            'quick_search' => $request->input('quick_search'),
            'payment_status' => $request->input('payment_status'),
            'visa_status_id' => $request->input('visa_status_id'),
            'person_status' => $request->input('person_status'),
            'renewal_category_id' => $request->input('renewal_category_id'),
            'wps' => $request->input('wps'),
        ];

        $query = $this->buildVisaAccountsIndexQuery($request);
        $this->applyVisaAccountsTopFilters($query, $request);
        $accounts = $query->with(['rider', 'employee', 'renewalCategory'])->get();
        $grouped = $accounts->groupBy(
            fn ($r) => $r->employee_id ? 'emp:' . $r->employee_id : 'rider:' . $r->rider_id
        );
        $latestRows = $grouped
            ->map(fn ($personAccounts) => VisaRenewalCategoryService::latestAccountForPerson($personAccounts->first()))
            ->values();

        $export = (new CustomizableVisaAccountsExport($visibleColumns, $columnOrder, $filters))
            ->setPreparedRows($latestRows);

        $timestamp = now()->format('Y-m-d_H-i-s');
        $username = auth()->user()->name ?? auth()->user()->email ?? 'user';
        $username = preg_replace('/[^a-zA-Z0-9]/', '_', $username);
        $filename = "Visa_Accounts_export_{$username}_{$timestamp}";

        return match ($format) {
            'csv' => Excel::download($export, "{$filename}.csv", \Maatwebsite\Excel\Excel::CSV),
            'pdf' => Excel::download($export, "{$filename}.pdf", \Maatwebsite\Excel\Excel::DOMPDF),
            default => Excel::download($export, "{$filename}.xlsx"),
        };
    }

    /**
     * @return list<array{data: string, title: string}>
     */
    private function visaAccountsTableColumns(): array
    {
        return [
            ['data' => 'person_id', 'title' => 'Person ID'],
            ['data' => 'name', 'title' => 'Name'],
            ['data' => 'category', 'title' => 'Visa Category'],
            ['data' => 'status', 'title' => 'Status'],
            ['data' => 'wps', 'title' => 'WPS'],
            ['data' => 'next_unpaid', 'title' => 'Visa Status'],
            ['data' => 'expiry', 'title' => 'Expiry Document'],
            ['data' => 'person_code', 'title' => 'Person Code'],
            ['data' => 'labour', 'title' => 'Labour Card #'],
            ['data' => 'policy', 'title' => 'Policy Number'],
            ['data' => 'balance', 'title' => 'Total'],
            ['data' => 'paid', 'title' => 'Paid'],
            ['data' => 'unpaid', 'title' => 'Unpaid'],
        ];
    }

    /**
     * AJAX table + pager refresh (Riders list-demo pattern).
     */
    public function filterAjax(Request $request)
    {
        if (!VisaExpenseAccess::canManageAccounts('view')
            && !VisaExpenseAccess::canManageEntries('view')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = $this->buildVisaAccountsIndexQuery($request);
        $this->applyVisaAccountsTopFilters($query, $request);
        $data = $this->paginateVisaAccountsByPerson($query, $paginationParams);

        $personTypeForm = $this->visaPersonTypeFormState();
        $wpsOptions = $this->resolveVisaWpsOptions();

        $html = view('visa_expenses.account_table', [
            'data' => $data,
            'nextUnpaidVisaByAccountId' => $this->mapNextUnpaidVisaExpensesForPage($data),
            'urgentVisaExpiryByAccountId' => $this->mapUrgentVisaExpiryForPage($data),
            'riders' => collect(),
            'employees' => collect(),
            'personTargets' => $personTypeForm['personTargets'],
            'allowPersonTypeSelection' => $personTypeForm['allowPersonTypeSelection'],
            'defaultPersonType' => $personTypeForm['defaultPersonType'],
            'wpsOptions' => $wpsOptions,
            'ajaxFragment' => true,
        ])->render();

        $pagination = method_exists($data, 'total')
            ? view('components.riders-demo-pagination', [
                'paginator' => $data,
                'entityLabel' => 'accounts',
            ])->render()
            : '';

        return response()->json([
            'success' => true,
            'html' => $html,
            'pagination' => $pagination,
            'total' => method_exists($data, 'total') ? $data->total() : $data->count(),
            'per_page' => method_exists($data, 'perPage') ? $data->perPage() : $data->count(),
        ]);
    }

    /**
     * Select2 AJAX person picker for create/edit account modals.
     */
    public function searchPersons(Request $request)
    {
        if (!VisaExpenseAccess::canManageAccounts('create')
            && !VisaExpenseAccess::canManageAccounts('edit')) {
            return response()->json(['results' => []], 403);
        }

        $type = strtolower(trim((string) $request->input('type', 'rider')));
        $term = trim((string) $request->input('q', $request->input('term', '')));
        $targets = CompanyModuleVisibility::simAssignTargets();

        if (!in_array($type, $targets, true)) {
            return response()->json(['results' => []]);
        }

        $results = [];
        if ($type === 'rider') {
            $query = Riders::query()->orderBy('name');
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', '%' . $term . '%')
                        ->orWhere('rider_id', 'like', '%' . $term . '%')
                        ->orWhere('person_code', 'like', '%' . $term . '%');
                });
            }
            $results = $query->limit(30)->get()->map(fn ($r) => [
                'id' => 'rider:' . $r->id,
                'text' => trim(($r->rider_id ?? '') . ' - ' . ($r->name ?? '')),
            ])->values()->all();
        } elseif ($type === 'employee') {
            $query = Employee::query()
                ->where(function ($q) {
                    $q->where('status', 'active')
                        ->orWhere('status', 1)
                        ->orWhere('status', '1');
                })
                ->orderBy('name');
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', '%' . $term . '%')
                        ->orWhere('employee_id', 'like', '%' . $term . '%')
                        ->orWhere('person_code', 'like', '%' . $term . '%');
                });
            }
            $results = $query->limit(30)->get()->map(fn ($e) => [
                'id' => 'employee:' . $e->id,
                'text' => trim(($e->employee_id ?? '') . ' - ' . ($e->name ?? '')),
            ])->values()->all();
        }

        return response()->json(['results' => $results]);
    }

    /**
     * WPS select options from enabled rider/employee module field settings.
     * Prefers assignment input_config.options, then global Dropdowns('wps').
     *
     * @return array<string, string> value => label
     */
    private function resolveVisaWpsOptions(): array
    {
        $resolver = app(ModuleTopBarFieldValueResolver::class);
        $options = [];

        $moduleKeys = [];
        if (CompanyModuleVisibility::ridersEnabled()) {
            $moduleKeys[] = 'riders';
        }
        if (CompanyModuleVisibility::employeesEnabled()) {
            $moduleKeys[] = 'employees';
        }

        foreach ($moduleKeys as $moduleKey) {
            $values = $resolver->configuredValuesForColumn($moduleKey, 'wps');
            if ($values === []) {
                $values = array_keys(Common::Dropdowns('wps') ?: []);
            }
            foreach ($values as $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
                $options[$value] = $value;
            }
        }

        return $options;
    }

    /**
     * Restrict expense accounts to people whose wps column matches $wpsValue.
     */
    private function applyVisaAccountWpsValueFilter($query, string $wpsValue): void
    {
        $wpsValue = trim($wpsValue);
        $query->where(function ($q) use ($wpsValue) {
            $q->where(function ($riderQ) use ($wpsValue) {
                $riderQ->whereNotNull('rider_id')
                    ->whereHas('rider', fn ($r) => $r->where('wps', $wpsValue));
            })->orWhere(function ($empQ) use ($wpsValue) {
                $empQ->whereNotNull('employee_id')
                    ->whereHas('employee', fn ($e) => $e->where('wps', $wpsValue));
            });
        });
    }

    /**
     * Overview stats for the accounts index (independent of category / WPS / payment top filters).
     * Person counts match the table (one row per person). Category cards still count individual
     * category accounts. Unpaid amount/document stats use linked visa_expenses rows.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\VisaRenewalCategory>  $renewalCategories
     * @param  array<string, string>  $wpsOptions
     * @return array{
     *   next_unpaid: int,
     *   next_unpaid_amount: float,
     *   next_unpaid_documents: int,
     *   by_wps: array<string, array{label: string, count: int, unpaid_amount: float}>,
     *   by_category: array<int, int>,
     *   by_category_unpaid_amount: array<int, float>
     * }
     */
    private function buildVisaAccountStats(Request $request, $renewalCategories, array $wpsOptions = []): array
    {
        $statsRequest = Request::create(
            $request->url(),
            'GET',
            $request->except(['renewal_category_id', 'wps', 'payment_status', 'visa_status_id', 'page'])
        );
        $base = $this->buildVisaAccountsIndexQuery($statsRequest)->reorder();

        $byCategoryRaw = (clone $base)
            ->select('renewal_category_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('renewal_category_id')
            ->pluck('aggregate', 'renewal_category_id');

        $byCategory = [];
        $byCategoryUnpaidAmount = [];
        foreach ($renewalCategories as $category) {
            $catId = (int) $category->id;
            $byCategory[$catId] = (int) ($byCategoryRaw[$catId] ?? $byCategoryRaw[(string) $catId] ?? 0);
            $catAccounts = (clone $base)->where('renewal_category_id', $catId);
            $byCategoryUnpaidAmount[$catId] = $this->unpaidVisaStatsForAccountQuery($catAccounts)['amount'];
        }

        $nextUnpaidQuery = clone $base;
        $this->applyExpenseAccountMatchesVisaExpense($nextUnpaidQuery, function ($sub) {
            $sub->where('ve.payment_status', 'unpaid');
        });
        $nextUnpaid = $this->countDistinctVisaAccountPersons($nextUnpaidQuery);
        $nextUnpaidStats = $this->unpaidVisaStatsForAccountQuery(clone $base);

        $byWps = [];
        foreach ($wpsOptions as $wpsValue => $wpsLabel) {
            $wpsQuery = clone $base;
            $this->applyVisaAccountWpsValueFilter($wpsQuery, (string) $wpsValue);
            $byWps[(string) $wpsValue] = [
                'label' => (string) $wpsLabel,
                'count' => $this->countDistinctVisaAccountPersons($wpsQuery),
                'unpaid_amount' => $this->unpaidVisaStatsForAccountQuery($wpsQuery)['amount'],
            ];
        }

        return [
            'next_unpaid' => $nextUnpaid,
            'next_unpaid_amount' => $nextUnpaidStats['amount'],
            'next_unpaid_documents' => $nextUnpaidStats['documents'],
            'by_wps' => $byWps,
            'by_category' => $byCategory,
            'by_category_unpaid_amount' => $byCategoryUnpaidAmount,
        ];
    }

    /**
     * Unpaid visa expense amount + document count linked to the given expense accounts.
     *
     * @return array{amount: float, documents: int}
     */
    private function unpaidVisaStatsForAccountQuery($accountQuery): array
    {
        $accounts = (clone $accountQuery)->reorder()->get(['id', 'rider_id', 'renewal_category_id']);
        if ($accounts->isEmpty()) {
            return ['amount' => 0.0, 'documents' => 0];
        }

        $ids = $accounts->pluck('id')->map(static fn ($id) => (int) $id)->all();
        $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();
        $defaultCategoryId = (int) VisaRenewalCategoryService::defaultCategory()->id;
        $riderCategoryKeys = [];
        foreach ($accounts as $account) {
            if ($account->rider_id === null) {
                continue;
            }
            $catId = (int) ($account->renewal_category_id ?? $defaultCategoryId);
            $riderCategoryKeys[(int) $account->rider_id . ':' . $catId] = true;
        }

        $query = visa_expenses::query()
            ->whereNull('deleted_at')
            ->where('payment_status', 'unpaid')
            ->where(function ($outer) use ($ids, $headId, $riderCategoryKeys) {
                $outer->whereIn('expense_account_id', $ids);
                if ($headId !== null && $riderCategoryKeys !== []) {
                    $outer->orWhere(function ($q2) use ($headId, $riderCategoryKeys) {
                        $q2->where('expense_account_id', $headId)
                            ->where(function ($q3) use ($riderCategoryKeys) {
                                foreach (array_keys($riderCategoryKeys) as $key) {
                                    [$riderId, $catId] = array_map('intval', explode(':', $key, 2));
                                    $q3->orWhere(function ($q4) use ($riderId, $catId) {
                                        $q4->where('rider_id', $riderId)
                                            ->where('renewal_category_id', $catId);
                                    });
                                }
                            });
                    });
                }
            });

        return [
            'amount' => (float) (clone $query)->sum('amount'),
            'documents' => (int) (clone $query)->count(),
        ];
    }

    /**
     * Count unique people (rider/employee) represented by visa expense accounts.
     */
    private function countDistinctVisaAccountPersons($query): int
    {
        $ea = (new ExpenseAccount)->getTable();

        return (int) (clone $query)->reorder()->toBase()
            ->selectRaw(
                "COUNT(DISTINCT CASE WHEN {$ea}.employee_id IS NOT NULL THEN CONCAT('emp:', {$ea}.employee_id) ELSE CONCAT('rider:', COALESCE({$ea}.rider_id, 0)) END) as aggregate"
            )
            ->value('aggregate');
    }

    /**
     * Paginate one latest account per person (matches table / export grouping).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function paginateVisaAccountsByPerson($query, array $paginationParams): LengthAwarePaginator
    {
        $accounts = (clone $query)->with(['rider', 'employee', 'renewalCategory'])->get();
        $favoriteRiderIds = array_map('intval', auth()->user()->favorite_rider_ids ?? []);
        $favoriteEmployeeIds = array_map('intval', auth()->user()->favorite_employee_ids ?? []);
        $latestByPerson = $accounts
            ->groupBy(fn ($r) => $r->employee_id ? 'emp:' . $r->employee_id : 'rider:' . $r->rider_id)
            ->map(fn (Collection $personAccounts) => VisaRenewalCategoryService::latestAccountForPerson($personAccounts->first()))
            ->values()
            ->sort(function ($a, $b) use ($favoriteRiderIds, $favoriteEmployeeIds) {
                $aFav = $a->employee_id
                    ? in_array((int) $a->employee_id, $favoriteEmployeeIds, true)
                    : in_array((int) $a->rider_id, $favoriteRiderIds, true);
                $bFav = $b->employee_id
                    ? in_array((int) $b->employee_id, $favoriteEmployeeIds, true)
                    : in_array((int) $b->rider_id, $favoriteRiderIds, true);
                if ($aFav !== $bFav) {
                    return $aFav ? -1 : 1;
                }

                return (int) $b->id <=> (int) $a->id;
            })
            ->values();

        $total = $latestByPerson->count();
        $perPage = ! empty($paginationParams['is_all'])
            ? max($total, 1)
            : max(1, (int) ($paginationParams['per_page_numeric'] ?? 50));
        $page = max(1, (int) request()->input('page', 1));
        $items = $latestByPerson->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
                'pageName' => 'page',
            ]
        );
    }

    /**
     * Base visa expense accounts listing query (filters except top-bar status cards).
     */
    private function buildVisaAccountsIndexQuery(Request $request)
    {
        $userBranches = app('user_branches');
        $query = ExpenseAccount::query()
            ->visa()
            ->with(['rider', 'employee', 'renewalCategory'])
            ->orderByDesc('id');

        if (!auth()->user()->isAdmin()) {
            if (!empty($userBranches)) {
                $query->where(function ($outer) use ($userBranches) {
                    $outer->where(function ($q) use ($userBranches) {
                        $q->whereNotNull('rider_id')
                            ->whereHas('rider', function ($rq) use ($userBranches) {
                                $rq->whereIn('branch_id', $userBranches)->orWhereNull('branch_id');
                            });
                    })->orWhere(function ($q) use ($userBranches) {
                        $q->whereNotNull('employee_id')
                            ->whereHas('employee', function ($eq) use ($userBranches) {
                                $eq->whereIn('branch_id', $userBranches)->orWhereNull('branch_id');
                            });
                    });
                });
            } else {
                $query->where(function ($outer) {
                    $outer->where(function ($q) {
                        $q->whereNotNull('rider_id')
                            ->whereHas('rider', function ($rq) {
                                $rq->whereNull('branch_id');
                            });
                    })->orWhere(function ($q) {
                        $q->whereNotNull('employee_id')
                            ->whereHas('employee', function ($eq) {
                                $eq->whereNull('branch_id');
                            });
                    });
                });
            }
        }

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('quick_search')) {
            $term = trim((string) $request->quick_search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', '%' . $term . '%')
                    ->orWhereHas('rider', function ($qr) use ($term) {
                        $qr->where('name', 'like', '%' . $term . '%')
                            ->orWhere('rider_id', 'like', '%' . $term . '%')
                            ->orWhere('person_code', 'like', '%' . $term . '%');
                    })
                    ->orWhereHas('employee', function ($qe) use ($term) {
                        $qe->where('name', 'like', '%' . $term . '%')
                            ->orWhere('employee_id', 'like', '%' . $term . '%')
                            ->orWhere('person_code', 'like', '%' . $term . '%');
                    });
            });
        }

        $this->applyVisaAccountsSidebarFilters($query, $request);

        return $query;
    }

    /**
     * Sidebar filters (person status, visa category, WPS). Top-card payment/status stay in applyVisaAccountsTopFilters.
     */
    private function applyVisaAccountsSidebarFilters($query, Request $request): void
    {
        if ($request->filled('renewal_category_id')) {
            $query->where('renewal_category_id', (int) $request->renewal_category_id);
        }

        if ($request->filled('wps')) {
            $this->applyVisaAccountWpsValueFilter($query, (string) $request->wps);
        }

        if (! $request->filled('person_status')) {
            return;
        }

        $personStatus = strtolower(trim((string) $request->person_status));
        $bikesTable = (new Bikes)->getTable();

        if ($personStatus === 'employee') {
            $query->whereNotNull('employee_id');

            return;
        }

        if (! in_array($personStatus, ['active', 'inactive'], true)) {
            return;
        }

        $query->whereNotNull('rider_id')->whereNull('employee_id');

        $activeBikeExists = function ($sub) use ($bikesTable) {
            $sub->select(DB::raw(1))
                ->from($bikesTable)
                ->whereColumn($bikesTable . '.rider_id', 'expense_accounts.rider_id')
                ->where($bikesTable . '.warehouse', 'Active');
            if (Schema::hasColumn($bikesTable, 'company_id')
                && CompanyContext::shouldApplyScope()
                && CompanyContext::id() !== null) {
                $sub->where($bikesTable . '.company_id', CompanyContext::id());
            }
        };

        if ($personStatus === 'active') {
            $query->whereExists($activeBikeExists);
        } else {
            $query->whereNotExists($activeBikeExists);
        }
    }

    private function applyVisaAccountsTopFilters($query, Request $request): void
    {
        $visaStatusFilterModel = null;
        if ($request->filled('visa_status_id')) {
            $visaStatusFilterModel = VisaStatus::find($request->visa_status_id);
        }

        if ($request->filled('payment_status')) {
            $status = $request->payment_status;
            if ($visaStatusFilterModel && in_array($status, ['paid', 'unpaid'], true)) {
                $this->applyExpenseAccountMatchesVisaExpense($query, function ($sub) use ($visaStatusFilterModel, $status) {
                    $sub->where('ve.visa_status', $visaStatusFilterModel->name)
                        ->where('ve.payment_status', $status);
                });
            } elseif (!$visaStatusFilterModel) {
                if ($status === 'paid') {
                    $this->applyExpenseAccountMatchesVisaExpense($query, function ($sub) {
                        $sub->whereRaw('1 = 1');
                    });
                    $query->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('visa_expenses as ve')
                            ->whereNull('ve.deleted_at')
                            ->where('ve.payment_status', 'unpaid')
                            ->where(function ($link) {
                                $link->whereColumn('ve.expense_account_id', 'expense_accounts.id');
                                $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();
                                if ($headId !== null) {
                                    $link->orWhere(function ($l2) use ($headId) {
                                        $l2->where('ve.expense_account_id', $headId)
                                            ->whereColumn('ve.rider_id', 'expense_accounts.rider_id')
                                            ->whereColumn('ve.renewal_category_id', 'expense_accounts.renewal_category_id');
                                    });
                                }
                            });
                        $this->applyVisaExpenseCompanyScopeForVeAlias($sub);
                    });
                } elseif ($status === 'unpaid') {
                    $this->applyExpenseAccountMatchesVisaExpense($query, function ($sub) {
                        $sub->where('ve.payment_status', 'unpaid');
                    });
                }
            }
        } elseif ($visaStatusFilterModel) {
            $this->applyExpenseAccountMatchesVisaExpense($query, function ($sub) use ($visaStatusFilterModel) {
                $sub->where('ve.visa_status', $visaStatusFilterModel->name);
            });
        }
    }

    /**
     * Paid/unpaid account counts per top visa status — 2 queries instead of 2N.
     *
     * @param  \Illuminate\Support\Collection<int, VisaStatus>  $visaStatuses
     * @return array<int, array{paid: int, unpaid: int}>
     */
    private function buildVisaStatusSliderCounts($sliderBaseQuery, $visaStatuses): array
    {
        $out = [];
        foreach ($visaStatuses as $vs) {
            $out[(int) $vs->id] = ['paid' => 0, 'unpaid' => 0];
        }
        if ($visaStatuses->isEmpty()) {
            return $out;
        }

        $accounts = (clone $sliderBaseQuery)->get(['id', 'rider_id', 'renewal_category_id']);
        if ($accounts->isEmpty()) {
            return $out;
        }

        $accountIds = $accounts->pluck('id')->map(fn ($id) => (int) $id)->all();
        $accountIdSet = array_flip($accountIds);
        $pairToAccountIds = [];
        foreach ($accounts as $account) {
            $key = ((int) $account->rider_id) . '|' . ((int) $account->renewal_category_id);
            $pairToAccountIds[$key][] = (int) $account->id;
        }

        $nameToId = [];
        foreach ($visaStatuses as $vs) {
            $name = trim((string) $vs->name);
            if ($name !== '') {
                $nameToId[$name] = (int) $vs->id;
            }
        }
        if ($nameToId === []) {
            return $out;
        }

        $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();
        $expenses = visa_expenses::query()
            ->whereNull('deleted_at')
            ->whereIn('visa_status', array_keys($nameToId))
            ->whereIn('payment_status', ['paid', 'unpaid'])
            ->where(function ($q) use ($accountIds, $headId) {
                $q->whereIn('expense_account_id', $accountIds);
                if ($headId !== null) {
                    $q->orWhere('expense_account_id', $headId);
                }
            })
            ->get(['expense_account_id', 'rider_id', 'renewal_category_id', 'visa_status', 'payment_status']);

        $sets = [];
        foreach ($expenses as $ve) {
            $statusId = $nameToId[trim((string) $ve->visa_status)] ?? null;
            if ($statusId === null) {
                continue;
            }
            $payment = (string) $ve->payment_status;
            if (!in_array($payment, ['paid', 'unpaid'], true)) {
                continue;
            }

            $matched = [];
            $eaId = (int) $ve->expense_account_id;
            if (isset($accountIdSet[$eaId])) {
                $matched[] = $eaId;
            } elseif ($headId !== null && $eaId === (int) $headId) {
                $key = ((int) $ve->rider_id) . '|' . ((int) $ve->renewal_category_id);
                foreach ($pairToAccountIds[$key] ?? [] as $aid) {
                    $matched[] = $aid;
                }
            }

            foreach ($matched as $aid) {
                $sets[$statusId][$payment][$aid] = true;
            }
        }

        foreach ($sets as $statusId => $byPay) {
            $out[$statusId]['paid'] = count($byPay['paid'] ?? []);
            $out[$statusId]['unpaid'] = count($byPay['unpaid'] ?? []);
        }

        return $out;
    }

    /**
     * Earliest unpaid visa expense per expense account on this results page (one query).
     *
     * @param  \Illuminate\Contracts\Pagination\Paginator|\Illuminate\Support\Collection|array  $paginatorOrCollection
     * @return array<int, \App\Models\visa_expenses>
     */
    private function mapNextUnpaidVisaExpensesForPage($paginatorOrCollection): array
    {
        $items = $paginatorOrCollection instanceof \Illuminate\Contracts\Pagination\Paginator
            ? collect($paginatorOrCollection->items())
            : collect($paginatorOrCollection);

        if ($items->isEmpty()) {
            return [];
        }

        $ids = $items->pluck('id')->map(static fn($id) => (int) $id)->all();
        $defaultCategoryId = (int) VisaRenewalCategoryService::defaultCategory()->id;
        $riderCategoryToEaId = [];
        foreach ($items as $accountRow) {
            if ($accountRow->rider_id === null) {
                continue;
            }
            $catId = (int) ($accountRow->renewal_category_id ?? $defaultCategoryId);
            $riderCategoryToEaId[(int) $accountRow->rider_id . ':' . $catId] = (int) $accountRow->id;
        }

        $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();

        $unpaidRows = visa_expenses::query()
            ->where('payment_status', 'unpaid')
            ->where(function ($q) use ($ids, $riderCategoryToEaId, $headId, $defaultCategoryId) {
                $q->whereIn('expense_account_id', $ids);
                if ($headId !== null) {
                    $q->orWhere(function ($q2) use ($riderCategoryToEaId, $headId, $defaultCategoryId) {
                        $q2->where('expense_account_id', $headId);
                        if (!empty($riderCategoryToEaId)) {
                            $q2->where(function ($q3) use ($riderCategoryToEaId, $defaultCategoryId) {
                                foreach ($riderCategoryToEaId as $key => $eaId) {
                                    [$riderId, $catId] = array_map('intval', explode(':', $key, 2));
                                    $q3->orWhere(function ($q4) use ($riderId, $catId, $defaultCategoryId) {
                                        $q4->where('rider_id', $riderId)
                                            ->where('renewal_category_id', $catId ?: $defaultCategoryId);
                                    });
                                }
                            });
                        }
                    });
                }
            })
            ->orderByRaw('CASE WHEN date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('date', 'asc')
            ->orderBy('billing_month', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $nextByEaId = [];
        foreach ($unpaidRows as $ve) {
            $eaId = null;
            $veEa = (int) $ve->expense_account_id;
            if (in_array($veEa, $ids, true)) {
                $eaId = $veEa;
            } elseif ($veEa === $headId && $ve->rider_id !== null) {
                $catId = (int) ($ve->renewal_category_id ?? $defaultCategoryId);
                $key = (int) $ve->rider_id . ':' . $catId;
                if (isset($riderCategoryToEaId[$key])) {
                    $eaId = $riderCategoryToEaId[$key];
                }
            }
            if ($eaId === null || isset($nextByEaId[$eaId])) {
                continue;
            }
            $nextByEaId[$eaId] = $ve;
        }

        return $nextByEaId;
    }

    /**
     * Visa expenses with expiry_date on or before today + $withinDays (inclusive), per expense account on this page.
     * Returns all matching documents per account (soonest first). Same account linkage as {@see mapNextUnpaidVisaExpensesForPage()}.
     *
     * @param  \Illuminate\Contracts\Pagination\Paginator|\Illuminate\Support\Collection|array  $paginatorOrCollection
     * @return array<int, list<\App\Models\visa_expenses>>
     */
    private function mapUrgentVisaExpiryForPage($paginatorOrCollection, int $withinDays = 10): array
    {
        if (!Schema::hasColumn((new visa_expenses)->getTable(), 'expiry_date')) {
            return [];
        }

        $items = $paginatorOrCollection instanceof \Illuminate\Contracts\Pagination\Paginator
            ? collect($paginatorOrCollection->items())
            : collect($paginatorOrCollection);

        if ($items->isEmpty()) {
            return [];
        }

        $ids = $items->pluck('id')->map(static fn($id) => (int) $id)->all();
        $defaultCategoryId = (int) VisaRenewalCategoryService::defaultCategory()->id;
        $riderCategoryToEaId = [];
        foreach ($items as $accountRow) {
            if ($accountRow->rider_id === null) {
                continue;
            }
            $catId = (int) ($accountRow->renewal_category_id ?? $defaultCategoryId);
            $riderCategoryToEaId[(int) $accountRow->rider_id . ':' . $catId] = (int) $accountRow->id;
        }

        $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();
        $threshold = now()->addDays($withinDays)->startOfDay();

        $rows = visa_expenses::query()
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $threshold)
            ->where(function ($q) use ($ids, $riderCategoryToEaId, $headId, $defaultCategoryId) {
                $q->whereIn('expense_account_id', $ids);
                if ($headId !== null) {
                    $q->orWhere(function ($q2) use ($riderCategoryToEaId, $headId, $defaultCategoryId) {
                        $q2->where('expense_account_id', $headId);
                        if (!empty($riderCategoryToEaId)) {
                            $q2->where(function ($q3) use ($riderCategoryToEaId, $defaultCategoryId) {
                                foreach ($riderCategoryToEaId as $key => $eaId) {
                                    [$riderId, $catId] = array_map('intval', explode(':', $key, 2));
                                    $q3->orWhere(function ($q4) use ($riderId, $catId, $defaultCategoryId) {
                                        $q4->where('rider_id', $riderId)
                                            ->where('renewal_category_id', $catId ?: $defaultCategoryId);
                                    });
                                }
                            });
                        }
                    });
                }
            })
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $byEaId = [];
        foreach ($rows as $ve) {
            $eaId = null;
            $veEa = (int) $ve->expense_account_id;
            if (in_array($veEa, $ids, true)) {
                $eaId = $veEa;
            } elseif ($veEa === $headId && $ve->rider_id !== null) {
                $catId = (int) ($ve->renewal_category_id ?? $defaultCategoryId);
                $key = (int) $ve->rider_id . ':' . $catId;
                if (isset($riderCategoryToEaId[$key])) {
                    $eaId = $riderCategoryToEaId[$key];
                }
            }
            if ($eaId === null) {
                continue;
            }
            $byEaId[$eaId][] = $ve;
        }

        return $byEaId;
    }

    /**
     * Top-bar cards: VisaStatus rows matching active erp_module_top_* options (by name).
     *
     * @return \Illuminate\Support\Collection<int, VisaStatus>
     */
    private function resolveVisaExpenseTopStatuses()
    {
        $categories = app(TopBarListingService::class)->categoriesForListing('visa_expense');

        $optionNames = [];
        foreach ($categories as $category) {
            foreach ($category->options as $option) {
                $name = trim((string) ($option->name ?? ''));
                if ($name === '') {
                    continue;
                }
                $optionNames[] = $name;
            }
        }

        $optionNames = array_values(array_unique($optionNames));
        if ($optionNames === []) {
            return collect();
        }

        // Top-bar options are independent of ticket active/inactive: deactivated
        // tickets may still have historical expenses and should keep showing stats.
        $byName = VisaStatus::query()
            ->with('renewalCategories')
            ->whereIn('name', $optionNames)
            ->get()
            ->keyBy(fn ($status) => trim((string) $status->name));

        return collect($optionNames)
            ->map(fn ($name) => $byName->get($name))
            ->filter()
            ->values();
    }

    /**
     * Correlate visa_expenses to expense_accounts the same way as generatentries:
     * direct expense_account_id = expense_accounts.id, or legacy head-account id + rider match.
     */
    private function applyExpenseAccountMatchesVisaExpense($expenseAccountQuery, callable $constraintsOnVeSubquery): void
    {
        $headId = VisaRenewalCategoryService::visaExpenseHeadAccountId();
        $expenseAccountQuery->whereExists(function ($sub) use ($constraintsOnVeSubquery, $headId) {
            $sub->select(DB::raw(1))
                ->from('visa_expenses as ve')
                ->whereNull('ve.deleted_at')
                ->where(function ($link) use ($headId) {
                    $link->whereColumn('ve.expense_account_id', 'expense_accounts.id');
                    if ($headId !== null) {
                        $link->orWhere(function ($l2) use ($headId) {
                            $l2->where('ve.expense_account_id', $headId)
                                ->whereColumn('ve.rider_id', 'expense_accounts.rider_id')
                                ->whereColumn('ve.renewal_category_id', 'expense_accounts.renewal_category_id');
                        });
                    }
                });
            $constraintsOnVeSubquery($sub);
            $this->applyVisaExpenseCompanyScopeForVeAlias($sub);
        });
    }

    private function applyVisaExpenseCompanyScopeForVeAlias($subquery): void
    {
        if (!Schema::hasColumn((new visa_expenses)->getTable(), 'company_id')) {
            return;
        }
        if (!CompanyContext::shouldApplyScope()) {
            return;
        }
        $cid = CompanyContext::id();
        if ($cid === null) {
            return;
        }
        $subquery->where('ve.company_id', $cid);
    }

    private function visaPersonTypeAllowed(string $personType): bool
    {
        return in_array(strtolower($personType), CompanyModuleVisibility::simAssignTargets(), true);
    }

    /**
     * Rider/employee choices for create-account UI based on company module access.
     *
     * @return array{personTargets: list<string>, allowPersonTypeSelection: bool, defaultPersonType: string}
     */
    private function visaPersonTypeFormState(): array
    {
        $personTargets = CompanyModuleVisibility::simAssignTargets();
        $allowPersonTypeSelection = count($personTargets) >= 2;

        if ($personTargets === []) {
            $defaultPersonType = '';
        } elseif (count($personTargets) === 1) {
            $defaultPersonType = $personTargets[0];
        } elseif (in_array('rider', $personTargets, true)) {
            $defaultPersonType = 'rider';
        } else {
            $defaultPersonType = $personTargets[0];
        }

        return [
            'personTargets' => $personTargets,
            'allowPersonTypeSelection' => $allowPersonTypeSelection,
            'defaultPersonType' => $defaultPersonType,
        ];
    }

    public function accountcreate(Request $request, $company_slug)
    {
        if (!VisaExpenseAccess::canManageAccounts('create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'person_key' => ['required', 'string', 'regex:/^(rider|employee):\d+$/'],
            'renewal_category_id' => 'required|exists:visa_renewal_categories,id',
        ]);

        [$personType, $personId] = explode(':', $request->person_key, 2);
        $personId = (int) $personId;
        if (! $this->visaPersonTypeAllowed($personType)) {
            Flash::error('You do not have access to create visa expense accounts for this person type.');
            return redirect()->back()->withInput();
        }
        $categoryId = (int) $request->renewal_category_id;
        $category = VisaRenewalCategoryService::findActive($categoryId);

        if (!$category) {
            Flash::error('The selected renewal category is not active.');
            return redirect()->back()->withInput();
        }

        if (VisaRenewalCategoryService::accountForPersonCategory($personType, $personId, $categoryId)) {
            Flash::error('A visa expense account already exists for this ' . $personType . ' in the "' . $category->name . '" category.');
            return redirect()->back()->withInput();
        }

        if (!VisaRenewalCategoryService::canCreateAccountForPersonCategory($personType, $personId, $categoryId)) {
            // Either the category is inactive or an account already exists for this person+category.
            $existing = VisaRenewalCategoryService::accountForPersonCategory($personType, $personId, $categoryId);
            if ($existing) {
                Flash::error('A visa expense account for "' . $category->name . '" already exists for this ' . $personType . '.');
            } else {
                Flash::error('Cannot create a visa expense account for "' . $category->name . '". The category may be inactive.');
            }
            return redirect()->back()->withInput();
        }

        if ($personType === 'employee') {
            $person = Employee::findOrFail($personId);
            $personName = $person->name;
            $branchId = $person->branch_id;
            $ledgerAccountId = $person->account_id;
            $personFields = [
                'rider_id' => null,
                'employee_id' => $person->id,
            ];
            $refPrefix = 'VS-E' . $person->id;
        } else {
            $person = Riders::findOrFail($personId);
            $personName = $person->name;
            $branchId = $person->branch_id;
            $ledgerAccountId = $person->account_id;
            $personFields = [
                'rider_id' => $person->id,
                'employee_id' => null,
            ];
            $refPrefix = 'VS-' . $person->id;
        }

        $activeStatuses = collect();
        DB::beginTransaction();
        try {
            if ($ledgerAccountId && ExpenseAccount::query()->visa()->where('account_id', $ledgerAccountId)->exists()) {
                $ledgerAccountId = null;
            }

            $expenseAccount = ExpenseAccount::create(array_merge($personFields, [
                'name' => $personName . ' - ' . $category->name,
                'module' => ExpenseAccount::MODULE_VISA,
                'renewal_category_id' => $categoryId,
                'branch_id' => $branchId,
                'account_id' => $ledgerAccountId,
                'company_id' => auth()->user()->company_id ?? null,
            ]));

            $activeStatuses = VisaRenewalCategoryService::activeStatusesForCategory($categoryId);

            foreach ($activeStatuses as $status) {
                $amount = (float) ($status->default_fee ?? 0);
                visa_expenses::create(array_merge($personFields, [
                    'branch_id' => $branchId,
                    'trans_date' => Carbon::today()->format('Y-m-d'),
                    'trans_code' => Account::trans_code(),
                    'date' => Carbon::today()->format('Y-m-d'),
                    'expense_account_id' => $expenseAccount->id,
                    'renewal_category_id' => $categoryId,
                    'visa_status' => $status->name,
                    'detail' => $status->description ?? ('Auto-generated from active visa status: ' . $status->name),
                    'reference_number' => $refPrefix . '-' . $status->id . '-' . $categoryId,
                    'billing_month' => Carbon::today()->startOfMonth()->format('Y-m-d'),
                    'amount' => $amount,
                    'payment_status' => 'unpaid',
                ]));
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Flash::error('Error creating visa expense account: ' . $e->getMessage());
            return redirect()->back();
        }

        $successMessage = 'Visa expense account created for ' . $category->name . ' and tickets generated for that category only.';
        if ($activeStatuses->isEmpty()) {
            $successMessage = 'Visa expense account created for ' . $category->name . '. No tickets were generated because this category has no visa statuses yet.';
        }
        $successMessage .= ' Create an installment plan manually from the account page when ready.';
        Flash::success($successMessage);

        return redirect()->back();
    }

    public function eligibleRenewalCategories(Request $request, $company_slug, $personType, $personId)
    {
        $personType = strtolower((string) $personType);
        abort_unless(in_array($personType, ['rider', 'employee'], true), 404);
        abort_unless($this->visaPersonTypeAllowed($personType), 403);

        $categories = VisaRenewalCategoryService::creatableCategoriesForPerson($personType, (int) $personId);

        return response()->json([
            'categories' => $categories->map(static fn($c) => [
                'id' => (int) $c->id,
                'name' => $c->name,
            ])->values(),
        ]);
    }

    public function editaccount(Request $request)
    {
        if (!VisaExpenseAccess::canManageAccounts('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'id' => 'required|exists:expense_accounts,id',
            'person_key' => ['required', 'string', 'regex:/^(rider|employee):\d+$/'],
        ]);

        [$personType, $personId] = explode(':', $request->person_key, 2);
        $personId = (int) $personId;
        if (! $this->visaPersonTypeAllowed($personType)) {
            Flash::error('You do not have access to assign this person type.');
            return redirect()->back()->withInput();
        }
        $account = ExpenseAccount::query()->visa()->with('renewalCategory')->findOrFail($request->id);

        if ($personType === 'employee') {
            $person = Employee::findOrFail($personId);
            $account->employee_id = $person->id;
            $account->rider_id = null;
            $suffix = $account->renewalCategory?->name;
            $account->name = $person->name . ($suffix ? ' - ' . $suffix : '');
            $account->branch_id = $person->branch_id;
        } else {
            $person = Riders::findOrFail($personId);
            $account->rider_id = $person->id;
            $account->employee_id = null;
            $suffix = $account->renewalCategory?->name;
            $account->name = $person->name . ($suffix ? ' - ' . $suffix : '');
            $account->branch_id = $person->branch_id;
        }

        $account->module = ExpenseAccount::MODULE_VISA;
        $account->save();

        Flash::success('Visa expense account updated successfully.');
        return redirect()->back();
    }

    public function deleteaccount($company_slug, $id)
    {
        if (!VisaExpenseAccess::canManageAccounts('delete')) {
            abort(403, 'Unauthorized action.');
        }

        $account = ExpenseAccount::query()->visa()->findOrFail($id);

        $hasInstallments = visa_installment_plan::where('rider_id', $id)->exists();
        $extraBlock = $hasInstallments
            ? 'Cannot delete account. Installment Plan entries exist for this account.'
            : null;

        $categoryId = $account->renewal_category_id
            ? (int) $account->renewal_category_id
            : (int) VisaRenewalCategoryService::defaultCategory()->id;

        return $this->destroyExpenseAccount(
            $account,
            visa_expenses::class,
            'Cannot delete account. Paid Visa Expense tickets exist against this account. Reverse those payments first.',
            $extraBlock,
            function (ExpenseAccount $expenseAccount) use ($categoryId) {
                return VisaRenewalCategoryService::expensesForAccountQuery(
                    (int) $expenseAccount->id,
                    $expenseAccount->rider_id ? (int) $expenseAccount->rider_id : null,
                    $categoryId
                );
            }
        );
    }

    public function generatentries(Request $request, $company_slug, $id)
    {
        if (!auth()->check()) {
            return redirect()->to(CompanyAuthRedirect::url($request))->with('error', 'Please log in to access this page.');
        }

        if (!VisaExpenseAccess::canManageEntries('view')
            && !VisaExpenseAccess::canManageInstallments('view')
            && !VisaExpenseAccess::canManageAccounts('view')) {
            abort(403, 'Unauthorized action.');
        }

        $account = ExpenseAccount::query()->visa()->with(['rider', 'employee', 'renewalCategory'])->where('id', $id)->firstOrFail();

        return $this->renderVisaAccountEntries($request, $account);
    }

    /**
     * Open a rider/employee Visa Expense page using the same rider-profile layout
     * and Visa / License tabs as generatentries().
     *
     * Lists one logical "Visa Account" per person; category accounts (New Visa,
     * 1st Renewal, …) are switched via the Switch pills while staying on this URL.
     *
     * Route: GET VisaExpense/rider/{riderId}?type=rider|employee&account_id=
     */
    public function showForRider(Request $request, $company_slug, $riderId)
    {
        if (!auth()->check()) {
            return redirect()->to(CompanyAuthRedirect::url($request))
                ->with('error', 'Please log in to access this page.');
        }

        if (!VisaExpenseAccess::visibleInRiderTab()) {
            abort(403, 'Unauthorized action.');
        }

        $type       = $request->query('type', 'rider');
        $isEmployee = $type === 'employee';

        $accounts = ExpenseAccount::query()
            ->visa()
            ->with(['rider', 'employee', 'renewalCategory'])
            ->when($isEmployee, fn ($q) => $q->where('employee_id', (int) $riderId))
            ->when(!$isEmployee, fn ($q) => $q->where('rider_id', (int) $riderId))
            ->orderBy('id')
            ->get();

        if ($accounts->isEmpty()) {
            abort(404, 'No visa accounts found for this person.');
        }

        // Optional account_id picks which renewal category is active
        $selectedId = (int) $request->query('account_id', 0);
        $account = $selectedId
            ? ($accounts->firstWhere('id', $selectedId) ?? $accounts->first())
            : $accounts->first();

        // Reuse the exact same detail page as generatentries (rider profile + tabs)
        $request->merge([]); // keep filters from query string
        return $this->renderVisaAccountEntries($request, $account, $accounts);
    }

    /**
     * Shared renderer for the Visa Expense detail page (profile sidebar + tabs).
     *
     * @param  \Illuminate\Support\Collection<int, ExpenseAccount>|null  $allPersonAccounts
     */
    protected function renderVisaAccountEntries(Request $request, ExpenseAccount $account, $allPersonAccounts = null)
    {
        $riderId = $account->rider_id ? (int) $account->rider_id : null;
        $activeRenewalCategory = VisaRenewalCategoryService::resolveCategoryForAccount($account);
        $activeCategoryId = (int) $activeRenewalCategory->id;

        $this->checkAndAutoMarkInstallments($account);

        // All categories for this person (for Switch tabs); exclude current for sibling list
        if ($allPersonAccounts !== null) {
            $siblingAccounts = $allPersonAccounts->where('id', '!=', $account->id)->values();
            $visaCategoryAccounts = $allPersonAccounts;
        } else {
            $siblingAccounts = VisaRenewalCategoryService::siblingAccountsForPerson($account, (int) $account->id);
            $visaCategoryAccounts = collect([$account])->merge($siblingAccounts)->sortBy('id')->values();
        }

        $canAddExpense = true;
        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = VisaRenewalCategoryService::expensesForAccountQuery((int) $account->id, $riderId, $activeCategoryId)
            ->with('vouchers')
            ->orderBy('id', 'asc');

        if ($request->has('trans_date') && !empty($request->trans_date)) {
            $query->where('trans_date', \Carbon\Carbon::createFromFormat('Y-m-d', $request->trans_date));
        }
        if ($request->has('trans_code') && !empty($request->trans_code)) {
            $query->where('trans_code', $request->trans_code);
        }
        if ($request->filled('date')) {
            $query->where('date', '<=', \Carbon\Carbon::createFromFormat('Y-m-d', $request->date));
        }
        if ($request->has('visa_status') && !empty($request->visa_status)) {
            $query->where('visa_status', $request->visa_status);
        }
        if ($request->has('payment_status') && !empty($request->payment_status)) {
            $query->where('payment_status', $request->payment_status);
        }

        $data = $this->applyPagination($query, $paginationParams);

        $installmentQuery = visa_installment_plan::query()
            ->with(['vouchers', 'installmentTransactions'])
            ->orderBy('date', 'asc');
        $this->applyInstallmentRiderScope($installmentQuery, $account);
        $installmentData = $this->applyPagination($installmentQuery, $paginationParams);
        $installmentStats = $this->installmentPlanSummary($account);
        $linkedReceiptsById = $this->preloadInstallmentLinkedReceipts($installmentData);

        if ($request->ajax()) {
            $tableData = view('visa_expenses.table', [
                'data' => $data,
                'account' => $account,
            ])->render();
            return response()->json([
                'tableData' => $tableData,
                'paginationLinks' => $data->links('components.global-pagination')->render(),
            ]);
        }

        $overviewPersonId = $account->isEmployeeAccount()
            ? (int) $account->employee_id
            : (int) $account->rider_id;
        $overviewType = $account->isEmployeeAccount() ? 'employee' : 'rider';

        $viewData = [
            'data' => $data,
            'installmentData' => $installmentData,
            'installmentStats' => $installmentStats,
            'linkedReceiptsById' => $linkedReceiptsById,
            'account' => $account,
            'visaStatuses' => VisaRenewalCategoryService::activeStatusesForCategory($activeCategoryId),
            'activeRenewalCategory' => $activeRenewalCategory,
            'siblingAccounts' => $siblingAccounts,
            'visaCategoryAccounts' => $visaCategoryAccounts,
            'canAddExpense' => $canAddExpense,
            'visaRiderOverview' => true,
            'visaOverviewPersonId' => $overviewPersonId,
            'visaOverviewType' => $overviewType,
        ];

        $viewData = array_merge($viewData, $this->licenseExpenseSectionDataForRider($request, $riderId));

        if ($account->isEmployeeAccount()) {
            $employee = $account->employee
                ?? \App\Models\Employee::findOrFail((int) $account->employee_id);
            $viewData['riders'] = $employee;
            $viewData['employee'] = $employee;
            return view('visa_expenses.index_employee', $viewData);
        }

        $viewData['riders'] = $account->rider ?? Riders::findOrFail($riderId);
        return view('visa_expenses.index', $viewData);
    }

    /**
     * License Expense panel shown under Visa Installments on the visa entries page.
     *
     * @return array<string, mixed>
     */
    protected function licenseExpenseSectionDataForRider(Request $request, ?int $riderId): array
    {
        $empty = [
            'showLicenseExpenseSection' => false,
            'licenseAccount' => null,
            'licenseExpenseData' => collect(),
            'licenseExpenseTotals' => [
                'unpaid_amount' => 0,
                'paid_amount' => 0,
                'unpaid_count' => 0,
                'paid_count' => 0,
            ],
            'activeLicenseCategory' => null,
            'licenseSiblingAccounts' => collect(),
            'licenseCategoryAccounts' => collect(),
            'licInstallmentData'  => collect(),
            'licInstallmentStats' => ['unpaid_amount'=>0,'paid_amount'=>0,'paid_count'=>0,'unpaid_count'=>0],
            'licLinkedReceiptsById' => collect(),
        ];

        if (! $riderId
            || ! CompanyModuleVisibility::enabled('license_expense')
            || ! user_can('licenseexpense_view')
        ) {
            return $empty;
        }

        $licenseAccounts = ExpenseAccount::query()
            ->license()
            ->with('licenseCategory')
            ->where('rider_id', $riderId)
            ->orderBy('id')
            ->get();

        $selectedId = (int) $request->input('license_account_id');
        $licenseAccount = $selectedId > 0
            ? $licenseAccounts->firstWhere('id', $selectedId)
            : null;
        if (! $licenseAccount) {
            $licenseAccount = $licenseAccounts->first();
        }

        if (! $licenseAccount) {
            return $empty;
        }

        $activeLicenseCategory = LicenseCategoryService::resolveCategoryForAccount($licenseAccount);
        $categoryId = (int) $activeLicenseCategory->id;
        $expenseQuery = LicenseCategoryService::expensesForAccountQuery(
            (int) $licenseAccount->id,
            $riderId,
            $categoryId
        )->with('vouchers')->orderBy('id', 'asc');

        $licenseExpenseData = (clone $expenseQuery)->get();
        $totalsQuery = LicenseCategoryService::expensesForAccountQuery(
            (int) $licenseAccount->id,
            $riderId,
            $categoryId
        );

        $licInstallmentBase = license_installment_plan::query()->where('rider_id', (int) $licenseAccount->id);
        $licInstallmentData = (clone $licInstallmentBase)
            ->with(['vouchers', 'installmentTransactions'])
            ->orderBy('date', 'asc')
            ->get();
        $licLinkedReceiptsById = $this->preloadInstallmentLinkedReceipts($licInstallmentData);
        $licInstallmentStats = [
            'unpaid_amount' => (float) (clone $licInstallmentBase)
                ->whereIn('status', [
                    license_installment_plan::STATUS_PENDING,
                    license_installment_plan::STATUS_PARTIAL,
                ])
                ->selectRaw('COALESCE(SUM(GREATEST(amount - COALESCE(paid_amount, 0), 0)), 0) as outstanding')
                ->value('outstanding'),
            'paid_amount'   => (float) (clone $licInstallmentBase)->where('status', license_installment_plan::STATUS_PAID)->sum('amount')
                + (float) (clone $licInstallmentBase)->where('status', license_installment_plan::STATUS_PARTIAL)->sum('paid_amount'),
            'paid_count'    => (int)   (clone $licInstallmentBase)->where('status', license_installment_plan::STATUS_PAID)->count(),
            'unpaid_count'  => (int)   (clone $licInstallmentBase)->whereIn('status', [
                license_installment_plan::STATUS_PENDING,
                license_installment_plan::STATUS_PARTIAL,
            ])->count(),
        ];

        return [
            'showLicenseExpenseSection' => true,
            'licenseAccount' => $licenseAccount,
            'licenseExpenseData' => $licenseExpenseData,
            'licenseExpenseTotals' => [
                'unpaid_amount' => (float) (clone $totalsQuery)->where('payment_status', 'unpaid')->sum('amount'),
                'paid_amount' => (float) (clone $totalsQuery)->where('payment_status', 'paid')->sum('amount'),
                'unpaid_count' => (int) (clone $totalsQuery)->where('payment_status', 'unpaid')->count(),
                'paid_count' => (int) (clone $totalsQuery)->where('payment_status', 'paid')->count(),
            ],
            'activeLicenseCategory' => $activeLicenseCategory,
            'licenseSiblingAccounts' => $licenseAccounts->where('id', '!=', $licenseAccount->id)->values(),
            'licenseCategoryAccounts' => $licenseAccounts,
            'licInstallmentData'  => $licInstallmentData,
            'licInstallmentStats' => $licInstallmentStats,
            'licLinkedReceiptsById' => $licLinkedReceiptsById,
        ];
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($company_slug, $id)
    {
        if (!VisaExpenseAccess::canManageEntries('create')) {
            abort(403, 'Unauthorized action.');
        }

        $data = ExpenseAccount::query()->visa()->with('renewalCategory')->where('id', $id)->firstOrFail();
        $activeRenewalCategory = VisaRenewalCategoryService::resolveCategoryForAccount($data);
        $visaStatuses = VisaRenewalCategoryService::activeStatusesForCategory((int) $activeRenewalCategory->id);

        return view('visa_expenses.create', compact('data', 'visaStatuses', 'activeRenewalCategory'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (!VisaExpenseAccess::canManageEntries('create')) {
            abort(403, 'Unauthorized action.');
        }

        $expenseAccount = ExpenseAccount::query()->visa()->findOrFail($request->rider_id);
        $renewalCategoryId = (int) ($expenseAccount->renewal_category_id ?? VisaRenewalCategoryService::defaultCategory()->id);

        $validated = $request->validate([
            'rider_id'       => 'required|exists:expense_accounts,id',
            'visa_status'    => [
                'required',
                'string',
                'max:255',
                Rule::exists('visa_statuses', 'name')->where(function ($query) use ($renewalCategoryId) {
                    $query->where('is_active', 1)
                        ->whereNull('deleted_at')
                        ->whereExists(function ($sub) use ($renewalCategoryId) {
                            $sub->select(DB::raw(1))
                                ->from('visa_renewal_category_visa_status as vrcs')
                                ->whereColumn('vrcs.visa_status_id', 'visa_statuses.id')
                                ->where('vrcs.visa_renewal_category_id', $renewalCategoryId);
                        });
                    $companyId = CompanyContext::id();
                    if ($companyId !== null && Schema::hasColumn('visa_statuses', 'company_id')) {
                        $query->where('company_id', $companyId);
                    }
                }),
                Rule::unique('visa_expenses')->where(function ($query) use ($request, $renewalCategoryId) {
                    return $query->where('expense_account_id', $request->rider_id)
                        ->where('renewal_category_id', $renewalCategoryId)
                        ->whereNull('deleted_at');
                }),
            ],
            'billing_month'  => 'required|date_format:Y-m',
            'detail'         => 'nullable|string',
            'reference_number' => 'required|string|max:255',
            'amount'         => 'required|numeric|min:0',
            'attach_file'    => 'nullable|string|max:255',
        ], [
            'visa_status.exists' => 'The selected visa status does not belong to this visa category.',
            'visa_status.unique' => 'This visa status already has a ticket in this category.',
        ]);

        try {
            $trans_code = Account::trans_code();
            $billingMonth = $validated['billing_month'] . "-01";
            $trans_date = Carbon::today();
            $visaExpenses = visa_expenses::create([
                'rider_id'       => $expenseAccount->rider_id,
                'employee_id'    => $expenseAccount->employee_id,
                'expense_account_id' => $expenseAccount->id,
                'renewal_category_id' => $renewalCategoryId,
                'visa_status'    => $validated['visa_status'],
                'billing_month'  => $billingMonth,
                'date'           => $request->date,
                'amount'         => $request->amount,
                'payment_status' => 'unpaid',
                'detail'         => $validated['detail'],
                'reference_number' => $validated['reference_number'],
                'trans_date'     => $trans_date,
                'trans_code'     => $trans_code,
            ]);
            Flash::success('Visa Expenses added successfully ');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            Flash::error('Error: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }
    public function viewvoucher($company_slug, $id)
    {

        $data = visa_expenses::where('id', $id)->first();
        $accounts = ExpenseAccount::query()->visa()->with(['rider', 'employee'])->find($data->expense_account_id)
            ?? ExpenseAccount::query()
            ->visa()
            ->with(['rider', 'employee'])
            ->where(function ($q) use ($data) {
                if ($data->employee_id) {
                    $q->where('employee_id', $data->employee_id);
                } else {
                    $q->where('rider_id', $data->rider_id);
                }
            })
            ->when($data->renewal_category_id, fn($q) => $q->where('renewal_category_id', $data->renewal_category_id))
            ->orderBy('id')
            ->first();
        return view('visa_expenses.viewvoucher', compact('data', 'accounts'));
    }

    /**
     * Expense-voucher-style payment modal for an unpaid Visa Expense entry.
     */
    public function payForm(Request $request, $company_slug, $id)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $data = visa_expenses::findOrFail($id);

        if ($data->payment_status === 'paid') {
            return response(
                '<div class="alert alert-warning m-2 mb-0">This Visa Expense is already paid.</div>',
                200
            );
        }

        $accounts = ExpenseAccount::query()->visa()->with(['rider', 'employee'])->find($data->expense_account_id)
            ?? ExpenseAccount::query()
            ->visa()
            ->with(['rider', 'employee'])
            ->where(function ($q) use ($data) {
                if ($data->employee_id) {
                    $q->where('employee_id', $data->employee_id);
                } else {
                    $q->where('rider_id', $data->rider_id);
                }
            })
            ->when($data->renewal_category_id, fn($q) => $q->where('renewal_category_id', $data->renewal_category_id))
            ->orderBy('id')
            ->firstOrFail();

        $rider = $accounts->isEmployeeAccount()
            ? ($accounts->employee ?? Employee::find($accounts->employee_id))
            : ($accounts->rider ?? Riders::find($accounts->rider_id));

        $bankCashAccounts = $this->visaExpensePaymentAccountOptions();
        if ($bankCashAccounts->isEmpty()) {
            $bankCashAccounts = Accounts::bankAndCashDropdown()
                ->filter(static fn($label, $accId) => $accId !== '' && $accId !== null);
        }

        return view('visa_expenses.pay_form', [
            'formMode' => 'pay',
            'expense' => $data,
            'data' => $data,
            'accounts' => $accounts,
            'rider' => $rider,
            'bankCashAccounts' => $bankCashAccounts,
        ]);
    }

    public function payfine(Request $request)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'id' => 'required|exists:visa_expenses,id',
                'account' => 'required|exists:accounts,id',
                'payment_type' => 'required|integer|in:1,2,3,4',
                'expiry_date' => 'required|date',
                'date' => 'required|date',
                'billing_month' => 'required|date_format:Y-m',
                'amount' => 'required|numeric|min:0',
                'reference_number' => 'required|string|max:255',
                'narration' => 'nullable|string|max:255',
                'vat_percent' => 'nullable|numeric|min:0|max:100',
                'vat_amount' => 'nullable|numeric|min:0',
                'attach_file' => 'nullable|file|max:10240',
            ]);

            $expense = visa_expenses::findOrFail($validated['id']);
            $expenseAccount = ExpenseAccount::query()->visa()->find($expense->expense_account_id);
            if (!$expenseAccount) {
                $expenseAccount = ExpenseAccount::query()
                    ->visa()
                    ->where(function ($q) use ($request, $expense) {
                        if ($request->filled('employee_id') || $expense->employee_id) {
                            $q->where('employee_id', $request->input('employee_id', $expense->employee_id));
                        } else {
                            $q->where('rider_id', $request->rider_id);
                        }
                    })
                    ->when($expense->renewal_category_id, fn($q) => $q->where('renewal_category_id', $expense->renewal_category_id))
                    ->first();
            }

            if (!$expenseAccount) {
                throw new \RuntimeException('Visa expense account not found for this payment.');
            }

            $entriesUrl = VisaRenewalCategoryService::generatentriesUrl(
                (int) $expenseAccount->id,
                (int) $expenseAccount->rider_id
            );

            if ($expense->payment_status === 'paid') {
                DB::rollBack();

                return $this->visaExpenseFormResponse(
                    $request,
                    false,
                    'This Visa Expense is already paid.',
                    $entriesUrl
                );
            }

            $billingMonth = $validated['billing_month'].'-01';
            $transDate = $validated['date'];
            $baseAmount = round((float) $validated['amount'], 2);
            $referenceNumber = trim((string) $validated['reference_number']);
            $narration = trim((string) ($validated['narration'] ?? ''));
            if ($narration === '') {
                $narration = $expense->detail ?: 'Visa Expense Payment';
            }

            // Sync ticket fields when the pay form differs from the saved expense.
            $expense->date = $transDate;
            $expense->trans_date = $transDate;
            $expense->billing_month = $billingMonth;
            $expense->amount = $baseAmount;
            $expense->reference_number = $referenceNumber;
            $expense->detail = $narration;
            $expense->pay_account = $validated['account'];
            $expense->payment_status = 'paid';
            $expense->expiry_date = $validated['expiry_date'];

            $payAccount = Accounts::findOrFail($validated['account']);
            $paymentType = (int) $validated['payment_type'];
            // Ledger direction follows the paying account type, not Cash/Cheque/Online/Credit.
            $isLiabilityPayAccount = $payAccount->account_type === 'Liability';

            $docFile = null;
            if ($request->hasFile('attach_file')) {
                $docFile = $request->file('attach_file')->store('vouchers', 'public');
            }

            $vatPercent = round((float) ($validated['vat_percent'] ?? 0), 4);
            $vatAmount = round((float) ($validated['vat_amount'] ?? 0), 2);
            if ($vatAmount <= 0 && $vatPercent > 0 && $baseAmount > 0) {
                $vatAmount = round(($baseAmount * $vatPercent) / 100, 2);
            }
            $grandTotal = round($baseAmount + $vatAmount, 2);

            $trans_code = Account::trans_code();
            $TransactionService = new TransactionService();

            if ($baseAmount > 0) {
                $TransactionService->recordTransaction([
                    'account_id'     => GlobalAccounts::id('VISA_EXPENSE_ACCOUNT'),
                    'reference_id'   => $expense->id,
                    'reference_type' => 'LV',
                    'trans_code'     => $trans_code,
                    'trans_date'     => $transDate,
                    'narration'      => $narration,
                    'debit'          => $baseAmount,
                    'billing_month'  => $billingMonth,
                    'branch_id'      => $expense->branch_id,
                ]);
            }

            if ($vatAmount > 0) {
                $TransactionService->recordTransaction([
                    'account_id'     => GlobalAccounts::id('VAT_PURCHASE_ACCOUNT'),
                    'reference_id'   => $expense->id,
                    'reference_type' => 'LV',
                    'trans_code'     => $trans_code,
                    'trans_date'     => $transDate,
                    'narration'      => 'VAT: ' . $narration,
                    'debit'          => $vatAmount,
                    'billing_month'  => $billingMonth,
                    'branch_id'      => $expense->branch_id,
                ]);
            }

            if ($grandTotal > 0) {
                $TransactionService->recordTransaction([
                    'account_id'     => $validated['account'],
                    'reference_id'   => $expense->id,
                    'reference_type' => 'LV',
                    'trans_code'     => $trans_code,
                    'trans_date'     => $transDate,
                    'narration'      => $narration,
                    'credit'         => $grandTotal,
                    'billing_month'  => $billingMonth,
                    'branch_id'      => $expense->branch_id,
                ]);
            }

            Vouchers::create([
                'branch_id'        => $expense->branch_id,
                'trans_date'       => $transDate,
                'trans_code'       => $trans_code,
                'trip_date'        => $request->trip_date,
                'billing_month'    => $billingMonth,
                'payment_type'     => $paymentType,
                'voucher_type'     => 'LV',
                'remarks'          => $narration,
                'amount'           => $grandTotal,
                'reference_number' => $referenceNumber !== '' ? $referenceNumber : null,
                'Created_By'       => $request->Created_By ?? auth()->id(),
                'attach_file'      => $docFile,
                'pay_account'      => $validated['account'],
                'ref_id'           => $expense->id,
                'custom_field_values' => $request->input('voucher_custom_fields', []),
            ]);

            $total_amount = $grandTotal;
            $lastLedger = CompanyQuery::table('ledger_entries')
                ->where('account_id', $validated['account'])
                ->orderBy('billing_month', 'desc')
                ->first();

            $opening_balance = $lastLedger ? $lastLedger->closing_balance : 0.00;
            $debit_balance = $credit_balance = 0.00;

            if ($isLiabilityPayAccount) {
                $debit_balance = $total_amount;
                $closing_balance = $opening_balance + $total_amount;
            } else {
                $credit_balance = $total_amount;
                $closing_balance = $opening_balance - $total_amount;
            }

            CompanyQuery::table('ledger_entries')->insert([
                'account_id'      => $validated['account'],
                'billing_month'   => $billingMonth,
                'opening_balance' => $opening_balance,
                'debit_balance'   => $debit_balance,
                'credit_balance'  => $credit_balance,
                'closing_balance' => $closing_balance,
                'branch_id'       => $expense->branch_id,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $expense->save();
            DB::commit();

            return $this->visaExpenseFormResponse(
                $request,
                true,
                'Visa Expense Paid Successfully with Transaction and Ledger Entries.',
                $entriesUrl
            );
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->visaExpenseFormResponse(
                $request,
                false,
                'Error: ' . $e->getMessage(),
                isset($expenseAccount) && $expenseAccount
                    ? VisaRenewalCategoryService::generatentriesUrl(
                        (int) $expenseAccount->id,
                        (int) $expenseAccount->rider_id
                    )
                    : null
            );
        }
    }

    /**
     * Pay / unpaid-edit / LV-edit forms post through form#formajax, which only accepts JSON.
     */
    private function visaExpenseFormResponse(Request $request, bool $success, string $message, ?string $redirect = null)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'reload_page' => $success ? 1 : 0,
            ], $success ? 200 : 422);
        }

        if ($success) {
            Flash::success($message);
        } else {
            Flash::error($message);
        }

        if ($redirect) {
            return $success ? redirect($redirect) : redirect($redirect)->withInput();
        }

        return $success ? redirect()->back() : redirect()->back()->withInput();
    }

    /**
     * Display the specified resource.
     */
    public function show(string $company_slug, string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $company_slug, string $id)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $expense = visa_expenses::find($id);
        if (empty($expense)) {
            Flash::error('Visa Expenses not found');

            return redirect(route('visaExpenses.index'));
        }
        if (DeleteRequestService::isPaidExpense($expense)) {
            Flash::error('Paid visa expenses cannot be edited. Edit the LV voucher instead.');

            return redirect()->back();
        }

        $accounts = ExpenseAccount::query()->visa()->with(['rider', 'employee'])
            ->where('id', $expense->expense_account_id)
            ->first()
            ?? ExpenseAccount::query()
                ->visa()
                ->with(['rider', 'employee'])
                ->where(function ($q) use ($expense) {
                    if ($expense->employee_id) {
                        $q->where('employee_id', $expense->employee_id);
                    } else {
                        $q->where('rider_id', $expense->rider_id);
                    }
                })
                ->when($expense->renewal_category_id, fn ($q) => $q->where('renewal_category_id', $expense->renewal_category_id))
                ->orderBy('id')
                ->first();

        $rider = $accounts && $accounts->isEmployeeAccount()
            ? ($accounts->employee ?? Employee::find($accounts->employee_id ?? $expense->employee_id))
            : ($accounts?->rider ?? Riders::find($accounts?->rider_id ?? $expense->rider_id));

        $categoryId = (int) ($expense->renewal_category_id
            ?? $accounts?->renewal_category_id
            ?? VisaRenewalCategoryService::defaultCategory()->id);
        $visaStatuses = VisaRenewalCategoryService::activeStatusesForCategory($categoryId);

        return view('visa_expenses.edit', [
            'formMode' => 'edit',
            'expense' => $expense,
            'visaExpenses' => $expense,
            'accounts' => $accounts,
            'data' => $accounts,
            'rider' => $rider,
            'visaStatuses' => $visaStatuses,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        DB::beginTransaction();

        try {
            $visaExpenses = visa_expenses::findOrFail($request->id);
            if (DeleteRequestService::isPaidExpense($visaExpenses)) {
                DB::rollBack();

                return $this->visaExpenseFormResponse(
                    $request,
                    false,
                    'Paid visa expenses cannot be edited. Edit the LV voucher instead.'
                );
            }

            $validated = $request->validate([
                'reference_number' => 'required|string|max:255',
                'date' => 'required|date',
                'billing_month' => 'required|date_format:Y-m',
                'amount' => 'required|numeric|min:0',
                'visa_status' => 'required|string|max:50',
                'detail' => 'required|string|max:255',
            ]);

            $previousBillingMonth = $visaExpenses->billing_month;
            $billingMonth = $validated['billing_month'].'-01';

            $visaExpenses->visa_status = $validated['visa_status'];
            $visaExpenses->billing_month = $billingMonth;
            $visaExpenses->date = $validated['date'];
            $visaExpenses->trans_date = $validated['date'];
            $visaExpenses->amount = round((float) $validated['amount'], 2);
            $visaExpenses->detail = $validated['detail'];
            $visaExpenses->reference_number = $validated['reference_number'];
            $visaExpenses->save();

            $this->syncPaidExpenseFinancials($visaExpenses, 'LV', 'LV', $previousBillingMonth);

            DB::commit();

            return $this->visaExpenseFormResponse($request, true, 'Visa Expense updated successfully');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->visaExpenseFormResponse(
                $request,
                false,
                'Error updating Visa Expense: ' . $e->getMessage()
            );
        }
    }

    /**
     * Edit a paid visa expense LV voucher using the shared pay form.
     */
    public function editLv(Request $request, $company_slug, $id)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $expense = visa_expenses::with('vouchers')->findOrFail($id);

        if ($expense->payment_status !== 'paid') {
            return response(
                '<div class="alert alert-warning m-2 mb-0">Only paid expenses have an LV voucher to edit. Use Pay instead.</div>',
                200
            );
        }

        $voucher = $expense->vouchers->firstWhere('voucher_type', 'LV')
            ?? $expense->vouchers->first()
            ?? Vouchers::where('ref_id', $expense->id)->where('voucher_type', 'LV')->first();

        if (!$voucher) {
            return response(
                '<div class="alert alert-warning m-2 mb-0">No LV voucher found for this expense.</div>',
                200
            );
        }

        $accounts = ExpenseAccount::query()->visa()->with(['rider', 'employee'])->find($expense->expense_account_id)
            ?? ExpenseAccount::query()
                ->visa()
                ->with(['rider', 'employee'])
                ->where(function ($q) use ($expense) {
                    if ($expense->employee_id) {
                        $q->where('employee_id', $expense->employee_id);
                    } else {
                        $q->where('rider_id', $expense->rider_id);
                    }
                })
                ->when($expense->renewal_category_id, fn ($q) => $q->where('renewal_category_id', $expense->renewal_category_id))
                ->orderBy('id')
                ->first();

        $rider = $accounts && $accounts->isEmployeeAccount()
            ? ($accounts->employee ?? Employee::find($accounts->employee_id ?? $expense->employee_id))
            : ($accounts?->rider ?? Riders::find($accounts?->rider_id ?? $expense->rider_id));

        $bankCashAccounts = $this->visaExpensePaymentAccountOptions();
        if ($bankCashAccounts->isEmpty()) {
            $bankCashAccounts = Accounts::bankAndCashDropdown()
                ->filter(static fn ($label, $accId) => $accId !== '' && $accId !== null);
        }

        $selectedPayAccountId = $voucher->pay_account
            ?: $expense->pay_account
            ?: Transactions::where('trans_code', $voucher->trans_code)->where('credit', '>', 0)->value('account_id');

        if ($selectedPayAccountId && !$bankCashAccounts->has((int) $selectedPayAccountId)) {
            $nm = Accounts::where('id', $selectedPayAccountId)->value('name');
            if ($nm) {
                $bankCashAccounts->put((int) $selectedPayAccountId, $nm . ' (current)');
            }
        }

        $vatAccountId = (int) (GlobalAccounts::idOrNull('VAT_PURCHASE_ACCOUNT') ?? 0);
        $vatAmount = 0.0;
        $baseDebit = round((float) $expense->amount, 2);
        $transactions = Transactions::where('trans_code', $voucher->trans_code)->get();
        foreach ($transactions as $tx) {
            if ((float) $tx->debit > 0 && $vatAccountId > 0 && (int) $tx->account_id === $vatAccountId) {
                $vatAmount += (float) $tx->debit;
            }
        }
        $vatAmount = round($vatAmount, 2);
        $defaultVatPercent = $baseDebit > 0 && $vatAmount > 0
            ? round(($vatAmount / $baseDebit) * 100, 4)
            : 0;

        $selectedPaymentType = (int) ($voucher->payment_type ?? 0);
        if (!in_array($selectedPaymentType, [1, 2, 3, 4], true)) {
            $selectedPaymentType = '';
        }

        return view('visa_expenses.pay_form', [
            'formMode' => 'lv_edit',
            'expense' => $expense,
            'data' => $expense,
            'accounts' => $accounts,
            'rider' => $rider,
            'voucher' => $voucher,
            'bankCashAccounts' => $bankCashAccounts,
            'selectedPayAccountId' => $selectedPayAccountId,
            'selectedPaymentType' => $selectedPaymentType,
            'defaultVatPercent' => $defaultVatPercent,
            'defaultVatAmount' => $vatAmount,
        ]);
    }

    /**
     * Update a paid visa expense LV voucher (shared pay form).
     */
    public function updateLv(Request $request)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'id' => 'required|exists:visa_expenses,id',
                'voucher_id' => 'nullable|exists:vouchers,id',
                'account' => 'required|exists:accounts,id',
                'payment_type' => 'required|integer|in:1,2,3,4',
                'expiry_date' => 'required|date',
                'date' => 'required|date',
                'billing_month' => 'required|date_format:Y-m',
                'amount' => 'required|numeric|min:0',
                'reference_number' => 'required|string|max:255',
                'narration' => 'nullable|string|max:255',
                'vat_percent' => 'nullable|numeric|min:0|max:100',
                'vat_amount' => 'nullable|numeric|min:0',
                'attach_file' => 'nullable|file|max:10240',
            ]);

            $expense = visa_expenses::findOrFail($validated['id']);
            if ($expense->payment_status !== 'paid') {
                DB::rollBack();

                return $this->visaExpenseFormResponse(
                    $request,
                    false,
                    'Only paid visa expenses can update the LV voucher.'
                );
            }

            $voucher = null;
            if (!empty($validated['voucher_id'])) {
                $voucher = Vouchers::where('id', $validated['voucher_id'])
                    ->where('voucher_type', 'LV')
                    ->where('ref_id', $expense->id)
                    ->first();
            }
            if (!$voucher) {
                $voucher = Vouchers::where('ref_id', $expense->id)->where('voucher_type', 'LV')->first();
            }
            if (!$voucher) {
                throw new \RuntimeException('No LV voucher found for this expense.');
            }

            $previousBillingMonth = $expense->billing_month;
            $billingMonth = $validated['billing_month'] . '-01';
            $transDate = $validated['date'];
            $baseAmount = round((float) $validated['amount'], 2);
            $referenceNumber = trim((string) $validated['reference_number']);
            $narration = trim((string) ($validated['narration'] ?? ''));
            if ($narration === '') {
                $narration = $expense->detail ?: ($voucher->remarks ?: 'Visa Expense Payment');
            }

            $vatPercent = round((float) ($validated['vat_percent'] ?? 0), 4);
            $vatAmount = round((float) ($validated['vat_amount'] ?? 0), 2);
            if ($vatAmount <= 0 && $vatPercent > 0 && $baseAmount > 0) {
                $vatAmount = round(($baseAmount * $vatPercent) / 100, 2);
            }
            $grandTotal = round($baseAmount + $vatAmount, 2);
            $paymentType = (int) $validated['payment_type'];
            $newPayAccountId = (int) $validated['account'];
            $visaExpenseAccountId = (int) GlobalAccounts::id('VISA_EXPENSE_ACCOUNT');
            $vatAccountId = (int) (GlobalAccounts::idOrNull('VAT_PURCHASE_ACCOUNT') ?? 0);

            if ($newPayAccountId === $visaExpenseAccountId) {
                throw new \RuntimeException('Cannot use the visa expense account as the payment (credit) side.');
            }

            $expense->date = $transDate;
            $expense->trans_date = $transDate;
            $expense->billing_month = $billingMonth;
            $expense->amount = $baseAmount;
            $expense->reference_number = $referenceNumber;
            $expense->detail = $narration;
            $expense->pay_account = $newPayAccountId;
            $expense->expiry_date = $validated['expiry_date'];
            $expense->save();

            $transactions = Transactions::where('trans_code', $voucher->trans_code)->get();
            $oldAccountIds = $transactions->pluck('account_id')->filter()->unique()->values();
            $debitTx = $transactions->first(function ($tx) use ($vatAccountId) {
                return (float) $tx->debit > 0
                    && !($vatAccountId > 0 && (int) $tx->account_id === $vatAccountId);
            });
            $vatTx = $vatAccountId > 0
                ? $transactions->first(fn ($tx) => (float) $tx->debit > 0 && (int) $tx->account_id === $vatAccountId)
                : null;
            $creditTx = $transactions->first(fn ($tx) => (float) $tx->credit > 0);

            if ($debitTx) {
                $debitTx->debit = $baseAmount;
                $debitTx->credit = 0;
                $debitTx->account_id = $visaExpenseAccountId;
                $debitTx->trans_date = $transDate;
                $debitTx->billing_month = $billingMonth;
                $debitTx->narration = $narration;
                $debitTx->save();
            } elseif ($baseAmount > 0) {
                (new TransactionService())->recordTransaction([
                    'account_id'     => $visaExpenseAccountId,
                    'reference_id'   => $expense->id,
                    'reference_type' => 'LV',
                    'trans_code'     => $voucher->trans_code,
                    'trans_date'     => $transDate,
                    'narration'      => $narration,
                    'debit'          => $baseAmount,
                    'billing_month'  => $billingMonth,
                    'branch_id'      => $expense->branch_id,
                ]);
            }

            if ($vatAmount > 0) {
                if ($vatTx) {
                    $vatTx->debit = $vatAmount;
                    $vatTx->credit = 0;
                    $vatTx->account_id = $vatAccountId;
                    $vatTx->trans_date = $transDate;
                    $vatTx->billing_month = $billingMonth;
                    $vatTx->narration = 'VAT: ' . $narration;
                    $vatTx->save();
                } else {
                    (new TransactionService())->recordTransaction([
                        'account_id'     => $vatAccountId,
                        'reference_id'   => $expense->id,
                        'reference_type' => 'LV',
                        'trans_code'     => $voucher->trans_code,
                        'trans_date'     => $transDate,
                        'narration'      => 'VAT: ' . $narration,
                        'debit'          => $vatAmount,
                        'billing_month'  => $billingMonth,
                        'branch_id'      => $expense->branch_id,
                    ]);
                }
            } elseif ($vatTx) {
                Transactions::hardDeleteMatching(fn ($q) => $q->where('id', $vatTx->id));
            }

            if ($creditTx) {
                $creditTx->credit = $grandTotal;
                $creditTx->debit = 0;
                $creditTx->account_id = $newPayAccountId;
                $creditTx->trans_date = $transDate;
                $creditTx->billing_month = $billingMonth;
                $creditTx->narration = $narration;
                $creditTx->save();
            } elseif ($grandTotal > 0) {
                (new TransactionService())->recordTransaction([
                    'account_id'     => $newPayAccountId,
                    'reference_id'   => $expense->id,
                    'reference_type' => 'LV',
                    'trans_code'     => $voucher->trans_code,
                    'trans_date'     => $transDate,
                    'narration'      => $narration,
                    'credit'         => $grandTotal,
                    'billing_month'  => $billingMonth,
                    'branch_id'      => $expense->branch_id,
                ]);
            }

            $voucherUpdate = [
                'trans_date'       => $transDate,
                'billing_month'    => $billingMonth,
                'payment_type'     => $paymentType,
                'remarks'          => $narration,
                'amount'           => $grandTotal,
                'reference_number' => $referenceNumber !== '' ? $referenceNumber : null,
                'Updated_By'       => auth()->id(),
            ];
            if (Schema::hasColumn('vouchers', 'pay_account')) {
                $voucherUpdate['pay_account'] = $newPayAccountId;
            }
            if ($request->hasFile('attach_file')) {
                $voucherUpdate['attach_file'] = $request->file('attach_file')->store('vouchers', 'public');
            }
            $voucher->update($voucherUpdate);

            $accountIds = $oldAccountIds
                ->push($newPayAccountId)
                ->push($visaExpenseAccountId)
                ->when($vatAccountId > 0, fn ($c) => $c->push($vatAccountId))
                ->filter()
                ->unique();

            $months = collect([$billingMonth, $previousBillingMonth])
                ->filter()
                ->map(function ($month) {
                    $month = (string) $month;

                    return strlen($month) <= 7 ? $month . '-01' : $month;
                })
                ->unique()
                ->values();

            foreach ($accountIds as $accountId) {
                foreach ($months as $month) {
                    DeleteRequestService::recalculateLedgerAfterVoucherDeletion((int) $accountId, $month);
                }
            }
            DeleteRequestService::recalculateExpenseRiderLedger($expense);

            DB::commit();

            return $this->visaExpenseFormResponse($request, true, 'LV voucher updated successfully.');
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->visaExpenseFormResponse(
                $request,
                false,
                'Error updating LV voucher: ' . $e->getMessage()
            );
        }
    }

    public function inlineUpdate(Request $request)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'id' => 'required|exists:visa_expenses,id',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
            'billing_month' => 'required|date_format:Y-m',
        ]);

        $row = visa_expenses::findOrFail($validated['id']);
        if (DeleteRequestService::isPaidExpense($row)) {
            return response()->json([
                'success' => false,
                'message' => 'Paid visa expenses cannot be edited inline. Edit the LV voucher instead.',
            ], 422);
        }
        $previousBillingMonth = $row->billing_month;

        DB::beginTransaction();
        try {
            $row->amount = $validated['amount'];
            $row->date = $validated['date'];
            $row->billing_month = $validated['billing_month'] . '-01';
            $row->save();

            $this->syncPaidExpenseFinancials($row, 'LV', 'LV', $previousBillingMonth);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error updating visa expense: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Visa expense updated.',
            'amount' => number_format((float) $row->amount, 2),
            'date' => Carbon::parse($row->date)->format('Y-m-d'),
            'billing_month' => Carbon::parse($row->billing_month)->format('Y-m'),
        ]);
    }

    /**
     * Modal form: change LV voucher credit (payment) account only; debit stays visa expense head.
     */
    public function editVoucherCreditForm(Request $request, $company_slug, $visaExpense)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $expense = visa_expenses::with('vouchers')->findOrFail($visaExpense);

        if ($expense->payment_status !== 'paid') {
            return response(
                '<div class="alert alert-warning m-2 mb-0">Only paid expenses have a payment voucher to edit.</div>',
                200
            );
        }

        $voucher = $expense->vouchers->first();
        if (!$voucher) {
            $voucher = Vouchers::where('ref_id', $expense->id)->where('voucher_type', 'LV')->first();
        }
        if (!$voucher) {
            return response(
                '<div class="alert alert-warning m-2 mb-0">No LV voucher found for this expense.</div>',
                200
            );
        }

        $creditTx = Transactions::where('trans_code', $voucher->trans_code)
            ->where('credit', '>', 0)
            ->orderBy('id')
            ->first();

        if (!$creditTx) {
            return response(
                '<div class="alert alert-danger m-2 mb-0">Could not find credit side transaction for this voucher.</div>',
                200
            );
        }

        $debitAccountName = Accounts::where('id', GlobalAccounts::id('VISA_EXPENSE_ACCOUNT'))->value('name') ?? 'Visa expense';
        $currentCreditName = Accounts::where('id', $creditTx->account_id)->value('name') ?? ('#' . $creditTx->account_id);

        $paymentAccounts = $this->visaExpensePaymentAccountOptions();
        $currentId = (int) $creditTx->account_id;
        if ($paymentAccounts->isEmpty()) {
            $paymentAccounts = Accounts::bankAndCashDropdown()
                ->filter(static fn($label, $id) => $id !== '' && $id !== null);
        }
        if (!$paymentAccounts->has($currentId)) {
            $nm = Accounts::where('id', $currentId)->value('name');
            if ($nm) {
                $paymentAccounts->put($currentId, $nm . ' (current)');
            }
        }

        $voucher->loadMissing(['transactions.account']);

        return view('visa_expenses.edit_voucher_credit', [
            'expense' => $expense,
            'voucher' => $voucher,
            'creditTransaction' => $creditTx,
            'debitAccountName' => $debitAccountName,
            'currentCreditName' => $currentCreditName,
            'paymentAccounts' => $paymentAccounts,
            'editDeleteFlags' => VoucherType::getEditDeleteFlagsByModule('vouchers'),
        ]);
    }

    /**
     * Apply new credit account on voucher transactions + ledger rollup for old/new accounts.
     */
    public function updateVoucherCredit(Request $request, $company_slug)
    {
        if (!VisaExpenseAccess::canManageEntries('edit')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'visa_expense_id' => 'required|exists:visa_expenses,id',
            'credit_account_id' => 'required|exists:accounts,id',
        ]);

        $expense = visa_expenses::findOrFail($validated['visa_expense_id']);

        if ($expense->payment_status !== 'paid') {
            Flash::error('Only paid visa expenses can update the payment account.');
            return redirect()->back();
        }

        $newAccountId = (int) $validated['credit_account_id'];
        if ($newAccountId === (int) GlobalAccounts::id('VISA_EXPENSE_ACCOUNT')) {
            Flash::error('Cannot use the visa expense account as the payment (credit) side.');
            return redirect()->back();
        }

        $voucher = Vouchers::where('ref_id', $expense->id)->where('voucher_type', 'LV')->first();
        if (!$voucher) {
            Flash::error('No voucher found for this expense.');
            return redirect()->back();
        }

        $creditTx = Transactions::where('trans_code', $voucher->trans_code)
            ->where('credit', '>', 0)
            ->orderBy('id')
            ->first();

        if (!$creditTx) {
            Flash::error('Credit transaction not found.');
            return redirect()->back();
        }

        $oldAccountId = (int) $creditTx->account_id;
        if ($oldAccountId === $newAccountId) {
            Flash::info('Payment account unchanged.');
            return redirect()->back();
        }

        $billingMonth = $creditTx->billing_month ?? $expense->billing_month;

        try {
            DB::beginTransaction();

            $creditTx->account_id = $newAccountId;
            $creditTx->updated_at = now();
            $creditTx->save();

            $expense->pay_account = (string) $newAccountId;
            $expense->save();

            if (Schema::hasColumn('vouchers', 'pay_account')) {
                \App\Support\CompanyQuery::table('vouchers')->where('id', $voucher->id)->update([
                    'pay_account' => $newAccountId,
                    'Updated_By' => auth()->id(),
                    'updated_at' => now(),
                ]);
            }

            $this->recalculateLedgerAfterDeletion($oldAccountId, $billingMonth);
            $this->recalculateLedgerAfterDeletion($newAccountId, $billingMonth);

            DB::commit();
            Flash::success('Payment (credit) account updated.');
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            Flash::error('Could not update payment account: ' . $e->getMessage());
        }

        return redirect()->back();
    }

    /**
     * Cash/bank style accounts used when marking visa expense paid (same pool as pay flow).
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function visaExpensePaymentAccountOptions()
    {
        $bank = Accounts::where('name', 'cash & bank')->first();
        if (!$bank) {
            return collect();
        }

        return Accounts::query()
            ->where('status', 1)
            ->where('parent_id', $bank->id)
            ->leafOnly()
            ->orderBy('id')
            ->pluck('name', 'id');
    }


    /**
     * Upload / replace the payment document for a visa expense voucher.
     */
    public function fileUpload(Request $request, $company_slug, $id)
    {
        if (! VisaExpenseAccess::canManageEntries('edit')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $expense = visa_expenses::with('vouchers')->find($id);
        if (! $expense) {
            return response()->json(['message' => 'Visa Expense not found'], 404);
        }

        $voucher = $expense->vouchers->first();
        if (! $voucher) {
            return response()->json(['message' => 'No payment voucher found for this expense. Pay the expense first.'], 422);
        }

        if ($request->isMethod('POST')) {
            if (! $request->hasFile('attach_file')) {
                return response()->json(['message' => 'Please select a file to upload'], 422);
            }

            $request->validate([
                'attach_file' => 'required|file|max:10240',
            ]);

            try {
                $photo = $request->file('attach_file');
                $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $photo->getClientOriginalName()) ?: 'document';
                $fileName = time() . '_' . $safeBase;

                $oldPath = $voucher->attach_file ? (string) $voucher->attach_file : null;
                $oldFile = $oldPath ? basename($oldPath) : null;

                \App\Support\PublicStorageDisk::storeUploadedFile($photo, 'vouchers', $fileName);

                if ($oldFile && $oldFile !== $fileName) {
                    \App\Support\PublicStorageDisk::delete('vouchers/' . $oldFile);
                }

                // Keep LV path style used by payfine / voucher show modal.
                $voucher->attach_file = 'vouchers/' . $fileName;
                $voucher->updated_by = auth()->id();
                $voucher->save();
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'message' => 'File upload failed. Please try again or contact support if this persists.',
                ], 500);
            }

            return response()->json(['message' => 'File uploaded successfully', 'reload' => true], 200);
        }

        return view('visa_expenses.attach_file', [
            'id' => $id,
            'expense' => $expense,
            'voucher' => $voucher,
            'company_slug' => $company_slug,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($company_slug, string $id)
    {
        if (!VisaExpenseAccess::canManageEntries('delete')) {
            abort(403, 'Unauthorized action.');
        }

        $visaExpenses = visa_expenses::find($id);
        if ($visaExpenses && DeleteRequestService::isPaidExpense($visaExpenses)) {
            return delete_error_response(
                'Paid visa expenses cannot be deleted. Delete the LV voucher instead.'
            );
        }

        return $this->destroyExpenseEntry(
            $visaExpenses,
            'LV',
            'LV',
            'Visa Expense Entry not found',
            'Visa Expenses Entry deleted successfully.',
            'Visa Expense payment reversed. Status is now unpaid.'
        );
    }

    public function bulkDelete(Request $request)
    {
        if (!VisaExpenseAccess::canManageEntries('delete')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete visa expenses.',
            ], 403);
        }

        $ids = collect($request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return response()->json([
                'success' => false,
                'message' => 'No expenses selected for deletion.',
            ], 400);
        }

        $deleted = 0;
        $queued = 0;
        $errors = [];

        foreach ($ids as $id) {
            try {
                request()->attributes->remove('delete_approval_created');
                request()->attributes->remove('delete_approval_request');
                // Each selected ticket must create its own delete request (not cascade onto the previous one).
                DeleteRequestService::clearActiveRootRequest();

                $expense = visa_expenses::find($id);
                if (!$expense) {
                    $errors[] = "Expense #{$id} not found.";
                    continue;
                }
                if (DeleteRequestService::isPaidExpense($expense)) {
                    $errors[] = "Expense #{$id} is paid and cannot be deleted. Delete the LV voucher instead.";
                    continue;
                }

                $response = $this->destroyExpenseEntry(
                    $expense,
                    'LV',
                    'LV',
                    'Visa Expense Entry not found',
                    'Visa Expenses Entry deleted successfully.',
                    'Visa Expense payment reversed. Status is now unpaid.'
                );

                if ($response instanceof \Illuminate\Http\JsonResponse) {
                    $payload = $response->getData(true);
                    if (!empty($payload['queued'])) {
                        $queued++;
                    } elseif (!empty($payload['success'])) {
                        $deleted++;
                    } else {
                        $errors[] = $payload['message'] ?? "Expense #{$id} could not be deleted.";
                    }
                } else {
                    if (request()->attributes->get('delete_approval_created')) {
                        $queued++;
                    } else {
                        $deleted++;
                    }
                }
            } catch (\Throwable $e) {
                $errors[] = "Expense #{$id}: " . $e->getMessage();
            } finally {
                DeleteRequestService::clearActiveRootRequest();
            }
        }

        $parts = [];
        if ($queued > 0) {
            $parts[] = "{$queued} deletion request" . ($queued === 1 ? '' : 's') . " submitted";
        }
        if ($deleted > 0) {
            $parts[] = "{$deleted} deleted";
        }
        if ($errors !== []) {
            $parts[] = count($errors) . ' failed';
        }

        return response()->json([
            'success' => $deleted > 0 || $queued > 0,
            'queued' => $queued > 0,
            'queued_count' => $queued,
            'deleted_count' => $deleted,
            'message' => $parts !== []
                ? ('Visa expenses: ' . implode(', ', $parts) . '.')
                : 'No expenses were deleted.',
            'errors' => $errors,
            'reload' => true,
        ], ($deleted > 0 || $queued > 0) ? 200 : 422);
    }

    /**
     * Recalculate ledger entries after deletion
     * This ensures ledger integrity without deleting all entries
     */
    private function recalculateLedgerAfterDeletion($accountId, $billingMonth)
    {
        // Delete only the ledger entry for this specific billing month
        \App\Support\CompanyQuery::table('ledger_entries')
            ->where('account_id', $accountId)
            ->where('billing_month', $billingMonth)
            ->delete();

        // Get the last ledger entry before this billing month
        $lastLedger = \App\Support\CompanyQuery::table('ledger_entries')
            ->where('account_id', $accountId)
            ->where('billing_month', '<', $billingMonth)
            ->orderBy('billing_month', 'desc')
            ->first();

        $openingBalance = $lastLedger ? $lastLedger->closing_balance : 0.00;

        // Recalculate totals for this month after deletion
        $monthTransactions = Transactions::where('account_id', $accountId)
            ->where('billing_month', $billingMonth)
            ->get();

        $debitTotal = $monthTransactions->sum('debit');
        $creditTotal = $monthTransactions->sum('credit');
        $closingBalance = $openingBalance + $debitTotal - $creditTotal;

        // Only insert a new ledger entry if there are still transactions for this month
        if ($monthTransactions->count() > 0) {
            \App\Support\CompanyQuery::insert('ledger_entries', [
                'account_id'      => $accountId,
                'billing_month'   => $billingMonth,
                'opening_balance' => $openingBalance,
                'debit_balance'   => $debitTotal,
                'credit_balance'  => $creditTotal,
                'closing_balance' => $closingBalance,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        \Log::info("Recalculated ledger for account {$accountId} and billing month {$billingMonth}");
    }

    /**
     * Resolve visa expense context to an ExpenseAccount from expense_accounts.id, riders.id, or legacy accounts.id.
     */
    public function getVisaStatusFee(Request $request)
    {
        $request->validate([
            'visa_status' => 'required|string'
        ]);
        try {
            $visaStatus = VisaStatus::where('name', $request->visa_status)->where('is_active', 1)->first();

            if ($visaStatus) {
                return response()->json([
                    'success' => true,
                    'amount' => $visaStatus->default_fee ?? 0
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Visa status not found',
                'amount' => 0
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching visa status fee: ' . $e->getMessage(),
                'amount' => 0
            ], 500);
        }
    }
}
