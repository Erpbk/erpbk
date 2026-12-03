<?php

namespace App\Http\Controllers;

use App\DataTables\LedgerDataTable;
use App\DataTables\RiderAttendanceDataTable;
use App\DataTables\RiderInvoicesDataTable;
use App\Exports\CustomizableRiderExport;
use App\Exports\MonthlyActivityExport;
use App\Exports\RiderExport;
use App\Helpers\Account;
use App\Helpers\General;
use App\Support\GlobalAccounts;
use App\Http\Controllers\Concerns\AppliesModuleTopBarFilters;
use App\Imports\ImportRiderVoucherOnly;
use App\Imports\ImportVoucher;
use App\Models\Accounts;
use App\Models\BikeHistory;
use App\Models\Bikes;
use App\Models\Vendors;
use App\Models\Transactions;
use App\Models\RiderHistory;
use App\Models\SimHistory;
use App\Models\RiderDocumentType;
use App\Models\cod;
use App\Models\Countries;
use App\Models\Customers;
use App\Models\Dropdowns;
use App\Models\Files;
use App\Models\Items;
use App\Models\JobStatus;
use App\Models\Payment;
use App\Models\RiderActivities;
use App\Models\RiderAttendance;
use App\Models\RiderEmails;
use App\Models\RiderFieldCategoryAssignment;
use App\Models\RiderCustomField;
use App\Models\RiderInvoices;
use App\Models\RiderItemPrice;
use App\Models\Riders;
use App\Support\PublicStorageDisk;
use App\Models\AgreementCategory;
use App\Models\RtaFines;
use App\Models\salik;
use App\Models\visa_expenses;
use App\Models\visa_installment_plan;
use App\Models\Vouchers;
use App\Models\VoucherType;
use App\Repositories\RidersRepository;
use App\Services\BikeHistoryLogger;
use App\Services\Email\CompanyEmailBrandingService;
use App\Services\Email\UserEmailService;
use App\Services\Permissions\RiderStatusPermissionSync;
use App\Services\Permissions\TopBarOptionPermissionSync;
use App\Services\Permissions\TopBarPermissionSync;
use App\Services\Rider\RiderAdvanceLoanService;
use App\Services\RiderHistoryLogger;
use App\Support\CompanyContext;
use App\Support\CompanyQuery;
use App\Support\CompanyScope;
use App\Support\RiderDocumentChecklist;
use App\Support\RiderDocumentReplacement;
use App\Support\RiderVoucherPermissions;
use App\Support\SimAssigneeContactSync;
use App\Support\TopBarNumericStatus;
use App\Traits\GlobalPagination;
use App\Traits\TracksCascadingDeletions;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\FuelCards;
use App\Models\FuelCardHistory;
use App\Models\RiderInventoryAssignment;
use App\Models\RiderCategory;
use App\Models\RiderTopCategory;
use App\Models\RiderTopOption;
use App\Models\Sims;

class RidersController extends AppBaseController
{
  use AppliesModuleTopBarFilters, GlobalPagination, TracksCascadingDeletions;

  /** @var RidersRepository */
  private $ridersRepository;

  /**
   * Status options from Rider Settings (rider_status top category) for the index filter.
   *
   * @return list<array{value: string, label: string}>
   */
  private function riderTopStatusFilterOptions(): array
  {
    $builtInLabels = Riders::employmentStatusFilterLabels();
    $builtInKeys = array_map('strtolower', $builtInLabels);
    $builtInOptions = array_map(
      static fn(string $label): array => ['value' => $label, 'label' => $label],
      $builtInLabels
    );

    $category = RiderTopCategory::where('rider_column', 'rider_status')->first();
    if (! $category) {
      return $builtInOptions;
    }

    $options = RiderTopOption::withoutGlobalScope('company')
      ->where('category_id', $category->id)
      ->where('is_active', true)
      ->orderBy('display_order')
      ->orderBy('id')
      ->get();

    $canSeeBar = TopBarPermissionSync::canAccessCategory('riders', $category)
      || RiderStatusPermissionSync::userHasAnyVisibleStatusPermission($options);

    if (! $canSeeBar) {
      return $builtInOptions;
    }

    $dynamic = RiderStatusPermissionSync::filterOptionsForTopBar($options)
      ->map(function ($option) {
        $name = trim((string) $option->name);

        return [
          'value' => $name,
          'label' => $name,
        ];
      })
      ->filter(function (array $row) use ($builtInKeys) {
        return $row['value'] !== '' && ! in_array(strtolower($row['value']), $builtInKeys, true);
      })
      ->values()
      ->all();

    return array_values(array_merge($builtInOptions, $dynamic));
  }

  /**
   * Sidebar "Filter by Status": exact current/primary rider status only
   * (assigned rider_status when set, otherwise employment/lifecycle label).
   */
  private function applyBikeAssignmentStatusFilter($query, Request $request): void
  {
    if (! $request->filled('bike_assignment_status')) {
      return;
    }

    $status = trim((string) $request->bike_assignment_status);
    if ($status === '') {
      return;
    }

    $isHardcodedLifecycle = in_array($status, Riders::employmentStatusFilterLabels(), true);
    if (! $isHardcodedLifecycle && ! RiderStatusPermissionSync::canAccessStatusName($status)) {
      // Unauthorized status filters are omitted from the sidebar; ignore crafted values.
      return;
    }

    Riders::applyCurrentStatusFilter($query, $status);
  }

  /**
   * Quick search across list-relevant rider fields (shared by index + filterAjax).
   */
  private function applyRiderQuickSearch($query, ?string $search): void
  {
    $search = trim((string) $search);
    if ($search === '') {
      return;
    }

    $like = '%' . $search . '%';
    $riderColumns = array_flip(Schema::getColumnListing('riders'));

    $query->where(function ($q) use ($search, $like, $riderColumns) {
      $q->where('riders.name', 'like', $like)
        ->orWhere('riders.rider_id', 'like', $like)
        ->orWhere('riders.fleet_supervisor', 'like', $like)
        ->orWhere('riders.customer_id', 'like', $like)
        ->orWhereExists(function ($subQuery) use ($like) {
          $subQuery->select(\DB::raw(1))
            ->from('customers')
            ->whereColumn('customers.id', 'riders.customer_id')
            ->where('customers.name', 'like', $like);
        });

      if (isset($riderColumns['personal_contact'])) {
        $q->orWhere('riders.personal_contact', 'like', $like);
      }
      if (isset($riderColumns['company_contact'])) {
        $q->orWhere('riders.company_contact', 'like', $like);
      }
      if (isset($riderColumns['emirate_id'])) {
        $q->orWhere('riders.emirate_id', 'like', $like);
      }
      if (isset($riderColumns['person_code'])) {
        $q->orWhere('riders.person_code', 'like', $like);
      }
      if (isset($riderColumns['passport'])) {
        $q->orWhere('riders.passport', 'like', $like);
      }
      if (isset($riderColumns['nationality'])) {
        $q->orWhereExists(function ($subQuery) use ($like) {
          $subQuery->select(\DB::raw(1))
            ->from('countries')
            ->whereColumn('countries.id', 'riders.nationality')
            ->where('countries.name', 'like', $like);
        });
      }
      if (isset($riderColumns['rider_status'])) {
        $q->orWhere('riders.rider_status', 'like', $like);
      }

      $q->orWhereExists(function ($subQuery) use ($like) {
        $subQuery->select(\DB::raw(1))
          ->from('bikes')
          ->whereColumn('bikes.rider_id', 'riders.id')
          ->where('bikes.plate', 'like', $like);
      });

      // Match employment status labels (Active / Inactive / …)
      $statusCodes = [];
      foreach ([0, 1, 2, 3, 4, 5] as $code) {
        $label = Riders::employmentStatusDisplay($code)['label'] ?? '';
        if ($label !== '' && stripos($label, $search) !== false) {
          $statusCodes[] = $code;
        }
      }
      if ($statusCodes !== []) {
        $q->orWhereIn('riders.status', $statusCodes);
      }

      if (stripos($search, 'active') !== false) {
        $q->orWhereExists(function ($subQuery) {
          $subQuery->select(\DB::raw(1))
            ->from('bikes')
            ->whereColumn('bikes.rider_id', 'riders.id')
            ->where('bikes.warehouse', '=', 'Active');
        });
      }
      if (stripos($search, 'inactive') !== false) {
        $q->orWhereNotExists(function ($subQuery) {
          $subQuery->select(\DB::raw(1))
            ->from('bikes')
            ->whereColumn('bikes.rider_id', 'riders.id')
            ->where('bikes.warehouse', '=', 'Active');
        });
      }
    });
  }

  /**
   * Favorites first, then active employment status, then caller-supplied orderings.
   *
   * @param  list<int>  $favoriteIds
   */
  private function applyRiderListOrdering($query, array $favoriteIds = []): void
  {
    if ($favoriteIds !== []) {
      $ids = implode(',', array_map('intval', $favoriteIds));
      $query->orderByRaw("CASE WHEN riders.id IN ({$ids}) THEN 0 ELSE 1 END");
    }
    $query->orderByRaw('CASE WHEN riders.status = 1 THEN 0 ELSE 1 END');
  }

  /**
   * Shared index / filterAjax query builder.
   */
  /**
   * Riders matching the current list filters, eager-loaded for Excel export.
   *
   * @return \Illuminate\Support\Collection<int, Riders>
   */
  private function ridersForExport(Request $request)
  {
    $favoriteIds = array_map('intval', auth()->user()->favorite_rider_ids ?? []);
    $query = $this->buildRidersIndexQuery($request, $favoriteIds);
    $query->with(['bikes', 'country', 'branch', 'customer', 'sim', 'vendor', 'account']);

    return $query->get();
  }

  private function buildRidersIndexQuery(Request $request, array $favoriteIds = [])
  {
    $currentMonthStart = Carbon::now()->startOfMonth()->toDateString();
    $currentMonthEnd = Carbon::now()->endOfMonth()->toDateString();

    $indexSelect = array_merge(
      [
        'riders.*',
        \DB::raw('COALESCE(ra.days_count, 0) as days_count'),
      ],
      Riders::employmentStatusDaysSelectColumns()
    );

    $query = Riders::query()
      ->leftJoin(
        \DB::raw("(SELECT rider_id, COUNT(date) as days_count 
                   FROM rider_activities 
                   WHERE date BETWEEN '{$currentMonthStart}' AND '{$currentMonthEnd}' 
                   GROUP BY rider_id) as ra"),
        'riders.id',
        '=',
        'ra.rider_id'
      )
      ->select($indexSelect)
      ->with(['branch', 'customer', 'bikes']);

    $this->applyRiderListOrdering($query, $favoriteIds);
    $query->orderBy('days_count', 'asc')->orderBy('riders.id', 'desc');

    if ($request->filled('rider_id')) {
      $query->where('riders.rider_id', 'like', '%' . $request->rider_id . '%');
    }
    if ($request->filled('branch_id')) {
      $query->where('riders.branch_id', $request->branch_id);
    }
    if ($request->filled('name')) {
      $query->where('riders.name', 'like', '%' . $request->name . '%');
    }
    if ($request->filled('fleet_supervisor')) {
      $query->where('riders.fleet_supervisor', $request->fleet_supervisor);
    }
    if ($request->filled('hub')) {
      $query->where('riders.hub', $request->hub);
    }
    if ($request->filled('customer_id')) {
      $query->where('riders.customer_id', $request->customer_id);
    }
    $this->applyModuleTopBarFilters($query, $request, 'riders');
    if ($request->filled('attendance')) {
      $query->where('riders.attendance', $request->attendance);
    }
    $riderStatusKeys = TopBarNumericStatus::normalizeStatusKeys($request->input('rider_status'));
    if ($riderStatusKeys !== []) {
      TopBarNumericStatus::applyActiveInactiveOrGroup($query, 'riders.status', $riderStatusKeys);
    }
    $this->applyBikeAssignmentStatusFilter($query, $request);
    $this->applyRiderQuickSearch($query, $request->input('quick_search'));

    return $query;
  }

  /**
   * @return \Illuminate\Http\JsonResponse|null  JSON error response when denied
   */
  private function denyUnlessCanSetRiderStatus(?string $statusName)
  {
    if (! RiderStatusPermissionSync::canChangeRiderStatus()) {
      return response()->json([
        'success' => false,
        'message' => 'You do not have permission to change Rider Status.',
      ], 403);
    }

    $statusName = trim((string) $statusName);
    if ($statusName === '') {
      return null;
    }

    if (! RiderStatusPermissionSync::canAccessStatusName($statusName)) {
      return response()->json([
        'success' => false,
        'message' => 'You do not have permission for this Rider Status.',
      ], 403);
    }

    return null;
  }

  /**
   * Flash/redirect denial when the user cannot change rider status on form posts.
   */
  private function denyStatusChangeFlashRedirect()
  {
    if (! RiderStatusPermissionSync::canChangeRiderStatus()) {
      Flash::error('You do not have permission to change Rider Status.');

      return redirect()->back()->withInput();
    }

    return null;
  }

  /**
   * Column list for riders index table, column control, and AJAX filter refreshes.
   * Always includes riders.status when the column exists (employment / bike lifecycle),
   * even if not toggled in Rider Field assignments.
   */
  private function buildRidersIndexTableColumns(): array
  {
    $riderColumns = Schema::getColumnListing('riders');
    $riderColumnsSet = array_flip($riderColumns);
    $exclude = ['id', 'email', 'created_at', 'updated_at', 'company_id', 'account_id'];
    $excludedSet = array_flip($exclude);

    $assignedFixedColumns = RiderFieldCategoryAssignment::query()
      ->orderBy('display_order')
      ->orderBy('id')
      ->pluck('field_key')
      ->filter(function ($key) use ($riderColumnsSet, $excludedSet) {
        return isset($riderColumnsSet[$key]) && ! isset($excludedSet[$key]);
      })
      ->values()
      ->all();

    // Always expose list columns that are useful in column control even when they are
    // hidden from Rider Settings forms (project/designation) or SIM-managed (company contact).
    $alwaysInclude = ['status', 'customer_id', 'personal_contact', 'company_contact', 'designation'];

    $dbColumns = array_values(array_unique(array_merge(
      $assignedFixedColumns,
      array_values(array_filter($alwaysInclude, function ($key) {
        return Schema::hasColumn('riders', $key);
      }))
    )));

    $assignedCustomFields = RiderCustomField::query()
      ->whereNotNull('category_id')
      ->whereRaw("LOWER(TRIM(label)) != ?", ['personal contact'])
      ->orderBy('display_order')
      ->orderBy('id')
      ->get(['id', 'label']);

    $preferredOrder = [
      'rider_id',
      'name',
      'personal_contact',
      'company_contact',
      'fleet_supervisor',
      'customer_id',
      'designation',
      'attendance',
      'status',
    ];

    $columns = [];
    $added = [];
    $makeTitle = function ($key) {
      $customTitles = [
        'dob' => 'Date of Birth',
        'doj' => 'Date of Joining',
        'customer_id' => 'Project',
        'personal_contact' => 'Personal Contact',
        'company_contact' => 'Company Contact',
        'designation' => 'Designation',
        'recruiter_id' => 'Recruiter',
      ];

      return $customTitles[$key] ?? \App\Support\ModuleFieldSource::humanizeFieldKey($key);
    };

    foreach ($preferredOrder as $key) {
      if (in_array($key, $dbColumns, true)) {
        $columns[] = ['data' => $key, 'title' => $makeTitle($key)];
        $added[$key] = true;
      }
    }

    foreach ($dbColumns as $key) {
      if (empty($added[$key])) {
        $columns[] = ['data' => $key, 'title' => $makeTitle($key)];
        $added[$key] = true;
      }
    }

    foreach ($assignedCustomFields as $cf) {
      $columns[] = [
        'data' => 'custom_field_values.' . $cf->id,
        'title' => trim((string) $cf->label) !== '' ? $cf->label : ('Custom Field #' . $cf->id),
      ];
    }

    return \App\Support\RoleFieldAccess::filterTableColumns(array_merge($columns, [
      ['data' => 'bike', 'title' => 'Bike'],
      ['data' => 'orders_sum', 'title' => 'Orders'],
      ['data' => 'days', 'title' => 'Days'],
      ['data' => 'balance', 'title' => 'Balance'],
      ['data' => 'action', 'title' => 'Actions'],
      ['data' => 'search', 'title' => 'Search'],
      ['data' => 'control', 'title' => 'Control'],
    ]), 'rider');
  }

  private function findAccessibleRider(int $id): ?Riders
  {
    return Riders::query()->where('id', $id)->first();
  }

