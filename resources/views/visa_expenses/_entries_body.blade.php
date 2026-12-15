@include('visa_expenses.partials.ticket_modal_assets')
@php
$categoryId = (int) ($activeRenewalCategory->id ?? 0);
$categoryExpenseQuery = \App\Support\VisaRenewalCategoryService::expensesForAccountQuery(
(int) $account->id,
$account->rider_id ? (int) $account->rider_id : null,
$categoryId
);
$totalUnpaid = (clone $categoryExpenseQuery)->where('payment_status', 'unpaid')->sum('amount');
$totalPaid = (clone $categoryExpenseQuery)->where('payment_status', 'paid')->sum('amount');
$unpaidCount = (clone $categoryExpenseQuery)->where('payment_status', 'unpaid')->count();
$paidCount = (clone $categoryExpenseQuery)->where('payment_status', 'paid')->count();

$showLicenseSection = !empty($showLicenseExpenseSection) && !empty($licenseAccount);
$installmentStats = $installmentStats ?? ['unpaid_amount'=>0,'paid_amount'=>0,'paid_count'=>0,'unpaid_count'=>0];
$licInstallmentData = $licInstallmentData ?? collect();
$licInstallmentStats = $licInstallmentStats ?? ['unpaid_amount'=>0,'paid_amount'=>0,'paid_count'=>0,'unpaid_count'=>0];

// Dynamic category tabs — only accounts that exist for this rider/employee
$categoryAccounts = collect($visaCategoryAccounts ?? (
    isset($siblingAccounts)
        ? collect([$account])->merge($siblingAccounts)->unique('id')->sortBy('id')->values()
        : collect([$account])
));
$useOverviewSwitch = !empty($visaRiderOverview) && !empty($visaOverviewPersonId);

// Active tab: license only when requested AND rider has a license account; else active visa category
$requestedTab = request('tab', 'visa');
$activeTab = ($requestedTab === 'license' && $showLicenseSection) ? 'license' : 'visa';
if (request()->filled('license_account_id') && $showLicenseSection) {
    $activeTab = 'license';
}
$activeCategoryName = $activeRenewalCategory->name ?? ($account->renewalCategory->name ?? 'Visa');
@endphp

