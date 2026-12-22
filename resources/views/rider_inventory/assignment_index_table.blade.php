@php
  $favoriteIds = collect(auth()->user()->favorite_rider_ids ?? [])->map(fn ($id) => (int) $id)->all();
@endphp
<table class="table" id="dataTableBuilder">
  <thead>
    <tr>
      <th title="Rider ID">Rider ID</th>
      <th class="l" title="Name">Name</th>
      <th title="Assigned">Assigned</th>
      <th title="Returned">Returned</th>
      <th title="Lost">Lost</th>
      <th title="Last Assigned">Last Assigned</th>
      <th title="Actions">Actions</th>
    </tr>
  </thead>
  <tbody>
    @forelse($riders as $rider)
      @php
        $personCode = trim((string) ($rider->rider_id ?? $rider->id ?? ''));
        $imageName = trim((string) ($rider->image_name ?? ''));
        $photoUrl = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
          ? (storage_url('profile/' . $imageName) ?: null)
          : null;
        $initials = collect(preg_split('/\s+/', trim((string) ($rider->name ?? ''))))
          ->filter()
          ->take(2)
          ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
          ->implode('');
        $initials = $initials !== '' ? $initials : 'R';
        $isFav = in_array((int) $rider->id, $favoriteIds, true);
      @endphp
      <tr>
        <td class="ri-rider-id">{{ $personCode !== '' ? $personCode : '—' }}</td>
        <td class="l name">
          <div class="rl-nmw">
            <button type="button"
                    class="rl-star{{ $isFav ? ' on' : '' }}"
                    data-fav="{{ $rider->id }}"
                    aria-label="{{ $isFav ? 'Remove from' : 'Add to' }} favorites">★</button>
            <div class="rl-av{{ $photoUrl ? ' has-img' : '' }}" data-ini="{{ $initials }}">
              <span class="rl-av-ini">{{ $initials }}</span>
              @if($photoUrl)
                <img src="{{ $photoUrl }}" alt="" loading="lazy"
                     onload="this.parentElement.classList.add('has-img')"
                     onerror="this.remove()">
              @endif
            </div>
            <a href="javascript:void(0);"
               class="emp-name-link show-modal-right"
               data-action="{{ route('RiderInventory.show', $rider->id) }}"
               data-size="xl"
               data-title="{{ $rider->name }} inventory"
               data-hv-id="{{ $personCode }}"
               data-hv-name="{{ $rider->name }}"
               data-hv-photo="{{ $photoUrl ?? '' }}"
               data-hv-initials="{{ $initials }}">{{ $rider->name }}</a>
          </div>
        </td>
        <td><span class="ri-pill a">{{ (int) ($rider->assigned_count ?? 0) }}</span></td>
        <td><span class="ri-pill g">{{ (int) ($rider->returned_count ?? 0) }}</span></td>
        <td><span class="ri-pill r">{{ (int) ($rider->lost_count ?? 0) }}</span></td>
        <td>
          {{ $rider->last_assigned_date ? \Carbon\Carbon::parse($rider->last_assigned_date)->format('Y-m-d') : '—' }}
        </td>
        <td>
          @can('riders_inventory_view')
          <a href="{{ route('rider.inventory', $rider->id) }}" class="ri-manage">
            <i class="ti ti-package"></i> Manage
          </a>
          @endcan
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="7" class="text-center text-muted py-4">No riders with inventory assignments found.</td>
      </tr>
    @endforelse
  </tbody>
</table>
