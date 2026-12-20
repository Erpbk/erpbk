<?php

namespace App\Http\Controllers;

use App\Models\Accounts;
use App\Models\BikeCustomField;
use App\Models\ModuleCustomField;
use App\Models\ModuleDocumentType;
use App\Models\ModuleFieldCategoryAssignment;
use App\Models\ModuleSettingCategory;
use App\Models\RiderInvoiceAccountAssignment;
use App\Models\Settings;
use App\Models\BikeRegistrationStatus;
use App\Models\SimAssignFieldAssignment;
use App\Models\VisaRenewalCategory;
use App\Models\VisaStatus;
use App\Models\LicenseCategory;
use App\Models\LicenseStatus;
use App\Models\LegalCaseStatus;
use App\Services\Module\ModuleDefaultCategoryService;
use App\Http\Controllers\Concerns\SavesModuleMenuIcons;
use App\Services\Module\ModuleLabelService;
use App\Services\Module\ModuleTopBarSettingsService;
use App\Support\CompanyContext;
use App\Support\CompanyScope;
use App\Support\ErpModuleRegistry;
use App\Support\ModuleTopBarRoutes;
use App\Support\SimAssignFields;
use App\Support\AttendanceFieldScope;
use App\Support\ModuleFieldSource;
use App\Support\VisaRenewalCategoryService;
use App\Support\LicenseCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ModuleSettingsController extends Controller
{
    use SavesModuleMenuIcons;

    private const LICENSE_EXPENSE_TOP_SETTING_KEY = 'license_expense_top_status_ids';
    private const LICENSE_EXPENSE_TOP_ENABLED_KEY = 'license_expense_top_enabled';

    private const LEGAL_CASE_TOP_SETTING_KEY = 'legal_case_top_status_ids';
    private const LEGAL_CASE_TOP_ENABLED_KEY = 'legal_case_top_enabled';

    private const BIKE_REGISTRATION_TOP_SETTING_KEY = 'bike_registration_top_status_ids';

    private const BIKE_REGISTRATION_TOP_ENABLED_KEY = 'bike_registration_top_enabled';

    /**
     * Invoice-like modules that require account assigning setup.
     *
     * @return list<string>
     */
    protected function accountAssignableInvoiceModules(): array
    {
        return ['invoices', 'customer_invoices'];
    }

    protected function isAccountAssignableInvoiceModule(string $module): bool
    {
        return in_array($module, $this->accountAssignableInvoiceModules(), true);
    }

    protected function normalizeModuleKey(string $module): string
    {
        return str_replace('-', '_', strtolower(trim($module)));
    }

    /**
     * @return list<int>
     */
    protected function selectedLicenseExpenseTopStatusIds(): array
    {
        $raw = (string) (Settings::query()
            ->where('name', self::LICENSE_EXPENSE_TOP_SETTING_KEY)
            ->value('value') ?? '');

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function licenseExpenseTopEnabled(): bool
    {
        $raw = (string) (Settings::query()
            ->where('name', self::LICENSE_EXPENSE_TOP_ENABLED_KEY)
            ->value('value') ?? '1');

        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return list<int>
     */
    protected function selectedLegalCaseTopStatusIds(): array
    {
        $raw = (string) (Settings::query()
            ->where('name', self::LEGAL_CASE_TOP_SETTING_KEY)
            ->value('value') ?? '');

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function legalCaseTopEnabled(): bool
    {
        $raw = (string) (Settings::query()
            ->where('name', self::LEGAL_CASE_TOP_ENABLED_KEY)
            ->value('value') ?? '1');

        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return list<int>
     */
    protected function selectedBikeRegistrationTopStatusIds(): array
    {
        $raw = (string) (Settings::query()
            ->where('name', self::BIKE_REGISTRATION_TOP_SETTING_KEY)
            ->value('value') ?? '');

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function bikeRegistrationTopEnabled(): bool
    {
        $raw = (string) (Settings::query()
            ->where('name', self::BIKE_REGISTRATION_TOP_ENABLED_KEY)
            ->value('value') ?? '1');

        return in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);
    }

    protected function categoryBelongsToModuleRule(string $module): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($module) {
            if ($value === null || $value === '') {
                return;
            }

            $exists = ModuleSettingCategory::query()
                ->where('id', (int) $value)
                ->where('module_key', $module)
                ->exists();

            if (!$exists) {
                $fail('Selected category is invalid for this module.');
            }
        };
    }

    protected function resolveModuleSourceTable(string $module): ?string
    {
        return ModuleFieldSource::resolveSourceTable($module);
    }

    protected function syncModuleFixedAssignmentsFromDb(string $module): ?string
    {
        $defaultCategory = app(ModuleDefaultCategoryService::class)->ensureForModule($module);
        $defaultCategoryId = (int) $defaultCategory->id;

        $table = $this->resolveModuleSourceTable($module);
        if ($table) {
            $excluded = ModuleFieldSource::defaultExcludedFieldsForModule($module);
            $columns = array_values(array_filter(
                Schema::getColumnListing($table),
                fn($col) => ! in_array($col, $excluded, true)
            ));

            foreach ($columns as $index => $column) {
                $assignment = ModuleFieldCategoryAssignment::query()
                    ->where('module_key', $module)
                    ->where('field_key', $column)
                    ->first();

                if (!$assignment) {
                    ModuleFieldCategoryAssignment::query()->create([
                        'module_key' => $module,
                        'field_key' => $column,
                        'company_id' => \App\Support\CompanyContext::id(),
                        'category_id' => $defaultCategoryId,
                        'field_label' => ModuleFieldSource::defaultAssignmentFieldLabel($column),
                        'display_label' => null,
                        'is_visible' => true,
                        'is_required' => true,
                        'display_order' => $index + 1,
                    ]);

                    continue;
                }

                $dirty = false;
                if (empty($assignment->category_id)) {
                    $assignment->category_id = $defaultCategoryId;
                    $dirty = true;
                }
                if (empty($assignment->field_label)) {
                    $assignment->field_label = ModuleFieldSource::defaultAssignmentFieldLabel($column);
                    $dirty = true;
                }
                if ($dirty) {
                    $assignment->save();
                }

                if ($module === AttendanceFieldScope::MODULE_KEY) {
                    AttendanceFieldScope::ensureRiderScopeOnAssignment($assignment);
                }
            }
        }

        if ($module === AttendanceFieldScope::MODULE_KEY) {
            ModuleFieldCategoryAssignment::query()
                ->where('module_key', $module)
                ->whereIn('field_key', AttendanceFieldScope::RIDER_ONLY_FIELDS)
                ->each(fn(ModuleFieldCategoryAssignment $row) => AttendanceFieldScope::ensureRiderScopeOnAssignment($row));
        }

        app(ModuleDefaultCategoryService::class)->assignAllFieldsToDefault($module, $defaultCategory);

        return $table;
    }

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show module settings (General tab only for now).
     */
    public function index(string $company_slug, string $module)
    {
        $routeModule = $this->normalizeModuleKey($module);
        if ($routeModule === 'dashboard') {
            return app(DashboardSettingsController::class)->index($company_slug);
        }

        if ($routeModule === 'agreements') {
            return app(AgreementLetterheadSettingsController::class)->index($company_slug);
        }

        // Plural table-name alias → canonical module key (same settings page).
        if ($routeModule === 'visa_expenses') {
            $params = ['company_slug' => $company_slug, 'module' => 'visa_expense'];
            foreach (['category_id', 'visa_view', 'top'] as $queryKey) {
                $value = request()->query($queryKey);
                if ($value !== null && $value !== '') {
                    $params[$queryKey] = $value;
                }
            }

            return redirect()->route('settings-panel.module-settings.index', $params);
        }

        if (in_array($routeModule, ['rta_fines_unpaid', 'rta_fines_paid'], true)) {
            return redirect()->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => 'rta_fines',
                'top' => $routeModule === 'rta_fines_paid' ? 'paid' : 'unpaid',
            ]);
        }

        $topBarModuleKey = $routeModule;
        $module = ErpModuleRegistry::settingsFieldsModuleKey($routeModule);

        $showRtaFinesTopBarTabs = false;
        $rtaFinesTopBarTabUrls = [];
        $rtaFinesActiveTopScope = 'unpaid';
        $activateModuleTopBarTab = false;
        if ($module === 'rta_fines') {
            $showRtaFinesTopBarTabs = true;
            $rtaFinesActiveTopScope = request()->query('top') === 'paid' ? 'paid' : 'unpaid';
            $topBarModuleKey = 'rta_fines_' . $rtaFinesActiveTopScope;
            $activateModuleTopBarTab = request()->query->has('top');
            $rtaFinesTopBarTabUrls = [
                'unpaid' => route('settings-panel.module-settings.index', [
                    'company_slug' => $company_slug,
                    'module' => 'rta_fines',
                    'top' => 'unpaid',
                ]) . '#tab-module-top-bar',
                'paid' => route('settings-panel.module-settings.index', [
                    'company_slug' => $company_slug,
                    'module' => 'rta_fines',
                    'top' => 'paid',
                ]) . '#tab-module-top-bar',
            ];
        }

        if ($module === 'bike_list') {
            return app(\App\Http\Controllers\BikeSettingsController::class)->index();
        }

        $defaultLabels = config('menu_labels.defaults', []);
        $dropdownContext = \App\Support\MenuDropdownRegistry::contextForModuleKey($routeModule);
        $menuLabelKey = $dropdownContext['parent_key'] ?? $routeModule;
        $defaultLabel = $defaultLabels[$menuLabelKey] ?? $defaultLabels[$routeModule] ?? $defaultLabels[$module] ?? ucwords(str_replace('_', ' ', $routeModule));
        $moduleLabel = Settings::getMenuLabel($menuLabelKey) ?: Settings::getMenuLabel($routeModule) ?: Settings::getMenuLabel($module);
        $pageTitle = $moduleLabel . ' – Settings';
        $companyId = \App\Support\CompanyContext::id();
        $moduleSourceTable = $this->syncModuleFixedAssignmentsFromDb($module);

        $defaultCategory = app(ModuleDefaultCategoryService::class)->ensureForModule($module);

        $categoriesQuery = ModuleSettingCategory::query()->where('module_key', $module);
        if (Schema::hasColumn('module_setting_categories', 'company_id') && $companyId) {
            $categoriesQuery->where('company_id', $companyId);
        }
        $categories = $categoriesQuery
            ->where('module_key', $module)
            ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [ModuleDefaultCategoryService::DEFAULT_SLUG])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $fixedAssignments = ModuleFieldCategoryAssignment::with('category')
            ->where('module_key', $module)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
        $hiddenFieldKeys = array_flip(ModuleFieldSource::defaultExcludedFieldsForModule($module));
        $fixedAssignments = $fixedAssignments
            ->filter(fn($row) => !isset($hiddenFieldKeys[(string) $row->field_key]))
            ->values();

        $attendanceRefType = null;
        if ($module === AttendanceFieldScope::MODULE_KEY) {
            $attendanceRefType = in_array(request('ref_type'), ['employee', 'rider'], true)
                ? request('ref_type')
                : 'rider';
            $fixedAssignments = AttendanceFieldScope::filterAssignmentsForRefType($fixedAssignments, $attendanceRefType);
        }

        $customFields = ModuleCustomField::with('category')
            ->where('module_key', $module)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $documentTypes = ModuleDocumentType::query()
            ->where('module_key', $module)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $riderInvoiceAccountTree = [];
        $riderInvoiceAssignments = ['debit' => [], 'credit' => []];
        if ($this->isAccountAssignableInvoiceModule($module)) {
            // Root/parent accounts for this company only (orphan rows with company_id NULL are excluded by global scope).
            $riderInvoiceParentAccounts = Accounts::query()
                ->where(function ($query): void {
                    $query->whereNull('parent_id')->orWhere('parent_id', 0);
                })
                ->orderBy('account_code')
                ->get(['id', 'name', 'account_code', 'parent_id']);

            $parentIds = $riderInvoiceParentAccounts->pluck('id')->all();
            if ($parentIds !== []) {
                $childrenByParent = Accounts::query()
                    ->whereIn('parent_id', $parentIds)
                    ->orderBy('account_code')
                    ->get(['id', 'name', 'account_code', 'parent_id'])
                    ->groupBy('parent_id');

                foreach ($riderInvoiceParentAccounts as $parentAccount) {
                    $kids = $childrenByParent->get($parentAccount->id, collect());
                    $riderInvoiceAccountTree[] = [
                        'parent_id' => (int) $parentAccount->id,
                        'label' => $this->formatAccountPickerLabel($parentAccount),
                        'children' => $kids->map(fn($row) => [
                            'id' => (int) $row->id,
                            'text' => trim((string) (($row->account_code ? $row->account_code . ' — ' : '') . $row->name)),
                        ])->values()->all(),
                    ];
                }
                usort($riderInvoiceAccountTree, fn(array $a, array $b): int => strcmp($a['label'], $b['label']));
            }

            $assignments = RiderInvoiceAccountAssignment::query()
                ->where('company_id', (int) $companyId)
                ->where('module_key', $module)
                ->orderBy('side')
                ->orderBy('parent_account_id')
                ->orderBy('child_account_id')
                ->get();

            $riderInvoiceAssignments = [
                'debit' => $assignments->where('side', 'debit')
                    ->groupBy('parent_account_id')
                    ->map(fn($rows) => $rows->pluck('child_account_id')->map(fn($id) => (int) $id)->values()->all())
                    ->toArray(),
                'credit' => $assignments->where('side', 'credit')
                    ->groupBy('parent_account_id')
                    ->map(fn($rows) => $rows->pluck('child_account_id')->map(fn($id) => (int) $id)->values()->all())
                    ->toArray(),
            ];
        }
        $visaStatuses = collect();
        $visaRenewalCategories = collect();
        $assignableVisaStatuses = collect();
        $visaStatusViewMode = 'category';
        $selectedVisaCategoryId = 0;
        $selectedVisaCategory = null;
        if ($module === 'visa_expense') {
            VisaRenewalCategoryService::ensureDefaultExists();
            $visaRenewalCategories = VisaRenewalCategory::query()
                ->with(['visaStatuses' => fn ($q) => $q->select('visa_statuses.id')])
                ->withCount('visaStatuses')
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();

            $visaStatusViewMode = request()->query('visa_view') === 'all' ? 'all' : 'category';
            $selectedVisaCategoryId = (int) request()->query('category_id');
            if ($visaStatusViewMode === 'category') {
                if ($selectedVisaCategoryId <= 0 || ! $visaRenewalCategories->contains('id', $selectedVisaCategoryId)) {
                    $selectedVisaCategoryId = (int) ($visaRenewalCategories->first()->id ?? 0);
                }
            }
            $selectedVisaCategory = $visaRenewalCategories->firstWhere('id', $selectedVisaCategoryId);

            $assignableVisaStatuses = VisaStatus::query()
                ->with('renewalCategories')
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();

            $visaStatusQuery = VisaStatus::query()->with('renewalCategories');
            if ($visaStatusViewMode === 'category' && $selectedVisaCategoryId > 0) {
                $visaStatusQuery->whereHas('renewalCategories', function ($q) use ($selectedVisaCategoryId) {
                    $q->where('visa_renewal_categories.id', $selectedVisaCategoryId);
                })
                    ->join(
                        'visa_renewal_category_visa_status as vrcs',
                        'vrcs.visa_status_id',
                        '=',
                        'visa_statuses.id'
                    )
                    ->where('vrcs.visa_renewal_category_id', $selectedVisaCategoryId)
                    ->select('visa_statuses.*', 'vrcs.display_order as category_display_order')
                    ->orderBy('vrcs.display_order')
                    ->orderBy('visa_statuses.name');
            } else {
                $visaStatusQuery->orderBy('display_order')->orderBy('name');
            }
            $visaStatuses = $visaStatusQuery->get();
        }

        $licenseStatuses = collect();
        $licenseCategories = collect();
        $selectedLicenseExpenseTopStatusIds = [];
        $licenseExpenseTopEnabled = true;
        if ($module === 'license_expense') {
            LicenseCategoryService::ensureDefaultExists();
            $licenseStatuses = LicenseStatus::query()
                ->with('licenseCategory')
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
            $licenseCategories = LicenseCategory::query()
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();
            $selectedLicenseExpenseTopStatusIds = $this->selectedLicenseExpenseTopStatusIds();
            $licenseExpenseTopEnabled = $this->licenseExpenseTopEnabled();
        }

        $legalCaseStatuses = collect();
        $selectedLegalCaseTopStatusIds = [];
        $legalCaseTopEnabled = true;
        if ($module === 'legal_case') {
            $legalCaseStatuses = LegalCaseStatus::query()
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
            $selectedLegalCaseTopStatusIds = $this->selectedLegalCaseTopStatusIds();
            $legalCaseTopEnabled = $this->legalCaseTopEnabled();
        }

        $bikeRegistrationStatusesForSettings = collect();
        $selectedBikeRegistrationTopStatusIds = [];
        $bikeRegistrationTopEnabled = true;
        if ($module === 'bike_registration') {
            $bikeRegistrationStatusesForSettings = BikeRegistrationStatus::query()
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
            $selectedBikeRegistrationTopStatusIds = $this->selectedBikeRegistrationTopStatusIds();
            $bikeRegistrationTopEnabled = $this->bikeRegistrationTopEnabled();
        }

        $assignFieldAssignments = collect();
        if ($module === 'sims') {
            SimAssignFields::syncSimAssignFieldAssignments();
            $assignFieldAssignments = SimAssignFieldAssignment::with('customField')
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();
        }

        $excelImportMappingProfile = null;
        $excelImportMappingScopes = collect();
        $excelImportMappingSelectedScopeId = 0;
        $excelImportMappingResolved = [];
        $excelImportMappingConfiguredScopeIds = [];
        $excelImportMappingDynamicItems = [];
        $excelImportMappingColumnChoices = [];
        $excelImportMappingModuleKey = null;
        if ($module === 'sim_invoices' && \App\Support\ExcelImport\ExcelImportMappingRegistry::has('sim_invoices')) {
            $excelImportMappingModuleKey = 'sim_invoices';
        } elseif (in_array($module, ['rider_invoices', 'invoices'], true)
            && \App\Support\ExcelImport\ExcelImportMappingRegistry::has(
                \App\Support\ExcelImport\ExcelImportMappingRegistry::MODULE_RIDER_SALARY_PAYMENTS
            )
        ) {
            $excelImportMappingModuleKey = \App\Support\ExcelImport\ExcelImportMappingRegistry::MODULE_RIDER_SALARY_PAYMENTS;
        }

        if ($excelImportMappingModuleKey) {
            $mappingService = app(\App\Services\ExcelImport\ExcelImportMappingService::class);
            $excelImportMappingProfile = $mappingService->profile($excelImportMappingModuleKey);
            $excelImportMappingScopes = $mappingService->scopeOptions($excelImportMappingProfile);
            $excelImportMappingSelectedScopeId = (int) request()->get('scope_id', 0);
            if ($excelImportMappingScopes->isNotEmpty()) {
                if (! $excelImportMappingScopes->contains('id', $excelImportMappingSelectedScopeId)) {
                    $excelImportMappingSelectedScopeId = (int) $excelImportMappingScopes->first()->id;
                }
                $excelImportMappingResolved = $mappingService->resolve(
                    $excelImportMappingModuleKey,
                    $excelImportMappingSelectedScopeId
                );
                foreach ($excelImportMappingScopes as $scope) {
                    if ($mappingService->resolve($excelImportMappingModuleKey, (int) $scope->id)['configured']) {
                        $excelImportMappingConfiguredScopeIds[] = (int) $scope->id;
                    }
                }
            } else {
                $excelImportMappingResolved = $mappingService->resolve($excelImportMappingModuleKey);
            }
            $excelImportMappingProfile = $mappingService->profile(
                $excelImportMappingModuleKey,
                $excelImportMappingSelectedScopeId ?: null
            );
            $excelImportMappingDynamicItems = $mappingService->dynamicItemOptions($excelImportMappingProfile);
            $excelImportMappingColumnChoices = $mappingService->excelColumnChoices(
                $excelImportMappingProfile->maxColumnIndex
            );
        }

        $topBarCategories = collect();
        $topBarSelectableColumns = [];
        if (ErpModuleRegistry::showTopBarTabInModuleSettings($topBarModuleKey)) {
            $topBarService = app(ModuleTopBarSettingsService::class);
            $topBarCategories = $topBarService->categoriesForModule($topBarModuleKey);
            $topBarSelectableColumns = $topBarService->selectableColumns($topBarModuleKey);
        }

        return view('settings.bike_settings.index', [
            'moduleKey' => $module,
            'topBarModuleKey' => $topBarModuleKey,
            'moduleLabel' => $moduleLabel,
            'topBarCategories' => $topBarCategories,
            'topBarSelectableColumns' => $topBarSelectableColumns,
            'showModuleTopBarTab' => ErpModuleRegistry::showTopBarTabInModuleSettings($topBarModuleKey),
            'topBarTabLabel' => $showRtaFinesTopBarTabs
                ? ErpModuleRegistry::topBarTabLabel('rta_fines', $moduleLabel)
                : ErpModuleRegistry::topBarTabLabel($topBarModuleKey, $moduleLabel),
            'topBarRoutes' => ModuleTopBarRoutes::resolve($topBarModuleKey),
            'topBarColumnField' => ModuleTopBarRoutes::columnFieldForModule($topBarModuleKey),
            'topBarColumnLabel' => ModuleTopBarRoutes::columnLabelForModule($topBarModuleKey),
            'showRtaFinesTopBarTabs' => $showRtaFinesTopBarTabs,
            'rtaFinesTopBarTabUrls' => $rtaFinesTopBarTabUrls,
            'rtaFinesActiveTopScope' => $rtaFinesActiveTopScope,
            'activateModuleTopBarTab' => $activateModuleTopBarTab,
            'defaultLabel' => $defaultLabel,
            'pageTitle' => $pageTitle,
            'categories' => $categories,
            'fixedAssignments' => $fixedAssignments,
            'fixedAssignmentsByCategory' => $fixedAssignments->groupBy('category_id'),
            'customFields' => $customFields,
            'customFieldsByCategory' => $customFields->groupBy('category_id'),
            'unassignedCustomFields' => $customFields->whereNull('category_id')->values(),
            'dataTypes' => ModuleCustomField::dataTypes(),
            'documentTypes' => $documentTypes,
            'assignFieldAssignments' => $assignFieldAssignments,
            'assignSettingsRoutePrefix' => $module === 'sims' ? 'settings-panel.sim-settings' : null,
            'assignSettingsRouteParams' => $module === 'sims'
                ? ['company_slug' => $company_slug, 'module' => $module]
                : [],
            'settingsRoutePrefix' => 'settings-panel.module-settings',
            'settingsRouteParams' => ['company_slug' => $company_slug, 'module' => $module],
            'settingsHeading' => $moduleLabel . ' Settings',
            'settingsFieldsTabLabel' => $module === 'bike_registration' ? 'Bike registration fields' : 'Module Fields',
            'settingsEntityName' => strtolower($moduleLabel),
            'fixedFieldSourceTable' => $moduleSourceTable ?: 'module_field_category_assignments',
            'customFieldSourceTable' => 'module_custom_fields',
            'riderInvoiceAccountTree' => $riderInvoiceAccountTree,
            'riderInvoiceAssignments' => $riderInvoiceAssignments,
            'moduleSchemaFieldKeys' => ModuleFieldSource::schemaFieldKeysForModule($module),
            'visaStatuses' => $visaStatuses,
            'visaRenewalCategories' => $visaRenewalCategories,
            'assignableStatuses' => $assignableVisaStatuses,
            'visaStatusViewMode' => $visaStatusViewMode,
            'selectedVisaCategoryId' => $selectedVisaCategoryId,
            'selectedVisaCategory' => $selectedVisaCategory,
            'licenseStatuses' => $licenseStatuses,
            'licenseCategories' => $licenseCategories,
            'selectedLicenseExpenseTopStatusIds' => $selectedLicenseExpenseTopStatusIds,
            'licenseExpenseTopEnabled' => $licenseExpenseTopEnabled,
            'legalCaseStatuses' => $legalCaseStatuses,
            'selectedLegalCaseTopStatusIds' => $selectedLegalCaseTopStatusIds,
            'legalCaseTopEnabled' => $legalCaseTopEnabled,
            'showBikeRegistrationExtras' => $module === 'bike_registration',
            'bikeRegistrationStatusesForSettings' => $bikeRegistrationStatusesForSettings,
            'selectedBikeRegistrationTopStatusIds' => $selectedBikeRegistrationTopStatusIds,
            'bikeRegistrationTopEnabled' => $bikeRegistrationTopEnabled,
            'defaultCategory' => $defaultCategory,
            'attendanceRefType' => $attendanceRefType,
            'showAttendanceRiderOnlyHint' => $module === AttendanceFieldScope::MODULE_KEY,
            'excelImportMappingProfile' => $excelImportMappingProfile,
            'excelImportMappingModuleKey' => $excelImportMappingModuleKey,
            'excelImportMappingScopes' => $excelImportMappingScopes,
            'excelImportMappingSelectedScopeId' => $excelImportMappingSelectedScopeId,
            'excelImportMappingResolved' => $excelImportMappingResolved,
            'excelImportMappingConfiguredScopeIds' => $excelImportMappingConfiguredScopeIds,
            'excelImportMappingDynamicItems' => $excelImportMappingDynamicItems,
            'excelImportMappingColumnChoices' => $excelImportMappingColumnChoices,
        ]);
    }

    public function updateInvoiceDefaults(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless(in_array($module, \App\Support\InvoiceModuleDefaults::settingsModules(), true), 404);

        $validated = $request->validate([
            'invoice_title' => ['nullable', 'string', 'max:100'],
            'terms_and_conditions' => ['nullable', 'string'],
            'customer_notes' => ['nullable', 'string'],
            'invoice_notes' => ['nullable', 'string'],
        ]);

        $notes = (string) ($validated['customer_notes'] ?? $validated['invoice_notes'] ?? '');

        \App\Support\InvoiceModuleDefaults::save(
            $module,
            (string) ($validated['terms_and_conditions'] ?? ''),
            $notes,
            null,
            (string) ($validated['invoice_title'] ?? '')
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Invoice defaults saved.',
                'reload' => true,
            ]);
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $module,
            ])
            ->with('success', 'Invoice defaults saved.');
    }

    public function updateRiderPaymentVoucherDefaults(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless(in_array($module, ['rider_invoices', 'invoices'], true), 404);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:100'],
            'show_internal_notes' => ['nullable', 'boolean'],
            'internal_notes_label' => ['nullable', 'string', 'max:100'],
            'show_signature' => ['nullable', 'boolean'],
            'rider_signature_label' => ['nullable', 'string', 'max:100'],
            'payer_signature_label' => ['nullable', 'string', 'max:100'],
        ]);

        \App\Support\RiderPaymentVoucherDefaults::save([
            'title' => $validated['title'] ?? null,
            'show_internal_notes' => $request->boolean('show_internal_notes'),
            'internal_notes_label' => $validated['internal_notes_label'] ?? null,
            'show_signature' => $request->boolean('show_signature'),
            'rider_signature_label' => $validated['rider_signature_label'] ?? null,
            'payer_signature_label' => $validated['payer_signature_label'] ?? null,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Payment voucher settings saved.',
            ]);
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $module,
            ])
            ->with('success', 'Payment voucher settings saved.');
    }

    public function updateLicenseExpenseTop(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless($module === 'license_expense', 404);

        $validated = $request->validate([
            'status_ids' => ['nullable', 'array'],
            'status_ids.*' => ['integer', 'exists:license_statuses,id'],
            'show_in_top_bar' => ['nullable', 'boolean'],
        ]);

        $statusIds = collect($validated['status_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        Settings::updateOrCreate(
            ['name' => self::LICENSE_EXPENSE_TOP_SETTING_KEY],
            ['value' => json_encode($statusIds)]
        );
        Settings::updateOrCreate(
            ['name' => self::LICENSE_EXPENSE_TOP_ENABLED_KEY],
            ['value' => $request->boolean('show_in_top_bar') ? '1' : '0']
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'License Expense Top updated successfully.',
                'status_ids' => $statusIds,
                'show_in_top_bar' => $request->boolean('show_in_top_bar'),
            ]);
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $module,
            ])
            ->with('success', 'License Expense Top statuses updated.')
            ->withFragment('tab-license-top');
    }

    public function updateLegalCaseTop(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless($module === 'legal_case', 404);

        $validated = $request->validate([
            'status_ids' => ['nullable', 'array'],
            'status_ids.*' => ['integer', 'exists:legal_case_statuses,id'],
            'show_in_top_bar' => ['nullable', 'boolean'],
        ]);

        $statusIds = collect($validated['status_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        Settings::updateOrCreate(
            ['name' => self::LEGAL_CASE_TOP_SETTING_KEY],
            ['value' => json_encode($statusIds)]
        );
        Settings::updateOrCreate(
            ['name' => self::LEGAL_CASE_TOP_ENABLED_KEY],
            ['value' => $request->boolean('show_in_top_bar') ? '1' : '0']
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Legal Case Top updated successfully.',
                'status_ids' => $statusIds,
                'show_in_top_bar' => $request->boolean('show_in_top_bar'),
            ]);
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $module,
            ])
            ->with('success', 'Legal Case Top statuses updated.')
            ->withFragment('tab-legal-case-top');
    }

    public function updateBikeRegistrationTop(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless($module === 'bike_registration', 404);

        $validated = $request->validate([
            'status_ids' => ['nullable', 'array'],
            'status_ids.*' => ['integer', 'exists:bike_registration_statuses,id'],
            'show_in_top_bar' => ['nullable', 'boolean'],
        ]);

        $statusIds = collect($validated['status_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        Settings::updateOrCreate(
            ['name' => self::BIKE_REGISTRATION_TOP_SETTING_KEY],
            ['value' => json_encode($statusIds)]
        );
        Settings::updateOrCreate(
            ['name' => self::BIKE_REGISTRATION_TOP_ENABLED_KEY],
            ['value' => $request->boolean('show_in_top_bar') ? '1' : '0']
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bike Registration Top updated successfully.',
                'status_ids' => $statusIds,
                'show_in_top_bar' => $request->boolean('show_in_top_bar'),
            ]);
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $module,
            ])
            ->with('success', 'Bike Registration Top statuses updated.')
            ->withFragment('tab-bike-registration-top');
    }

    protected function ensureCompanyAdmin(): void
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();
        $isCompanyAdmin = $user
            && (
                $user->hasRole('admin')
                || $user->hasRole('Administrator')
                || $user->hasRole('Super Admin')
            );
        abort_unless(
            $isCompanyAdmin,
            403,
            'Only company admin can manage account assigning.'
        );
    }

    protected function parseAssignmentsPayload(mixed $payload): array
    {
        $decoded = $payload;
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }

        if (!is_array($decoded)) {
            return [];
        }

        $normalized = [];
        foreach ($decoded as $parentId => $childIds) {
            $parentIdInt = (int) $parentId;
            if ($parentIdInt <= 0 || !is_array($childIds)) {
                continue;
            }

            $children = collect($childIds)
                ->map(fn($id) => (int) $id)
                ->filter(fn($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if (!empty($children)) {
                $normalized[$parentIdInt] = $children;
            }
        }

        return $normalized;
    }

    public function riderInvoiceAccountChildren(Request $request, string $company_slug, string $module): JsonResponse
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless($this->isAccountAssignableInvoiceModule($module), 404);
        $this->ensureCompanyAdmin();

        $validated = $request->validate([
            'parent_id' => ['required', 'integer', 'min:1'],
        ]);

        $parentId = (int) $validated['parent_id'];
        $parentAccount = Accounts::query()->find($parentId);

        if (!$parentAccount) {
            return response()->json(['success' => false, 'message' => 'Invalid parent account.'], 422);
        }

        $parentBucketLine = __('Belongs under') . ': ' . $this->formatAccountPickerLabel($parentAccount);

        $children = Accounts::query()
            ->where('parent_id', $parentId)
            ->orderBy('account_code')
            ->get(['id', 'name', 'account_code'])
            ->map(fn($row) => [
                'id' => (int) $row->id,
                'text' => trim((string) ($row->account_code ? $row->account_code . ' — ' : '') . $row->name),
                'parent_context' => $parentBucketLine,
            ])
            ->values();

        return response()->json(['success' => true, 'children' => $children]);
    }

    public function storeRiderInvoiceAccountAssigning(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        abort_unless($this->isAccountAssignableInvoiceModule($module), 404);
        $this->ensureCompanyAdmin();

        $companyId = (int) (\App\Support\CompanyContext::id() ?? 0);
        abort_if($companyId <= 0, 422, 'Company context is required.');

        $debit = $this->parseAssignmentsPayload($request->input('debit_assignments'));
        $credit = $this->parseAssignmentsPayload($request->input('credit_assignments'));

        if (empty($debit) || empty($credit)) {
            return back()->with('error', 'Select at least one debit and one credit account assignment.');
        }

        $validateSide = function (array $sideAssignments, string $sideLabel): ?string {
            $childToParent = [];
            foreach ($sideAssignments as $parentId => $childIds) {
                $parent = Accounts::query()->where('id', (int) $parentId)->first();

                if (!$parent) {
                    return "Invalid {$sideLabel} parent account selected.";
                }

                foreach ($childIds as $childId) {
                    $childId = (int) $childId;
                    $parentIdInt = (int) $parentId;
                    $isDirectChild = Accounts::query()
                        ->where('id', $childId)
                        ->where('parent_id', $parentIdInt)
                        ->exists();
                    $isParentSelf = $childId === $parentIdInt;

                    if (!$isDirectChild && !$isParentSelf) {
                        return "Invalid {$sideLabel} child account selected.";
                    }
                    if (isset($childToParent[$childId])) {
                        return "Duplicate {$sideLabel} child account selection is not allowed.";
                    }
                    $childToParent[$childId] = (int) $parentId;
                }
            }

            return null;
        };

        if ($error = $validateSide($debit, 'debit')) {
            return back()->with('error', $error);
        }
        if ($error = $validateSide($credit, 'credit')) {
            return back()->with('error', $error);
        }

        $rows = [];
        foreach (['debit' => $debit, 'credit' => $credit] as $side => $sideAssignments) {
            foreach ($sideAssignments as $parentId => $childIds) {
                foreach ($childIds as $childId) {
                    $rows[] = [
                        'company_id' => $companyId,
                        'module_key' => $module,
                        'side' => $side,
                        'parent_account_id' => (int) $parentId,
                        'child_account_id' => (int) $childId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        RiderInvoiceAccountAssignment::query()
            ->where('company_id', $companyId)
            ->where('module_key', $module)
            ->delete();

        RiderInvoiceAccountAssignment::query()->insert($rows);

        return back()->with('success', 'Invoice account assigning updated successfully.');
    }

    private function formatAccountPickerLabel(Accounts $account): string
    {
        return trim((string) (($account->account_code ? $account->account_code . ' — ' : '') . $account->name));
    }

    /**
     * Save the module display name (menu label).
     * This value is used by the main app sidebar (resources/views/layouts/menu.blade.php)
     * via Settings::getMenuLabels(), so the menu updates on the next page load.
     */
    public function storeModuleLabel(Request $request, string $company_slug, string $module)
    {
        $routeModule = $this->normalizeModuleKey($module);
        $allowedLabels = config('menu_labels.defaults', []);
        $dropdownContext = \App\Support\MenuDropdownRegistry::contextForModuleKey($routeModule);
        $labelKey = $dropdownContext['parent_key'] ?? $routeModule;

        if (! isset($allowedLabels[$labelKey]) && ! isset($allowedLabels[$routeModule])) {
            return back()->with('error', __('Invalid module key.'));
        }

        $request->validate(array_merge(
            ['module_label' => 'required|string|max:100'],
            $dropdownContext ? ['submenu_labels' => 'sometimes|array', 'submenu_labels.*' => 'nullable|string|max:100'] : []
        ));

        if ($dropdownContext) {
            $labelService = app(ModuleLabelService::class);
            $labelService->saveLabel($labelKey, trim((string) $request->input('module_label')), false);
            $submenu = $request->input('submenu_labels', []);
            if (is_array($submenu)) {
                foreach ($dropdownContext['children'] as $child) {
                    $key = $child['key'];
                    if (! isset($allowedLabels[$key])) {
                        continue;
                    }
                    $value = trim((string) ($submenu[$key] ?? ''));
                    if ($value !== '') {
                        $labelService->saveLabel($key, $value, false);
                    }
                }
            }
        } else {
            app(ModuleLabelService::class)->saveLabel(
                $routeModule,
                trim((string) $request->input('module_label'))
            );
        }

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $routeModule,
            ])
            ->with('success', $dropdownContext ? 'Menu labels updated.' : 'Module name updated.');
    }

    public function storeModuleIcon(Request $request, string $company_slug, string $module)
    {
        $routeModule = $this->normalizeModuleKey($module);
        $this->saveModuleMenuIcons($request, $routeModule);

        return redirect()
            ->route('settings-panel.module-settings.index', [
                'company_slug' => $company_slug,
                'module' => $routeModule,
            ])
            ->with('success', 'Menu icons updated.');
    }

    public function storeCategory(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate(['label' => 'required|string|max:255']);

        ModuleSettingCategory::create([
            'module_key' => $module,
            'company_id' => \App\Support\CompanyContext::id(),
            'label' => $validated['label'],
            'display_order' => ((int) ModuleSettingCategory::where('module_key', $module)->max('display_order')) + 1,
            'is_system' => false,
        ]);

        return back()->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        $category = ModuleSettingCategory::where('module_key', $module)->where('id', $id)->firstOrFail();
        $validated = $request->validate(['label' => 'required|string|max:255']);
        $category->update(['label' => $validated['label']]);

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        $category = ModuleSettingCategory::where('module_key', $module)->where('id', $id)->firstOrFail();
        if (app(ModuleDefaultCategoryService::class)->isDefaultCategory($category)) {
            return back()->with('error', __('The default category cannot be deleted.'));
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function storeFieldAssignment(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'field_key' => 'required|string|max:120',
            'field_label' => 'nullable|string|max:255',
            'category_id' => ['nullable', 'integer', $this->categoryBelongsToModuleRule($module)],
            'display_label' => 'nullable|string|max:255',
            'is_visible' => 'nullable|boolean',
            'is_required' => 'nullable|boolean',
            'input_type' => 'nullable|string|max:50',
            'input_config_options' => 'nullable|string',
            'config' => 'nullable',
            'help_text' => 'nullable|string|max:1000',
            'default_value' => 'nullable|string|max:500',
            'input_format' => 'nullable|string|max:100',
            'prevent_duplicate_values' => 'nullable|boolean',
        ]);

        $fieldKey = trim((string) $validated['field_key']);
        $isVisible = filter_var((string) ($validated['is_visible'] ?? false), FILTER_VALIDATE_BOOLEAN);
        $isRequired = filter_var((string) ($validated['is_required'] ?? false), FILTER_VALIDATE_BOOLEAN);

        $defaultCategoryId = (int) app(ModuleDefaultCategoryService::class)->ensureForModule($module)->id;

        $existingAssignment = ModuleFieldCategoryAssignment::query()
            ->where('module_key', $module)
            ->where('field_key', $fieldKey)
            ->first();

        $requestedCategoryId = $validated['category_id'] ?? null;
        if ($requestedCategoryId === null || $requestedCategoryId === '') {
            $categoryId = $existingAssignment
                ? (int) $existingAssignment->category_id
                : $defaultCategoryId;
        } else {
            $categoryId = (int) $requestedCategoryId;
        }

        $payload = [
            'field_label' => $validated['field_label'] ?? null,
            'category_id' => $categoryId,
            'display_label' => $validated['display_label'] ?? null,
            'is_visible' => $isVisible,
            'is_required' => $isRequired,
        ];

        if (array_key_exists('input_type', $validated)) {
            $inputType = $validated['input_type'] !== null ? trim((string) $validated['input_type']) : null;
            $allowedTypes = array_keys(ModuleCustomField::dataTypes());
            if ($inputType !== null && $inputType !== '' && !in_array($inputType, $allowedTypes, true)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Invalid input type.'], 422);
                }

                return back()->withErrors(['input_type' => 'Invalid input type.']);
            }
            $payload['input_type'] = ($inputType === '' ? null : $inputType);
        }

        if ($request->exists('help_text') || $request->exists('config')) {
            $payload['input_config'] = BikeCustomField::assignmentInputConfigFromRequest(
                $request,
                $payload['input_type'] ?? ($existingAssignment?->input_type ?? null)
            );
        } elseif (array_key_exists('input_config_options', $validated)) {
            $existing = is_array($existingAssignment?->input_config) ? $existingAssignment->input_config : [];
            if (!empty($validated['input_config_options'])) {
                $existing['options'] = $validated['input_config_options'];
            }
            $payload['input_config'] = $existing ?: null;
        }

        $assignment = ModuleFieldCategoryAssignment::query()->updateOrCreate(
            ['module_key' => $module, 'field_key' => $fieldKey],
            $payload
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Field assignment saved.',
                'field_key' => $assignment->field_key,
                'is_visible' => (bool) $assignment->is_visible,
                'is_required' => (bool) $assignment->is_required,
            ]);
        }

        return back()->with('success', 'Field assignment saved.');
    }

    public function reorderFieldAssignments(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'category_id' => ['required', 'integer', $this->categoryBelongsToModuleRule($module)],
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string', 'max:120'],
        ]);

        $categoryId = (int) $validated['category_id'];
        $order = array_values(array_unique(array_map('strval', $validated['order'])));

        $allowedKeys = ModuleFieldCategoryAssignment::query()
            ->where('module_key', $module)
            ->where('category_id', $categoryId)
            ->pluck('field_key')
            ->map(fn($v) => (string) $v)
            ->all();

        foreach ($order as $fieldKey) {
            if (!in_array($fieldKey, $allowedKeys, true)) {
                return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
            }
        }
        if (count($order) !== count($allowedKeys)) {
            return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
        }

        $this->mergeModuleFixedFieldOrderForCategory($module, $categoryId, $order);

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * Full drag order for the "All Fields" tab (global display_order across all fixed assignments).
     */
    public function reorderAllFieldAssignments(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string', 'max:120'],
        ]);
        $order = array_values(array_map('strval', $validated['order']));
        $existing = ModuleFieldCategoryAssignment::query()
            ->where('module_key', $module)
            ->pluck('field_key')
            ->map(fn($v) => (string) $v)
            ->sort()
            ->values()
            ->all();
        $sortedOrder = $order;
        sort($sortedOrder);
        if ($sortedOrder !== $existing || count($order) !== count($existing)) {
            return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
        }

        foreach ($order as $pos => $fieldKey) {
            ModuleFieldCategoryAssignment::query()
                ->where('module_key', $module)
                ->where('field_key', $fieldKey)
                ->update(['display_order' => $pos]);
        }

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * Replace one category's keys in the global order with a new permutation; renumber display_order for all rows.
     *
     * @param  list<string>  $orderedKeysInCategory
     */
    protected function mergeModuleFixedFieldOrderForCategory(string $module, int $categoryId, array $orderedKeysInCategory): void
    {
        $rows = ModuleFieldCategoryAssignment::query()
            ->where('module_key', $module)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $globalKeys = $rows->pluck('field_key')->map(fn($v) => (string) $v)->all();

        $newGlobal = [];
        $i = 0;
        $n = count($globalKeys);
        $blockInserted = false;

        while ($i < $n) {
            $k = $globalKeys[$i];
            $row = $rows->firstWhere('field_key', $k);
            if ((int) $row->category_id === $categoryId) {
                if (!$blockInserted) {
                    foreach ($orderedKeysInCategory as $nk) {
                        $newGlobal[] = (string) $nk;
                    }
                    $blockInserted = true;
                }
                $i++;
                while ($i < $n) {
                    $k2 = $globalKeys[$i];
                    $r2 = $rows->firstWhere('field_key', $k2);
                    if ((int) $r2->category_id === $categoryId) {
                        $i++;
                    } else {
                        break;
                    }
                }
            } else {
                $newGlobal[] = $k;
                $i++;
            }
        }

        foreach ($newGlobal as $pos => $fieldKey) {
            ModuleFieldCategoryAssignment::query()
                ->where('module_key', $module)
                ->where('field_key', $fieldKey)
                ->update(['display_order' => $pos]);
        }
    }

    public function storeField(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $allowedTypes = array_keys(ModuleCustomField::dataTypes());
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:1000',
            'data_type' => ['required', Rule::in($allowedTypes)],
            'is_mandatory' => 'nullable|boolean',
            'is_visible' => 'nullable|boolean',
            'prevent_duplicate_values' => 'nullable|boolean',
            'default_value' => 'nullable|string|max:500',
            'input_format' => 'nullable|string|max:100',
            'category_id' => ['nullable', 'integer', $this->categoryBelongsToModuleRule($module)],
            'config' => 'nullable',
            'config_options' => 'nullable|string',
        ]);

        $meta = BikeCustomField::formMetaFromRequest($request);
        $defaultCategoryId = (int) app(ModuleDefaultCategoryService::class)->ensureForModule($module)->id;
        $table = (new ModuleCustomField())->getTable();

        ModuleCustomField::create(BikeCustomField::payloadForTable($table, [
            'module_key' => $module,
            'company_id' => \App\Support\CompanyContext::id(),
            'category_id' => $validated['category_id'] ?? $defaultCategoryId,
            'label' => $validated['label'],
            'help_text' => $meta['help_text'],
            'data_privacy' => $meta['data_privacy'],
            'prevent_duplicate_values' => $meta['prevent_duplicate_values'],
            'data_type' => $validated['data_type'],
            'is_mandatory' => $meta['is_mandatory'],
            'is_visible' => $meta['is_visible'],
            'default_value' => $meta['default_value'],
            'input_format' => $meta['input_format'],
            'config' => $meta['config'],
            'display_order' => ((int) ModuleCustomField::where('module_key', $module)->max('display_order')) + 1,
        ]));

        return back()->with('success', 'Custom field added.');
    }

    public function updateField(Request $request, string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        $field = ModuleCustomField::where('module_key', $module)->where('id', $id)->firstOrFail();
        $allowedTypes = array_keys(ModuleCustomField::dataTypes());
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:1000',
            'data_type' => ['required', Rule::in($allowedTypes)],
            'is_mandatory' => 'nullable|boolean',
            'is_visible' => 'nullable|boolean',
            'prevent_duplicate_values' => 'nullable|boolean',
            'default_value' => 'nullable|string|max:500',
            'input_format' => 'nullable|string|max:100',
            'category_id' => ['nullable', 'integer', $this->categoryBelongsToModuleRule($module)],
            'config' => 'nullable',
            'config_options' => 'nullable|string',
        ]);

        $meta = BikeCustomField::formMetaFromRequest($request);
        $field->update(BikeCustomField::payloadForTable($field->getTable(), [
            'category_id' => $validated['category_id'] ?? null,
            'label' => $validated['label'],
            'help_text' => $meta['help_text'],
            'data_privacy' => $meta['data_privacy'],
            'prevent_duplicate_values' => $meta['prevent_duplicate_values'],
            'data_type' => $validated['data_type'],
            'is_mandatory' => $meta['is_mandatory'],
            'is_visible' => $meta['is_visible'],
            'default_value' => $meta['default_value'],
            'input_format' => $meta['input_format'],
            'config' => $meta['config'],
        ]));

        return back()->with('success', 'Custom field updated.');
    }

    public function assignCustomFieldCategory(Request $request, string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', $this->categoryBelongsToModuleRule($module)],
        ]);

        $field = ModuleCustomField::where('module_key', $module)->where('id', $id)->firstOrFail();
        if (isset($validated['category_id']) && $validated['category_id'] !== null && $validated['category_id'] !== '') {
            $field->category_id = (int) $validated['category_id'];
            $field->save();
        }

        return back()->with('success', 'Custom field moved.');
    }

    public function destroyField(string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        ModuleCustomField::where('module_key', $module)->where('id', $id)->delete();

        return back()->with('success', 'Custom field deleted.');
    }

    public function reorderFields(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', $this->categoryBelongsToModuleRule($module)],
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:module_custom_fields,id'],
        ]);

        $categoryId = $validated['category_id'] ?? null;
        $order = array_values(array_unique(array_map('intval', $validated['order'])));

        $query = ModuleCustomField::query()
            ->where('module_key', $module)
            ->whereIn('id', $order);
        if ($categoryId === null) {
            $query->whereNull('category_id');
        } else {
            $query->where('category_id', (int) $categoryId);
        }
        $allowedIds = $query->pluck('id')->map(fn($v) => (int) $v)->sort()->values()->all();
        $sortedOrder = $order;
        sort($sortedOrder);
        if ($sortedOrder !== $allowedIds || count($order) !== count($allowedIds)) {
            return response()->json(['success' => false, 'message' => 'Invalid order.'], 422);
        }

        $this->mergeModuleCustomFieldOrderForCategory($module, $categoryId, $order);

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * Full drag order for custom fields on the "All Fields" tab.
     */
    public function reorderAllCustomFields(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:module_custom_fields,id'],
        ]);
        $order = array_values(array_map('intval', $validated['order']));
        $existing = ModuleCustomField::query()
            ->where('module_key', $module)
            ->pluck('id')
            ->map(fn($v) => (int) $v)
            ->sort()
            ->values()
            ->all();
        $sortedOrder = $order;
        sort($sortedOrder);
        if ($sortedOrder !== $existing || count($order) !== count($existing)) {
            return response()->json(['success' => false, 'message' => 'Invalid order.'], 422);
        }

        foreach ($order as $pos => $id) {
            ModuleCustomField::query()
                ->where('module_key', $module)
                ->where('id', $id)
                ->update(['display_order' => $pos]);
        }

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * @param  list<int>  $orderedIdsInCategory
     */
    protected function mergeModuleCustomFieldOrderForCategory(string $module, ?int $categoryId, array $orderedIdsInCategory): void
    {
        $rows = ModuleCustomField::query()
            ->where('module_key', $module)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $inCategory = function ($row) use ($categoryId) {
            if ($categoryId === null) {
                return $row->category_id === null;
            }

            return (int) $row->category_id === (int) $categoryId;
        };

        $globalIds = $rows->pluck('id')->map(fn($v) => (int) $v)->all();
        $newGlobal = [];
        $i = 0;
        $n = count($globalIds);
        $blockInserted = false;

        while ($i < $n) {
            $id = $globalIds[$i];
            $row = $rows->firstWhere('id', $id);
            if ($inCategory($row)) {
                if (!$blockInserted) {
                    foreach ($orderedIdsInCategory as $nid) {
                        $newGlobal[] = (int) $nid;
                    }
                    $blockInserted = true;
                }
                $i++;
                while ($i < $n) {
                    $id2 = $globalIds[$i];
                    $r2 = $rows->firstWhere('id', $id2);
                    if ($inCategory($r2)) {
                        $i++;
                    } else {
                        break;
                    }
                }
            } else {
                $newGlobal[] = $id;
                $i++;
            }
        }

        foreach ($newGlobal as $pos => $fid) {
            ModuleCustomField::query()
                ->where('module_key', $module)
                ->where('id', $fid)
                ->update(['display_order' => $pos]);
        }
    }

    public function storeDocumentType(Request $request, string $company_slug, string $module)
    {
        $module = $this->normalizeModuleKey($module);
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:80', CompanyScope::unique('module_document_types', 'key')->where(fn($q) => $q->where('module_key', $module))],
            'label' => 'nullable|string|max:255',
            'type' => ['required', Rule::in(['single', 'dual'])],
            'front_label' => 'nullable|string|max:255',
            'back_label' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $documentType = ModuleDocumentType::create([
            'module_key' => $module,
            'company_id' => \App\Support\CompanyContext::id(),
            'key' => trim((string) $validated['key']),
            'label' => $validated['label'] ?? null,
            'type' => $validated['type'],
            'front_label' => $validated['front_label'] ?? null,
            'back_label' => $validated['back_label'] ?? null,
            'display_order' => ((int) ModuleDocumentType::where('module_key', $module)->max('display_order')) + 1,
            'is_active' => filter_var((string) ($validated['is_active'] ?? true), FILTER_VALIDATE_BOOLEAN),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Document type added.',
                'id' => $documentType->id,
            ]);
        }

        return back()->with('success', 'Document type added.');
    }

    public function updateDocumentType(Request $request, string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        $document = ModuleDocumentType::where('module_key', $module)->where('id', $id)->firstOrFail();
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:80', CompanyScope::unique('module_document_types', 'key', $id)->where(fn($q) => $q->where('module_key', $module))],
            'label' => 'nullable|string|max:255',
            'type' => ['required', Rule::in(['single', 'dual'])],
            'front_label' => 'nullable|string|max:255',
            'back_label' => 'nullable|string|max:255',
        ]);

        $document->update([
            'key' => trim((string) $validated['key']),
            'label' => $validated['label'] ?? null,
            'type' => $validated['type'],
            'front_label' => $validated['front_label'] ?? null,
            'back_label' => $validated['back_label'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Document type updated.');
    }

    public function destroyDocumentType(string $company_slug, string $module, int $id)
    {
        $module = $this->normalizeModuleKey($module);
        ModuleDocumentType::where('module_key', $module)->where('id', $id)->delete();

        return back()->with('success', 'Document type deleted.');
    }
}
