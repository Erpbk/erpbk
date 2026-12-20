@extends('layouts.app')

@section('title', 'Rider Inventory — ' . $rider->name)

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-report-demo.css') }}?v={{ @filemtime(public_path('css/rider-report-demo.css')) ?: time() }}">
<style>
  .ri-manage-page .ri-module-toolbar { margin-bottom: 0; }
  .ri-manage-page .ri-module-toolbar + .nb-wave-stack { margin-top: 16px !important; }
  .ri-manage-page .nb-wave-stack > #riManageBanner {
    margin: 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  .ri-manage-page .nb-wave-stack > .rr-wrap {
    margin-top: 0 !important;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }
  .ri-manage-page .ri-pill {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 28px; padding: 2px 10px; border-radius: 999px;
    font-size: 12px; font-weight: 700;
  }
  .ri-manage-page .ri-pill.a { background: #E0EAFF; color: #1D4ED8; }
  .ri-manage-page .ri-pill.g { background: #DCFCE7; color: #15803D; }
  .ri-manage-page .ri-pill.r { background: #FEE2E2; color: #B91C1C; }
  .ri-manage-page .ri-pill.c { background: #E0F2FE; color: #0369A1; }
  .ri-manage-page #dataTableBuilder th:last-child,
  .ri-manage-page #dataTableBuilder td:last-child {
    min-width: 88px;
    white-space: nowrap;
  }
  .ri-manage-page .ri-opt { position: relative; display: inline-flex; justify-content: center; }
  .ri-manage-page .ri-opt-btn {
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px; padding: 0; border-radius: 50%;
    border: 1px solid #E2E8F0; background: #F8FAFC;
    color: #64748B; font-size: 18px; font-weight: 700;
    box-shadow: none; cursor: pointer; line-height: 1;
  }
  .ri-manage-page .ri-opt-btn:hover,
  .ri-manage-page .ri-opt.open .ri-opt-btn {
    background: #EEF4FF; border-color: #93C5FD; color: #2563EB;
  }
  .ri-opt-menu {
    display: none; position: fixed; z-index: 2000; min-width: 168px;
    padding: 6px; border-radius: 12px; border: 1px solid #D5DEEC;
    background: #fff; box-shadow: 0 12px 28px rgba(15, 40, 100, 0.16);
  }
  .ri-opt.open .ri-opt-menu { display: block; }
  .ri-opt-item {
    display: flex; align-items: center; width: 100%;
    min-height: 34px; padding: 0 10px; border: 0; border-radius: 8px;
    background: transparent; color: #1E3A8A !important;
    font: 600 13px Inter, system-ui, sans-serif; text-align: left;
    text-decoration: none !important; cursor: pointer;
  }
  .ri-opt-item:hover { background: #EEF4FF; }
  .ri-opt-item.is-warn { color: #B45309 !important; }
  .ri-opt-item.is-danger { color: #B91C1C !important; }
  .ri-opt-item.is-danger:hover { background: #FEF2F2; }
  .ri-manage-page #dataTableBuilder td { white-space: nowrap; }
  .ri-manage-page #dataTableBuilder td.small { white-space: normal; min-width: 120px; }
</style>
@endpush

@section('content')
@include('flash::message')
@can('riders_inventory_view')
@php
  $manageActions = true;
  $assignedCount = $assignments->where('status', 'assigned')->count();
  $returnedCount = $assignments->where('status', 'returned')->count();
  $lostCount = $assignments->where('status', 'lost')->count();
  $toCustomerCount = $assignments->where('status', 'returned_to_customer')->count();
  $riderCode = trim((string) ($rider->rider_id ?? $rider->id));
@endphp
<div class="rr-demo ri-demo ri-manage-page module-list">
  <div class="module-list ri-module-toolbar">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ route('RiderInventory.index') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M15 18l-6-6 6-6"/>
          </svg>
          Back
        </a>
        @can('riders_inventory_view')
        @if($assignedCount > 0)
        <a class="rl-btn" href="{{ route('RiderInventory.assignmentContractForm', $rider->id) }}" target="_blank">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
            <path d="M14 3v6h6M8 13h8M8 17h5"/>
          </svg>
          Assignment Contract
        </a>
        <a class="rl-btn" href="{{ route('RiderInventory.returnContractForm', $rider->id) }}" target="_blank">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M9 14l-4-4 4-4"/>
            <path d="M5 10h9a5 5 0 0 1 0 10h-1"/>
          </svg>
          Bulk Return
        </a>
        @endif
        @endcan
        @can('riders_inventory_create')
        <a class="rl-btn show-modal" href="javascript:void(0);"
           data-action="{{ route('RiderInventory.assignForm', $rider->id) }}"
           data-size="xl" data-title="Assign Inventory">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M12 5v14M5 12h14"/>
          </svg>
          Assign Item
        </a>
        @endcan
      </div>
    </div>
  </div>

  <div class="nb-wave-stack">
    <div class="nb-wave-banner" id="riManageBanner" aria-label="Rider inventory manage">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-package"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Inventory Manage</h2>
          <p class="nb-wave-banner__sub">{{ $riderCode }} · {{ $rider->name }}</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <div class="nb-wave-banner__stat is-info">
          <div class="nb-wave-banner__stat-value">{{ number_format($assignments->count()) }}</div>
          <div class="nb-wave-banner__stat-label">Items</div>
        </div>
        <div class="nb-wave-banner__stat">
          <div class="nb-wave-banner__stat-value">{{ number_format($assignedCount) }}</div>
          <div class="nb-wave-banner__stat-label">Assigned</div>
        </div>
        <div class="nb-wave-banner__stat is-success">
          <div class="nb-wave-banner__stat-value">{{ number_format($returnedCount) }}</div>
          <div class="nb-wave-banner__stat-label">Returned</div>
        </div>
        <div class="nb-wave-banner__stat is-danger">
          <div class="nb-wave-banner__stat-value">{{ number_format($lostCount) }}</div>
          <div class="nb-wave-banner__stat-label">Lost</div>
        </div>
        <div class="nb-wave-banner__stat is-warning">
          <div class="nb-wave-banner__stat-value">{{ number_format($toCustomerCount) }}</div>
          <div class="nb-wave-banner__stat-label">To Customer</div>
        </div>
      </div>
    </div>

    <div class="rr-wrap" id="assignmentTableWrapper">
      @include('rider_inventory.assignment_table', compact('assignments', 'rider', 'manageActions'))
    </div>
  </div>
</div>
@else
<div class="card">
  <div class="card-body">
    <h5 class="card-title">You are not authorized to access this page</h5>
  </div>
</div>
@endcan
@endsection

@push('page-scripts')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Inventory Assignment',
  'confirmText' => 'Delete this assignment? It will be moved to the Recycle Bin.',
])
<script>
(function () {
  function closeMenus(except) {
    document.querySelectorAll('.ri-opt.open').forEach(function (wrap) {
      if (wrap === except) return;
      wrap.classList.remove('open');
      var btn = wrap.querySelector('.ri-opt-btn');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function placeMenu(wrap) {
    var btn = wrap.querySelector('.ri-opt-btn');
    var menu = wrap.querySelector('.ri-opt-menu');
    if (!btn || !menu) return;
    var rect = btn.getBoundingClientRect();
    var width = Math.max(168, menu.offsetWidth || 168);
    var left = Math.min(window.innerWidth - width - 8, Math.max(8, rect.right - width));
    var top = rect.bottom + 6;
    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
    var menuRect = menu.getBoundingClientRect();
    if (menuRect.bottom > window.innerHeight - 8) {
      menu.style.top = Math.max(8, rect.top - menuRect.height - 6) + 'px';
    }
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.ri-opt-btn');
    if (btn) {
      e.preventDefault();
      var wrap = btn.closest('.ri-opt');
      var open = wrap.classList.contains('open');
      closeMenus();
      if (!open) {
        wrap.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        placeMenu(wrap);
      }
      return;
    }
    if (e.target.closest('.ri-opt-item')) {
      closeMenus();
      return;
    }
    if (!e.target.closest('.ri-opt-menu')) closeMenus();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenus();
  });
  window.addEventListener('resize', function () { closeMenus(); });
  document.addEventListener('scroll', function () { closeMenus(); }, true);
})();
</script>
@endpush
