@php
    $manageActions = false;
    $assignedCount = $assignments->where('status', 'assigned')->count();
    $returnedCount = $assignments->where('status', 'returned')->count();
    $lostCount = $assignments->where('status', 'lost')->count();
    $toCustomerCount = $assignments->where('status', 'returned_to_customer')->count();
    $riderCode = trim((string) ($rider->rider_id ?? $rider->id));
@endphp
<style>
  .ri-side-panel {
    min-height: 100%;
    padding: 16px;
    background: #F7F7F9;
    box-sizing: border-box;
  }
  .ri-side-panel .ri-module-toolbar { margin-bottom: 0; }
  .ri-side-panel .ri-module-toolbar + .nb-wave-stack { margin-top: 14px !important; }
  .ri-side-panel .nb-wave-stack > .nb-wave-banner {
    margin: 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  .ri-side-panel .nb-wave-stack > .rr-wrap {
    margin-top: 0 !important;
    border-top: 0;
    border-radius: 0 0 12px 12px;
    max-height: calc(100vh - 210px);
  }
  .ri-side-panel .ri-pill {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 28px; padding: 2px 10px; border-radius: 999px;
    font-size: 12px; font-weight: 700;
  }
  .ri-side-panel .ri-pill.a { background: #E0EAFF; color: #1D4ED8; }
  .ri-side-panel .ri-pill.g { background: #DCFCE7; color: #15803D; }
  .ri-side-panel .ri-pill.r { background: #FEE2E2; color: #B91C1C; }
  .ri-side-panel .ri-pill.c { background: #E0F2FE; color: #0369A1; }
  .ri-side-panel #dataTableBuilder td { white-space: nowrap; }
  .ri-side-panel #dataTableBuilder td.small { white-space: normal; min-width: 120px; }
  .ri-side-panel .nb-wave-banner__stat { cursor: default; }
  .ri-side-panel .nb-wave-banner__brand { flex: 1 1 240px; min-width: 0; }
  .ri-side-panel .nb-wave-banner__title {
    white-space: normal;
    overflow-wrap: anywhere;
  }
</style>
<div class="rr-demo ri-demo ri-side-panel module-list">
  <div class="module-list ri-module-toolbar">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <button type="button" class="rl-btn" onclick="closeRightSideModal()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M15 18l-6-6 6-6"/>
          </svg>
          Close
        </button>
        @can('riders_inventory_view')
        <a class="rl-btn" href="{{ route('RiderInventory.show', $rider->id) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            <path d="M3.3 7 12 12l8.7-5M12 22V12"/>
          </svg>
          Manage
        </a>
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
    <div class="nb-wave-banner" id="riSideBanner" aria-label="Rider inventory">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-package"></i></div>
        <div>
          <h2 class="nb-wave-banner__title" title="{{ $rider->name }}">{{ $rider->name }}</h2>
          <p class="nb-wave-banner__sub">{{ $riderCode }} · Inventory</p>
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
<script>
  if (window.NbWaveBanner && typeof window.NbWaveBanner.refresh === 'function') {
    window.NbWaveBanner.refresh(document.getElementById('rightSideModalBody') || document);
  }
</script>
