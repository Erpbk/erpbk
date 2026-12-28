@extends('layouts.app')
@section('title', 'Profit & Loss Statement')
@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $hideModuleTopBarSlider = false;
  $money = static fn ($n) => \App\Helpers\Currency::format((float) $n, 2);
  $isProfit = ((float) ($netProfit ?? 0)) >= 0;
  $plFilterCount = collect([request('from_date'), request('to_date'), request('month')])
    ->filter(fn ($v) => $v !== null && $v !== '')
    ->count();
@endphp

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/accounts-module.css') }}?v={{ @filemtime(public_path('css/accounts-module.css')) ?: time() }}">
@endpush

@push('page-styles')
<style>
  .pl-demo.module-list .rl-wrap { gap: 0; }
  .pl-demo .rl-btn .cnt {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    margin-left: 4px;
    border-radius: 999px;
    background: #1f4fbf;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;
  }
  .pl-demo .nb-wave-stack > .pl-panel {
    margin: 0 !important;
    border-radius: 0 0 16px 16px;
    background: #fff;
    border: 1px solid #e5ebf5;
    border-top: 0 !important;
    overflow: hidden;
    flex: 1 1 auto;
    min-width: 0;
  }
  .pl-demo .nb-wave-banner__stat { cursor: default; }
  .pl-filter-hint {
    margin: 8px 0 0;
    font: 500 12px/1.4 Inter, system-ui, sans-serif;
    color: #94a3b8;
  }

  .pl-table th, .pl-table td { vertical-align: middle; }
  .pl-table .section-header td {
    background-color: #f0f2ff;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
  }
  .pl-table .subtotal-row td {
    background-color: #f8f9fa;
    font-weight: 600;
  }
  .pl-table .net-row td {
    font-weight: 700;
    border-top: 2px solid #000;
  }
  .net-profit, .net-profit td { background-color: #e6f7ec; }
  .net-loss, .net-loss td { background-color: #fdecec; }
  .text-end { text-align: right !important; }

  .tree-cell {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .tree-toggle {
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
  .tree-toggle i { transition: transform 0.2s ease; }
  .tree-row.is-collapsed .tree-toggle i { transform: rotate(-90deg); }
  .tree-leaf-spacer {
    width: 22px;
    height: 22px;
    display: inline-block;
    flex: 0 0 22px;
  }
  .tree-row .amount-collapsed { display: none; }
  .tree-row.is-collapsed .amount-expanded { display: none; }
  .tree-row.is-collapsed .amount-collapsed { display: inline; font-weight: 600; }
  .tree-row.is-hidden-row { display: none; }

  .report-scroll {
    max-height: calc(100vh - 360px);
    overflow-y: auto;
  }
  .report-scroll thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background-color: #dbeafe;
    color: #1e3a8a;
    box-shadow: inset 0 -1px 0 #d5deec;
  }
  .report-scroll tfoot td {
    position: sticky;
    bottom: 0;
    z-index: 2;
  }

  @media print {
    html, body,
    .layout-wrapper, .layout-container, .layout-page,
    .content-wrapper, .content, .container-fluid, .container-xxl, .container-p-y,
    .card, .card-body, .module-list, .rl-wrap, .nb-wave-stack, .pl-panel {
      height: auto !important;
      min-height: 0 !important;
      max-height: none !important;
      overflow: visible !important;
    }
    .report-scroll,
    .table-responsive.report-scroll {
      max-height: none !important;
      overflow: visible !important;
    }
    .report-scroll thead th,
    .report-scroll tfoot td { position: static !important; box-shadow: none !important; }
    .pl-table tfoot { display: table-row-group !important; }
    .pl-table tfoot tr { page-break-inside: avoid; }

    .layout-navbar,
    .content-footer,
    footer,
    .module-top-bar-slider,
    .rl-toolbar,
    .filter-sidebar,
    .filter-overlay,
    .nb-wave-banner,
    .no-print,
    .app-brand,
    .layout-menu,
    .menu,
    #layout-menu {
      display: none !important;
    }
    .content-wrapper, .content, .pl-panel { padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important; }
    .print-title { display: block !important; }
    .pl-table { font-size: 11px; width: 100% !important; }
    .pl-table th, .pl-table td { padding: 4px !important; border: 1px solid #000 !important; }
    .pl-table thead th { background-color: #f0f0f0 !important; }
    @page { margin: 1cm; }
  }
  .print-title { display: none; }
</style>
@endpush

@section('content')
<div class="module-list pl-demo" id="profitLossReport">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar no-print">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ route('accounts.reports.profit_loss', ['company_slug' => $__companySlug]) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 1 0 9-9" />
            <path d="M3 4v5h5" />
          </svg>
          Reset
        </a>
      </div>
      <div class="rl-tb-right">
        <a class="rl-btn" href="{{ route('accounts.reports.profit_loss.export', array_merge(['company_slug' => $__companySlug], request()->only(['from_date', 'to_date', 'month']))) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
            <path d="M14 3v6h6M12 12v6M9 15l3 3 3-3" />
          </svg>
          Export Excel
        </a>
        <button type="button" class="rl-btn" id="plPrintToolbarBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 9V3h12v6" />
            <path d="M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2" />
            <path d="M6 13h12v8H6z" />
          </svg>
          Print
        </button>
        <button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          Filter
          <span class="cnt" @if($plFilterCount < 1) hidden @endif>{{ $plFilterCount }}</span>
        </button>
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Profit and loss summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-chart-pie"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Profit &amp; Loss Statement</h2>
            <p class="nb-wave-banner__sub">for {{ $period['label'] }}</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-success" title="Total revenue">
            <div class="nb-wave-banner__stat-value">{!! $money($totalRevenue) !!}</div>
            <div class="nb-wave-banner__stat-label">Revenue</div>
          </div>
          <div class="nb-wave-banner__stat is-warning" title="Total expenses">
            <div class="nb-wave-banner__stat-value">{!! $money($totalExpense) !!}</div>
            <div class="nb-wave-banner__stat-label">Expenses</div>
          </div>
          <div class="nb-wave-banner__stat {{ $isProfit ? 'is-success' : 'is-danger' }}" title="{{ $isProfit ? 'Net profit' : 'Net loss' }}">
            <div class="nb-wave-banner__stat-value">{!! $money(abs($netProfit)) !!}</div>
            <div class="nb-wave-banner__stat-label">{{ $isProfit ? 'Net Profit' : 'Net Loss' }}</div>
          </div>
        </div>
      </div>

      <div class="pl-panel">
        <div class="print-title text-center mb-2">
          <h4 class="mb-0">Profit &amp; Loss Statement</h4>
          <div>for {{ $period['label'] }}</div>
        </div>
        <div class="table-responsive report-scroll rl-tbox">
          <table id="reportTable" class="table pl-table mb-0">
            <thead>
              <tr>
                <th style="width:120px;">Account Code</th>
                <th>Account Name</th>
                <th class="text-end" style="width:200px;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr class="section-header">
                <td colspan="3">Revenue</td>
              </tr>
              @if(empty($revenue))
                <tr><td colspan="3" class="text-center text-muted">No revenue recorded for this period.</td></tr>
              @else
                @include('accounts.reports.partials.profit_loss_rows', ['nodes' => $revenue, 'parentId' => ''])
              @endif
              <tr class="subtotal-row">
                <td colspan="2" class="text-end">Total Revenue</td>
                <td class="text-end">{{ number_format($totalRevenue, 2) }}</td>
              </tr>

              <tr class="section-header">
                <td colspan="3">Expenses</td>
              </tr>
              @if(empty($expense))
                <tr><td colspan="3" class="text-center text-muted">No expenses recorded for this period.</td></tr>
              @else
                @include('accounts.reports.partials.profit_loss_rows', ['nodes' => $expense, 'parentId' => ''])
              @endif
              <tr class="subtotal-row">
                <td colspan="2" class="text-end">Total Expenses</td>
                <td class="text-end">{{ number_format($totalExpense, 2) }}</td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="net-row {{ $isProfit ? 'net-profit' : 'net-loss' }}">
                <td colspan="2" class="text-end">{{ $isProfit ? 'Net Profit' : 'Net Loss' }}</td>
                <td class="text-end">{{ number_format(abs($netProfit), 2) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Filter sidebar outside list wrapper so fixed positioning / z-index work --}}
<div id="filterOverlay" class="filter-overlay no-print"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar no-print">
  <div class="filter-header">
    <div class="rider-htt"><b>Filter</b><span>Set the statement period</span></div>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" class="rider-form-layout" action="{{ route('accounts.reports.profit_loss', ['company_slug' => $__companySlug]) }}" method="GET">
      <div class="rider-info-group">
        <div class="card riders-filter-card">
          <div class="card-header">
            <div class="rider-htt"><b>Period</b></div>
          </div>
          <div class="card-body">
            <div class="rider-info-fields">
              <div class="rider-info-field">
                <label for="from_date">From Date</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
              </div>
              <div class="rider-info-field">
                <label for="month">Or Billing Month</label>
                <input type="month" name="month" id="month" class="form-control" value="{{ request('month') }}">
              </div>
            </div>
            <p class="pl-filter-hint">A date range takes precedence over billing month. When no filter is set, the current month is used.</p>
          </div>
        </div>
      </div>

      <div class="riders-filter-ft">
        <a href="{{ route('accounts.reports.profit_loss', ['company_slug' => $__companySlug]) }}" class="rider-btn" id="clearFilterBtn">Reset</a>
        <button type="submit" class="rider-btn">
          <i class="ti ti-filter"></i>Generate
        </button>
      </div>
    </form>
  </div>
</div>

@include('accounts.reports.partials.ledger_slide_panel')
@endsection

@section('page-script')
<script type="text/javascript">
  function updateTreeVisibility() {
    var rows = Array.from(document.querySelectorAll('#reportTable .tree-row'));
    var rowMap = {};

    rows.forEach(function(row) {
      rowMap[row.dataset.nodeId] = row;
      row.classList.remove('is-hidden-row');
    });

    rows.forEach(function(row) {
      var parentId = row.dataset.parentId;
      while (parentId) {
        var parentRow = rowMap[parentId];
        if (!parentRow) {
          break;
        }
        if (parentRow.classList.contains('is-collapsed')) {
          row.classList.add('is-hidden-row');
          break;
        }
        parentId = parentRow.dataset.parentId;
      }

      var toggle = row.querySelector('.tree-toggle');
      if (toggle) {
        toggle.setAttribute('aria-expanded', row.classList.contains('is-collapsed') ? 'false' : 'true');
      }
    });
  }

  document.addEventListener('click', function(event) {
    var toggle = event.target.closest('.tree-toggle');
    if (!toggle) {
      return;
    }

    var row = toggle.closest('.tree-row');
    if (!row) {
      return;
    }

    row.classList.toggle('is-collapsed');
    updateTreeVisibility();
  });

  document.addEventListener('DOMContentLoaded', function() {
    updateTreeVisibility();
  });

  function printReport() {
    var table = document.getElementById('reportTable');
    if (!table) { return; }

    var printTable = table.cloneNode(true);
    printTable.querySelectorAll('.tree-row').forEach(function(row) {
      row.classList.remove('is-collapsed', 'is-hidden-row');
    });
    printTable.querySelectorAll('.tree-toggle').forEach(function(toggle) {
      toggle.remove();
    });
    printTable.querySelectorAll('.view-ledger').forEach(function(link) {
      var span = document.createElement('span');
      span.textContent = link.textContent;
      link.parentNode.replaceChild(span, link);
    });
    printTable.querySelectorAll('.amount-expanded').forEach(function(el) {
      el.style.display = 'inline';
    });
    printTable.querySelectorAll('.amount-collapsed').forEach(function(el) {
      el.remove();
    });

    var title = 'Profit & Loss Statement';
    var subtitle = 'for {{ $period['label'] }}';
    var printedOn = new Date().toLocaleString();

    var css = ''
      + '@page { margin: 1cm; }'
      + 'body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 20px; color: #000; }'
      + '.print-header { text-align: center; margin-bottom: 16px; }'
      + '.print-header h2 { margin: 0 0 4px 0; font-size: 20px; }'
      + '.print-header .sub { font-size: 13px; }'
      + 'table { width: 100%; border-collapse: collapse; }'
      + 'th, td { border: 1px solid #000; padding: 5px 8px; }'
      + 'thead th { background-color: #f0f0f0; font-weight: bold; }'
      + '.text-end { text-align: right; }'
      + '.section-header td { background-color: #eceefb; font-weight: bold; text-transform: uppercase; text-align: center; }'
      + '.subtotal-row td { background-color: #f5f5f5; font-weight: 600; }'
      + '.net-row td { font-weight: bold; border-top: 2px solid #000; }'
      + '.net-profit td { background-color: #e6f7ec; }'
      + '.net-loss td { background-color: #fdecec; }'
      + 'tfoot { display: table-row-group; }'
      + 'tr { page-break-inside: avoid; }'
      + 'thead { display: table-header-group; }'
      + '.print-footer { margin-top: 16px; text-align: center; font-size: 10px; color: #555; }';

    var html = '<!DOCTYPE html><html><head><title>' + title + '</title><style>' + css + '</style></head><body>'
      + '<div class="print-header"><h2>' + title + '</h2><div class="sub">' + subtitle + '</div></div>'
      + printTable.outerHTML
      + '<div class="print-footer">Generated on ' + printedOn + '</div>'
      + '<scr' + 'ipt>window.onload=function(){window.print();window.onafterprint=function(){window.close();};};</scr' + 'ipt>'
      + '</body></html>';

    var w = window.open('', '_blank', 'width=1000,height=800');
    w.document.write(html);
    w.document.close();
  }

  document.getElementById('plPrintToolbarBtn')?.addEventListener('click', printReport);
</script>
@endsection