  /**
   * Company letterhead payload for rider print / PDF documents.
   *
   * @return array{name:string,brand:string,tagline:string,logo:?string,logo_src:?string,trn:string,tel:string,email:string,address:string}
   */
  private function riderPrintCompanyPayload(): array
  {
    $company = view()->shared('currentCompany');
    $companyId = ($company->id ?? null) ?: CompanyContext::id();
    $branding = app(\App\Services\Agreements\AgreementPdfBranding::class)->forCompany(
      $companyId !== null ? (int) $companyId : null
    );

    $name = trim((string) ($branding['name'] ?? optional($company)->name ?? \App\Helpers\Common::getSetting('company_name') ?? config('app.name') ?? 'Company'));
    $brand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
    if ($brand === '') {
      $brand = explode(' ', $name)[0] ?: 'Company';
    }

    return [
      'name' => $name,
      'brand' => $brand,
      'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
      'logo' => $branding['logo_url'] ?? null,
      'logo_src' => $branding['logo_src'] ?? ($branding['logo_url'] ?? null),
      'trn' => trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? optional($company)->ntn_number ?? $branding['trn'] ?? '')),
      'tel' => trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? $branding['phone'] ?? '')),
      'email' => trim((string) (\App\Helpers\Common::getSetting('company_email') ?? $branding['email'] ?? '')),
      'address' => trim((string) (\App\Helpers\Common::getSetting('company_address') ?? $branding['address'] ?? '')),
    ];
  }

  /**
   * Normalize billing month input to first day of month (Y-m-01).
   */
  private function normalizeBillingMonth($input)
  {
    if (empty($input)) {
      return date('Y-m-01');
    }
    // Accept formats like YYYY-MM or YYYY-MM-DD
    // If only year-month provided, append -01
    if (preg_match('/^\d{4}-\d{2}$/', $input)) {
      return $input . '-01';
    }
    // Try to parse any date string and return first day of that month
    $ts = strtotime($input);
    if ($ts !== false) {
      return date('Y-m-01', $ts);
    }

    // Fallback to current month start
    return date('Y-m-01');
  }

  /**
   * Resolve branch for rider voucher stores from accounts (bank→2nd, else 1st), rider, or request.
   */
  private function resolveVoucherBranchId(Request $request): ?int
  {
    $accountIds = is_array($request->account_id)
      ? $request->account_id
      : array_filter([$request->account_id]);

    $fallback = $request->filled('branch_id') ? (int) $request->branch_id : null;
    $fromAccounts = \App\Support\VoucherAccountKind::resolveVoucherBranchId($accountIds, null);
    if ($fromAccounts !== null) {
      return $fromAccounts;
    }

    if ($fallback !== null) {
      return $fallback;
    }

    $accountId = $accountIds[0] ?? null;
    if (empty($accountId)) {
      return null;
    }

    $account = Accounts::find($accountId);
    if (! $account) {
      return null;
    }

    if (! empty($account->ref_id)) {
      $riderBranchId = Riders::where('id', $account->ref_id)->value('branch_id');
      if (! empty($riderBranchId)) {
        return (int) $riderBranchId;
      }
    }

    if (! empty($account->branch_id)) {
      return (int) $account->branch_id;
    }

    return null;
  }

  /**
   * Fill missing branch_id on voucher requests from the rider/account.
   */
  private function mergeVoucherBranchId(Request $request): void
  {
    $branchId = $this->resolveVoucherBranchId($request);
    if ($branchId !== null) {
      $request->merge(['branch_id' => $branchId]);
    }
  }

  /**
   * Build validation rules for dynamic rider fields based on Role Field Permissions.
   */
  private function dynamicFieldRules(): array
  {
    $rules = [];
    $riderColumns = array_flip(Schema::getColumnListing('riders'));

    foreach (RiderCustomField::allFixedFieldKeys() as $fieldKey) {
      if (! isset($riderColumns[$fieldKey])) {
        continue;
      }
      if (
        \App\Support\RoleFieldAccess::isRequired('rider', $fieldKey)
        && \App\Support\RoleFieldAccess::canEdit('rider', $fieldKey)
      ) {
        $rules[$fieldKey] = 'required';
      }
    }

    RiderCustomField::query()
      ->whereNotNull('category_id')
      ->get(['id'])
      ->each(function ($field) use (&$rules) {
        $cfName = 'cf_' . $field->id;
        if (
          \App\Support\RoleFieldAccess::isRequired('rider', $cfName)
          && \App\Support\RoleFieldAccess::canEdit('rider', $cfName)
        ) {
          $rules['custom_field_values.' . $field->id] = 'required';
        }
      });

    return $rules;
  }

  /**
   * Build rider create/update validation rules from Role Field Permissions + rider table columns.
   */
  private function riderValidationRules(?int $ignoreRiderId = null): array
  {
    $rules = Riders::$rules;
    $riderColumns = array_flip(Schema::getColumnListing('riders'));

    $normalizePresenceRule = function ($rule, bool $required) {
      if (is_array($rule)) {
        $tokens = array_values(array_filter($rule, function ($item) {
          return ! is_string($item) || ($item !== 'required' && $item !== 'nullable');
        }));
        array_unshift($tokens, $required ? 'required' : 'nullable');

        return $tokens;
      }

      $tokens = array_values(array_filter(explode('|', (string) $rule), function ($item) {
        return $item !== '' && $item !== 'required' && $item !== 'nullable';
      }));
      array_unshift($tokens, $required ? 'required' : 'nullable');

      return implode('|', $tokens);
    };

    $fixedKeys = RiderCustomField::allFixedFieldKeys();

    foreach ($fixedKeys as $fieldKey) {
      if (! isset($riderColumns[$fieldKey])) {
        continue;
      }
      $isRequired = \App\Support\RoleFieldAccess::isRequired('rider', $fieldKey)
        && \App\Support\RoleFieldAccess::canEdit('rider', $fieldKey);
      $baseRule = $rules[$fieldKey] ?? 'nullable';
      $rules[$fieldKey] = $normalizePresenceRule($baseRule, $isRequired);
    }

    // Replace string unique:* rules so soft-deleted riders are excluded on create and update.
    foreach ($this->riderUniqueFieldKeys() as $uniqueKey) {
      if (! isset($riderColumns[$uniqueKey])) {
        continue;
      }
      $baseRule = $rules[$uniqueKey] ?? 'nullable|string|max:191';
      $tokens = is_array($baseRule) ? $baseRule : explode('|', (string) $baseRule);
      $tokens = array_values(array_filter($tokens, function ($token) {
        return ! (is_string($token) && str_starts_with($token, 'unique:'));
      }));
      $uniqueRule = $this->riderUniqueFieldRule($uniqueKey, $ignoreRiderId);
      if ($uniqueRule !== null) {
        $tokens[] = $uniqueRule;
      }
      $rules[$uniqueKey] = $tokens;
    }

    return array_merge($rules, $this->dynamicFieldRules());
  }

  /**
   * @return list<string>
   */
  private function riderUniqueFieldKeys(): array
  {
    return ['rider_id', 'name', 'passport'];
  }

  private function riderUniqueFieldRule(string $column, ?int $ignoreRiderId = null): ?\Illuminate\Validation\Rules\Unique
  {
    if (! Schema::hasColumn('riders', $column)) {
      return null;
    }

    return CompanyScope::unique('riders', $column, $ignoreRiderId);
  }

  public function __construct(RidersRepository $ridersRepo)
  {
    $this->ridersRepository = $ridersRepo;
  }

  /**
   * Display a listing of the Riders.
   */
  public function index(Request $request)
  {
    if (! \App\Support\RoleFieldAccess::canAccessModule('rider')) {
      abort(403, 'Unauthorized action.');
    }

    $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
    $favoriteIds = array_map('intval', auth()->user()->favorite_rider_ids ?? []);
    $query = $this->buildRidersIndexQuery($request, $favoriteIds);
    $data = $this->applyPagination($query, $paginationParams);

    return view('riders.index', array_merge([
      'data' => $data,
      'tableColumns' => $this->buildRidersIndexTableColumns(),
      'riderTopStatusFilterOptions' => $this->riderTopStatusFilterOptions(),
      'hideModuleTopBarSlider' => true,
      'favoriteRiderIds' => $favoriteIds,
    ], $this->moduleTopBarListingData($request, 'riders')));
  }

  /**
   * Handle AJAX filter requests for riders listing
   */
  public function filterAjax(Request $request)
  {
    $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
    $favoriteIds = array_map('intval', auth()->user()->favorite_rider_ids ?? []);
    $query = $this->buildRidersIndexQuery($request, $favoriteIds);
    $data = $this->applyPagination($query, $paginationParams);

    $tableData = view('riders.table', [
      'data' => $data,
      'tableColumns' => $this->buildRidersIndexTableColumns(),
      'favoriteRiderIds' => $favoriteIds,
    ])->render();

    $paginationLinks = method_exists($data, 'total')
      ? view('components.riders-demo-pagination', ['paginator' => $data])->render()
      : '';

    return response()->json([
      'success' => true,
      'html' => $tableData,
      'pagination' => $paginationLinks,
      'total' => method_exists($data, 'total') ? $data->total() : $data->count(),
      'per_page' => method_exists($data, 'perPage') ? $data->perPage() : $data->count(),
    ]);
  }

  /**
   * Show the form for creating a new Riders.
   */
  public function create()
  {
    $riderCategories = RiderCategory::orderBy('display_order')->orderBy('id')->get();
    $fieldsByCategory = RiderCustomField::fieldsByCategoryForForm();

    return view('riders.create', compact('riderCategories', 'fieldsByCategory'));
  }

  /**
   * Store a newly created Riders in storage.
   */
  public function store(Request $request)
  {

    DB::beginTransaction();
    $request->validate($this->riderValidationRules());

    $input = $request->all();
    if (array_key_exists('rider_status', $input)) {
      if ($denied = $this->denyStatusChangeFlashRedirect()) {
        DB::rollBack();

        return $denied;
      }
      $statusName = trim((string) $input['rider_status']);
      if ($statusName !== '' && ! RiderStatusPermissionSync::canAccessStatusName($statusName)) {
        DB::rollBack();
        Flash::error('You do not have permission for this Rider Status.');

        return redirect()->back()->withInput();
      }
    }
    if (Schema::hasColumn('riders', 'company_id')) {
      $input['company_id'] = auth()->user()->company_id;
    }
    $input = SimAssigneeContactSync::stripManagedContactFromRequestData($input, null, 'rider');
    $input = \App\Support\RoleFieldAccess::stripNonEditableInput($input, 'rider');
    $items = $request->get('items');

    $riders = $this->ridersRepository->create($input);
    if ($riders) {

      /* $parentAccount = Accounts::firstOrCreate(
                ['name' => 'Riders', 'account_type' => 'Liability', 'parent_id' => null],
                ['name' => 'Riders', 'account_type' => 'Liability', 'account_code' => Account::code()]
              ); */
      $parentAccount = \App\Support\GlobalAccounts::id('RIDERS');
      $account = new Accounts;
      $account->account_code = 'RD' . str_pad($riders->rider_id, 4, '0', STR_PAD_LEFT);
      $account->name = $riders->name;
      $account->account_type = 'Liability';
      $account->ref_name = 'Rider';
      $account->company_id = auth()->user()->company_id;
      $account->parent_id = $parentAccount;
      $account->ref_id = $riders->id;
      $account->branch_id = $riders->branch_id;
      $account->is_locked = true;
      $account->save();

      if ($items) {
        foreach ($items['id'] as $key => $val) {
          if ($items['id'][$key] != 0) {
            $riderItemPrice = new RiderItemPrice;
            $riderItemPrice->item_id = $items['id'][$key];
            $riderItemPrice->price = isset($item['price'][$key]) ? $items['price'][$key] : 0;
            $riderItemPrice->RID = $riders->id;
            $riderItemPrice->save();
          }
        }
      }

      $riders->account_id = $account->id;
      $riders->status = 3;
      $riders->save();
    }

    DB::commit();

    // Check if request is AJAX
    if (request()->ajax()) {
      return response()->json([
        'success' => true,
        'message' => 'Rider created successfully!',
        'redirect_url' => route('riders.index'),
      ]);
    }

    Flash::success('Rider created successfully.');

    return redirect(route('riders.index'));

    DB::rollback();

    // Handle duplicate entry error
    if ($e->getCode() == 23000) {
      $errorMessage = 'A rider with this ID already exists. Please use a different Rider ID.';

      if (request()->ajax()) {
        return response()->json([
          'success' => false,
          'message' => $errorMessage,
          'errors' => [
            'rider_id' => ['A rider with this ID already exists.'],
          ],
        ], 422);
      }

      Flash::error($errorMessage);

      return redirect()->back()->withInput();
    }

    // Handle other database errors
    Log::error('Rider creation error: ' . $e->getMessage());

    if (request()->ajax()) {
      return response()->json([
        'success' => false,
        'message' => 'An error occurred while creating the rider. Please try again.',
      ], 500);
    }

    Flash::error('An error occurred while creating the rider. Please try again.');

    return redirect()->back()->withInput();
  }

  /**
   * Display the specified Riders.
   */
  public function show($company_slug, $id)
  {
    $rider = $this->findAccessibleRider((int) $id);
    if (empty($rider)) {

      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    if (! empty($rider->branch_id) && ! in_array($rider->branch_id, app('user_branches'))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    // $rider_items = $rider->items;
    $result = $rider->toArray();
    $job_status = JobStatus::where('RID', $id)->orderByDesc('id')->get();
    $fieldsByCategory = RiderCustomField::appendCompanyContactProfileField(
      RiderCustomField::fieldsByCategoryForForm()
    );

    // Get dropdown data for edit forms
    $countries = Countries::query()->orderBy('name')->pluck('name', 'id')->prepend('Select', '');
    $vendors = Vendors::pluck('name', 'id')->prepend('Select', '');
    $customers = Customers::pluck('name', 'id')->prepend('Select', '');

    return view('riders.show_fields', compact('result', 'rider', 'job_status', 'countries', 'vendors', 'customers', 'fieldsByCategory'));
  }

  /**
   * Show the form for editing the specified Riders.
   */
  public function edit($company_slug, $id)
  {
    $riders = $this->findAccessibleRider((int) $id);
    if ($riders) {
      $riders->load('items');
    }

    if (empty($riders)) {
      Flash::error('Riders not found');

      return redirect(route('riders.index'));
    }

    $riderCategories = RiderCategory::orderBy('display_order')->orderBy('id')->get();
    $fieldsByCategory = RiderCustomField::fieldsByCategoryForForm();

    return view('riders.edit', compact('riders', 'riderCategories', 'fieldsByCategory'));
  }

  /**
   * Update the specified Riders in storage.
   */
  public function update($company_slug, $id, Request $request)
  {
    $request->validate($this->riderValidationRules((int) $id));
    $riders = $this->findAccessibleRider((int) $id);
    // $items = $riders->items;
    $items = $request->get('items');
    if (empty($riders)) {
      Flash::error('Riders not found');

      return redirect(route('riders.index'));
    }
    if (array_key_exists('rider_status', $request->all())) {
      if ($denied = $this->denyStatusChangeFlashRedirect()) {
        return $denied;
      }
      $statusName = trim((string) $request->input('rider_status'));
      if ($statusName !== '' && ! RiderStatusPermissionSync::canAccessStatusName($statusName)) {
        Flash::error('You do not have permission for this Rider Status.');

        return redirect()->back()->withInput();
      }
    }
    $data = $request->except(['_token', 'items', 'document_files']);
    if (Schema::hasColumn('riders', 'company_id')) {
      $data['company_id'] = auth()->user()->company_id;
    }
    $data = SimAssigneeContactSync::stripManagedContactFromRequestData($data, $riders, 'rider');
    $data = \App\Support\RoleFieldAccess::stripNonEditableInput($data, 'rider', is_array($riders->custom_field_values ?? null) ? $riders->custom_field_values : []);

    $documentErrors = RiderDocumentReplacement::validationErrors($riders, $request, $data);
    if ($documentErrors !== []) {
      throw ValidationException::withMessages($documentErrors);
    }

    $prevCustomerId = $riders->customer_id;
    $prevFleetSupervisor = $riders->fleet_supervisor;

    DB::transaction(function () use ($riders, $request, $data) {
      RiderDocumentReplacement::storeUploadedFiles($riders, $request, $data);
      $riders->update($data);
    });
    if (array_key_exists('customer_id', $data) && (string) $prevCustomerId !== (string) ($riders->customer_id ?? '')) {
      RiderHistoryLogger::projectChange(
        (int) $riders->id,
        $prevCustomerId !== null && $prevCustomerId !== '' ? (string) $prevCustomerId : null,
        (string) ($riders->customer_id ?? ''),
        $prevCustomerId ? optional(Customers::find($prevCustomerId))->name : null,
        optional(Customers::find($riders->customer_id))->name,
        now()->toDateString(),
        'rider_profile',
        RiderHistoryLogger::resolveBranchId($riders),
        $riders->fresh()
      );
    }
    if (array_key_exists('fleet_supervisor', $data)) {
      RiderHistoryLogger::fleetSupervisorChange(
        $riders->fresh(),
        $prevFleetSupervisor,
        $riders->fleet_supervisor,
        now()->toDateString(),
        Bikes::where('rider_id', $riders->id)->first()
      );
    } elseif (array_key_exists('status', $data) || array_key_exists('rider_status', $data)) {
      Riders::syncDisplayStatus($riders->fresh());
    }
    if ($riders) {

      $riders->account->name = $riders->name;
      $riders->account->account_code = 'RD' . str_pad($riders->rider_id, 4, '0', STR_PAD_LEFT);
      $riders->account->save();

      if ($request->items) {
        RiderItemPrice::where('RID', $id)->delete();
        $items = $request->items;
        foreach ($items['id'] as $key => $val) {

          $riderItemPrice = new RiderItemPrice;
          $riderItemPrice->item_id = $items['id'][$key];
          $riderItemPrice->price = $items['price'][$key] ?? 0;
          $riderItemPrice->RID = $riders->id;
          $riderItemPrice->save();
        }
      }
    }
    // Check if request is AJAX
    if (request()->ajax()) {
      return response()->json([
        'success' => true,
        'message' => 'Rider information updated successfully!',
        'redirect_url' => route('riders.index'),
      ]);
    }

    /*     Flash::success('Riders updated successfully.');
         */
    return redirect(route('riders.index'));
  }

  /**
   * Remove the specified Riders from storage (soft delete).
   *
   * @throws \Exception
   */
  public function destroy($company_slug, $id)
  {
    $riders = $this->findAccessibleRider((int) $id);

    if (empty($riders)) {
      return delete_error_response('Riders not found', route('riders.index'), 404);
    }

    $isAdministrator = Auth::user()?->isAdmin() === true;

    // Block before any delete request / soft-delete when the linked account has activity.
    if ($blockReason = linked_account_delete_block_reason(resolve_linked_account_id($riders), 'Rider')) {
      return delete_error_response($blockReason, route('riders.index'));
    }

    // Non-administrators cannot delete a rider that still has related records.
    // Administrators may proceed and also remove the Chart of Accounts account (soft delete).
    if (! $isAdministrator) {
      // Check if rider has any vouchers (by ref_id or rider_id)
      $vouchersCount = Vouchers::where(function ($query) use ($id) {
        $query->where('ref_id', $id)->orWhere('rider_id', $id);
      })->count();

      if ($vouchersCount > 0) {
        return delete_error_response(
          'Cannot delete rider. The rider has ' . $vouchersCount . ' voucher(s). Please remove all vouchers first.',
          route('riders.index')
        );
      }

      // Check for other related records
      $relatedRecords = [];

      // Check rider invoices
      $riderInvoicesCount = RiderInvoices::where('rider_id', $id)->count();
      if ($riderInvoicesCount > 0) {
        $relatedRecords[] = $riderInvoicesCount . ' invoice(s)';
      }

      // Check rider activities
      $riderActivitiesCount = RiderActivities::where('rider_id', $id)->count();
      if ($riderActivitiesCount > 0) {
        $relatedRecords[] = $riderActivitiesCount . ' activity record(s)';
      }

      // Check rider attendance
      $riderAttendanceCount = RiderAttendance::where('rider_id', $id)->count();
      if ($riderAttendanceCount > 0) {
        $relatedRecords[] = $riderAttendanceCount . ' attendance record(s)';
      }

      // Check rider emails
      $riderEmailsCount = RiderEmails::where('rider_id', $id)->count();
      if ($riderEmailsCount > 0) {
        $relatedRecords[] = $riderEmailsCount . ' email record(s)';
      }

      // Check rider item prices
      $riderItemPricesCount = RiderItemPrice::where('RID', $id)->count();
      if ($riderItemPricesCount > 0) {
        $relatedRecords[] = $riderItemPricesCount . ' item price record(s)';
      }

      // Check bikes
      $bikesCount = Bikes::where('rider_id', $id)->count();
      if ($bikesCount > 0) {
        $relatedRecords[] = $bikesCount . ' bike assignment(s)';
      }

      // Check bike history
      $bikeHistoryCount = BikeHistory::where('rider_id', $id)->count();
      if ($bikeHistoryCount > 0) {
        $relatedRecords[] = $bikeHistoryCount . ' bike history record(s)';
      }

      // Check RTA fines
      $rtaFinesCount = RtaFines::where('rider_id', $id)->count();
      if ($rtaFinesCount > 0) {
        $relatedRecords[] = $rtaFinesCount . ' RTA fine record(s)';
      }

      // Check Salik records
      $salikCount = salik::where('rider_id', $id)->count();
      if ($salikCount > 0) {
        $relatedRecords[] = $salikCount . ' Salik record(s)';
      }

      // Check visa expenses
      $visaExpensesCount = visa_expenses::where('rider_id', $riders->account_id)->count();
      if ($visaExpensesCount > 0) {
        $relatedRecords[] = $visaExpensesCount . ' visa expense record(s)';
      }

      // Check visa installment plans
      $visaInstallmentCount = visa_installment_plan::where('rider_id', $riders->account_id)->count();
      if ($visaInstallmentCount > 0) {
        $relatedRecords[] = $visaInstallmentCount . ' visa installment plan record(s)';
      }

      // Check job status
      $jobStatusCount = JobStatus::where('RID', $id)->count();
      if ($jobStatusCount > 0) {
        $relatedRecords[] = $jobStatusCount . ' job status record(s)';
      }

      // Check files
      $filesCount = Files::where('type_id', $id)->where('type', 'rider')->count();
      if ($filesCount > 0) {
        $relatedRecords[] = $filesCount . ' file(s)';
      }

      // If there are any related records, prevent deletion
      if (! empty($relatedRecords)) {
        return delete_error_response(
          'Cannot delete rider. The rider has the following related records: ' . implode(', ', $relatedRecords) . '. Please remove all related records first.',
          route('riders.index')
        );
      }
    }

    // Track cascaded deletions
    $cascadedItems = [];

    // Store rider data BEFORE deleting (important!)
    $riderId = $riders->id;
    $riderName = $riders->name . ' (' . $riders->rider_id . ')';
    $relatedAccount = $riders->account;
    if (! $relatedAccount && $riders->account_id) {
      $relatedAccount = Accounts::find($riders->account_id);
    }
    if (! $relatedAccount) {
      $relatedAccount = Accounts::where('ref_name', 'Rider')->where('ref_id', $riders->id)->first();
    }

    // Set deleted_by if column exists
    if (Schema::hasColumn('riders', 'deleted_by')) {
      $riders->deleted_by = Auth::id();
      $riders->save();
    }

    // Soft delete the rider
    $riders->delete();

    // Soft-delete the Chart of Accounts entry. Administrators may do this even when
    // the account has transactions (same as AccountsController::destroy).
    if ($relatedAccount && ($isAdministrator || Transactions::where('account_id', $relatedAccount->id)->count() === 0)) {
      $cascadedItems[] = [
        'model' => 'Chart of Accounts',
        'id' => $relatedAccount->id,
        'name' => $relatedAccount->name,
      ];

      $relatedAccount->delete();

      // Log the cascade
      $this->trackCascadeDeletion(
        'App\Models\Riders',
        $riderId,
        $riderName,
        'App\Models\Accounts',
        $relatedAccount->id,
        $relatedAccount->name,
        'hasOne',
        'account',
        'soft'
      );
    }

    // Build cascade message
    $cascadeMessage = '';
    if (! empty($cascadedItems)) {
      $cascadeMessage = ' (Also deleted: ';
      $parts = [];
      foreach ($cascadedItems as $item) {
        $parts[] = "{$item['model']}: {$item['name']}";
      }
      $cascadeMessage .= implode(', ', $parts) . ')';
    }

    $trashUrl = route('settings-panel.trash.index') . '?module=riders';
    if (wants_delete_json()) {
      $response = delete_json_response('Rider', $trashUrl);
      if ($cascadeMessage !== '' && ! request()->attributes->get('delete_approval_created')) {
        $data = $response->getData(true);
        $data['message'] = 'Rider moved to Recycle Bin' . $cascadeMessage
          . '. <a href="' . e($trashUrl) . '" class="alert-link">View Recycle Bin</a> to restore if needed.';
        $response->setData($data);
      }

      return $response;
    }

    Flash::success('Rider moved to Recycle Bin' . $cascadeMessage . '. <a href="' . $trashUrl . '" class="alert-link">View Recycle Bin</a> to restore if needed.')->important();

    return redirect(route('riders.index'));
  }

  public function getItems(Request $request)
  {
    /* $random = rand(0,999);
        $row = '<td>';
        $row .= '<select name="items['.$random.'][item_id]" class="form-control form-control-sm""><option value="0">Select Item</option>';
            $items = Item::all();
            foreach($items as $item){
                $row .='<option value="'.$item->id.'">'.$item->item_name.' - '.$item->pirce.'</option>';
            }
        $row .='</select></td>';
        $row .='<td><label>Price: &nbsp;</label>';
        $row .='<input type="number" step="any" name="items['.$random.'][price]" /></td>';

        $row .='<td><input type="button" class="ibtnDel btn btn-md btn-xs btn-danger "  value="Delete"></td>'; */

    $item = Item::find($request->item_id);
    $row = '<td width="250"><label>' . $item->item_name . '(Price: ' . $item->pirce . ')</label></td>
      <td width="130"><input type="number" name="items[' . $item->id . ']" id="item-' . $item->id . '" value="' . $request->item_price . '" step="any" class="form-control form-control-sm" /></td>';

    $row .= '<td width="300"><input type="button" class="ibtnDel btn btn-md btn-xs btn-danger "  value="Delete"></td>';

    return $row;
  }
  /*
     *
     */

  public function document($company_slug, $rider_id)
  {
    if (request()->post()) {

      foreach (request('documents') as $document) {

        if ($document['expiry_date']) {
          $data = [];
          if (isset($document['file_name'])) {

            $extension = $document['file_name']->extension();
            $name = $document['type'] . '-' . $rider_id . '-' . time() . '.' . $extension;
            PublicStorageDisk::storeUploadedFile(
              $document['file_name'],
              $document['type'] . '/' . $rider_id,
              $name
            );

            $data['file_name'] = $name;
            $data['file_type'] = $extension;
          }

          $data['type_id'] = $rider_id;
          $data['type'] = $document['type'];
          $data['expiry_date'] = $document['expiry_date'];

          $condition = [
            'type' => $document['type'],
            'type_id' => $rider_id,
          ];

          Files::updateOrCreate($condition, $data);
        } else {
          if (isset($document['file_name'])) {
            return response()->json(['errors' => ['error' => General::file_types($document['type']) . ' expiry date must be selected.']], 422);
          }
        }
      }

      return 1;
    }

    $riders = Riders::find($rider_id);
    if (empty($rider) || (! in_array($rider->branch_id, app('user_branches')) && ! $rider->branch_id)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $files = Files::where('type_id', $rider_id)->get();

    return view('riders.document', compact('files', 'riders'));
  }

  public function timeline($company_slug, $id)
  {
    $riders = $this->findAccessibleRider((int) $id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $job_status = JobStatus::with('user')
      ->where('RID', $id)
      ->orderByDesc('id')
      ->get();

    return view('riders.timeline', compact('riders', 'job_status'));
  }

  public function designDetails($company_slug, $id)
  {
    $riders = $this->findAccessibleRider((int) $id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    return view('riders.design_details', compact('riders'));
  }

  public function history($company_slug, $id)
  {
    $riders = $this->findAccessibleRider((int) $id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    $statusHistories = null;
    $simHistories = null;
    $bikeHistories = null;
    $fuelHistories = null;
    $inventoryHistories = null;
    $projectChangeCount = 0;
    $simHistoryCount = 0;
    $bikeHistoryCount = 0;
    $fuelHistoryCount = 0;
    $inventoryHistoryCount = 0;
    $allowedTabs = ['status', 'sim', 'bike', 'fuel', 'inventory'];
    $activeTab = in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'status';

    $historyBikesById = collect();
    $historyBikesByNumber = collect();

    if (Schema::hasTable('rider_histories')) {
      $statusHistories = RiderHistory::with(['branch', 'customer'])
        ->where('rider_id', $id)
        ->whereNotIn('event_type', ['sim_assign', 'sim_return'])
        ->orderByDesc('effective_date')
        ->orderByDesc('id')
        ->paginate(50, ['*'], 'status_page');
      $projectChangeCount = RiderHistory::where('rider_id', $id)->where('event_type', 'project_change')->count();

      $statusRows = $statusHistories->getCollection();
      $bikeIds = $statusRows
        ->map(function ($row) {
          $meta = is_array($row->meta) ? $row->meta : [];

          return (int) ($meta['bike_id'] ?? 0);
        })
        ->filter()
        ->unique()
        ->values();
      $bikeNumbers = $statusRows
        ->pluck('bike_number')
        ->filter(fn ($n) => filled($n))
        ->map(fn ($n) => trim((string) $n))
        ->unique()
        ->values();

      if ($bikeIds->isNotEmpty() || $bikeNumbers->isNotEmpty()) {
        $bikeQuery = Bikes::query();
        $bikeQuery->where(function ($q) use ($bikeIds, $bikeNumbers) {
          if ($bikeIds->isNotEmpty()) {
            $q->whereIn('id', $bikeIds);
          }
          if ($bikeNumbers->isNotEmpty()) {
            $method = $bikeIds->isNotEmpty() ? 'orWhere' : 'where';
            $q->{$method}(function ($inner) use ($bikeNumbers) {
              $inner->whereIn('plate', $bikeNumbers)
                ->orWhereIn('bike_code', $bikeNumbers);
            });
          }
        });
        $resolvedBikes = $bikeQuery->get();
        $historyBikesById = $resolvedBikes->keyBy('id');
        foreach ($resolvedBikes as $bike) {
          foreach ([$bike->plate, $bike->bike_code] as $key) {
            $key = trim((string) $key);
            if ($key !== '' && ! $historyBikesByNumber->has($key)) {
              $historyBikesByNumber->put($key, $bike);
            }
          }
        }
      }
    }

    if (Schema::hasTable('sim_histories')) {
      $simHistories = SimHistory::with('sim')
        ->where('rider_id', $id)
        ->orderByDesc('note_date')
        ->orderByDesc('id')
        ->paginate(50, ['*'], 'sim_page');
      $simHistoryCount = SimHistory::where('rider_id', $id)->count();
    }

    if (Schema::hasTable('bike_histories')) {
      $bikeHistories = BikeHistory::with(['bike.LeasingCompany'])
        ->where('rider_id', $id)
        ->orderByDesc('note_date')
        ->orderByDesc('id')
        ->paginate(50, ['*'], 'bike_page');
      $bikeHistoryCount = BikeHistory::where('rider_id', $id)->count();
    }

    if (Schema::hasTable('fuel_card_histories')) {
      $fuelHistories = FuelCardHistory::with(['assignedBy', 'returnedBy'])
        ->where('assigned_to', $id)
        ->orderByDesc('assign_date')
        ->orderByDesc('id')
        ->paginate(50, ['*'], 'fuel_page');
      $fuelHistoryCount = FuelCardHistory::where('assigned_to', $id)->count();
      $fuelCardIds = $fuelHistories->getCollection()->pluck('card_id')->filter()->unique()->values();
      $fuelCardsById = $fuelCardIds->isNotEmpty()
        ? FuelCards::with('fuelCompany')->whereIn('id', $fuelCardIds)->get()->keyBy('id')
        : collect();
    } else {
      $fuelCardsById = collect();
    }

    if (Schema::hasTable('rider_inventory_assignments')) {
      $inventoryHistories = RiderInventoryAssignment::with(['inventoryItem', 'customer', 'assignedByUser', 'returnedByUser', 'lostByUser'])
        ->where('rider_id', $id)
        ->orderByDesc('assigned_date')
        ->orderByDesc('id')
        ->paginate(50, ['*'], 'inventory_page');
      $inventoryHistoryCount = RiderInventoryAssignment::where('rider_id', $id)->count();
    }

    return view('riders.history', compact(
      'riders',
      'statusHistories',
      'simHistories',
      'bikeHistories',
      'fuelHistories',
      'fuelCardsById',
      'inventoryHistories',
      'historyBikesById',
      'historyBikesByNumber',
      'projectChangeCount',
      'simHistoryCount',
      'bikeHistoryCount',
      'fuelHistoryCount',
      'inventoryHistoryCount',
      'activeTab'
    ));
  }

  public function contract($company_slug, $id)
  {
    $riders = Riders::find($id);
    if (empty($riders) || (! in_array($riders->branch_id, app('user_branches')) && ! $riders->branch_id)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    return view('riders.contract', compact('riders'));
  }

  public function contract_upload(Request $request, $company_slug, $id)
  {
    if (isset($request->contract)) {

      $doc = $request->contract;
      $extension = $doc->extension();
      $name = time() . '.' . $extension;
      PublicStorageDisk::storeUploadedFile($doc, 'contract', $name);

      $rider = Riders::find($request->id);
      if (isset($rider->contract)) {
        PublicStorageDisk::delete('contract/' . $rider->contract);
      }

      $rider->contract = $name;
      $rider->save();

      return redirect(route('riders.index'))->with('success', $rider->name . '( ' . $rider->rider_id . ' ) Contract uploaded.');
    } else {
      $rider = Riders::findOrFail($id);

      AgreementCategory::ensureDefaultsForCompany();

      return app(ModuleContractController::class)->modal($request, $company_slug, 'riders', (int) $id);
    }
  }

  public function picture_upload(Request $request, $company_slug, $id)
  {
    if (isset($request->image_name)) {

      $image_name = $request->image_name;
      $extension = $image_name->extension();
      $name = time() . '.' . $extension;
      PublicStorageDisk::storeUploadedFile($image_name, 'profile', $name);

      $rider = Riders::find($request->id);
      if (isset($rider->image_name)) {
        PublicStorageDisk::delete('profile/' . $rider->image_name);
      }

      $rider->image_name = $name;
      $rider->save();

      if (request()->ajax()) {
        return response()->json(['success' => true, 'message' => 'Profile picture uploaded successfully.']);
      }

      Flash::success('Profile picture uploaded successfully.');

      return redirect()->back();
      // redirect(url('rider'))->with('success', $rider->name . '( ' . $rider->rider_id . ' ) Profile Picture uploaded.');
    }
  }

  public function job_status($company_slug, $id, Request $request)
  {
    $riders = Riders::find($id);

    if ($request->isMethod('post')) {
      JobStatus::create([
        'RID' => $id,
        'job_status' => $request->input('job_status', 1),
        'reason' => $request->input('reason'),
        'status_by' => auth()->id(),
      ]);

      /*  $rider = Riders::find($id);
             $rider->job_status = $input['job_status'];
             $rider->save(); */
      return response()->json([
        'success' => true,
        'message' => 'Timeline added successfully',
      ]);
    }

    return view('riders.job_status-modal', compact('riders'));
  }

  public function updateRider()
  {
    $riders = Riders::all();

    $parentAccount = Accounts::firstOrCreate(
      ['name' => 'Riders', 'account_type' => 'Liability', 'parent_id' => null],
      ['name' => 'Riders', 'account_type' => 'Liability', 'account_code' => Account::code()]
    );

    foreach ($riders as $rider) {

      $account = new Accounts;
      $account->account_code = 'RD' . str_pad($rider->rider_id, 4, '0', STR_PAD_LEFT);
      $account->name = $rider->name;
      $account->account_type = 'Liability';
      $account->ref_name = 'Rider';
      $account->parent_id = $parentAccount->id;
      $account->ref_id = $rider->id;
      $account->is_locked = true;
      $account->save();

      $rider->account_id = $account->id;
      $rider->save();
    }
  }

  public function ledger($company_slug, $rider_id, LedgerDataTable $ledgerDataTable)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $files = Transactions::where('account_id', $riders->account_id)->get();
    $account_id = $riders->account_id;

    return $ledgerDataTable
      ->with(['account_id' => $account_id, 'ledger_context' => 'rider'])
      ->render('riders.ledger', compact('files', 'riders'));
  }

  public function items($company_slug, $rider_id)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    return view('riders.items', compact('riders'));
  }

  public function additems($company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider) || (! empty($rider->branch_id) && ! in_array($rider->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    return view('riders.additems', compact('rider'));
  }

  public function storeitems(Request $request, $company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);

    if (empty($rider)) {
      return response()->json([
        'success' => false,
        'message' => 'Rider not found',
      ], 404);
    }

    try {
      if ($request->items) {
        $items = $request->items;
        $duplicates = [];
        $usedItems = [];

        // Check for duplicates in the submitted items
        foreach ($items['id'] as $key => $val) {
          if ($val != 0) {
            if (in_array($val, $usedItems)) {
              $duplicates[] = $val;
            }
            $usedItems[] = $val;
          }
        }

        // Check for existing items
        foreach ($usedItems as $itemId) {
          $existingItem = RiderItemPrice::where('RID', $rider_id)
            ->where('item_id', $itemId)
            ->first();
          if ($existingItem) {
            $duplicates[] = $itemId;
          }
        }

        if (! empty($duplicates)) {
          $duplicateItems = Items::whereIn('id', array_unique($duplicates))->pluck('name');

          return response()->json([
            'success' => false,
            'message' => 'The following items are duplicates or already assigned: ' . implode(', ', $duplicateItems->toArray()),
          ], 422);
        }

        // If no duplicates, proceed with saving
        foreach ($items['id'] as $key => $val) {
          if ($val != 0) {
            $riderItemPrice = new RiderItemPrice;
            $riderItemPrice->item_id = $val;
            $riderItemPrice->price = $items['price'][$key] ?? 0;
            $riderItemPrice->RID = $rider_id;
            $riderItemPrice->save();
          }
        }

        return response()->json([
          'success' => true,
          'message' => 'Items added successfully',
        ]);
      }
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error adding items: ' . $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Add a single item for a rider (inline add)
   */
  public function additem(Request $request, $company_slug, $rider_id)
  {
    try {
      $request->validate([
        'item_id' => 'required|integer|min:1',
        'price' => 'required|numeric|min:0',
      ]);

      $rider = $this->ridersRepository->find($rider_id);
      if (empty($rider)) {
        return response()->json([
          'success' => false,
          'message' => 'Rider not found',
        ], 404);
      }

      // Check duplicate in DB
      $exists = RiderItemPrice::where('RID', $rider_id)
        ->where('item_id', $request->item_id)
        ->exists();

      if ($exists) {
        return response()->json([
          'success' => false,
          'message' => 'This item is already assigned to the rider',
        ], 422);
      }

      $rip = new RiderItemPrice;
      $rip->RID = $rider_id;
      $rip->item_id = (int) $request->item_id;
      $rip->price = (float) $request->price;
      $rip->save();

      $item = Items::find($rip->item_id);

      return response()->json([
        'success' => true,
        'message' => 'Item added successfully',
        'data' => [
          'id' => $rip->id,
          'item_id' => $rip->item_id,
          'item_name' => $item->name ?? 'Item',
          'price' => $rip->price,
        ],
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error adding item: ' . $e->getMessage(),
      ], 500);
    }
  }

  public function edititem($rider_id, $company_slug, $item_id)
  {
    try {
      $riderItem = RiderItemPrice::where('RID', $rider_id)
        ->where('id', $item_id)
        ->firstOrFail();

      return response()->json([
        'success' => true,
        'data' => $riderItem,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Item not found',
      ], 404);
    }
  }

  public function updateitem(Request $request, $company_slug, $rider_id, $item_id)
  {
    try {
      // Check if item already exists for this rider
      $existingItem = RiderItemPrice::where('RID', $rider_id)
        ->where('item_id', $request->item_id)
        ->where('id', '!=', $item_id)
        ->first();

      if ($existingItem) {
        return response()->json([
          'success' => false,
          'message' => 'This item is already assigned to the rider',
        ], 422);
      }

      $riderItem = RiderItemPrice::where('RID', $rider_id)
        ->where('id', $item_id)
        ->firstOrFail();

      $riderItem->item_id = $request->item_id;
      $riderItem->price = $request->price;
      $riderItem->save();

      return response()->json([
        'success' => true,
        'message' => 'Item updated successfully',
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating item: ' . $e->getMessage(),
      ], 500);
    }
  }

  public function deleteitem($rider_id, $company_slug, $item_id)
  {
    try {
      $riderItem = RiderItemPrice::where('RID', $rider_id)
        ->where('id', $item_id)
        ->firstOrFail();

      $riderItem->delete();
      Flash::success('Rider item deleted successfully.');

      return redirect()->back();
    } catch (\Exception $e) {
      Flash::error('Error deleting rider item: ' . $e->getMessage());

      return redirect()->back();
    }
  }

  public function attendance($company_slug, $rider_id, RiderAttendanceDataTable $riderAttendanceDataTable)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    return $riderAttendanceDataTable->with(['rider_id' => $rider_id, 'riders' => $riders])->render('riders.attendance');
  }

  public function activities($company_slug, $rider_id)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $month = request('month') ?? date('Y-m');
    $filters = [
      'rider_id' => $rider_id,
      'month' => $month,
    ];

    // Parse month to get year and month
    $year = date('Y', strtotime($month . '-01'));
    $monthNum = date('m', strtotime($month . '-01'));

    $query = RiderActivities::where('rider_id', $rider_id)
      ->whereYear('date', $year)
      ->whereMonth('date', $monthNum);

    $data = $query->orderBy('date', 'desc')->get();

    // Match Valid Day badge logic used in the activities table.
    $dayStatus = static function ($item): string {
      $orders = (float) ($item->delivered_orders ?? 0);
      $hours = (float) ($item->login_hr ?? 0);
      if ($hours == 0.0) {
        return 'off';
      }
      if (($orders >= 5 && $hours >= 10) || ($orders >= 10)) {
        return 'valid';
      }

      return 'invalid';
    };

    $totals = [
      'working_days' => $data->count(),
      'valid_days' => $data->filter(fn($item) => $dayStatus($item) === 'valid')->count(),
      'invalid_days' => $data->filter(fn($item) => $dayStatus($item) === 'invalid')->count(),
      'off_days' => $data->filter(fn($item) => $dayStatus($item) === 'off')->count(),
      'total_orders' => $data->sum('delivered_orders'),
      'total_rejected' => $data->sum('rejected_orders'),
      'total_hours' => $data->sum('login_hr'),
      'avg_ontime' => $data->where('ontime_orders_percentage', '>', 0)->avg('ontime_orders_percentage') ?? 0,
    ];

    // Convert average ontime to percentage
    $totals['avg_ontime'] = $totals['avg_ontime'] * 100;

    return view('riders.activities', compact('data', 'filters', 'totals', 'riders'));
  }

  public function activitiesPdf($company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $month = request('month') ?? date('Y-m');
    $filters = [
      'rider_id' => $rider_id,
      'month' => $month,
    ];

    // Parse month to get year and month
    $year = date('Y', strtotime($month . '-01'));
    $monthNum = date('m', strtotime($month . '-01'));

    $query = RiderActivities::where('rider_id', $rider_id)
      ->whereYear('date', $year)
      ->whereMonth('date', $monthNum);

    // Get all data for totals calculation
    $allData = $query->orderBy('date', 'desc')->get();

    // Limit to 30 rows for display
    $data = $allData->take(30);

    // Calculate totals from all data (not just displayed rows)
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

    $printCompany = $this->riderPrintCompanyPayload();
    $printRider = [
      'name' => trim((string) ($rider->name ?? '')),
      'id' => trim((string) ($rider->rider_id ?? $rider->id ?? '')),
      'project' => trim((string) (optional($rider->customer)->name ?? '—')) ?: '—',
      'bike' => trim((string) ($rider->bike_number ?? optional($rider->bikes()->orderByDesc('id')->first())->plate ?? '—')) ?: '—',
      'nationality' => trim((string) ($rider->nationality_name ?? '')) ?: '—',
      'doj' => ! empty($rider->doj) ? General::DateFormat($rider->doj) : '—',
      'phone' => trim((string) ($rider->personal_contact ?? $rider->company_contact ?? '—')) ?: '—',
    ];
    if ($printRider['nationality'] === '—' && ! empty($rider->nationality)) {
      $printRider['nationality'] = trim((string) (company_table('countries')->where('id', $rider->nationality)->value('name') ?? '—')) ?: '—';
    }
    $issued = now()->format('d-M-Y');
    $periodLabel = date('M-Y', strtotime($month . '-01'));

    $dompdf = new Dompdf;
    $html = view('riders.activities_pdf', compact(
      'data',
      'filters',
      'totals',
      'rider',
      'month',
      'printCompany',
      'printRider',
      'issued',
      'periodLabel'
    ))->render();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');

    $options = $dompdf->getOptions();
    $options->set([
      'defaultFont' => 'Arial',
      'isHtml5ParserEnabled' => true,
      'isRemoteEnabled' => true,
      'marginTop' => 2,
      'marginBottom' => 2,
      'marginLeft' => 2,
      'marginRight' => 2,
      'enableCssFloat' => false,
    ]);
    $dompdf->setOptions($options);

    $dompdf->render();

    $filename = 'Rider_Activities_' . ($rider->name ?? $rider_id) . '_' . $month . '.pdf';

    return response()->streamDownload(function () use ($dompdf) {
      echo $dompdf->output();
    }, $filename, [
      'Content-Type' => 'application/pdf',
    ]);
  }

  public function activitiesPrint($company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $month = request('month') ?? date('Y-m');
    $filters = [
      'rider_id' => $rider_id,
      'month' => $month,
    ];

    // Parse month to get year and month
    $year = date('Y', strtotime($month . '-01'));
    $monthNum = date('m', strtotime($month . '-01'));

    $query = RiderActivities::where('rider_id', $rider_id)
      ->whereYear('date', $year)
      ->whereMonth('date', $monthNum);

    // Get all data for totals calculation
    $allData = $query->orderBy('date', 'desc')->get();

    // Limit to 30 rows for display
    $data = $allData->take(30);

    // Calculate totals from all data (not just displayed rows)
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

    $printCompany = $this->riderPrintCompanyPayload();
    $printRider = [
      'name' => trim((string) ($rider->name ?? '')),
      'id' => trim((string) ($rider->rider_id ?? $rider->id ?? '')),
      'project' => trim((string) (optional($rider->customer)->name ?? '—')) ?: '—',
      'bike' => trim((string) ($rider->bike_number ?? optional($rider->bikes()->orderByDesc('id')->first())->plate ?? '—')) ?: '—',
      'nationality' => trim((string) ($rider->nationality_name ?? '')) ?: '—',
      'doj' => ! empty($rider->doj) ? General::DateFormat($rider->doj) : '—',
      'phone' => trim((string) ($rider->personal_contact ?? $rider->company_contact ?? '—')) ?: '—',
    ];
    if ($printRider['nationality'] === '—' && ! empty($rider->nationality)) {
      $printRider['nationality'] = trim((string) (company_table('countries')->where('id', $rider->nationality)->value('name') ?? '—')) ?: '—';
    }
    $issued = now()->format('d-M-Y');
    $periodLabel = date('M-Y', strtotime($month . '-01'));

    return view('riders.activities_print', compact(
      'data',
      'filters',
      'totals',
      'rider',
      'month',
      'printCompany',
      'printRider',
      'issued',
      'periodLabel'
    ));
  }

  public function invoices($company_slug, $rider_id, RiderInvoicesDataTable $riderInvoicesDataTable)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    $invoiceRows = RiderInvoices::query()
      ->where('rider_id', $rider_id)
      ->when(request('month'), function ($q) {
        $q->where(DB::raw('DATE_FORMAT(billing_month, "%Y-%m")'), '=', request('month'));
      })
      ->get();

    $invoiceStats = [
      'total' => $invoiceRows->count(),
      'paid' => $invoiceRows->filter(fn ($inv) => $inv->paymentStatusKey() === 'paid')->count(),
      'unpaid' => $invoiceRows->filter(fn ($inv) => $inv->paymentStatusKey() !== 'paid')->count(),
      'balance' => round((float) $invoiceRows->sum(fn ($inv) => (float) $inv->balance), 2),
    ];

    return $riderInvoicesDataTable->with(['rider_id' => $rider_id])->render('riders.invoices', compact('riders', 'invoiceStats'));
  }

  public function emails($company_slug, $rider_id)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    $emails = RiderEmails::query()
      ->with(['user:id,name'])
      ->where('rider_id', $riders->id)
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->get();

    $activitySenders = collect();
    if ($emails->isNotEmpty()) {
      $activitySenders = \App\Models\ActivityLog::query()
        ->where('model_type', RiderEmails::class)
        ->whereIn('action', ['created', 'create'])
        ->whereIn('model_id', $emails->pluck('id'))
        ->with(['user:id,name'])
        ->get()
        ->keyBy('model_id');
    }

    $emailTypeFromSubject = static function (?string $subject): string {
      $s = strtolower(trim((string) $subject));
      if ($s === '') {
        return 'Email';
      }
      if (preg_match('/\b(warn|warning|could not reach|unreachable)\b/', $s)) {
        return 'Warning email';
      }
      if (preg_match('/\b(follow[- ]?up|office|visit)\b/', $s)) {
        return 'Follow-up';
      }
      if (preg_match('/\b(invoice|rinv)\b/', $s)) {
        return 'Invoice';
      }
      if (preg_match('/\b(remind|installment|due)\b/', $s)) {
        return 'Reminder';
      }
      if (preg_match('/\b(notice|schedule|duty)\b/', $s)) {
        return 'Notice';
      }

      return 'Email';
    };

    $normalizeStatus = static function (?string $status): string {
      $s = strtolower(trim((string) $status));
      if (in_array($s, ['sent', 'pending', 'failed'], true)) {
        return $s;
      }

      return 'sent';
    };

    $logRows = $emails->map(function (RiderEmails $row) use ($riders, $activitySenders, $emailTypeFromSubject, $normalizeStatus) {
      $created = $row->created_at ? \Carbon\Carbon::parse($row->created_at) : null;
      $sender = $row->user;
      if (! $sender && $activitySenders->has($row->id)) {
        $sender = optional($activitySenders->get($row->id))->user;
      }
      $senderName = trim((string) ($sender->name ?? ''));
      if ($senderName === '') {
        $senderName = 'System';
      }
      $parts = preg_split('/\s+/', $senderName) ?: [];
      $initial = strtoupper((string) mb_substr($parts[0] ?? 'S', 0, 1));
      $status = $normalizeStatus($row->status);

      return (object) [
        'id' => $row->id,
        'sender' => $senderName,
        'sender_key' => strtolower($senderName),
        'initial' => $initial,
        'subject' => trim((string) ($row->subject ?? '')) ?: '—',
        'type' => $emailTypeFromSubject($row->subject),
        'mail_to' => trim((string) ($row->mail_to ?? '')) ?: '—',
        'rider_name' => trim((string) ($riders->name ?? 'Rider')),
        'rider_code' => trim((string) ($riders->rider_id ?? $riders->id)),
        'status' => $status,
        'day_key' => $created ? $created->format('Y-m-d') : 'unknown',
        'day_label' => $created ? $created->format('d-m-Y') : '—',
        'time_label' => $created ? $created->format('h:i A') : '—',
        'ago' => $created ? $created->diffForHumans() : '',
        'created_at' => $created,
      ];
    });

    $groupedEmails = $logRows
      ->groupBy('day_key')
      ->sortKeysDesc();

    $emailStats = [
      'all' => $logRows->count(),
      'sent' => $logRows->where('status', 'sent')->count(),
      'pending' => $logRows->where('status', 'pending')->count(),
      'failed' => $logRows->where('status', 'failed')->count(),
    ];

    $senderFilters = $logRows
      ->pluck('sender')
      ->unique()
      ->values();

    return view('riders.emails', compact(
      'riders',
      'logRows',
      'groupedEmails',
      'emailStats',
      'senderFilters'
    ));
  }

  /**
   * Import rider vouchers from Excel
   * Expected columns: Rider ID, Billing Month, Date, Amount, Voucher Type, Account_id
   */
  public function importVouchers(Request $request)
  {
    RiderVoucherPermissions::authorize('IMPORT', $request->isMethod('post') ? 'create' : 'view');

    if ($request->isMethod('post')) {
      $request->validate([
        'file' => 'required|mimes:xlsx|max:50000',
        'payment_from' => 'required|integer',
      ], [
        'file.required' => 'Excel file is required',
        'payment_from.required' => 'Select the account to credit',
      ]);

      try {
        Excel::import(new ImportVoucher, $request->file('file'));
        Flash::success('Vouchers imported successfully.');
      } catch (\Throwable $e) {
        Flash::error('Error importing vouchers: ' . $e->getMessage());
      }
    }

    return view('riders.import_vouchers', compact('bank_accounts'));
  }

  /**
   * Standalone page to import rider vouchers (save only into vouchers table).
   * Expected headers: Rider ID, Billing Month, Date, Amount, Voucher Type, Account_id
   */
  public function importRiderVouchers(Request $request)
  {
    RiderVoucherPermissions::authorize('IMPORT', $request->isMethod('post') ? 'create' : 'view');

    if ($request->isMethod('post')) {
      $request->validate([
        'file' => 'required|mimes:xlsx|max:50000',
      ], [
        'file.required' => 'Excel file is required',
      ]);

      try {
        Excel::import(new ImportRiderVoucherOnly, $request->file('file'));

        if ($request->expectsJson() || $request->ajax()) {
          return response()->json([
            'success' => true,
            'message' => 'Rider vouchers imported successfully.',
            'reload' => true,
          ]);
        }

        Flash::success('Rider vouchers imported successfully.');
      } catch (\Throwable $e) {
        if ($request->expectsJson() || $request->ajax()) {
          return response()->json([
            'success' => false,
            'message' => 'Error importing rider vouchers: ' . $e->getMessage(),
          ], 422);
        }

        Flash::error('Error importing rider vouchers: ' . $e->getMessage());
      }

      return redirect()->back();
    }

    // On GET: return modal or full page depending on query
    if ($request->query('modal')) {
      return view('riders.import_rider_voucher_modal');
    }

    return view('riders.import_rider_voucher');
  }

  public function visaloan($company_slug, $rider_id)
  {
    $rider = Riders::find($rider_id);
    if (empty($rider) || (! in_array($rider->branch_id, app('user_branches')) && ! $rider->branch_id)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.visaloan-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  public function advanceloan($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('AL', 'create');
    $rider = Riders::find($rider_id);
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.advanceloan-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  public function files($company_slug, $rider_id)
  {
    $riders = $this->findAccessibleRider((int) $rider_id);
    if (empty($riders) || (! empty($riders->branch_id) && ! in_array($riders->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    $files = CompanyQuery::table('files')
      ->where('type', 'rider')
      ->where('type_id', $rider_id)
      ->get();

    $checklist = RiderDocumentChecklist::forRider($riders);
    $uploadedCount = collect($checklist)->where('status', 'complete')->count();
    $pendingCount = collect($checklist)->whereIn('status', ['missing', 'partial'])->count();
    $missingFiles = [];
    foreach ($checklist as $row) {
      if ($row['status'] === 'complete') {
        continue;
      }
      if ($row['kind'] === 'dual') {
        if (empty($row['front_file'])) {
          $missingFiles[$row['key'] . '_front'] = ($row['front_label'] ?: 'Front') . ' — ' . $row['label'];
        }
        if (empty($row['back_file'])) {
          $missingFiles[$row['key'] . '_back'] = ($row['back_label'] ?: 'Back') . ' — ' . $row['label'];
        }
      } else {
        $missingFiles[$row['key']] = $row['label'];
      }
    }

    return view('riders.document', compact('missingFiles', 'files', 'riders', 'checklist', 'uploadedCount', 'pendingCount'));
  }

  public function inventory($company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider) || (! empty($rider->branch_id) && ! in_array($rider->branch_id, app('user_branches')))) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    $riders = $rider;
    $rider->load(['bikes.LeasingCompany', 'sim.telecomCompany', 'customer']);

    $bike = $rider->bikes;
    $bikeStillAssigned = ! empty($bike);
    $bikeHistory = BikeHistory::query()
      ->with('bike.LeasingCompany')
      ->where('rider_id', $rider->id)
      ->when($bikeStillAssigned, fn($q) => $q->whereNull('return_date'))
      ->orderByDesc('note_date')
      ->orderByDesc('id')
      ->first();
    if (! $bikeHistory) {
      $bikeHistory = BikeHistory::query()
        ->with('bike.LeasingCompany')
        ->where('rider_id', $rider->id)
        ->orderByDesc('note_date')
        ->orderByDesc('id')
        ->first();
    }
    $historyBike = $bike ?: $bikeHistory?->bike;

    $fuelCard = FuelCards::query()
      ->with('fuelCompany')
      ->where('assigned_to', $rider->id)
      ->orderByDesc('id')
      ->first();
    $fuelHistory = FuelCardHistory::query()
      ->where('assigned_to', $rider->id)
      ->when($fuelCard, fn($q) => $q->where('card_id', $fuelCard->id))
      ->orderByDesc('assign_date')
      ->orderByDesc('id')
      ->first();
    if (! $fuelCard) {
      $fuelHistory = FuelCardHistory::query()
        ->where('assigned_to', $rider->id)
        ->orderByDesc('assign_date')
        ->orderByDesc('id')
        ->first();
      if ($fuelHistory) {
        $fuelCard = FuelCards::with('fuelCompany')->find($fuelHistory->card_id);
      }
    }

    $sim = Sims::query()
      ->with('telecomCompany')
      ->where('assign_to', $rider->id)
      ->where(function ($q) {
        $q->where('assign_type', 'rider')->orWhereNull('assign_type');
      })
      ->orderByDesc('id')
      ->first() ?? $rider->sim;
    $simHistory = SimHistory::query()
      ->where('rider_id', $rider->id)
      ->when($sim, fn($q) => $q->where('sim_id', $sim->id))
      ->orderByDesc('note_date')
      ->orderByDesc('id')
      ->first();
    if (! $sim) {
      $simHistory = SimHistory::query()
        ->with('sim.telecomCompany')
        ->where('rider_id', $rider->id)
        ->orderByDesc('note_date')
        ->orderByDesc('id')
        ->first();
      $sim = $simHistory?->sim;
    }

    $accountClosingBalance = null;
    if (! empty($rider->account_id)) {
      $accountClosingBalance = (float) Transactions::where('account_id', $rider->account_id)
        ->sum(DB::raw('debit - credit'));
    }

    $bikeReturned = ! $bikeStillAssigned && $bikeHistory && $bikeHistory->return_date;
    $fuelReturned = $fuelHistory && $fuelHistory->return_date && (! $fuelCard || (int) $fuelCard->assigned_to !== (int) $rider->id);
    if ($fuelCard && (int) $fuelCard->assigned_to === (int) $rider->id) {
      $fuelReturned = false;
    }
    $simReturned = $simHistory && $simHistory->return_date && (! $sim || (int) ($sim->assign_to ?? 0) !== (int) $rider->id);
    if ($sim && (int) $sim->assign_to === (int) $rider->id) {
      $simReturned = false;
    }

    $assignedItems = [
      'bike' => ($historyBike || $bikeHistory) ? [
        'label' => $historyBike ? $historyBike->emiratesPlateLabel() : 'Bike',
        'meta' => optional($historyBike?->LeasingCompany)->name,
        'url' => $historyBike ? route('bikes.show', $historyBike->id) : null,
        'assign_date' => $bikeHistory?->note_date?->format('Y-m-d'),
        'return_date' => $bikeHistory?->return_date?->format('Y-m-d'),
        'status' => $bikeStillAssigned
          ? (($historyBike?->warehouse ?? '') ?: 'Assigned')
          : ($bikeReturned ? 'Returned' : ($historyBike?->warehouse ?? 'Returned')),
      ] : null,
      'fuel_card' => ($fuelCard || $fuelHistory) ? [
        'label' => $fuelCard?->card_number ?? 'Fuel Card',
        'meta' => optional($fuelCard?->fuelCompany)->name,
        'url' => $fuelCard ? route('fuelCards.show', $fuelCard->id) : null,
        'assign_date' => $fuelHistory?->assign_date?->format('Y-m-d'),
        'return_date' => $fuelHistory?->return_date?->format('Y-m-d'),
        'status' => $fuelReturned ? 'Returned' : 'Assigned',
      ] : null,
      'sim_card' => ($sim || $simHistory) ? [
        'label' => $sim?->number ?? 'SIM Card',
        'meta' => optional($sim?->telecomCompany)->name,
        'url' => $sim ? route('sims.show', $sim->id) : null,
        'assign_date' => $simHistory?->note_date?->format('Y-m-d'),
        'return_date' => $simHistory?->return_date?->format('Y-m-d'),
        'status' => $simReturned ? 'Returned' : 'Assigned',
      ] : null,
    ];

    $lastCustomerId = $rider->customer_id ?: null;
    if (! $lastCustomerId && Schema::hasTable('rider_histories')) {
      $lastCustomerId = RiderHistory::query()
        ->where('rider_id', $rider->id)
        ->whereNotNull('customer_id')
        ->where('customer_id', '!=', 0)
        ->orderByDesc('effective_date')
        ->orderByDesc('id')
        ->value('customer_id');
    }
    if (! $lastCustomerId) {
      $lastCustomerId = RiderInventoryAssignment::query()
        ->where('rider_id', $rider->id)
        ->whereNotNull('customer_id')
        ->orderByDesc('assigned_date')
        ->orderByDesc('id')
        ->value('customer_id');
    }

    $lastCustomer = $lastCustomerId
      ? ($rider->customer_id == $lastCustomerId ? $rider->customer : Customers::find($lastCustomerId))
      : null;
    $lastCustomerName = $lastCustomer
      ? trim($lastCustomer->name . ($lastCustomer->company_name ? ' — ' . $lastCustomer->company_name : ''))
      : null;

    $customerInventoryRows = [];
    $shownAssignmentIds = [];

    $pushInventoryRow = function ($row, ?string $customerLabel = null) use (&$customerInventoryRows, &$shownAssignmentIds) {
      if (in_array($row->id, $shownAssignmentIds, true)) {
        return;
      }
      $shownAssignmentIds[] = $row->id;

      $statusLabel = match ($row->status) {
        RiderInventoryAssignment::STATUS_ASSIGNED => 'Assigned',
        RiderInventoryAssignment::STATUS_RETURNED => 'Returned',
        RiderInventoryAssignment::STATUS_RETURNED_TO_CUSTOMER => 'Returned to Customer',
        RiderInventoryAssignment::STATUS_LOST => 'Lost',
        default => ucfirst(str_replace('_', ' ', (string) $row->status)),
      };

      $meta = $customerLabel;
      if ($meta === null && $row->customer) {
        $meta = trim($row->customer->name . ($row->customer->company_name ? ' — ' . $row->customer->company_name : ''));
      }

      $customerInventoryRows[] = [
        'type' => $row->inventoryItem->name ?? 'Inventory Item',
        'prefix' => '',
        'item' => [
          'label' => 'Qty: ' . (int) ($row->qty ?? 1) . ' · Value: ' . number_format($row->lineTotal(), 2),
          'value' => (float) $row->lineTotal(),
          'meta' => $meta ?: null,
          'url' => null,
          'assign_date' => $row->assigned_date?->format('Y-m-d'),
          'return_date' => $row->return_date?->format('Y-m-d') ?? $row->returned_to_customer?->format('Y-m-d'),
          'status' => $statusLabel,
        ],
      ];
    };

    if ($lastCustomerId) {
      $customerAssignments = RiderInventoryAssignment::query()
        ->with(['inventoryItem', 'customer'])
        ->where('rider_id', $rider->id)
        ->where('customer_id', $lastCustomerId)
        ->orderByDesc('assigned_date')
        ->orderByDesc('id')
        ->get();

      foreach ($customerAssignments as $row) {
        $pushInventoryRow($row, $lastCustomerName);
      }
    }

    $openAssignments = RiderInventoryAssignment::query()
      ->with(['inventoryItem', 'customer'])
      ->where('rider_id', $rider->id)
      ->where('status', RiderInventoryAssignment::STATUS_ASSIGNED)
      ->when(! empty($shownAssignmentIds), fn($q) => $q->whereNotIn('id', $shownAssignmentIds))
      ->orderByDesc('assigned_date')
      ->orderByDesc('id')
      ->get();

    foreach ($openAssignments as $row) {
      $pushInventoryRow($row);
    }

    return view('riders.inventory', compact(
      'riders',
      'rider',
      'assignedItems',
      'customerInventoryRows',
      'lastCustomerName'
    ));
  }

  public function sendEmail($company_slug, $id, Request $request)
  {
    $rider = $this->findAccessibleRider((int) $id);
    if (empty($rider) || (! empty($rider->branch_id) && ! in_array($rider->branch_id, app('user_branches')))) {
      if ($request->isMethod('post')) {
        return response()->json([
          'success' => false,
          'message' => 'Rider not found.',
        ], 404);
      }
      Flash::error('Rider not found');

      return redirect(route('riders.index', ['company_slug' => $company_slug]));
    }

    if ($request->isMethod('post')) {
      $user = Auth::user();
      $emailService = app(UserEmailService::class);
      $smtpPrep = $emailService->prepareCompanySmtp($user);
      if (! $smtpPrep['ready']) {
        return response()->json([
          'success' => false,
          'message' => $smtpPrep['message'],
        ], $smtpPrep['status'] ?? 422);
      }
      $fromEmail = $smtpPrep['from_email'];
      $fromName = $smtpPrep['from_name'];

      $toEmail = $request->input('email_to');
      if (! is_string($toEmail) || trim($toEmail) === '') {
        return response()->json([
          'success' => false,
          'message' => 'Rider email address is missing.',
        ], 422);
      }
      $toEmail = trim($toEmail);

      $subject = is_string($request->input('email_subject')) && trim($request->input('email_subject')) !== ''
        ? trim($request->input('email_subject'))
        : 'Warning for Attendance and Performance - ' . $rider->name . ' (Rider ID: ' . $rider->rider_id . ')';

      $emailHeading = is_string($request->input('email_heading')) && trim($request->input('email_heading')) !== ''
        ? trim($request->input('email_heading'))
        : 'Warning for Attendance and Performance  Rider I,D ' . $rider->rider_id;

      $brandingService = app(CompanyEmailBrandingService::class);
      $data = $brandingService->mergeIntoMailData([
        'html' => $request->input('email_message'),
        'email_heading' => $emailHeading,
        'rider_name' => $rider->name,
        'rider_id' => $rider->rider_id,
      ]);

      try {
        $fileName = $id . "_monthly_activity_{$request->month}.xlsx";
        $filePath = storage_path("app/public/{$fileName}");
        Excel::store(new MonthlyActivityExport($id, $request->month), "public/{$fileName}");
        $brandingService->sendBrandedEmail('emails.general', $data, function ($message) use ($toEmail, $subject, $filePath, $fromEmail, $fromName) {
          $message->to([$toEmail]);
          $message->from($fromEmail, $fromName);
          $message->replyTo($fromEmail, $fromName);
          $message->subject($subject);
          $message->attach($filePath);
          $message->priority(3);
        });
        RiderEmails::create([
          'rider_id' => $id,
          'user_id' => auth()->id(),
          'mail_to' => $toEmail,
          'subject' => $subject,
          'message' => $request->email_message,
          'status' => 'sent',
        ]);
      } catch (\Throwable $e) {
        report($e);

        return response()->json([
          'success' => false,
          'message' => $emailService->formatMailFailureMessage($e),
        ], 500);
      }

      return response()->json([
        'success' => true,
        'message' => 'Email sent successfully.',
      ]);
    }

    $emailBranding = app(CompanyEmailBrandingService::class)->resolveForEmail();

    return view('riders.send_email', compact('rider', 'emailBranding'));
  }

  public function exportRiders(Request $request)
  {
    $riders = $this->ridersForExport($request);

    return Excel::download(new RiderExport($riders), 'Riders_export_' . now() . '.xlsx');
  }

  /**
   * Download blank or sample master rider import template.
   */
  public function importRidersTemplate(Request $request)
  {
    if (! \App\Support\RoleFieldAccess::canAccessModule('rider') || ! auth()->user()?->can('riders_rider_create')) {
      abort(403, 'Unauthorized action.');
    }

    return app(\App\Services\Rider\RiderMasterImportService::class)->downloadTemplate($request->boolean('sample'));
  }

  /**
   * Preview master rider import (xlsx/csv) without saving.
   */
  public function importRidersPreview(Request $request)
  {
    if (! \App\Support\RoleFieldAccess::canAccessModule('rider') || ! auth()->user()?->can('riders_rider_create')) {
      return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $request->validate([
      'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
    ]);

    try {
      $result = app(\App\Services\Rider\RiderMasterImportService::class)->preview($request->file('file'));

      return response()->json([
        'success' => true,
        'rows' => $result['rows'],
        'counts' => $result['counts'],
        'ignored' => $result['ignored'],
      ]);
    } catch (\InvalidArgumentException $e) {
      return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
    } catch (\Throwable $e) {
      Log::error('Rider import preview failed: ' . $e->getMessage());

      return response()->json(['success' => false, 'message' => 'Could not read this file'], 422);
    }
  }

  /**
   * Commit previewed master rider import rows.
   */
  public function importRidersCommit(Request $request)
  {
    if (! \App\Support\RoleFieldAccess::canAccessModule('rider') || ! auth()->user()?->can('riders_rider_create')) {
      return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $rows = $request->input('rows', []);
    if (! is_array($rows) || $rows === []) {
      return response()->json(['success' => false, 'message' => 'No rows to import'], 422);
    }

    try {
      $result = app(\App\Services\Rider\RiderMasterImportService::class)->commit($rows);
      $msg = 'Import finished: ' . $result['saved'] . ' saved';
      if ($result['skipped'] > 0) {
        $msg .= ', ' . $result['skipped'] . ' skipped';
      }

      return response()->json([
        'success' => true,
        'message' => $msg,
        'saved' => $result['saved'],
        'skipped' => $result['skipped'],
        'errors' => $result['errors'],
      ]);
    } catch (\Throwable $e) {
      Log::error('Rider import commit failed: ' . $e->getMessage());

      return response()->json(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()], 500);
    }
  }

  public function exportCustomizableRiders(Request $request)
  {
    // Get column configuration from request or user settings
    $visibleColumns = $request->input('visible_columns');
    $columnOrder = $request->input('column_order');
    $format = $request->input('format', 'excel');

    // Parse JSON strings if they exist
    if (is_string($visibleColumns)) {
      $visibleColumns = json_decode($visibleColumns, true);
    }
    if (is_string($columnOrder)) {
      $columnOrder = json_decode($columnOrder, true);
    }

    // If no column settings provided in request, get from user's saved settings
    if (empty($visibleColumns) || empty($columnOrder)) {
      $userSettings = UserTableSettings::getSettings(auth()->id(), 'riders_table');

      if ($userSettings) {
        $visibleColumns = $visibleColumns ?: $userSettings->visible_columns;
        $columnOrder = $columnOrder ?: $userSettings->column_order;
      }
    }

    // Use the same filtered query as the riders list (top-bar cards, sidebar, quick search, etc.)
    $riders = $this->ridersForExport($request);

    // Create customizable export
    $export = new CustomizableRiderExport($visibleColumns, $columnOrder, [], $riders);

    // Generate filename with format
    $timestamp = now()->format('Y-m-d_H-i-s');
    $username = auth()->user()->name ?? auth()->user()->email ?? 'user';
    $username = preg_replace('/[^a-zA-Z0-9]/', '_', $username); // Sanitize username for filename
    $filename = "Riders_export_{$username}_{$timestamp}";

    // Return appropriate format
    switch ($format) {
      case 'csv':
        return Excel::download($export, "{$filename}.csv", \Maatwebsite\Excel\Excel::CSV);
      case 'pdf':
        return Excel::download($export, "{$filename}.pdf", \Maatwebsite\Excel\Excel::DOMPDF);
      case 'excel':
      default:
        return Excel::download($export, "{$filename}.xlsx");
    }
  }

  public function updateSection(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    $section = $request->input('section');
    $data = $request->except(['_token', 'section', 'document_files']);
    $data = \App\Support\RoleFieldAccess::stripNonEditableInput($data, 'rider', is_array($rider->custom_field_values ?? null) ? $rider->custom_field_values : []);
    $data = SimAssigneeContactSync::stripManagedContactFromRequestData($data, $rider, 'rider');
    $prevFleetSupervisor = $rider->fleet_supervisor;

    if ($data === []) {
      return response()->json([
        'success' => false,
        'message' => 'No editable fields were submitted for this section.',
      ], 422);
    }

    $documentErrors = RiderDocumentReplacement::validationErrors($rider, $request, $data);
    if ($documentErrors !== []) {
      throw ValidationException::withMessages($documentErrors);
    }

    if (array_key_exists('rider_status', $data)) {
      if (! RiderStatusPermissionSync::canChangeRiderStatus()) {
        return response()->json([
          'success' => false,
          'message' => 'You do not have permission to change Rider Status.',
        ], 403);
      }
      $statusName = trim((string) $data['rider_status']);
      if ($statusName !== '' && ! RiderStatusPermissionSync::canAccessStatusName($statusName)) {
        return response()->json([
          'success' => false,
          'message' => 'You do not have permission for this Rider Status.',
        ], 403);
      }
    }

    try {
      DB::transaction(function () use ($rider, $request, $data) {
        RiderDocumentReplacement::storeUploadedFiles($rider, $request, $data);
        $rider->update($data);
      });
      $rider->refresh();
      if (array_key_exists('fleet_supervisor', $data)) {
        RiderHistoryLogger::fleetSupervisorChange(
          $rider,
          $prevFleetSupervisor,
          $rider->fleet_supervisor,
          now()->toDateString(),
          Bikes::where('rider_id', $rider->id)->first()
        );
      } elseif (array_key_exists('status', $data) || array_key_exists('rider_status', $data)) {
        Riders::syncDisplayStatus($rider);
      }

      return response()->json([
        'success' => true,
        'message' => ucfirst($section) . ' information updated successfully',
      ]);
    } catch (ValidationException $e) {
      throw $e;
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating ' . $section . ' information',
      ], 500);
    }
  }

  public function replaceDocument(Request $request, $company_slug, $id)
  {
    $rider = $this->findAccessibleRider((int) $id);
    if (empty($rider)) {
      return response()->json([
        'success' => false,
        'message' => 'Rider not found',
      ], 404);
    }

    $key = trim((string) $request->input('document_key'));

    try {
      $result = RiderDocumentReplacement::commitTypeChange($rider, $request, $key);
    } catch (ValidationException $e) {
      return response()->json([
        'success' => false,
        'message' => collect($e->errors())->flatten()->first() ?: 'Please upload the required document(s).',
        'errors' => $e->errors(),
      ], 422);
    }

    return response()->json([
      'success' => true,
      'message' => 'Document information updated successfully.',
      'saved' => $result['saved'],
      'badge' => $result['badge'],
      'badge_html' => $result['badge_html'],
      'expiry_field' => $result['expiry_field'],
    ]);
  }

  public function setRiderTopOption(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);
    if (empty($rider)) {
      return response()->json(['success' => false, 'message' => 'Rider not found'], 404);
    }

    $rules = [
      'option_id' => 'nullable|integer|exists:rider_top_options,id',
      'clear_option_id' => 'nullable|integer|exists:rider_top_options,id',
    ];
    if ($request->filled('option_id')) {
      $rules['effective_date'] = ['required', 'date', 'before_or_equal:' . now()->toDateString()];
    } else {
      $rules['effective_date'] = ['nullable', 'date', 'before_or_equal:' . now()->toDateString()];
    }
    $validated = $request->validate($rules);

    $optionId = $validated['option_id'] ?? null;
    $clearOptionId = $validated['clear_option_id'] ?? null;
    $effectiveDate = $validated['effective_date'] ?? now()->toDateString();
    $isClear = empty($optionId) && ! empty($clearOptionId);
    $lookupOptionId = $optionId ?: $clearOptionId;

    if (empty($lookupOptionId)) {
      return response()->json([
        'success' => false,
        'message' => 'Select an option to assign, or clear_option_id to clear.',
      ], 422);
    }

    $optionQuery = CompanyQuery::table('rider_top_options as o')
      ->join('rider_top_categories as c', 'c.id', '=', 'o.category_id')
      ->where('o.id', $lookupOptionId)
      ->where('c.show_in_view_cards', 1);
    if (CompanyContext::shouldApplyScope() && ($companyId = CompanyContext::id())) {
      $optionQuery->where('c.company_id', $companyId);
    }
    $option = $optionQuery
      ->select('o.id', 'o.name', 'o.category_id', 'c.name as category_name', 'c.rider_column')
      ->first();
    if (! $option) {
      return response()->json(['success' => false, 'message' => 'Invalid Rider Top option for view cards.'], 422);
    }

    $category = RiderTopCategory::query()->find((int) ($option->category_id ?? 0));
    if ($category && ! TopBarPermissionSync::canAccessCategory('riders', $category)) {
      return response()->json(['success' => false, 'message' => 'You do not have permission for this Top Bar.'], 403);
    }

    $column = trim((string) ($option->rider_column ?? ''));
    if ($column === '' || ! Schema::hasColumn('riders', $column)) {
      return response()->json(['success' => false, 'message' => 'Category source column is invalid.'], 422);
    }

    $newValue = $isClear ? null : (string) ($option->name ?? '');
    if (! $isClear && $newValue === '') {
      return response()->json(['success' => false, 'message' => 'Option name is empty.'], 422);
    }

    if ($column === 'rider_status') {
      if ($denied = $this->denyUnlessCanSetRiderStatus($isClear ? '' : $newValue)) {
        return $denied;
      }
    } else {
      if (! TopBarOptionPermissionSync::canAccess('riders', (int) $option->id)) {
        return response()->json(['success' => false, 'message' => 'You do not have permission for this Top Bar value.'], 403);
      }
      if (! \App\Support\RoleFieldAccess::canEdit('rider', $column)) {
        return response()->json(['success' => false, 'message' => 'You do not have permission to edit this field.'], 403);
      }
    }

    $previousValue = $rider->{$column};
    $prevOptionId = $rider->rider_top_option_id;
    $prevEmployment = $rider->status;
    $categoryName = trim((string) ($option->category_name ?? ($category->name ?? $column)));

    $rider->{$column} = $newValue;
    if ($column === 'rider_status') {
      $rider->rider_top_option_id = $isClear ? null : (int) $option->id;
      if (! $isClear) {
        $inactiveStatuses = ['Absconder', 'Vacation', 'Cancel'];
        $rider->status = in_array($newValue, $inactiveStatuses, true) ? 3 : 1;
      }
    }
    $rider->save();

    if ($column === 'rider_status') {
      RiderHistoryLogger::record(
        (int) $rider->id,
        'status_change',
        $isClear ? 'View card cleared' : ('View card: ' . $newValue),
        null,
        [
          'column' => $column,
          'category' => $categoryName,
          'previous_rider_status' => $previousValue,
          'new_rider_status' => $rider->rider_status,
          'previous_option_id' => $prevOptionId,
          'new_option_id' => $rider->rider_top_option_id,
          'previous_employment_status' => $prevEmployment,
          'new_employment_status' => $rider->status,
        ],
        $effectiveDate,
        RiderHistoryLogger::resolveBranchId($rider)
      );
      Riders::syncDisplayStatus($rider->fresh());
    } else {
      RiderHistoryLogger::profileFieldChange(
        $rider->fresh(),
        $column,
        $previousValue,
        $newValue,
        $categoryName !== '' ? $categoryName : null,
        $effectiveDate
      );
    }

    $rider->refresh();
    $employment = Riders::employmentStatusDisplay($rider->status);
    $currentStatus = Riders::currentStatusDisplay($rider->status, $rider->rider_status);
    $statusDays = Riders::resolveEmploymentStatusDays($rider);

    return response()->json([
      'success' => true,
      'message' => $isClear
        ? 'Rider view card option cleared successfully.'
        : 'Rider view card option updated successfully.',
      'option_id' => $isClear ? null : (int) $option->id,
      'option_label' => $isClear ? null : $option->name,
      'rider_status' => $rider->rider_status,
      'column' => $column,
      'value' => $rider->{$column},
      'status_label' => $currentStatus['label'],
      'status_badge' => $currentStatus['badge'],
      'employment_label' => $employment['label'],
      'employment_badge' => $employment['badge'],
      'employment_status_days' => $statusDays['days'],
      'last_employment_status_change_date' => $statusDays['changed_at'],
    ]);
  }

  public function toggleAbsconder(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      $next = ($rider->rider_status === 'Absconder') ? null : 'Absconder';
      if ($denied = $this->denyUnlessCanSetRiderStatus($next ?: 'Absconder')) {
        return $denied;
      }
      $rider->rider_status = $next;
      $rider->save();

      return response()->json([
        'success' => true,
        'message' => 'Absconder status updated successfully',
        'rider_status' => $rider->rider_status,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating absconder status',
      ], 500);
    }
  }

  public function toggleFlowup(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      // Toggle the flowup status
      $next = ($rider->rider_status === 'Follow Up') ? null : 'Follow Up';
      if ($denied = $this->denyUnlessCanSetRiderStatus($next ?: 'Follow Up')) {
        return $denied;
      }
      $rider->rider_status = $next;
      $rider->save();

      return response()->json([
        'success' => true,
        'message' => 'Flowup status updated successfully',
        'rider_status' => $rider->rider_status,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating flowup status',
      ], 500);
    }
  }

  public function toggleLlicense(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      // Toggle the l_license status
      $next = ($rider->rider_status === 'Learning License') ? null : 'Learning License';
      if ($denied = $this->denyUnlessCanSetRiderStatus($next ?: 'Learning License')) {
        return $denied;
      }
      $rider->rider_status = $next;
      $rider->save();

      return response()->json([
        'success' => true,
        'message' => 'Learning license status updated successfully',
        'rider_status' => $rider->rider_status,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating learning license status',
      ], 500);
    }
  }

  public function toggleWalker(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      // Toggle designation Walker: if currently Walker -> clear, else set to Walker
      $isSettingWalker = $rider->designation !== 'Walker';
      if ($denied = $this->denyUnlessCanSetRiderStatus($isSettingWalker ? 'Walker' : 'Walker')) {
        return $denied;
      }
      $rider->designation = $isSettingWalker ? 'Walker' : null;

      // If setting to Walker, set status to 1 and assign fleet supervisor and customer
      if ($isSettingWalker) {
        $rider->status = 1;
        $rider->fleet_supervisor = 'Waqas';
        $rider->customer_id = 1;
      } else {
        $rider->status = 3;
      }
      $rider->rider_status = $isSettingWalker ? 'Walker' : null;

      $rider->save();

      // If setting to Walker and a bike is currently assigned, return it today
      if ($isSettingWalker) {
        $bike = Bikes::where('rider_id', $rider->id)->first();
        if ($bike) {
          $today = Carbon::now()->toDateString();

          // Close last open bike history for this rider and bike
          $lastHistory = BikeHistory::where('bike_id', $bike->id)
            ->where('rider_id', $rider->id)
            ->whereNull('return_date')
            ->latest('note_date')
            ->first();
          if ($lastHistory) {
            $lastHistory->update([
              'warehouse' => 'Return',
              'return_date' => $today,
              'updated_by' => Auth::id(),
            ]);
          }

          // Update bike to returned
          $bike->update([
            'rider_id' => null,
            'warehouse' => 'Return',
          ]);

          // Note: customer_id is already set to 1 when Walker is activated
          // No need to detach from customer for Walkers
        }
      }

      return response()->json([
        'success' => true,
        'message' => 'Designation updated successfully',
        'designation' => $rider->designation,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating designation',
      ], 500);
    }
  }

  /**
   * Toggle Vacation: when turning ON, set designation to Vacation, return bike automatically, and set status to inactive.
   * Similar to Walker but for vacation leave.
   */
  public function toggleVacation(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      $isSettingVacation = $rider->designation !== 'Vacation';
      if ($denied = $this->denyUnlessCanSetRiderStatus('Vacation')) {
        return $denied;
      }
      $rider->designation = $isSettingVacation ? 'Vacation' : null;

      if ($isSettingVacation) {
        $rider->status = 3; // Inactive while on vacation
      } else {
        $rider->status = 1; // Active when vacation is turned off
      }
      $rider->rider_status = $isSettingVacation ? 'Vacation' : null;

      $rider->save();

      $bikeReturned = false;
      // When setting to Vacation: return the bike automatically (same logic as Walker)
      if ($isSettingVacation) {
        $bike = Bikes::where('rider_id', $rider->id)->first();
        if ($bike) {
          $today = Carbon::now()->toDateString();

          $lastHistory = BikeHistory::where('bike_id', $bike->id)
            ->where('rider_id', $rider->id)
            ->whereNull('return_date')
            ->latest('note_date')
            ->first();
          if ($lastHistory) {
            $lastHistory->update([
              'warehouse' => 'Return',
              'return_date' => $today,
              'updated_by' => Auth::id(),
            ]);
          }

          $bike->update([
            'rider_id' => null,
            'warehouse' => 'Return',
          ]);
          $bikeReturned = true;
        }
      }

      $message = 'Vacation status updated successfully.';
      if ($isSettingVacation && $bikeReturned) {
        $message .= ' Bike returned.';
      }

      return response()->json([
        'success' => true,
        'message' => $message,
        'designation' => $rider->designation,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating vacation status',
      ], 500);
    }
  }

  public function toggleMol(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      // Toggle the MOL status
      $rider->mol = $rider->mol ? 0 : 1;
      $rider->save();

      return response()->json([
        'success' => true,
        'message' => 'MOL status updated successfully',
        'mol' => $rider->mol,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating MOL status',
      ], 500);
    }
  }

  public function togglePro(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      // Toggle the PRO status
      $next = ($rider->rider_status === 'PRO') ? null : 'PRO';
      if ($denied = $this->denyUnlessCanSetRiderStatus($next ?: 'PRO')) {
        return $denied;
      }
      $rider->rider_status = $next;
      $rider->save();

      return response()->json([
        'success' => true,
        'message' => 'PRO status updated successfully',
        'rider_status' => $rider->rider_status,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating PRO status',
      ], 500);
    }
  }

  /**
   * Set rider status option (single-select). Only updates the status option; does not change designation or rider status.
   * No bike return. Designation remains unchanged.
   */
  public function setRiderStatusOption(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    $type = trim((string) $request->input('type', 'none'));

    try {
      if (! RiderStatusPermissionSync::canChangeRiderStatus()) {
        return response()->json([
          'success' => false,
          'message' => 'You do not have permission to change Rider Status.',
        ], 403);
      }

      // Single status column only.
      $rider->rider_status = null;

      if ($type !== 'none') {
        $labels = [
          'absconder' => 'Absconder',
          'flowup' => 'Follow Up',
          'llicense' => 'Learning License',
          'walker' => 'Walker',
          'vacation' => 'Vacation',
          'cancel' => 'Cancel',
          'pro' => 'PRO',
        ];
        $statusLabel = $labels[$type] ?? $type;
        $statusLabel = trim((string) $statusLabel);

        if ($denied = $this->denyUnlessCanSetRiderStatus($statusLabel)) {
          return $denied;
        }

        $statusCategory = RiderTopCategory::where('rider_column', 'rider_status')->first();
        if ($statusCategory) {
          if (! TopBarPermissionSync::canAccessCategory('riders', $statusCategory)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission for this Top Bar.'], 403);
          }
          $configuredStatuses = RiderTopOption::where('category_id', $statusCategory->id)
            ->get(['id', 'name']);
          $match = $configuredStatuses->first(function ($opt) use ($statusLabel) {
            return trim((string) $opt->name) === $statusLabel;
          });
          if (! $match) {
            return response()->json(['success' => false, 'message' => 'Status is not configured in Rider Settings.'], 422);
          }
        }
        $rider->rider_status = $statusLabel;
      }
      if ($rider->rider_status !== null) {
        $inactiveStatuses = ['Absconder', 'Vacation', 'Cancel'];
        $rider->status = in_array($rider->rider_status, $inactiveStatuses, true) ? 3 : 1;
      }

      $rider->save();

      $statusLabel = $type === 'none' ? null : $rider->rider_status;

      return response()->json([
        'success' => true,
        'message' => $type === 'none' ? 'Status option cleared.' : 'Status option updated.',
        'statusLabel' => $statusLabel,
        'rider_status' => $rider->rider_status,
        'designation' => $rider->designation,
        'status' => $rider->status,
        'absconder' => $rider->rider_status === 'Absconder' ? 1 : 0,
        'flowup' => $rider->rider_status === 'Follow Up' ? 1 : 0,
        'l_license' => $rider->rider_status === 'Learning License' ? 1 : 0,
        'pro' => $rider->rider_status === 'PRO' ? 1 : 0,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error updating status: ' . $e->getMessage(),
      ], 500);
    }
  }

  public function returnBike(Request $request, $company_slug, $id)
  {
    $rider = $this->ridersRepository->find($id);

    if (empty($rider)) {
      return response()->json(['error' => 'Rider not found'], 404);
    }

    try {
      $bike = Bikes::where('rider_id', $rider->id)->first();
      if (! $bike) {
        return response()->json([
          'success' => false,
          'message' => 'No bike currently assigned to this rider',
        ], 400);
      }

      $returnDate = $request->input('return_date');
      $returnDate = $returnDate ? Carbon::parse($returnDate)->toDateString() : Carbon::now()->toDateString();
      $notes = $request->input('notes');
      $riderBeforeReturn = RiderHistoryLogger::riderSnapshot($rider);

      // Close last open bike history for this rider and bike
      $lastHistory = BikeHistory::where('bike_id', $bike->id)
        ->where('rider_id', $rider->id)
        ->whereNull('return_date')
        ->latest('note_date')
        ->first();
      if ($lastHistory) {
        $historyUpdate = [
          'warehouse' => 'Return',
          'return_date' => $returnDate,
          'notes' => $notes,
        ];
        $historyUpdate = BikeHistoryLogger::mergeStructuredUpdate(
          $historyUpdate,
          $bike,
          $rider,
          'Return'
        );
        $lastHistory->update($historyUpdate);
      }

      // Update bike to returned
      $bike->update([
        'rider_id' => null,
        'warehouse' => 'Return',
      ]);

      // Update rider state
      $rider->status = 3; // Return
      $rider->designation = null;
      $rider->customer_id = null;
      $rider->save();

      $riderHistoryDetails = RiderHistoryLogger::detailsFromBikeHistoryNotes(
        $notes ?: ($lastHistory->notes ?? null)
      );

      RiderHistoryLogger::bikeAssignStatusChange(
        (int) $rider->id,
        'Bike return: Return',
        $riderHistoryDetails,
        $riderBeforeReturn,
        RiderHistoryLogger::riderSnapshot($rider->fresh()),
        $returnDate,
        'rider_return_bike',
        RiderHistoryLogger::resolveBranchId($rider, $bike),
        ['warehouse_action' => 'Return', 'bike_id' => $bike->id, 'bike_plate' => $bike->plate],
        'Return',
        $rider,
        $bike
      );

      return response()->json([
        'success' => true,
        'message' => 'Bike returned successfully',
        'return_date' => $returnDate,
      ]);
    } catch (\Exception $e) {
      return response()->json([
        'success' => false,
        'message' => 'Error returning bike',
      ], 500);
    }
  }

  public function storeadvanceloan(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('AL', 'create');
      $this->mergeVoucherBranchId($request);

      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
        'invoice_id' => 'nullable|numeric|exists:rider_invoices,id',
        'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
      ]);

      $riderAccountId = $request->account_id[0];
      $creditAccountId = $request->account_id[1];
      $riderAmount = (float) ($request->dr_amount[0] ?? 0);
      if ($riderAmount < 0.01) {
        $riderAmount = (float) ($request->dr_amount[1] ?? 0);
      }

      $result = app(RiderAdvanceLoanService::class)->create([
        'rider_account_id' => (int) $riderAccountId,
        'bank_account_id' => (int) $creditAccountId,
        'amount' => $riderAmount,
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'billing_month' => $request->billing_month ?? null,
        'reference_number' => $request->reference_number ?? null,
        'payment_type' => $request->payment_type ?? 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'invoice_id' => $request->filled('invoice_id') ? (int) $request->invoice_id : null,
        'debit_narration' => $request->narration[0] ?? 'Advance Loan Received',
        'credit_narration' => $request->narration[1] ?? null,
        'remarks' => 'Advance Loan to Rider',
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'AL'),
      ]);

      return response()->json([
        'success' => true,
        'message' => 'Advance loan recorded successfully',
        'voucher_id' => $result['voucher']->id,
        'trans_code' => $result['trans_code'],
        'reload' => true,
      ]);
    } catch (\InvalidArgumentException $e) {
      return response()->json([
        'success' => false,
        'message' => $e->getMessage(),
        'errors' => ['error' => $e->getMessage()],
      ], 422);
    } catch (\Exception $e) {
      \Log::error('Advance loan error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording advance loan: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function cod($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('COD', 'create');
    $rider = Riders::find($rider_id);
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.cod-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  public function penalty($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('PN', 'create');
    $rider = Riders::find($rider_id);
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.penalty-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  public function storecod(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('COD', 'create');
      if (! VoucherType::isCodeAllowedForModule('COD', 'riders')) {
        return response()->json(['errors' => ['error' => 'COD voucher type is not assigned to the Riders module. Please assign it in Voucher Settings.']], 422);
      }
      \DB::beginTransaction();

      $this->mergeVoucherBranchId($request);

      // Validate the request
      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
        'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
      ]);

      // Get rider account (first entry should be the rider's liability account)
      $riderAccountId = $request->account_id[0];

      if (empty($riderAccountId)) {
        throw new \Exception('Rider account ID is required');
      }

      $riderAccount = Accounts::find($riderAccountId);

      if (! $riderAccount) {
        throw new \Exception('Rider account not found with ID: ' . $riderAccountId);
      }

      // Get the second account (credit account - should be COD account)
      $creditAccountId = $request->account_id[1];

      // Get amounts
      $riderAmount = $request->dr_amount[0] ?? 0;
      $creditAmount = $request->dr_amount[1] ?? 0;

      // Use the first amount for both entries if only one amount is provided
      if ($creditAmount == 0) {
        $creditAmount = $riderAmount;
      }

      // Generate transaction code
      $transCode = Account::trans_code();

      // Create voucher entry
      $voucherData = [
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'voucher_type' => 'COD', // COD
        'payment_type' => $request->payment_type ?? 1, // Default to Cash
        // Prefer configured COD_ACCOUNT; otherwise the selected credit account / COD_PARENT.
        'payment_from' => GlobalAccounts::idOrNull('COD_ACCOUNT')
          ?: (int) $creditAccountId
          ?: GlobalAccounts::id('COD_PARENT'),
        'billing_month' => $this->normalizeBillingMonth($request->billing_month ?? null),
        'amount' => $riderAmount,
        'remarks' => 'COD Amount to Rider',
        'ref_id' => $riderAccount->ref_id, // Rider ID
        'reference_number' => $request->reference_number ?? null,
        'trans_code' => $transCode,
        'Created_By' => auth()->id(),
        'status' => 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'COD'),
      ];

      $voucher = Vouchers::create($voucherData);

      // Create debit transaction for rider account (first entry)
      $debitTransaction = [
        'account_id' => $riderAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'COD',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[0] ?? 'COD Amount Received',
        'debit' => $riderAmount,
        'billing_month' => $voucherData['billing_month'],
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($debitTransaction);

      // Create credit transaction for COD account (second entry)
      $creditTransaction = [
        'account_id' => $creditAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'COD',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[1] ?? 'COD Amount Given to ' . $riderAccount->name,
        'credit' => $creditAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($creditTransaction);

      \DB::commit();

      // Return success response
      return response()->json([
        'success' => true,
        'message' => 'COD amount recorded successfully',
        'voucher_id' => $voucher->id,
        'trans_code' => $transCode,
        'reload' => true,
      ]);
    } catch (\Exception $e) {
      \DB::rollback();

      // Log the request data for debugging
      \Log::error('COD error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording COD amount: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function storepenalty(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('PN', 'create');
      if (! VoucherType::isCodeAllowedForModule('PN', 'riders')) {
        return response()->json(['errors' => ['error' => 'Penalty voucher type (PN) is not assigned to the Riders module. Please assign it in Voucher Settings.']], 422);
      }
      \DB::beginTransaction();

      $this->mergeVoucherBranchId($request);

      // Validate the request
      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
        'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
      ]);

      // Get rider account (first entry should be the rider's liability account)
      $riderAccountId = $request->account_id[0];

      if (empty($riderAccountId)) {
        throw new \Exception('Rider account ID is required');
      }

      $riderAccount = Accounts::find($riderAccountId);

      if (! $riderAccount) {
        throw new \Exception('Rider account not found with ID: ' . $riderAccountId);
      }

      // Get the second account (credit account - should be Penalty account)
      $creditAccountId = $request->account_id[1];

      // Get amounts
      $riderAmount = $request->dr_amount[0] ?? 0;
      $creditAmount = $request->dr_amount[1] ?? 0;

      // Use the first amount for both entries if only one amount is provided
      if ($creditAmount == 0) {
        $creditAmount = $riderAmount;
      }

      // Generate transaction code
      $transCode = Account::trans_code();

      // Create voucher entry
      $voucherData = [
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'voucher_type' => 'PN', // Penalty
        'payment_type' => $request->payment_type ?? 1, // Default to Cash
        'payment_from' => $creditAccountId,
        'billing_month' => $this->normalizeBillingMonth($request->billing_month ?? null),
        'amount' => $riderAmount,
        'remarks' => 'Penalty Amount to Rider',
        'ref_id' => $riderAccount->ref_id, // Rider ID
        'reference_number' => $request->reference_number ?? null,
        'trans_code' => $transCode,
        'Created_By' => auth()->id(),
        'status' => 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'PN'),
      ];

      $voucher = Vouchers::create($voucherData);

      // Create debit transaction for rider account (first entry)
      $debitTransaction = [
        'account_id' => $riderAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'PN',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[0] ?? 'Penalty Amount Received',
        'debit' => $riderAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($debitTransaction);

      // Create credit transaction for penalty account (second entry)
      $creditTransaction = [
        'account_id' => $creditAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'PN',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[1] ?? 'Penalty Amount Given to ' . $riderAccount->name,
        'credit' => $creditAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($creditTransaction);

      \DB::commit();

      // Return success response
      return response()->json([
        'success' => true,
        'message' => 'Penalty amount recorded successfully',
        'voucher_id' => $voucher->id,
        'trans_code' => $transCode,
        'reload' => true,
      ]);
    } catch (\Exception $e) {
      \DB::rollback();

      // Log the request data for debugging
      \Log::error('Penalty error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording penalty amount: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function incentive($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('INC', 'create');
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.incentive-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  public function payment($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('PAY', 'create');
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }

    // PAY uses the shared Payments (PV) form against unpaid rider invoices.
    request()->merge([
      'invoice_type' => 'rider',
      'rider_id' => $rider->id,
    ]);

    return app(PaymentController::class)->create();
  }

  public function storepayment(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('PAY', 'create');
      if (! VoucherType::isCodeAllowedForModule('PAY', 'riders')) {
        return response()->json(['errors' => ['error' => 'Payment voucher type (PAY) is not assigned to the Riders module. Please assign it in Voucher Settings.']], 422);
      }
      \DB::beginTransaction();

      $this->mergeVoucherBranchId($request);

      // Validate the request
      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
      ]);

      // Get rider account (first entry should be the rider's liability account)
      $riderAccountId = $request->account_id[0];

      if (empty($riderAccountId)) {
        throw new \Exception('Rider account ID is required');
      }

      $riderAccount = Accounts::find($riderAccountId);

      if (! $riderAccount) {
        throw new \Exception('Rider account not found with ID: ' . $riderAccountId);
      }

      // Get the second account (credit account - should be Payment account)
      $creditAccountId = $request->account_id[1];

      // Get amounts
      $riderAmount = $request->dr_amount[0] ?? 0;
      $creditAmount = $request->dr_amount[1] ?? 0;

      // Use the first amount for both entries if only one amount is provided
      if ($creditAmount == 0) {
        $creditAmount = $riderAmount;
      }

      // Generate transaction code
      $transCode = Account::trans_code();

      // Create voucher entry
      $voucherData = [
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'voucher_type' => 'PAY', // Payment
        'payment_type' => $request->payment_type ?? 1, // Default to Cash
        'payment_from' => GlobalAccounts::id('PAYMENT_ACCOUNT'),
        'billing_month' => $this->normalizeBillingMonth($request->billing_month ?? null),
        'amount' => $riderAmount,
        'remarks' => 'Payment Amount to Rider',
        'ref_id' => $riderAccount->ref_id, // Rider ID
        'reference_number' => $request->reference_number ?? null,
        'trans_code' => $transCode,
        'Created_By' => auth()->id(),
        'status' => 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'PAY'),
      ];

      $voucher = Vouchers::create($voucherData);

      // Create debit transaction for rider account (first entry)
      $debitTransaction = [
        'account_id' => $riderAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'PAY',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[0] ?? 'Payment Amount Received',
        'debit' => $riderAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($debitTransaction);

      // Create credit transaction for payment account (second entry)
      $creditTransaction = [
        'account_id' => $creditAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'PAY',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[1] ?? 'Payment Amount Given to ' . $riderAccount->name,
        'credit' => $creditAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
        'branch_id' => $request->input('branch_id') ?: null,
      ];

      Transactions::create($creditTransaction);

      \DB::commit();

      // Return success response
      return response()->json([
        'success' => true,
        'message' => 'Payment amount recorded successfully',
        'voucher_id' => $voucher->id,
        'trans_code' => $transCode,
        'reload' => true,
      ]);
    } catch (\Exception $e) {
      \DB::rollback();

      // Log the request data for debugging
      \Log::error('Payment error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording payment amount: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function payments(Request $request)
  {
    if (
      ! RiderVoucherPermissions::canAny('PAY', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('IMPORT', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('COD', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('PN', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('INC', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('VC', ['view', 'create'])
      && ! RiderVoucherPermissions::canAny('AL', ['view', 'create'])
    ) {
      abort(403, 'Unauthorized action.');
    }

    $accountIds = Riders::whereNotNull('account_id')->pluck('account_id')->toArray();

    if (empty($accountIds)) {
      Flash::error('No Riders found heheh');

      return redirect()->back();
    }

    $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
    $query = Payment::query()
      ->with(['payeeAccount', 'voucher', 'bank.account'])
      ->latest('date_of_payment')
      ->whereIn('payee_account_id', $accountIds)
      ->applyListFilters($request);

    $data = $this->applyPagination($query, $paginationParams);
    $banks = \App\Models\Banks::active()->get();

    if ($request->ajax()) {
      $tableData = view('payments.table', [
        'data' => $data,
        'showPagination' => false,
      ])->render();

      $pagination = method_exists($data, 'total')
        ? view('pagination', [
          'paginator' => $data,
          'itemLabel' => 'payments',
        ])->render()
        : '';

      return response()->json([
        'tableData' => $tableData,
        'pagination' => $pagination,
      ]);
    }

    return view('riders.payments', compact('data', 'banks'));
  }

  public function storeincentive(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('INC', 'create');
      if (! VoucherType::isCodeAllowedForModule('INC', 'riders')) {
        return response()->json(['errors' => ['error' => 'Incentive voucher type (INC) is not assigned to the Riders module. Please assign it in Voucher Settings.']], 422);
      }
      \DB::beginTransaction();

      $this->mergeVoucherBranchId($request);

      // Validate the request
      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
        'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
      ]);

      // Get rider account (first entry should be the rider's liability account)
      $riderAccountId = $request->account_id[0];

      if (empty($riderAccountId)) {
        throw new \Exception('Rider account ID is required');
      }

      $riderAccount = Accounts::find($riderAccountId);

      if (! $riderAccount) {
        throw new \Exception('Rider account not found with ID: ' . $riderAccountId);
      }

      // Get the second account (credit account - should be Incentive account)
      $creditAccountId = $request->account_id[1];

      // Get amounts
      $riderAmount = $request->dr_amount[0] ?? 0;
      $creditAmount = $request->dr_amount[1] ?? 0;

      // Use the first amount for both entries if only one amount is provided
      if ($creditAmount == 0) {
        $creditAmount = $riderAmount;
      }

      // Generate transaction code
      $transCode = Account::trans_code();

      // Create voucher entry
      $voucherData = [
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'voucher_type' => 'INC', // Incentive
        'payment_type' => $request->payment_type ?? 1, // Default to Cash
        'payment_from' => GlobalAccounts::id('INCENTIVE_ACCOUNT'),
        'billing_month' => $this->normalizeBillingMonth($request->billing_month ?? null),
        'amount' => $riderAmount,
        'remarks' => 'Incentive Amount to Rider',
        'ref_id' => $riderAccount->ref_id, // Rider ID
        'trans_code' => $transCode,
        'Created_By' => auth()->id(),
        'status' => 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'INC'),
      ];

      $voucher = Vouchers::create($voucherData);

      // Create debit transaction for rider account (first entry)
      $debitTransaction = [
        'account_id' => $creditAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'INC',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[0] ?? 'Incentive Amount Received',
        'branch_id' => $request->input('branch_id') ?: null,
        'debit' => $riderAmount,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
      ];

      Transactions::create($debitTransaction);

      // Create credit transaction for incentive account (second entry)
      $creditTransaction = [
        'account_id' => $riderAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'INC',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[1] ?? 'Incentive Amount Given to ' . $riderAccount->name,
        'credit' => $creditAmount,
        'branch_id' => $request->input('branch_id') ?: null,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
      ];

      Transactions::create($creditTransaction);

      \DB::commit();

      // Return success response
      return response()->json([
        'success' => true,
        'message' => 'Incentive amount recorded successfully',
        'voucher_id' => $voucher->id,
        'trans_code' => $transCode,
        'reload' => true,
      ]);
    } catch (\Exception $e) {
      \DB::rollback();

      // Log the request data for debugging
      \Log::error('Incentive error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording incentive amount: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function vendorcharges($company_slug, $rider_id)
  {
    RiderVoucherPermissions::authorize('VC', 'create');
    $rider = Riders::find($rider_id);
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();

    return view('riders.vendorcharges-modal', compact('rider', 'account', 'accounts', 'bank_accounts'));
  }

  /**
   * Active rider voucher types shown in the unified voucher modal / rider profile actions.
   * Filtered by the current user's create permission for each type.
   *
   * @return array<string, string>
   */
  protected function riderVoucherTypeOptions(): array
  {
    $riderVoucherCodes = ['PAY', 'COD', 'PN', 'INC', 'VC', 'AL'];
    $activeTypes = VoucherType::activeCodeLabelMapForModule('riders');
    $voucherTypes = [];
    foreach ($riderVoucherCodes as $code) {
      if (isset($activeTypes[$code]) && RiderVoucherPermissions::can($code, 'create')) {
        $voucherTypes[$code] = $activeTypes[$code];
      }
    }

    return $voucherTypes;
  }

  /**
   * Unified voucher modal from Rider Payments: pick rider, optional preselected type.
   */
  public function voucherCreate(Request $request)
  {
    $rider = null;
    if ($request->filled('rider_id')) {
      $rider = $this->findAccessibleRider((int) $request->rider_id);
    }

    $preselectedType = strtoupper(trim((string) $request->get('type', '')));
    $voucherTypes = $this->riderVoucherTypeOptions();
    if ($preselectedType !== '' && ! isset($voucherTypes[$preselectedType])) {
      if (RiderVoucherPermissions::prefixForCode($preselectedType) !== null) {
        abort(403, 'Unauthorized action.');
      }
      $preselectedType = '';
    }
    if ($voucherTypes === [] && $preselectedType === '') {
      abort(403, 'Unauthorized action.');
    }

    $riderOptions = Riders::query()
      ->select('id', 'rider_id', 'name', 'branch_id')
      ->orderBy('name')
      ->get();

    $account = $rider
      ? Accounts::where('ref_id', $rider->id)->where('account_type', 'expense')->first()
      : null;
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();
    // Only show the Rider picker when opening without a known rider (e.g. global create).
    $requireRiderSelect = empty($rider);

    return view('riders.voucher-modal', compact(
      'rider',
      'account',
      'accounts',
      'bank_accounts',
      'voucherTypes',
      'preselectedType',
      'riderOptions',
      'requireRiderSelect'
    ));
  }

  /**
   * Unified voucher modal for a specific rider: COD, PN, INC, PAY, VC.
   */
  public function voucher($company_slug, $rider_id)
  {
    $rider = $this->findAccessibleRider((int) $rider_id);
    if (empty($rider)) {
      Flash::error('Rider not found');

      return redirect(route('riders.index'));
    }
    $account = Accounts::where('ref_id', $rider_id)->where('account_type', 'expense')->first();
    $accounts = Accounts::dropdown(null);
    $bank_accounts = Accounts::bankAccountsDropdown();
    $voucherTypes = $this->riderVoucherTypeOptions();
    if ($voucherTypes === []) {
      abort(403, 'Unauthorized action.');
    }
    $requireRiderSelect = false;
    $preselectedType = '';
    $riderOptions = collect();

    return view('riders.voucher-modal', compact(
      'rider',
      'account',
      'accounts',
      'bank_accounts',
      'voucherTypes',
      'requireRiderSelect',
      'preselectedType',
      'riderOptions'
    ));
  }

  public function storevendorcharges(Request $request)
  {
    try {
      RiderVoucherPermissions::authorize('VC', 'create');
      if (! VoucherType::isCodeAllowedForModule('VC', 'riders')) {
        return response()->json(['errors' => ['error' => 'Vendor Charges voucher type (VC) is not assigned to the Riders module. Please assign it in Voucher Settings.']], 422);
      }
      \DB::beginTransaction();

      $this->mergeVoucherBranchId($request);

      // Validate the request
      $request->validate([
        'account_id' => 'required|array|min:2',
        'account_id.*' => 'required|integer',
        'dr_amount' => 'required|array',
        'dr_amount.*' => 'required|numeric|min:0',
        'narration' => 'required|array|min:2',
        'narration.*' => 'required|string',
        'branch_id' => 'nullable|numeric|exists:branches,id',
        'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
      ]);

      // Get rider account (first entry should be the rider's liability account)
      $riderAccountId = $request->account_id[0];

      if (empty($riderAccountId)) {
        throw new \Exception('Rider account ID is required');
      }

      $riderAccount = Accounts::find($riderAccountId);

      if (! $riderAccount) {
        throw new \Exception('Rider account not found with ID: ' . $riderAccountId);
      }

      // Get the second account (credit account - should be Vendor Charges account)
      $creditAccountId = $request->account_id[1];

      // Get amounts
      $riderAmount = $request->dr_amount[0] ?? 0;
      $creditAmount = $request->dr_amount[1] ?? 0;

      // Use the first amount for both entries if only one amount is provided
      if ($creditAmount == 0) {
        $creditAmount = $riderAmount;
      }

      // Generate transaction code
      $transCode = Account::trans_code();

      // Create voucher entry
      $voucherData = [
        'trans_date' => $request->trans_date ?? date('Y-m-d'),
        'voucher_type' => 'VC', // Vendor Charges
        'payment_type' => $request->payment_type ?? 1, // Default to Cash
        'payment_from' => GlobalAccounts::id('VENDOR_CHARGES_ACCOUNT'),
        'billing_month' => $this->normalizeBillingMonth($request->billing_month ?? null),
        'amount' => $riderAmount,
        'remarks' => 'Vendor Charges to Rider ' . $riderAccount->name,
        'ref_id' => $riderAccount->ref_id, // Rider ID
        'reference_number' => $request->reference_number ?? null,
        'trans_code' => $transCode,
        'Created_By' => auth()->id(),
        'status' => 1,
        'branch_id' => $request->input('branch_id') ?: null,
        'custom_field_values' => $request->input('voucher_custom_fields', []),
        'attach_file' => $this->storeRiderVoucherAttachmentFile($request, 'VC'),
      ];

      $voucher = Vouchers::create($voucherData);

      // Create debit transaction for rider account (first entry)
      $debitTransaction = [
        'account_id' => $riderAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'VC',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[0] ?? 'Vendor Charges ' . $riderAccount->name,
        'debit' => $riderAmount,
        'branch_id' => $request->input('branch_id') ?: null,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
      ];

      Transactions::create($debitTransaction);

      // Create credit transaction for vendor charges account (second entry)
      $creditTransaction = [
        'account_id' => $creditAccountId,
        'reference_id' => $voucher->id,
        'reference_type' => 'VC',
        'trans_code' => $transCode,
        'trans_date' => $voucherData['trans_date'],
        'narration' => $request->narration[1] ?? 'Vendor Charges from ' . $riderAccount->name,
        'credit' => $creditAmount,
        'branch_id' => $request->input('branch_id') ?: null,
        'billing_month' => $voucherData['billing_month'],
        'Created_By' => auth()->id(),
      ];

      Transactions::create($creditTransaction);

      \DB::commit();

      // Return success response
      return response()->json([
        'success' => true,
        'message' => 'Vendor charges recorded successfully',
        'voucher_id' => $voucher->id,
        'trans_code' => $transCode,
        'reload' => true,
      ]);
    } catch (\Exception $e) {
      \DB::rollback();

      // Log the request data for debugging
      \Log::error('Vendor charges error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error recording vendor charges: ' . $e->getMessage(),
        'debug' => [
          'account_ids' => $request->account_id ?? 'not provided',
          'dr_amounts' => $request->dr_amount ?? 'not provided',
          'narrations' => $request->narration ?? 'not provided',
        ],
      ], 500);
    }
  }

  public function storeDropdownOption($company_slug, Request $request)
  {
    $validated = $request->validate([
      'option_value' => 'required|string|max:255',
      'field_key' => 'nullable|string|max:80',
      'custom_field_id' => 'nullable|integer|exists:rider_custom_fields,id',
    ]);

    $optionValue = trim((string) $validated['option_value']);
    if ($optionValue === '') {
      return response()->json(['success' => false, 'message' => 'Option value is required.'], 422);
    }

    if (empty($validated['field_key']) && empty($validated['custom_field_id'])) {
      return response()->json(['success' => false, 'message' => 'Field target is required.'], 422);
    }

    $companyId = auth()->user()->company_id ?? null;

    if (! empty($validated['field_key'])) {
      $assignment = RiderFieldCategoryAssignment::where('field_key', $validated['field_key'])->first();
      if (! $assignment) {
        return response()->json(['success' => false, 'message' => 'Field assignment not found.'], 404);
      }

      if ($assignment->category_id) {
        $category = RiderCategory::query()->where('id', $assignment->category_id)->first();
        if (! $category) {
          return response()->json(['success' => false, 'message' => 'Field is outside your company scope.'], 403);
        }
      }

      $config = is_array($assignment->input_config) ? $assignment->input_config : [];
      $raw = $config['options'] ?? '';
      $lines = is_array($raw) ? $raw : preg_split('/\r\n|\r|\n/', (string) $raw);
      $lines = array_values(array_filter(array_map(fn($v) => trim((string) $v), $lines), fn($v) => $v !== ''));
      $exists = collect($lines)->contains(fn($v) => mb_strtolower($v) === mb_strtolower($optionValue));
      if (! $exists) {
        $lines[] = $optionValue;
      }
      $config['options'] = implode("\n", $lines);
      $assignment->input_type = $assignment->input_type ?: 'dropdown';
      $assignment->input_config = $config;
      $assignment->save();

      return response()->json(['success' => true, 'message' => 'Option added successfully.', 'reload' => true]);
    }

    $field = RiderCustomField::findOrFail((int) $validated['custom_field_id']);
    if ($field->category_id) {
      $category = RiderCategory::query()->where('id', $field->category_id)->first();
      if (! $category) {
        return response()->json(['success' => false, 'message' => 'Custom field is outside your company scope.'], 403);
      }
    }

    $config = is_array($field->config) ? $field->config : [];
    $raw = $config['options'] ?? '';
    $lines = is_array($raw) ? $raw : preg_split('/\r\n|\r|\n/', (string) $raw);
    $lines = array_values(array_filter(array_map(fn($v) => trim((string) $v), $lines), fn($v) => $v !== ''));
    $exists = collect($lines)->contains(fn($v) => mb_strtolower($v) === mb_strtolower($optionValue));
    if (! $exists) {
      $lines[] = $optionValue;
    }
    $config['options'] = implode("\n", $lines);
    $field->config = $config;
    if (! $field->data_type) {
      $field->data_type = 'dropdown';
    }
    $field->save();

    return response()->json(['success' => true, 'message' => 'Option added successfully.', 'reload' => true]);
  }

  public function dropdownOptionModal($company_slug, Request $request)
  {
    $fieldKey = trim((string) $request->query('field_key', ''));
    $customFieldId = trim((string) $request->query('custom_field_id', ''));
    $fieldLabel = trim((string) $request->query('label', 'Field'));

    return view('riders.dropdown_option_modal', [
      'fieldKey' => $fieldKey,
      'customFieldId' => $customFieldId,
      'fieldLabel' => $fieldLabel,
    ]);
  }

  /**
   * Add new recruiter to dropdown options
   */
  public function addRecruiter(Request $request)
  {
    try {
      $request->validate([
        'recruiter_name' => 'required|string|max:255',
      ]);

      $recruiterName = trim($request->recruiter_name);

      // Get the recruiter dropdown
      $dropdown = Dropdowns::where('key', 'recuriter')->first();

      if (! $dropdown) {
        // Create new dropdown if it doesn't exist
        $dropdown = Dropdowns::create([
          'name' => 'Recruiter',
          'label' => 'Recruiter',
          'key' => 'recuriter',
          'values' => json_encode([$recruiterName]),
          'status' => true,
        ]);
      } else {
        // Get existing values
        $existingValues = json_decode($dropdown->values, true) ?: [];

        // Check if recruiter already exists (case insensitive)
        $exists = false;
        foreach ($existingValues as $value) {
          if (strtolower(trim($value)) === strtolower($recruiterName)) {
            $exists = true;
            break;
          }
        }

        if (! $exists) {
          // Add new recruiter to the list
          $existingValues[] = $recruiterName;
          $dropdown->values = json_encode($existingValues);
          $dropdown->save();
        }
      }

      return response()->json([
        'success' => true,
        'message' => 'Recruiter added successfully',
        'recruiter_name' => $recruiterName,
      ]);
    } catch (\Exception $e) {
      \Log::error('Add recruiter error', [
        'request_data' => $request->all(),
        'error' => $e->getMessage(),
      ]);

      return response()->json([
        'success' => false,
        'message' => 'Error adding recruiter: ' . $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Store an optional voucher attachment when the user has upload permission.
   */
  protected function storeRiderVoucherAttachmentFile(Request $request, string $code): ?string
  {
    if (! $request->hasFile('attachment')) {
      return null;
    }

    if (! RiderVoucherPermissions::canUpload($code)) {
      return null;
    }

    $file = $request->file('attachment');
    if (! $file || ! $file->isValid()) {
      return null;
    }

    $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName()) ?: 'document';
    $fileName = time() . '_' . $safeBase;
    PublicStorageDisk::storeUploadedFile($file, 'vouchers', $fileName);

    return $fileName;
  }

  /**
   * Toggle rider favorite status for the authenticated user.
   */
  public function toggleFavorite(Request $request, $company_slug, $id)
  {
    $rider = $this->findAccessibleRider((int) $id);
    if (empty($rider)) {
      return response()->json(['success' => false, 'message' => 'Rider not found'], 404);
    }

    $user = auth()->user();
    $favoriteIds = $user->favorite_rider_ids ?? [];

    $riderId = (int) $id;
    $isFavorited = in_array($riderId, $favoriteIds, true);

    if ($isFavorited) {
      // Remove from favorites
      $favoriteIds = array_values(array_filter($favoriteIds, fn($fid) => $fid !== $riderId));
      $message = 'Rider removed from favorites';
      $favorited = false;
    } else {
      // Add to favorites
      $favoriteIds[] = $riderId;
      $message = 'Rider added to favorites';
      $favorited = true;
    }

    $user->favorite_rider_ids = $favoriteIds;
    $user->save();

    return response()->json([
      'success' => true,
      'message' => $message,
      'favorited' => $favorited,
    ]);
  }
}
