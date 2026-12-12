<table class="docs-table">
  <thead>
    <tr>
      <th>Name</th>
      <th>Method</th>
      <th>Frequency</th>
      <th>Useful Life</th>
      <th>Salvage %</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    @forelse($categories as $category)
      <tr>
        <td class="docs-name">
          <b>{{ $category->name }}</b>
          @if($category->code)
            <small>{{ $category->code }}</small>
          @elseif($category->description)
            <small>{{ \Illuminate\Support\Str::limit($category->description, 60) }}</small>
          @endif
        </td>
        <td>{{ \App\Models\AssetCategory::depreciationMethods()[$category->depreciation_method] ?? $category->depreciation_method }}</td>
        <td>{{ \App\Models\AssetCategory::depreciationFrequencies()[$category->depreciation_frequency ?? 'monthly'] ?? $category->depreciation_frequency }}</td>
        <td>{{ $category->useful_life_months }} months</td>
        <td>{{ number_format((float) $category->salvage_value_percent, 2) }}%</td>
        <td>
          <span class="docs-st {{ $category->is_active ? 'is-ok' : 'is-waiting' }}">
            {{ $category->is_active ? 'Active' : 'Inactive' }}
          </span>
        </td>
        <td>
          <div class="docs-actions">
            @can('assets_edit')
            <a class="rl-btn show-modal" href="javascript:void(0);" data-size="lg" data-title="Edit Category" data-action="{{ route('asset-categories.edit', $category->id) }}">Edit</a>
            @endcan
            <div class="dropdown">
              <button class="rl-btn icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More actions" aria-label="More actions">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>
                </svg>
              </button>
              <div class="dropdown-menu dropdown-menu-end">
                @can('assets_edit')
                <a class="dropdown-item show-modal" href="javascript:void(0);" data-size="lg" data-title="Edit Category" data-action="{{ route('asset-categories.edit', $category->id) }}">
                  <i class="ti ti-edit me-1"></i> Edit
                </a>
                @endcan
                @can('assets_delete')
                @unless($category->isSystemLocked())
                <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmDelete('{{ route('asset-categories.delete', $category->id) }}')">
                  <i class="ti ti-trash me-1"></i> Delete
                </a>
                @endunless
                @endcan
              </div>
            </div>
          </div>
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="7" class="docs-empty">No asset categories yet.</td>
      </tr>
    @endforelse
  </tbody>
</table>
