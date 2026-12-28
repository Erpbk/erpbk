@extends('layouts.app')
@section('title', 'Chart of Accounts')
@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $hideModuleTopBarSlider = false;
  $globalLinkedAccountIds = $globalLinkedAccountIds ?? [];
  $rootTotal = $accounts->count();
  $rootActive = $accounts->where('status', 1)->count();
  $rootInactive = max(0, $rootTotal - $rootActive);
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/accounts-module.css') }}?v={{ @filemtime(public_path('css/accounts-module.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  /* Fill remaining viewport so the CoA card uses the full page */
  .coa-demo.module-list {
    display: flex;
    flex-direction: column;
    min-height: calc(100vh - 110px);
  }
  .coa-demo.module-list .rl-wrap {
    gap: 0;
    flex: 1 1 auto;
    min-height: 0;
    padding-bottom: 12px;
    display: flex;
    flex-direction: column;
  }
  .coa-demo .rl-toolbar { flex: 0 0 auto; }
  .coa-demo .nb-wave-stack {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
  }
  .coa-demo .nb-wave-stack > .coa-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
  }
  .coa-demo .nb-wave-banner__stat { cursor: default; }
  .coa-demo .coa-table-wrap {
    flex: 1 1 auto;
    min-height: 0;
    max-height: none;
    height: 100%;
    overflow: auto;
  }

  /* Right-side sliding ledger panel — module-list chrome */
  #ledgerSlidePanel {
    position: fixed;
    top: 0;
    right: 0;
    width: 60%;
    max-width: 95vw;
    height: 100%;
    background: #dde4f4;
    box-shadow: -8px 0 28px rgba(15, 30, 54, 0.16);
    z-index: 10500;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    font-family: Inter, system-ui, sans-serif;
  }
  #ledgerSlidePanel.open { transform: translateX(0); }
  #ledgerSlidePanel .ledger-panel-header.nb-wave-banner {
    flex-shrink: 0;
    margin: 0;
    border-radius: 0;
    min-height: 64px;
    width: 100%;
  }
  #ledgerSlidePanel .ledger-panel-header h6 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.01em;
    color: #fff;
    position: relative;
    z-index: 1;
  }
  #ledgerSlidePanel .ledger-panel-close {
    width: 32px;
    height: 32px;
    padding: 0;
    border: 1px solid rgba(255, 255, 255, 0.35);
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    cursor: pointer;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1;
    flex: 0 0 auto;
  }
  #ledgerSlidePanel .ledger-panel-close:hover {
    background: rgba(255, 255, 255, 0.22);
    color: #fff;
  }
  #ledgerSlidePanel .ledger-panel-body {
    flex: 1;
    min-height: 0;
    overflow: auto;
    padding: 14px;
    background: #dde4f4;
  }
  #ledgerSlidePanel .ledger-placeholder {
    color: #64748b;
    text-align: center;
    padding: 3rem 1rem;
    background: #fff;
    border: 1px dashed #c7d7f5;
    border-radius: 12px;
  }
  #ledgerSlidePanel .coa-parent-hint {
    border: 1px dashed #c7d7f5;
    border-radius: 12px;
    background: #fff;
    padding: 1.5rem;
    text-align: center;
    color: #64748b;
  }

  /* Loaded account detail (AJAX) */
  #ledgerSlidePanel .coa-detail {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-height: 100%;
  }
  #ledgerSlidePanel .coa-detail__top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    background: #fff;
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
  }
  #ledgerSlidePanel .coa-detail__badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-bottom: 6px;
  }
  #ledgerSlidePanel .coa-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.2;
    color: #1e3a8a;
    background: #dbeafe;
    border: 1px solid #bfdbfe;
  }
  #ledgerSlidePanel .coa-pill--code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    color: #475569;
    background: #f1f5f9;
    border-color: #e2e8f0;
  }
  #ledgerSlidePanel .coa-pill--fixed {
    color: #1d4ed8;
    background: #eff6ff;
    border-color: #bfdbfe;
  }
  #ledgerSlidePanel .coa-pill--ok {
    color: #15803d;
    background: #dcfce7;
    border-color: #bbf7d0;
  }
  #ledgerSlidePanel .coa-detail__title {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f1e36;
    line-height: 1.25;
    word-break: break-word;
  }
  #ledgerSlidePanel .coa-detail__actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }
  #ledgerSlidePanel .coa-detail-dd {
    position: relative;
  }
  #ledgerSlidePanel .coa-detail-menu.rl-menu {
    left: auto;
    right: 0;
    top: calc(100% + 8px);
    z-index: 10600;
    width: min(320px, calc(100vw - 48px));
    transform-origin: top right;
  }
  #ledgerSlidePanel .coa-detail-menu .mi-danger b {
    color: #b91c1c;
  }
  #ledgerSlidePanel .coa-detail-menu .mi-danger svg {
    color: #b91c1c;
  }
  #ledgerSlidePanel .coa-detail-menu .mi-danger:hover {
    background: #dc2626;
  }
  #ledgerSlidePanel .coa-detail-menu .mi-danger:hover b,
  #ledgerSlidePanel .coa-detail-menu .mi-danger:hover small,
  #ledgerSlidePanel .coa-detail-menu .mi-danger:hover svg {
    color: #fff;
  }
  #ledgerSlidePanel .coa-ico-btn {
    width: 36px;
    height: 36px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #93C5FD;
    border-radius: 9px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    color: #2563EB;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    text-decoration: none;
    cursor: pointer;
  }
  #ledgerSlidePanel .coa-ico-btn:hover {
    background: #eff6ff;
    color: #1d4ed8;
  }
  #ledgerSlidePanel .coa-balance {
    padding: 14px 16px;
    background: #fff;
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
  }
  #ledgerSlidePanel .coa-balance__label {
    margin: 0 0 4px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #64748b;
  }
  #ledgerSlidePanel .coa-balance__value {
    margin: 0;
    font-size: 26px;
    font-weight: 800;
    color: #2563EB;
    line-height: 1.2;
  }
  #ledgerSlidePanel .coa-balance__side {
    font-size: 14px;
    font-weight: 700;
    margin-left: 4px;
  }
  #ledgerSlidePanel .coa-balance__notes {
    margin: 8px 0 0;
    font-size: 12px;
    color: #64748b;
  }
  #ledgerSlidePanel .coa-ledger {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
  }
  #ledgerSlidePanel .coa-ledger__head {
    padding: 10px 14px 0;
  }
  #ledgerSlidePanel .coa-ledger__title {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: #0f1e36;
  }
  #ledgerSlidePanel .coa-ledger__table-wrap,
  #ledgerSlidePanel .ledger-table-scroll {
    flex: 1 1 auto;
    min-height: 180px;
    max-height: none;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
    margin: 10px 0 0;
  }
  #ledgerSlidePanel .coa-ledger__table,
  #ledgerSlidePanel .ledger-table {
    width: 100%;
    margin: 0;
    border-collapse: separate;
    border-spacing: 0;
  }
  #ledgerSlidePanel .coa-ledger__table thead th,
  #ledgerSlidePanel .ledger-table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #dbeafe;
    color: #1e3a8a;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    white-space: nowrap;
    padding: 10px 12px;
    border-bottom: 1px solid #E0ECFF;
    box-shadow: 0 2px 4px rgba(96, 165, 250, 0.18);
  }
  #ledgerSlidePanel .coa-ledger__table td,
  #ledgerSlidePanel .ledger-table td {
    padding: 9px 12px;
    font-size: 12.5px;
    color: #1e293b;
    border-bottom: 1px solid #eef2f7;
    vertical-align: middle;
  }
  #ledgerSlidePanel .coa-ledger__table tbody tr:hover td,
  #ledgerSlidePanel .ledger-table tbody tr:hover td {
    background: #eef4ff;
  }
  #ledgerSlidePanel .coa-vch-link {
    color: #2563EB;
    font-weight: 700;
    text-decoration: none;
  }
  #ledgerSlidePanel .coa-vch-link:hover {
    color: #1d4ed8;
    text-decoration: underline;
  }
  /* Pager joined under the ledger table */
  #ledgerSlidePanel .coa-ledger__pager.rl-pager {
    margin: 0 !important;
    flex: 0 0 auto;
    border-left: 0 !important;
    border-right: 0 !important;
    border-bottom: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }
  #ledgerSlidePanel .coa-ledger__pager .rl-pages {
    gap: 4px !important;
  }
  #ledgerSlidePanel .coa-detail__footer {
    padding-top: 2px;
  }
  #ledgerSlidePanel .coa-detail__full-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 700;
    color: #2563EB;
    text-decoration: none;
  }
  #ledgerSlidePanel .coa-detail__full-link:hover { color: #1d4ed8; text-decoration: underline; }
  #ledgerSlidePanel .rl-pg:disabled,
  #ledgerSlidePanel .rl-pg[disabled] {
    color: #94A3B8 !important;
    background: #fff !important;
    border-color: #E0ECFF !important;
    cursor: default !important;
    pointer-events: none !important;
    opacity: 1 !important;
  }

  #chartAccountsTable { table-layout: fixed; width: 100%; margin: 0; }
  #chartAccountsTable thead th {
    font-weight: 700;
    white-space: nowrap;
    background: #dbeafe;
    color: #1e3a8a;
    border-bottom: 1px solid #d5deec;
    position: sticky;
    top: 0;
    z-index: 2;
  }
  #chartAccountsTable .chart-account-row.child-row { display: none; }
  #chartAccountsTable .chart-account-row.child-row.expanded { display: table-row !important; }
  #chartAccountsTable .chart-account-row:hover td { background-color: #eef4ff; }
  #chartAccountsTable .chart-account-row.selected td { background-color: #eef4ff !important; }
  #chartAccountsTable .chart-account-row.is-parent .view-ledger { color: #495057; font-weight: 600; }

  #chartAccountsTable th.coa-cc-pad,
  #chartAccountsTable td.coa-cc-pad {
    width: 0 !important;
    max-width: 0 !important;
    padding: 0 !important;
    border: none !important;
    overflow: hidden;
    font-size: 0;
    line-height: 0;
  }

  #chartAccountsTable .tree-cell {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  #chartAccountsTable .tree-toggle {
    width: 22px;
    height: 22px;
    border: 1px solid #93C5FD;
    border-radius: 6px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    color: #2563EB;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    cursor: pointer;
    flex: 0 0 22px;
  }
  #chartAccountsTable .tree-toggle i { transition: transform 0.2s ease; }
  #chartAccountsTable .chart-account-row.is-collapsed .tree-toggle i { transform: rotate(-90deg); }
  #chartAccountsTable .tree-leaf-spacer {
    width: 22px;
    height: 22px;
    display: inline-block;
    flex: 0 0 22px;
  }
  #chartAccountsTable .chart-account-row.is-parent { cursor: pointer; }
  #chartAccountsTable .chart-account-row.loading-children .tree-toggle {
    opacity: 0.6;
    pointer-events: none;
  }

  @media print {
    .rl-toolbar,
    .nb-wave-banner,
    .no-print,
    #ledgerSlidePanel,
    .layout-menu,
    .layout-navbar { display: none !important; }
  }