@include('partials.expense_panel_styles')
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<style>
  .exp-panel .module-list .rl-tbox {
    max-height: none;
    border-radius: 12px;
    border: 1px solid #E0ECFF !important;
    overflow: auto;
    max-width: 100%;
    background: #fff;
  }
  .rider-prof .exp-panel , .emp-prof .exp-panel {
    padding: 0;
  }
  .rider-prof .exp-tab-nav , .emp-prof .exp-tab-nav {
    border: 0;
    box-shadow: none;
    background: transparent;
    padding: 0 0 12px;
    margin-bottom: 8px;
  }
  .rider-prof .exp-tab-nav > .nav , .emp-prof .exp-tab-nav > .nav {
    border-bottom: 0 !important;
    gap: 8px;
    align-items: center;
  }
  /* Match rider information / profile tabs */
  .rider-prof .exp-tab-nav .nav-link , .emp-prof .exp-tab-nav .nav-link {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    border: 1px solid transparent !important;
    border-radius: 9px !important;
    background: none !important;
    color: #2563EB !important;
    font-weight: 600 !important;
    font-size: 13.5px !important;
    line-height: 1.25 !important;
    padding: 7px 12px !important;
    margin: 0 !important;
    box-shadow: none !important;
    white-space: nowrap !important;
    text-decoration: none !important;
  }
  .rider-prof .exp-tab-nav .nav-link:hover , .emp-prof .exp-tab-nav .nav-link:hover {
    background: #EFF6FF !important;
    color: #2563EB !important;
    border-color: transparent !important;
  }
  .rider-prof .exp-tab-nav .nav-link.active, .emp-prof .exp-tab-nav .nav-link.active,
  .rider-prof .exp-tab-nav .nav-link.active:hover , .emp-prof .exp-tab-nav .nav-link.active:hover {
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    border: 1px solid #C9DAFB !important;
    border-radius: 9px !important;
    color: #2563EB !important;
    font-weight: 700 !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }
  .rider-prof .exp-tab-nav .nav-link.active::after , .emp-prof .exp-tab-nav .nav-link.active::after {
    content: "" !important;
    display: block !important;
    position: absolute;
    left: -1px;
    right: -1px;
    bottom: -1px;
    height: 9px;
    border: 0;
    border-bottom: 4px solid #1E4B8E;
    border-left: 1.5px solid #1E4B8E;
    border-right: 1.5px solid #1E4B8E;
    border-radius: 0 0 10px 10px;
    pointer-events: none;
  }
  .rider-prof .exp-tab-nav .nav-link i, .emp-prof .exp-tab-nav .nav-link i,
  .rider-prof .exp-tab-nav .nav-link i::before , .emp-prof .exp-tab-nav .nav-link i::before {
    color: inherit !important;
    font-size: 16px !important;
  }
  .rider-prof .exp-tab-nav .nav-link .badge , .emp-prof .exp-tab-nav .nav-link .badge {
    background: #EF4444 !important;
    color: #fff !important;
    border-radius: 10px !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    min-width: 18px;
    padding: 2px 6px !important;
    line-height: 1.2 !important;
  }
  .rider-prof .exp-tab-nav .nav-link.active .badge , .emp-prof .exp-tab-nav .nav-link.active .badge {
    background: #F43F5E !important;
  }
  .rider-prof .rider-visa-card > .nb-wave-banner , .emp-prof .rider-visa-card > .nb-wave-banner {
    flex-wrap: wrap;
  }
  .rider-prof .rider-visa-card .nb-wave-banner__title,
  .emp-prof .rider-visa-card .nb-wave-banner__title,
  .rider-prof .exp-card .nb-wave-banner__title,
  .emp-prof .exp-card .nb-wave-banner__title {
    color: #ffffff !important;
  }
  .rider-prof .rider-visa-card .nb-wave-banner__sub,
  .emp-prof .rider-visa-card .nb-wave-banner__sub,
  .rider-prof .exp-card .nb-wave-banner__sub,
  .emp-prof .exp-card .nb-wave-banner__sub {
    color: #ffffff !important;
  }
  .rider-prof .rider-visa-card .nb-wave-banner__stat , .emp-prof .rider-visa-card .nb-wave-banner__stat {
    min-width: 72px;
  }
  .rider-prof .rider-visa-card .rider-visa-bar , .emp-prof .rider-visa-card .rider-visa-bar {
    align-items: center;
  }
  .rider-prof .rider-visa-card .rider-visa-acts , .emp-prof .rider-visa-card .rider-visa-acts {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .rider-prof .rider-visa-card .rider-inv-search-wrap , .emp-prof .rider-visa-card .rider-inv-search-wrap {
    position: relative;
    width: 210px;
  }
  .rider-prof .rider-visa-card .rider-inv-search-wrap .rider-field , .emp-prof .rider-visa-card .rider-inv-search-wrap .rider-field {
    width: 100%;
    padding-right: 34px;
  }
  .rider-prof .rider-visa-card .rider-inv-search-wrap i , .emp-prof .rider-visa-card .rider-inv-search-wrap i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
  }
  .rider-prof .rider-visa-card .module-list .table thead th , .emp-prof .rider-visa-card .module-list .table thead th {
    background: #F7F8FA !important;
    color: #1F2937 !important;
    text-transform: uppercase;
    font-size: 12px !important;
    font-weight: 700 !important;
    letter-spacing: .04em;
    border-bottom: 1px solid #E5E9F0 !important;
    white-space: nowrap;
  }
  .rider-prof .rider-visa-card .module-list .table tbody td , .emp-prof .rider-visa-card .module-list .table tbody td {
    vertical-align: middle;
    padding: 12px 10px !important;
  }
  /* Status flow cells need extra bottom room for the in-cell arrow */
  .rider-prof .rider-visa-card .module-list .table tbody td.visa-status-flow,
  .emp-prof .rider-visa-card .module-list .table tbody td.visa-status-flow {
    padding-top: 10px !important;
    padding-bottom: 26px !important;
  }
  .rider-prof .rider-visa-card .module-list .table tbody td.visa-status-flow.is-last,
  .emp-prof .rider-visa-card .module-list .table tbody td.visa-status-flow.is-last {
    padding-bottom: 10px !important;
  }
  .rider-prof .rider-visa-card .badge-payment-unpaid, .emp-prof .rider-visa-card .badge-payment-unpaid,
  .rider-prof .rider-visa-card .payment-unpaid , .emp-prof .rider-visa-card .payment-unpaid {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    background: #FEE2E2;
    color: #B91C1C;
    font-size: 12px;
    font-weight: 700;
  }
  .rider-prof .rider-visa-card .badge-payment-paid, .emp-prof .rider-visa-card .badge-payment-paid,
  .rider-prof .rider-visa-card .payment-paid , .emp-prof .rider-visa-card .payment-paid {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 999px;
    background: #DCFCE7;
    color: #15803D;
    font-size: 12px;
    font-weight: 700;
  }
  .rider-prof .rider-visa-card .rider-mbody , .emp-prof .rider-visa-card .rider-mbody {
    padding: 0 16px 16px;
  }
  .rider-prof .rider-visa-card .rider-tw , .emp-prof .rider-visa-card .rider-tw {
    border: 1px solid #E0ECFF !important;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    max-width: 100%;
  }
  .rider-prof .rider-visa-card .rider-tw .module-list , .emp-prof .rider-visa-card .rider-tw .module-list {
    margin: 0;
    max-width: 100%;
  }
  .rider-prof .rider-visa-card .rider-tw .rl-tbox , .emp-prof .rider-visa-card .rider-tw .rl-tbox {
    border: 0 !important;
    border-radius: 0 !important;
    overflow: auto !important;
    max-width: 100%;
  }
  /* Actions dropdown must escape sticky overflow clipping */
  .rider-prof .rider-visa-card .rider-tw .rl-tbox:has(.dropdown-menu.show),
  .emp-prof .rider-visa-card .rider-tw .rl-tbox:has(.dropdown-menu.show),
  .exp-panel .module-list .rl-tbox:has(.dropdown-menu.show) {
    overflow: visible !important;
  }

