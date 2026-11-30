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
  @media print {
    .rider-mbar .rider-acts,
    .rider-view-nav-wrap,
    .layout-menu,
    .layout-navbar,
    .entity-view-card { display: none !important; }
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
            'icon' => 'ti ti-motorbike',
            'item' => $assignedItems['bike'] ?? null,
            'link' => true,
        ],
        [
            'type' => 'Fuel Card',
            'icon' => 'ti ti-gas-station',
            'item' => $assignedItems['fuel_card'] ?? null,
            'link' => true,
        ],
        [
            'type' => 'Sim Card',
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
            'icon' => $icon,
            'link' => false,
        ]);
    }

    // Demo shows only assets that are currently with the rider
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
        // Parse "Qty: 1 · Value: 50.00"
        if (! empty($item['label']) && preg_match('/Value:\s*([\d,.]+)/i', (string) $item['label'], $m)) {
            return (float) str_replace(',', '', $m[1]);
        }
        return 0.0;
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
            <button type="button" class="rider-btn" data-rider-print data-print-root=".rider-mcard" data-print-title="Rider Inventory">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root=".rider-mcard" data-print-title="Rider Inventory">
                <i class="ti ti-file-type-pdf"></i>PDF
            </button>
            @isset($rider)
            <a href="{{ route('RiderInventory.clearanceCertificate', $rider->id) }}"
                class="rider-btn green"
                target="_blank">
                <i class="ti ti-certificate"></i>Clearance Certificate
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No assets currently assigned to this rider.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
