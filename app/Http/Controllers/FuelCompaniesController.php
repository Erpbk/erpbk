<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateFuelCompaniesRequest;
use App\Http\Requests\StoreFuelCompanyTopUpRequest;
use App\Http\Requests\UpdateFuelCompaniesRequest;
use App\Models\Accounts;
use App\Models\Banks;
use App\Models\FuelCompany;
use App\Repositories\FuelCompaniesRepository;
use App\Services\FuelCompanyTopUpService;
use App\Traits\GlobalPagination;
use App\Traits\HasTrashFunctionality;
use App\Traits\TracksCascadingDeletions;
use App\Support\SoftNavigation;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FuelCompaniesController extends AppBaseController
{
    use GlobalPagination, HasTrashFunctionality, TracksCascadingDeletions;

    private FuelCompaniesRepository $fuelCompaniesRepository;

    public function __construct(FuelCompaniesRepository $fuelCompaniesRepository)
    {
        $this->fuelCompaniesRepository = $fuelCompaniesRepository;
    }

    public function index(Request $request)
    {
        if (!user_can('fuel_cards_companies_view')) {
            abort(403, 'Unauthorized action.');
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $baseQuery = FuelCompany::query()->with('account');

        $statsQuery = clone $baseQuery;
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'active' => (clone $statsQuery)->where('status', 1)->count(),
            'inactive' => (clone $statsQuery)->where('status', '!=', 1)->count(),
        ];

        $query = (clone $baseQuery)->orderBy('id', 'desc');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('quick_search')) {
            $search = trim((string) $request->input('quick_search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('company_contact', 'like', '%' . $search . '%');
            });
        }

        $data = $this->applyPagination($query, $paginationParams);
        if (SoftNavigation::isListFilterAjax($request)) {
            $tableData = view('fuel_companies.table', ['data' => $data])->render();
            $paginationLinks = view('components.riders-demo-pagination', [
                'paginator' => $data,
                'entityLabel' => 'companies',
            ])->render();
            return response()->json([
                'success' => true,
                'html' => $tableData,
                'tableData' => $tableData,
                'pagination' => $paginationLinks,
                'paginationLinks' => $paginationLinks,
                'stats' => $stats,
            ]);
        }

        return view('fuel_companies.index', [
            'data' => $data,
            'stats' => $stats,
        ]);
    }

    public function create()
    {
        if (!user_can('fuel_cards_companies_create')) {
            abort(403, 'Unauthorized action.');
        }
        return view('fuel_companies.create');
    }

    public function store(CreateFuelCompaniesRequest $request)
    {
        if (!user_can('fuel_cards_companies_create')) {
            abort(403, 'Unauthorized action.');
        }

        $input = $request->all();
        $parentAccount = \App\Support\GlobalAccounts::id('FUEL_COMPANIES_PARENT');

        try {
            DB::beginTransaction();
            $input['created_by'] = auth()->id();
            $fuelCompany = $this->fuelCompaniesRepository->create($input);

            $account = new Accounts();
            $account->account_code = 'FC' . str_pad((string) $fuelCompany->id, 4, '0', STR_PAD_LEFT);
            $account->account_type = 'Asset';
            $account->name = $fuelCompany->name;
            $account->parent_id = $parentAccount;
            $account->ref_name = 'FuelCompany';
            $account->ref_id = $fuelCompany->id;
            $account->status = (int) $fuelCompany->status;
            $account->branch_id = $fuelCompany->branch_id;
            $account->created_by = auth()->id();
            $account->is_locked = true;
            $account->save();

            $fuelCompany->account_id = $account->id;
            $fuelCompany->save();
            DB::commit();

            if ($request->ajax()) {
                return response()->json(['message' => 'Fuel company added successfully.', 'reload' => true], 200);
            }
            Flash::success('Fuel company created successfully.');
            return redirect(route('fuelCompanies.index'));
        } catch (\Exception $e) {
            \Log::error('Fuel company store failed: ' . $e->getMessage());
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
            }
            Flash::error('Error: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    public function createTopUp()
    {
        if (! $this->canTopUp()) {
            abort(403, 'Unauthorized action.');
        }

        $fuelCompanies = FuelCompany::with('account')
            ->active()
            ->whereNotNull('account_id')
            ->orderBy('name')
            ->get();

        $banks = Banks::active()->with('account')->orderBy('name')->get();

        return view('fuel_companies.top_up', [
            'fuelCompanies' => $fuelCompanies,
            'banks' => $banks,
        ]);
    }

    public function storeTopUp(StoreFuelCompanyTopUpRequest $request, FuelCompanyTopUpService $topUpService)
    {
        try {
            $topUpService->create($request->validated() + [
                'attachment' => $request->file('attachment'),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Fuel company top-up payment voucher created successfully.',
                    'reload' => true,
                ]);
            }

            Flash::success('Fuel company top-up payment voucher created successfully.');

            return redirect(route('fuelCompanies.index'));
        } catch (\InvalidArgumentException $e) {
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            Flash::error($e->getMessage());

            return redirect()->back()->withInput();
        } catch (\Exception $e) {
            \Log::error('Fuel company top-up failed: '.$e->getMessage()."\n".$e->getTraceAsString());

            if ($request->ajax()) {
                return response()->json(['message' => 'An error occurred: '.$e->getMessage()], 500);
            }

            Flash::error('Error occurred: '.$e->getMessage());

            return redirect()->back()->withInput();
        }
    }

    public function show($company_slug, $id)
    {
        if (!user_can('fuel_cards_companies_view')) {
            abort(403, 'Unauthorized action.');
        }

        $fuelCompany = $this->fuelCompaniesRepository->find((int) $id);
        if (empty($fuelCompany)) {
            Flash::error('Fuel company not found');
            return redirect(route('fuelCompanies.index'));
        }

        $fuelCompany->load('account');

        return view('fuel_companies.show', ['fuelCompany' => $fuelCompany]);
    }

    public function edit($company_slug, $id)
    {
        if (!user_can('fuel_cards_companies_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $fuelCompany = $this->fuelCompaniesRepository->find((int) $id);
        if (empty($fuelCompany)) {
            Flash::error('Fuel company not found');
            return redirect(route('fuelCompanies.index'));
        }

        return view('fuel_companies.edit', ['fuelCompany' => $fuelCompany]);
    }

    public function update($company_slug, $id, UpdateFuelCompaniesRequest $request)
    {
        if (!user_can('fuel_cards_companies_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $fuelCompany = $this->fuelCompaniesRepository->find((int) $id);
        if (empty($fuelCompany)) {
            return response()->json(['errors' => ['error' => 'Fuel company not found!']], 422);
        }

        $input = $request->all();
        $input['updated_by'] = auth()->id();

        $fuelCompany = $this->fuelCompaniesRepository->update($input, (int) $id);

        if ($fuelCompany->account) {
            $fuelCompany->account->name = $fuelCompany->name;
            $fuelCompany->account->status = (int) $fuelCompany->status;
            $fuelCompany->account->branch_id = $fuelCompany->branch_id;
            $fuelCompany->account->save();
        }

        return response()->json(['message' => 'Fuel company updated successfully.']);
    }

    public function destroy($company_slug, $id)
    {
        if (!user_can('fuel_cards_companies_delete')) {
            abort(403, 'Unauthorized action.');
        }

        $fuelCompany = $this->fuelCompaniesRepository->find((int) $id);
        if (empty($fuelCompany)) {
            return delete_error_response('Fuel company not found!', route('fuelCompanies.index'), 404);
        }

        if ($blockReason = linked_account_delete_block_reason(resolve_linked_account_id($fuelCompany), 'Fuel company')) {
            return delete_error_response($blockReason, route('fuelCompanies.index'));
        }

        $cascadedItems = [];
        $relatedAccount = $fuelCompany->account;

        $fuelCompany->delete();

        if ($relatedAccount) {
            $cascadedItems[] = [
                'model' => 'Accounts',
                'id' => $relatedAccount->id,
                'name' => $relatedAccount->name,
            ];
            $relatedAccount->delete();

            $this->trackCascadeDeletion(
                FuelCompany::class,
                $fuelCompany->id,
                $fuelCompany->name,
                Accounts::class,
                $relatedAccount->id,
                $relatedAccount->name,
                'hasOne',
                'account',
                'soft'
            );
        }

        $cascadeMessage = '';
        if (!empty($cascadedItems)) {
            $parts = array_map(fn($item) => "{$item['model']}: {$item['name']}", $cascadedItems);
            $cascadeMessage = ' (Also deleted: ' . implode(', ', $parts) . ')';
        }

        $trashUrl = route('settings-panel.trash.index') . '?module=fuel_companies';
        if (wants_delete_json()) {
            $response = delete_json_response('Fuel company', $trashUrl);
            if ($cascadeMessage !== '' && ! request()->attributes->get('delete_approval_created')) {
                $data = $response->getData(true);
                $data['message'] = 'Fuel company moved to Recycle Bin' . $cascadeMessage
                    . '. <a href="' . e($trashUrl) . '" class="alert-link">View Recycle Bin</a> to restore if needed.';
                $response->setData($data);
            }

            return $response;
        }

        Flash::success('Fuel company moved to Recycle Bin' . $cascadeMessage . '. <a href="' . $trashUrl . '" class="alert-link">View Recycle Bin</a> to restore if needed.');
        return redirect(route('fuelCompanies.index'));
    }

    protected function canTopUp(): bool
    {
        return user_can('fuel_cards_companies_create') || user_can('fuel_cards_companies_edit');
    }

    protected function getTrashModelClass()
    {
        return FuelCompany::class;
    }

    protected function getTrashConfig()
    {
        return [
            'name' => 'Fuel company',
            'display_columns' => ['name', 'email', 'company_contact'],
            'trash_view' => 'fuel_companies.trash',
            'index_route' => 'fuelCompanies.index',
        ];
    }
}
