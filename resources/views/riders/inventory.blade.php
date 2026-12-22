@extends('riders.view')
@push('third_party_stylesheets')
<style>
  .rider-inv-item {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-weight: 600;
    color: #0F1E36;
    text-align: left;
  }
  .rider-inv-item i.ic {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #EFF6FF;
    color: #3B7BE6;
    font-size: 16px;
    flex: 0 0 30px;
  }
  .rider-inv-detail {
    text-align: left;
    line-height: 1.25;
  }
  .rider-inv-detail .main {
    font-weight: 700;
    color: #2563EB;
  }
  .rider-inv-detail .main.is-plain {
    color: #0F1E36;
    font-weight: 600;
  }
  .rider-inv-detail small {
    display: block;
    color: #8A97AD;
    font-size: 11.5px;
    font-weight: 500;
    margin-top: 2px;
  }
  .rider-inv-date {
    font-weight: 600;
    color: #0F1E36;
  }
  #rider-inventory-card .rider-mbar {
    flex-wrap: nowrap;
    padding-left: 0;
    padding-right: 0;
    margin: 0 14px;
  }
  #rider-inventory-card .rider-acts {
    flex-wrap: nowrap;
  }
  #rider-inventory-card .rider-btn:hover,
  #rider-inventory-card .rider-btn:hover > i,
  #rider-inventory-card .rider-btn:hover > .ti,
  #rider-inventory-card .rider-btn:hover > .fa,
  #rider-inventory-card .rider-btn:hover > .fas,
  #rider-inventory-card .rider-btn:hover > i::before,
  #rider-inventory-card .rider-btn:hover > .ti::before,
  #rider-inventory-card .rider-btn:hover > .fa::before,
  #rider-inventory-card .rider-btn:hover > .fas::before {
    color: #1e3a8a !important;
  }
  #rider-inventory-card .rider-btn:hover,
  #rider-inventory-card a.rider-btn:hover,
  #rider-inventory-card button.rider-btn:hover {
    background: #eaf2ff !important;
    border-color: #93C5FD !important;
    box-shadow: none;
    transform: none;
  }
  #rider-inventory-card .ri-opt { position: relative; display: inline-flex; justify-content: center; }
  #rider-inventory-card .ri-opt-btn {
    display: inline-flex; align-items: center; justify-content: center;
    width: 34px; height: 34px; padding: 0; border-radius: 50%;
    border: 1px solid #E2E8F0; background: #F8FAFC;
    color: #64748B; font-size: 16px; font-weight: 700;
    letter-spacing: 1px; cursor: pointer; line-height: 1;
  }
  #rider-inventory-card .ri-opt-btn:hover,
  #rider-inventory-card .ri-opt.open .ri-opt-btn {
    background: #EFF6FF; border-color: #93C5FD; color: #2563EB;
  }
  .ri-inv-opt-menu {
    display: none; position: fixed; z-index: 2000; min-width: 170px;
    padding: 8px; border-radius: 14px; border: 1px solid #DBE7FB;
    background: #fff; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.2);
  }
  .ri-opt.open .ri-inv-opt-menu { display: block; }
  .ri-inv-opt-menu .ri-opt-item {
    display: block; width: 100%;
    border: 0; border-radius: 8px; background: transparent;
    color: #1E3A8A !important; font: 600 13px Inter, system-ui, sans-serif;
    text-align: left; text-decoration: none !important; cursor: pointer;
    padding: 9px 12px;
  }
  .ri-inv-opt-menu .ri-opt-item:hover { background: #EFF6FF; }
  .ri-inv-opt-menu .ri-opt-item.is-warn { color: #B45309 !important; }
  .ri-inv-opt-menu .ri-opt-item.is-danger { color: #B91C1C !important; }
  @media (max-width: 1180px) {
    #rider-inventory-card .rider-mbar,
    #rider-inventory-card .rider-acts { flex-wrap: wrap; }
  }
  @media print {
    .rider-mbar .rider-acts,
    .rider-view-nav-wrap,
    .layout-menu,
    .layout-navbar,
    .entity-view-card,
    #rider-inventory-card .ri-act-col { display: none !important; }
    .rider-prof.rider-view-layout { display: block !important; }
    .rider-mcard { box-shadow: none !important; }
  }
</style>
@endpush
@section('page_content')
@php
    $assignedItems = $assignedItems ?? [
        'bike' => null,
        'fuel_card' => null,
        'sim_card' => null,
    ];
    $customerInventoryRows = $customerInventoryRows ?? [];
    $assignedAssets = [
        [
            'type' => 'Bike',
            'kind' => 'bike',
            'icon' => 'ti ti-motorbike',
            'item' => $assignedItems['bike'] ?? null,
            'link' => true,
        ],
        [
            'type' => 'Fuel Card',
            'kind' => 'fuel',
            'icon' => 'ti ti-gas-station',
            'item' => $assignedItems['fuel_card'] ?? null,
            'link' => true,
        ],
        [
            'type' => 'Sim Card',
            'kind' => 'sim',
            'icon' => 'ti ti-device-mobile',
            'item' => $assignedItems['sim_card'] ?? null,
            'link' => true,
        ],
    ];
    foreach ($customerInventoryRows as $inventoryRow) {
        $typeName = (string) ($inventoryRow['type'] ?? 'Inventory Item');
        $typeLower = strtolower($typeName);
        $icon = match (true) {
            str_contains($typeLower, 'helmet') => 'ti ti-motorbike',
            str_contains($typeLower, 'shirt') || str_contains($typeLower, 't-shirt') => 'ti ti-shirt',
            str_contains($typeLower, 'trouser') || str_contains($typeLower, 'pant') => 'ti ti-hanger',
            str_contains($typeLower, 'kit') || str_contains($typeLower, 'safety') => 'ti ti-briefcase',
            default => 'ti ti-package',
        };
        $assignedAssets[] = array_merge($inventoryRow, [
            'kind' => 'uni',
            'icon' => $icon,
            'link' => false,
        ]);
    }

    $visibleAssets = collect($assignedAssets)->filter(function ($asset) {
        $item = $asset['item'] ?? null;
        if (empty($item)) {
            return false;
        }
        $status = strtolower(trim((string) ($item['status'] ?? '')));
        return ! in_array($status, ['returned', 'returned to customer'], true);
    })->values();

    $assignedCount = $visibleAssets->count();
    $itemsValue = $visibleAssets->sum(function ($a) {
        $item = $a['item'] ?? [];
        if (isset($item['value'])) {
            return (float) $item['value'];
        }
        if (isset($item['total'])) {
            return (float) $item['total'];
        }
        if (! empty($item['label']) && preg_match('/Value:\s*([\d,.]+)/i', (string) $item['label'], $m)) {
            return (float) str_replace(',', '', $m[1]);
        }
        return 0.0;
    });
    $hasAssignedUniform = collect($customerInventoryRows)->contains(function ($row) {
        return strtolower(trim((string) (($row['item']['status'] ?? '')))) === 'assigned';
    });
@endphp

<div class="card rider-mcard mb-3" id="rider-inventory-card">
    <div class="rider-mhdr">
        <div class="rider-hic"><i class="ti ti-package"></i></div>
        <div class="rider-htt">
            <b>Assigned Assets</b>
            <span>Bike, SIM, fuel card &amp; uniform items with this rider</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#3B82F6"><b>{{ $assignedCount }}</b><em>Assigned</em></span>
            <span class="rider-stat" style="--c:#059669"><b>{{ number_format($itemsValue, 2) }}</b><em>Items value</em></span>
        </div>
    </div>

    <div class="rider-mbar">
        @if(!empty($lastCustomerName))
        <span class="rider-pill-lc">Last customer: <b>{{ $lastCustomerName }}</b></span>
        @else
        <span class="rider-pill-lc">Last customer: <b>—</b></span>
        @endif
        <div class="rider-acts">
            @isset($rider)
            @can('riders_inventory_create')
            <a href="javascript:void(0);" class="rider-btn show-modal"
                data-action="{{ route('RiderInventory.assignForm', $rider->id) }}"
                data-size="xl" data-title="Assign Inventory">
                <i class="ti ti-plus"></i>Assign Item
            </a>
            @endcan
            @if($hasAssignedUniform && user_can('riderinventory_contract_print'))
            <a href="{{ route('RiderInventory.assignmentContractForm', $rider->id) }}" class="rider-btn">
                <i class="ti ti-file-text"></i>Assignment Contract
            </a>
            <a href="{{ route('RiderInventory.returnContractForm', $rider->id) }}" class="rider-btn">
                <i class="ti ti-arrow-back-up"></i>Bulk Return
            </a>
            @endif
            @endisset
            <button type="button" class="rider-btn" data-rider-print data-print-root=".rider-mcard" data-print-title="Rider Inventory">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root=".rider-mcard" data-print-title="Rider Inventory">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
            @isset($rider)
            <a href="{{ route('RiderInventory.clearanceCertificate', $rider->id) }}"
                class="rider-btn"
                target="_blank">
                <i class="ti ti-certificate"></i>Clearance
            </a>
            @endisset
        </div>
    </div>

    <div class="rider-mbody">
        <div class="rider-tw table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Details</th>
                        <th>Assign Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <th class="ri-act-col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($visibleAssets as $asset)
                        @php
                            $item = $asset['item'];
                            $statusLabel = trim((string) ($item['status'] ?? 'Assigned'));
                            $pillClass = match (strtolower($statusLabel)) {
                                'assigned', 'active', '1' => 'p-blue',
                                'returned', 'return' => 'p-green',
                                'returned to customer' => 'p-cyan',
                                'lost', 'inactive', '0', 'absconded', 'theft', 'total loss', 'accident' => 'p-red',
                                'vacation', 'impound', 'express garage' => 'p-orange',
                                default => 'p-grey',
                            };
                            $isLink = !empty($asset['link']) && !empty($item['url']);
                            $mainLabel = ($asset['prefix'] ?? '') . ($item['label'] ?? '');
                            $kind = $asset['kind'] ?? 'uni';
                            $recordId = (int) ($item['id'] ?? $item['assignment_id'] ?? 0);
                            $isAssigned = strtolower($statusLabel) === 'assigned';
                            $actions = [];
                            if ($isAssigned && $recordId > 0) {
                                if ($kind === 'uni') {
                                    if (auth()->user()->can('riders_inventory_edit')) {
                                        $actions[] = ['label' => 'Edit', 'class' => 'show-modal', 'size' => 'md', 'title' => 'Edit Inventory Assignment', 'url' => route('RiderInventory.editForm', $recordId)];
                                        $actions[] = ['label' => 'Return', 'class' => 'show-modal is-warn', 'size' => 'md', 'title' => 'Return Inventory Item', 'url' => route('RiderInventory.returnForm', $recordId)];
                                        $actions[] = ['label' => 'Lost', 'class' => 'show-modal is-danger', 'size' => 'md', 'title' => 'Mark as Lost', 'url' => route('RiderInventory.lostForm', $recordId)];
                                    }
                                    if (auth()->user()->can('riders_inventory_delete')) {
                                        $actions[] = ['label' => 'Delete', 'class' => 'is-danger', 'delete' => route('RiderInventory.destroyAssignment', $recordId)];
                                    }
                                } elseif ($kind === 'fuel') {
                                    if (auth()->user()->can('fuel_cards_card_edit')) {
                                        $actions[] = ['label' => 'Edit', 'class' => 'show-modal', 'size' => 'lg', 'title' => 'Update Card Details', 'url' => route('fuelCards.edit', $recordId)];
                                    }
                                    if (auth()->user()->can('fuel_cards_assign_create') || auth()->user()->can('fuel_cards_assign_edit')) {
                                        $actions[] = ['label' => 'Return', 'class' => 'show-modal is-warn', 'size' => 'lg', 'title' => 'Return Fuel Card', 'url' => route('fuelCards.return', $recordId)];
                                    }
                                    if (auth()->user()->can('fuel_cards_card_edit')) {
                                        $actions[] = ['label' => 'Lost', 'class' => 'show-modal is-danger', 'size' => 'xl', 'title' => 'Charge Rider For Lost Card', 'url' => route('fuelCards.chargeLost', $recordId)];
                                    }
                                } elseif ($kind === 'sim') {
                                    if (auth()->user()->can('sims_sim_edit')) {
                                        $actions[] = ['label' => 'Edit', 'class' => 'show-modal', 'size' => 'lg', 'title' => 'Edit Sim', 'url' => route('sims.edit', $recordId)];
                                    }
                                    if (auth()->user()->can('sims_assign_create')) {
                                        $actions[] = ['label' => 'Return', 'class' => 'show-modal is-warn', 'size' => 'md', 'title' => 'Return Sim', 'url' => route('sims.return', $recordId)];
                                    }
                                    if (auth()->user()->can('sims_sim_edit')) {
                                        $actions[] = ['label' => 'Lost', 'class' => 'show-modal is-danger', 'size' => 'xl', 'title' => 'Charge Holder For Lost SIM', 'url' => route('sims.chargeLost', $recordId)];
                                    }
                                } elseif ($kind === 'bike') {
                                    if (auth()->user()->can('bikes_bike_edit')) {
                                        $actions[] = ['label' => 'Edit', 'class' => '', 'href' => route('bikes.edit', $recordId)];
                                    }
                                    if (auth()->user()->can('bikes_assign_create') || auth()->user()->can('bikes_assign_edit')) {
                                        $actions[] = ['label' => 'Return', 'class' => 'show-modal is-warn', 'size' => 'xl', 'title' => 'Assigned Rider Details', 'url' => route('bikes.assignrider', $recordId)];
                                        $actions[] = ['label' => 'Lost', 'class' => 'show-modal is-danger', 'size' => 'xl', 'title' => 'Assigned Rider Details', 'url' => route('bikes.assignrider', $recordId) . '?status=Total%20Loss'];
                                    }
                                }
                            }
                        @endphp
                        <tr>
                            <td class="text-start">
                                <span class="rider-inv-item">
                                    <i class="ic {{ $asset['icon'] ?? 'ti ti-package' }}"></i>
                                    {{ $asset['type'] }}
                                </span>
                            </td>
                            <td class="text-start">
                                <div class="rider-inv-detail">
                                    @if($isLink)
                                        <a class="main" href="{{ $item['url'] }}" target="_blank" rel="noopener">{{ $mainLabel }}</a>
                                    @else
                                        <span class="main is-plain">{{ $mainLabel }}</span>
                                    @endif
                                    @if(!empty($item['meta']))
                                        <small>{{ $item['meta'] }}</small>
                                    @endif
                                </div>
                            </td>
                            <td><span class="rider-inv-date">{{ $item['assign_date'] ?? '' }}</span></td>
                            <td>{{ $item['return_date'] ?? '' }}</td>
                            <td>
                                <span class="rider-pill {{ $pillClass }}" style="min-width:110px">{{ $statusLabel }}</span>
                            </td>
                            <td class="ri-act-col">
                                @if($actions)
                                <div class="ri-opt">
                                    <button type="button" class="ri-opt-btn" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $asset['type'] }}">•••</button>
                                    <div class="ri-inv-opt-menu" role="menu">
                                        @foreach($actions as $action)
                                            @if(!empty($action['delete']))
                                            <button type="button" role="menuitem" class="ri-opt-item is-danger" onclick='confirmDelete(@json($action['delete']))'>Delete</button>
                                            @elseif(!empty($action['href']))
                                            <a role="menuitem" class="ri-opt-item" href="{{ $action['href'] }}">{{ $action['label'] }}</a>
                                            @else
                                            <a role="menuitem" href="javascript:void(0);" class="ri-opt-item {{ $action['class'] }}"
                                                data-action="{{ $action['url'] }}"
                                                data-size="{{ $action['size'] }}"
                                                data-title="{{ $action['title'] }}">{{ $action['label'] }}</a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                                @else
                                —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No assets currently assigned to this rider.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('page-scripts')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Inventory Assignment',
  'confirmText' => 'Delete this assignment? It will be moved to the Recycle Bin.',
])
<script>
(function () {
  function closeMenus(except) {
    document.querySelectorAll('#rider-inventory-card .ri-opt.open').forEach(function (wrap) {
      if (wrap === except) return;
      wrap.classList.remove('open');
      var btn = wrap.querySelector('.ri-opt-btn');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }
  function placeMenu(wrap) {
    var btn = wrap.querySelector('.ri-opt-btn');
    var menu = wrap.querySelector('.ri-inv-opt-menu');
    if (!btn || !menu) return;
    var rect = btn.getBoundingClientRect();
    var width = Math.max(170, menu.offsetWidth || 170);
    var left = Math.min(window.innerWidth - width - 8, Math.max(8, rect.right - width));
    menu.style.left = left + 'px';
    menu.style.top = (rect.bottom + 4) + 'px';
    var menuRect = menu.getBoundingClientRect();
    if (menuRect.bottom > window.innerHeight - 8) {
      menu.style.top = Math.max(8, rect.top - menuRect.height - 4) + 'px';
    }
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('#rider-inventory-card .ri-opt-btn');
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
    if (e.target.closest('.ri-inv-opt-menu .ri-opt-item')) {
      closeMenus();
      return;
    }
    if (!e.target.closest('.ri-inv-opt-menu')) closeMenus();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenus();
  });
  window.addEventListener('resize', function () { closeMenus(); });
  document.addEventListener('scroll', function () { closeMenus(); }, true);
})();
</script>
@endpush
