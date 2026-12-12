@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $vf = static fn (string $f): bool => field_visible('asset', $f);
  $colCount = 2; // book value + actions always shown
  if ($vf('asset_code')) $colCount++;
  if ($vf('name')) $colCount++;
  if ($vf('category_id')) $colCount++;
  if ($vf('acquisition_date')) $colCount++;
  if ($vf('acquisition_cost')) $colCount++;
  if ($vf('status')) $colCount++;
@endphp
<table class="docs-table" id="dataTableBuilder">
  <thead>
    <tr>
      @if($vf('asset_code'))<th>Code</th>@endif
      @if($vf('name'))<th>Name</th>@endif
      @if($vf('category_id'))<th>Category</th>@endif
      @if($vf('acquisition_date'))<th>Acquisition Date</th>@endif
      @if($vf('acquisition_cost'))<th>Cost</th>@endif
      <th>Book Value</th>
      @if($vf('status'))<th>Status</th>@endif
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    @forelse($data as $asset)
      @php
        $lastPostedOrSkipped = $asset->depreciationSchedules
          ->whereIn('status', ['posted', 'skipped'])
          ->last();
        $bookValue = $lastPostedOrSkipped
          ? (float) $asset->acquisition_cost - (float) $lastPostedOrSkipped->accumulated_depreciation
          : (float) $asset->acquisition_cost;
        $statusClass = match ($asset->status) {
          'active' => 'is-ok',
          'draft' => 'is-waiting',
          'fully_depreciated' => 'is-info',
          default => 'is-muted',
        };
        $statusLabel = match ($asset->status) {
          'draft' => 'Draft',
          'active' => 'Active',
          'fully_depreciated' => 'Fully Depreciated',
          'disposed' => 'Disposed',
          default => ucfirst((string) $asset->status),
        };
      @endphp
      <tr data-id="{{ $asset->id }}">
        @if($vf('asset_code'))
          <td>
            <a href="javascript:void(0);" class="asset-code show-modal-right" data-size="xl" data-title="Asset Details" data-action="{{ route('fixed-assets.show', $asset->id) }}">
              {{ $asset->asset_code }}
            </a>
          </td>
        @endif
        @if($vf('name'))
          <td class="docs-name">
            @if($asset->bike_id)
              <a href="{{ route('bikes.show', ['company_slug' => $__companySlug, 'bike' => $asset->bike_id]) }}" target="_blank" rel="noopener">
                <b>{{ $asset->name }}</b>
              </a>
              <small>Linked vehicle</small>
            @else
              <b>{{ $asset->name }}</b>
              @if($asset->serial_number)
                <small>SN {{ $asset->serial_number }}</small>
              @endif
            @endif
          </td>
        @endif
        @if($vf('category_id'))
          <td><span class="asset-mod">{{ $asset->category?->name ?: '—' }}</span></td>
        @endif
        @if($vf('acquisition_date'))
          <td>{{ $asset->acquisition_date?->format('d M Y') ?: '—' }}</td>
        @endif
        @if($vf('acquisition_cost'))
          <td class="docs-num">{{ number_format((float) $asset->acquisition_cost, 2) }}</td>
        @endif
        <td class="docs-num">{{ number_format((float) $bookValue, 2) }}</td>
        @if($vf('status'))
          <td><span class="docs-st {{ $statusClass }}">{{ $statusLabel }}</span></td>
        @endif
        <td>
          <div class="docs-actions">
            <a class="rl-btn icon show-modal-right" href="javascript:void(0);" data-size="xl" data-title="Asset Details" data-action="{{ route('fixed-assets.show', $asset->id) }}" title="View" aria-label="View">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </a>
            @can('assets_edit')
            <a class="rl-btn show-modal" href="javascript:void(0);" data-size="xl" data-title="Edit Asset" data-action="{{ route('fixed-assets.edit', $asset->id) }}">Edit</a>
            @endcan
            <div class="dropdown">
              <button class="rl-btn icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions" aria-label="More actions">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                </svg>
              </button>
              <div class="dropdown-menu dropdown-menu-end">
                @include('layouts.partials.module_contract_action', [
                  'module' => 'assets',
                  'recordId' => $asset->id,
                ])
                <a class="dropdown-item show-modal-right" href="javascript:void(0);" data-size="xl" data-title="Asset Details" data-action="{{ route('fixed-assets.show', $asset->id) }}">
                  <i class="ti ti-eye me-1"></i> View
                </a>
                @can('assets_edit')
                <a class="dropdown-item show-modal" href="javascript:void(0);" data-size="xl" data-title="Edit Asset" data-action="{{ route('fixed-assets.edit', $asset->id) }}">
                  <i class="ti ti-edit me-1"></i> Edit
                </a>
                @endcan
                @can('assets_delete')
                <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmDelete('{{ route('fixed-assets.delete', $asset->id) }}')">
                  <i class="ti ti-trash me-1"></i> Delete
                </a>
                @endcan
              </div>
            </div>
          </div>
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="{{ $colCount }}" class="docs-empty">No fixed assets found.</td>
      </tr>
    @endforelse
  </tbody>
</table>
@include('delete_requests._pending_table_script', ['items' => $data])
