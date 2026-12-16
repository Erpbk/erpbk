<?php

namespace App\Http\Controllers;

use App\Services\Bike\BikeDefaultCategoryService;
use App\Models\BikeCategory;
use App\Models\BikeCustomField;
use App\Models\BikeDocumentType;
use App\Models\BikeAssignFieldAssignment;
use App\Models\BikeFieldCategoryAssignment;
use App\Models\BikeTopCategory;
use App\Models\BikeTopOption;
use App\Models\Bikes;
use App\Http\Controllers\Concerns\SavesModuleDisplayLabel;
use App\Http\Controllers\Concerns\SavesModuleMenuIcons;
use App\Models\Settings;
use App\Models\UserTableSettings;
use App\Models\VehicleModels;
use App\Support\BikeVehicleTypes;
use App\Support\CompanyContext;
use App\Support\CompanyScope;
use App\Support\ModuleFieldSource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BikeSettingsController extends Controller
{
    use SavesModuleDisplayLabel;
    use SavesModuleMenuIcons;

    /**
     * Fixed bike fields hidden from Bike Settings and Bike form.
     */
    protected array $hiddenFixedFieldKeys = [
        'company_id',
        'current_km',
        'maintanence_km',
        'maintenance_km',
        'previous_km',
        'customer_id',
        'rider_id',
        'bike_owner',
        'custom_field_values',
        'warehouse',
        'rental_company_id',
        'leased_return_company_id',
        'leased_return_by',
        'leased_return_date',
        'bike_top_option_id',
        // System-managed cascading selects (configured via Vehicle Models tab).
        'vehicle_type',
        'model_type',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function bikeSettingsIndexRedirect(?int $activeCategoryId = null, ?string $settingsTab = null)
    {
        $companySlug = request()->route('company_slug') ?? session('company_slug');
        $url = route('settings-panel.module-settings.index', [
            'company_slug' => $companySlug,
            'module' => 'bike_list',
        ]);

        $params = [];
        if ($activeCategoryId !== null) {
            $params['active_category_id'] = (int) $activeCategoryId;
        }
        if ($settingsTab !== null && $settingsTab !== '') {
            $params['tab'] = $settingsTab;
        }
        if ($params !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
        }

        return redirect()->to($url);
    }

    protected function bikeCategoryCompanyScoped(): bool
    {
        return Schema::hasColumn('bike_categories', 'company_id');
    }

    protected function bikeCategoryCompanyId(): ?int
    {
        $id = CompanyContext::id();

        return $id !== null && $id > 0 ? (int) $id : null;
    }

    protected function bikeCategoryQuery()
    {
        return BikeCategory::query();
    }

    protected function syncAssignmentCompanyId(BikeFieldCategoryAssignment $assignment): void
    {
        if (!Schema::hasColumn($assignment->getTable(), 'company_id')) {
            return;
        }

        $companyId = CompanyContext::id() ?? $this->bikeCategoryCompanyId();
        if ($companyId !== null) {
            $assignment->company_id = $companyId;
        }
    }

    protected function currentCompanyId(): ?int
    {
        return CompanyContext::id() ?? $this->bikeCategoryCompanyId();
    }

    protected function ensureDefaultBikeCategorySetup(): BikeCategory
    {
        $service = app(BikeDefaultCategoryService::class);
        $defaultCategory = $service->ensure();
        $service->syncFixedFieldAssignments($service->discoverAssignableFieldKeys());
        $service->assignUnassignedCustomFields();

        return $defaultCategory;
    }

    /**
     * @deprecated Use ensureDefaultBikeCategorySetup() / BikeDefaultCategoryService::bootstrap()
     */
    protected function syncBikeSchemaAssignmentsFromDb(): void
    {
        $this->ensureDefaultBikeCategorySetup();
    }

    public function index()
    {
        $defaultCategory = $this->ensureDefaultBikeCategorySetup();
        BikeCustomField::syncBikeAssignFieldAssignments();

        $categories = $this->bikeCategoryQuery()
            ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [BikeDefaultCategoryService::DEFAULT_SLUG])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $fixedAssignments = BikeFieldCategoryAssignment::with('category')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->reject(function ($assignment) {
                return in_array((string) $assignment->field_key, $this->hiddenFixedFieldKeys, true);
            })
            ->values();

        $fixedAssignmentsByCategory = $fixedAssignments->groupBy('category_id');

        $assignOnlyCustomFieldIds = BikeCustomField::assignOnlyCustomFieldIds();

        $customFields = BikeCustomField::with('category')
            ->when($assignOnlyCustomFieldIds !== [], fn($q) => $q->whereNotIn('id', $assignOnlyCustomFieldIds))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $customFieldsByCategory = $customFields->groupBy('category_id');

        $unassignedCustomFields = BikeCustomField::whereNull('category_id')
            ->when($assignOnlyCustomFieldIds !== [], fn($q) => $q->whereNotIn('id', $assignOnlyCustomFieldIds))
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $dataTypes = BikeCustomField::dataTypes();
        $moduleLabel = Settings::getMenuLabel('bike_settings');
        $documentTypes = BikeDocumentType::orderedForAdmin()->get();

        $bikeTopCategories = collect();
        $bikeTopSelectableColumns = [];
        $bikeTopUserVisibleOptionIds = null;
        $bikeTopAllOptionIds = [];
        if (Schema::hasTable('bike_top_categories')) {
            $bikeTopCategories = BikeTopCategory::with(['options' => fn ($q) => $q->withoutGlobalScope('company')])
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();
            $bikeTopSelectableColumns = $this->bikeTopSelectableColumns();
            if (Schema::hasTable('bike_top_options')) {
                $bikeTopAllOptionIds = BikeTopOption::query()
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->values()
                    ->all();
            }
            $userBikeTable = UserTableSettings::getSettings(auth()->id(), 'bikes_table');
            if ($userBikeTable && is_array($userBikeTable->additional_settings)) {
                $bikeTopUserVisibleOptionIds = $userBikeTable->additional_settings['bike_top_visible_option_ids'] ?? null;
            }
        }

        $assignFieldAssignments = collect();
        if (Schema::hasTable('bike_assign_field_assignments')) {
            $assignFieldAssignments = BikeAssignFieldAssignment::with('customField')
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();
        }

        $vehicleModels = collect();
        $bikeVehicleTypes = BikeVehicleTypes::types();
        if (Schema::hasTable('vehicle_models')) {
            $vehicleModels = BikeVehicleTypes::modelsQuery(null, false)
                ->orderByRaw('CASE WHEN company_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('vehicle_type')
                ->orderBy('name')
                ->get();
        }

        return view('settings.bike_settings.index', compact(
            'categories',
            'fixedAssignments',
            'fixedAssignmentsByCategory',
            'customFields',
            'customFieldsByCategory',
            'unassignedCustomFields',
            'dataTypes',
            'moduleLabel',
            'documentTypes',
            'bikeTopCategories',
            'bikeTopSelectableColumns',
            'bikeTopUserVisibleOptionIds',
            'bikeTopAllOptionIds',
            'assignFieldAssignments',
            'defaultCategory',
            'vehicleModels',
            'bikeVehicleTypes',
        ) + [
            'moduleKey' => 'bike_list',
            'moduleSchemaFieldKeys' => ModuleFieldSource::schemaFieldKeysForModule('bike_list'),
        ]);
    }

    public function storeModuleLabel(Request $request)
    {
        $this->saveModuleDisplayLabel($request, 'bike_list');

        return $this->bikeSettingsIndexRedirect()->with('success', 'Module name updated.');
    }

    public function storeModuleIcon(Request $request)
    {
        $this->saveModuleMenuIcons($request, 'bike_list');

        return $this->bikeSettingsIndexRedirect(null, null)->with('success', 'Menu icons updated.');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
        ]);

        $validated['display_order'] = (int) $this->bikeCategoryQuery()->max('display_order') + 1;
        $validated['is_system'] = false;
        $validated['slug'] = null;

        if ($this->bikeCategoryCompanyScoped()) {
            $validated['company_id'] = $this->bikeCategoryCompanyId();
        }

        BikeCategory::create($validated);

        return $this->bikeSettingsIndexRedirect()->with('success', 'Category added.');
    }

    public function updateCategory(Request $request, string $company_slug, int $id)
    {
        $category = $this->bikeCategoryQuery()->where('id', $id)->firstOrFail();
        if ((bool) $category->is_system && ! app(BikeDefaultCategoryService::class)->isDefaultCategory($category)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'System categories cannot be edited.'], 422);
            }
            return redirect()->back()->with('error', 'System categories cannot be edited.');
        }

        $validated = $request->validate([
            'label' => 'required|string|max:255',
        ]);

        $category->label = $validated['label'];
        $category->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Category updated.',
                'category' => [
                    'id' => (int) $category->id,
                    'label' => (string) $category->label,
                ],
            ]);
        }

        return $this->bikeSettingsIndexRedirect()->with('success', 'Category updated.');
    }

    public function destroyCategory(Request $request, string $company_slug, int $id)
    {
        $category = $this->bikeCategoryQuery()->where('id', $id)->firstOrFail();

        if (app(BikeDefaultCategoryService::class)->isDefaultCategory($category)) {
            $message = __('The default category cannot be deleted.');
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        if ((bool) $category->is_system) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'System categories cannot be deleted.'], 422);
            }
            return redirect()->back()->with('error', 'System categories cannot be deleted.');
        }

        if (BikeFieldCategoryAssignment::where('category_id', $category->id)->exists()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Category has fixed field assignments. Remove/reassign them first.'], 422);
            }
            return redirect()->back()->with('error', 'Category has fixed field assignments. Remove/reassign them first.');
        }

        if (BikeCustomField::where('category_id', $category->id)->exists()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Category has custom fields. Remove/reassign them first.'], 422);
            }
            return redirect()->back()->with('error', 'Category has custom fields. Remove/reassign them first.');
        }

        $category->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Category deleted.',
                'category_id' => $id,
            ]);
        }

        return $this->bikeSettingsIndexRedirect()->with('success', 'Category deleted.');
    }

    public function updateFieldAssignment(Request $request)
    {
        $validated = $request->validate([
            'field_key' => ['required', 'string', 'max:80', 'exists:bike_field_category_assignments,field_key'],
            'category_id' => ['nullable', 'integer', 'exists:bike_categories,id'],
            'display_label' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['nullable', 'boolean'],
            'is_required' => ['nullable', 'boolean'],
            'input_type' => ['nullable', 'string', 'max:50'],
            'input_config_options' => ['nullable', 'string'],
            'config' => ['nullable'],
            'help_text' => ['nullable', 'string', 'max:1000'],
            'default_value' => ['nullable', 'string', 'max:500'],
            'input_format' => ['nullable', 'string', 'max:100'],
            'prevent_duplicate_values' => ['nullable', 'boolean'],
        ]);

        $assignment = BikeFieldCategoryAssignment::where('field_key', $validated['field_key'])->firstOrFail();
        $this->syncAssignmentCompanyId($assignment);
        if (in_array((string) $assignment->field_key, $this->hiddenFixedFieldKeys, true)) {
            if (!$request->wantsJson() && !$request->ajax()) {
                return $this->bikeSettingsIndexRedirect()->with('error', 'This field is hidden and cannot be edited.');
            }
            return response()->json([
                'success' => false,
                'message' => 'This field is hidden and cannot be edited.',
            ], 422);
        }

        // Keep current category when empty is submitted; otherwise move to selected category.
        // field_key is globally unique — one fixed field can belong to only one category.
        if (isset($validated['category_id']) && $validated['category_id'] !== null && $validated['category_id'] !== '') {
            $newCategoryId = (int) $validated['category_id'];
            $duplicate = BikeFieldCategoryAssignment::query()
                ->where('field_key', $assignment->field_key)
                ->where('id', '!=', $assignment->id)
                ->exists();
            if ($duplicate) {
                $message = 'This field is already assigned to another category.';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $message], 422);
                }

                return $this->bikeSettingsIndexRedirect()->with('error', $message);
            }
            $assignment->category_id = $newCategoryId;
        }

        $displayLabel = $validated['display_label'] !== null ? trim((string) $validated['display_label']) : null;
        $assignment->display_label = ($displayLabel === '' ? null : $displayLabel);

        $assignment->is_visible = filter_var((string) ($validated['is_visible'] ?? false), FILTER_VALIDATE_BOOLEAN);
        $assignment->is_required = filter_var((string) ($validated['is_required'] ?? false), FILTER_VALIDATE_BOOLEAN);

        $inputType = $validated['input_type'] !== null ? trim((string) $validated['input_type']) : null;
        $assignment->input_type = ($inputType === '' ? null : $inputType);

        if ($request->exists('help_text') || $request->exists('config')) {
            $assignment->input_config = BikeCustomField::assignmentInputConfigFromRequest($request, $assignment->input_type);
        } elseif (! empty($validated['input_config_options'])) {
            $existing = is_array($assignment->input_config) ? $assignment->input_config : [];
            $existing['options'] = $validated['input_config_options'];
            $assignment->input_config = $existing;
        }

        $assignment->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Field assignment updated.',
                'field_key' => $assignment->field_key,
                'is_visible' => (bool) $assignment->is_visible,
                'is_required' => (bool) $assignment->is_required,
            ]);
        }

        return $this->bikeSettingsIndexRedirect((int) $assignment->category_id)->with('success', 'Field assignment updated.');
    }

    public function reorderFieldAssignments(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:bike_categories,id'],
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string', 'max:80'],
        ]);

        $categoryId = (int) $validated['category_id'];
        $order = array_values(array_unique(array_map('strval', $validated['order'])));

        $allowedKeys = BikeFieldCategoryAssignment::query()
            ->where('category_id', $categoryId)
            ->pluck('field_key')
            ->map(fn($v) => (string) $v)
            ->reject(fn($fieldKey) => in_array((string) $fieldKey, $this->hiddenFixedFieldKeys, true))
            ->values()
            ->all();

        foreach ($order as $fieldKey) {
            if (!in_array($fieldKey, $allowedKeys, true)) {
                return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
            }
        }
        if (count($order) !== count($allowedKeys)) {
            return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
        }

        $this->mergeBikeFixedFieldOrderForCategory($categoryId, $order);

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    public function reorderAllFieldAssignments(Request $request)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string', 'max:80'],
        ]);
        $order = array_values(array_map('strval', $validated['order']));

        $visibleExisting = BikeFieldCategoryAssignment::query()
            ->pluck('field_key')
            ->map(fn($v) => (string) $v)
            ->reject(fn($fieldKey) => in_array($fieldKey, $this->hiddenFixedFieldKeys, true))
            ->sort()
            ->values()
            ->all();

        $sortedOrder = $order;
        sort($sortedOrder);
        if ($sortedOrder !== $visibleExisting || count($order) !== count($visibleExisting)) {
            return response()->json(['success' => false, 'message' => 'Invalid field order.'], 422);
        }

        $hiddenKeysOrdered = BikeFieldCategoryAssignment::query()
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->pluck('field_key')
            ->map(fn($v) => (string) $v)
            ->filter(fn($fieldKey) => in_array($fieldKey, $this->hiddenFixedFieldKeys, true))
            ->values()
            ->all();

        foreach (array_merge($order, $hiddenKeysOrdered) as $pos => $fieldKey) {
            BikeFieldCategoryAssignment::query()
                ->where('field_key', $fieldKey)
                ->update(['display_order' => $pos]);
        }

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * @param  list<string>  $orderedKeysInCategory
     */
    protected function mergeBikeFixedFieldOrderForCategory(int $categoryId, array $orderedKeysInCategory): void
    {
        $rows = BikeFieldCategoryAssignment::query()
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
            BikeFieldCategoryAssignment::query()
                ->where('field_key', $fieldKey)
                ->update(['display_order' => $pos]);
        }
    }

    public function reorderFields(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:bike_categories,id'],
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:bike_custom_fields,id'],
        ]);

        $categoryId = $validated['category_id'] ?? null;
        $order = array_values(array_unique(array_map('intval', $validated['order'])));

        $query = BikeCustomField::query()->whereIn('id', $order);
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

        $this->mergeBikeCustomFieldOrderForCategory($categoryId, $order);

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    public function reorderAllCustomFields(Request $request)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:bike_custom_fields,id'],
        ]);
        $order = array_values(array_map('intval', $validated['order']));
        $assignOnlyIds = BikeCustomField::assignOnlyCustomFieldIds();

        $visibleExisting = BikeCustomField::query()
            ->when($assignOnlyIds !== [], fn($q) => $q->whereNotIn('id', $assignOnlyIds))
            ->pluck('id')
            ->map(fn($v) => (int) $v)
            ->sort()
            ->values()
            ->all();

        $sortedOrder = $order;
        sort($sortedOrder);
        if ($sortedOrder !== $visibleExisting || count($order) !== count($visibleExisting)) {
            return response()->json(['success' => false, 'message' => 'Invalid order.'], 422);
        }

        $assignOnlyOrdered = $assignOnlyIds === []
            ? []
            : BikeCustomField::query()
                ->whereIn('id', $assignOnlyIds)
                ->orderBy('display_order')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn($v) => (int) $v)
                ->values()
                ->all();

        foreach (array_merge($order, $assignOnlyOrdered) as $pos => $id) {
            BikeCustomField::query()->where('id', $id)->update(['display_order' => $pos]);
        }

        return response()->json(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * @param  list<int>  $orderedIdsInCategory
     */
    protected function mergeBikeCustomFieldOrderForCategory(?int $categoryId, array $orderedIdsInCategory): void
    {
        $rows = BikeCustomField::query()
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
            BikeCustomField::query()->where('id', $fid)->update(['display_order' => $pos]);
        }
    }

    public function storeField(Request $request)
    {
        $allowedTypes = array_keys(BikeCustomField::dataTypes());

        if ($request->input('category_id') === '') {
            $request->merge(['category_id' => null]);
        }

        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:1000',
            'data_type' => ['required', 'string', Rule::in($allowedTypes)],
            'is_mandatory' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'prevent_duplicate_values' => ['nullable', 'boolean'],
            'default_value' => ['nullable', 'string', 'max:500'],
            'input_format' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:bike_categories,id'],
            'config' => ['nullable'],
            'config_options' => ['nullable', 'string'],
        ]);

        $meta = BikeCustomField::formMetaFromRequest($request);
        $categoryId = $validated['category_id'] ?? (int) app(BikeDefaultCategoryService::class)->ensure()->id;
        $displayOrder = ((int) BikeCustomField::where('category_id', $categoryId)->max('display_order')) + 1;
        $table = (new BikeCustomField())->getTable();

        $payload = BikeCustomField::payloadForTable($table, [
            'label' => $validated['label'],
            'help_text' => $meta['help_text'],
            'data_privacy' => $meta['data_privacy'],
            'prevent_duplicate_values' => $meta['prevent_duplicate_values'],
            'default_value' => $meta['default_value'],
            'input_format' => $meta['input_format'],
            'data_type' => $validated['data_type'],
            'is_mandatory' => $meta['is_mandatory'],
            'is_visible' => $meta['is_visible'],
            'config' => $meta['config'],
            'category_id' => $categoryId,
            'display_order' => $displayOrder,
        ]);
        $companyId = $this->currentCompanyId();
        if ($companyId !== null && Schema::hasColumn($table, 'company_id')) {
            $payload['company_id'] = $companyId;
        }

        BikeCustomField::create($payload);

        return $this->bikeSettingsIndexRedirect($categoryId !== null ? (int) $categoryId : 0)
            ->with('success', 'Custom field added.');
    }

    public function updateField(Request $request, string $company_slug, int $id)
    {
        $field = BikeCustomField::where('id', $id)->firstOrFail();

        $allowedTypes = array_keys(BikeCustomField::dataTypes());

        if ($request->input('category_id') === '') {
            $request->merge(['category_id' => null]);
        }

        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:1000',
            'data_type' => ['required', 'string', Rule::in($allowedTypes)],
            'is_mandatory' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'prevent_duplicate_values' => ['nullable', 'boolean'],
            'default_value' => ['nullable', 'string', 'max:500'],
            'input_format' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:bike_categories,id'],
            'config' => ['nullable'],
            'config_options' => ['nullable', 'string'],
        ]);

        $meta = BikeCustomField::formMetaFromRequest($request);
        $table = $field->getTable();
        $payload = BikeCustomField::payloadForTable($table, [
            'label' => $validated['label'],
            'help_text' => $meta['help_text'],
            'data_privacy' => $meta['data_privacy'],
            'prevent_duplicate_values' => $meta['prevent_duplicate_values'],
            'default_value' => $meta['default_value'],
            'input_format' => $meta['input_format'],
            'data_type' => $validated['data_type'],
            'is_mandatory' => $meta['is_mandatory'],
            'is_visible' => $meta['is_visible'],
            'config' => $meta['config'],
            'category_id' => $validated['category_id'] ?? null,
        ]);

        $companyId = $this->currentCompanyId();
        if ($companyId !== null && Schema::hasColumn($table, 'company_id')) {
            $payload['company_id'] = $companyId;
        }

        $field->fill($payload);
        $field->save();

        return $this->bikeSettingsIndexRedirect($field->category_id !== null ? (int) $field->category_id : 0)
            ->with('success', 'Custom field updated.');
    }

    public function updateCustomFieldFlags(Request $request, string $company_slug, int $id)
    {
        $validated = $request->validate([
            'is_mandatory' => 'required|boolean',
            'is_visible' => 'required|boolean',
        ]);

        $field = BikeCustomField::where('id', $id)->firstOrFail();
        $field->is_mandatory = filter_var($validated['is_mandatory'], FILTER_VALIDATE_BOOLEAN);
        $field->is_visible = filter_var($validated['is_visible'], FILTER_VALIDATE_BOOLEAN);
        $field->save();

        return response()->json([
            'success' => true,
            'message' => 'Custom field settings updated.',
            'id' => (int) $field->id,
            'is_mandatory' => (bool) $field->is_mandatory,
            'is_visible' => (bool) $field->is_visible,
        ]);
    }

    public function destroyField(string $company_slug, int $id)
    {
        $field = BikeCustomField::where('id', $id)->firstOrFail();
        $activeCategoryId = $field->category_id !== null ? (int) $field->category_id : 0;
        $field->delete();

        return $this->bikeSettingsIndexRedirect($activeCategoryId)->with('success', 'Custom field deleted.');
    }

    /**
     * Assign a bike custom field to a category (button-only in UI).
     * Keep current category when empty is submitted; otherwise move to selected category.
     */
    public function assignCustomFieldCategory(Request $request, string $company_slug, int $id)
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:bike_categories,id'],
        ]);

        $field = BikeCustomField::where('id', $id)->firstOrFail();
        if (isset($validated['category_id']) && $validated['category_id'] !== null && $validated['category_id'] !== '') {
            $field->category_id = (int) $validated['category_id'];
            $companyId = $this->currentCompanyId();
            if ($companyId !== null && Schema::hasColumn($field->getTable(), 'company_id')) {
                $field->company_id = $companyId;
            }
            $field->save();
        }

        $activeCategoryId = $field->category_id !== null ? (int) $field->category_id : 0;
        return $this->bikeSettingsIndexRedirect($activeCategoryId)->with('success', 'Custom field moved.');
    }

    public function storeDocumentType(Request $request)
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:80', CompanyScope::unique('bike_document_types', 'key')],
            'label' => 'nullable|string|max:255',
            'type' => ['required', 'string', Rule::in(['single', 'dual'])],
            'front_label' => 'nullable|string|max:255',
            'back_label' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $validated['display_order'] = $validated['display_order'] ?? ((int) BikeDocumentType::max('display_order')) + 1;

        BikeDocumentType::create([
            'company_id' => $this->currentCompanyId(),
            'key' => trim((string) $validated['key']),
            'label' => $validated['label'] ?? null,
            'type' => $validated['type'],
            'front_label' => $validated['front_label'] ?? null,
            'back_label' => $validated['back_label'] ?? null,
            'display_order' => (int) $validated['display_order'],
            'is_active' => true,
        ]);

        return $this->bikeSettingsIndexRedirect()->with('success', 'Document type added.');
    }

    public function updateDocumentType(Request $request, string $company_slug, int $id)
    {
        $field = BikeDocumentType::where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:80', CompanyScope::unique('bike_document_types', 'key', $id)],
            'label' => 'nullable|string|max:255',
            'type' => ['required', 'string', Rule::in(['single', 'dual'])],
            'front_label' => 'nullable|string|max:255',
            'back_label' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $field->key = trim((string) $validated['key']);
        $field->label = $validated['label'] ?? null;
        $field->type = $validated['type'];
        $field->front_label = $validated['front_label'] ?? null;
        $field->back_label = $validated['back_label'] ?? null;
        $field->display_order = $validated['display_order'] ?? $field->display_order;
        $field->is_active = true;
        $field->save();

        return $this->bikeSettingsIndexRedirect()->with('success', 'Document type updated.');
    }

    public function destroyDocumentType(string $company_slug, int $id)
    {
        $field = BikeDocumentType::where('id', $id)->firstOrFail();
        $field->delete();

        return $this->bikeSettingsIndexRedirect()->with('success', 'Document type deleted.');
    }

    /**
     * Columns on `bikes` that can back a Vehicle Top category (distinct values become pick options).
     *
     * @return array<string, string>
     */
    protected function bikeTopSelectableColumns(): array
    {
        if (!Schema::hasTable('bikes')) {
            return [];
        }

        $systemColumns = [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'custom_field_values',
            'created_by',
            'updated_by',
            'deleted_by',
            'bike_top_option_id',
        ];

        $bikeColumns = Schema::getColumnListing('bikes');
        $options = [];
        foreach ($bikeColumns as $fieldKey) {
            if (in_array($fieldKey, $systemColumns, true)) {
                continue;
            }
            if (in_array($fieldKey, $this->hiddenFixedFieldKeys, true)) {
                continue;
            }
            $options[$fieldKey] = BikeCustomField::humanizeFieldKey($fieldKey);
        }

        asort($options);

        return $options;
    }

    public function bikeTopAccordionBody()
    {
        $bikeTopCategories = BikeTopCategory::with(['options' => fn ($q) => $q->withoutGlobalScope('company')])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        return view('settings.partials.top_bar.accordion', [
            'topBarCategories' => $bikeTopCategories,
            'topBarEmptyMessage' => 'No Vehicle Top categories yet. Add your first category to begin.',
        ]);
    }

    public function storeBikeTopCategory(Request $request)
    {
        $allowedColumns = array_keys($this->bikeTopSelectableColumns());
        $validated = $request->validate([
            'bike_column' => ['required', 'string', Rule::in($allowedColumns)],
        ]);

        $bikeColumn = $validated['bike_column'];
        $existsQuery = BikeTopCategory::where('bike_column', $bikeColumn);
        if ($existsQuery->exists()) {
            return response()->json(['success' => false, 'message' => 'This vehicle column is already configured as a category.'], 422);
        }

        $category = BikeTopCategory::create([
            'company_id' => $this->currentCompanyId(),
            'name' => BikeCustomField::humanizeFieldKey($bikeColumn),
            'bike_column' => $bikeColumn,
            'display_order' => ((int) BikeTopCategory::max('display_order')) + 1,
            'is_active' => true,
            'show_in_top_bar' => true,
            'show_in_view_cards' => false,
        ]);

        $seeded = app(\App\Services\Module\ModuleTopBarSettingsService::class)
            ->seedOptionsFromFieldSettings('bike_list', $category);

        return response()->json([
            'success' => true,
            'message' => $seeded > 0
                ? 'Vehicle Top category added with ' . $seeded . ' option(s) from field settings.'
                : 'Vehicle Top category added.',
        ]);
    }

    public function updateBikeTopCategoryVisibility(Request $request, string $company_slug, int $id)
    {
        $category = BikeTopCategory::findOrFail($id);
        $validated = $request->validate([
            'show_in_top_bar' => 'nullable|boolean',
            'show_in_view_cards' => 'nullable|boolean',
        ]);

        $category->show_in_top_bar = array_key_exists('show_in_top_bar', $validated)
            ? (bool) $validated['show_in_top_bar']
            : $request->boolean('show_in_top_bar');
        $category->show_in_view_cards = array_key_exists('show_in_view_cards', $validated)
            ? (bool) $validated['show_in_view_cards']
            : $request->boolean('show_in_view_cards');
        $category->save();

        return response()->json([
            'success' => true,
            'message' => 'Display options updated.',
            'show_in_top_bar' => (bool) $category->show_in_top_bar,
            'show_in_view_cards' => (bool) $category->show_in_view_cards,
        ]);
    }

    public function updateBikeTopCategory(Request $request, string $company_slug, int $id)
    {
        $category = BikeTopCategory::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category->name = trim($validated['name']);
        $category->save();

        return response()->json(['success' => true, 'message' => 'Vehicle Top category updated.']);
    }

    public function destroyBikeTopCategory(string $company_slug, int $id)
    {
        BikeTopCategory::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Vehicle Top category deleted.']);
    }

    public function storeBikeTopOption(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:bike_top_categories,id',
            'name' => 'nullable|string|max:255',
            'selected_values' => 'nullable|array',
            'selected_values.*' => 'nullable|string|max:255',
        ]);

        $categoryId = (int) $validated['category_id'];
        $items = collect($validated['selected_values'] ?? [])
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '')
            ->unique()
            ->values();

        if ($items->isEmpty()) {
            $single = trim((string) ($validated['name'] ?? ''));
            if ($single !== '') {
                $items = collect([$single]);
            }
        }

        if ($items->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Please select at least one value.'], 422);
        }

        $nextOrder = ((int) BikeTopOption::where('category_id', $categoryId)->max('display_order')) + 1;
        $createdCount = 0;
        foreach ($items as $item) {
            $exists = BikeTopOption::where('category_id', $categoryId)->where('name', $item)->exists();
            if ($exists) {
                continue;
            }
            BikeTopOption::create([
                'category_id' => $categoryId,
                'name' => $item,
                'display_order' => $nextOrder++,
                'is_active' => true,
            ]);
            $createdCount++;
        }

        if ($createdCount === 0) {
            return response()->json(['success' => false, 'message' => 'Selected values already exist as options.'], 422);
        }

        return response()->json(['success' => true, 'message' => 'Vehicle Top option added.']);
    }

    public function bikeTopCategoryFieldValues(string $company_slug, int $id)
    {
        $category = BikeTopCategory::findOrFail($id);
        $column = (string) ($category->bike_column ?? '');
        if ($column === '' || !Schema::hasColumn('bikes', $column)) {
            return response()->json(['success' => false, 'message' => 'Category source column is invalid.', 'values' => []], 422);
        }

        $formChoices = BikeCustomField::fixedFieldSelectChoices($column);

        $configuredValues = collect();
        $assignment = BikeFieldCategoryAssignment::where('field_key', $column)->first();
        if ($formChoices === [] && $assignment && is_array($assignment->input_config) && array_key_exists('options', $assignment->input_config)) {
            $rawOptions = $assignment->input_config['options'];
            if (is_array($rawOptions)) {
                $configuredValues = collect($rawOptions);
            } else {
                $configuredValues = collect(preg_split("/\r\n|\n|\r/", (string) $rawOptions));
            }
            $configuredValues = $configuredValues
                ->map(fn($v) => trim((string) $v))
                ->filter(fn($v) => $v !== '')
                ->unique()
                ->values();
        }

        $tableValues = Bikes::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '')
            ->unique()
            ->values();

        if ($formChoices !== []) {
            $choices = collect($formChoices);
            $valueSet = $choices->pluck('value')->map(fn($v) => (string) $v)->all();
            $valueSet = array_flip($valueSet);
            foreach ($tableValues as $v) {
                $sv = trim((string) $v);
                if ($sv === '' || isset($valueSet[$sv])) {
                    continue;
                }
                $choices->push(['value' => $sv, 'label' => $sv]);
                $valueSet[$sv] = true;
            }
            $values = $choices->pluck('value')->values()->all();

            return response()->json([
                'success' => true,
                'column' => $column,
                'values' => $values,
                'choices' => $choices->values()->all(),
            ]);
        }

        $values = $configuredValues
            ->concat($tableValues)
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '')
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'column' => $column,
            'values' => $values->all(),
            'choices' => null,
        ]);
    }

    public function updateBikeTopOption(Request $request, string $company_slug, int $id)
    {
        $option = BikeTopOption::findOrFail($id);
        $oldName = trim((string) $option->name);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $newName = trim($validated['name']);
        $option->name = $newName;
        $option->save();

        $category = $option->category;
        $column = $category ? trim((string) ($category->bike_column ?? '')) : '';
        if (
            $oldName !== '' && $newName !== '' && strcasecmp($oldName, $newName) !== 0
            && $column !== '' && Schema::hasColumn('bikes', $column)
        ) {
            Bikes::where($column, $oldName)->update([$column => $newName]);
        }

        return response()->json(['success' => true, 'message' => 'Vehicle Top option updated.']);
    }

    public function destroyBikeTopOption(string $company_slug, int $id)
    {
        $option = BikeTopOption::findOrFail($id);
        $oldName = trim((string) $option->name);
        $category = $option->category;
        $column = $category ? trim((string) ($category->bike_column ?? '')) : '';

        Bikes::where('bike_top_option_id', $option->id)->update(['bike_top_option_id' => null]);

        $option->delete();

        if ($oldName !== '' && $column !== '' && Schema::hasColumn('bikes', $column)) {
            Bikes::where($column, $oldName)->update([$column => null]);
        }

        return response()->json(['success' => true, 'message' => 'Vehicle Top option deleted.']);
    }

    public function saveBikeTopUserPreferences(Request $request)
    {
        if (!Schema::hasTable('bike_top_options')) {
            return response()->json(['success' => false, 'message' => 'Vehicle Top is not available.'], 422);
        }

        $validated = $request->validate([
            'visible_option_ids' => 'nullable|array',
            'visible_option_ids.*' => 'integer|exists:bike_top_options,id',
        ]);

        $ids = collect($validated['visible_option_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $existing = UserTableSettings::getSettings(auth()->id(), 'bikes_table');
        $additional = is_array($existing?->additional_settings) ? $existing->additional_settings : [];

        if ($ids === []) {
            unset($additional['bike_top_visible_option_ids']);
        } else {
            $additional['bike_top_visible_option_ids'] = $ids;
        }

        UserTableSettings::saveSettings(
            auth()->id(),
            'bikes_table',
            $existing?->visible_columns,
            $existing?->column_order,
            $additional
        );

        return response()->json(['success' => true, 'message' => 'Your vehicle top bar preferences were saved.']);
    }

    public function updateAssignFieldAssignment(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:bike_assign_field_assignments,id'],
            'display_label' => ['nullable', 'string', 'max:255'],
            'is_visible' => ['nullable', 'boolean'],
            'is_required' => ['nullable', 'boolean'],
            'show_on_active' => ['nullable', 'boolean'],
            'show_on_change' => ['nullable', 'boolean'],
        ]);

        $assignment = BikeAssignFieldAssignment::findOrFail($validated['id']);

        if (array_key_exists('display_label', $validated)) {
            $label = trim((string) ($validated['display_label'] ?? ''));
            $assignment->display_label = $label === '' ? null : $label;
        }
        if (array_key_exists('is_visible', $validated)) {
            $assignment->is_visible = filter_var((string) $validated['is_visible'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('is_required', $validated)) {
            $assignment->is_required = filter_var((string) $validated['is_required'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('show_on_active', $validated)) {
            $assignment->show_on_active = filter_var((string) $validated['show_on_active'], FILTER_VALIDATE_BOOLEAN);
        }
        if (array_key_exists('show_on_change', $validated)) {
            $assignment->show_on_change = filter_var((string) $validated['show_on_change'], FILTER_VALIDATE_BOOLEAN);
        }

        $assignment->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Assign field updated.',
            ]);
        }

        return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
            ->with('success', 'Assign field updated.');
    }

    public function reorderAssignFieldAssignments(Request $request)
    {
        $validated = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer', 'exists:bike_assign_field_assignments,id'],
        ]);

        foreach ($validated['ordered_ids'] as $pos => $id) {
            BikeAssignFieldAssignment::where('id', $id)->update(['display_order' => (int) $pos]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Assign fields reordered.']);
        }

        return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
            ->with('success', 'Assign fields reordered.');
    }

    public function storeAssignField(Request $request)
    {
        $allowedTypes = array_keys(BikeCustomField::dataTypes());

        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'help_text' => 'nullable|string|max:1000',
            'data_type' => ['required', 'string', Rule::in($allowedTypes)],
            'is_mandatory' => ['nullable', 'boolean'],
            'default_value' => ['nullable', 'string', 'max:500'],
            'input_format' => ['nullable', 'string', 'max:100'],
            'config_options' => ['nullable', 'string'],
            'show_on_active' => ['nullable', 'boolean'],
            'show_on_change' => ['nullable', 'boolean'],
        ]);

        $config = null;
        if (!empty($validated['config_options']) && $validated['data_type'] === 'dropdown') {
            $config = ['options' => $validated['config_options']];
        }

        $displayOrder = ((int) BikeAssignFieldAssignment::max('display_order')) + 1;

        $customField = BikeCustomField::create([
            'company_id' => $this->currentCompanyId(),
            'label' => $validated['label'],
            'help_text' => $validated['help_text'] ?? null,
            'data_privacy' => null,
            'prevent_duplicate_values' => false,
            'default_value' => $validated['default_value'] ?? null,
            'input_format' => $validated['input_format'] ?? null,
            'data_type' => $validated['data_type'],
            'is_mandatory' => filter_var((string) ($validated['is_mandatory'] ?? false), FILTER_VALIDATE_BOOLEAN),
            'config' => $config,
            'category_id' => null,
            'display_order' => $displayOrder,
        ]);

        BikeAssignFieldAssignment::create([
            'company_id' => $this->currentCompanyId(),
            'field_key' => null,
            'custom_field_id' => $customField->id,
            'kind' => 'custom',
            'display_label' => $customField->label,
            'input_type' => $validated['data_type'],
            'display_order' => $displayOrder,
            'is_visible' => true,
            'is_required' => $customField->is_mandatory,
            'show_on_active' => filter_var((string) ($validated['show_on_active'] ?? true), FILTER_VALIDATE_BOOLEAN),
            'show_on_change' => filter_var((string) ($validated['show_on_change'] ?? false), FILTER_VALIDATE_BOOLEAN),
        ]);

        return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
            ->with('success', 'Assign custom field added.');
    }

    public function updateAssignField(Request $request, string $company_slug, int $id)
    {
        $assignment = BikeAssignFieldAssignment::with('customField')->findOrFail($id);
        $isCustom = $assignment->kind === 'custom' && $assignment->custom_field_id;

        if ($isCustom) {
            $allowedTypes = array_keys(BikeCustomField::dataTypes());
            $validated = $request->validate([
                'label' => 'required|string|max:255',
                'help_text' => 'nullable|string|max:1000',
                'data_type' => ['required', 'string', Rule::in($allowedTypes)],
                'is_mandatory' => ['nullable', 'boolean'],
                'default_value' => ['nullable', 'string', 'max:500'],
                'input_format' => ['nullable', 'string', 'max:100'],
                'config_options' => ['nullable', 'string'],
                'is_visible' => ['nullable', 'boolean'],
                'is_required' => ['nullable', 'boolean'],
                'show_on_active' => ['nullable', 'boolean'],
                'show_on_change' => ['nullable', 'boolean'],
            ]);

            $field = BikeCustomField::where('id', $assignment->custom_field_id)->firstOrFail();
            $config = $field->config;
            if ($validated['data_type'] === 'dropdown' && !empty($validated['config_options'])) {
                $config = ['options' => $validated['config_options']];
            } elseif ($validated['data_type'] !== 'dropdown') {
                $config = $field->config;
            }

            $field->label = $validated['label'];
            $field->help_text = $validated['help_text'] ?? null;
            $field->data_type = $validated['data_type'];
            $field->is_mandatory = filter_var((string) ($validated['is_mandatory'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $field->default_value = $validated['default_value'] ?? null;
            $field->input_format = $validated['input_format'] ?? null;
            $field->config = $config;
            $field->save();

            $assignment->display_label = $field->label;
            $assignment->input_type = $validated['data_type'];
            $assignment->is_visible = filter_var((string) ($validated['is_visible'] ?? true), FILTER_VALIDATE_BOOLEAN);
            $assignment->is_required = filter_var((string) ($validated['is_required'] ?? $field->is_mandatory), FILTER_VALIDATE_BOOLEAN);
            $assignment->show_on_active = filter_var((string) ($validated['show_on_active'] ?? true), FILTER_VALIDATE_BOOLEAN);
            $assignment->show_on_change = filter_var((string) ($validated['show_on_change'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $assignment->save();
        } else {
            $validated = $request->validate([
                'display_label' => 'nullable|string|max:255',
                'is_visible' => ['nullable', 'boolean'],
                'is_required' => ['nullable', 'boolean'],
                'show_on_active' => ['nullable', 'boolean'],
                'show_on_change' => ['nullable', 'boolean'],
                'input_type' => ['nullable', 'string', 'max:50'],
                'input_config_options' => ['nullable', 'string'],
            ]);

            $label = trim((string) ($validated['display_label'] ?? ''));
            $assignment->display_label = $label === '' ? null : $label;
            $assignment->is_visible = filter_var((string) ($validated['is_visible'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $assignment->is_required = filter_var((string) ($validated['is_required'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $assignment->show_on_active = filter_var((string) ($validated['show_on_active'] ?? false), FILTER_VALIDATE_BOOLEAN);
            $assignment->show_on_change = filter_var((string) ($validated['show_on_change'] ?? false), FILTER_VALIDATE_BOOLEAN);

            $inputType = $validated['input_type'] !== null ? trim((string) $validated['input_type']) : null;
            $assignment->input_type = ($inputType === '' ? null : $inputType);

            $catalog = collect(BikeCustomField::defaultAssignFieldCatalog())
                ->firstWhere('field_key', $assignment->field_key);
            $catalogConfig = is_array($catalog['input_config'] ?? null) ? $catalog['input_config'] : [];
            $mergedConfig = array_merge(
                $catalogConfig,
                is_array($assignment->input_config) ? $assignment->input_config : []
            );

            if (!empty($validated['input_config_options'])) {
                $mergedConfig['options'] = $validated['input_config_options'];
            } elseif (array_key_exists('input_config_options', $validated)) {
                unset($mergedConfig['options']);
            }

            $assignment->input_config = $mergedConfig === [] ? null : $mergedConfig;

            $assignment->save();
        }

        return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
            ->with('success', 'Assign field updated.');
    }

    public function destroyAssignField(string $company_slug, int $id)
    {
        $assignment = BikeAssignFieldAssignment::findOrFail($id);

        if ($assignment->kind !== 'custom' || !$assignment->custom_field_id) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Built-in assign fields cannot be deleted.',
                ], 422);
            }

            return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
                ->with('error', 'Built-in assign fields cannot be deleted.');
        }

        $customFieldId = (int) $assignment->custom_field_id;
        $assignment->delete();
        BikeCustomField::where('id', $customFieldId)->delete();

        return $this->bikeSettingsIndexRedirect(null, 'assign-fields')
            ->with('success', 'Assign custom field removed.');
    }

    public function storeVehicleModel(Request $request)
    {
        $companyId = $this->currentCompanyId();
        if ($companyId === null) {
            return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
                ->with('error', 'Company context is required.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'vehicle_type' => ['required', 'string', Rule::in(BikeVehicleTypes::keys())],
            'status' => ['nullable', Rule::in(['0', '1', 0, 1])],
        ]);

        $name = trim((string) $validated['name']);
        $vehicleType = (string) $validated['vehicle_type'];

        $duplicate = BikeVehicleTypes::modelsQuery(null, false)
            ->where('vehicle_type', $vehicleType)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();

        if ($duplicate) {
            return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
                ->with('error', 'A model with this name already exists for that vehicle type.');
        }

        VehicleModels::create([
            'company_id' => $companyId,
            'name' => $name,
            'vehicle_type' => $vehicleType,
            'status' => (string) ((int) ($validated['status'] ?? 1)),
        ]);

        return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
            ->with('success', 'Vehicle model added.');
    }

    public function updateVehicleModel(Request $request, string $company_slug, int $id)
    {
        $model = VehicleModels::query()->withoutGlobalScope('company')->findOrFail($id);

        if ($model->isShared() || ! $model->isOwnedByCurrentCompany()) {
            abort(403, 'Shared or other-company vehicle models cannot be edited.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'vehicle_type' => ['required', 'string', Rule::in(BikeVehicleTypes::keys())],
            'status' => ['nullable', Rule::in(['0', '1', 0, 1])],
        ]);

        $name = trim((string) $validated['name']);
        $vehicleType = (string) $validated['vehicle_type'];

        $duplicate = BikeVehicleTypes::modelsQuery(null, false)
            ->where('vehicle_type', $vehicleType)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where('id', '!=', $model->id)
            ->exists();

        if ($duplicate) {
            return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
                ->with('error', 'A model with this name already exists for that vehicle type.');
        }

        $model->name = $name;
        $model->vehicle_type = $vehicleType;
        $model->status = (string) ((int) ($validated['status'] ?? $model->status ?? 1));
        $model->save();

        return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
            ->with('success', 'Vehicle model updated.');
    }

    public function destroyVehicleModel(string $company_slug, int $id)
    {
        $model = VehicleModels::query()->withoutGlobalScope('company')->findOrFail($id);

        if ($model->isShared() || ! $model->isOwnedByCurrentCompany()) {
            abort(403, 'Shared or other-company vehicle models cannot be deleted.');
        }

        $inUse = Schema::hasTable('bikes')
            && Schema::hasColumn('bikes', 'model_type')
            && Bikes::query()
                ->whereRaw('LOWER(model_type) = ?', [strtolower((string) $model->name)])
                ->exists();

        if ($inUse) {
            return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
                ->with('error', 'Cannot delete: bikes still reference this model.');
        }

        $model->delete();

        return $this->bikeSettingsIndexRedirect(null, 'vehicle-models')
            ->with('success', 'Vehicle model deleted.');
    }
}
