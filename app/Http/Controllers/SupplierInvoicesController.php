<?php

namespace App\Http\Controllers;

use App\DataTables\LedgerDataTable;
use App\Http\Requests\CreateSupplierInvoicesRequest;
use App\Http\Requests\UpdateSupplierInvoicesRequest;
use App\Models\Banks;
use App\Models\Items;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\SupplierInvoices;
use App\Models\Transactions;
use App\Repositories\SupplierInvoicesRepository;
use App\Services\Email\CompanyEmailBrandingService;
use App\Services\Supplier\SupplierInvoiceImportService;
use App\Support\CompanyQuery;
use App\Traits\GlobalPagination;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DB;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Storage;

class SupplierInvoicesController extends AppBaseController
{
    use GlobalPagination;

    /** @var SupplierInvoicesRepository */
    private $supplierInvoicesRepository;

    public function __construct(SupplierInvoicesRepository $supplierInvoicesRepo)
    {
        $this->supplierInvoicesRepository = $supplierInvoicesRepo;
        $this->middleware('permission:suppliers_invoices_view')->only('index', 'show', 'download');
        $this->middleware('permission:suppliers_invoices_create|suppliers_purchase_order_create')->only('create', 'store', 'import', 'importPreview');
        $this->middleware('permission:suppliers_invoices_edit|suppliers_purchase_order_edit')->only('edit', 'update');
        $this->middleware('permission:suppliers_invoices_delete|suppliers_purchase_order_delete')->only('destroy');
        $this->middleware('permission:suppliers_payments_view')->only('payments');
        $this->middleware('permission:suppliers_ledger_view')->only('ledger');
        $this->middleware('permission:email_create')->only('sendEmail');
    }

    /**
     * Display a listing of the SupplierInvoices.
     */
    public function index(Request $request)
    {
        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = SupplierInvoices::query()
            ->where('is_invoice', true)
            ->with(['supplier', 'garage'])
            ->orderBy('id', 'asc');

        $query->whereHas('supplier');
        if ($request->filled('garage_id')) {
            $query->where('garage_id', $request->garage_id);
        }
        if ($request->filled('inv_id')) {
            $query->where('inv_id', 'like', '%'.$request->inv_id.'%');
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('inv_date_from')) {
            try {
                $fromDate = Carbon::parse($request->inv_date_from)->startOfDay();
                $query->whereDate('inv_date', '>=', $fromDate);
            } catch (\Throwable $e) {
                // ignore invalid date
            }
        }
        if ($request->filled('inv_date_to')) {
            try {
                $toDate = Carbon::parse($request->inv_date_to)->endOfDay();
                $query->whereDate('inv_date', '<=', $toDate);
            } catch (\Throwable $e) {
                // ignore invalid date
            }
        }
        if ($request->filled('billing_month')) {
            $billingMonth = Carbon::parse($request->billing_month);
            $query->whereYear('billing_month', $billingMonth->year)
                ->whereMonth('billing_month', $billingMonth->month);
        }
        if ($request->filled('quick_search')) {
            $term = '%'.trim((string) $request->quick_search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('inv_id', 'like', $term)
                    ->orWhere('descriptions', 'like', $term)
                    ->orWhere('total_amount', 'like', $term)
                    ->orWhereHas('supplier', function ($sq) use ($term) {
                        $sq->where('name', 'like', $term)
                            ->orWhere('company_name', 'like', $term);
                    })
                    ->orWhereHas('garage', function ($gq) use ($term) {
                        $gq->where('name', 'like', $term);
                    });
            });
        }

