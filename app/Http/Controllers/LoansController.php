<?php

namespace App\Http\Controllers;

use App\DataTables\LedgerDataTable;
use App\Http\Requests\CreateLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Accounts;
use App\Models\Banks;
use App\Models\Files;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Transactions;
use App\Models\Vouchers;
use App\Repositories\LoanRepository;
use App\Services\LoanAmortizationService;
use App\Services\LoanVoucherService;
use App\Support\GlobalAccounts;
use App\Support\CompanyQuery;
use App\Support\SoftNavigation;
use App\Traits\GlobalPagination;
use App\Traits\HasTrashFunctionality;
use App\Traits\TracksCascadingDeletions;
use Carbon\Carbon;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LoansController extends AppBaseController
{
    use GlobalPagination, HasTrashFunctionality, TracksCascadingDeletions;

    public function __construct(
        protected LoanRepository $loanRepository,
        protected LoanAmortizationService $amortizationService,
        protected LoanVoucherService $loanVoucherService
    ) {}

    public function index(Request $request)
    {
        if (! user_can('loan_view')) {
            abort(403, 'Unauthorized action.');
        }

        $this->markOverdueInstallments();

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $favoriteLoanIds = array_map('intval', auth()->user()->favorite_loan_ids ?? []);
        $query = Loan::query()
            ->with(['receivingBank']);

        if ($request->filled('loan_number')) {
            $query->where('loan_number', 'like', '%'.$request->loan_number.'%');
        }
        if ($request->filled('bank_name')) {
            $query->where('bank_name', 'like', '%'.$request->bank_name.'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('maturity_month')) {
            $query->whereYear('maturity_date', substr($request->maturity_month, 0, 4))
                ->whereMonth('maturity_date', substr($request->maturity_month, 5, 2));
        }

        if ($favoriteLoanIds !== []) {
            $ids = implode(',', $favoriteLoanIds);
            $query->orderByRaw('CASE WHEN id IN ('.$ids.') THEN 0 ELSE 1 END')
                ->orderByRaw('FIELD(id, '.$ids.')');
        }
        $query->orderByDesc('id');

        $data = $this->applyPagination($query, $paginationParams);

        // List-filter AJAX (JSON) ≠ loans soft-nav (full HTML) ≠ future partial HTML.
        if (SoftNavigation::isListFilterAjax($request)) {
            return response()->json([
                'tableData' => view('loans.table', [
                    'data' => $data,
                    'favoriteLoanIds' => $favoriteLoanIds,
                ])->render(),
                'pagination' => view('components.riders-demo-pagination', [
                    'paginator' => $data,
                    'entityLabel' => 'loans',
                ])->render(),
            ]);
        }

        $activeLoanIds = Loan::where('status', Loan::STATUS_ACTIVE)->pluck('id');

        $summary = [
            'total_outstanding' => Loan::where('status', Loan::STATUS_ACTIVE)->sum('outstanding_principal'),
            'active_count' => $activeLoanIds->count(),
            'overdue_count' => LoanInstallment::whereIn('loan_id', $activeLoanIds)
                ->where('status', LoanInstallment::STATUS_OVERDUE)
                ->count(),
            'paid_principal' => (float) LoanInstallment::whereIn('loan_id', $activeLoanIds)->get()
                ->sum(fn ($i) => (float) (($i->paid_principal ?? 0) > 0
                    ? $i->paid_principal
                    : ($i->status === LoanInstallment::STATUS_PAID ? $i->principal_amount : 0))),
            'paid_interest' => (float) LoanInstallment::whereIn('loan_id', $activeLoanIds)->get()
                ->sum(fn ($i) => (float) (($i->paid_interest ?? 0) > 0
                    ? $i->paid_interest
                    : ($i->status === LoanInstallment::STATUS_PAID ? $i->interest_amount : 0))),
            'draft_count' => Loan::where('status', Loan::STATUS_DRAFT)->count(),
            'closed_count' => Loan::where('status', Loan::STATUS_CLOSED)->count(),
        ];

        if (SoftNavigation::wantsLoansContentFragment($request)) {
            return view('loans.partials.content.index', compact('data', 'favoriteLoanIds'));
        }

        return view('loans.index', compact('data', 'summary', 'favoriteLoanIds'));
    }

    public function upcomingInstallments(Request $request)
    {
        if (! user_can('loan_installment_view')) {
            abort(403, 'Unauthorized action.');
        }

        $this->markOverdueInstallments();

        $days = (int) $request->get('days', 30);
        $until = Carbon::today()->addDays($days);

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = LoanInstallment::query()
            ->with(['loan'])
            ->pending()
            ->whereBetween('due_date', [Carbon::today(), $until])
            ->orderBy('due_date');

        $data = $this->applyPagination($query, $paginationParams);

        // List-filter AJAX (JSON) ≠ loans soft-nav (full HTML) ≠ future partial HTML.
        if (SoftNavigation::isListFilterAjax($request)) {
            return response()->json([
                'tableData' => view('loans.upcoming_table', ['data' => $data])->render(),
                'pagination' => view('components.riders-demo-pagination', [
                    'paginator' => $data,
                    'entityLabel' => 'installments',
                ])->render(),
            ]);
        }

        if (SoftNavigation::wantsLoansContentFragment($request)) {
            return view('loans.partials.content.upcoming', compact('data', 'days'));
        }

        return view('loans.upcoming', compact('data', 'days'));
    }

    public function interestSummary(Request $request)
    {
        if (! user_can('loan_view')) {
            abort(403, 'Unauthorized action.');
        }

        $from = $request->get('from_date', \App\Support\AppTimezone::nowForCompany()->startOfYear()->format('Y-m-d'));
        $to = $request->get('to_date', \App\Support\AppTimezone::nowForCompany()->format('Y-m-d'));

        $rows = LoanInstallment::query()
            ->with('loan')
            ->where('status', LoanInstallment::STATUS_PAID)
            ->whereBetween('paid_date', [$from, $to])
            ->orderBy('paid_date')
            ->get()
            ->groupBy(fn ($row) => $row->loan?->bank_name ?: 'Unknown');

        if (SoftNavigation::wantsLoansContentFragment($request)) {
            return view('loans.partials.content.interest_summary', compact('rows', 'from', 'to'));
        }

        return view('loans.interest_summary', compact('rows', 'from', 'to'));
    }

    public function create()
    {
        if (! user_can('loan_create')) {
            abort(403, 'Unauthorized action.');
        }

        return view('loans.create');
    }

    public function store(CreateLoanRequest $request)
    {
        if (! user_can('loan_create')) {
            abort(403, 'Unauthorized action.');
        }

        $input = $request->all();

        try {
            DB::beginTransaction();

            unset($input['bank_id']);

            $loan = $this->loanRepository->create(array_merge($input, [
                'loan_number' => Loan::generateLoanNumber(),
                'bank_id' => null,
                'status' => Loan::STATUS_DRAFT,
                'outstanding_principal' => $input['principal_amount'],
                'created_by' => auth()->id(),
            ]));

            $this->regenerateSchedule($loan);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Loan created successfully.',
                    'redirect' => route('loans.show', $loan->id).'?tab=plan',
                ]);
            }
            Flash::success('Loan account saved. Continue with the installment plan.');

            return redirect()->to(route('loans.show', $loan->id).'?tab=plan');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error creating loan: '.$e->getMessage());

            return $this->loanErrorResponse($request, $e->getMessage());
        }
    }

    public function show($company_slug, $id)
    {
        if (! user_can('loan_view')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            Flash::error('Loan not found');

            return redirect(route('loans.index'));
        }

        $loan->load(['receivingBank', 'payingBank', 'branch', 'installments']);
        $this->markOverdueInstallmentsForLoan($loan->id);

        $nextInstallment = $loan->pendingInstallments()->first();
        $coaBalance = 0;
        if ($loan->account_id) {
            $credit = Transactions::where('account_id', $loan->account_id)->sum('credit');
            $debit = Transactions::where('account_id', $loan->account_id)->sum('debit');
            $coaBalance = $credit - $debit;
        }

        $activeTab = request('tab', '');
        if (! in_array($activeTab, ['information', 'plan'], true)) {
            $activeTab = ($loan->status === Loan::STATUS_DRAFT && $loan->installments->isEmpty())
                ? 'information'
                : 'plan';
        }

        $canManagePayments = $this->userCanManageLoanPayments();
        $installmentPayments = $activeTab === 'plan'
            ? $this->buildInstallmentPaymentsMap($loan)
            : [];

        return view('loans.show', compact(
            'loan',
            'nextInstallment',
            'coaBalance',
            'activeTab',
            'canManagePayments',
            'installmentPayments'
        ));
    }

    public function edit($company_slug, $id)
    {
        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            Flash::error('Loan not found');

            return redirect(route('loans.index'));
        }

        return redirect()->to(route('loans.show', $loan->id).'?tab=information&edit=1');
    }

    public function updateInformation(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return $this->loanErrorResponse($request, 'Loan not found.');
        }

        $rules = Loan::$informationRules;
        if ($loan->isEditable()) {
            $rules = array_merge($rules, [
                'principal_amount' => 'required|numeric|min:0.01',
                'processing_fee' => 'nullable|numeric|min:0',
                'interest_rate' => 'required|numeric|min:0',
                'interest_calculation_method' => 'required|in:flat,reducing_balance',
                'term_months' => 'required|integer|min:1|max:600',
                'first_payment_date' => 'required|date',
            ]);
        }

        $validated = $request->validate($rules);

        try {
            DB::beginTransaction();
            $loan->fill($validated);
            if ($loan->isEditable() && isset($validated['principal_amount'])) {
                $loan->outstanding_principal = $validated['principal_amount'];
            }
            $loan->save();

            if ($loan->isEditable() && (
                $request->filled('principal_amount')
                || $request->filled('interest_rate')
                || $request->filled('term_months')
                || $request->filled('first_payment_date')
                || $request->filled('interest_calculation_method')
            )) {
                $this->regenerateSchedule($loan->fresh());
            }

            DB::commit();
            Flash::success('Loan information saved.');

            return redirect()->to(route('loans.show', $loan->id).'?tab=information');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->loanErrorResponse($request, $e->getMessage());
        }
    }

    public function toggleFavorite(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_view')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return response()->json(['success' => false, 'message' => 'Loan not found'], 404);
        }

        $user = auth()->user();
        $favoriteIds = $user->favorite_loan_ids ?? [];
        $loanId = (int) $id;
        $isFavorited = in_array($loanId, $favoriteIds, true);

        if ($isFavorited) {
            $favoriteIds = array_values(array_filter($favoriteIds, fn ($fid) => (int) $fid !== $loanId));
            $favorited = false;
            $message = 'Loan removed from favorites';
        } else {
            array_unshift($favoriteIds, $loanId);
            $favoriteIds = array_values(array_unique(array_map('intval', $favoriteIds)));
            $favorited = true;
            $message = 'Loan added to favorites';
        }

        $user->favorite_loan_ids = $favoriteIds;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $message,
            'favorited' => $favorited,
        ]);
    }

    public function uploadLogo(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return response()->json(['message' => 'Loan not found'], 404);
        }

        $request->validate([
            'logo' => 'required|image|max:5120',
        ]);

        $path = $request->file('logo')->store('loan-logos', 'public');
        if ($loan->logo_path) {
            Storage::disk('public')->delete($loan->logo_path);
        }
        $loan->logo_path = $path;
        $loan->save();

        return response()->json([
            'success' => true,
            'url' => $loan->logoUrl(),
        ]);
    }

    public function updateInstallment(Request $request, $company_slug, $id, $installmentId)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (! $loan || ! $loan->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Schedule cannot be edited.'], 422);
        }

        $installment = LoanInstallment::where('loan_id', $loan->id)->findOrFail($installmentId);
        if ($installment->status !== LoanInstallment::STATUS_PENDING) {
            return response()->json(['success' => false, 'message' => 'Only pending installments can be edited.'], 422);
        }

        $validated = $request->validate([
            'due_date' => 'sometimes|date',
            'principal_amount' => 'sometimes|numeric|min:0',
            'interest_amount' => 'sometimes|numeric|min:0',
        ]);

        if (isset($validated['due_date'])) {
            $installment->due_date = $validated['due_date'];
        }
        if (isset($validated['principal_amount'])) {
            $installment->principal_amount = round((float) $validated['principal_amount'], 2);
        }
        if (isset($validated['interest_amount'])) {
            $installment->interest_amount = round((float) $validated['interest_amount'], 2);
        }
        $installment->total_amount = round((float) $installment->principal_amount + (float) $installment->interest_amount, 2);
        $installment->save();

        $loan->maturity_date = $loan->installments()->max('due_date');
        $loan->save();

        return response()->json(['success' => true]);
    }

    public function createNewPlan($company_slug, $id)
    {
        if (! user_can('loan_create')) {
            abort(403, 'Unauthorized action.');
        }

        $source = $this->loanRepository->find($id);
        if (empty($source)) {
            Flash::error('Loan not found');

            return redirect()->route('loans.index');
        }

        try {
            DB::beginTransaction();
            $loan = $source->replicate([
                'loan_number',
                'account_id',
                'disbursed_amount',
                'disbursement_date',
                'status',
                'outstanding_principal',
                'created_by',
                'updated_by',
                'deleted_by',
            ]);
            $loan->loan_number = Loan::generateLoanNumber();
            $loan->status = Loan::STATUS_DRAFT;
            $loan->account_id = null;
            $loan->disbursed_amount = null;
            $loan->disbursement_date = null;
            $loan->outstanding_principal = $loan->principal_amount;
            $loan->created_by = auth()->id();
            $loan->save();

            $this->regenerateSchedule($loan);
            DB::commit();

            Flash::success('New loan plan created: '.$loan->loan_number);

            return redirect()->to(route('loans.show', $loan->id).'?tab=plan');
        } catch (\Exception $e) {
            DB::rollBack();
            Flash::error($e->getMessage());

            return redirect()->back();
        }
    }

    public function update($company_slug, $id, UpdateLoanRequest $request)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return $this->loanErrorResponse($request, 'Loan not found.');
        }

        if (! $loan->isEditable()) {
            return $this->loanErrorResponse($request, 'This loan cannot be edited.');
        }

        try {
            DB::beginTransaction();
            $input = $request->all();
            unset($input['bank_id']);
            $loan = $this->loanRepository->update($input, $id);
            $loan->bank_id = null;
            $loan->outstanding_principal = $loan->principal_amount;
            $loan->save();
            $this->regenerateSchedule($loan);
            DB::commit();

            if ($request->ajax()) {
                return response()->json(['message' => 'Loan updated successfully.', 'reload' => true]);
            }
            Flash::success('Loan updated successfully.');

            return redirect()->route('loans.show', $loan->id);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->loanErrorResponse($request, $e->getMessage());
        }
    }

    public function destroy($company_slug, $id)
    {
        if (! user_can('loan_delete')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return response()->json(['message' => 'Loan not found.'], 404);
        }

        if ($loan->status === Loan::STATUS_ACTIVE) {
            return response()->json(['message' => 'Active loans cannot be deleted.'], 422);
        }

        if ($blockReason = linked_account_delete_block_reason(resolve_linked_account_id($loan), 'Loan')) {
            return delete_error_response($blockReason, route('loans.index'));
        }

        DB::beginTransaction();
        try {
            $installments = $loan->installments()->get();
            $loanIdentifier = $loan->loan_number ?: 'Loan #'.$loan->id;

            // Queue loan first so related installment deletes attach as cascades
            // when delete-approval is enabled, and stay recoverable from Recycle Bin.
            $loan->deleted_by = auth()->id();
            $loan->save();
            $loan->delete();

            foreach ($installments as $installment) {
                $installmentLabel = 'Installment #'.$installment->installment_no.' — '.$loanIdentifier;
                $installment->delete();

                $this->trackCascadeDeletion(
                    Loan::class,
                    $loan->id,
                    $loanIdentifier,
                    LoanInstallment::class,
                    $installment->id,
                    $installmentLabel,
                    'hasMany',
                    'installments',
                    'soft',
                    'Cascade deletion from loan delete'
                );
            }

            DB::commit();

            return delete_json_response(
                'Loan',
                route('settings-panel.trash.index') . '?module=loans'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error deleting loan: '.$e->getMessage());

            return response()->json(['message' => 'Failed to delete loan: '.$e->getMessage()], 500);
        }
    }

    public function disburse(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_disburse')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Loan not found.'], 404);
            }
            Flash::error('Loan not found');

            return redirect()->back();
        }

        if (! $loan->receiving_bank_id) {
            $message = 'Please set a receiving bank account before disbursement.';
            if ($request->ajax()) {
                return response()->json(['message' => $message], 422);
            }
            Flash::error($message);

            return redirect()->route('loans.edit', $loan->id);
        }

        if ($loan->installments()->count() === 0) {
            $message = 'Generate an installment schedule before disbursement.';
            if ($request->ajax()) {
                return response()->json(['message' => $message], 422);
            }
            Flash::error($message);

            return redirect()->back();
        }

        try {
            DB::beginTransaction();
            $this->loanVoucherService->disburse($loan);
            DB::commit();
            if ($request->ajax()) {
                return response()->json(['message' => 'Loan disbursed and GL entries posted successfully.', 'reload' => true]);
            }
            Flash::success('Loan disbursed and GL entries posted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            Flash::error('Disbursement failed: '.$e->getMessage());
        }

        return redirect()->route('loans.show', $loan->id);
    }

    public function installments(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_installment_view')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            Flash::error('Loan not found');

            return redirect(route('loans.index'));
        }

        // Schedule is shown on the Overview tab.
        return redirect()->route('loans.show', $loan->id);
    }

    public function payInstallmentForm($company_slug, $id)
    {
        if (! user_can('loan_repay')) {
            abort(403, 'Unauthorized action.');
        }

        $installment = LoanInstallment::with(['loan.account'])->findOrFail($id);

        if (! $installment->canBePaid()) {
            abort(422, 'This installment cannot be paid.');
        }

        $banks = Banks::with('account')->orderBy('name')->get();
        $defaultBankId = $installment->loan->paying_bank_id ?? $installment->loan->receiving_bank_id;
        $isPartialBalance = ((float) ($installment->paid_amount ?? 0)) > 0.004;
        $defaultNarration = ($isPartialBalance ? 'Balance payment' : 'Loan EMI')
            .' #'.$installment->installment_no.' — '.$installment->loan->loan_number;
        $defaultDate = $installment->due_date->isPast()
            ? Carbon::today()->format('Y-m-d')
            : $installment->due_date->format('Y-m-d');

        $loanPayableAccount = $installment->loan->account
            ?? Accounts::find($installment->loan->account_id);
        $interestAccount = GlobalAccounts::account('LOAN_INTEREST_EXPENSE');
        $lateChargesAccount = GlobalAccounts::account('LATE_LOAN_PAYMENT_CHARGES');
        $loanPayableLabel = $this->formatAccountLabel($loanPayableAccount, 'Loans Payable');
        $interestAccountLabel = $this->formatAccountLabel($interestAccount, 'Loan Interest Expense');
        $lateChargesAccountLabel = $this->formatAccountLabel($lateChargesAccount, 'Late Loan Payment Charges');
        $isOverdue = $installment->isOverdue();
        $defaultLateCharges = number_format(
            $isPartialBalance ? 0 : (float) ($installment->late_payment_charges ?? 0),
            2,
            '.',
            ''
        );
        $remainingPrincipal = $installment->remainingPrincipal();
        $remainingInterest = $installment->remainingInterest();
        $defaultReference = trim($installment->loan->loan_number.' / #'.$installment->installment_no);

        $bankAccountLabels = $banks->mapWithKeys(function ($bank) {
            $label = $bank->name;
            if ($bank->account) {
                $label .= ' ('.$bank->account->account_code.' — '.$bank->account->name.')';
            }

            return [$bank->id => $label];
        })->prepend('Select Bank', '');

        return view('loans.pay_installment', compact(
            'installment',
            'banks',
            'bankAccountLabels',
            'defaultBankId',
            'defaultNarration',
            'defaultDate',
            'defaultReference',
            'loanPayableLabel',
            'interestAccountLabel',
            'lateChargesAccountLabel',
            'isOverdue',
            'defaultLateCharges',
            'remainingPrincipal',
            'remainingInterest',
            'isPartialBalance'
        ));
    }

    public function payInstallment(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_repay')) {
            abort(403, 'Unauthorized action.');
        }

        $installment = LoanInstallment::with('loan')->findOrFail($id);

        if (! $installment->canBePaid()) {
            if ($request->ajax()) {
                return response()->json(['message' => 'This installment cannot be paid.'], 422);
            }
            Flash::error('This installment cannot be paid.');

            return redirect()->back();
        }

        $validated = $request->validate([
            'paying_bank_id' => 'required|exists:banks,id',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'narration' => 'nullable|string|max:65535',
            'principal_amount' => 'required|numeric|min:0',
            'interest_amount' => 'required|numeric|min:0',
            'late_payment_charges' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0.01',
            'loan_payable_narration' => 'nullable|string|max:65535',
            'interest_narration' => 'nullable|string|max:65535',
            'late_charges_narration' => 'nullable|string|max:65535',
            'bank_narration' => 'nullable|string|max:65535',
            'attach_file' => 'nullable|file|max:10240',
        ]);

        $principal = round((float) $validated['principal_amount'], 2);
        $interest = round((float) $validated['interest_amount'], 2);
        $lateCharges = round((float) ($validated['late_payment_charges'] ?? 0), 2);
        $total = round((float) $validated['total_amount'], 2);
        if (abs($total - ($principal + $interest + $lateCharges)) > 0.01) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Total must equal principal plus interest plus late payment charges.'], 422);
            }
            Flash::error('Total must equal principal plus interest plus late payment charges.');

            return redirect()->back();
        }

        try {
            DB::beginTransaction();
            $paymentDate = Carbon::parse($validated['payment_date']);
            $voucher = $this->loanVoucherService->repayInstallment(
                $installment,
                (int) $validated['paying_bank_id'],
                $paymentDate,
                $validated['narration'] ?? null,
                $principal,
                $interest,
                $total,
                $validated['loan_payable_narration'] ?? null,
                $validated['interest_narration'] ?? null,
                $validated['bank_narration'] ?? null,
                $lateCharges,
                $validated['late_charges_narration'] ?? null
            );
            $this->applyLoanPaymentExtras($voucher, $request, $installment->loan->loan_number);
            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Installment payment recorded successfully.',
                    'redirect' => route('loans.show', $installment->loan_id).'?tab=plan',
                    'reload' => true,
                ]);
            }
            Flash::success('Installment payment recorded successfully.');

            return redirect()->to(route('loans.show', $installment->loan_id).'?tab=plan');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            Flash::error('Payment failed: '.$e->getMessage());
        }

        return redirect()->back();
    }

    public function viewInstallmentPayments($company_slug, $id)
    {
        if (! user_can('loan_view') && ! user_can('loan_installment_view')) {
            abort(403, 'Unauthorized action.');
        }

        $installment = LoanInstallment::with(['loan.account', 'loan.payingBank'])->findOrFail($id);
        $payments = $installment->paymentVouchers()->map(function (Vouchers $voucher) use ($installment) {
            try {
                $breakdown = $this->loanVoucherService->paymentBreakdown($voucher, $installment);
            } catch (\Throwable $e) {
                $breakdown = [
                    'principal' => 0,
                    'interest' => 0,
                    'late_charges' => 0,
                    'total' => (float) $voucher->amount,
                    'paying_bank_id' => null,
                ];
            }

            $bankName = $breakdown['paying_bank_id']
                ? (Banks::find($breakdown['paying_bank_id'])?->name ?? '—')
                : '—';

            return (object) [
                'voucher' => $voucher,
                'principal' => (float) $breakdown['principal'],
                'interest' => (float) $breakdown['interest'],
                'late_charges' => (float) $breakdown['late_charges'],
                'total' => (float) $breakdown['total'],
                'bank_name' => $bankName,
                'date' => Carbon::parse($voucher->trans_date)->format('d M Y'),
                'remarks' => $voucher->remarks,
            ];
        });

        $canManagePayments = $this->userCanManageLoanPayments();

        return view('loans.view_installment_payments', compact(
            'installment',
            'payments',
            'canManagePayments'
        ));
    }

    public function editInstallmentPaymentForm($company_slug, $installmentId, $voucherId)
    {
        if (! $this->userCanManageLoanPayments()) {
            abort(403, 'Unauthorized action.');
        }

        $installment = LoanInstallment::with(['loan.account'])->findOrFail($installmentId);
        $voucher = Vouchers::where('voucher_type', 'BL')
            ->where('ref_id', $installment->id)
            ->findOrFail($voucherId);

        $breakdown = $this->loanVoucherService->paymentBreakdown($voucher, $installment);
        $banks = Banks::with('account')->orderBy('name')->get();
        $defaultBankId = $breakdown['paying_bank_id']
            ?? $installment->loan->paying_bank_id
            ?? $installment->loan->receiving_bank_id;
        $defaultNarration = $breakdown['default_narration'];
        $defaultDate = $breakdown['payment_date'];
        $loanPayableAccount = $installment->loan->account
            ?? Accounts::find($installment->loan->account_id);
        $interestAccount = GlobalAccounts::account('LOAN_INTEREST_EXPENSE');
        $lateChargesAccount = GlobalAccounts::account('LATE_LOAN_PAYMENT_CHARGES');
        $loanPayableLabel = $this->formatAccountLabel($loanPayableAccount, 'Loans Payable');
        $interestAccountLabel = $this->formatAccountLabel($interestAccount, 'Loan Interest Expense');
        $lateChargesAccountLabel = $this->formatAccountLabel($lateChargesAccount, 'Late Loan Payment Charges');
        $isOverdue = $installment->isOverdue() || $breakdown['late_charges'] > 0;
        $defaultLateCharges = number_format($breakdown['late_charges'], 2, '.', '');
        $remainingPrincipal = round($installment->remainingPrincipal() + $breakdown['principal'], 2);
        $remainingInterest = round($installment->remainingInterest() + $breakdown['interest'], 2);
        $isPartialBalance = ((float) ($installment->paid_amount ?? 0) - (float) $breakdown['total']) > 0.004;
        $isEdit = true;
        $defaultReference = trim((string) ($voucher->reference_number
            ?: ($installment->loan->loan_number.' / #'.$installment->installment_no)));

        $bankAccountLabels = $banks->mapWithKeys(function ($bank) {
            $label = $bank->name;
            if ($bank->account) {
                $label .= ' ('.$bank->account->account_code.' — '.$bank->account->name.')';
            }

            return [$bank->id => $label];
        })->prepend('Select Bank', '');

        return view('loans.pay_installment', [
            'installment' => $installment,
            'voucher' => $voucher,
            'banks' => $banks,
            'bankAccountLabels' => $bankAccountLabels,
            'defaultBankId' => $defaultBankId,
            'defaultNarration' => $defaultNarration,
            'defaultDate' => $defaultDate,
            'defaultReference' => $defaultReference,
            'loanPayableLabel' => $loanPayableLabel,
            'interestAccountLabel' => $interestAccountLabel,
            'lateChargesAccountLabel' => $lateChargesAccountLabel,
            'isOverdue' => $isOverdue,
            'defaultLateCharges' => $defaultLateCharges,
            'remainingPrincipal' => $breakdown['principal'],
            'remainingInterest' => $breakdown['interest'],
            'editMaxPrincipal' => $remainingPrincipal,
            'editMaxInterest' => $remainingInterest,
            'isPartialBalance' => $isPartialBalance,
            'isEdit' => $isEdit,
            'loanPayableNarration' => $breakdown['loan_payable_narration'],
            'interestNarration' => $breakdown['interest_narration'],
            'lateChargesNarration' => $breakdown['late_charges_narration'],
            'bankNarration' => $breakdown['bank_narration'],
            'defaultTotal' => number_format($breakdown['total'], 2, '.', ''),
        ]);
    }

    public function updateInstallmentPayment(Request $request, $company_slug, $installmentId, $voucherId)
    {
        if (! $this->userCanManageLoanPayments()) {
            abort(403, 'Unauthorized action.');
        }

        $installment = LoanInstallment::with('loan')->findOrFail($installmentId);
        $voucher = Vouchers::where('voucher_type', 'BL')
            ->where('ref_id', $installment->id)
            ->findOrFail($voucherId);

        $validated = $request->validate([
            'paying_bank_id' => 'required|exists:banks,id',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'narration' => 'nullable|string|max:65535',
            'principal_amount' => 'required|numeric|min:0',
            'interest_amount' => 'required|numeric|min:0',
            'late_payment_charges' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0.01',
            'loan_payable_narration' => 'nullable|string|max:65535',
            'interest_narration' => 'nullable|string|max:65535',
            'late_charges_narration' => 'nullable|string|max:65535',
            'bank_narration' => 'nullable|string|max:65535',
            'attach_file' => 'nullable|file|max:10240',
        ]);

        $principal = round((float) $validated['principal_amount'], 2);
        $interest = round((float) $validated['interest_amount'], 2);
        $lateCharges = round((float) ($validated['late_payment_charges'] ?? 0), 2);
        $total = round((float) $validated['total_amount'], 2);
        if (abs($total - ($principal + $interest + $lateCharges)) > 0.01) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Total must equal principal plus interest plus late payment charges.'], 422);
            }
            Flash::error('Total must equal principal plus interest plus late payment charges.');

            return redirect()->back();
        }

        try {
            $voucher = $this->loanVoucherService->updateInstallmentPayment(
                $installment,
                $voucher,
                (int) $validated['paying_bank_id'],
                Carbon::parse($validated['payment_date']),
                $validated['narration'] ?? null,
                $principal,
                $interest,
                $total,
                $validated['loan_payable_narration'] ?? null,
                $validated['interest_narration'] ?? null,
                $validated['bank_narration'] ?? null,
                $lateCharges,
                $validated['late_charges_narration'] ?? null
            );
            $this->applyLoanPaymentExtras($voucher, $request, $installment->loan->loan_number);

            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Payment updated successfully.',
                    'redirect' => route('loans.show', $installment->loan_id).'?tab=plan',
                    'reload' => true,
                ]);
            }
            Flash::success('Payment updated successfully.');

            return redirect()->to(route('loans.show', $installment->loan_id).'?tab=plan');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            Flash::error('Update failed: '.$e->getMessage());
        }

        return redirect()->back();
    }

    protected function userCanManageLoanPayments(): bool
    {
        $user = auth()->user();

        return user_can('loan_create')
            || user_can('loan_edit')
            || (bool) $user?->can('loans_create')
            || (bool) $user?->can('loans_edit');
    }

    /**
     * Payment rows for paid/partial installments on the plan schedule expand UI.
     *
     * @return array<int, list<object>>
     */
    protected function buildInstallmentPaymentsMap(Loan $loan): array
    {
        $targets = $loan->installments->filter(function (LoanInstallment $inst) {
            return in_array($inst->status, [
                LoanInstallment::STATUS_PAID,
                LoanInstallment::STATUS_PARTIAL,
            ], true);
        });

        if ($targets->isEmpty()) {
            return [];
        }

        $vouchersByInstallment = Vouchers::query()
            ->where('voucher_type', 'BL')
            ->whereIn('ref_id', $targets->pluck('id')->all())
            ->orderBy('trans_date')
            ->orderBy('id')
            ->get()
            ->groupBy('ref_id');

        $map = [];
        $bankCache = [];

        foreach ($targets as $installment) {
            $rows = collect($vouchersByInstallment->get($installment->id, collect()))
                ->map(function (Vouchers $voucher) use ($installment, &$bankCache) {
                    try {
                        $breakdown = $this->loanVoucherService->paymentBreakdown($voucher, $installment);
                    } catch (\Throwable $e) {
                        $breakdown = [
                            'principal' => 0,
                            'interest' => 0,
                            'late_charges' => 0,
                            'total' => (float) $voucher->amount,
                            'paying_bank_id' => null,
                        ];
                    }

                    $bankId = $breakdown['paying_bank_id'] ?? null;
                    if ($bankId && ! array_key_exists($bankId, $bankCache)) {
                        $bankCache[$bankId] = Banks::find($bankId)?->name ?? '—';
                    }

                    $voucherLabel = $voucher->formatted_id;
                    $voucherTypeLabel = \App\Helpers\General::VoucherType($voucher->voucher_type) ?: 'Bank Loan';

                    return (object) [
                        'voucher_id' => $voucher->id,
                        'voucher_label' => $voucherLabel,
                        'voucher_title' => $voucherTypeLabel.' #'.$voucherLabel,
                        'voucher_url' => route('vouchers.show', $voucher->id),
                        'edit_url' => route('loanInstallments.editPayment', [
                            'installmentId' => $installment->id,
                            'voucherId' => $voucher->id,
                        ]),
                        'date' => Carbon::parse($voucher->trans_date)->format('d M Y'),
                        'bank_name' => $bankId ? ($bankCache[$bankId] ?? '—') : '—',
                        'principal' => (float) $breakdown['principal'],
                        'interest' => (float) $breakdown['interest'],
                        'late_charges' => (float) $breakdown['late_charges'],
                        'total' => (float) $breakdown['total'],
                        'remarks' => (string) ($voucher->remarks ?? ''),
                    ];
                })
                ->values()
                ->all();

            $map[(int) $installment->id] = $rows;
        }

        return $map;
    }

    protected function formatAccountLabel($account, string $fallback): string
    {
        if (! $account) {
            return $fallback;
        }

        $name = trim((string) ($account->name ?: $fallback));
        $code = trim((string) ($account->account_code ?? ''));

        return $code !== '' ? $code.' - '.$name : $name;
    }

    protected function applyLoanPaymentExtras(Vouchers $voucher, Request $request, ?string $fallbackReference = null): void
    {
        $dirty = false;
        $reference = trim((string) $request->input('reference', ''));
        if ($reference !== '') {
            $voucher->reference_number = $reference;
            $dirty = true;
        } elseif (blank($voucher->reference_number) && filled($fallbackReference)) {
            $voucher->reference_number = $fallbackReference;
            $dirty = true;
        }

        if ($request->hasFile('attach_file')) {
            $oldPath = $voucher->attach_file ? (string) $voucher->attach_file : null;
            $stored = \App\Support\PublicStorageDisk::storeUploadedFile(
                $request->file('attach_file'),
                'vouchers'
            );
            $voucher->attach_file = $stored;
            $dirty = true;

            if ($oldPath && \App\Support\PublicStorageDisk::normalize($oldPath) !== \App\Support\PublicStorageDisk::normalize($stored)) {
                \App\Support\PublicStorageDisk::delete($oldPath);
            }
        }

        if ($dirty) {
            $voucher->save();
        }
    }

    public function regenerateScheduleAction(Request $request, $company_slug, $id)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (! $loan || ! $loan->isEditable()) {
            Flash::error('Schedule cannot be regenerated for this loan.');

            return redirect()->back();
        }

        try {
            DB::beginTransaction();
            $this->regenerateSchedule($loan);
            DB::commit();
            Flash::success('Installment schedule regenerated.');
        } catch (\Exception $e) {
            DB::rollBack();
            Flash::error($e->getMessage());
        }

        return redirect()->back();
    }

    public function files($company_slug, $id)
    {
        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            Flash::error('Loan not found');

            return redirect(route('loans.index'));
        }

        $files = CompanyQuery::table('files')->where('type', 'loan')->where('type_id', $id)->latest('id')->get();

        return view('loans.document', compact('files', 'loan'));
    }

    public function renameFile(Request $request, $company_slug, $id, $fileId)
    {
        if (! user_can('loan_edit')) {
            abort(403, 'Unauthorized action.');
        }

        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            return response()->json(['message' => 'Loan not found'], 404);
        }

        $validated = $request->validate([
            'file_name' => 'required|string|max:255',
        ]);

        $file = Files::where('type', 'loan')->where('type_id', $loan->id)->findOrFail($fileId);
        // Display label only — keep disk `file_name` so storage paths stay valid.
        $file->name = $validated['file_name'];
        $file->save();

        return response()->json(['success' => true, 'file_name' => $file->name]);
    }

    public function ledger($company_slug, $id, LedgerDataTable $ledgerDataTable)
    {
        $loan = $this->loanRepository->find($id);
        if (empty($loan)) {
            Flash::error('Loan not found');

            return redirect(route('loans.index'));
        }

        if (! $loan->account_id) {
            Flash::error('Ledger is available after the loan is disbursed.');

            return redirect()->route('loans.show', $loan->id);
        }

        $account_id = $loan->account_id;

        return $ledgerDataTable
            ->with(['account_id' => $account_id, 'ledger_context' => 'loan'])
            ->render('loans.ledger', compact('loan'));
    }

    protected function regenerateSchedule(Loan $loan): void
    {
        $schedule = $this->amortizationService->buildSchedule(
            (float) $loan->principal_amount,
            (float) $loan->interest_rate,
            (int) $loan->term_months,
            Carbon::parse($loan->first_payment_date),
            $loan->interest_calculation_method ?: Loan::INTEREST_REDUCING
        );

        $this->amortizationService->persistSchedule($loan, $schedule);
    }

    protected function markOverdueInstallments(): void
    {
        LoanInstallment::query()
            ->whereIn('status', [LoanInstallment::STATUS_PENDING, LoanInstallment::STATUS_PARTIAL])
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => LoanInstallment::STATUS_OVERDUE]);
    }

    protected function markOverdueInstallmentsForLoan(int $loanId): void
    {
        LoanInstallment::where('loan_id', $loanId)
            ->whereIn('status', [LoanInstallment::STATUS_PENDING, LoanInstallment::STATUS_PARTIAL])
            ->whereDate('due_date', '<', Carbon::today())
            ->update(['status' => LoanInstallment::STATUS_OVERDUE]);
    }

    protected function getTrashModelClass()
    {
        return Loan::class;
    }

    protected function getTrashConfig()
    {
        return [
            'name' => 'Loan',
            'module_key' => 'loans',
            'display_columns' => ['loan_number', 'bank_name', 'agreement_ref', 'status'],
            'trash_view' => 'loans.trash',
            'index_route' => 'loans.index',
        ];
    }

    protected function loanErrorResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message], 500);
        }
        Flash::error($message);

        return redirect()->back();
    }
}