</style>
@endpush

@section('content')
@php
  $tableColumns = [
    ['data' => 'account_name', 'title' => 'Account Name'],
    ['data' => 'account_code', 'title' => 'Account Code'],
    ['data' => 'branch', 'title' => 'Branch'],
    ['data' => 'account_type', 'title' => 'Account Type'],
    ['data' => 'parent_account', 'title' => 'Parent Account'],
    ['data' => 'status', 'title' => 'Status'],
    ['data' => 'action', 'title' => 'Actions'],
    ['data' => 'search', 'title' => 'Search'],
    ['data' => 'control', 'title' => 'Control'],
  ];
@endphp

<div class="module-list coa-demo" id="chartOfAccounts">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar no-print">
      <div class="rl-tb-left">
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="actBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div class="rl-menu" id="actMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Account Actions</b>
            </div>
            <div class="rl-menu-body">
              @php $coaActCount = 0; @endphp
              @can('accounts_coa_create')
              @php $coaActCount++; @endphp
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
                 data-action="{{ route('accounts.create', ['company_slug' => $__companySlug]) }}"
                 data-size="lg" data-title="New Account">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 5v14M5 12h14" />
                </svg>
                <span><b>Add New</b><small>Create a chart of accounts entry</small></span>
              </a>
              @endcan
              @php $coaActCount++; @endphp
              <button type="button" role="menuitem" class="mi openColumnControlSidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span><b>Column Control</b><small>Show or hide table columns</small></span>
              </button>
              @can('trash_view')
              @php $coaActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ route('accounts.trash', ['company_slug' => $__companySlug]) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" />
                </svg>
                <span><b>View Trash</b><small>Deleted accounts</small></span>
              </a>
              @endcan
              @php $coaActCount++; @endphp
              <a role="menuitem" class="mi" href="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                </svg>
                <span><b>Ledger</b><small>Open account ledger report</small></span>
              </a>
            </div>
            <div class="rl-menu-ft">Chart of Accounts · {{ $coaActCount }} actions</div>
          </div>
        </div>
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" type="search" id="chartQuickSearch" placeholder="Quick Search..." autocomplete="off" aria-label="Quick search">
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Chart of accounts summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-sitemap"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Chart of Accounts</h2>
            <p class="nb-wave-banner__sub">Expand parents to load child accounts</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info" title="Root accounts">
            <div class="nb-wave-banner__stat-value">{{ number_format($rootTotal) }}</div>
            <div class="nb-wave-banner__stat-label">Roots</div>
          </div>
          <div class="nb-wave-banner__stat is-success" title="Active root accounts">
            <div class="nb-wave-banner__stat-value">{{ number_format($rootActive) }}</div>
            <div class="nb-wave-banner__stat-label">Active</div>
          </div>
          <div class="nb-wave-banner__stat is-danger" title="Inactive root accounts">
            <div class="nb-wave-banner__stat-value">{{ number_format($rootInactive) }}</div>
            <div class="nb-wave-banner__stat-label">Inactive</div>
          </div>
        </div>
      </div>

      <div class="coa-panel">
        <div class="coa-table-wrap rl-tbox table-responsive">
          <table class="table mb-0" id="chartAccountsTable">
            <thead>
              <tr>
                <th data-col="account-name" style="width: 32%;">Account Name</th>
                <th data-col="account-code" class="text-nowrap" style="width: 12%;">Account Code</th>
                <th data-col="branch" class="text-nowrap" style="width: 12%;">Branch</th>
                <th data-col="account-type" class="text-nowrap" style="width: 12%;">Account Type</th>
                <th data-col="parent-account" class="text-nowrap" style="width: 14%;">Parent Account</th>
                <th data-col="status" class="text-nowrap" style="width: 10%;">Status</th>
                <th data-col="actions" class="text-end text-nowrap" style="width: 8%;">Actions</th>
                <th class="coa-cc-pad" aria-hidden="true"></th>
                <th class="coa-cc-pad" aria-hidden="true"></th>
              </tr>
            </thead>
            <tbody id="chartAccountsTbody">
              @include('accounts.tree_tbody', [
                'accounts' => $accounts,
                'globalLinkedAccountIds' => $globalLinkedAccountIds,
                'includeChildren' => false,
              ])
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