        $data = $this->applyPagination($query, $paginationParams);
        if ($request->ajax()) {
            $tableData = view('supplier_invoices.invoice_table', [
                'data' => $data,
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

        return view('supplier_invoices.index', [
            'data' => $data,
            'hideModuleTopBarSlider' => true,
        ]);
    }

    /**
     * Show the form for creating a new SupplierInvoices.
     */
    public function create()
    {
        $suppliers = Supplier::where('status', 1)->get();
        $type = request()->input('order') ? 'order' : 'invoice';

        return view('supplier_invoices.create', compact('suppliers', 'type'));
    }

    /**
     * Store a newly created SupplierInvoices in storage.
     */
    public function store(CreateSupplierInvoicesRequest $request)
    {
        if ($request->type == 'order') {
            $request['is_order'] = true;
        } else {
            $request['is_invoice'] = true;
        }
        $result = $this->supplierInvoicesRepository->record($request);
        if ($result['success']) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Supplier Invoice Created Successfully', 'reload' => true], 200);
            }
            Flash::success('Supplier Invoice Created Successfully');

            return redirect()->back();
        } else {
            if ($request->ajax()) {
                return response()->json(['message' => 'Error: '.$result['error']], 500);
            }
            Flash::error('Error: '.$result['error']);

            return redirect()->back();
        }

    }

    /**
     * Display the specified SupplierInvoices.
     */
    public function show($company_slug, $id)
    {
        $supplierInvoice = $this->supplierInvoicesRepository->find($id);

        if (empty($supplierInvoice)) {
            Flash::error('Supplier Invoice not found');

            return redirect(route('supplier_invoices.index'));
        }
        $supplierInvoice->load(['supplier', 'garage', 'createdBy', 'updatedBy', 'items.item']);

        if (request()->input('order')) {
            return view('supplier_invoices.showOrder')->with('supplierInvoice', $supplierInvoice);
        } else {
            return view('supplier_invoices.show')->with('supplierInvoice', $supplierInvoice);
        }
    }

    public function download($company_slug, $id)
    {
        $supplierInvoice = $this->supplierInvoicesRepository->find($id);
        if (empty($supplierInvoice)) {
            abort(404, 'Supplier Invoice not found');
        }

        $supplierInvoice->load(['supplier', 'garage', 'createdBy', 'updatedBy', 'items.item']);
        $invoiceNumber = $supplierInvoice->inv_id
            ?? $supplierInvoice->invoice_number
            ?? ('SI-' . str_pad((string) $supplierInvoice->id, 6, '0', STR_PAD_LEFT));
        $isOrder = (bool) request()->input('order') || (bool) ($supplierInvoice->is_order && ! $supplierInvoice->is_invoice);
        $view = $isOrder ? 'supplier_invoices.showOrder' : 'supplier_invoices.show';
        $filename = ($isOrder ? 'Purchase-Order-' : 'Supplier-Invoice-') . $invoiceNumber . '.pdf';

        return \App\Support\InvoicePdf::download(
            $view,
            ['supplierInvoice' => $supplierInvoice, 'isPdf' => true],
            $filename
        );
    }

    /**
     * Show the form for editing the specified SupplierInvoices.
     */
    public function edit($company_slug, $id)
    {
        $invoice = SupplierInvoices::with(['items', 'inventoryPurchases'])->find($id);

        if (! $invoice) {
            Flash::error('Supplier Invoice not found');

            return redirect(route('supplierInvoices.index'));
        }
        $type = request()->input('order') ? 'order' : 'invoice';
        $suppliers = Supplier::where('status', 1)->get();

        //  $itemsWithPrices = Items::select('id', 'price')->get()->pluck('price', 'id');

        // if (!$invoice) {
        //     Flash::error('Supplier Invoice not found');
        //     return redirect(route('supplier_invoices.index'));
        // }

        return view('supplier_invoices.edit', compact('suppliers', 'type', 'invoice'));
    }

    /**
     * Update the specified SupplierInvoices in storage.
     */
    public function update($company_slug, $id, UpdateSupplierInvoicesRequest $request)
    {
        // Try to find the invoice first
        $supplierInvoice = $this->supplierInvoicesRepository->find($id);

        if (empty($supplierInvoice)) {
            Flash::error('Supplier Invoice not found');

            return redirect()->back();
        }
        if ($request->type == 'order') {
            $request['is_order'] = true;
        } else {
            $request['is_invoice'] = true;
        }
        // Call the repository method to update the invoice and related data
        $result = $this->supplierInvoicesRepository->record($request, $id);

        if ($result['success']) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Record Updated Successfully', 'reload' => true], 200);
            }
            Flash::success('Record Updated Successfully');

