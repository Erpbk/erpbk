@extends('layouts.app')
@section('title', $reportPageTitle ?? 'Rider Report')
@if(!empty($includePeople))
@php $hideModuleTopBarSlider = true; @endphp
@endif

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-report-demo.css') }}?v={{ @filemtime(public_path('css/rider-report-demo.css')) ?: time() }}">
@endpush

@section('content')
<style>
    .loading-overlay {
        position: fixed;
        inset: 0;
        background: rgba(255, 255, 255, 0.9);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
    }
    .loading-overlay.show { display: flex; }
    .rr-demo .badge {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 10px;
        border-radius: 999px;
    }
    .rr-demo .bg-label-success { background-color: #dcfce7; color: #15803d; }
    .rr-demo .bg-label-danger { background-color: #fee2e2; color: #dc2626; }
    .rr-demo .bg-label-warning { background-color: #fef3c7; color: #b45309; }
    .rr-demo .bg-label-secondary { background-color: #eceff3; color: #6b7280; }
    .rr-demo .bg-label-info { background-color: #e0f2fe; color: #0369a1; }
    .rr-demo .bg-label-primary { background-color: #ede9fe; color: #6d28d9; }
    .rr-demo .nb-wave-stack > #totalsBar {
        margin: 0;
        border-radius: 16px 16px 0 0;
        border-bottom: 0;
    }
    .rr-demo #totalsBar .nb-wave-banner__stat { cursor: default; }
    .rr-demo #totalsBar .nb-wave-banner__stat-value.pos { color: #bbf7d0 !important; }
    .rr-demo #totalsBar .nb-wave-banner__stat-value.neg { color: #fecaca !important; }
</style>

<div class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

@php
$wpsSalary = (float) ($wpsSalary ?? config('rider_report.wps_salary', 2200));
$wpsMohreValue = (string) ($wpsMohreValue ?? config('rider_report.wps_mohre_value', 'WPS (Mohre)'));
$printCompanyName = trim((string) (
    optional($currentCompany ?? null)->name
    ?? \App\Helpers\Common::getSetting('company_name')
    ?? config('app.name')
    ?? 'Company'
));
$defaultBillingMonth = request('billing_month', request('from_month', date('Y-m')));
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $defaultBillingMonth)) {
    $defaultBillingMonth = substr($defaultBillingMonth, 0, 7);
}

$tableColumnsReport = [
    ['data' => 'id', 'title' => 'ID'],
    ['data' => 'name', 'title' => 'Name'],
    ['data' => 'status', 'title' => 'Status'],
    ['data' => 'emirates', 'title' => 'Emirates', 'hide' => true],
    ['data' => 'designation', 'title' => 'Designation', 'hide' => true],
    ['data' => 'person_code', 'title' => 'Person Code', 'hide' => true],
    ['data' => 'wps', 'title' => 'WPS'],
    ['data' => 'project', 'title' => 'Project'],
    ['data' => 'billing_month', 'title' => 'Billing Month'],
    ['data' => 'total_amount', 'title' => 'Invoice'],
    ['data' => 'vendor_charges', 'title' => 'Vendor Charges'],
    ['data' => 'cod', 'title' => 'COD'],
    ['data' => 'rta_fine', 'title' => 'RTA Fine'],
    ['data' => 'salik_fee', 'title' => 'Salik'],
    ['data' => 'fuel', 'title' => 'Fuel'],
    ['data' => 'ma', 'title' => 'MA', 'hide' => true],
    ['data' => 'visa_installment', 'title' => 'Visa Inst.'],
    ['data' => 'jv', 'title' => 'JV'],
    ['data' => 'advance', 'title' => 'Advance'],
    ['data' => 'penalty', 'title' => 'Penalty'],
    ['data' => 'incentive', 'title' => 'Incentive'],
    ['data' => 'previous_balance', 'title' => 'Previous'],
    ['data' => 'payable', 'title' => 'Payable'],
    ['data' => 'paid_amount', 'title' => 'Paid'],
    ['data' => 'balance', 'title' => 'Balance'],
];
$includePeople = (bool) ($includePeople ?? false);
if ($includePeople) {
    array_splice($tableColumnsReport, 1, 0, [['data' => 'type', 'title' => 'Type']]);
}
$tableColumnsWps = [
    ['data' => 'person_code', 'title' => 'Person Code'],
    ['data' => 'id', 'title' => 'ID'],
    ['data' => 'name', 'title' => 'Name'],
    ['data' => 'status', 'title' => 'Status'],
    ['data' => 'wps', 'title' => 'WPS'],
    ['data' => 'project', 'title' => 'Project'],
    ['data' => 'billing_month', 'title' => 'Billing Month'],
    ['data' => 'wps_payable', 'title' => 'Payable'],
    ['data' => 'wps_salary', 'title' => 'WPS Salary'],
    ['data' => 'amount', 'title' => 'Amount'],
];
if ($includePeople) {
    array_splice($tableColumnsWps, 2, 0, [['data' => 'type', 'title' => 'Type']]);
}
$tableColumns = $tableColumnsReport;
@endphp

<div class="rr-demo" data-mode="payable" id="riderReportRoot">
    @if(!empty($includePeople))
    <div class="ve-report-switch" role="tablist" aria-label="Visa expense views">
        <a href="{{ route('VisaExpense.index') }}">Accounts</a>
        <a href="{{ route('VisaExpense.reports') }}" class="active">Reports</a>
    </div>
    @endif
    <div class="rr-tabs-row">
        <div class="rr-tabs" role="tablist" aria-label="Rider report views">
            <button type="button" class="rr-tab active" data-mode="report" role="tab" aria-selected="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/></svg>
                Report
            </button>
            <button type="button" class="rr-tab" data-mode="wps" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h4M6 14h8"/></svg>
                WPS
            </button>
        </div>
        <div class="rr-search-filter">
            <input class="rl-search" type="search" id="quickSearch" name="quick_search" placeholder="Quick Search..." value="{{ request('quick_search') }}" aria-label="Quick search">
            <button type="button" class="rl-btn openFilterSidebar" id="openFilterSidebar" title="More Filters">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                Filter
            </button>
        </div>
    </div>
    <div class="rr-salary-tabs" id="reportSalaryTabs" role="tablist" aria-label="Report salary views">
        <button type="button" class="rr-salary-tab active" data-mode="payable" role="tab" aria-selected="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Payable Salary
        </button>
        <button type="button" class="rr-salary-tab" data-mode="non_payable" role="tab" aria-selected="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 8l8 8M16 8l-8 8"/></svg>
            Non Payable Salary
        </button>
    </div>

    <div class="nb-wave-stack">
        <div class="nb-wave-banner" id="totalsBar" aria-label="Rider report stats">
            <div class="nb-wave-banner__brand">
                <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-chart-bar"></i></div>
                <div>
                    <h2 class="nb-wave-banner__title" id="bannerTitle">{{ !empty($includePeople) ? 'People Report' : 'Rider Report' }}</h2>
                    <p class="nb-wave-banner__sub" id="sum_project_label">All Projects</p>
                </div>
            </div>
            <div class="nb-wave-banner__stats rr-stats-report" id="statsReport">
                <div class="nb-wave-banner__stat is-info" title="{{ !empty($includePeople) ? 'People in report' : 'Riders in report' }}">
                    <div class="nb-wave-banner__stat-value" id="sum_riders_count">0</div>
                    <div class="nb-wave-banner__stat-label">{{ !empty($includePeople) ? 'People' : 'Riders' }}</div>
                </div>
                <div class="nb-wave-banner__stat" title="Total amount">
                    <div class="nb-wave-banner__stat-value" id="sum_total_amount">0.00</div>
                    <div class="nb-wave-banner__stat-label">Total Amount</div>
                </div>
                <div class="nb-wave-banner__stat is-danger" title="Total deductions">
                    <div class="nb-wave-banner__stat-value" id="sum_total_deductions">0.00</div>
                    <div class="nb-wave-banner__stat-label">Deductions</div>
                </div>
                <div class="nb-wave-banner__stat is-warning" title="Payable">
                    <div class="nb-wave-banner__stat-value" id="sum_total_payable">0.00</div>
                    <div class="nb-wave-banner__stat-label">Payable</div>
                </div>
                <div class="nb-wave-banner__stat is-success" title="Paid amount">
                    <div class="nb-wave-banner__stat-value" id="sum_total_paid">0.00</div>
                    <div class="nb-wave-banner__stat-label">Paid</div>
                </div>
                <div class="nb-wave-banner__stat is-danger" title="Balance">
                    <div class="nb-wave-banner__stat-value" id="sum_total_balance">0.00</div>
                    <div class="nb-wave-banner__stat-label">Balance</div>
                </div>
            </div>
            <div class="nb-wave-banner__stats rr-stats-wps" id="statsWps">
                <div class="nb-wave-banner__stat is-info" title="{{ $includePeople ? 'WPS riders and employees' : 'WPS riders' }}">
                    <div class="nb-wave-banner__stat-value" id="wps_riders_count">0</div>
                    <div class="nb-wave-banner__stat-label">{{ $includePeople ? 'People' : 'Riders' }}</div>
                </div>
                <div class="nb-wave-banner__stat is-warning" title="This-month payable">
                    <div class="nb-wave-banner__stat-value" id="wps_total_payable">0.00</div>
                    <div class="nb-wave-banner__stat-label">Payable</div>
                </div>
                <div class="nb-wave-banner__stat is-danger" title="ATM Amount shortfall">
                    <div class="nb-wave-banner__stat-value" id="wps_total_amount">0.00</div>
                    <div class="nb-wave-banner__stat-label">Amount</div>
                </div>
                <div class="nb-wave-banner__stat is-danger" title="Balance">
                    <div class="nb-wave-banner__stat-value" id="wps_total_balance">0.00</div>
                    <div class="nb-wave-banner__stat-label">Balance</div>
                </div>
            </div>
        </div>

        <div class="rr-under-bar">
            <div class="module-list rr-act-host">
            <div class="rl-dd">
                <button type="button" class="rl-btn" id="reportActionsBtn" aria-haspopup="true" aria-expanded="false">
                    Actions
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div class="rl-menu" id="reportActionsDropdown" hidden role="menu">
                    <div class="rl-menu-hd">
                        <span class="rl-menu-hd-bar" aria-hidden="true"></span>
                        <b>Report Actions</b>
                    </div>
                    <div class="rl-menu-body">
                        <a role="menuitem" class="mi exportToExcel" href="javascript:void(0);">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                                <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3" />
                            </svg>
                            <span><b>Export to Excel</b><small>Download report as Excel file</small></span>
                        </a>
                        <button type="button" role="menuitem" class="mi openColumnControlSidebar">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span><b>Column Control</b><small>Show/hide table columns</small></span>
                        </button>
                    </div>
                    <div class="rl-menu-ft" id="actFt">Rider Report · 2 actions</div>
                </div>
            </div>
            </div>

            <div class="rr-status-dd" id="statusDd">
                <button type="button" class="rr-status-btn" id="stBtn" aria-haspopup="true" aria-expanded="false">
                    <span class="dot" aria-hidden="true"></span>
                    <span id="stLbl">All Status</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="rr-status-menu" id="stMenu" role="menu"></div>
            </div>

            <div class="rr-under-right">
                <button type="button" class="rl-btn icon" id="copyBtn" title="Copy table" aria-label="Copy table">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="8" y="8" width="12" height="12" rx="2" />
                        <path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" />
                    </svg>
                </button>
                <button type="button" class="rr-ab" id="btnPrint" title="Print" aria-label="Print">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                </button>
                <button type="button" class="rr-ab" id="btnPdf" title="PDF" aria-label="PDF">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M10 13h4M10 17h4"/></svg>
                </button>
                <input type="month" class="rr-month" id="billing_month_bar" value="{{ $defaultBillingMonth }}" title="Billing month" aria-label="Billing month">
            </div>
        </div>

        <div class="rr-wrap" id="table-data">
            <table id="dataTableBuilder" class="table">
                <thead>
                    <tr id="reportTheadRow">
                        <th title="ID">ID</th>
                        <th title="Name">Name</th>
                        <th title="Status">Status</th>
                        <th title="Emirates">Emirates</th>
                        <th title="Designation">Designation</th>
                        <th title="Person Code">Person Code</th>
                        <th title="WPS">WPS</th>
                        <th title="Project">Project</th>
                        <th title="Billing Month">Billing Month</th>
                        <th title="Invoice">Invoice</th>
                        <th title="Vendor Charges">Vendor Charges</th>
                        <th title="COD">COD</th>
                        <th title="RTA Fine">RTA Fine</th>
                        <th title="Salik FEE">Salik</th>
                        <th title="Fuel">Fuel</th>
                        <th title="Maintenance">MA</th>
                        <th title="Visa Installment">Visa Inst.</th>
                        <th title="Journal Voucher">JV</th>
                        <th title="Advance">Advance</th>
                        <th title="Penalty">Penalty</th>
                        <th title="Incentive">Incentive</th>
                        <th title="Previous Balance">Previous</th>
                        <th title="Payable">Payable</th>
                        <th title="Paid Amount">Paid</th>
                        <th title="Balance">Balance</th>
                    </tr>
                </thead>
                <tbody id="get_data"></tbody>
            </table>
        </div>
    </div>{{-- /.nb-wave-stack --}}

    @include('components.column-control-panel', [
        'tableColumns' => $tableColumns,
        'exportRoute' => route('rider.exportCustomizableRiders'),
        'tableIdentifier' => !empty($includePeople) ? 'visa_people_report_table' : 'rider_report_table'
    ])

    <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>
    <div id="paginationLinks"></div>

    <div class="rr-pv-ov" id="pvOv" aria-hidden="true">
        <div class="rr-pv-bar">
            <b id="pvTitle">Print Preview</b>
            <div>
                <button type="button" class="rr-pv-c" id="pvClose">Close</button>
                <button type="button" class="rr-pv-p" id="pvPrint">Print</button>
            </div>
        </div>
        <iframe id="pvFrame" title="Print preview"></iframe>
    </div>
</div>

<!-- Filter Sidebar -->
<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar" style="z-index: 1111;">
    <div class="filter-header">
        <div class="rider-htt"><b>Filter</b><span>Narrow the report</span></div>
        <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
    </div>
    <div class="filter-body" id="searchTopbody">
        <form id="filterForm" class="rider-form-layout" data-rfp-skip-lock="1">
            <input type="hidden" name="report_mode" id="report_mode" value="payable">
            <input type="hidden" name="bike_assignment_status" id="bike_assignment_status" value="{{ request('bike_assignment_status') }}">
            <input type="hidden" name="billing_month" id="billing_month" value="{{ $defaultBillingMonth }}">

            <div class="rider-info-group">
                <div class="card riders-filter-card">
                    <div class="card-header">
                        <div class="rider-htt"><b>Identity</b></div>
                    </div>
                    <div class="card-body">
                        <div class="rider-info-fields">
                            <div class="rider-info-field">
                                <label for="rider_id">Rider</label>
                                {!! Form::select('rider_id', \App\Models\Riders::dropdown(), request('rider_id'), ['class' => 'form-control form-select select2', 'id' => 'rider_id']) !!}
                            </div>
                            <div class="rider-info-field">
                                <label for="designation">Designation</label>
                                <select class="form-control form-select select2" id="designation" name="designation">
                                    @php
                                    $emiratedesignation = company_table('riders')->whereNotNull('designation')->where('designation', '!=', '')->select('designation')->distinct()->pluck('designation');
                                    if (!empty($includePeople)) {
                                        $emiratedesignation = $emiratedesignation
                                            ->merge(company_table('employees')->whereNotNull('designation')->where('designation', '!=', '')->select('designation')->distinct()->pluck('designation'))
                                            ->unique()
                                            ->sort()
                                            ->values();
                                    }
                                    @endphp
                                    <option value="" selected>Select</option>
                                    @foreach($emiratedesignation as $des)
                                    <option value="{{ $des }}" {{ request('designation') == $des ? 'selected' : '' }}>{{ $des }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rider-info-group">
                <div class="card riders-filter-card">
                    <div class="card-header">
                        <div class="rider-htt"><b>Assignment</b></div>
                    </div>
                    <div class="card-body">
                        <div class="rider-info-fields">
                            <div class="rider-info-field">
                                <label for="customer_id">Project</label>
                                {!! Form::select('customer_id', \App\Models\Customers::dropdown(), request('customer_id'), ['class' => 'form-control form-select select2', 'id' => 'customer_id']) !!}
                            </div>
                            <div class="rider-info-field">
                                <label for="wps_status">WPS Status</label>
                                <select class="form-control form-select select2" id="wps_status" name="wps_status">
                                    <option value="" selected>Select</option>
                                    <option value="WPS (Mohre)" {{ request('wps_status') == 'WPS (Mohre)' ? 'selected' : '' }}>WPS (Mohre)</option>
                                    <option value="Wps" {{ request('wps_status') == 'Wps' ? 'selected' : '' }}>Wps</option>
                                    <option value="WPS" {{ request('wps_status') == 'WPS' ? 'selected' : '' }}>WPS</option>
                                    <option value="NON/WPS" {{ request('wps_status') == 'NON/WPS' ? 'selected' : '' }}>NON/WPS</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="riders-filter-ft">
                <a href="{{ !empty($includePeople) ? route('VisaExpense.reports') : route('reports.rider_report') }}" class="rider-btn" id="clearFilterBtn">Reset</a>
                <button type="button" class="rider-btn" id="applyFiltersBtn">
                    <i class="ti ti-search"></i>Search
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('page-scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script src="{{ URL::asset('export_excel/jquery.table2excel.js') }}?v={{ @filemtime(public_path('export_excel/jquery.table2excel.js')) ?: '1' }}"></script>
<script>
(function() {
    const REPORT_COLS = @json($tableColumnsReport);
    const COLS = {
        report: REPORT_COLS,
        payable: REPORT_COLS,
        non_payable: REPORT_COLS,
        wps: @json($tableColumnsWps)
    };
    const WPS_SALARY = {{ json_encode($wpsSalary) }};
    const PRINT_COMPANY = @json($printCompanyName);
    const REPORT_DATA_URL = @json($reportDataUrl ?? route('reports.rider_report_data'));
    const INCLUDE_PEOPLE = {{ !empty($includePeople) ? 'true' : 'false' }};
    const REPORT_TAB_TITLE = @json($includePeople ? 'People Report' : 'Rider Report');
    const PAYABLE_TAB_TITLE = 'Payable Salary';
    const NON_PAYABLE_TAB_TITLE = 'Non Payable Salary';
    const WPS_TAB_TITLE = @json($includePeople ? 'WPS People List' : 'WPS Employee List');
    const CSRF = $('meta[name="csrf-token"]').attr('content');

    let mode = 'payable';
    let lastSalaryMode = 'payable';
    let selectedStatuses = new Set();
    let statusCounts = [];
    let lastBillingLabel = '';

    function root() { return document.getElementById('riderReportRoot'); }

    function normalizeMode(next) {
        if (next === 'wps' || next === 'payable' || next === 'non_payable') return next;
        return 'payable';
    }

    function isWpsMode() { return mode === 'wps'; }

    function currentTabTitle() {
        if (mode === 'wps') return WPS_TAB_TITLE;
        if (mode === 'payable') return PAYABLE_TAB_TITLE;
        if (mode === 'non_payable') return NON_PAYABLE_TAB_TITLE;
        return REPORT_TAB_TITLE;
    }

    function currentTableSuffix() {
        if (mode === 'wps') return 'wps_table';
        if (mode === 'payable') return 'payable_table';
        if (mode === 'non_payable') return 'non_payable_table';
        return 'table';
    }

    function setMode(next, opts) {
        opts = opts || {};
        mode = normalizeMode(next);
        if (mode === 'payable' || mode === 'non_payable') lastSalaryMode = mode;
        root().dataset.mode = mode;
        $('#report_mode').val(mode);
        document.querySelectorAll('.rr-tab').forEach(function(t) {
            const on = t.dataset.mode === 'wps' ? mode === 'wps' : mode !== 'wps';
            t.classList.toggle('active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.querySelectorAll('.rr-salary-tab').forEach(function(t) {
            const on = t.dataset.mode === mode;
            t.classList.toggle('active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        $('#bannerTitle').text(currentTabTitle());
        $('#sum_project_label').text(isWpsMode() ? WPS_TAB_TITLE : (
            ($('#customer_id').val() ? ($('#customer_id option:selected').text() || '').trim() : 'All Projects')
        ));
        $('#actFt').text(currentTabTitle() + ' · 2 actions');
        rebuildThead();
        rebuildColumnList();
        if (window.ColumnController) {
            window.ColumnController.tableIdentifier = (INCLUDE_PEOPLE ? 'visa_people_report_' : 'rider_report_') + currentTableSuffix();
            if (typeof window.ColumnController.loadSettings === 'function') {
                window.ColumnController.loadSettings();
            }
        }
        if (!opts.skipFetch) {
            get_data();
        }
    }

    function applyWpsCellTitles() {
        if (!isWpsMode()) return;
        document.querySelectorAll('#dataTableBuilder tbody td').forEach(function(td) {
            if (td.hasAttribute('colspan') || td.getAttribute('title')) return;
            const text = (td.textContent || '').replace(/\s+/g, ' ').trim();
            if (text) td.setAttribute('title', text);
        });
    }

    function rebuildThead() {
        const cols = COLS[mode] || COLS.report;
        const tr = document.querySelector('#dataTableBuilder thead tr');
        if (!tr) return;
        tr.innerHTML = cols.map(function(c) {
            return '<th title="' + c.title + '" data-column-key="' + c.data + '">' + c.title + '</th>';
        }).join('');
        if (window.RiderReportColumns) {
            window.RiderReportColumns.setKeys(cols.map(function(c) { return c.data; }));
        }
    }

    function rebuildColumnList() {
        const list = document.getElementById('columnList');
        if (!list) return;
        const cols = COLS[mode] || COLS.report;
        list.innerHTML = cols.map(function(c, index) {
            const checked = c.hide ? '' : ' checked';
            return '<div class="column-item mb-2" data-column-key="' + c.data + '" data-column-index="' + index + '">' +
                '<div class="d-flex align-items-center justify-content-between p-2 border rounded">' +
                '<div class="form-check mb-0">' +
                '<input class="form-check-input column-visibility-checkbox" type="checkbox"' + checked + ' data-column-key="' + c.data + '" id="col_vis_' + mode + '_' + index + '">' +
                '<label class="form-check-label" for="col_vis_' + mode + '_' + index + '">' + c.title +
                ' <small class="text-muted">(' + c.data + ')</small></label>' +
                '</div><i class="fa fa-grip-vertical text-muted" style="cursor:grab"></i></div></div>';
        }).join('');
        if (window.ColumnController && typeof window.ColumnController.updateColumnStats === 'function') {
            window.ColumnController.updateColumnStats();
        }
        if (window.Sortable && list) {
            if (list._sortable) { try { list._sortable.destroy(); } catch (e) {} }
            list._sortable = Sortable.create(list, {
                handle: '.fa-grip-vertical',
                animation: 150,
                onEnd: function() {
                    if (window.RiderReportColumns) window.RiderReportColumns.apply();
                    if (window.ColumnController && typeof window.ColumnController.saveSettings === 'function') {
                        window.ColumnController.saveSettings();
                    }
                }
            });
        }
    }

    function renderStatusMenu() {
        const menu = document.getElementById('stMenu');
        if (!menu) return;
        const total = statusCounts.reduce(function(s, r) { return s + r.count; }, 0);
        const allOn = selectedStatuses.size === 0;
        let html = '<div class="rr-status-hd">Status</div>';
        html += '<button type="button" class="rr-status-item' + (allOn ? ' is-on' : '') + '" data-status="__all__">' +
            '<input type="checkbox" ' + (allOn ? 'checked' : '') + ' tabindex="-1">' +
            '<span>All Status</span><span class="cnt">' + total + '</span></button>';
        statusCounts.forEach(function(row) {
            const on = selectedStatuses.has(row.label);
            html += '<button type="button" class="rr-status-item' + (on ? ' is-on' : '') + '" data-status="' + $('<div>').text(row.label).html() + '">' +
                '<input type="checkbox" ' + (on ? 'checked' : '') + ' tabindex="-1">' +
                '<span>' + $('<div>').text(row.label).html() + '</span><span class="cnt">' + row.count + '</span></button>';
        });
        menu.innerHTML = html;
        const arr = Array.from(selectedStatuses);
        $('#stLbl').text(!arr.length ? 'All Status' : (arr.length === 1 ? arr[0] : arr[0] + ' +' + (arr.length - 1)));
        $('#bike_assignment_status').val(arr.join(','));
    }

    function formatMoney(value) {
        return parseFloat(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function toneValue($el, value) {
        $el.toggleClass('pos', value > 0).toggleClass('neg', value < 0);
    }

    function updateTotalsBar(data) {
        if (typeof data.total_amount === 'undefined') return;
        const payable = parseFloat(data.total_payable || 0);
        const balance = parseFloat(data.total_balance || 0);
        const amount = parseFloat(data.total_amount || 0);
        const riders = parseInt(data.riders_count || 0, 10);

        $('#sum_riders_count').text(riders.toLocaleString());
        $('#sum_total_amount').text(formatMoney(data.total_amount));
        $('#sum_total_deductions').text(formatMoney(data.total_deductions));
        $('#sum_total_payable').text(formatMoney(payable));
        toneValue($('#sum_total_payable'), payable);
        $('#sum_total_paid').text(formatMoney(data.total_paid));
        $('#sum_total_balance').text(formatMoney(balance));
        toneValue($('#sum_total_balance'), balance);

        $('#wps_riders_count').text(riders.toLocaleString());
        $('#wps_total_payable').text(formatMoney(payable));
        toneValue($('#wps_total_payable'), payable);
        $('#wps_total_amount').text(formatMoney(amount));
        toneValue($('#wps_total_amount'), amount);
        $('#wps_total_balance').text(formatMoney(balance));
        toneValue($('#wps_total_balance'), balance);

        if (!isWpsMode()) {
            const projectName = ($('#customer_id option:selected').text() || '').trim();
            const projectVal = $('#customer_id').val();
            $('#sum_project_label').text(projectVal ? projectName : 'All Projects');
        } else {
            $('#sum_project_label').text(WPS_TAB_TITLE);
        }
        if (data.billing_month_label) lastBillingLabel = data.billing_month_label;
        if (window.NbWaveBanner && typeof window.NbWaveBanner.sanitizeStats === 'function') {
            window.NbWaveBanner.sanitizeStats(document.getElementById('totalsBar') || document);
        }
    }

    function requestPayload() {
        const urlParams = new URLSearchParams(window.location.search);
        const perPage = urlParams.get('per_page') || '25';
        return $('#filterForm').serialize()
            + '&quick_search=' + encodeURIComponent($('#quickSearch').val() || '')
            + '&per_page=' + encodeURIComponent(perPage)
            + '&report_mode=' + encodeURIComponent(mode);
    }

    function get_data() {
        updateURLWithFilters();
        $('#loading-overlay').addClass('show');
        $.ajax({
            url: REPORT_DATA_URL,
            headers: { 'X-CSRF-TOKEN': CSRF },
            type: 'POST',
            timeout: 120000,
            data: requestPayload(),
            success: function(data) {
                try {
                    if (typeof data === 'string') {
                        try { data = JSON.parse(data); }
                        catch (e) {
                            $('#get_data').html(data);
                            $('#loading-overlay').removeClass('show');
                            return;
                        }
                    }
                    $('#get_data').html(data.data || '');
                    updateTotalsBar(data);
                    statusCounts = Array.isArray(data.status_counts) ? data.status_counts : [];
                    renderStatusMenu();
                    if (data.paginationLinks) $('#paginationLinks').html(data.paginationLinks);
                } finally {
                    $('#loading-overlay').removeClass('show');
                    if (window.RiderReportColumns) window.RiderReportColumns.apply();
                    applyWpsCellTitles();
                    if (window.ColumnController && typeof window.ColumnController.reapplySettings === 'function') {
                        setTimeout(function() { window.ColumnController.reapplySettings(); }, 60);
                    }
                }
            },
            error: function(xhr, textStatus) {
                $('#loading-overlay').removeClass('show');
                let errorMessage = 'Failed to load report data.';
                if (textStatus === 'timeout') errorMessage = 'Request timed out. Try reducing the number of records.';
                else if (xhr.status === 0) errorMessage = 'Network error. Please check your connection.';
                else if (xhr.status === 500) errorMessage = 'Server error occurred. Please try again.';
                const cols = (COLS[mode] || COLS.report).length;
                $('#get_data').html('<tr><td colspan="' + cols + '"><div class="alert alert-danger mb-0"><i class="ti ti-alert-triangle"></i> ' + errorMessage + '</div></td></tr>');
            }
        });
    }

    function get_data_with_page(page) {
        const url = new URL(window.location);
        if (page && page != 1) url.searchParams.set('page', page);
        else url.searchParams.delete('page');
        window.history.pushState({}, '', url.toString());
        $('#loading-overlay').addClass('show');
        $.ajax({
            url: REPORT_DATA_URL + '?page=' + encodeURIComponent(page),
            headers: { 'X-CSRF-TOKEN': CSRF },
            type: 'POST',
            timeout: 120000,
            data: requestPayload(),
            dataType: 'JSON',
            success: function(data) {
                try {
                    if (typeof data === 'string') {
                        try { data = JSON.parse(data); }
                        catch (e) {
                            $('#get_data').html(data);
                            $('#paginationLinks').empty();
                            return;
                        }
                    }
                    $('#get_data').html(data.data || '');
                    if (data.paginationLinks) $('#paginationLinks').html(data.paginationLinks);
                } finally {
                    $('#loading-overlay').removeClass('show');
                    if (window.RiderReportColumns) window.RiderReportColumns.apply();
                    applyWpsCellTitles();
                    if (window.ColumnController && typeof window.ColumnController.reapplySettings === 'function') {
                        setTimeout(function() { window.ColumnController.reapplySettings(); }, 60);
                    }
                }
            },
            error: function() {
                $('#loading-overlay').removeClass('show');
                $('#get_data').html('<tr><td colspan="' + (COLS[mode] || COLS.report).length + '"><div class="alert alert-danger mb-0">Failed to load report data.</div></td></tr>');
            }
        });
    }

    function updateURLWithFilters() {
        const url = new URL(window.location);
        const keys = ['rider_id', 'designation', 'customer_id', 'VID', 'bike_assignment_status', 'wps_status', 'billing_month', 'from_month', 'to_month', 'quick_search', 'report_mode'];
        keys.forEach(function(k) { url.searchParams.delete(k); });
        const rider_id = $('#rider_id').val();
        const designation = $('#designation').val();
        const customer_id = $('#customer_id').val();
        const bike_assignment_status = $('#bike_assignment_status').val();
        const wps_status = $('#wps_status').val();
        const billing_month = $('#billing_month').val();
        const quick_search = $('#quickSearch').val();
        if (rider_id) url.searchParams.set('rider_id', rider_id);
        if (designation) url.searchParams.set('designation', designation);
        if (customer_id) url.searchParams.set('customer_id', customer_id);
        if (bike_assignment_status) url.searchParams.set('bike_assignment_status', bike_assignment_status);
        if (wps_status && !isWpsMode()) url.searchParams.set('wps_status', wps_status);
        if (billing_month) url.searchParams.set('billing_month', billing_month);
        if (quick_search) url.searchParams.set('quick_search', quick_search);
        url.searchParams.set('report_mode', mode);
        window.history.pushState({}, '', url.toString());
    }

    function loadFiltersFromURL() {
        const url = new URL(window.location);
        const rider_id = url.searchParams.get('rider_id');
        const designation = url.searchParams.get('designation');
        const customer_id = url.searchParams.get('customer_id');
        const bike_assignment_status = url.searchParams.get('bike_assignment_status');
        const wps_status = url.searchParams.get('wps_status');
        const billing_month = url.searchParams.get('billing_month') || url.searchParams.get('from_month');
        const quick_search = url.searchParams.get('quick_search');
        const report_mode = url.searchParams.get('report_mode');
        if (rider_id) $('#rider_id').val(rider_id).trigger('change');
        if (designation) $('#designation').val(designation).trigger('change');
        if (customer_id) $('#customer_id').val(customer_id).trigger('change');
        if (wps_status) $('#wps_status').val(wps_status).trigger('change');
        if (billing_month) {
            const m = billing_month.length > 7 ? billing_month.slice(0, 7) : billing_month;
            $('#billing_month').val(m);
            $('#billing_month_bar').val(m);
        }
        if (quick_search) $('#quickSearch').val(quick_search);
        if (bike_assignment_status) {
            selectedStatuses = new Set(bike_assignment_status.split(',').map(function(s) { return s.trim(); }).filter(Boolean));
            $('#bike_assignment_status').val(Array.from(selectedStatuses).join(','));
        }
        if (report_mode) mode = normalizeMode(report_mode);
    }

    function visibleTableMatrix() {
        const table = document.getElementById('dataTableBuilder');
        const headers = Array.from(table.querySelectorAll('thead th')).filter(function(th) {
            return !th.classList.contains('column-hidden');
        });
        const rows = Array.from(table.querySelectorAll('tbody tr')).filter(function(tr) {
            return !tr.querySelector('.alert') && !tr.classList.contains('total-row');
        });
        const cellText = function(td) {
            const clone = td.cloneNode(true);
            return (clone.innerText || '').replace(/\s+/g, ' ').trim();
        };
        const head = headers.map(function(h) { return (h.textContent || '').replace(/[⇅↑↓]/g, '').trim(); });
        const body = rows.map(function(tr) {
            return headers.map(function(th) {
                const key = th.dataset.columnKey;
                const td = key
                    ? tr.querySelector('td[data-column-key="' + key + '"]')
                    : tr.children[Array.from(th.parentNode.children).indexOf(th)];
                return td ? cellText(td) : '';
            });
        });
        return { head: head, body: body };
    }

    function buildPrintHtml() {
        const matrix = visibleTableMatrix();
        const title = currentTabTitle();
        const countLabel = isWpsMode() ? (INCLUDE_PEOPLE ? 'People' : 'Employees') : (INCLUDE_PEOPLE ? 'People' : 'Riders');
        const month = lastBillingLabel || $('#billing_month_bar').val() || '';
        const printed = new Date().toLocaleDateString('en-GB');
        const fontSize = isWpsMode() ? 10 : 8;
        const thSize = isWpsMode() ? 9 : 7;
        const num = function(v) { return parseFloat(String(v).replace(/,/g, '')) || 0; };
        const moneyHeads = {
            Invoice: 1, COD: 1, 'Vendor Charges': 1, 'RTA Fine': 1, Salik: 1, 'Salik FEE': 1,
            Advance: 1, Penalty: 1, Incentive: 1, 'Visa Inst.': 1, 'Visa Installment': 1,
            JV: 1, Fuel: 1, Previous: 1, 'Previous Balance': 1, Payable: 1, Paid: 1,
            'Paid Amount': 1, Balance: 1, 'WPS Salary': 1, Amount: 1, MA: 1, 'Total Amount': 1
        };
        const nameHeads = { Name: 1, Project: 1 };

        let foot = '';
        if (isWpsMode() && matrix.body.length) {
            const sumCols = ['Payable', 'WPS Salary', 'Amount'];
            const firstSum = matrix.head.findIndex(function(h) { return sumCols.indexOf(h) !== -1; });
            const span = firstSum < 0 ? matrix.head.length + 1 : firstSum + 1;
            let cells = '';
            matrix.head.forEach(function(h, i) {
                if (i < firstSum) return;
                if (sumCols.indexOf(h) !== -1) {
                    const total = matrix.body.reduce(function(s, r) { return s + num(r[i]); }, 0);
                    const cls = (h === 'Amount' && total < 0) ? ' class="neg"' : '';
                    cells += '<td' + cls + '>' + formatMoney(total) + '</td>';
                } else {
                    cells += '<td></td>';
                }
            });
            foot = '<tfoot><tr><td colspan="' + span + '" style="text-align:right">TOTAL</td>' + cells + '</tr></tfoot>';
        }

        const body = matrix.body.map(function(r, i) {
            return '<tr><td>' + (i + 1) + '</td>' + r.map(function(c, idx) {
                const h = matrix.head[idx];
                const n = num(c);
                const classes = [];
                if (nameHeads[h]) classes.push('n');
                if (moneyHeads[h]) classes.push('m');
                if (h === 'Amount' && n < 0) classes.push('neg');
                if (h === 'Payable' && isWpsMode() && n > 0) classes.push('pos');
                if (h === 'Balance' && n < 0) classes.push('neg');
                const cl = classes.length ? ' class="' + classes.join(' ') + '"' : '';
                return '<td' + cl + '>' + $('<div>').text(c).html() + '</td>';
            }).join('') + '</tr>';
        }).join('');

        // Match demo print layout: company + month left, count + printed date right, navy rule, zebra table
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + $('<div>').text(title).html() + '</title>' +
            '<style>' +
            '@page{size:A4 landscape;margin:10mm}' +
            'html,body{margin:0;background:#fff}' +
            'body{font-family:Arial,Helvetica,sans-serif;font-size:' + fontSize + 'px;color:#0f172a;margin:0;padding:22px;' +
            '-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
            '.hd{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:3px solid #1e3a8a;' +
            'padding-bottom:10px;margin-bottom:12px}' +
            '.hd h1{margin:0;font-size:18px;color:#1e3a8a;font-weight:700}' +
            '.hd p{margin:3px 0 0;color:#475569;font-size:11px}' +
            '.r{text-align:right;font-size:11px;color:#475569}' +
            '.r b{font-size:14px;color:#0f172a;display:block;font-weight:700}' +
            'table{border-collapse:collapse;width:100%}' +
            'th{background:#1e3a8a!important;color:#fff!important;padding:6px 4px;font-size:' + thSize + 'px;' +
            'text-transform:uppercase;text-align:center;font-weight:700}' +
            'td{border:1px solid #e2e8f0;padding:5px 4px;text-align:center;vertical-align:middle}' +
            'tr:nth-child(even) td{background:#f8fafc!important}' +
            'td.n{text-align:left;font-weight:600}' +
            'td.m{text-align:right;font-variant-numeric:tabular-nums}' +
            'td.neg{color:#dc2626!important;font-weight:700}' +
            'td.pos{color:#047857!important;font-weight:700}' +
            'tfoot td{background:#eef3ff!important;font-weight:700}' +
            '.sg{display:flex;justify-content:space-between;margin-top:40px;font-size:11px}' +
            '.sg div{width:30%;border-top:1px solid #0f172a;padding-top:6px;text-align:center}' +
            '@media print{body{padding:12px}}' +
            '</style></head><body>' +
            '<div class="hd"><div><h1>' + $('<div>').text(PRINT_COMPANY).html() + '</h1>' +
            '<p>' + title + ' · Billing Month: ' + $('<div>').text(month).html() + '</p></div>' +
            '<div class="r"><b>' + matrix.body.length + ' ' + countLabel + '</b>Printed: ' + printed + '</div></div>' +
            '<table><thead><tr><th>#</th>' + matrix.head.map(function(h) {
                return '<th>' + $('<div>').text(h).html() + '</th>';
            }).join('') + '</tr></thead>' +
            '<tbody>' + body + '</tbody>' + foot + '</table>' +
            (isWpsMode() ? '<div class="sg"><div>Prepared By</div><div>Checked By</div><div>Approved By</div></div>' : '') +
            '</body></html>';
    }

    function writePreviewFrame(html) {
        const frame = document.getElementById('pvFrame');
        if (!frame) return null;
        // Prefer document.write over srcdoc so print() works reliably in Chrome/Edge.
        try {
            if (!frame.getAttribute('src') && !frame.srcdoc) {
                frame.src = 'about:blank';
            }
            const doc = frame.contentDocument || (frame.contentWindow && frame.contentWindow.document);
            if (doc) {
                doc.open();
                doc.write(html);
                doc.close();
                return frame;
            }
        } catch (e) { /* fall through */ }
        frame.srcdoc = html;
        return frame;
    }

    function openPrintPreview() {
        const title = currentTabTitle();
        const html = buildPrintHtml();
        $('#pvTitle').text('Print Preview · ' + title + ' · A4 Landscape');
        writePreviewFrame(html);
        $('#pvOv').addClass('open').attr('aria-hidden', 'false');
    }

    function printPreviewFrame() {
        const frame = document.getElementById('pvFrame');
        if (!frame) return;
        const win = frame.contentWindow;
        if (!win) return;

        const runPrint = function() {
            try {
                win.focus();
                win.print();
            } catch (e) {
                // Last resort: open a print window
                const w = window.open('', '_blank', 'noopener,noreferrer,width=1100,height=800');
                if (w) {
                    w.document.open();
                    w.document.write(buildPrintHtml());
                    w.document.close();
                    setTimeout(function() { w.focus(); w.print(); }, 250);
                }
            }
        };

        // Wait a tick so the written document finishes layout before print.
        try {
            const doc = frame.contentDocument || win.document;
            if (doc && doc.readyState === 'complete') {
                setTimeout(runPrint, 50);
                return;
            }
        } catch (e) { /* ignore */ }
        frame.onload = function() {
            frame.onload = null;
            setTimeout(runPrint, 50);
        };
        setTimeout(runPrint, 300);
    }

    // Column key tagging / order (shared with Column Control)
    window.RiderReportColumns = (function() {
        let COLUMN_KEYS = COLS.report.map(function(c) { return c.data; });
        let scheduled = null;

        function getTable() { return document.getElementById('dataTableBuilder'); }

        function setKeys(keys) {
            COLUMN_KEYS = keys.slice();
            const table = getTable();
            if (table) {
                table.querySelectorAll('[data-column-key]').forEach(function(el) {
                    // keep existing keys on thead; clear body so fresh rows re-tag
                });
            }
        }

        function tagCells(table) {
            table.querySelectorAll('thead th').forEach(function(th, index) {
                if (!th.dataset.columnKey && COLUMN_KEYS[index]) th.dataset.columnKey = COLUMN_KEYS[index];
            });
            table.querySelectorAll('tbody tr').forEach(function(row) {
                if (row.children.length !== COLUMN_KEYS.length) return;
                Array.from(row.children).forEach(function(cell, index) {
                    if (!cell.dataset.columnKey) cell.dataset.columnKey = COLUMN_KEYS[index];
                });
            });
        }

        function readLayout() {
            const items = document.querySelectorAll('#columnList .column-item');
            const order = [];
            const hidden = [];
            items.forEach(function(item) {
                const key = item.dataset.columnKey;
                if (!key || COLUMN_KEYS.indexOf(key) === -1) return;
                order.push(key);
                const checkbox = item.querySelector('.column-visibility-checkbox');
                if (checkbox && !checkbox.checked) hidden.push(key);
            });
            COLUMN_KEYS.forEach(function(key) {
                if (order.indexOf(key) === -1) order.push(key);
            });
            return { order: order, hidden: hidden };
        }

        function apply() {
            const table = getTable();
            if (!table) return;
            tagCells(table);
            const layout = readLayout();
            const rows = [table.querySelector('thead tr')].concat(Array.from(table.querySelectorAll('tbody tr')));
            rows.forEach(function(row) {
                if (!row) return;
                const cells = new Map();
                Array.from(row.children).forEach(function(cell) {
                    if (cell.dataset.columnKey) cells.set(cell.dataset.columnKey, cell);
                });
                if (cells.size !== row.children.length) return;
                const ordered = document.createDocumentFragment();
                layout.order.forEach(function(key) {
                    const cell = cells.get(key);
                    if (!cell) return;
                    cell.classList.toggle('column-hidden', layout.hidden.indexOf(key) !== -1);
                    ordered.appendChild(cell);
                });
                row.appendChild(ordered);
            });
        }

        function scheduleApply() {
            if (scheduled) return;
            scheduled = window.requestAnimationFrame(function() {
                scheduled = null;
                apply();
            });
        }

        function patchController() {
            const controller = window.ColumnController;
            if (!controller) return false;
            if (!controller.riderReportPatched) {
                controller.riderReportPatched = true;
                controller.applyColumnOrder = function() { apply(); };
                controller.toggleColumnVisibility = function(_columnIndex, _isVisible, persist) {
                    scheduleApply();
                    this.updateColumnStats();
                    if (persist !== false && !this.isInitialLoad) this.saveSettings();
                };
            }
            apply();
            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (patchController()) return;
            let attempts = 0;
            const timer = setInterval(function() {
                if (patchController() || ++attempts > 40) clearInterval(timer);
            }, 50);
        });

        return { apply: apply, setKeys: setKeys };
    })();

    $(document).ready(function() {
        $('#filterSidebar select.select2').each(function() {
            var $select = $(this);
            if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
            $select.select2({
                width: '100%',
                allowClear: true,
                placeholder: 'Select',
                dropdownParent: $('#searchTopbody')
            });
        });

        var reportActBtn = document.getElementById('reportActionsBtn');
        var reportActMenu = document.getElementById('reportActionsDropdown');
        var reportActDd = reportActBtn ? reportActBtn.closest('.rl-dd') : null;
        if (reportActBtn && reportActMenu) {
            reportActBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                var open = reportActMenu.hidden;
                reportActMenu.hidden = !open;
                reportActBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                reportActBtn.classList.toggle('is-open', open);
                reportActDd && reportActDd.classList.toggle('is-open', open);
            });
            document.addEventListener('click', function(e) {
                if (reportActBtn.contains(e.target) || reportActMenu.contains(e.target)) return;
                reportActMenu.hidden = true;
                reportActBtn.setAttribute('aria-expanded', 'false');
                reportActBtn.classList.remove('is-open');
                reportActDd && reportActDd.classList.remove('is-open');
            });
        }

        $(document).on('click', '#openFilterSidebar, .openFilterSidebar', function(e) {
            e.preventDefault();
            $('#filterSidebar').addClass('open');
            $('#filterOverlay').addClass('show');
            if (reportActMenu) reportActMenu.hidden = true;
            return false;
        });
        $('#closeSidebar, #filterOverlay').on('click', function() {
            $('#filterSidebar').removeClass('open');
            $('#filterOverlay').removeClass('show');
        });
        $('#applyFiltersBtn').on('click', function() {
            get_data();
            $('#filterSidebar').removeClass('open');
            $('#filterOverlay').removeClass('show');
        });

        $('#quickSearch').on('keyup', function(e) {
            if (e.keyCode === 13) get_data();
            else if ($(this).val().length === 0) {
                const url = new URL(window.location);
                url.searchParams.delete('quick_search');
                window.history.pushState({}, '', url.toString());
                get_data();
            }
        });

        $('.exportToExcel').on('click', function() {
            $('#dataTableBuilder').table2excel({
                filename: (isWpsMode() ? 'WPS_People_List_' : (mode === 'payable' ? 'Payable_Salary_' : (mode === 'non_payable' ? 'Non_Payable_' : (INCLUDE_PEOPLE ? 'People_Report_' : 'Rider_Report_')))) + new Date().toISOString().replace(/[\-\:\.]/g, '') + '.xls',
                fileext: '.xls',
                exclude: '.noExl',
                exclude_img: true,
                exclude_links: true,
                exclude_inputs: true,
                preserveColors: true
            });
        });

        $('#copyBtn').on('click', async function() {
            const btn = this;
            const matrix = visibleTableMatrix();
            const text = [matrix.head].concat(matrix.body).map(function(r) { return r.join('\t'); }).join('\n');
            const esc = function(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
            const html = '<table border="1"><tr>' + matrix.head.map(function(h) { return '<th>' + esc(h) + '</th>'; }).join('') + '</tr>' +
                matrix.body.map(function(r) { return '<tr>' + r.map(function(c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; }).join('') + '</table>';
            const done = function(ok) {
                btn.classList.add(ok ? 'ok' : 'bad');
                setTimeout(function() { btn.classList.remove('ok', 'bad'); }, 1600);
            };
            try {
                await navigator.clipboard.write([
                    new ClipboardItem({
                        'text/html': new Blob([html], { type: 'text/html' }),
                        'text/plain': new Blob([text], { type: 'text/plain' })
                    })
                ]);
                done(true);
            } catch (_) {
                try { await navigator.clipboard.writeText(text); done(true); }
                catch (__) { done(false); }
            }
        });

        $('#btnPrint, #btnPdf').on('click', openPrintPreview);
        $('#pvClose').on('click', function() {
            $('#pvOv').removeClass('open').attr('aria-hidden', 'true');
            const frame = document.getElementById('pvFrame');
            if (!frame) return;
            try {
                const doc = frame.contentDocument || (frame.contentWindow && frame.contentWindow.document);
                if (doc) { doc.open(); doc.write(''); doc.close(); }
            } catch (e) { /* ignore */ }
            frame.removeAttribute('srcdoc');
        });
        $('#pvPrint').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            printPreviewFrame();
        });

        $('#billing_month_bar').on('change', function() {
            const v = $(this).val();
            $('#billing_month').val(v);
            get_data();
        });

        document.querySelectorAll('.rr-tab').forEach(function(tab) {
            tab.addEventListener('click', function() {
                const next = tab.dataset.mode === 'wps' ? 'wps' : lastSalaryMode;
                if (next === mode) return;
                setMode(next);
            });
        });
        document.querySelectorAll('.rr-salary-tab').forEach(function(tab) {
            tab.addEventListener('click', function() {
                if (tab.dataset.mode === mode) return;
                setMode(tab.dataset.mode);
            });
        });

        $('#stBtn').on('click', function(e) {
            e.stopPropagation();
            $('#stMenu').toggleClass('open');
            $(this).attr('aria-expanded', $('#stMenu').hasClass('open') ? 'true' : 'false');
        });
        $(document).on('click', '#stMenu .rr-status-item', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const s = this.getAttribute('data-status');
            if (s === '__all__') selectedStatuses.clear();
            else if (selectedStatuses.has(s)) selectedStatuses.delete(s);
            else selectedStatuses.add(s);
            renderStatusMenu();
            get_data();
        });
        $(document).on('click', function(e) {
            if (!e.target.closest('#statusDd')) $('#stMenu').removeClass('open');
        });

        $(document).on('click', '#paginationLinks a', function(e) {
            e.preventDefault();
            var url = new URL($(this).attr('href'), window.location.origin);
            get_data_with_page(url.searchParams.get('page') || 1);
        });
        $(document).on('change', '#perPageSelect', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            let selectedValue = $(this).val();
            if (selectedValue === 'all' || selectedValue === '-1') selectedValue = '-1';
            const url = new URL(window.location);
            url.searchParams.set('per_page', selectedValue);
            url.searchParams.delete('page');
            window.history.pushState({}, '', url.toString());
            get_data();
            return false;
        });

        // Name hover: global EntityHoverCard (entity-hover-card.js) via #riderHv

        loadFiltersFromURL();
        setMode(mode, { skipFetch: true });
        get_data();
    });

    // Expose for pagination / external hooks
    window.get_data = get_data;
})();
</script>
@endpush