@include('components.column-control-panel', [
  'tableId' => 'chartAccountsTable',
  'tableColumns' => $tableColumns,
  'tableIdentifier' => 'chart_accounts_table',
])

{{-- Right-side sliding ledger panel --}}
<div id="ledgerSlidePanel" class="no-print">
  <div class="ledger-panel-header nb-wave-banner">
    <h6>Account details</h6>
    <button type="button" class="ledger-panel-close" id="ledgerPanelClose" title="Close" aria-label="Close"><i class="fa fa-times"></i></button>
  </div>
  <div class="ledger-panel-body">
    <div class="ledger-placeholder" id="chartLedgerPlaceholder">Select an account to view its ledger</div>
    <div id="chartLedgerContent" style="display: none;"></div>
  </div>
</div>
@endsection

@section('page-script')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var detailUrl = '{{ route("accounts.detail", ["company_slug" => $__companySlug, "id" => "__ID__"]) }}';
    var ledgerEntriesUrl = '{{ route("accounts.detail", ["company_slug" => $__companySlug, "id" => 0]) }}'.replace(/\/0(\?.*)?$/, '');
    var treeChildrenUrl = '{{ route("accounts.treeChildren", ["company_slug" => $__companySlug, "id" => "__ID__"]) }}';
    var treeSearchUrl = '{{ route("accounts.treeSearch", ["company_slug" => $__companySlug]) }}';
    var panel = document.getElementById('ledgerSlidePanel');
    var placeholder = document.getElementById('chartLedgerPlaceholder');
    var content = document.getElementById('chartLedgerContent');
    var closeBtn = document.getElementById('ledgerPanelClose');
    var tbody = document.getElementById('chartAccountsTbody');
    var csrf = document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var rootsHtmlCache = tbody.innerHTML;
    var searchMode = false;

    // Actions dropdown
    (function () {
      var dd = document.querySelector('#chartOfAccounts .rl-dd');
      var btn = document.getElementById('actBtn');
      var menu = document.getElementById('actMenu');
      function setMenu(open) {
        if (!dd || !btn || !menu) return;
        dd.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        menu.hidden = !open;
      }
      btn?.addEventListener('click', function (e) {
        e.stopPropagation();
        setMenu(menu.hidden);
      });
      document.addEventListener('click', function (e) {
        if (!e.target.closest('.rl-dd')) setMenu(false);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setMenu(false);
      });
    })();

    function openLedgerPanel() {
        panel.classList.add('open');
    }

    function closeLedgerPanel() {
        panel.classList.remove('open');
        document.querySelectorAll('#chartAccountsTbody tr.chart-account-row.selected').forEach(function(r) {
            r.classList.remove('selected');
        });
    }

    function setSelectedRow(tr) {
        document.querySelectorAll('#chartAccountsTbody tr.chart-account-row.selected').forEach(function(r) {
            r.classList.remove('selected');
        });
        if (tr) tr.classList.add('selected');
    }

    function bindDetailPanelChrome() {
        [].slice.call(content.querySelectorAll('.show-modal')).forEach(function(el) {
            if (window.attachModal) window.attachModal(el);
        });
        var closeInContent = content.querySelector('.chart-detail-close');
        if (closeInContent) {
            closeInContent.addEventListener('click', closeLedgerPanel);
        }

        // Account actions rl-menu (inside AJAX panel)
        var dd = content.querySelector('.coa-detail-dd');
        var btn = content.querySelector('#coaDetailActBtn');
        var menu = content.querySelector('#coaDetailActMenu');
        function setDetailMenu(open) {
            if (!dd || !btn || !menu) return;
            dd.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            menu.hidden = !open;
        }
        if (btn && menu) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                setDetailMenu(menu.hidden);
            });
            menu.addEventListener('click', function(e) {
                if (e.target.closest('.mi')) setDetailMenu(false);
            });
            document.addEventListener('click', function detailMenuOutside(e) {
                if (!content.contains(dd)) {
                    document.removeEventListener('click', detailMenuOutside);
                    return;
                }
                if (!e.target.closest('.coa-detail-dd')) setDetailMenu(false);
            });
            document.addEventListener('keydown', function detailMenuEsc(e) {
                if (!content.contains(dd)) {
                    document.removeEventListener('keydown', detailMenuEsc);
                    return;
                }
                if (e.key === 'Escape') setDetailMenu(false);
            });
        }
    }

    function loadLedgerIntoPanel(id) {
        if (!id) return;
        placeholder.style.display = 'none';
        content.style.display = 'block';
        content.innerHTML = '<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-muted"></i></div>';
        openLedgerPanel();

        var url = detailUrl.replace('__ID__', id);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) {
            return r.json().then(function(data) {
                return { ok: r.ok, data: data };
            });
        })
        .then(function(res) {
            if (!res.ok) {
                content.innerHTML = '<div class="coa-parent-hint"><p class="mb-0">' +
                    (res.data && res.data.message ? res.data.message : 'Unable to load account details.') +
                    '</p></div>';
                return;
            }
            content.innerHTML = (res.data && res.data.html) ? res.data.html : '<p class="text-muted">Unable to load ledger.</p>';
            bindDetailPanelChrome();
        })
        .catch(function() {
            content.innerHTML = '<p class="text-danger">Failed to load ledger.</p>';
        });
    }

    closeBtn.addEventListener('click', closeLedgerPanel);

    function setChildrenVisible(accountId, show) {
        var childRows = tbody.querySelectorAll('tr.chart-account-row.child-row[data-parent-id="' + accountId + '"]');
        childRows.forEach(function(r) {
            if (show) {
                r.classList.add('expanded');
                r.style.display = 'table-row';
            } else {
                r.classList.remove('expanded');
                r.style.display = 'none';
                if (r.getAttribute('data-has-children') === '1') {
                    syncToggleState(r, false);
                    var id = r.getAttribute('data-account-id');
                    if (id) setChildrenVisible(id, false);
                }
            }
        });
    }

    function syncToggleState(row, expanded) {
        if (!row) return;
        var toggle = row.querySelector('.tree-toggle');
        if (!toggle) return;
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        if (expanded) {
            row.classList.add('expanded');
            row.classList.remove('is-collapsed');
        } else {
            row.classList.remove('expanded');
            row.classList.add('is-collapsed');
        }
    }

    function reapplyColumnSettings() {
        if (window.ColumnController && typeof window.ColumnController.reapplySettings === 'function') {
            window.ColumnController.reapplySettings();
        }
    }

    function loadChildrenForRow(row) {
        return new Promise(function(resolve, reject) {
            if (!row || row.getAttribute('data-has-children') !== '1') {
                resolve();
                return;
            }
            if (row.getAttribute('data-children-loaded') === '1') {
                resolve();
                return;
            }
            var accountId = row.getAttribute('data-account-id');
            var depth = (parseInt(row.getAttribute('data-depth'), 10) || 0) + 1;
            var url = treeChildrenUrl.replace('__ID__', accountId) + '?depth=' + depth;
            row.classList.add('loading-children');
            fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { return r.json().then(function(data) { return { ok: r.ok, data: data }; }); })
            .then(function(res) {
                row.classList.remove('loading-children');
                if (!res.ok) {
                    reject(new Error((res.data && res.data.message) || 'Failed to load children'));
                    return;
                }
                var html = (res.data && res.data.html) ? res.data.html : '';
                if (html) {
                    row.insertAdjacentHTML('afterend', html);
                }
                row.setAttribute('data-children-loaded', '1');
                reapplyColumnSettings();
                resolve();
            })
            .catch(function(err) {
                row.classList.remove('loading-children');
                reject(err);
            });
        });
    }

    function toggleParentRow(row) {
        if (!row || row.getAttribute('data-has-children') !== '1') return;
        if (row.classList.contains('loading-children')) return;

        var accountId = row.getAttribute('data-account-id');
        var wantExpand = row.classList.contains('is-collapsed') || !row.classList.contains('expanded');

        if (!wantExpand) {
            syncToggleState(row, false);
            setChildrenVisible(accountId, false);
            return;
        }

        row.classList.add('loading-children');
        loadChildrenForRow(row).then(function() {
            syncToggleState(row, true);
            setChildrenVisible(accountId, true);
        }).catch(function() {
            syncToggleState(row, false);
            if (window.Swal) Swal.fire('Error', 'Failed to load child accounts', 'error');
        }).finally(function() {
            row.classList.remove('loading-children');
        });
    }

    tbody.addEventListener('click', function(e) {
        var menuLedger = e.target.closest('.dropdown-menu .view-ledger');
        if (menuLedger) {
            e.preventDefault();
            var menuRow = menuLedger.closest('tr.chart-account-row');
            var menuId = menuLedger.getAttribute('data-id');
            setSelectedRow(menuRow);
            if (menuId) loadLedgerIntoPanel(menuId);
            return;
        }

        if (e.target.closest('.dropdown, .show-modal, .toggle-status, .delete-account, .table-actions-dropdown')) {
            return;
        }

        var row = e.target.closest('tr.chart-account-row');
        if (!row) return;

        var hasChildren = row.getAttribute('data-has-children') === '1';

        if (hasChildren || e.target.closest('.tree-toggle')) {
            e.preventDefault();
            setSelectedRow(row);
            toggleParentRow(row);
            return;
        }

        var link = e.target.closest('.view-ledger');
        var id = (link && link.getAttribute('data-id')) || row.getAttribute('data-account-id');
        setSelectedRow(row);
        if (id) loadLedgerIntoPanel(id);
    });

    // Quick search (server-side — only matches + ancestors are rendered)
    var quickSearchEl = document.getElementById('chartQuickSearch');
    var searchTimer = null;
    if (quickSearchEl) {
        quickSearchEl.addEventListener('input', function() {
            var q = (this.value || '').trim();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                if (!q) {
                    searchMode = false;
                    tbody.innerHTML = rootsHtmlCache;
                    reapplyColumnSettings();
                    return;
                }
                searchMode = true;
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-3"><i class="fa fa-spinner fa-spin me-2"></i>Searching...</td></tr>';
                fetch(treeSearchUrl + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    tbody.innerHTML = data.html || '<tr><td colspan="9" class="text-center text-muted py-4">No accounts found.</td></tr>';
                    reapplyColumnSettings();
                })
                .catch(function() {
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Search failed.</td></tr>';
                });
            }, 280);
        });
    }

    // Ledger pagination (rider-list style: separate rl-pager + page chips)
    function ledgerPageNums(current, last) {
        var nums = [];
        var p;
        for (p = 1; p <= last; p++) {
            if (p === 1 || p === last || Math.abs(p - current) <= 1) {
                nums.push(p);
            } else if (nums[nums.length - 1] !== '…') {
                nums.push('…');
            }
        }
        return nums;
    }

    function renderLedgerPager(paginationEl, p) {
        if (!paginationEl || !p) return;
        var current = parseInt(p.current_page, 10) || 1;
        var last = Math.max(1, parseInt(p.last_page, 10) || 1);
        var total = parseInt(p.total, 10) || 0;
        var from = p.from || 0;
        var to = p.to || 0;
        paginationEl.setAttribute('data-per-page', String(p.per_page || paginationEl.getAttribute('data-per-page') || 25));

        var infoEl = paginationEl.querySelector('.ledger-pagination-info');
        if (infoEl) {
            infoEl.textContent = total > 0
                ? ('Showing ' + from + '-' + to + ' of ' + total.toLocaleString() + ' entries')
                : '0 entries';
        }

        var perPageSel = paginationEl.querySelector('.ledger-per-page');
        if (perPageSel && p.per_page) {
            perPageSel.value = String(p.per_page);
        }

        var pagesEl = paginationEl.querySelector('.ledger-pagination-controls');
        if (!pagesEl) return;
        var html = '';
        if (current <= 1) {
            html += '<span class="rl-pg disabled ledger-page-prev">‹ Previous</span>';
        } else {
            html += '<button type="button" class="rl-pg ledger-page-prev" data-page="' + (current - 1) + '">‹ Previous</button>';
        }
        ledgerPageNums(current, last).forEach(function(n) {
            if (n === '…') {
                html += '<span class="rl-pg disabled">…</span>';
            } else if (n === current) {
                html += '<span class="rl-pg cur ledger-page-info" aria-current="page">' + n + '</span>';
            } else {
                html += '<button type="button" class="rl-pg ledger-page-num" data-page="' + n + '">' + n + '</button>';
            }
        });
        if (current >= last) {
            html += '<span class="rl-pg disabled ledger-page-next">Next ›</span>';
        } else {
            html += '<button type="button" class="rl-pg ledger-page-next" data-page="' + (current + 1) + '">Next ›</button>';
        }
        pagesEl.innerHTML = html;
    }

    function loadLedgerPage(page, perPage) {
        var paginationEl = document.getElementById('ledgerPagination');
        if (!paginationEl) return;
        var accountId = paginationEl.getAttribute('data-account-id');
        if (!accountId) return;
        perPage = perPage || paginationEl.getAttribute('data-per-page') || '25';
        var ledgerTbody = document.getElementById('ledgerTableBody');
        if (ledgerTbody) {
            ledgerTbody.innerHTML = '<tr><td colspan="6" class="text-center py-3"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>';
        }
        fetch(ledgerEntriesUrl + '/' + accountId + '/ledger-entries?page=' + page + '&per_page=' + perPage, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (ledgerTbody) {
                ledgerTbody.innerHTML = data.html || '<tr><td colspan="6" class="text-center text-muted py-3">No entries.</td></tr>';
            }
            renderLedgerPager(paginationEl, data.pagination);
        })
        .catch(function() {
            if (ledgerTbody) {
                ledgerTbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3">Failed to load.</td></tr>';
            }
        });
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('#chartLedgerContent .ledger-page-prev, #chartLedgerContent .ledger-page-next, #chartLedgerContent .ledger-page-num');
        if (!btn || btn.disabled || btn.classList.contains('disabled') || !btn.getAttribute('data-page')) return;
        e.preventDefault();
        loadLedgerPage(btn.getAttribute('data-page'));
    });

    document.addEventListener('change', function(e) {
        var sel = e.target.closest('#chartLedgerContent .ledger-per-page');
        if (!sel) return;
        var paginationEl = document.getElementById('ledgerPagination');
        if (!paginationEl) return;
        paginationEl.setAttribute('data-per-page', sel.value);
        loadLedgerPage(1, sel.value);
    });

    // Delete
    document.addEventListener('click', function(e) {
        var del = e.target.closest('.delete-account');
        if (!del || del.disabled) return;
        e.preventDefault();
        e.stopPropagation();
        var url = del.getAttribute('data-url');
        var id = del.getAttribute('data-id');
        var runDelete = function() {
            fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function(r) {
                if (r.ok || r.status === 204) {
                    var row = tbody.querySelector('tr.chart-account-row[data-account-id="' + id + '"]');
                    if (row && row.parentNode) row.parentNode.removeChild(row);
                    closeLedgerPanel();
                    placeholder.style.display = 'block';
                    content.style.display = 'none';
                    content.innerHTML = '';
                } else {
                    return r.json().then(function(d) {
                        var msg = (d.errors && d.errors.error) ? d.errors.error : (d.message || 'Delete failed');
                        if (window.Swal) Swal.fire('Error', msg, 'error');
                        else alert(msg);
                    });
                }
            }).catch(function() {
                if (window.Swal) Swal.fire('Error', 'Delete failed', 'error');
                else alert('Delete failed');
            });
        };
        if (window.Swal) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You will not be able to revert this!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!'
            }).then(function(result) {
                if (result.isConfirmed) runDelete();
            });
        } else if (confirm('Are you sure?')) {
            runDelete();
        }
    });

    // Toggle status
    document.addEventListener('click', function(e) {
        var el = e.target.closest('.toggle-status');
        if (!el) return;
        e.preventDefault();
        e.stopPropagation();
        var url = el.getAttribute('data-url');
        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({})
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) return;
            el.setAttribute('data-active', data.is_active ? '1' : '0');
            if (el.classList.contains('mi')) {
                el.innerHTML = data.is_active
                    ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M10 9v6M14 9v6" /></svg><span><b>Mark as Inactive</b><small>Disable this account</small></span>'
                    : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M10 8l6 4-6 4V8z" /></svg><span><b>Mark as Active</b><small>Enable this account</small></span>';
            } else {
                el.innerHTML = data.is_active
                    ? '<i class="fa fa-pause-circle-o me-2"></i> Mark as Inactive'
                    : '<i class="fa fa-play-circle-o me-2"></i> Mark as Active';
            }
        });
    });
});
</script>
@endsection