</style>

<div class="content exp-panel">
  @include('flash::message')

  {{-- ── Dynamic category tabs (only accounts that exist for this rider) ── --}}
  <div class="exp-tab-nav" id="expenseTabs" role="tablist">
    <ul class="nav nav-pills mb-0 flex-grow-1 flex-wrap">
      @foreach($categoryAccounts as $catAccount)
      @php
        $isActiveCat = $activeTab === 'visa' && (int) $catAccount->id === (int) $account->id;
        $catLabel = $catAccount->renewalCategory->name ?? ('Account #'.$catAccount->id);
        $catUnpaid = \App\Support\VisaRenewalCategoryService::unpaidCountForAccount($catAccount);
        $catUrl = $useOverviewSwitch
          ? route('VisaExpense.showForRider', array_filter([
              'riderId' => $visaOverviewPersonId,
              'type' => ($visaOverviewType ?? 'rider') === 'employee' ? 'employee' : null,
              'account_id' => $catAccount->id,
              'tab' => 'visa',
            ]))
          : route('VisaExpense.generatentries', ['id' => $catAccount->id, 'tab' => 'visa']);
      @endphp
      <li class="nav-item">
        <a class="nav-link {{ $isActiveCat ? 'active' : '' }}"
          href="{{ $catUrl }}"
          id="tab-visa-cat-{{ $catAccount->id }}">
          <i class="fa fa-passport me-1"></i>
          {{ $catLabel }}
          @if($catUnpaid > 0)
          <span class="badge rounded-pill ms-1">{{ $catUnpaid }}</span>
          @endif
        </a>
      </li>
      @endforeach

      @if($showLicenseSection)
      @foreach(($licenseCategoryAccounts ?? collect($licenseAccount ? [$licenseAccount] : [])) as $licAccount)
      @php
        $isActiveLic = $activeTab === 'license' && (int) $licAccount->id === (int) ($licenseAccount->id ?? 0);
        $licLabel = $licAccount->licenseCategory->name ?? ('License #'.$licAccount->id);
        $licUnpaid = \App\Support\LicenseCategoryService::unpaidCountForAccount($licAccount);
        $licUrl = request()->fullUrlWithQuery([
          'tab' => 'license',
          'license_account_id' => $licAccount->id,
        ]);
      @endphp
      <li class="nav-item">
        <a class="nav-link {{ $isActiveLic ? 'active' : '' }}"
          href="{{ $licUrl }}"
          id="tab-license-cat-{{ $licAccount->id }}">
          <i class="fa fa-id-card me-1"></i>
          {{ $licLabel }}
          @if($licUnpaid > 0)
          <span class="badge rounded-pill ms-1">{{ $licUnpaid }}</span>
          @endif
        </a>
      </li>
      @endforeach
      @endif
    </ul>
  </div>

  {{-- ════════════════════════════════════════════════════════════
       ACTIVE VISA CATEGORY PANE
  ════════════════════════════════════════════════════════════ --}}

  <div id="pane-visa" class="{{ $activeTab === 'visa' ? '' : 'd-none' }}">

    {{-- ── Visa Expenses card (rider module design) ── --}}
    @can('visa_expense_entries_view')
    <div class="card rider-mcard rider-visa-card mb-4" id="rider-visa-expenses-card">
      <div class="nb-wave-banner">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-text"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">{{ $activeCategoryName }}</h2>
            <p class="nb-wave-banner__sub">Visa process expenses for this rider.</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-danger">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $totalUnpaid, 2) }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-success">
            <div class="nb-wave-banner__stat-value">{!! \App\Helpers\Currency::format((float) $totalPaid, 2) !!}</div>
            <div class="nb-wave-banner__stat-label">Paid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-warning">
            <div class="nb-wave-banner__stat-value">{{ (int) $unpaidCount }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Expenses</div>
          </div>
          <div class="nb-wave-banner__stat is-info">
            <div class="nb-wave-banner__stat-value">{{ (int) $paidCount }}</div>
            <div class="nb-wave-banner__stat-label">Paid Expenses</div>
          </div>
        </div>
      </div>

      <div class="rider-mbar rider-visa-bar">
        <div class="rider-inv-search-wrap">
          <input type="search" id="rider-visa-expense-search" class="rider-field" placeholder="Quick Search..." autocomplete="off">
          <i class="ti ti-search"></i>
        </div>
        <div class="rider-acts rider-visa-acts">
          @can('visa_expense_entries_delete')
          <button type="button"
            class="rider-btn is-danger js-visa-expense-delete-selected"
            id="visaExpenseDeleteSelectedBtn"
            style="display:none;"
            onclick="deleteSelectedVisaExpenses(this)">
            <i class="ti ti-trash"></i>Delete Selected
          </button>
          @endcan
          @if(!empty($account->rider_id))
          <a class="rider-btn show-modal-right"
            href="javascript:void(0);"
            data-action="{{ route('riderLabourContracts.form', ['riderId' => $account->rider_id, 'account_id' => $account->id]) }}"
            data-size="xl"
            data-title="Labour Contract"
            data-collapse-sidebar="1"
            style="box-shadow:0 0 0 3px #fde68a;">
            <i class="ti ti-file-text"></i>Labour Contract
          </a>
          @endif
          <button type="button" class="rider-btn" data-rider-print data-print-root="#rider-visa-expenses-card" data-print-title="{{ $activeCategoryName }} Expenses">
            <i class="ti ti-printer"></i>Print
          </button>
          <button type="button" class="rider-btn" data-rider-pdf data-print-root="#rider-visa-expenses-card" data-print-title="{{ $activeCategoryName }} Expenses">
            <i class="fas fa-file-pdf"></i>PDF
          </button>
          @can('visa_expense_entries_create')
          <a class="rider-btn show-modal"
            href="javascript:void(0);"
            data-action="{{ route('VisaExpense.create', ['id' => $account->id]) }}"
            data-size="lg"
            data-title="New expense entry — {{ $activeCategoryName }}">
            <i class="ti ti-plus"></i>Expense
          </a>
          @endcan
        </div>
      </div>

      <div class="rider-mbody pt-0">
        <div class="rider-tw">
          <div id="table-data">
            @include('visa_expenses.table', ['data' => $data])
          </div>
        </div>
      </div>
    </div>
    @endcan

    {{-- ── Visa Installments card ── --}}
    @can('visa_expense_installments_view')
    <div class="card rider-mcard rider-visa-card mb-4" id="rider-visa-installments-card">
      <div class="nb-wave-banner">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-check"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Installments of loans</h2>
            <p class="nb-wave-banner__sub">Installment plans linked to this loan account.</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $installmentStats['paid_amount'] + (float) $installmentStats['unpaid_amount'], 2) }}</div>
            <div class="nb-wave-banner__stat-label">Total Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-success">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $installmentStats['paid_amount'], 2) }}</div>
            <div class="nb-wave-banner__stat-label">Paid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-danger">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $installmentStats['unpaid_amount'], 2) }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-info">
            <div class="nb-wave-banner__stat-value">{{ (int) $installmentStats['paid_count'] }}</div>
            <div class="nb-wave-banner__stat-label">Paid Installments</div>
          </div>
          <div class="nb-wave-banner__stat is-warning">
            <div class="nb-wave-banner__stat-value">{{ (int) $installmentStats['unpaid_count'] }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Installments</div>
          </div>
        </div>
      </div>

      <div class="rider-mbar rider-visa-bar">
        <div></div>
        <div class="rider-acts rider-visa-acts">
          @if($canDeleteInstallment ?? \App\Support\VisaExpenseAccess::canManageInstallments('delete'))
          <button type="button"
            class="rider-btn is-danger js-installment-delete-selected"
            id="visa-installment-plan-delete-selected"
            style="display:none;"
            onclick="deleteSelectedInstallments(this)">
            <i class="ti ti-trash"></i>Delete Selected
          </button>
          @endif
          <button type="button" class="rider-btn" data-rider-print data-print-root="#rider-visa-installments-card" data-print-title="Visa Installments">
            <i class="ti ti-printer"></i>Print
          </button>
          <button type="button" class="rider-btn" data-rider-pdf data-print-root="#rider-visa-installments-card" data-print-title="Visa Installments">
            <i class="fas fa-file-pdf"></i>PDF
          </button>
          @if(isset($installmentData) && $installmentData->count() > 0)
          <a href="javascript:void(0);"
            class="rider-btn show-modal-right"
            data-action="{{ route('Installments.generateInstallmentInvoice', ['riderId' => $account->id]) }}"
            data-size="xl"
            data-title="Installment plan invoice — {{ $account->name ?? 'Person' }}">
            <i class="ti ti-file-invoice"></i>Invoice
          </a>
          @endif
          @can('visa_expense_installments_create')
          <a class="rider-btn show-modal"
            href="javascript:void(0);"
            data-action="{{ route('Installments.createInstallmentPlanForm', $account->id) }}"
            data-size="lg"
            data-title="Create Installment Entry — {{ $activeCategoryName }}">
            <i class="ti ti-plus"></i>Installments
          </a>
          @endcan
        </div>
      </div>

      <div class="rider-mbody pt-0">
        <div class="rider-tw">
          @include('visa_expenses.installmentPlanTable', [
          'data' => $installmentData ?? collect(),
          'account' => $account,
          'linkedReceiptsById' => $linkedReceiptsById ?? collect(),
          'installmentPayRoute' => 'Installments.payInstallment',
          'installmentUpdateFieldRoute' => 'Installments.updateInstallmentField',
          'installmentDeleteRoute' => 'Installments.deleteInstallment',
          'installmentBulkDeleteRoute' => 'Installments.bulkDeleteInstallments',
          'installmentPaymentReceivingRoute' => 'Installments.paymentReceivingModal',
          'installmentEditPaymentReceivingRoute' => 'Installments.editPaymentReceiving',
          'installmentPlanModel' => \App\Models\visa_installment_plan::class,
          'canEditInstallment' => \App\Support\VisaExpenseAccess::canManageInstallments('edit'),
          'canDeleteInstallment' => \App\Support\VisaExpenseAccess::canManageInstallments('delete'),
          ])
        </div>
      </div>
    </div>
    @endcan

  </div>{{-- /pane-visa --}}

  {{-- ════════════════════════════════════════════════════════════
       LICENSE TAB
  ════════════════════════════════════════════════════════════ --}}
  @if($showLicenseSection)
  <div id="pane-license" class="{{ $activeTab==='license' ? '' : 'd-none' }}">

    @if($licenseAccount ?? null)
    {{-- ── License Expenses card ── --}}
    <div class="card exp-card mb-4">
      <div class="nb-wave-banner">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-invoice"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">{{ $activeLicenseCategory->name ?? 'License Expense' }}</h2>
            <p class="nb-wave-banner__sub">License process expenses for this rider.</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-danger">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) ($licenseExpenseTotals['unpaid_amount'] ?? 0), 2) }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-success">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) ($licenseExpenseTotals['paid_amount'] ?? 0), 2) }}</div>
            <div class="nb-wave-banner__stat-label">Paid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-warning">
            <div class="nb-wave-banner__stat-value">{{ (int) ($licenseExpenseTotals['unpaid_count'] ?? 0) }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Expenses</div>
          </div>
          <div class="nb-wave-banner__stat is-info">
            <div class="nb-wave-banner__stat-value">{{ (int) ($licenseExpenseTotals['paid_count'] ?? 0) }}</div>
            <div class="nb-wave-banner__stat-label">Paid Expenses</div>
          </div>
        </div>
      </div>
      @can('license_expense_create')
      <div class="px-3 pt-3 d-flex justify-content-end">
        <a class="btn btn-sm btn-primary action-btn show-modal"
          href="javascript:void(0);"
          data-action="{{ route('LicenseExpense.create', $licenseAccount->id) }}"
          data-size="lg"
          data-title="New expense entry — {{ $activeLicenseCategory->name ?? 'License' }}">
          <i class="fa fa-plus me-1"></i> Expense
        </a>
      </div>
      @endcan

      <div class="card-body table-responsive px-2 py-0" id="license-table-data">
        @include('license_expenses.table', ['data' => $licenseExpenseData ?? collect()])
      </div>
    </div>

    {{-- ── License Installments card ── --}}
    <div class="card exp-card mb-4">
      <div class="nb-wave-banner">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-calendar-check"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">License Installments</h2>
            <p class="nb-wave-banner__sub">Installment plans linked to this license account.</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-danger">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $licInstallmentStats['unpaid_amount'], 2) }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-success">
            <div class="nb-wave-banner__stat-value">{{ \App\Helpers\Number::format((float) $licInstallmentStats['paid_amount'], 2) }}</div>
            <div class="nb-wave-banner__stat-label">Paid Amount</div>
          </div>
          <div class="nb-wave-banner__stat is-warning">
            <div class="nb-wave-banner__stat-value">{{ (int) $licInstallmentStats['unpaid_count'] }}</div>
            <div class="nb-wave-banner__stat-label">Unpaid Installments</div>
          </div>
          <div class="nb-wave-banner__stat is-info">
            <div class="nb-wave-banner__stat-value">{{ (int) $licInstallmentStats['paid_count'] }}</div>
            <div class="nb-wave-banner__stat-label">Paid Installments</div>
          </div>
        </div>
      </div>
      <div class="px-3 pt-3 d-flex justify-content-end gap-2 flex-wrap">
        @if(user_can('license_expense_create') || user_can('licenseexpense_create'))
        <a class="btn btn-sm btn-primary action-btn show-modal"
          href="javascript:void(0);"
          data-action="{{ route('LicenseExpense.createInstallmentPlanForm', $licenseAccount->id) }}"
          data-size="lg"
          data-title="Create License Installment Plan">
          <i class="fa fa-plus me-1"></i> Installments
        </a>
        @endif
        @if($licInstallmentData->count() > 0)
        <a class="btn btn-sm btn-outline-primary action-btn show-modal-right"
          href="javascript:void(0);"
          data-action="{{ route('LicenseExpense.generateInstallmentInvoice', ['riderId' => $licenseAccount->id]) }}"
          data-size="xl"
          data-title="License Installment Invoice — {{ $licenseAccount->name }}">
          <i class="fa fa-file-invoice me-1"></i> Invoice
        </a>
        @endif
      </div>

      <div class="card-body table-responsive px-2 py-0">
        @include('visa_expenses.installmentPlanTable', [
        'data' => $licInstallmentData,
        'account' => $licenseAccount,
        'linkedReceiptsById' => $licLinkedReceiptsById ?? collect(),
        'installmentPayRoute' => 'LicenseExpense.payInstallment',
        'installmentUpdateFieldRoute' => 'LicenseExpense.updateInstallmentField',
        'installmentDeleteRoute' => 'LicenseExpense.deleteInstallment',
        'installmentBulkDeleteRoute' => 'LicenseExpense.bulkDeleteInstallments',
        'installmentPaymentReceivingRoute' => 'LicenseExpense.paymentReceivingModal',
        'installmentEditPaymentReceivingRoute' => 'LicenseExpense.editPaymentReceiving',
        'installmentPlanModel' => \App\Models\license_installment_plan::class,
        'canEditInstallment' => user_can('license_expense_edit') || user_can('licenseexpense_edit'),
        'canDeleteInstallment' => user_can('license_expense_delete') || user_can('licenseexpense_delete'),
        ])
      </div>
    </div>

    @else
    {{-- No license account found but module is enabled --}}
    <div class="card exp-card">
      <div class="card-body text-center py-5 text-muted">
        <i class="fa fa-id-card fa-2x mb-2 d-block opacity-50"></i>
        No license expense account found for this rider.
        @can('license_expense_create')
        <a href="{{ route('LicenseExpense.index') }}" class="btn btn-sm btn-outline-primary ms-2">
          Create License Account
        </a>
        @endcan
      </div>
    </div>
    @endif

  </div>{{-- /pane-license --}}
  @endif

</div>{{-- /content --}}

<script>
  if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
    window.NbWaveBanner.refresh(document);
  }
</script>