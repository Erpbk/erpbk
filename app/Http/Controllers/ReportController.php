<?php

namespace App\Http\Controllers;

use App\Helpers\General;
use App\Models\BikeMaintenance;
use App\Models\Employee;
use App\Models\FuelCards;
use App\Models\FuelData;
use App\Models\Riders;
use App\Models\Transactions;
use App\Services\FuelMonthlyLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
  /** @var array<int, string> Selected report months as Y-m-01, oldest first. */
  private array $riderReportSelectedMonths = [];

  public function __construct()
  {
    $this->middleware('permission:riders_report_view')->only(
      'rider_report',
      'rider_monthly_report',
      'rider_report_data',
      'rider_monthly_report_data',
      'rider_report_detail'
    );
  }

  public function rider_report()
  {
    $riders = [];
    $riderStatusFilterOptions = $this->riderStatusFilterOptions();
    $wpsSalary = (float) config('rider_report.wps_salary', 2200);
    $wpsMohreValue = (string) config('rider_report.wps_mohre_value', 'WPS (Mohre)');
    $reportProjects = $this->riderReportProjectOptions();
    $reportMonthChoices = $this->riderReportMonthChoices();

    return view('reports.rider_report', compact(
      'riders',
      'riderStatusFilterOptions',
      'wpsSalary',
      'wpsMohreValue',
      'reportProjects',
      'reportMonthChoices'
    ));
  }

  public function people_report()
  {
    $riders = [];
    $riderStatusFilterOptions = $this->riderStatusFilterOptions();
    $wpsSalary = (float) config('rider_report.wps_salary', 2200);
    $wpsMohreValue = (string) config('rider_report.wps_mohre_value', 'WPS (Mohre)');
    $includePeople = true;
    $reportPageTitle = 'Visa People Report';
    $reportDataUrl = route('VisaExpense.reportsData');
    $reportProjects = $this->riderReportProjectOptions();
    $reportMonthChoices = $this->riderReportMonthChoices();

    return view('reports.rider_report', compact(
      'riders',
      'riderStatusFilterOptions',
      'wpsSalary',
      'wpsMohreValue',
      'includePeople',
      'reportPageTitle',
      'reportDataUrl',
      'reportProjects',
      'reportMonthChoices'
    ));
  }

  public function people_report_data(Request $request)
  {
    set_time_limit(300);

    $monthFilter = $this->resolveRiderReportMonthFilter($request);
    $fromMonth = $monthFilter['from'];
    $toMonth = $monthFilter['to'];
    $fromCarbon = $monthFilter['from_carbon'];
    $toCarbon = $monthFilter['to_carbon'];
    $billingMonthLabel = $monthFilter['label'];
    $salikMonthValues = $monthFilter['salik'];

    $reportMode = $this->normalizeRiderReportTabMode($request->input('report_mode', 'report'));
    $defaultWpsSalary = (float) config('rider_report.wps_salary', 2200);
    $wpsMohreValue = (string) config('rider_report.wps_mohre_value', 'WPS (Mohre)');

    if ($reportMode === 'wps') {
      return $this->riderReportWpsCombinedData(
        $request,
        $fromMonth,
        $toMonth,
        $fromCarbon,
        $toCarbon,
        $billingMonthLabel,
        $salikMonthValues,
        $defaultWpsSalary,
        $wpsMohreValue
      );
    }

    return $this->peopleReportCombinedData(
      $request,
      $fromMonth,
      $toMonth,
      $fromCarbon,
      $toCarbon,
      $billingMonthLabel,
      $salikMonthValues,
      $reportMode
    );
  }
  public function rider_monthly_report()
  {
    $riderStatusFilterOptions = $this->riderStatusFilterOptions();

    return view('reports.rider_monthly_report', compact('riderStatusFilterOptions'));
  }
  public function rider_report_data(Request $request)
  {
    set_time_limit(300);

    $monthFilter = $this->resolveRiderReportMonthFilter($request);
    $fromMonth = $monthFilter['from'];
    $toMonth = $monthFilter['to'];
    $fromCarbon = $monthFilter['from_carbon'];
    $toCarbon = $monthFilter['to_carbon'];
    $billingMonthLabel = $monthFilter['label'];
    $salikMonthValues = $monthFilter['salik'];

    $reportMode = $this->normalizeRiderReportTabMode($request->input('report_mode', 'report'));
    $defaultWpsSalary = (float) config('rider_report.wps_salary', 2200);
    $wpsSalary = $defaultWpsSalary;
    $wpsMohreValue = (string) config('rider_report.wps_mohre_value', 'WPS (Mohre)');

    $result = Riders::with(['customer', 'bikes']);

    if ($request->rider_id && $request->rider_id !== '') {
      $result = $result->where('id', $request->rider_id);
    }
    $this->applyRiderReportProjectFilter($result, $request);
    if ($request->designation && $request->designation !== '') {
      $result = $result->where('designation', $request->designation);
    }
    if ($reportMode === 'wps') {
      $result = $result->where('wps', $wpsMohreValue);
    } elseif ($request->filled('wps_status')) {
      $result = $result->where('wps', $request->wps_status);
    }
    if ($quickSearch = trim((string) $request->quick_search)) {
      $result = $result->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('rider_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('wps', 'like', '%' . $quickSearch . '%')
          ->orWhere('emirate_hub', 'like', '%' . $quickSearch . '%')
          ->orWhere('designation', 'like', '%' . $quickSearch . '%')
          ->orWhereHas('customer', function ($customerQuery) use ($quickSearch) {
            $customerQuery->where('name', 'like', '%' . $quickSearch . '%');
          });
      });
    }

    $this->applyPayableSalaryTabToRiderQuery($result, $reportMode, $fromMonth, $toMonth, $salikMonthValues);

    // Status counts for the multi-select (before status filter so counts stay stable).
    $statusCounts = $this->riderReportStatusCounts((clone $result)->setEagerLoads([]));

    $this->applyRiderStatusFilter($result, $request);

    $perPage = $request->get('per_page', 25);
    if ($perPage === 'all' || $perPage === '-1' || $perPage == -1) {
      $perPage = $result->count();
    } else {
      $perPage = (int) $perPage;
      if ($perPage <= 0) {
        $perPage = 25;
      }
    }

    $page = (int) ($request->get('page') ?: 1);
    $totalCount = $result->count();

    // Overall stats across all filtered riders (independent of pagination)
    $allRiderAccountMap = (clone $result)->pluck('account_id', 'id');
    $allWpsSalaryMap = (clone $result)->pluck('wps_salary', 'id');
    $allRiderIds = $allRiderAccountMap->keys()->filter()->values()->all();
    $allAccountIds = $allRiderAccountMap->filter()->unique()->values()->all();
    if ($reportMode === 'wps') {
      $overallStats = $this->aggregateWpsRiderReportStats(
        $allRiderAccountMap,
        $fromMonth,
        $toMonth,
        $salikMonthValues,
        $defaultWpsSalary,
        $allWpsSalaryMap
      );
    } else {
      $overallStats = $this->aggregateRiderReportStats(
        $allRiderIds,
        $allAccountIds,
        $fromMonth,
        $toMonth,
        $salikMonthValues
      );
    }

    $result = $result->orderBy('rider_id')->forPage($page, $perPage)->get();

    $riderIds = $result->pluck('id')->filter()->values()->all();
    $accountIds = $result->pluck('account_id')->filter()->unique()->values()->all();

    $invoiceTotals = collect();
    $voucherByRider = [];
    $rtaTotals = collect();
    $salikTotals = collect();
    $fuelTotals = collect();
    $maByAccount = collect();
    $visaTotals = collect();
    $jvByAccount = collect();
    $previousBalances = collect();
    $paidByAccount = collect();

    if (!empty($riderIds)) {
      $invoiceTotals = company_table('rider_invoices')
        ->whereIn('rider_id', $riderIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('rider_id', DB::raw('SUM(total_amount) as total'))
        ->groupBy('rider_id')
        ->pluck('total', 'rider_id');

      $voucherRows = company_table('vouchers')
        ->whereIn('ref_id', $riderIds)
        ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('ref_id', 'voucher_type', DB::raw('SUM(amount) as total'))
        ->groupBy('ref_id', 'voucher_type')
        ->get();

      foreach ($voucherRows as $row) {
        $voucherByRider[$row->ref_id][$row->voucher_type] = (float) $row->total;
      }

      $rtaTotals = company_table('rta_fines')
        ->whereIn('rider_id', $riderIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('rider_id', DB::raw('SUM(total_amount) as total'))
        ->groupBy('rider_id')
        ->pluck('total', 'rider_id');

      $salikTotals = company_table('saliks')
        ->whereIn('rider_id', $riderIds)
        ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
          $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
            $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
          })->orWhereIn('billing_month', $salikMonthValues);
        })
        ->select('rider_id', DB::raw('SUM(total_amount) as total'))
        ->groupBy('rider_id')
        ->pluck('total', 'rider_id');

      $fuelTotals = $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth);

      if (!empty($accountIds)) {
        $maByAccount = $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth);
      }

      $visaTotals = $this->visaInstallmentTotalsByRider(
        $riderIds,
        $accountIds,
        $fromMonth,
        $toMonth,
        $salikMonthValues
      );
    }

    if (!empty($accountIds)) {
      // Rider accounts are liabilities: credit increases amount owed to rider.
      $previousBalances = Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
        ->groupBy('account_id')
        ->pluck('balance', 'account_id');

      // Paid Amount from Payments module (PV vouchers), keyed by rider account
      $paidByAccount = \App\Models\Payment::whereIn('payee_account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('payee_account_id', DB::raw('SUM(amount) as total'))
        ->groupBy('payee_account_id')
        ->pluck('total', 'payee_account_id');

      // JV on liability rider accounts: credit increases payable (addition), debit reduces it (deduction).
      $jvByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->select('account_id', DB::raw('SUM(credit - debit) as total'))
        ->groupBy('account_id')
        ->pluck('total', 'account_id');
    }

    $data = '';
    $sumTotalAmount = 0;
    $sumVc = 0;
    $sumCod = 0;
    $sumRta = 0;
    $sumSalik = 0;
    $sumFuel = 0;
    $sumMa = 0;
    $sumJv = 0;
    $sumAdvance = 0;
    $sumPenalty = 0;
    $sumVisa = 0;
    $sumIncentive = 0;
    $sumPrevious = 0;
    $sumPayable = 0;
    $sumPaid = 0;
    $sumBalance = 0;
    $sumWpsSalary = 0;

    foreach ($result as $rider) {
      $riderId = $rider->id;
      $vouchers = $voucherByRider[$riderId] ?? [];

      $totalAmount = (float) ($invoiceTotals[$riderId] ?? 0);
      $vc = (float) ($vouchers['VC'] ?? 0);
      $cod = (float) ($vouchers['COD'] ?? 0);
      $rta = (float) ($rtaTotals[$riderId] ?? 0);
      $salik = (float) ($salikTotals[$riderId] ?? 0);
      $fuel = (float) ($fuelTotals[$riderId] ?? 0);
      $ma = $rider->account_id
        ? (float) ($maByAccount[$rider->account_id] ?? 0)
        : 0.0;
      $visa = (float) ($visaTotals[$riderId] ?? 0);
      $jv = $rider->account_id
        ? (float) ($jvByAccount[$rider->account_id] ?? 0)
        : 0.0;
      $advance = (float) ($vouchers['AL'] ?? 0);
      $penalty = (float) ($vouchers['PN'] ?? 0);
      $incentive = (float) ($vouchers['INC'] ?? 0);
      $paid = $rider->account_id
        ? (float) ($paidByAccount[$rider->account_id] ?? 0)
        : 0.0;
      $previousBalance = $rider->account_id
        ? (float) ($previousBalances[$rider->account_id] ?? 0)
        : 0.0;

      $components = $this->riderReportPayableComponents(
        $totalAmount,
        $vc,
        $cod,
        $rta,
        $salik,
        $fuel,
        $ma,
        $advance,
        $penalty,
        $visa,
        $jv,
        $incentive,
        $previousBalance
      );
      $payable = $components['payable'];
      $balance = $payable - $paid;

      $statusDisplay = Riders::currentStatusDisplay($rider);
      $statusText = $statusDisplay['label'];
      $badgeClass = $statusDisplay['badge'];

      $fmt = static fn ($n) => number_format((float) $n, 2);

      $detailUrl = route('reports.rider_report_detail', [
        'rider' => $rider->id,
        'from_month' => $fromCarbon->format('Y-m'),
        'to_month' => $toCarbon->format('Y-m'),
        'billing_months' => $this->riderReportSelectedMonthParam(),
      ]);

      $hvInitials = collect(explode(' ', (string) $rider->name))
        ->map(fn ($p) => mb_substr($p, 0, 1))
        ->take(2)
        ->implode('');
      $hvPhoto = '';
      if (!empty($rider->image_name) && $rider->image_name !== 'default.png') {
        $hvPhoto = (string) (storage_url('profile/' . $rider->image_name) ?? '');
      }

      $nameCell = '<a target="_blank" href="' . route('riders.show', $rider->id) . '" class="emp-name-link"'
        . ' data-hv-id="' . e($rider->rider_id) . '"'
        . ' data-hv-name="' . e($rider->name) . '"'
        . ' data-hv-photo="' . e($hvPhoto) . '"'
        . ' data-hv-initials="' . e(strtoupper($hvInitials)) . '">'
        . e($rider->name) . '</a>';

      if ($reportMode === 'wps') {
        $riderWpsSalary = $rider->wps_salary !== null && $rider->wps_salary !== ''
          ? (float) $rider->wps_salary
          : $defaultWpsSalary;
        $wpsPayable = max(0.0, $payable - $previousBalance);
        $amountExact = $wpsPayable - $riderWpsSalary;
        $wpsAmount = $amountExact >= 0
          ? 0.0
          : -1.0 * (float) (ceil(abs($amountExact) / 100) * 100);

        $payableClass = $wpsPayable > 0 ? 'rr-num pos' : 'rr-num zero';
        $amountClass = $wpsAmount < 0 ? 'rr-num neg' : 'rr-num zero';
        $amountTitle = 'title="' . e('Exact: ' . number_format($amountExact, 2)) . '"';

        $data .= '<tr>';
        $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->person_code) . '</td>';
        $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->rider_id) . '</td>';
        $data .= '<td class="rr-name-cell">' . $nameCell . '</td>';
        $data .= '<td><span class="badge ' . $badgeClass . '">' . e($statusText) . '</span></td>';
        $data .= '<td>' . e($wpsMohreValue) . '</td>';
        $data .= '<td>' . e(optional($rider->customer)->name) . '</td>';
        $data .= '<td><a target="_blank" href="' . e($detailUrl) . '" title="View rider report details"><span class="rr-mon">' . e($billingMonthLabel) . '</span></a></td>';
        $data .= '<td align="center"><span class="' . $payableClass . '">' . $fmt($wpsPayable) . '</span></td>';
        $data .= '<td align="center"><span class="rr-num bold">' . $fmt($riderWpsSalary) . '</span></td>';
        $data .= '<td align="center"><span class="' . $amountClass . '" ' . $amountTitle . '>' . $fmt($wpsAmount) . '</span></td>';
        $data .= '</tr>';

        $sumPayable += $wpsPayable;
        $sumWpsSalary += $riderWpsSalary;
        $sumTotalAmount += $wpsAmount;
        $sumBalance += $balance;
      } else {
        $data .= '<tr>';
        $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->rider_id) . '</td>';
        $data .= '<td>' . $nameCell . '</td>';
        $data .= '<td><span class="badge ' . $badgeClass . '">' . e($statusText) . '</span></td>';
        $data .= '<td>' . e($rider->emirate_hub) . '</td>';
        $data .= '<td>' . e($rider->designation) . '</td>';
        $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->person_code) . '</td>';
        $data .= '<td>' . e($rider->wps) . '</td>';
        $data .= '<td>' . e(optional($rider->customer)->name) . '</td>';
        $data .= '<td><a target="_blank" href="' . e($detailUrl) . '" title="View rider report details">' . e($billingMonthLabel) . '</a></td>';
        $data .= '<td align="center">' . $fmt($totalAmount) . '</td>';
        $data .= '<td align="center">' . $fmt($vc) . '</td>';
        $data .= '<td align="center">' . $fmt($cod) . '</td>';
        $data .= '<td align="center">' . $fmt($rta) . '</td>';
        $data .= '<td align="center">' . $fmt($salik) . '</td>';
        $data .= '<td align="center">' . $fmt($fuel) . '</td>';
        $data .= '<td align="center">' . $fmt($ma) . '</td>';
        $data .= '<td align="center">' . $fmt($visa) . '</td>';
        $data .= '<td align="center">' . $fmt($jv) . '</td>';
        $data .= '<td align="center">' . $fmt($advance) . '</td>';
        $data .= '<td align="center">' . $fmt($penalty) . '</td>';
        $data .= '<td align="center">' . $fmt($incentive) . '</td>';
        $data .= '<td align="center">' . $fmt($previousBalance) . '</td>';
        $data .= '<td align="center">' . $fmt($payable) . '</td>';
        $data .= '<td align="center">' . $fmt($paid) . '</td>';
        $data .= '<td align="center">' . $fmt($balance) . '</td>';
        $data .= '</tr>';

        $sumTotalAmount += $totalAmount;
        $sumVc += $vc;
        $sumCod += $cod;
        $sumRta += $rta;
        $sumSalik += $salik;
        $sumFuel += $fuel;
        $sumMa += $ma;
        $sumVisa += $visa;
        $sumJv += $jv;
        $sumAdvance += $advance;
        $sumPenalty += $penalty;
        $sumIncentive += $incentive;
        $sumPrevious += $previousBalance;
        $sumPayable += $payable;
        $sumPaid += $paid;
        $sumBalance += $balance;
      }
    }

    if ($result->count() > 0) {
      $fmt = static fn ($n) => number_format((float) $n, 2);
      // One cell per column (no colspan) so column re-ordering / hiding stays aligned.
      if ($reportMode === 'wps') {
        $data .= '<tr class="font-weight-bold total-row">';
        $data .= '<td style="font-weight:700;color:#000;">Totals</td>';
        $data .= str_repeat('<td></td>', 6);
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPayable) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumWpsSalary) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumTotalAmount) . '</td>';
        $data .= '</tr>';
      } else {
        $data .= '<tr class="font-weight-bold total-row">';
        $data .= '<td style="font-weight:700;color:#000;">Totals</td>';
        $data .= str_repeat('<td></td>', 8);
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumTotalAmount) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumVc) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumCod) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumRta) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumSalik) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumFuel) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumMa) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumVisa) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumJv) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumAdvance) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPenalty) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumIncentive) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPrevious) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPayable) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPaid) . '</td>';
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumBalance) . '</td>';
        $data .= '</tr>';
      }
    }

    // Pass the current page collection so paginator->count() is not 0
    $paginationLinks = view('components.global-pagination', [
      'paginator' => new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $totalCount,
        max(1, (int) $perPage),
        $page,
        ['path' => url()->current(), 'query' => $request->query()]
      ),
      'perPageOptions' => [20, 50, 100, -1],
      'theme' => 'demo',
      'itemLabel' => 'riders',
    ])->render();

    return [
      'data' => $data,
      'report_mode' => $reportMode,
      'wps_salary' => $wpsSalary,
      'billing_month_label' => $billingMonthLabel,
      'riders_count' => $totalCount,
      'total_amount' => $overallStats['total_amount'],
      'total_additions' => $overallStats['total_additions'] ?? 0,
      'total_deductions' => $overallStats['total_deductions'] ?? 0,
      'total_payable' => $overallStats['total_payable'],
      'total_paid' => $overallStats['total_paid'] ?? 0,
      'total_balance' => $overallStats['total_balance'],
      'status_counts' => $statusCounts,
      'paginationLinks' => $paginationLinks,
      'totalCount' => $totalCount,
      'perPage' => $perPage,
      'page' => $page,
    ];
  }

  /**
   * Aggregate rider-report totals for the given rider/account set and billing period.
   *
   * @param  array<int, int|string>  $riderIds
   * @param  array<int, int|string>  $accountIds
   * @param  array<int, string>  $salikMonthValues
   * @return array{total_amount: float, total_additions: float, total_deductions: float, total_payable: float, total_paid: float, total_balance: float}
   */
  private function aggregateRiderReportStats(array $riderIds, array $accountIds, string $fromMonth, string $toMonth, array $salikMonthValues): array
  {
    $zeros = [
      'total_amount' => 0.0,
      'total_additions' => 0.0,
      'total_deductions' => 0.0,
      'total_payable' => 0.0,
      'total_paid' => 0.0,
      'total_balance' => 0.0,
    ];

    if (empty($riderIds)) {
      return $zeros;
    }

    $totalAmount = (float) company_table('rider_invoices')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->sum('total_amount');

    $voucherSums = company_table('vouchers')
      ->whereIn('ref_id', $riderIds)
      ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('voucher_type', DB::raw('SUM(amount) as total'))
      ->groupBy('voucher_type')
      ->pluck('total', 'voucher_type');

    $vc = (float) ($voucherSums['VC'] ?? 0);
    $cod = (float) ($voucherSums['COD'] ?? 0);
    $advance = (float) ($voucherSums['AL'] ?? 0);
    $penalty = (float) ($voucherSums['PN'] ?? 0);
    $incentive = (float) ($voucherSums['INC'] ?? 0);

    $rta = (float) company_table('rta_fines')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->sum('total_amount');

    $salik = (float) company_table('saliks')
      ->whereIn('rider_id', $riderIds)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->sum('total_amount');

    $fuel = (float) $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth)->sum();

    $visa = (float) $this->visaInstallmentTotalsByRider(
      $riderIds,
      $accountIds,
      $fromMonth,
      $toMonth,
      $salikMonthValues
    )->sum();

    $jv = 0.0;
    $ma = 0.0;
    $previous = 0.0;
    $paid = 0.0;

    if (!empty($accountIds)) {
      $previous = (float) (Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->selectRaw('COALESCE(SUM(credit - debit), 0) as balance')
        ->value('balance') ?? 0);

      $paid = (float) (\App\Models\Payment::whereIn('payee_account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->sum('amount'));

      $jv = (float) (Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->selectRaw('COALESCE(SUM(credit - debit), 0) as total')
        ->value('total') ?? 0);

      $ma = (float) $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth)->sum();
    }

    $components = $this->riderReportPayableComponents(
      $totalAmount,
      $vc,
      $cod,
      $rta,
      $salik,
      $fuel,
      $ma,
      $advance,
      $penalty,
      $visa,
      $jv,
      $incentive,
      $previous
    );

    return [
      'total_amount' => $totalAmount,
      'total_additions' => $components['additions'],
      'total_deductions' => $components['deductions'],
      'total_payable' => $components['payable'],
      'total_paid' => $paid,
      'total_balance' => $components['payable'] - $paid,
    ];
  }

  /**
   * @return \Illuminate\Support\Collection<int, \App\Models\Customers>
   */
  private function riderReportProjectOptions()
  {
    $projects = \App\Models\Customers::query()->orderBy('name')->get(['id', 'name']);
    $counts = app(\App\Services\Attendance\RiderRosterService::class)
      ->rosterCountsByProject($projects->pluck('id')->map(fn ($id) => (int) $id)->all());

    return $projects->map(function ($project) use ($counts) {
      $project->has_roster = ((int) ($counts[(int) $project->id] ?? 0)) > 0;

      return $project;
    });
  }

  /**
   * @return array<int, array{value: string, label: string}>
   */
  private function riderReportMonthChoices(): array
  {
    $choices = [];
    $cursor = \App\Support\AppTimezone::nowForCompany()->startOfMonth();
    for ($i = 0; $i < 24; $i++) {
      $choices[] = [
        'value' => $cursor->format('Y-m'),
        'label' => $cursor->format('F Y'),
      ];
      $cursor->subMonth();
    }

    return $choices;
  }

  /**
   * Resolve one or more billing months from billing_months, from/to, or billing_month.
   *
   * @return array{months: array<int, string>, from: string, to: string, from_carbon: Carbon, to_carbon: Carbon, label: string, salik: array<int, string>}
   */
  private function resolveRiderReportMonthFilter(Request $request): array
  {
    $months = $this->parseRiderReportMonths($request->input('billing_months'));

    if ($months === []) {
      $fromRaw = $request->input('from_month', $request->input('billing_month'));
      $toRaw = $request->input('to_month', $request->input('billing_month', $fromRaw));
      $from = $this->normalizeRiderReportMonthValue($fromRaw);
      $to = $this->normalizeRiderReportMonthValue($toRaw);
      if ($from > $to) {
        [$from, $to] = [$to, $from];
      }
      $cursor = Carbon::parse($from)->startOfMonth();
      $end = Carbon::parse($to)->startOfMonth();
      while ($cursor->lte($end) && count($months) < 36) {
        $months[] = $cursor->format('Y-m-01');
        $cursor->addMonth();
      }
    }

    if ($months === []) {
      $months[] = $this->normalizeRiderReportMonthValue(null);
    }

    sort($months);
    $months = array_values(array_unique($months));
    $this->riderReportSelectedMonths = $months;

    $fromMonth = $months[0];
    $toMonth = $months[count($months) - 1];
    $fromCarbon = Carbon::parse($fromMonth)->startOfMonth();
    $toCarbon = Carbon::parse($toMonth)->startOfMonth();

    $salikMonthValues = [];
    foreach ($months as $month) {
      $carbon = Carbon::parse($month)->startOfMonth();
      $salikMonthValues[] = $carbon->format('Y-m-01');
      $salikMonthValues[] = $carbon->format('Y-m');
      $salikMonthValues[] = $carbon->format('M') . '-' . $carbon->format('y');
    }

    return [
      'months' => $months,
      'from' => $fromMonth,
      'to' => $toMonth,
      'from_carbon' => $fromCarbon,
      'to_carbon' => $toCarbon,
      'label' => $this->riderReportMonthLabel($months),
      'salik' => array_values(array_unique($salikMonthValues)),
    ];
  }

  /**
   * @param  mixed  $value
   * @return array<int, string>
   */
  private function parseRiderReportMonths($value): array
  {
    if (is_array($value)) {
      $parts = $value;
    } else {
      $parts = preg_split('/[,\s]+/', trim((string) $value)) ?: [];
    }

    $months = [];
    foreach ($parts as $part) {
      $part = trim((string) $part);
      if ($part === '') {
        continue;
      }
      $months[] = $this->normalizeRiderReportMonthValue($part);
      if (count($months) >= 36) {
        break;
      }
    }

    return $months;
  }

  /**
   * @param  mixed  $value
   */
  private function normalizeRiderReportMonthValue($value): string
  {
    $value = trim((string) $value);
    if ($value === '') {
      return \App\Support\AppTimezone::nowForCompany()->startOfMonth()->format('Y-m-01');
    }
    if (preg_match('/^\d{4}-\d{2}-01$/', $value)) {
      return $value;
    }
    if (preg_match('/^\d{4}-\d{2}$/', $value)) {
      return $value . '-01';
    }

    return Carbon::parse($value)->startOfMonth()->format('Y-m-01');
  }

  /**
   * @param  array<int, string>  $months
   */
  private function riderReportMonthLabel(array $months): string
  {
    if ($months === []) {
      return \App\Support\AppTimezone::nowForCompany()->format('F Y');
    }

    $carbons = array_map(static fn ($month) => Carbon::parse($month)->startOfMonth(), $months);
    if (count($carbons) === 1) {
      return $carbons[0]->format('F Y');
    }

    $contiguous = true;
    for ($i = 1; $i < count($carbons); $i++) {
      if (! $carbons[$i - 1]->copy()->addMonth()->equalTo($carbons[$i])) {
        $contiguous = false;
        break;
      }
    }

    if ($contiguous) {
      return $carbons[0]->format('M-Y') . ' - ' . $carbons[count($carbons) - 1]->format('M-Y');
    }

    return implode(', ', array_map(static fn (Carbon $month) => $month->format('M Y'), $carbons));
  }

  private function riderReportSelectedMonthParam(): string
  {
    return implode(',', array_map(static fn ($month) => substr($month, 0, 7), $this->riderReportSelectedMonths));
  }

  /**
   * Limit a query to the selected report months. Falls back to the from/to range.
   *
   * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
   */
  private function constrainReportBillingMonths($query, string $fromMonth, string $toMonth, string $column = 'billing_month'): void
  {
    $months = $this->riderReportSelectedMonths;
    if ($months === []) {
      $query->whereDate($column, '>=', $fromMonth)->whereDate($column, '<=', $toMonth);

      return;
    }

    $query->where(function ($outer) use ($months, $column) {
      foreach ($months as $month) {
        $start = Carbon::parse($month)->startOfMonth()->toDateString();
        $end = Carbon::parse($month)->endOfMonth()->toDateString();
        $outer->orWhere(function ($inner) use ($column, $start, $end) {
          $inner->whereDate($column, '>=', $start)->whereDate($column, '<=', $end);
        });
      }
    });
  }

  /**
   * @return array<int, int>
   */
  private function riderReportCustomerIds(Request $request): array
  {
    $raw = $request->input('customer_id', $request->input('customer_ids'));
    if (is_array($raw)) {
      $parts = $raw;
    } else {
      $parts = preg_split('/[,\s]+/', trim((string) $raw)) ?: [];
    }

    $ids = [];
    foreach ($parts as $part) {
      $id = (int) $part;
      if ($id > 0) {
        $ids[] = $id;
      }
    }

    return array_values(array_unique($ids));
  }

  /**
   * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
   */
  private function applyRiderReportProjectFilter($query, Request $request): bool
  {
    $ids = $this->riderReportCustomerIds($request);
    if ($ids === []) {
      return false;
    }

    $query->whereIn('customer_id', $ids);

    return true;
  }

  /**
   * Rider / people report tabs: report, payable, non_payable, wps.
   */
  private function normalizeRiderReportTabMode($value): string
  {
    $mode = strtolower(trim((string) $value));

    return in_array($mode, ['wps', 'payable', 'non_payable'], true) ? $mode : 'report';
  }

  /**
   * Payable Salary tab: calculated report Payable greater than zero.
   */
  private function riderHasPayableSalary(float $payable): bool
  {
    return $payable > 0.00001;
  }

  /**
   * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
   * @param  array<int, int>  $ids
   */
  private function restrictQueryToIds($query, array $ids, string $column = 'id'): void
  {
    if ($ids === []) {
      $query->whereRaw('1 = 0');

      return;
    }

    $query->whereIn($column, $ids);
  }

  /**
   * Keep riders whose calculated Payable is above zero (payable) or not (non_payable).
   *
   * @param  \Illuminate\Database\Eloquent\Builder  $query
   * @param  array<int, string>  $salikMonthValues
   */
  private function applyPayableSalaryTabToRiderQuery($query, string $reportMode, string $fromMonth, string $toMonth, array $salikMonthValues): void
  {
    if ($reportMode !== 'payable' && $reportMode !== 'non_payable') {
      return;
    }

    $rows = (clone $query)->setEagerLoads([])->get(['id', 'account_id']);
    $payables = $this->riderReportPayableAmountsByRider($rows, $fromMonth, $toMonth, $salikMonthValues);
    $ids = [];
    foreach ($rows as $row) {
      $isPayable = $this->riderHasPayableSalary((float) ($payables[(int) $row->id] ?? 0));
      if (($reportMode === 'payable' && $isPayable) || ($reportMode === 'non_payable' && ! $isPayable)) {
        $ids[] = (int) $row->id;
      }
    }

    $this->restrictQueryToIds($query, $ids);
  }

  /**
   * Calculated report Payable (invoice + additions − deductions) keyed by rider id.
   *
   * @param  \Illuminate\Support\Collection<int, \App\Models\Riders>|iterable  $riders
   * @param  array<int, string>  $salikMonthValues
   * @return array<int, float>
   */
  private function riderReportPayableAmountsByRider($riders, string $fromMonth, string $toMonth, array $salikMonthValues): array
  {
    $out = [];
    $riderIds = collect($riders)->pluck('id')->filter()->values()->all();
    if ($riderIds === []) {
      return $out;
    }

    $accountIds = collect($riders)->pluck('account_id')->filter()->unique()->values()->all();
    $invoiceTotals = company_table('rider_invoices')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $voucherByRider = [];
    $voucherRows = company_table('vouchers')
      ->whereIn('ref_id', $riderIds)
      ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('ref_id', 'voucher_type', DB::raw('SUM(amount) as total'))
      ->groupBy('ref_id', 'voucher_type')
      ->get();
    foreach ($voucherRows as $row) {
      $voucherByRider[$row->ref_id][$row->voucher_type] = (float) $row->total;
    }

    $rtaTotals = company_table('rta_fines')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $salikTotals = company_table('saliks')
      ->whereIn('rider_id', $riderIds)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $fuelTotals = $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth);
    $maByAccount = ! empty($accountIds)
      ? $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth)
      : collect();
    $visaTotals = $this->visaInstallmentTotalsByRider(
      $riderIds,
      $accountIds,
      $fromMonth,
      $toMonth,
      $salikMonthValues
    );

    $previousBalances = collect();
    $jvByAccount = collect();
    if (! empty($accountIds)) {
      $previousBalances = Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
        ->groupBy('account_id')
        ->pluck('balance', 'account_id');

      $jvByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->select('account_id', DB::raw('SUM(credit - debit) as total'))
        ->groupBy('account_id')
        ->pluck('total', 'account_id');
    }

    foreach ($riders as $rider) {
      $vouchers = $voucherByRider[$rider->id] ?? [];
      $previousBalance = $rider->account_id ? (float) ($previousBalances[$rider->account_id] ?? 0) : 0.0;
      $components = $this->riderReportPayableComponents(
        (float) ($invoiceTotals[$rider->id] ?? 0),
        (float) ($vouchers['VC'] ?? 0),
        (float) ($vouchers['COD'] ?? 0),
        (float) ($rtaTotals[$rider->id] ?? 0),
        (float) ($salikTotals[$rider->id] ?? 0),
        (float) ($fuelTotals[$rider->id] ?? 0),
        $rider->account_id ? (float) ($maByAccount[$rider->account_id] ?? 0) : 0.0,
        (float) ($vouchers['AL'] ?? 0),
        (float) ($vouchers['PN'] ?? 0),
        (float) ($visaTotals[$rider->id] ?? 0),
        $rider->account_id ? (float) ($jvByAccount[$rider->account_id] ?? 0) : 0.0,
        (float) ($vouchers['INC'] ?? 0),
        $previousBalance
      );
      $out[(int) $rider->id] = (float) $components['payable'];
    }

    return $out;
  }

  /**
   * Employee report Payable keyed by employee id (same figure as the people report Payable column).
   *
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return array<int, float>
   */
  private function peopleReportEmployeePayableAmounts($employees, string $fromMonth, string $toMonth): array
  {
    $out = [];
    if ($employees->isEmpty()) {
      return $out;
    }

    $metrics = $this->wpsEmployeePageMetrics($employees, $fromMonth, $toMonth, 0.0, true);
    foreach ($employees as $employee) {
      $row = $metrics[(int) $employee->id] ?? ['paid' => 0.0, 'balance' => 0.0];
      $out[(int) $employee->id] = (float) ($row['balance'] ?? 0) + (float) ($row['paid'] ?? 0);
    }

    return $out;
  }

  /**
   * Payable = invoice total + additions - deductions.
   * Additions: incentive + positive previous balance + positive JV (net credit).
   * Deductions: VC, COD, RTA, Salik, Fuel, MA, Advance, Penalty, Visa installment
   *             + absolute negative JV (net debit) + absolute negative previous balance.
   * JV / previous balance use liability convention: SUM(credit - debit).
   * Positive = addition, negative = deduction.
   *
   * @return array{additions: float, deductions: float, payable: float, jv_deduction: float, jv_addition: float}
   */
  private function riderReportPayableComponents(
    float $totalAmount,
    float $vc,
    float $cod,
    float $rta,
    float $salik,
    float $fuel,
    float $ma,
    float $advance,
    float $penalty,
    float $visa,
    float $jvNet,
    float $incentive,
    float $previousBalance
  ): array {
    $jvAddition = $jvNet > 0 ? $jvNet : 0.0;
    $jvDeduction = $jvNet < 0 ? abs($jvNet) : 0.0;
    $previousAddition = $previousBalance > 0 ? $previousBalance : 0.0;
    $previousDeduction = $previousBalance < 0 ? abs($previousBalance) : 0.0;

    $deductions = $vc + $cod + $rta + $salik + $fuel + $ma + $advance + $penalty + $visa + $jvDeduction + $previousDeduction;
    $additions = $incentive + $previousAddition + $jvAddition;

    return [
      'additions' => $additions,
      'deductions' => $deductions,
      'payable' => $totalAmount + $additions - $deductions,
      'jv_deduction' => $jvDeduction,
      'jv_addition' => $jvAddition,
    ];
  }

  /**
   * Bike maintenance charged to the rider = ledger debits on the rider account
   * posted from Bike Maintenance (user/overdue lines).
   *
   * @param  array<int, int|string>  $accountIds
   * @return Collection<int|string, float>
   */
  private function maintenanceChargeTotalsByAccount(array $accountIds, string $fromMonth, string $toMonth): Collection
  {
    if ($accountIds === []) {
      return collect();
    }

    return Transactions::whereIn('account_id', $accountIds)
      ->where('reference_type', 'Bike Maintenance')
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('account_id', DB::raw('SUM(debit) as total'))
      ->groupBy('account_id')
      ->pluck('total', 'account_id')
      ->map(fn ($v) => (float) $v);
  }

  /**
   * Fuel charged to the rider = fuel_data line totals + monthly service charge.
   * Service charge is posted once per rider-month by FuelMonthlyLedgerService
   * from the related fuel card's service_charges; use the posted ledger amount when present.
   *
   * @param  array<int, int|string>  $riderIds
   * @return Collection<int|string, float>
   */
  private function fuelChargeTotalsByRider(array $riderIds, string $fromMonth, string $toMonth): Collection
  {
    if ($riderIds === []) {
      return collect();
    }

    $lineTotals = company_table('fuel_data')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $anchors = company_table('fuel_data')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select(
        'rider_id',
        DB::raw('DATE_FORMAT(billing_month, "%Y-%m-01") as month_key'),
        DB::raw('MIN(id) as anchor_id')
      )
      ->groupBy('rider_id', DB::raw('DATE_FORMAT(billing_month, "%Y-%m-01")'))
      ->get();

    $postedByAnchor = collect();
    if ($anchors->isNotEmpty()) {
      $postedByAnchor = Transactions::where('reference_type', 'fuel')
        ->whereIn('reference_id', $anchors->pluck('anchor_id')->all())
        ->where('narration', 'like', '%service charges%')
        ->where('credit', '>', 0)
        ->pluck('credit', 'reference_id');
    }

    $serviceByRider = [];
    foreach ($anchors as $anchor) {
      $fallback = 0.0;
      if (! isset($postedByAnchor[$anchor->anchor_id])) {
        $cardNo = company_table('fuel_data')->where('id', $anchor->anchor_id)->value('card_no');
        $card = $cardNo ? FuelCards::where('card_number', $cardNo)->first() : null;
        $fallback = FuelMonthlyLedgerService::resolveFromCard($card);
      }
      $charge = (float) ($postedByAnchor[$anchor->anchor_id] ?? $fallback);
      $serviceByRider[$anchor->rider_id] = ($serviceByRider[$anchor->rider_id] ?? 0.0) + $charge;
    }

    $totals = collect();
    foreach ($lineTotals as $riderId => $total) {
      $totals[$riderId] = (float) $total + (float) ($serviceByRider[$riderId] ?? 0.0);
    }

    return $totals;
  }

  /**
   * Monthly fuel service charge for one rider-month (posted ledger amount, else default).
   */
  private function fuelServiceChargeForRiderMonth(int $riderId, $billingMonth): float
  {
    $billingMonthDate = Carbon::parse($billingMonth)->startOfMonth()->toDateString();

    $anchorId = company_table('fuel_data')
      ->where('rider_id', $riderId)
      ->whereDate('billing_month', $billingMonthDate)
      ->min('id');

    if (! $anchorId) {
      return 0.0;
    }

    $posted = Transactions::where('reference_type', 'fuel')
      ->where('reference_id', $anchorId)
      ->where('narration', 'like', '%service charges%')
      ->where('credit', '>', 0)
      ->value('credit');

    return $posted !== null
      ? (float) $posted
      : FuelMonthlyLedgerService::resolveFromRows(
          FuelData::with('card')
            ->where('rider_id', $riderId)
            ->whereDate('billing_month', $billingMonthDate)
            ->orderBy('id')
            ->limit(1)
            ->get()
        );
  }

  /**
   * visa_installment_plans.rider_id may be riders.id, accounts.id, or expense_accounts.id.
   *
   * @param  array<int, int|string>  $riderIds
   * @param  array<int, int|string>  $accountIds
   * @param  array<int, string>  $monthValues
   * @return \Illuminate\Support\Collection<int|string, float>
   */
  private function visaInstallmentTotalsByRider(
    array $riderIds,
    array $accountIds,
    string $fromMonth,
    string $toMonth,
    array $monthValues
  ) {
    if (empty($riderIds)) {
      return collect();
    }

    $riderIdInts = array_map('intval', $riderIds);
    $keyToRiderId = [];
    foreach ($riderIdInts as $riderId) {
      $keyToRiderId[$riderId] = $riderId;
    }

    if (!empty($accountIds)) {
      $accounts = \App\Models\Accounts::whereIn('id', array_filter($accountIds))
        ->get(['id', 'ref_id']);
      foreach ($accounts as $account) {
        $refId = (int) $account->ref_id;
        if ($refId && in_array($refId, $riderIdInts, true)) {
          $keyToRiderId[(int) $account->id] = $refId;
        }
      }
    }

    $expenseRows = company_table('expense_accounts')
      ->whereIn('rider_id', $riderIds)
      ->get(['id', 'rider_id', 'account_id']);

    foreach ($expenseRows as $row) {
      $mappedRider = (int) $row->rider_id;
      $keyToRiderId[(int) $row->id] = $mappedRider;
      if (!empty($row->account_id)) {
        $keyToRiderId[(int) $row->account_id] = $mappedRider;
      }
    }

    $keys = array_values(array_unique(array_filter(array_keys($keyToRiderId))));
    if ($keys === []) {
      return collect();
    }

    $rows = company_table('visa_installment_plans')
      ->whereIn('rider_id', $keys)
      ->where(function ($q) use ($fromMonth, $toMonth, $monthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $monthValues);
      })
      ->select('rider_id', DB::raw('SUM(amount) as total'))
      ->groupBy('rider_id')
      ->get();

    $totals = [];
    foreach ($rows as $row) {
      $mapped = $keyToRiderId[(int) $row->rider_id] ?? null;
      if (!$mapped) {
        continue;
      }
      $totals[$mapped] = ($totals[$mapped] ?? 0.0) + (float) $row->total;
    }

    return collect($totals);
  }

  public function rider_report_detail(Request $request, $company_slug, $rider)
  {
    $riderModel = Riders::with(['customer', 'bikes', 'vendor', 'sim'])->findOrFail($rider);

    $monthFilter = $this->resolveRiderReportMonthFilter($request);
    $fromMonth = $monthFilter['from'];
    $toMonth = $monthFilter['to'];
    $fromCarbon = $monthFilter['from_carbon'];
    $toCarbon = $monthFilter['to_carbon'];
    $periodLabel = $monthFilter['label'];
    $salikMonthValues = $monthFilter['salik'];

    $invoices = company_table('rider_invoices')
      ->where('rider_id', $riderModel->id)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->orderBy('billing_month')
      ->orderBy('id')
      ->get();

    $voucherTypes = ['VC', 'COD', 'AL', 'PN', 'INC'];
    $vouchersByType = [];
    foreach ($voucherTypes as $type) {
      $vouchersByType[$type] = company_table('vouchers')
        ->where('ref_id', $riderModel->id)
        ->where('voucher_type', $type)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->orderBy('billing_month')
        ->orderBy('id')
        ->get();
    }

    $rtaFines = company_table('rta_fines')
      ->where('rider_id', $riderModel->id)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->orderBy('billing_month')
      ->orderBy('id')
      ->get();

    $saliks = company_table('saliks')
      ->where('rider_id', $riderModel->id)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->orderBy('trip_date')
      ->orderBy('id')
      ->get();

    $fuelInvoices = company_table('fuel_data')
      ->where('rider_id', $riderModel->id)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select(
        'inv_id',
        'billing_month',
        DB::raw('MIN(trans_date) as trans_date'),
        DB::raw('COUNT(*) as line_count'),
        DB::raw('SUM(qty) as total_qty'),
        DB::raw('SUM(total) as total_amount')
      )
      ->groupBy('inv_id', 'billing_month')
      ->orderBy('billing_month')
      ->orderBy('inv_id')
      ->get();

    $serviceAppliedMonths = [];
    foreach ($fuelInvoices as $row) {
      $monthKey = Carbon::parse($row->billing_month)->format('Y-m');
      $serviceCharge = $this->fuelServiceChargeForRiderMonth(
        (int) $riderModel->id,
        $row->billing_month
      );
      // Service charge is once per rider-month; only attach it to the first invoice of that month.
      if (isset($serviceAppliedMonths[$monthKey])) {
        $serviceCharge = 0.0;
      } else {
        $serviceAppliedMonths[$monthKey] = true;
      }
      $row->service_charges = $serviceCharge;
      $row->lines_total = (float) $row->total_amount;
      $row->total_amount = (float) $row->total_amount + $serviceCharge;
    }

    $visaInstallmentKeys = [(int) $riderModel->id];
    if ($riderModel->account_id) {
      $visaInstallmentKeys[] = (int) $riderModel->account_id;
    }
    $expenseRows = company_table('expense_accounts')
      ->where('rider_id', $riderModel->id)
      ->get(['id', 'account_id']);
    foreach ($expenseRows as $row) {
      $visaInstallmentKeys[] = (int) $row->id;
      if (!empty($row->account_id)) {
        $visaInstallmentKeys[] = (int) $row->account_id;
      }
    }
    $visaInstallmentKeys = array_values(array_unique(array_filter($visaInstallmentKeys)));

    $visaInstallments = company_table('visa_installment_plans')
      ->whereIn('rider_id', $visaInstallmentKeys)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->orderBy('billing_month')
      ->orderBy('id')
      ->get();

    $jvEntries = collect();
    $maEntries = collect();
    $payments = collect();
    $maTotal = 0.0;
    if ($riderModel->account_id) {
      $jvEntries = Transactions::where('account_id', $riderModel->account_id)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->orderBy('billing_month')
        ->orderBy('trans_date')
        ->orderBy('id')
        ->get();

      $maEntries = Transactions::where('account_id', $riderModel->account_id)
        ->where('reference_type', 'Bike Maintenance')
        ->where('debit', '>', 0)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->orderBy('billing_month')
        ->orderBy('trans_date')
        ->orderBy('id')
        ->get();
      $maTotal = (float) $maEntries->sum('debit');

      $payments = \App\Models\Payment::where('payee_account_id', $riderModel->account_id)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->orderBy('billing_month')
        ->orderBy('id')
        ->get();
    }

    $maintenancesById = BikeMaintenance::with('bike')
      ->whereIn('id', $maEntries->pluck('reference_id')->filter()->unique()->all())
      ->get()
      ->keyBy('id');

    $previousBalance = 0.0;
    if ($riderModel->account_id) {
      // Rider accounts are liabilities: credit increases amount owed to rider.
      $previousBalance = (float) Transactions::where('account_id', $riderModel->account_id)
        ->whereDate('billing_month', '<', $fromMonth)
        ->selectRaw('COALESCE(SUM(credit - debit), 0) as balance')
        ->value('balance');
    }

    $jvNet = (float) $jvEntries->sum(fn ($row) => (float) $row->credit - (float) $row->debit);
    $components = $this->riderReportPayableComponents(
      (float) $invoices->sum('total_amount'),
      (float) $vouchersByType['VC']->sum('amount'),
      (float) $vouchersByType['COD']->sum('amount'),
      (float) $rtaFines->sum('total_amount'),
      (float) $saliks->sum('total_amount'),
      (float) $fuelInvoices->sum('total_amount'),
      $maTotal,
      (float) $vouchersByType['AL']->sum('amount'),
      (float) $vouchersByType['PN']->sum('amount'),
      (float) $visaInstallments->sum('amount'),
      $jvNet,
      (float) $vouchersByType['INC']->sum('amount'),
      $previousBalance
    );

    $totals = [
      'invoices' => (float) $invoices->sum('total_amount'),
      'vc' => (float) $vouchersByType['VC']->sum('amount'),
      'cod' => (float) $vouchersByType['COD']->sum('amount'),
      'rta' => (float) $rtaFines->sum('total_amount'),
      'salik' => (float) $saliks->sum('total_amount'),
      'fuel' => (float) $fuelInvoices->sum('total_amount'),
      'ma' => $maTotal,
      'visa' => (float) $visaInstallments->sum('amount'),
      'jv' => $jvNet,
      'jv_deduction' => $components['jv_deduction'],
      'jv_addition' => $components['jv_addition'],
      'advance' => (float) $vouchersByType['AL']->sum('amount'),
      'penalty' => (float) $vouchersByType['PN']->sum('amount'),
      'incentive' => (float) $vouchersByType['INC']->sum('amount'),
      'paid' => (float) $payments->sum('amount'),
      'previous_balance' => $previousBalance,
      'deductions' => $components['deductions'],
      'additions' => $components['additions'],
      'payable' => $components['payable'],
    ];

    $totals['balance'] = $totals['payable'] - $totals['paid'];
    $totals['pending_pct'] = abs($totals['payable']) > 0.00001
      ? ($totals['paid'] / $totals['payable']) * 100
      : 0;

    return view('reports.rider_report_detail', [
      'rider' => $riderModel,
      'periodLabel' => $periodLabel,
      'fromMonth' => $fromCarbon->format('Y-m'),
      'toMonth' => $toCarbon->format('Y-m'),
      'invoices' => $invoices,
      'vouchersByType' => $vouchersByType,
      'rtaFines' => $rtaFines,
      'saliks' => $saliks,
      'fuelInvoices' => $fuelInvoices,
      'maEntries' => $maEntries,
      'maintenancesById' => $maintenancesById,
      'visaInstallments' => $visaInstallments,
      'jvEntries' => $jvEntries,
      'payments' => $payments,
      'totals' => $totals,
      'settings' => company_table('settings')->pluck('value', 'name')->toArray(),
      'brand' => app(\App\Services\Agreements\AgreementPdfBranding::class)
        ->forCompany(\App\Support\CompanyContext::id()),
    ]);
  }

  public function rider_monthly_report_data(Request $request)
  {
    set_time_limit(300);

    $validated = $request->validate([
      'billing_month' => ['required', 'date_format:Y-m'],
    ]);

    $billingMonthInput = $validated['billing_month'];
    $billingMonth = str_ends_with($billingMonthInput, '-01') ? $billingMonthInput : $billingMonthInput . '-01';
    $billingMonthLabel = Carbon::parse($billingMonth)->format('F Y');

    $result = Riders::with(['vendor', 'bikes']);

    $this->applyRiderStatusFilter($result, $request);
    if ($request->VID && $request->VID !== '') {
      $result = $result->where('VID', $request->VID);
    }
    if ($request->designation && $request->designation !== '') {
      $result = $result->where('designation', $request->designation);
    }
    // Filter by WPS status
    if ($request->has('wps_status') && !empty($request->wps_status)) {
      $result = $result->where('wps', $request->wps_status);
    }
    if ($quickSearch = trim((string) $request->quick_search)) {
      $result = $result->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('rider_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('labor_card_number', 'like', '%' . $quickSearch . '%');
      });
    }

    $perPage = $request->get('per_page', 25);
    if ($perPage === 'all' || $perPage === '-1' || $perPage == -1) {
      $perPage = $result->count();
    } else {
      $perPage = (int) $perPage;
      if ($perPage <= 0) {
        $perPage = 25;
      }
    }

    $page = (int) ($request->get('page') ?: 1);
    $totalCount = $result->count();
    $result = $result->orderBy('rider_id')->forPage($page, $perPage)->get();

    $accountIds = $result->pluck('account_id')->filter()->unique()->values()->all();

    $monthlySums = collect();
    $openingSums = collect();

    if (!empty($accountIds)) {
      $monthlySums = Transactions::select(
        'account_id',
        DB::raw('SUM(debit) as debit_sum'),
        DB::raw('SUM(credit) as credit_sum')
      )
        ->whereIn('account_id', $accountIds)
        ->whereDate('billing_month', $billingMonth)
        ->groupBy('account_id')
        ->get()
        ->keyBy('account_id');

      $openingSums = Transactions::select(
        'account_id',
        DB::raw('SUM(debit) as debit_sum'),
        DB::raw('SUM(credit) as credit_sum')
      )
        ->whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $billingMonth)
        ->groupBy('account_id')
        ->get()
        ->keyBy('account_id');
    }

    $data = '';
    $openingTotal = 0;
    $monthlyDebitTotal = 0;
    $monthlyCreditTotal = 0;
    $netActivityTotal = 0;
    $closingTotal = 0;

    foreach ($result as $rider) {
      $accountId = $rider->account_id;
      $openingBalance = 0.00;
      $monthDebit = 0.00;
      $monthCredit = 0.00;

      if ($accountId) {
        $openingRecord = $openingSums->get($accountId);
        if ($openingRecord) {
          $openingBalance = (float) $openingRecord->debit_sum - (float) $openingRecord->credit_sum;
        }

        $monthlyRecord = $monthlySums->get($accountId);
        if ($monthlyRecord) {
          $monthDebit = (float) $monthlyRecord->debit_sum;
          $monthCredit = (float) $monthlyRecord->credit_sum;
        }
      }

      $netActivity = $monthDebit - $monthCredit;
      $closingBalance = $openingBalance + $netActivity;

      $statusDisplay = Riders::currentStatusDisplay($rider);
      $badgeClass = $statusDisplay['badge'];
      $statusText = $statusDisplay['label'];

      $data .= '<tr>';
      $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->rider_id) . '</td>';
      $data .= '<td><a target="_blank" href="' . route('riders.show', $rider->id) . '">' . e($rider->name) . '</a></td>';
      $data .= '<td>' . e(optional($rider->vendor)->name) . '</td>';
      $data .= '<td>' . e($rider->designation) . '</td>';
      $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->person_code) . '</td>';
      $data .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->labor_card_number) . '</td>';
      $data .= '<td>' . e(optional($rider->bikes)->plate) . '</td>';
      $data .= '<td>' . e($rider->wps) . '</td>';
      $data .= '<td><span class="badge ' . $badgeClass . '">' . $statusText . '</span></td>';
      $data .= '<td>' . e($billingMonthLabel) . '</td>';
      $data .= '<td align="right">' . number_format($openingBalance, 2) . '</td>';
      $data .= '<td align="right">' . number_format($monthDebit, 2) . '</td>';
      $data .= '<td align="right">' . number_format($monthCredit, 2) . '</td>';
      $data .= '<td align="right">' . number_format($netActivity, 2) . '</td>';
      $data .= '<td align="right">' . number_format($closingBalance, 2) . '</td>';
      $data .= '<td></td>';
      $data .= '<td></td>';
      $data .= '</tr>';

      $openingTotal += $openingBalance;
      $monthlyDebitTotal += $monthDebit;
      $monthlyCreditTotal += $monthCredit;
      $netActivityTotal += $netActivity;
      $closingTotal += $closingBalance;
    }

    if ($result->count() > 0) {
      $data .= '<tr class="font-weight-bold total-row">';
      $data .= '<td colspan="10" style="text-align:right">Totals</td>';
      $data .= '<th style="text-align:right">' . number_format($openingTotal, 2) . '</th>';
      $data .= '<th style="text-align:right">' . number_format($monthlyDebitTotal, 2) . '</th>';
      $data .= '<th style="text-align:right">' . number_format($monthlyCreditTotal, 2) . '</th>';
      $data .= '<th style="text-align:right">' . number_format($netActivityTotal, 2) . '</th>';
      $data .= '<th style="text-align:right">' . number_format($closingTotal, 2) . '</th>';
      $data .= '<td colspan="2"></td>';
      $data .= '</tr>';
    }

    // Pass the current page collection so paginator->count() is not 0
    $paginationLinks = view('components.global-pagination', [
      'paginator' => new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $totalCount,
        max(1, (int) $perPage),
        $page,
        ['path' => url()->current(), 'query' => $request->query()]
      ),
      'perPageOptions' => [20, 50, 100, -1]
    ])->render();

    return [
      'data' => $data,
      'opening_balance_total' => $openingTotal,
      'monthly_debit_total' => $monthlyDebitTotal,
      'monthly_credit_total' => $monthlyCreditTotal,
      'net_activity_total' => $netActivityTotal,
      'closing_balance_total' => $closingTotal,
      'paginationLinks' => $paginationLinks,
      'totalCount' => $totalCount,
      'perPage' => $perPage,
      'page' => $page,
    ];
  }

  /**
   * Status filter choices: fixed employment/lifecycle labels plus statuses created in Rider Settings.
   *
   * @return list<array{value: string, label: string}>
   */
  private function riderStatusFilterOptions(): array
  {
    return Riders::statusFilterOptions();
  }

  /**
   * Restrict the report query to the rider's display_status (employment label fallback).
   * Accepts a single value, comma-separated list, or array (Status multi-select).
   */
  private function applyRiderStatusFilter($query, Request $request): void
  {
    $raw = $request->filled('bike_assignment_status')
      ? $request->input('bike_assignment_status')
      : $request->input('status');

    if (is_array($raw)) {
      $statuses = $raw;
    } else {
      $statuses = preg_split('/\s*,\s*/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    $normalized = [];
    foreach ($statuses as $status) {
      $status = trim((string) $status);
      if ($status === '') {
        continue;
      }
      if (preg_match('/^\d+$/', $status)) {
        $mapped = General::RiderStatus((int) $status);
        if ($mapped !== 'not-set') {
          $status = $mapped;
        }
      }
      $normalized[] = $status;
    }
    $normalized = array_values(array_unique($normalized));

    if ($normalized === []) {
      return;
    }

    if (count($normalized) === 1) {
      Riders::applyCurrentStatusFilter($query, $normalized[0]);

      return;
    }

    $query->where(function ($outer) use ($normalized) {
      foreach ($normalized as $status) {
        $outer->orWhere(function ($inner) use ($status) {
          Riders::applyCurrentStatusFilter($inner, $status);
        });
      }
    });
  }

  /**
   * Build Status multi-select counts from the current tab's rider pool (pre status filter).
   *
   * @param  \Illuminate\Database\Eloquent\Builder  $query
   * @return list<array{label: string, count: int}>
   */
  private function riderReportStatusCounts($query): array
  {
    $rows = $query->get(['id', 'status', 'display_status']);
    // Group case-insensitively so "vacation" / "Vacation" count as one status.
    $counts = [];
    $labels = [];
    foreach ($rows as $rider) {
      $label = Riders::currentStatusDisplay($rider)['label'] ?: 'Unknown';
      $key = strtolower($label);
      $counts[$key] = ($counts[$key] ?? 0) + 1;
      if (! isset($labels[$key])) {
        $labels[$key] = $label;
      }
    }
    arsort($counts);

    $out = [];
    foreach ($counts as $key => $count) {
      $out[] = ['label' => (string) ($labels[$key] ?? $key), 'count' => (int) $count];
    }

    return $out;
  }

  /**
   * WPS tab banner totals: this-month payable, ATM-rounded Amount, and balance.
   *
   * @param  \Illuminate\Support\Collection<int|string, mixed>  $riderAccountMap  rider id => account_id
   * @param  array<int, string>  $salikMonthValues
   * @return array{total_amount: float, total_payable: float, total_balance: float, total_additions: float, total_deductions: float, total_paid: float}
   */
  private function aggregateWpsRiderReportStats(
    $riderAccountMap,
    string $fromMonth,
    string $toMonth,
    array $salikMonthValues,
    float $defaultWpsSalary,
    $wpsSalaryByRider = null
  ): array {
    $zeros = [
      'total_amount' => 0.0,
      'total_payable' => 0.0,
      'total_balance' => 0.0,
      'total_additions' => 0.0,
      'total_deductions' => 0.0,
      'total_paid' => 0.0,
    ];

    $riderIds = $riderAccountMap->keys()->filter()->values()->all();
    if ($riderIds === []) {
      return $zeros;
    }

    $accountIds = $riderAccountMap->filter()->unique()->values()->all();

    $invoiceTotals = company_table('rider_invoices')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $voucherByRider = [];
    $voucherRows = company_table('vouchers')
      ->whereIn('ref_id', $riderIds)
      ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('ref_id', 'voucher_type', DB::raw('SUM(amount) as total'))
      ->groupBy('ref_id', 'voucher_type')
      ->get();
    foreach ($voucherRows as $row) {
      $voucherByRider[$row->ref_id][$row->voucher_type] = (float) $row->total;
    }

    $rtaTotals = company_table('rta_fines')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $salikTotals = company_table('saliks')
      ->whereIn('rider_id', $riderIds)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $fuelTotals = $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth);
    $maByAccount = !empty($accountIds)
      ? $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth)
      : collect();
    $visaTotals = $this->visaInstallmentTotalsByRider(
      $riderIds,
      $accountIds,
      $fromMonth,
      $toMonth,
      $salikMonthValues
    );

    $previousBalances = collect();
    $paidByAccount = collect();
    $jvByAccount = collect();
    if (!empty($accountIds)) {
      $previousBalances = Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
        ->groupBy('account_id')
        ->pluck('balance', 'account_id');

      $paidByAccount = \App\Models\Payment::whereIn('payee_account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('payee_account_id', DB::raw('SUM(amount) as total'))
        ->groupBy('payee_account_id')
        ->pluck('total', 'payee_account_id');

      $jvByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->select('account_id', DB::raw('SUM(credit - debit) as total'))
        ->groupBy('account_id')
        ->pluck('total', 'account_id');
    }

    $sumPayable = 0.0;
    $sumAmount = 0.0;
    $sumBalance = 0.0;
    $sumPaid = 0.0;

    foreach ($riderAccountMap as $riderId => $accountId) {
      $vouchers = $voucherByRider[$riderId] ?? [];
      $totalAmount = (float) ($invoiceTotals[$riderId] ?? 0);
      $vc = (float) ($vouchers['VC'] ?? 0);
      $cod = (float) ($vouchers['COD'] ?? 0);
      $rta = (float) ($rtaTotals[$riderId] ?? 0);
      $salik = (float) ($salikTotals[$riderId] ?? 0);
      $fuel = (float) ($fuelTotals[$riderId] ?? 0);
      $ma = $accountId ? (float) ($maByAccount[$accountId] ?? 0) : 0.0;
      $visa = (float) ($visaTotals[$riderId] ?? 0);
      $jv = $accountId ? (float) ($jvByAccount[$accountId] ?? 0) : 0.0;
      $advance = (float) ($vouchers['AL'] ?? 0);
      $penalty = (float) ($vouchers['PN'] ?? 0);
      $incentive = (float) ($vouchers['INC'] ?? 0);
      $paid = $accountId ? (float) ($paidByAccount[$accountId] ?? 0) : 0.0;
      $previousBalance = $accountId ? (float) ($previousBalances[$accountId] ?? 0) : 0.0;

      $components = $this->riderReportPayableComponents(
        $totalAmount,
        $vc,
        $cod,
        $rta,
        $salik,
        $fuel,
        $ma,
        $advance,
        $penalty,
        $visa,
        $jv,
        $incentive,
        $previousBalance
      );
      $payable = $components['payable'];
      $riderSalaryRaw = is_array($wpsSalaryByRider) || $wpsSalaryByRider instanceof \Illuminate\Support\Collection
        ? ($wpsSalaryByRider[$riderId] ?? null)
        : null;
      $riderWpsSalary = $riderSalaryRaw !== null && $riderSalaryRaw !== ''
        ? (float) $riderSalaryRaw
        : $defaultWpsSalary;
      $wpsPayable = max(0.0, $payable - $previousBalance);
      $amountExact = $wpsPayable - $riderWpsSalary;
      $wpsAmount = $amountExact >= 0
        ? 0.0
        : -1.0 * (float) (ceil(abs($amountExact) / 100) * 100);

      $sumPayable += $wpsPayable;
      $sumAmount += $wpsAmount;
      $sumPaid += $paid;
      $sumBalance += ($payable - $paid);
    }

    return [
      'total_amount' => $sumAmount,
      'total_payable' => $sumPayable,
      'total_balance' => $sumBalance,
      'total_additions' => 0.0,
      'total_deductions' => 0.0,
      'total_paid' => $sumPaid,
    ];
  }

  /**
   * Visa Expenses Reports tab: riders and employees in the payroll-style report.
   *
   * @param  array<int, string>  $salikMonthValues
   * @return array<string, mixed>
   */
  private function peopleReportCombinedData(
    Request $request,
    string $fromMonth,
    string $toMonth,
    Carbon $fromCarbon,
    Carbon $toCarbon,
    string $billingMonthLabel,
    array $salikMonthValues,
    string $reportMode = 'report'
  ): array {
    $riderQuery = Riders::with(['customer', 'bikes']);
    $includeEmployees = true;

    if ($request->rider_id && $request->rider_id !== '') {
      $riderQuery->where('id', $request->rider_id);
      $includeEmployees = false;
    }
    if ($this->applyRiderReportProjectFilter($riderQuery, $request)) {
      $includeEmployees = false;
    }
    if ($request->designation && $request->designation !== '') {
      $riderQuery->where('designation', $request->designation);
    }
    if ($request->filled('wps_status')) {
      $riderQuery->where('wps', $request->wps_status);
    }

    $quickSearch = trim((string) $request->quick_search);
    if ($quickSearch !== '') {
      $riderQuery->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('rider_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('wps', 'like', '%' . $quickSearch . '%')
          ->orWhere('emirate_hub', 'like', '%' . $quickSearch . '%')
          ->orWhere('designation', 'like', '%' . $quickSearch . '%')
          ->orWhereHas('customer', function ($customerQuery) use ($quickSearch) {
            $customerQuery->where('name', 'like', '%' . $quickSearch . '%');
          });
      });
    }

    $employeeQuery = Employee::with('department');
    if ($request->designation && $request->designation !== '') {
      $employeeQuery->where('designation', $request->designation);
    }
    if ($request->filled('wps_status')) {
      $employeeQuery->where('wps', $request->wps_status);
    }
    if ($quickSearch !== '') {
      $employeeQuery->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('employee_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('wps', 'like', '%' . $quickSearch . '%')
          ->orWhere('designation', 'like', '%' . $quickSearch . '%')
          ->orWhereHas('department', function ($departmentQuery) use ($quickSearch) {
            $departmentQuery->where('name', 'like', '%' . $quickSearch . '%');
          });
      });
    }

    $this->applyPayableSalaryTabToRiderQuery($riderQuery, $reportMode, $fromMonth, $toMonth, $salikMonthValues);

    $employeesForCounts = $includeEmployees ? (clone $employeeQuery)->get() : collect();
    if ($includeEmployees && ($reportMode === 'payable' || $reportMode === 'non_payable')) {
      $employeePayables = $this->peopleReportEmployeePayableAmounts($employeesForCounts, $fromMonth, $toMonth);
      $employeesForCounts = $employeesForCounts->filter(function ($employee) use ($employeePayables, $reportMode) {
        $isPayable = $this->riderHasPayableSalary((float) ($employeePayables[(int) $employee->id] ?? 0));

        return $reportMode === 'payable' ? $isPayable : ! $isPayable;
      })->values();
      $this->restrictQueryToIds($employeeQuery, $employeesForCounts->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    $statusCounts = $this->wpsCombinedStatusCounts(
      (clone $riderQuery)->setEagerLoads([]),
      $employeesForCounts
    );

    $this->applyRiderStatusFilter($riderQuery, $request);
    $selectedStatuses = $this->riderReportSelectedStatuses($request);

    $riders = $riderQuery->orderBy('name')->get();
    $employees = $includeEmployees ? $employeeQuery->orderBy('name')->get() : collect();
    if ($selectedStatuses !== []) {
      $employees = $employees->filter(function ($employee) use ($selectedStatuses) {
        $label = strtolower($this->employeeWpsStatusDisplay($employee->status)['label']);
        foreach ($selectedStatuses as $status) {
          if (strtolower(trim((string) $status)) === $label) {
            return true;
          }
        }

        return false;
      })->values();
    }

    $people = collect();
    foreach ($riders as $rider) {
      $people->push(['kind' => 'rider', 'name' => (string) $rider->name, 'rider' => $rider, 'employee' => null]);
    }
    foreach ($employees as $employee) {
      $people->push(['kind' => 'employee', 'name' => (string) $employee->name, 'rider' => null, 'employee' => $employee]);
    }
    $people = $people->sortBy(function ($row) {
      return strtolower(trim((string) $row['name'])) . '|' . $row['kind'];
    }, SORT_NATURAL)->values();

    $perPage = $request->get('per_page', 25);
    if ($perPage === 'all' || $perPage === '-1' || $perPage == -1) {
      $perPage = max(1, $people->count());
    } else {
      $perPage = (int) $perPage;
      if ($perPage <= 0) {
        $perPage = 25;
      }
    }
    $page = (int) ($request->get('page') ?: 1);
    $totalCount = $people->count();
    $pagePeople = $people->forPage($page, $perPage)->values();

    $allRiderIds = $riders->pluck('id')->filter()->values()->all();
    $allAccountIds = $riders->pluck('account_id')->filter()->unique()->values()->all();
    $riderStats = $this->aggregateRiderReportStats($allRiderIds, $allAccountIds, $fromMonth, $toMonth, $salikMonthValues);
    $employeeStats = $this->aggregatePeopleEmployeeReportStats($employees, $fromMonth, $toMonth);
    $overallStats = [
      'total_amount' => $riderStats['total_amount'] + $employeeStats['total_amount'],
      'total_additions' => $riderStats['total_additions'] + $employeeStats['total_additions'],
      'total_deductions' => $riderStats['total_deductions'] + $employeeStats['total_deductions'],
      'total_payable' => $riderStats['total_payable'] + $employeeStats['total_payable'],
      'total_paid' => $riderStats['total_paid'] + $employeeStats['total_paid'],
      'total_balance' => $riderStats['total_balance'] + $employeeStats['total_balance'],
    ];

    $pageRiders = $pagePeople->where('kind', 'rider')->pluck('rider')->filter()->values();
    $pageEmployees = $pagePeople->where('kind', 'employee')->pluck('employee')->filter()->values();
    $riderRows = $this->peopleReportRiderRows($pageRiders, $fromMonth, $toMonth, $fromCarbon, $toCarbon, $billingMonthLabel, $salikMonthValues);
    $employeeRows = $this->peopleReportEmployeeRows($pageEmployees, $fromMonth, $toMonth, $billingMonthLabel);

    $fmt = static fn ($n) => number_format((float) $n, 2);
    $data = '';
    $sums = [
      'invoice' => 0.0, 'vc' => 0.0, 'cod' => 0.0, 'rta' => 0.0, 'salik' => 0.0, 'fuel' => 0.0,
      'ma' => 0.0, 'visa' => 0.0, 'jv' => 0.0, 'advance' => 0.0, 'penalty' => 0.0, 'incentive' => 0.0,
      'previous' => 0.0, 'payable' => 0.0, 'paid' => 0.0, 'balance' => 0.0,
    ];
    foreach ($pagePeople as $person) {
      $row = $person['kind'] === 'rider'
        ? ($riderRows[(int) $person['rider']->id] ?? null)
        : ($employeeRows[(int) $person['employee']->id] ?? null);
      if (! $row) {
        continue;
      }
      $data .= $row['html'];
      foreach ($sums as $key => $value) {
        $sums[$key] = $value + (float) ($row['sums'][$key] ?? 0);
      }
    }

    if ($pagePeople->count() > 0) {
      $data .= '<tr class="font-weight-bold total-row">';
      $data .= '<td style="font-weight:700;color:#000;">Totals</td>';
      $data .= str_repeat('<td></td>', 9);
      foreach (['invoice', 'vc', 'cod', 'rta', 'salik', 'fuel', 'ma', 'visa', 'jv', 'advance', 'penalty', 'incentive', 'previous', 'payable', 'paid', 'balance'] as $key) {
        $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sums[$key]) . '</td>';
      }
      $data .= '</tr>';
    }

    $paginationLinks = view('components.global-pagination', [
      'paginator' => new \Illuminate\Pagination\LengthAwarePaginator(
        $pagePeople,
        $totalCount,
        max(1, (int) $perPage),
        $page,
        ['path' => url()->current(), 'query' => $request->query()]
      ),
      'perPageOptions' => [20, 50, 100, -1],
      'theme' => 'demo',
      'itemLabel' => 'people',
    ])->render();

    return [
      'data' => $data,
      'report_mode' => $reportMode,
      'billing_month_label' => $billingMonthLabel,
      'riders_count' => $totalCount,
      'total_amount' => $overallStats['total_amount'],
      'total_additions' => $overallStats['total_additions'],
      'total_deductions' => $overallStats['total_deductions'],
      'total_payable' => $overallStats['total_payable'],
      'total_paid' => $overallStats['total_paid'],
      'total_balance' => $overallStats['total_balance'],
      'status_counts' => $statusCounts,
      'paginationLinks' => $paginationLinks,
      'totalCount' => $totalCount,
      'perPage' => $perPage,
      'page' => $page,
    ];
  }

  /**
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return array{total_amount: float, total_additions: float, total_deductions: float, total_payable: float, total_paid: float, total_balance: float}
   */
  private function aggregatePeopleEmployeeReportStats($employees, string $fromMonth, string $toMonth): array
  {
    $zeros = [
      'total_amount' => 0.0,
      'total_additions' => 0.0,
      'total_deductions' => 0.0,
      'total_payable' => 0.0,
      'total_paid' => 0.0,
      'total_balance' => 0.0,
    ];
    if ($employees->isEmpty()) {
      return $zeros;
    }
    $metrics = $this->wpsEmployeePageMetrics($employees, $fromMonth, $toMonth, 0.0, true);
    $invoiceTotals = company_table('employee_invoices')
      ->whereIn('employee_id', $employees->pluck('id')->all())
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('employee_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('employee_id')
      ->pluck('total', 'employee_id');

    $sumInvoice = 0.0;
    $sumPayable = 0.0;
    $sumPaid = 0.0;
    $sumBalance = 0.0;
    foreach ($employees as $employee) {
      $row = $metrics[(int) $employee->id] ?? ['payable' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
      $invoice = (float) ($invoiceTotals[$employee->id] ?? 0);
      $paid = (float) ($row['paid'] ?? 0);
      $balance = (float) ($row['balance'] ?? 0);
      $payable = $balance + $paid;
      $sumInvoice += $invoice;
      $sumPayable += $payable;
      $sumPaid += $paid;
      $sumBalance += $balance;
    }

    return [
      'total_amount' => $sumInvoice,
      'total_additions' => 0.0,
      'total_deductions' => max(0.0, $sumInvoice - $sumPayable),
      'total_payable' => $sumPayable,
      'total_paid' => $sumPaid,
      'total_balance' => $sumBalance,
    ];
  }

  /**
   * @param  \Illuminate\Support\Collection<int, \App\Models\Riders>  $riders
   * @param  array<int, string>  $salikMonthValues
   * @return array<int, array{html: string, sums: array<string, float>}>
   */
  private function peopleReportRiderRows($riders, string $fromMonth, string $toMonth, Carbon $fromCarbon, Carbon $toCarbon, string $billingMonthLabel, array $salikMonthValues): array
  {
    $out = [];
    if ($riders->isEmpty()) {
      return $out;
    }

    $riderIds = $riders->pluck('id')->filter()->values()->all();
    $accountIds = $riders->pluck('account_id')->filter()->unique()->values()->all();

    $invoiceTotals = company_table('rider_invoices')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $voucherByRider = [];
    $voucherRows = company_table('vouchers')
      ->whereIn('ref_id', $riderIds)
      ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('ref_id', 'voucher_type', DB::raw('SUM(amount) as total'))
      ->groupBy('ref_id', 'voucher_type')
      ->get();
    foreach ($voucherRows as $row) {
      $voucherByRider[$row->ref_id][$row->voucher_type] = (float) $row->total;
    }

    $rtaTotals = company_table('rta_fines')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');
    $salikTotals = company_table('saliks')
      ->whereIn('rider_id', $riderIds)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');
    $fuelTotals = $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth);
    $maByAccount = ! empty($accountIds) ? $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth) : collect();
    $visaTotals = $this->visaInstallmentTotalsByRider($riderIds, $accountIds, $fromMonth, $toMonth, $salikMonthValues);

    $previousBalances = collect();
    $paidByAccount = collect();
    $jvByAccount = collect();
    if (! empty($accountIds)) {
      $previousBalances = Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
        ->groupBy('account_id')
        ->pluck('balance', 'account_id');
      $paidByAccount = \App\Models\Payment::whereIn('payee_account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->select('payee_account_id', DB::raw('SUM(amount) as total'))
        ->groupBy('payee_account_id')
        ->pluck('total', 'payee_account_id');
      $jvByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')->where('voucher_type', 'JV')->select('id'));
            });
        })
        ->select('account_id', DB::raw('SUM(credit - debit) as total'))
        ->groupBy('account_id')
        ->pluck('total', 'account_id');
    }

    $fmt = static fn ($n) => number_format((float) $n, 2);
    foreach ($riders as $rider) {
      $vouchers = $voucherByRider[$rider->id] ?? [];
      $totalAmount = (float) ($invoiceTotals[$rider->id] ?? 0);
      $vc = (float) ($vouchers['VC'] ?? 0);
      $cod = (float) ($vouchers['COD'] ?? 0);
      $rta = (float) ($rtaTotals[$rider->id] ?? 0);
      $salik = (float) ($salikTotals[$rider->id] ?? 0);
      $fuel = (float) ($fuelTotals[$rider->id] ?? 0);
      $ma = $rider->account_id ? (float) ($maByAccount[$rider->account_id] ?? 0) : 0.0;
      $visa = (float) ($visaTotals[$rider->id] ?? 0);
      $jv = $rider->account_id ? (float) ($jvByAccount[$rider->account_id] ?? 0) : 0.0;
      $advance = (float) ($vouchers['AL'] ?? 0);
      $penalty = (float) ($vouchers['PN'] ?? 0);
      $incentive = (float) ($vouchers['INC'] ?? 0);
      $paid = $rider->account_id ? (float) ($paidByAccount[$rider->account_id] ?? 0) : 0.0;
      $previousBalance = $rider->account_id ? (float) ($previousBalances[$rider->account_id] ?? 0) : 0.0;
      $components = $this->riderReportPayableComponents($totalAmount, $vc, $cod, $rta, $salik, $fuel, $ma, $advance, $penalty, $visa, $jv, $incentive, $previousBalance);
      $payable = $components['payable'];
      $balance = $payable - $paid;
      $statusDisplay = Riders::currentStatusDisplay($rider);
      $detailUrl = route('reports.rider_report_detail', [
        'rider' => $rider->id,
        'from_month' => $fromCarbon->format('Y-m'),
        'to_month' => $toCarbon->format('Y-m'),
        'billing_months' => $this->riderReportSelectedMonthParam(),
      ]);
      $hvInitials = collect(explode(' ', (string) $rider->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
      $hvPhoto = '';
      if (! empty($rider->image_name) && $rider->image_name !== 'default.png') {
        $hvPhoto = (string) (storage_url('profile/' . $rider->image_name) ?? '');
      }
      $nameCell = '<a target="_blank" href="' . route('riders.show', $rider->id) . '" class="emp-name-link"'
        . ' data-hv-id="' . e($rider->rider_id) . '" data-hv-name="' . e($rider->name) . '"'
        . ' data-hv-photo="' . e($hvPhoto) . '" data-hv-initials="' . e(strtoupper($hvInitials)) . '">'
        . e($rider->name) . '</a>';

      $html = '<tr>';
      $html .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->rider_id) . '</td>';
      $html .= '<td><span class="badge bg-label-info">Rider</span></td>';
      $html .= '<td>' . $nameCell . '</td>';
      $html .= '<td><span class="badge ' . $statusDisplay['badge'] . '">' . e($statusDisplay['label']) . '</span></td>';
      $html .= '<td>' . e($rider->emirate_hub) . '</td>';
      $html .= '<td>' . e($rider->designation) . '</td>';
      $html .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($rider->person_code) . '</td>';
      $html .= '<td>' . e($rider->wps) . '</td>';
      $html .= '<td>' . e(optional($rider->customer)->name) . '</td>';
      $html .= '<td><a target="_blank" href="' . e($detailUrl) . '">' . e($billingMonthLabel) . '</a></td>';
      foreach ([$totalAmount, $vc, $cod, $rta, $salik, $fuel, $ma, $visa, $jv, $advance, $penalty, $incentive, $previousBalance, $payable, $paid, $balance] as $num) {
        $html .= '<td align="center">' . $fmt($num) . '</td>';
      }
      $html .= '</tr>';

      $out[(int) $rider->id] = [
        'html' => $html,
        'sums' => [
          'invoice' => $totalAmount, 'vc' => $vc, 'cod' => $cod, 'rta' => $rta, 'salik' => $salik,
          'fuel' => $fuel, 'ma' => $ma, 'visa' => $visa, 'jv' => $jv, 'advance' => $advance,
          'penalty' => $penalty, 'incentive' => $incentive, 'previous' => $previousBalance,
          'payable' => $payable, 'paid' => $paid, 'balance' => $balance,
        ],
      ];
    }

    return $out;
  }

  /**
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return array<int, array{html: string, sums: array<string, float>}>
   */
  private function peopleReportEmployeeRows($employees, string $fromMonth, string $toMonth, string $billingMonthLabel): array
  {
    $out = [];
    if ($employees->isEmpty()) {
      return $out;
    }
    $metrics = $this->wpsEmployeePageMetrics($employees, $fromMonth, $toMonth, 0.0, true);
    $invoiceTotals = company_table('employee_invoices')
      ->whereIn('employee_id', $employees->pluck('id')->all())
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('employee_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('employee_id')
      ->pluck('total', 'employee_id');
    $fmt = static fn ($n) => number_format((float) $n, 2);

    foreach ($employees as $employee) {
      $row = $metrics[(int) $employee->id] ?? ['payable' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
      $invoice = (float) ($invoiceTotals[$employee->id] ?? 0);
      $paid = (float) ($row['paid'] ?? 0);
      $balance = (float) ($row['balance'] ?? 0);
      $payable = $balance + $paid;
      $previous = $payable - (float) ($row['payable'] ?? 0);
      $statusDisplay = $this->employeeWpsStatusDisplay($employee->status);
      $project = trim((string) (optional($employee->department)->name ?: $employee->designation));
      $hvInitials = collect(explode(' ', (string) $employee->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
      $nameCell = '<a target="_blank" href="' . route('employees.show', $employee->id) . '" class="emp-name-link"'
        . ' data-hv-id="' . e($employee->employee_id) . '" data-hv-name="' . e($employee->name) . '"'
        . ' data-hv-photo="' . e((string) ($employee->profile_image_url ?? '')) . '"'
        . ' data-hv-initials="' . e(strtoupper($hvInitials)) . '">' . e($employee->name) . '</a>';
      $detailUrl = route('employee.invoices', $employee->id);

      $html = '<tr>';
      $html .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($employee->employee_id) . '</td>';
      $html .= '<td><span class="badge bg-label-primary">Employee</span></td>';
      $html .= '<td>' . $nameCell . '</td>';
      $html .= '<td><span class="badge ' . $statusDisplay['badge'] . '">' . e($statusDisplay['label']) . '</span></td>';
      $html .= '<td></td>';
      $html .= '<td>' . e($employee->designation) . '</td>';
      $html .= '<td class="excel-text" style="mso-number-format:\'\@\';">' . e($employee->person_code) . '</td>';
      $html .= '<td>' . e($employee->wps) . '</td>';
      $html .= '<td>' . e($project) . '</td>';
      $html .= '<td><a target="_blank" href="' . e($detailUrl) . '">' . e($billingMonthLabel) . '</a></td>';
      foreach ([$invoice, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, $previous, $payable, $paid, $balance] as $num) {
        $html .= '<td align="center">' . $fmt($num) . '</td>';
      }
      $html .= '</tr>';

      $out[(int) $employee->id] = [
        'html' => $html,
        'sums' => [
          'invoice' => $invoice, 'vc' => 0.0, 'cod' => 0.0, 'rta' => 0.0, 'salik' => 0.0,
          'fuel' => 0.0, 'ma' => 0.0, 'visa' => 0.0, 'jv' => 0.0, 'advance' => 0.0,
          'penalty' => 0.0, 'incentive' => 0.0, 'previous' => $previous,
          'payable' => $payable, 'paid' => $paid, 'balance' => $balance,
        ],
      ];
    }

    return $out;
  }

  /**
   * WPS tab: riders and employees whose wps value is WPS (Mohre), on one list.
   *
   * @param  array<int, string>  $salikMonthValues
   * @return array<string, mixed>
   */
  private function riderReportWpsCombinedData(
    Request $request,
    string $fromMonth,
    string $toMonth,
    Carbon $fromCarbon,
    Carbon $toCarbon,
    string $billingMonthLabel,
    array $salikMonthValues,
    float $defaultWpsSalary,
    string $wpsMohreValue
  ): array {
    $riderQuery = Riders::with(['customer', 'bikes'])->where('wps', $wpsMohreValue);
    $includeEmployees = true;

    if ($request->rider_id && $request->rider_id !== '') {
      $riderQuery->where('id', $request->rider_id);
      $includeEmployees = false;
    }
    if ($this->applyRiderReportProjectFilter($riderQuery, $request)) {
      $includeEmployees = false;
    }
    if ($request->designation && $request->designation !== '') {
      $riderQuery->where('designation', $request->designation);
    }

    $quickSearch = trim((string) $request->quick_search);
    if ($quickSearch !== '') {
      $riderQuery->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('rider_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('wps', 'like', '%' . $quickSearch . '%')
          ->orWhere('emirate_hub', 'like', '%' . $quickSearch . '%')
          ->orWhere('designation', 'like', '%' . $quickSearch . '%')
          ->orWhereHas('customer', function ($customerQuery) use ($quickSearch) {
            $customerQuery->where('name', 'like', '%' . $quickSearch . '%');
          });
      });
    }

    $employeeQuery = Employee::with('department')->where('wps', $wpsMohreValue);
    if ($request->designation && $request->designation !== '') {
      $employeeQuery->where('designation', $request->designation);
    }
    if ($quickSearch !== '') {
      $employeeQuery->where(function ($query) use ($quickSearch) {
        $query->where('name', 'like', '%' . $quickSearch . '%')
          ->orWhere('employee_id', 'like', '%' . $quickSearch . '%')
          ->orWhere('person_code', 'like', '%' . $quickSearch . '%')
          ->orWhere('wps', 'like', '%' . $quickSearch . '%')
          ->orWhere('designation', 'like', '%' . $quickSearch . '%')
          ->orWhereHas('department', function ($departmentQuery) use ($quickSearch) {
            $departmentQuery->where('name', 'like', '%' . $quickSearch . '%');
          });
      });
    }

    $employeesForCounts = $includeEmployees ? (clone $employeeQuery)->get() : collect();
    $statusCounts = $this->wpsCombinedStatusCounts(
      (clone $riderQuery)->setEagerLoads([]),
      $employeesForCounts
    );

    $this->applyRiderStatusFilter($riderQuery, $request);
    $selectedStatuses = $this->riderReportSelectedStatuses($request);

    $riders = $riderQuery->orderBy('name')->get();
    $employees = $includeEmployees ? $employeeQuery->orderBy('name')->get() : collect();
    if ($selectedStatuses !== []) {
      $employees = $employees->filter(function ($employee) use ($selectedStatuses) {
        $label = strtolower($this->employeeWpsStatusDisplay($employee->status)['label']);
        foreach ($selectedStatuses as $status) {
          $wanted = strtolower(trim((string) $status));
          if ($wanted === $label) {
            return true;
          }
          if (in_array($wanted, ['absconder', 'absconded'], true) && in_array($label, ['absconder', 'absconded'], true)) {
            return true;
          }
        }

        return false;
      })->values();
    }

    $people = collect();
    foreach ($riders as $rider) {
      $people->push([
        'kind' => 'rider',
        'name' => (string) $rider->name,
        'rider' => $rider,
        'employee' => null,
      ]);
    }
    foreach ($employees as $employee) {
      $people->push([
        'kind' => 'employee',
        'name' => (string) $employee->name,
        'rider' => null,
        'employee' => $employee,
      ]);
    }
    $people = $people->sortBy(function ($row) {
      return strtolower(trim((string) $row['name'])) . '|' . $row['kind'];
    }, SORT_NATURAL)->values();

    $perPage = $request->get('per_page', 25);
    if ($perPage === 'all' || $perPage === '-1' || $perPage == -1) {
      $perPage = max(1, $people->count());
    } else {
      $perPage = (int) $perPage;
      if ($perPage <= 0) {
        $perPage = 25;
      }
    }

    $page = (int) ($request->get('page') ?: 1);
    $totalCount = $people->count();
    $pagePeople = $people->forPage($page, $perPage)->values();

    $allRiderAccountMap = $riders->pluck('account_id', 'id');
    $allWpsSalaryMap = $riders->pluck('wps_salary', 'id');
    $riderStats = $this->aggregateWpsRiderReportStats(
      $allRiderAccountMap,
      $fromMonth,
      $toMonth,
      $salikMonthValues,
      $defaultWpsSalary,
      $allWpsSalaryMap
    );
    $employeeStats = $this->aggregateWpsEmployeeReportStats(
      $employees,
      $fromMonth,
      $toMonth,
      $defaultWpsSalary
    );
    $overallStats = [
      'total_amount' => $riderStats['total_amount'] + $employeeStats['total_amount'],
      'total_payable' => $riderStats['total_payable'] + $employeeStats['total_payable'],
      'total_balance' => $riderStats['total_balance'] + $employeeStats['total_balance'],
      'total_paid' => $riderStats['total_paid'] + $employeeStats['total_paid'],
    ];

    $pageRiders = $pagePeople->where('kind', 'rider')->pluck('rider')->filter();
    $pageEmployees = $pagePeople->where('kind', 'employee')->pluck('employee')->filter();
    $riderMetrics = $this->wpsRiderPageMetrics(
      $pageRiders,
      $fromMonth,
      $toMonth,
      $salikMonthValues,
      $defaultWpsSalary
    );
    $employeeMetrics = $this->wpsEmployeePageMetrics(
      $pageEmployees,
      $fromMonth,
      $toMonth,
      $defaultWpsSalary
    );

    $fmt = static fn ($n) => number_format((float) $n, 2);
    $data = '';
    $sumPayable = 0.0;
    $sumWpsSalary = 0.0;
    $sumAmount = 0.0;

    foreach ($pagePeople as $person) {
      if ($person['kind'] === 'rider') {
        $rider = $person['rider'];
        $metrics = $riderMetrics[$rider->id] ?? [
          'payable' => 0.0,
          'salary' => $defaultWpsSalary,
          'amount' => 0.0,
          'amount_exact' => 0.0,
        ];
        $data .= $this->renderWpsRiderRow(
          $rider,
          $metrics,
          $fromCarbon,
          $toCarbon,
          $billingMonthLabel,
          $wpsMohreValue,
          $fmt
        );
      } else {
        $employee = $person['employee'];
        $metrics = $employeeMetrics[$employee->id] ?? [
          'payable' => 0.0,
          'salary' => $defaultWpsSalary,
          'amount' => 0.0,
          'amount_exact' => 0.0,
        ];
        $data .= $this->renderWpsEmployeeRow(
          $employee,
          $metrics,
          $billingMonthLabel,
          $wpsMohreValue,
          $fmt
        );
      }
      $sumPayable += (float) ($metrics['payable'] ?? 0);
      $sumWpsSalary += (float) ($metrics['salary'] ?? 0);
      $sumAmount += (float) ($metrics['amount'] ?? 0);
    }

    if ($pagePeople->count() > 0) {
      $data .= '<tr class="font-weight-bold total-row">';
      $data .= '<td style="font-weight:700;color:#000;">Totals</td>';
      $data .= str_repeat('<td></td>', 7);
      $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumPayable) . '</td>';
      $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumWpsSalary) . '</td>';
      $data .= '<td style="text-align:center;font-weight:700;color:#000;">' . $fmt($sumAmount) . '</td>';
      $data .= '</tr>';
    }

    $paginationLinks = view('components.global-pagination', [
      'paginator' => new \Illuminate\Pagination\LengthAwarePaginator(
        $pagePeople,
        $totalCount,
        max(1, (int) $perPage),
        $page,
        ['path' => url()->current(), 'query' => $request->query()]
      ),
      'perPageOptions' => [20, 50, 100, -1],
      'theme' => 'demo',
      'itemLabel' => 'people',
    ])->render();

    return [
      'data' => $data,
      'report_mode' => 'wps',
      'wps_salary' => $defaultWpsSalary,
      'billing_month_label' => $billingMonthLabel,
      'riders_count' => $totalCount,
      'total_amount' => $overallStats['total_amount'],
      'total_additions' => 0.0,
      'total_deductions' => 0.0,
      'total_payable' => $overallStats['total_payable'],
      'total_paid' => $overallStats['total_paid'],
      'total_balance' => $overallStats['total_balance'],
      'status_counts' => $statusCounts,
      'paginationLinks' => $paginationLinks,
      'totalCount' => $totalCount,
      'perPage' => $perPage,
      'page' => $page,
    ];
  }

  /**
   * @return list<string>
   */
  private function riderReportSelectedStatuses(Request $request): array
  {
    $raw = $request->filled('bike_assignment_status')
      ? $request->input('bike_assignment_status')
      : $request->input('status');

    if (is_array($raw)) {
      $statuses = $raw;
    } else {
      $statuses = preg_split('/\s*,\s*/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    $normalized = [];
    foreach ($statuses as $status) {
      $status = trim((string) $status);
      if ($status === '') {
        continue;
      }
      if (preg_match('/^\d+$/', $status)) {
        $mapped = General::RiderStatus((int) $status);
        if ($mapped !== 'not-set') {
          $status = $mapped;
        }
      }
      $normalized[] = $status;
    }

    return array_values(array_unique($normalized));
  }

  /**
   * @param  \Illuminate\Database\Eloquent\Builder  $riderQuery
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return list<array{label: string, count: int}>
   */
  private function wpsCombinedStatusCounts($riderQuery, $employees): array
  {
    $counts = [];
    $labels = [];
    foreach ($riderQuery->get(['id', 'status', 'display_status']) as $rider) {
      $label = Riders::currentStatusDisplay($rider)['label'] ?: 'Unknown';
      $key = strtolower($label);
      $counts[$key] = ($counts[$key] ?? 0) + 1;
      if (! isset($labels[$key])) {
        $labels[$key] = $label;
      }
    }
    foreach ($employees as $employee) {
      $label = $this->employeeWpsStatusDisplay($employee->status)['label'];
      $key = strtolower($label);
      $counts[$key] = ($counts[$key] ?? 0) + 1;
      if (! isset($labels[$key])) {
        $labels[$key] = $label;
      }
    }
    arsort($counts);

    $out = [];
    foreach ($counts as $key => $count) {
      $out[] = ['label' => (string) ($labels[$key] ?? $key), 'count' => (int) $count];
    }

    return $out;
  }

  /**
   * @return array{label: string, badge: string}
   */
  private function employeeWpsStatusDisplay($status): array
  {
    $raw = strtolower(trim((string) $status));
    $label = $raw !== '' ? ucwords(str_replace('_', ' ', $raw)) : 'Unknown';
    $badge = match ($raw) {
      'active' => 'bg-label-success',
      'inactive' => 'bg-label-danger',
      'on_leave', 'on leave' => 'bg-label-warning',
      default => 'bg-label-secondary',
    };

    return ['label' => $label, 'badge' => $badge];
  }

  /**
   * @param  \Illuminate\Support\Collection<int, \App\Models\Riders>  $riders
   * @param  array<int, string>  $salikMonthValues
   * @return array<int, array{payable: float, salary: float, amount: float, amount_exact: float}>
   */
  private function wpsRiderPageMetrics($riders, string $fromMonth, string $toMonth, array $salikMonthValues, float $defaultWpsSalary): array
  {
    $out = [];
    $riderIds = $riders->pluck('id')->filter()->values()->all();
    if ($riderIds === []) {
      return $out;
    }

    $accountIds = $riders->pluck('account_id')->filter()->unique()->values()->all();
    $invoiceTotals = company_table('rider_invoices')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $voucherByRider = [];
    $voucherRows = company_table('vouchers')
      ->whereIn('ref_id', $riderIds)
      ->whereIn('voucher_type', ['VC', 'COD', 'AL', 'PN', 'INC'])
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('ref_id', 'voucher_type', DB::raw('SUM(amount) as total'))
      ->groupBy('ref_id', 'voucher_type')
      ->get();
    foreach ($voucherRows as $row) {
      $voucherByRider[$row->ref_id][$row->voucher_type] = (float) $row->total;
    }

    $rtaTotals = company_table('rta_fines')
      ->whereIn('rider_id', $riderIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $salikTotals = company_table('saliks')
      ->whereIn('rider_id', $riderIds)
      ->where(function ($q) use ($fromMonth, $toMonth, $salikMonthValues) {
        $q->where(function ($dateQ) use ($fromMonth, $toMonth) {
          $this->constrainReportBillingMonths($dateQ, $fromMonth, $toMonth);
        })->orWhereIn('billing_month', $salikMonthValues);
      })
      ->select('rider_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('rider_id')
      ->pluck('total', 'rider_id');

    $fuelTotals = $this->fuelChargeTotalsByRider($riderIds, $fromMonth, $toMonth);
    $maByAccount = ! empty($accountIds)
      ? $this->maintenanceChargeTotalsByAccount($accountIds, $fromMonth, $toMonth)
      : collect();
    $visaTotals = $this->visaInstallmentTotalsByRider(
      $riderIds,
      $accountIds,
      $fromMonth,
      $toMonth,
      $salikMonthValues
    );

    $previousBalances = collect();
    $jvByAccount = collect();
    if (! empty($accountIds)) {
      $previousBalances = Transactions::whereIn('account_id', $accountIds)
        ->whereDate('billing_month', '<', $fromMonth)
        ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
        ->groupBy('account_id')
        ->pluck('balance', 'account_id');

      $jvByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) {
          $q->where('reference_type', 'JV')
            ->orWhere(function ($inner) {
              $inner->where('reference_type', 'Voucher')
                ->whereIn('reference_id', company_table('vouchers')
                  ->where('voucher_type', 'JV')
                  ->select('id'));
            });
        })
        ->select('account_id', DB::raw('SUM(credit - debit) as total'))
        ->groupBy('account_id')
        ->pluck('total', 'account_id');
    }

    foreach ($riders as $rider) {
      $vouchers = $voucherByRider[$rider->id] ?? [];
      $previousBalance = $rider->account_id ? (float) ($previousBalances[$rider->account_id] ?? 0) : 0.0;
      $components = $this->riderReportPayableComponents(
        (float) ($invoiceTotals[$rider->id] ?? 0),
        (float) ($vouchers['VC'] ?? 0),
        (float) ($vouchers['COD'] ?? 0),
        (float) ($rtaTotals[$rider->id] ?? 0),
        (float) ($salikTotals[$rider->id] ?? 0),
        (float) ($fuelTotals[$rider->id] ?? 0),
        $rider->account_id ? (float) ($maByAccount[$rider->account_id] ?? 0) : 0.0,
        (float) ($vouchers['AL'] ?? 0),
        (float) ($vouchers['PN'] ?? 0),
        (float) ($visaTotals[$rider->id] ?? 0),
        $rider->account_id ? (float) ($jvByAccount[$rider->account_id] ?? 0) : 0.0,
        (float) ($vouchers['INC'] ?? 0),
        $previousBalance
      );
      $salary = $rider->wps_salary !== null && $rider->wps_salary !== ''
        ? (float) $rider->wps_salary
        : $defaultWpsSalary;
      $wpsPayable = max(0.0, $components['payable'] - $previousBalance);
      $amountExact = $wpsPayable - $salary;
      $wpsAmount = $amountExact >= 0
        ? 0.0
        : -1.0 * (float) (ceil(abs($amountExact) / 100) * 100);

      $out[(int) $rider->id] = [
        'payable' => $wpsPayable,
        'salary' => $salary,
        'amount' => $wpsAmount,
        'amount_exact' => $amountExact,
      ];
    }

    return $out;
  }

  /**
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return array{total_amount: float, total_payable: float, total_balance: float, total_paid: float}
   */
  private function aggregateWpsEmployeeReportStats($employees, string $fromMonth, string $toMonth, float $defaultWpsSalary): array
  {
    $zeros = [
      'total_amount' => 0.0,
      'total_payable' => 0.0,
      'total_balance' => 0.0,
      'total_paid' => 0.0,
    ];
    if ($employees->isEmpty()) {
      return $zeros;
    }

    $metrics = $this->wpsEmployeePageMetrics($employees, $fromMonth, $toMonth, $defaultWpsSalary, true);
    $sumAmount = 0.0;
    $sumPayable = 0.0;
    $sumBalance = 0.0;
    $sumPaid = 0.0;
    foreach ($metrics as $row) {
      $sumAmount += (float) $row['amount'];
      $sumPayable += (float) $row['payable'];
      $sumBalance += (float) ($row['balance'] ?? 0);
      $sumPaid += (float) ($row['paid'] ?? 0);
    }

    return [
      'total_amount' => $sumAmount,
      'total_payable' => $sumPayable,
      'total_balance' => $sumBalance,
      'total_paid' => $sumPaid,
    ];
  }

  /**
   * Employee WPS figures: this-month invoice net of ledger deductions/additions.
   *
   * @param  \Illuminate\Support\Collection<int, \App\Models\Employee>  $employees
   * @return array<int, array{payable: float, salary: float, amount: float, amount_exact: float, balance?: float, paid?: float}>
   */
  private function wpsEmployeePageMetrics($employees, string $fromMonth, string $toMonth, float $defaultWpsSalary, bool $withBalance = false): array
  {
    $out = [];
    $employeeIds = $employees->pluck('id')->filter()->values()->all();
    if ($employeeIds === []) {
      return $out;
    }

    $invoiceTotals = company_table('employee_invoices')
      ->whereIn('employee_id', $employeeIds)
      ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
      ->select('employee_id', DB::raw('SUM(total_amount) as total'))
      ->groupBy('employee_id')
      ->pluck('total', 'employee_id');

    $accountIds = $employees->pluck('account_id')->filter()->unique()->values()->all();
    $monthNetByAccount = collect();
    $previousByAccount = collect();
    $paidByAccount = collect();
    $excludedTypes = ['EmployeeInvoice', 'Invoice', 'PAY', 'PV', 'RV', 'RI'];

    if (! empty($accountIds)) {
      $monthNetByAccount = Transactions::whereIn('account_id', $accountIds)
        ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
        ->where(function ($q) use ($excludedTypes) {
          $q->whereNull('reference_type')
            ->orWhereNotIn('reference_type', $excludedTypes);
        })
        ->select('account_id', DB::raw('SUM(debit - credit) as net'))
        ->groupBy('account_id')
        ->pluck('net', 'account_id');

      if ($withBalance) {
        $previousByAccount = Transactions::whereIn('account_id', $accountIds)
          ->whereDate('billing_month', '<', $fromMonth)
          ->select('account_id', DB::raw('SUM(credit - debit) as balance'))
          ->groupBy('account_id')
          ->pluck('balance', 'account_id');

        $paidByAccount = \App\Models\Payment::whereIn('payee_account_id', $accountIds)
          ->when(true, fn ($monthQuery) => $this->constrainReportBillingMonths($monthQuery, $fromMonth, $toMonth))
          ->select('payee_account_id', DB::raw('SUM(amount) as total'))
          ->groupBy('payee_account_id')
          ->pluck('total', 'payee_account_id');
      }
    }

    foreach ($employees as $employee) {
      $invoice = (float) ($invoiceTotals[$employee->id] ?? 0);
      $net = $employee->account_id ? (float) ($monthNetByAccount[$employee->account_id] ?? 0) : 0.0;
      $wpsPayable = max(0.0, $invoice - $net);
      $salary = $defaultWpsSalary;
      $amountExact = $wpsPayable - $salary;
      $wpsAmount = $amountExact >= 0
        ? 0.0
        : -1.0 * (float) (ceil(abs($amountExact) / 100) * 100);

      $row = [
        'payable' => $wpsPayable,
        'salary' => $salary,
        'amount' => $wpsAmount,
        'amount_exact' => $amountExact,
      ];
      if ($withBalance) {
        $previous = $employee->account_id ? (float) ($previousByAccount[$employee->account_id] ?? 0) : 0.0;
        $paid = $employee->account_id ? (float) ($paidByAccount[$employee->account_id] ?? 0) : 0.0;
        $row['paid'] = $paid;
        $row['balance'] = ($wpsPayable + $previous) - $paid;
      }
      $out[(int) $employee->id] = $row;
    }

    return $out;
  }

  /**
   * @param  array{payable: float, salary: float, amount: float, amount_exact: float}  $metrics
   * @param  callable  $fmt
   */
  private function renderWpsRiderRow($rider, array $metrics, Carbon $fromCarbon, Carbon $toCarbon, string $billingMonthLabel, string $wpsMohreValue, $fmt): string
  {
    $statusDisplay = Riders::currentStatusDisplay($rider);
    $detailUrl = route('reports.rider_report_detail', [
      'rider' => $rider->id,
      'from_month' => $fromCarbon->format('Y-m'),
      'to_month' => $toCarbon->format('Y-m'),
      'billing_months' => $this->riderReportSelectedMonthParam(),
    ]);
    $hvInitials = collect(explode(' ', (string) $rider->name))
      ->map(fn ($p) => mb_substr($p, 0, 1))
      ->take(2)
      ->implode('');
    $hvPhoto = '';
    if (! empty($rider->image_name) && $rider->image_name !== 'default.png') {
      $hvPhoto = (string) (storage_url('profile/' . $rider->image_name) ?? '');
    }
    $nameCell = '<a target="_blank" href="' . route('riders.show', $rider->id) . '" class="emp-name-link"'
      . ' data-hv-id="' . e($rider->rider_id) . '"'
      . ' data-hv-name="' . e($rider->name) . '"'
      . ' data-hv-photo="' . e($hvPhoto) . '"'
      . ' data-hv-initials="' . e(strtoupper($hvInitials)) . '">'
      . e($rider->name) . '</a>';

    $wpsPayable = (float) $metrics['payable'];
    $wpsAmount = (float) $metrics['amount'];
    $payableClass = $wpsPayable > 0 ? 'rr-num pos' : 'rr-num zero';
    $amountClass = $wpsAmount < 0 ? 'rr-num neg' : 'rr-num zero';
    $amountTitle = 'title="' . e('Exact: ' . number_format((float) $metrics['amount_exact'], 2)) . '"';

    $html = '<tr>';
    $html .= '<td class="excel-text" style="mso-number-format:\'\@\';" title="' . e($rider->person_code) . '">' . e($rider->person_code) . '</td>';
    $html .= '<td class="excel-text" style="mso-number-format:\'\@\';" title="' . e($rider->rider_id) . '">' . e($rider->rider_id) . '</td>';
    $html .= '<td><span class="badge bg-label-info">Rider</span></td>';
    $html .= '<td class="rr-name-cell" title="' . e($rider->name) . '">' . $nameCell . '</td>';
    $html .= '<td title="' . e($statusDisplay['label']) . '"><span class="badge ' . $statusDisplay['badge'] . '">' . e($statusDisplay['label']) . '</span></td>';
    $html .= '<td>' . e($wpsMohreValue) . '</td>';
    $html .= '<td title="' . e(optional($rider->customer)->name) . '">' . e(optional($rider->customer)->name) . '</td>';
    $html .= '<td><a target="_blank" href="' . e($detailUrl) . '" title="View rider report details"><span class="rr-mon">' . e($billingMonthLabel) . '</span></a></td>';
    $html .= '<td align="center"><span class="' . $payableClass . '">' . $fmt($wpsPayable) . '</span></td>';
    $html .= '<td align="center"><span class="rr-num bold">' . $fmt($metrics['salary']) . '</span></td>';
    $html .= '<td align="center"><span class="' . $amountClass . '" ' . $amountTitle . '>' . $fmt($wpsAmount) . '</span></td>';
    $html .= '</tr>';

    return $html;
  }

  /**
   * @param  array{payable: float, salary: float, amount: float, amount_exact: float}  $metrics
   * @param  callable  $fmt
   */
  private function renderWpsEmployeeRow($employee, array $metrics, string $billingMonthLabel, string $wpsMohreValue, $fmt): string
  {
    $statusDisplay = $this->employeeWpsStatusDisplay($employee->status);
    $detailUrl = route('employee.invoices', $employee->id);
    $hvInitials = collect(explode(' ', (string) $employee->name))
      ->map(fn ($p) => mb_substr($p, 0, 1))
      ->take(2)
      ->implode('');
    $hvPhoto = (string) ($employee->profile_image_url ?? '');
    $nameCell = '<a target="_blank" href="' . route('employees.show', $employee->id) . '" class="emp-name-link"'
      . ' data-hv-id="' . e($employee->employee_id) . '"'
      . ' data-hv-name="' . e($employee->name) . '"'
      . ' data-hv-photo="' . e($hvPhoto) . '"'
      . ' data-hv-initials="' . e(strtoupper($hvInitials)) . '">'
      . e($employee->name) . '</a>';

    $project = trim((string) (optional($employee->department)->name ?: $employee->designation));
    $wpsPayable = (float) $metrics['payable'];
    $wpsAmount = (float) $metrics['amount'];
    $payableClass = $wpsPayable > 0 ? 'rr-num pos' : 'rr-num zero';
    $amountClass = $wpsAmount < 0 ? 'rr-num neg' : 'rr-num zero';
    $amountTitle = 'title="' . e('Exact: ' . number_format((float) $metrics['amount_exact'], 2)) . '"';

    $html = '<tr>';
    $html .= '<td class="excel-text" style="mso-number-format:\'\@\';" title="' . e($employee->person_code) . '">' . e($employee->person_code) . '</td>';
    $html .= '<td class="excel-text" style="mso-number-format:\'\@\';" title="' . e($employee->employee_id) . '">' . e($employee->employee_id) . '</td>';
    $html .= '<td><span class="badge bg-label-primary">Employee</span></td>';
    $html .= '<td class="rr-name-cell" title="' . e($employee->name) . '">' . $nameCell . '</td>';
    $html .= '<td title="' . e($statusDisplay['label']) . '"><span class="badge ' . $statusDisplay['badge'] . '">' . e($statusDisplay['label']) . '</span></td>';
    $html .= '<td>' . e($wpsMohreValue) . '</td>';
    $html .= '<td title="' . e($project) . '">' . e($project) . '</td>';
    $html .= '<td><a target="_blank" href="' . e($detailUrl) . '" title="View employee invoices"><span class="rr-mon">' . e($billingMonthLabel) . '</span></a></td>';
    $html .= '<td align="center"><span class="' . $payableClass . '">' . $fmt($wpsPayable) . '</span></td>';
    $html .= '<td align="center"><span class="rr-num bold">' . $fmt($metrics['salary']) . '</span></td>';
    $html .= '<td align="center"><span class="' . $amountClass . '" ' . $amountTitle . '>' . $fmt($wpsAmount) . '</span></td>';
    $html .= '</tr>';

    return $html;
  }
}