            return redirect()->back();
        } else {
            if ($request->ajax()) {
                return response()->json(['message' => 'Error: '.$result['error']], 500);
            }
            Flash::error('Error: '.$result['error']);

            return redirect()->back();
        }
    }

    /**
     * Remove the specified SupplierInvoices from storage.
     *
     * @throws \Exception
     */
    public function destroy(Request $request, $company_slug, $id)
    {
        $supplierInvoice = $this->supplierInvoicesRepository->find($id);

        if (empty($supplierInvoice)) {
            Flash::error('Supplier Invoice not found');

            return redirect(route('supplierInvoices.index'));
        }
        $payment = Payment::where('payee_account_id', $supplierInvoice->supplier->account_id)
            ->where('reference', 'like', '%'.$supplierInvoice->inv_id.'%')
            ->exists();
        if ($payment) {
            return response()->json([
                'message' => 'Cannot Delete Invoice. Payment has already been Made',
            ], 500);
        }

        if ($supplierInvoice->usedInventoryBlocksDeletion()) {
            return response()->json([
                'message' => 'Cannot delete Invoice. Inventory from this Purchase has already been used and cannot be moved to other stock in the same garage.',
            ], 500);
        }

        try {
            $supplierInvoice->delete();

            if (request()->attributes->get('delete_approval_created')) {
                if ($request->ajax()) {
                    return delete_json_response(
                        'Supplier invoice',
                        route('settings-panel.trash.index') . '?module=supplier_invoices'
                    );
                }
                Flash::success(delete_outcome_message(
                    'Supplier invoice',
                    route('settings-panel.trash.index') . '?module=supplier_invoices'
                ));

                return redirect()->back();
            }

            DB::beginTransaction();
            $supplierInvoice->finalizeSoftDeletion(auth()->id());
            DB::commit();

            if ($request->ajax()) {
                return delete_json_response(
                    'Supplier invoice',
                    route('settings-panel.trash.index') . '?module=supplier_invoices'
                );
            }
            Flash::success(delete_outcome_message(
                'Supplier invoice',
                route('settings-panel.trash.index') . '?module=supplier_invoices'
            ));

            return redirect()->back();
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (method_exists($supplierInvoice, 'trashed') && $supplierInvoice->trashed()) {
                $supplierInvoice->restore();
            }
            \Log::error("Error deleting Supplier Invoice ID: {$id} - ".$e->getMessage());
            if ($request->ajax()) {
                return response()->json(['message' => 'Error: '.$e->getMessage()], 500);
            }
            Flash::error('Error deleting Supplier Invoice: '.$e->getMessage());

            return redirect()->back();
        }
    }

    /**
     * Recalculate ledger entries after deletion
     * This ensures ledger integrity without deleting all entries
     */
    private function recalculateLedgerAfterDeletion($accountId, $billingMonth)
    {
        // Delete only the ledger entry for this specific billing month
        CompanyQuery::table('ledger_entries')
            ->where('account_id', $accountId)
            ->where('billing_month', $billingMonth)
            ->delete();

        // Get the last ledger entry before this billing month
        $lastLedger = CompanyQuery::table('ledger_entries')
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
            CompanyQuery::insert('ledger_entries', [
                'account_id' => $accountId,
                'billing_month' => $billingMonth,
                'opening_balance' => $openingBalance,
                'debit_balance' => $debitTotal,
                'credit_balance' => $creditTotal,
                'closing_balance' => $closingBalance,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        \Log::info("Recalculated ledger for account {$accountId} and billing month {$billingMonth}");
    }

    /**
     * Full-page supplier invoice import (JV-style: upload → preview → commit).
     */
    public function import(Request $request, SupplierInvoiceImportService $service)
    {
        if ($request->isMethod('post')) {
            $wantsJson = $request->ajax() || $request->wantsJson();

            $request->validate([
                'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:51200',
            ], [
                'file.required' => 'Excel / CSV file is required',
            ]);

            try {
                $preview = $service->preview($request->file('file'));
                $blocking = $service->blockingErrors($preview);
                if ($blocking !== [] || (int) ($preview['counts']['err'] ?? 0) > 0) {
                    $summary = [
                        'created' => 0,
                        'skipped' => (int) ($preview['counts']['invoices'] ?? 0),
                        'errors' => $blocking,
                        'counts' => $preview['counts'],
                        'filename' => $request->file('file')->getClientOriginalName(),
                        'blocked' => true,
                    ];
                    if ($wantsJson) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Import blocked. Fix all errors before uploading.',
                            'summary' => $summary,
                        ], 422);
                    }

                    return redirect()
                        ->route('supplier_invoices.import')
                        ->with('si_import_summary', $summary)
                        ->with('error', 'Import blocked. Fix all errors before uploading.');
                }

                $result = $service->commit($preview['rows']);
                $summary = [
                    'created' => $result['created'],
                    'skipped' => $result['skipped'],
                    'errors' => $result['errors'],
                    'counts' => $preview['counts'],
                    'filename' => $request->file('file')->getClientOriginalName(),
                    'blocked' => ! empty($result['blocked']),
                ];

                if (! empty($result['blocked']) || $result['created'] === 0) {
                    if ($wantsJson) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Import blocked. No invoices were uploaded. Fix the file errors and try again.',
                            'summary' => $summary,
                        ], 422);
                    }

                    return redirect()
                        ->route('supplier_invoices.import')
                        ->with('si_import_summary', $summary)
                        ->with('error', 'Import blocked. No invoices were uploaded. Fix the file errors and try again.');
                }

                $okMsg = 'Imported '.$result['created'].' supplier invoice'.($result['created'] === 1 ? '' : 's').' successfully.';
                if ($wantsJson) {
                    return response()->json([
                        'success' => true,
                        'message' => $okMsg,
                        'summary' => $summary,
                        'redirect' => route('supplier_invoices.index'),
                    ]);
                }

                Flash::success($okMsg);

                return redirect()->route('supplier_invoices.index')->with('si_import_summary', $summary);
            } catch (\Throwable $e) {
                \Log::error('Supplier invoice import failed: '.$e->getMessage());

                if ($wantsJson) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Could not import this file: '.$e->getMessage(),
                    ], 500);
                }

                return redirect()
                    ->route('supplier_invoices.import')
                    ->with('error', 'Could not import this file: '.$e->getMessage());
            }
        }

        $summary = session('si_import_summary');
        $samplePath = null;
        foreach ([
            'sample/supplier_invoice_sample_new.xlsx',
            'sample/supplier_invoice_sample.xlsx',
        ] as $rel) {
            $full = public_path($rel);
            if (is_file($full)) {
                $samplePath = $full;
                break;
            }
        }
        $sampleUrl = $samplePath
            ? asset('sample/'.basename($samplePath)).'?v='.(@filemtime($samplePath) ?: time())
            : asset('sample/supplier_invoice_sample.xlsx');
        $backUrl = route('supplier_invoices.index');
        $formAction = route('supplier_invoices.import');
        $previewUrl = route('supplier_invoices.import.preview');

        return view('supplier_invoices.import_page', compact(
            'summary',
            'sampleUrl',
            'backUrl',
            'formAction',
            'previewUrl'
        ));
    }

    /**
     * AJAX preview for supplier invoice import page (no DB writes).
     */
    public function importPreview(Request $request, SupplierInvoiceImportService $service)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:51200',
        ]);

        try {
            $result = $service->preview($request->file('file'));
            $blocking = $service->blockingErrors($result);
            $canImport = $blocking === []
                && (int) ($result['counts']['err'] ?? 0) === 0
                && (int) ($result['counts']['ok'] ?? 0) > 0
                && (int) ($result['counts']['lines'] ?? 0) > 0;

            return response()->json([
                'success' => true,
                'rows' => $result['rows'],
                'invoices' => $result['invoices'],
                'counts' => $result['counts'],
                'blocking_errors' => $blocking,
                'can_import' => $canImport,
                'filename' => $request->file('file')->getClientOriginalName(),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Supplier invoice import preview failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not read this file',
            ], 422);
        }
    }

    /**
     * Send Supplier Invoice email with attached PDF.
     */
    public function sendEmail($company_slug, $id, Request $request)
    {
        if ($request->isMethod('post')) {
            $brandingService = app(CompanyEmailBrandingService::class);
            $data = $brandingService->mergeIntoMailData([
                'html' => $request->email_message,
            ]);

            $res = SupplierInvoices::with(['supplierInv_item'])->where('id', $id)->get();
            $pdf = Pdf::loadView('invoices.supplier_invoices.show', ['res' => $res])
                ->setPaper('a4', 'portrait');

            Mail::send('emails.general', $data, function ($message) use ($request, $pdf) {
                $message->to([$request->email_to]);
                $message->subject($request->email_subject);
                $message->attachData($pdf->output(), $request->email_subject.'.pdf');
                $message->priority(3);
            });
        }

        $invoice = SupplierInvoices::find($id);

        return view('supplier_invoices.send_email', compact('invoice'));
    }

    public function ledger()
    {
        return (new LedgerDataTable('supplier'))->render('supplier.ledger');
    }

    public function purchaseOrders(Request $request)
    {
        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = SupplierInvoices::query()
            ->where('is_order', true)
            ->with(['supplier', 'garage', 'createdBy'])
            ->orderBy('id', 'asc');

        $query->whereHas('supplier');
        if ($request->filled('garage_id')) {
            $query->where('garage_id', $request->garage_id);
        }
        if ($request->filled('inv_id')) {
            $query->where('inv_id', 'like', '%'.$request->inv_id.'%');
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('inv_date_from')) {
            try {
                $fromDate = Carbon::parse($request->inv_date_from)->startOfDay();
                $query->whereDate('order_date', '>=', $fromDate);
            } catch (\Throwable $e) {
                // ignore invalid date
            }
        }
        if ($request->filled('inv_date_to')) {
            try {
                $toDate = Carbon::parse($request->inv_date_to)->endOfDay();
                $query->whereDate('order_date', '<=', $toDate);
            } catch (\Throwable $e) {
                // ignore invalid date
            }
        }
        if ($request->filled('billing_month')) {
            $billingMonth = Carbon::parse($request->billing_month);
            $query->whereYear('billing_month', $billingMonth->year)
                ->whereMonth('billing_month', $billingMonth->month);
        }
        if ($request->filled('quick_search')) {
            $term = '%'.trim((string) $request->quick_search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('inv_id', 'like', $term)
                    ->orWhere('descriptions', 'like', $term)
                    ->orWhere('total_amount', 'like', $term)
                    ->orWhereHas('supplier', function ($sq) use ($term) {
                        $sq->where('name', 'like', $term)
                            ->orWhere('company_name', 'like', $term);
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term);
                    });
            });
        }

        $data = $this->applyPagination($query, $paginationParams);
        if ($request->ajax()) {
            $tableData = view('supplier_invoices.order_table', [
                'data' => $data,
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

        return view('supplier_invoices.orderIndex', [
            'data' => $data,
            'hideModuleTopBarSlider' => true,
        ]);
    }

    public function payments(Request $request)
    {
        $suppliers = Supplier::query()
            ->whereNotNull('account_id')
            ->get(['id', 'name', 'account_id', 'status']);

        $accountIds = $suppliers->pluck('account_id')->filter()->unique()->values()->all();

        if (empty($accountIds)) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No suppliers found',
                ], 404);
            }
            Flash::error('No Suppliers found');

            return redirect()->back();
        }

        $paginationParams = $this->getPaginationParams($request, $this->getDefaultPerPage());
        $query = Payment::query()
            ->with(['payeeAccount', 'voucher', 'bank.account'])
            ->latest('date_of_payment')
            ->whereIn('payee_account_id', $accountIds)
            ->applyListFilters($request);

        if ($request->filled('supplier_id')) {
            $supplierAccountId = $suppliers
                ->firstWhere('id', (int) $request->input('supplier_id'))
                ?->account_id;
            if ($supplierAccountId) {
                $query->where('payee_account_id', $supplierAccountId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $data = $this->applyPagination($query, $paginationParams);
        $banks = Banks::active()->get();

        if ($request->ajax()) {
            $tableData = view('supplier.payments_table', [
                'data' => $data,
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

        return view('supplier.payments', [
            'data' => $data,
            'banks' => $banks,
            'hideModuleTopBarSlider' => true,
        ]);
    }
}
