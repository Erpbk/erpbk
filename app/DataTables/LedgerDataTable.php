<?php

namespace App\DataTables;

use App\Helpers\Common;
use App\Models\Accounts;
use App\Models\BikeMaintenance;
use App\Models\CustomerInvoices;
use App\Models\EmployeeInvoices;
use App\Models\FuelData;
use App\Models\RtaFines;
use App\Models\salik;
use App\Models\SupplierInvoices;
use App\Models\Transactions;
use App\Models\VatReturn;
use App\Models\Vouchers;
use App\Services\DeleteRequestService;
use App\Support\CompanyQuery;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Services\DataTable;

class LedgerDataTable extends DataTable
{
    /**
     * Build DataTable class.
     */
    public function dataTable($query)
    {
        if (request()->has('action')) {
            @ini_set('memory_limit', '1024M');
            @set_time_limit(0);
        }
        $transactions = $query->get();
        $openingBalance = $this->getOpeningBalance();

        // Batch pending-deletion lookup for visible txs + vouchers (one reverse-map build).
        $pendingTxRequestIds = DeleteRequestService::pendingRequestIdsForIds(
            Transactions::class,
            $transactions->pluck('id')->map(fn ($id) => (int) $id)->all()
        );
        $voucherIds = $transactions->pluck('voucher.id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $pendingVoucherRequestIds = DeleteRequestService::pendingRequestIdsForIds(
            Vouchers::class,
            $voucherIds
        );

        $data = [];
        $runningBalance = $openingBalance;
        $totalDebit = 0;
        $totalCredit = 0;

        $isProfileLedger = $this->usesProfileLedgerUi();

        // Add Balance Forward row at the top
        $data[] = [
            'date' => '',
            'account_name' => '',
            'reference_number' => '',
            'billing_month' => '',
            'voucher' => '',
            'narration' => '<b>Balance Forward</b>',
            'debit' => '',
            'credit' => '',
            'balance' => $isProfileLedger
                ? '<b>' . number_format($openingBalance, 2) . '</b>'
                : number_format($openingBalance, 2),
            'DT_RowClass' => $isProfileLedger ? $this->profileLedgerForwardClass() : '',
        ];

        // Process transactions and maintain running balance
        foreach ($transactions as $row) {

            $runningBalance += $row->debit - $row->credit;
            $totalDebit += $row->debit;
            $totalCredit += $row->credit;

            $view_file = '';
            $voucher_ID = '';
            $voucher_text = '';
            if ($row->reference_type == 'RTA' || $row->reference_type == 'RTA FINE' || $row->reference_type == 'RTA_FINE') {
                // Charge entries have no voucher — file lives on rta_fines.attachment_path.
                // Payment (RTA) may also have voucher.attach_file / fine.attachment.
                $fineFile = null;
                if (! empty($row->voucher?->attach_file)) {
                    $fineFile = $row->voucher->attach_file;
                } else {
                    $fine = RtaFines::find($row->reference_id);
                    if ($fine) {
                        $fineFile = $fine->attachment ?: $fine->attachment_path;
                    }
                }
                if ($fineFile) {
                    $view_file = '  <a href="' . storage_url($fineFile) . '" class="no-print" target="_blank">View File</a>';
                }
            } elseif (isset($row->voucher->attach_file)) {
                if (in_array($row->reference_type, ['LV', 'LE', 'VR'], true)) {
                    $view_file = '  <a href="' . url('storage/' . $row->voucher->attach_file) . '" class="no-print"  target="_blank">View File</a>';
                } else {
                    $view_file = '  <a href="' . url('storage/vouchers/' . $row->voucher->attach_file) . '" class="no-print"  target="_blank">View File</a>';
                }
            }
            if ($row->reference_type == 'Voucher') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'RTA') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'RTA FINE' || $row->reference_type == 'RTA_FINE') {
                $voucher_ID = 'RTA FINE';
                $voucher_text = '<a href="javascript:void(0);" data-action="' . route('rtaFines.show', $row->reference_id) . '" class="show-modal-right" >' . $voucher_ID . '</a>';
            }
            if (in_array($row->reference_type, ['LV', 'LE', 'VL', 'IL', 'FAV', 'FDV', 'BL', 'VR'], true)) {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'INC') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'PN') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'PAY') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'COD') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if (in_array($row->reference_type, ['Salik Voucher', 'Salik Payment'], true)) {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'salik') {
                $salikRecord = salik::find($row->reference_id);
                // Soft-deleted trip may still be the ledger reference_id until invoice is rebuilt.
                if (! $salikRecord) {
                    $trashedSalik = salik::withTrashed()->find($row->reference_id);
                    if ($trashedSalik && $trashedSalik->billing_month) {
                        $fallbackQuery = salik::query();
                        if ($trashedSalik->rider_id) {
                            $fallbackQuery->where('rider_id', $trashedSalik->rider_id);
                        } elseif ($trashedSalik->rental_company_id) {
                            $fallbackQuery->where('rental_company_id', $trashedSalik->rental_company_id)
                                ->whereNull('rider_id');
                        }
                        salik::applyBillingMonthFilter(
                            $fallbackQuery,
                            salik::normalizeBillingMonth($trashedSalik->billing_month)
                        );
                        $salikRecord = $fallbackQuery->first();
                    }
                }
                if ($salikRecord && $salikRecord->billing_month && ($salikRecord->rider_id || $salikRecord->rental_company_id)) {
                    $voucher_ID = $salikRecord->inv_id ?? 'SLK-' . str_pad($salikRecord->id, 4, '0', STR_PAD_LEFT);
                    $billingMonth = Carbon::parse($salikRecord->billing_month)->format('Y-m');
                    if ($salikRecord->rider_id) {
                        $invoiceUrl = route('salik.rider_monthly_summary', [$salikRecord->rider_id, $billingMonth]);
                    } else {
                        $invoiceUrl = route('salik.company_monthly_summary', [$salikRecord->rental_company_id, $billingMonth]);
                    }
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . $invoiceUrl . '" class="no-print show-modal-right" data-size="xl" data-title="Salik Invoice ' . $voucher_ID . '">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">Salik invoice not found</span>';
                }
            }
            if ($row->reference_type == 'VC') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'AL') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'Invoice') {
                $invoice_ID = $row->reference_id;
                $voucher_text = '<a href="javascript:void(0);" data-action="' . route('riderInvoices.show', $invoice_ID) . '" data-size="xl" class="no-print show-modal-right">RINV-' . str_pad((string) $invoice_ID, 4, '0', STR_PAD_LEFT) . '</a>';
            }
            if ($row->reference_type == 'RiderInvoice') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'PV') {
                $vouchers = CompanyQuery::table('vouchers')->where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'Bike Maintenance') {
                $maintenance = BikeMaintenance::where('id', $row->reference_id)->first();
                if ($maintenance) {
                    $voucher_ID = 'MA-' . $maintenance->id;
                    $voucher_text = '<a href="' . route('bike-maintenance.invoice', $maintenance) . '" target="_blank" class="no-print" >' . $voucher_ID . '</a>';
                    if ($maintenance->attachment) {
                        $view_file = '  <a href="' . storage_url($maintenance->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'MA-' . ($row->reference_id ?? '?');
                    $voucher_text = '<span class="text-danger">Maintenance record not found</span>';
                }
            }
            if ($row->reference_type == 'CI') {
                $invoice = CustomerInvoices::where('id', $row->reference_id)->first();
                if ($invoice) {
                    $voucher_ID = $invoice->invoice_number;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('customer_invoices.show', $invoice->id) . '" data-size="xl" class="no-print show-modal-right">' . e($voucher_ID) . '</a>';
                    if ($invoice->attachment) {
                        $view_file = '  <a href="' . storage_url($invoice->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'CI-' . ($row->reference_id ?? '?');
                    $voucher_text = '<span class="text-danger">Customer invoice not found</span>';
                }
            }
            if ($row->reference_type == 'SUP') {
                $invoice = SupplierInvoices::where('id', $row->reference_id)->first();
                if ($invoice) {
                    $voucher_ID = $invoice->invoice_number;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('supplierInvoices.show', $invoice->id) . '" data-size="xl" class="no-print show-modal-right">' . e($voucher_ID) . '</a>';
                    if ($invoice->attachment) {
                        $view_file = '  <a href="' . storage_url($invoice->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'SUP' . ($row->reference_id ?? '?');
                    $voucher_text = '<span class="text-danger">Supplier invoice not found</span>';
                }
            }
            if ($row->reference_type == 'SimInvoice') {
                $invoice = CompanyQuery::table('sim_invoices')->where('id', $row->reference_id)->first();
                if ($invoice) {
                    $voucher_ID = $invoice->invoice_number;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('simInvoices.show', $invoice->id) . '" data-size="xl" class="no-print show-modal-right">' . e($voucher_ID) . '</a>';
                    if ($invoice->attachment) {
                        $view_file = '  <a href="' . storage_url($invoice->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'SIM-' . ($row->reference_id ?? '?');
                    $voucher_text = '<span class="text-danger">SIM invoice not found</span>';
                }
            }
            if ($row->reference_type == 'EmployeeInvoice') {
                $invoice = EmployeeInvoices::where('id', $row->reference_id)->first();
                if ($invoice) {
                    $voucher_ID = $invoice->invoice_number;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('employeeInvoices.show', $invoice->id) . '" data-size="xl" class="no-print show-modal-right">' . $voucher_ID . '</a>';
                    if ($invoice->attachment) {
                        $view_file = '  <a href="' . storage_url($invoice->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'EMP_INV' . (str_pad($row->reference_id, 4, '0', STR_PAD_LEFT) ?? '?');
                    $voucher_text = '<span class="text-danger">Employee invoice not found</span>';
                }
            }
            if ($row->reference_type === VatReturn::LEDGER_REFERENCE_TYPE) {
                $vatReturn = VatReturn::find($row->reference_id);
                if ($vatReturn) {
                    $voucher_ID = $vatReturn->invoice_number;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('vat.returns.show', $vatReturn) . '" data-size="xl" data-title="VAT Return ' . e($voucher_ID) . '" class="no-print show-modal-right">' . e($voucher_ID) . '</a>';
                } else {
                    $voucher_ID = 'VTR-'.str_pad((string) ($row->reference_id ?? 0), 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<span class="text-danger">VAT return not found</span>';
                }
            }
            if ($row->reference_type == 'fuel') {
                $invoice = FuelData::find($row->reference_id);
                if ($invoice) {
                    $voucher_ID = $invoice->inv_id;
                    $voucher_text = '<a href="javascript:void(0);" data-action="' . route('fuel_data.show', $invoice->id) . '" data-size="xl" class="no-print show-modal-right">' . $voucher_ID . '</a>';
                    if ($invoice->attachment) {
                        $view_file = '  <a href="' . storage_url($invoice->attachment) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_ID = 'Fuel' . ($row->reference_id ?? '?');
                    $voucher_text = '<span class="text-danger">fuel invoice not found</span>';
                }
            }
            if ($row->reference_type == 'PV') {
                $vouchers = Vouchers::where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                    if ($vouchers->attach_file) {
                        $view_file = '  <a href="' . storage_url($vouchers->attach_file) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'RV') {
                $vouchers = Vouchers::where('trans_code', $row->trans_code)->first();
                if ($vouchers) {
                    $voucher_ID = $vouchers->voucher_type . '-' . str_pad($vouchers->id, 4, '0', STR_PAD_LEFT);
                    $voucher_text = '<a href="javascript:void(0);" data-title="Voucher # ' . $voucher_ID . '" data-action="' . route('vouchers.show', $vouchers->id) . '" class="no-print text-primary show-voucher-panel" data-collapse-sidebar="1">' . $voucher_ID . '</a>';
                    if ($vouchers->attach_file) {
                        $view_file = '  <a href="' . storage_url($vouchers->attach_file) . '" class="no-print"  target="_blank">View File</a>';
                    }
                } else {
                    $voucher_text = '<span class="text-danger">No Voucher Found</span>';
                }
            }
            if ($row->reference_type == 'LeasingCompanyInvoice') {
                $invoice_ID = $row->reference_id;
                $voucher_text = '<a href="javascript:void(0);" data-action="' . route('leasingCompanyInvoices.show', $invoice_ID) . '" data-size="xl" class="no-print show-modal-right">LI-' . str_pad($invoice_ID, 4, '0', STR_PAD_LEFT) . '</a>';
            }
            if ($row->reference_type == 'LeasingCompanyBillingInvoice' || $row->reference_type == 'Rental Invoice') {
                $invoice_ID = $row->reference_id;
                $voucher_text = '<a href="javascript:void(0);" data-action="' . route('leasingCompanyBillingInvoices.show', $invoice_ID) . '" data-size="xl" class="no-print show-modal-right">RBI-' . str_pad($invoice_ID, 4, '0', STR_PAD_LEFT) . '</a>';
            }
            $month = $row->billing_month
                ? "<span style='white-space: nowrap;'>" . date('M-Y', strtotime((string) $row->billing_month)) . '</span>'
                : '';
            if ($row->reference_type == 'RTA' || $row->reference_type == 'RTA FINE' || $row->reference_type == 'RTA_FINE') {
                // Ticket / bike / trip date are already in the stored narration.
                $naration = $row->narration . ($view_file !== '' ? ' ' . $view_file : '');
            } elseif ($row->reference_type == 'LV') {
                $visaex = CompanyQuery::table('visa_expenses')->where('id', $row->reference_id)->first();
                if ($visaex) {
                    $personName = $this->resolveVisaOrLicensePersonName($visaex);
                    if ($personName) {
                        $naration = 'Paid to <b>' . $personName . ' </b>' . $visaex->visa_status . ' Charges ' . $visaex->date . $view_file;
                    } else {
                        $naration = $row->narration . ' (Rider not found) ' . $view_file;
                    }
                } else {
                    $naration = $row->narration . ' (Visa expense not found) ' . $view_file;
                }
            } elseif ($row->reference_type == 'LE') {
                $licenseex = CompanyQuery::table('license_expenses')->where('id', $row->reference_id)->first();
                if ($licenseex) {
                    $personName = $this->resolveVisaOrLicensePersonName($licenseex);
                    if ($personName) {
                        $naration = 'Paid to <b>' . $personName . ' </b>' . $licenseex->license_status . ' Charges ' . $licenseex->date . $view_file;
                    } else {
                        $naration = $row->narration . ' (Rider not found) ' . $view_file;
                    }
                } else {
                    $naration = $row->narration . ' (License expense not found) ' . $view_file;
                }
            } elseif ($row->reference_type == 'BL') {
                $loan = CompanyQuery::table('loans')->where('id', $row->reference_id)->first();
                if (! $loan) {
                    $installment = CompanyQuery::table('loan_installments')->where('id', $row->reference_id)->first();
                    if ($installment) {
                        $loan = CompanyQuery::table('loans')->where('id', $installment->loan_id)->first();
                    }
                }
                if ($loan) {
                    $loanLabel = $loan->loan_number ?? ('Loan #'.$loan->id);
                    $naration = $row->narration.' — <a href="'.route('loans.show', $loan->id).'" class="no-print">'.$loanLabel.'</a>'.$view_file;
                } else {
                    $naration = $row->narration.$view_file;
                }
            } elseif ($row->reference_type == 'IL') {
                $assignment = CompanyQuery::table('rider_inventory_assignments')->where('id', $row->reference_id)->first();
                if ($assignment) {
                    $item = CompanyQuery::table('rider_inventory_items')->where('id', $assignment->inventory_item_id)->first();
                    $rider = CompanyQuery::table('riders')->where('id', $assignment->rider_id)->first();
                    $itemName = $item->name ?? 'Inventory Item';
                    $riderName = $rider->name ?? 'Rider';
                    $naration = 'Inventory loss: <b>' . $itemName . '</b> charged to <b>' . $riderName . '</b>' . $view_file;
                } else {
                    $naration = $row->narration . ' (Inventory assignment not found) ' . $view_file;
                }
            } else {
                $naration = $row->narration . ', ' . $view_file;
            }
            $reference = '-';
            if ($row->voucher) {
                $reference = $row->voucher->reference_number ?? '-';
            }
            $accountCode = $row->account ? ($row->account->account_code ?? 'N/A') : 'N/A';
            $accountName = $row->account ? ($row->account->name ?? 'N/A') : 'N/A';

            $pendingRequestId = $pendingTxRequestIds[(int) $row->id]
                ?? ($row->voucher ? ($pendingVoucherRequestIds[(int) $row->voucher->id] ?? null) : null);
            if ($pendingRequestId) {
                $naration .= ' <span class="badge bg-warning text-dark pending-deletion-badge" title="Linked to pending delete request #'
                    . (int) $pendingRequestId . '"><i class="ti ti-lock me-1"></i>Pending Deletion</span>';
            }

            $data[] = [
                'date' => "<span style='white-space: nowrap;'>" . Common::DateFormat($row->trans_date) . '</span>',
                'account_name' => $accountCode . '-' . $accountName,
                'reference_number' => $reference,
                'billing_month' => $month,
                'voucher' => $voucher_text,
                'narration' => $naration,
                'debit' => number_format($row->debit, 2),
                'credit' => number_format($row->credit, 2),
                'balance' => $isProfileLedger
                    ? '<b>' . number_format($runningBalance, 2) . '</b>'
                    : number_format($runningBalance, 2),
            ];
        }
        // Profile ledgers (rider/loan/bank) show Total in a fixed bar under the table.
        // Other ledgers keep Total as the final data row.
        if (! $isProfileLedger) {
            $data[] = [
                'date' => '',
                'account_name' => '',
                'reference_number' => '',
                'billing_month' => '',
                'voucher' => '',
                'narration' => '<b>Total</b>',
                'debit' => '<b>' . number_format($totalDebit, 2) . '</b>',
                'credit' => '<b>' . number_format($totalCredit, 2) . '</b>',
                'balance' => '<b>' . number_format($runningBalance, 2) . '</b>',
                'DT_RowClass' => '',
            ];
        }

        return datatables()
            ->of($data)
            ->rawColumns(['date', 'debit', 'credit', 'balance', 'narration', 'voucher', 'billing_month'])
            ->with([
                'ledger_total_debit' => number_format($totalDebit, 2),
                'ledger_total_credit' => number_format($totalCredit, 2),
                'ledger_closing_balance' => number_format($runningBalance, 2),
            ]);
    }

    /**
     * Get query source of dataTable.
     */
    public function query(Transactions $model)
    {
        $query = $model->newQuery()->with(['account', 'voucher']);

        if (request('account')) {
            $query->where('account_id', request('account'));
        }
        if (! empty($this->account_id ?? null)) {
            $query->where('account_id', $this->account_id);
        }

        if (request('month') && ! request('from_date') && ! request('to_date')) {
            $query->where('billing_month', request('month') . '-01');
        }

        if (request('from_date') || request('to_date')) {
            if (request('from_date')) {
                $query->where('trans_date', '>=', request('from_date'));
            }
            if (request('to_date')) {
                $query->where('trans_date', '<=', request('to_date'));
            }
        }

        $query = $query->orderBy('billing_month', 'ASC')->orderBy('trans_date', 'ASC');

        return $query;
    }

    /**
     * Get Opening Balance before the selected date.
     */
    private function getOpeningBalance()
    {
        if (! request('month') && ! request('from_date') && ! request('to_date')) {
            return 0;
        }

        if (request('account')) {
            $account_id = request('account');
        } else {
            $account_id = $this->account_id ?? null;
        }
        if (! $account_id) {
            return 0;
        }

        if (request('from_date')) {
            return Transactions::where('account_id', $account_id)
                ->where('trans_date', '<', request('from_date'))
                ->sum(DB::raw('debit - credit'));
        }

        // Only to_date (no from): no opening cut-off — show history up to to_date
        if (request('to_date') && ! request('month')) {
            return 0;
        }

        return Transactions::where('account_id', $account_id)
            ->whereDate('billing_month', '<', request('month') . '-01')
            ->sum(DB::raw('debit - credit'));
    }

    /**
     * Optional method if you want to use HTML builder.
     */
    public function html()
    {
        $accountid = '';
        $accountName = 'All Accounts';
        if (! empty($this->account_id ?? null)) {
            $account = Accounts::find($this->account_id);
            $accountid = $account?->id ?? null;
            $accountName = $account ? $account->account_code . '-' . $account->name : 'All Accounts';
        }

        $isProfileLedger = $this->usesProfileLedgerUi();
        $debitIdx = $isProfileLedger ? 5 : 6;
        $creditIdx = $isProfileLedger ? 6 : 7;
        $balanceIdx = $isProfileLedger ? 7 : 8;

        // Accounts / profile ledgers use a custom rl-pager in blade (not DataTables i/l/p).
        $dom = $isProfileLedger
            ? 't'
            : "<'row'<'col-md-6'><'col-md-6 d-flex justify-content-end'B>>" .
                "<'row'<'col-md-6'><'col-md-6'f>>" .
                "<'row'<'col-md-12'tr>>";

        $buttons = $isProfileLedger ? [] : [
            [
                'text' => '<i class="fa fa-file-excel"></i>&nbsp;Export to Excel',
                'className' => 'btn btn-success btn-sm no-corner',
                'action' => 'function(e, dt, button, config) {
                  var url = "' . route('ledger.export') . '?" + getLedgerParams();
                  window.location.href = url;
                }',
            ],
            [
                'text' => '<i class="fa fa-print"></i> Print Statement',
                'className' => 'btn btn-primary btn-sm',
                'action' => 'function(){
                    window.open("' . route('ledger.print') . '?" + getLedgerParams(), "_blank");
                }',
            ],
        ];

        $parameters = [
            'dom' => $dom,
            'ordering' => false,
            'order' => [],
            // Collection engine treats length=-1 as 10 — use a large page size for "All".
            'pageLength' => 50,
            'lengthMenu' => $isProfileLedger
                ? [[25, 50, 100, 1000], [25, 50, 100, 'All']]
                : [
                    [50, 100, 150, 200, 1000],
                    [50, 100, 150, 200, 'All'],
                ],
            'stateSave' => false,
            'responsive' => false,
            'scrollX' => false,
            'autoWidth' => false,
            'initComplete' => "function(settings, json) {
                  window.getLedgerParams = function(){
                    var params = new URLSearchParams(window.location.search);
                    if(!params.get('account')){
                        params.set('account', '{$accountid}');
                    }
                    return params.toString();
                  };
                  if (typeof window.onAccountsLedgerReady === 'function') {
                    window.onAccountsLedgerReady(this.api());
                  } else if (typeof window.onProfileLedgerReady === 'function') {
                    window.onProfileLedgerReady(this.api());
                  } else if (typeof window.onRiderLedgerReady === 'function') {
                    window.onRiderLedgerReady(this.api());
                  }
                }",
            'buttons' => $buttons,
        ];

        if ($isProfileLedger) {
            $parameters['language'] = [
                'search' => '',
                'searchPlaceholder' => 'Quick Search...',
                'lengthMenu' => '_MENU_',
                'info' => 'Showing _START_-_END_ of _TOTAL_ entries',
                'infoEmpty' => 'Showing 0 entries',
                'paginate' => [
                    'previous' => '‹ Previous',
                    'next' => 'Next ›',
                ],
                'processing' => '',
            ];
            $parameters['drawCallback'] = "function(settings) {
                  var api = this.api();
                  var json = api.ajax.json() || {};
                  if (typeof window.applyProfileLedgerTotals === 'function') {
                    window.applyProfileLedgerTotals(json);
                  } else if (typeof window.applyRiderLedgerTotals === 'function') {
                    window.applyRiderLedgerTotals(json);
                  }
                  try { api.columns.adjust(); } catch (e) {}
                }";
        } else {
            $parameters['footerCallback'] = "function(row, data, start, end, display) {
                    var api = this.api();
                    var intVal = function(i) {
                        return typeof i === 'string' ? parseFloat(String(i).replace(/[^0-9.\\-]/g, '')) : (typeof i === 'number' ? i : 0);
                    };

                    var totalDebit = api.column({$debitIdx}, { page: 'current' }).data().reduce(function(a, b) { return intVal(a) + intVal(b); }, 0);
                    var totalCredit = api.column({$creditIdx}, { page: 'current' }).data().reduce(function(a, b) { return intVal(a) + intVal(b); }, 0);
                    var lastBalance = 0;
                    var balData = api.column({$balanceIdx}, { page: 'current' }).data();
                    if (balData.length) {
                        lastBalance = intVal(balData[balData.length - 1]);
                    }

                    $(api.column({$debitIdx}).footer()).html('<b>' + totalDebit.toFixed(2) + '</b>');
                    $(api.column({$creditIdx}).footer()).html('<b>' + totalCredit.toFixed(2) + '</b>');
                    $(api.column({$balanceIdx}).footer()).html('<b>' + lastBalance.toFixed(2) + '</b>');
                }";
        }

        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->parameters($parameters);
    }

    /**
     * Resolve rider/employee display name for visa/license expense ledger rows.
     *
     * Current rows store riders.id (or employees.id) on rider_id/employee_id.
     * Legacy rows may still store accounts.id on rider_id.
     */
    protected function resolveVisaOrLicensePersonName(?object $expense): ?string
    {
        if (!$expense) {
            return null;
        }

        if (!empty($expense->employee_id)) {
            $employee = CompanyQuery::table('employees')->where('id', $expense->employee_id)->first();
            if ($employee) {
                $code = $employee->employee_id ?: ('EMP-' . $employee->id);

                return trim($code . ' - ' . $employee->name);
            }
        }

        if (!empty($expense->expense_account_id)) {
            $ea = CompanyQuery::table('expense_accounts')->where('id', $expense->expense_account_id)->first();
            if ($ea) {
                if (!empty($ea->employee_id)) {
                    $employee = CompanyQuery::table('employees')->where('id', $ea->employee_id)->first();
                    if ($employee) {
                        $code = $employee->employee_id ?: ('EMP-' . $employee->id);

                        return trim($code . ' - ' . $employee->name);
                    }
                }
                if (!empty($ea->rider_id)) {
                    $rider = CompanyQuery::table('riders')->where('id', $ea->rider_id)->first();
                    if ($rider) {
                        return trim(($rider->rider_id ? $rider->rider_id . ' - ' : '') . $rider->name);
                    }
                }
                if (!empty($ea->name)) {
                    return (string) $ea->name;
                }
            }
        }

        if (!empty($expense->rider_id)) {
            $rider = CompanyQuery::table('riders')->where('id', $expense->rider_id)->first();
            if ($rider) {
                return trim(($rider->rider_id ? $rider->rider_id . ' - ' : '') . $rider->name);
            }

            // Legacy: rider_id was accounts.id
            $account = CompanyQuery::table('accounts')->where('id', $expense->rider_id)->first();
            if ($account) {
                return (string) $account->name;
            }
        }

        return null;
    }

    /**
     * Rider / loan / bank profile ledgers share the same compact UI chrome.
     */
    protected function usesProfileLedgerUi(): bool
    {
        return in_array((string) ($this->ledger_context ?? ''), ['rider', 'loan', 'bank', 'supplier', 'garage', 'customer'], true);
    }

    protected function profileLedgerForwardClass(): string
    {
        return ($this->ledger_context ?? '') === 'loan' ? 'loan-ledger-forward' : 'rider-ledger-forward';
    }

    protected function profileLedgerNarrationClass(): string
    {
        return ($this->ledger_context ?? '') === 'loan' ? 'loan-ledger-narration' : 'rider-ledger-narration';
    }

    /**
     * Get columns.
     */
    protected function getColumns()
    {
        if ($this->usesProfileLedgerUi()) {
            return [
                'date' => ['title' => 'Date', 'className' => 'text-start'],
                'billing_month' => ['title' => 'Month', 'className' => 'text-start'],
                'reference_number' => ['title' => 'Reference', 'className' => 'text-center'],
                'voucher' => ['title' => 'Voucher', 'className' => 'text-start'],
                'narration' => ['title' => 'Narration', 'className' => 'text-start ldg-narration '.$this->profileLedgerNarrationClass()],
                'debit' => ['title' => 'Debit', 'className' => 'text-end'],
                'credit' => ['title' => 'Credit', 'className' => 'text-end'],
                'balance' => ['title' => 'Balance', 'className' => 'text-end'],
            ];
        }

        return [
            'date',
            'account_name' => ['title' => 'Account', 'className' => 'ldg-account'],
            'reference_number' => ['title' => 'Reference'],
            'billing_month' => ['title' => 'Month'],
            'voucher',
            'narration' => ['title' => 'Narration', 'className' => 'ldg-narration'],
            'debit',
            'credit',
            'balance',
        ];
    }

    /**
     * Get filename for export.
     */
    protected function filename(): string
    {
        return 'ledger_datatable_' . time();
    }
}
