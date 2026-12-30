@php
$favoriteIds = collect(auth()->user()->favorite_rider_ids ?? [])->map(fn ($id) => (int) $id)->all();
$rosterDutyByRider = $rosterDutyByRider ?? [];
$rosterShiftsByRider = $rosterShiftsByRider ?? [];
$manual = $liveManualService ?? app(\App\Services\RiderActivities\LiveManualUpdateService::class);
$dubaiNow = $dubaiNow ?? \App\Support\AppTimezone::now(\App\Support\AppTimezone::forCompany((int) (\App\Support\CompanyContext::id() ?? 0) ?: null));
$todayYmd = $dubaiNow->toDateString();
$canEditManual = $canEditManual ?? auth()->user()?->can('riders_live_activities_create');
@endphp
<table class="table table-striped dataTable no-footer la-table" id="dataTableBuilder">
   <thead class="text-center">
      <tr role="row">
         <th title="Date">Date</th>
         <th title="Name" class="text-left">Name</th>
         <th title="Fleet Supr">Fleet Supr</th>
         <th title="Project">Project</th>
         <th title="Status">Status</th>
         <th title="Today Duty" style="width:130px;min-width:130px">Today Duty</th>
         <th title="Attendance" style="width:200px;min-width:200px;max-width:200px">Attendance</th>
      </tr>
   </thead>
   <tbody>
      @foreach($data as $r)
      @php
         $rider = $r->rider ?? null;
         $hours = (float) ($r->login_hr ?? 0);
         $date = \Carbon\Carbon::parse($r->date);
         $rowYmd = $date->toDateString();
         $rowTz = $rider
            ? \App\Support\AppTimezone::forRiderDuty($rider)
            : \App\Support\AppTimezone::FALLBACK;
         $rowNow = \App\Support\AppTimezone::now($rowTz);
         $rowIsToday = $rowYmd === $rowNow->toDateString() || $rowYmd === $todayYmd;
         $dutyMeta = $rider
            ? ($rosterDutyByRider[(int) $rider->id] ?? ['value' => null, 'has_roster' => false, 'label' => '—'])
            : ['value' => null, 'has_roster' => false, 'label' => '—'];
         $rosterShifts = $rider ? ($rosterShiftsByRider[(int) $rider->id] ?? []) : [];
         $resolved = $manual->resolve($r, $dutyMeta, $rosterShifts, $rowNow, $rowIsToday, $rowTz);
         $viewable = (bool) $rider;
         $editable = $canEditManual && $rowIsToday && $rider;
      @endphp
      <tr class="text-center"
         data-delivered="{{ $r->delivered_orders ?? 0 }}"
         data-rejected="{{ $r->rejected_orders ?? 0 }}"
         data-hours="{{ $hours }}"
         data-ontime="{{ $r->ontime_orders_percentage ?? 0 }}"
         data-valid="{{ $hours > 0 ? 1 : 0 }}"
         data-invalid="0"
         data-off="{{ $hours > 0 ? 0 : 1 }}"
         data-rider-db-id="{{ $rider->id ?? $r->rider_id ?? '' }}"
         data-row-date="{{ $rowYmd }}"
         data-lmu-online="{{ $resolved['live_status'] === 'online' ? '1' : '0' }}"
         data-lmu-online-min="{{ $resolved['online_minutes'] }}"
         data-lmu-online-saved="{{ $resolved['online_saved_at'] ?? '' }}"
         data-lmu-sched="{{ $resolved['scheduled_hours'] }}"
         data-lmu-status="{{ $resolved['status'] }}"
         data-has-manual="{{ !empty($resolved['has_manual']) ? '1' : '0' }}"
         data-lmu-editable="{{ $editable ? '1' : '0' }}">
         @if($viewable)
         <script type="application/json" class="lmu-row-payload">{!! json_encode([
            'rider_id' => (int) $rider->id,
            'name' => $rider->name,
            'date' => $rowYmd,
            'resolved' => $resolved,
         ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!}</script>
         @endif
         <td class="ra-date">
            <span>{{ $date->format('d M Y') }}</span>
            <small>{{ $date->format('l') }}</small>
         </td>
         <td class="text-left name">
            @php
              $initials = collect(preg_split('/\s+/', trim((string) ($rider->name ?? ''))))
                ->filter()
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('');
              $initials = $initials !== '' ? $initials : 'R';
              $imageName = trim((string) ($rider->image_name ?? ''));
              $photoUrl = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
                ? (storage_url('profile/' . $imageName) ?: null)
                : null;
              $personCode = trim((string) ($rider->rider_id ?? $r->d_rider_id ?? ''));
              $isFav = $rider && in_array((int) $rider->id, $favoriteIds, true);
            @endphp
            @if($rider)
            <div class="ra-nmw">
              <button type="button"
                      class="rl-star{{ $isFav ? ' on' : '' }}"
                      data-fav="{{ $rider->id }}"
                      aria-label="{{ $isFav ? 'Remove from' : 'Add to' }} favorites">★</button>
              <div class="ra-av{{ $photoUrl ? ' has-img' : '' }}" data-ini="{{ $initials }}">
                <span class="ra-av-ini">{{ $initials }}</span>
                @if($photoUrl)
                  <img src="{{ $photoUrl }}" alt="" loading="lazy"
                       onload="this.parentElement.classList.add('has-img')"
                       onerror="this.remove()">
                @endif
              </div>
              <a class="emp-name-link la-nm"
                 href="{{ route('rider.activities', $r->rider_id) }}"
                 target="_blank"
                 rel="noopener noreferrer"
                 data-hv-id="{{ $personCode }}"
                 data-hv-name="{{ $rider->name }}"
                 data-hv-photo="{{ $photoUrl ?? '' }}"
                 data-hv-initials="{{ $initials }}">
                <span class="la-nm-name">{{ $rider->name }}</span>
                @if($personCode !== '')
                  <small class="la-nm-id">{{ $personCode }}</small>
                @endif
              </a>
            </div>
            @elseif($personCode !== '')
              {{ $personCode }}
            @else
            -
            @endif
         </td>
         <td>{{ $rider->fleet_supervisor ?? '-' }}</td>
         <td>
            @php
              $liveProjectName = \App\Support\RiderActivityProject::nameForActivity($r);
              if ($liveProjectName === '-' && $rider) {
                $liveProjectName = optional($rider->customer)->name ?? '-';
              }
            @endphp
            {{ $liveProjectName }}
         </td>
         @php
         $statusDisplay = $rider
            ? \App\Models\Riders::currentStatusDisplay($rider)
            : ['label' => 'Inactive', 'badge' => 'bg-label-secondary'];
         $statusText = $statusDisplay['label'] ?? 'Inactive';
         $statusClass = preg_replace('/\s+/', '', $statusText) ?: 'Inactive';
         $statusDaysInfo = $rider
            ? \App\Models\Riders::resolveEmploymentStatusDays($rider)
            : ['days' => null, 'changed_at' => null];
         $statusDaysTitle = !empty($statusDaysInfo['changed_at'])
            ? 'Status changed on ' . \Carbon\Carbon::parse($statusDaysInfo['changed_at'])->format('d M Y')
            : 'Days in current status';
         @endphp
         <td class="text-center">
            <div class="ra-st">
               <span class="{{ $statusClass }}">{{ $statusText }}</span>
               @if($statusDaysInfo['days'] !== null)
               <small title="{{ $statusDaysTitle }}">{{ (int) $statusDaysInfo['days'] }} {{ (int) $statusDaysInfo['days'] === 1 ? 'day' : 'days' }}</small>
               @endif
            </div>
         </td>
         <td class="lax-duty{{ $viewable ? ' lmu-open' : '' }}"
             @if($viewable) data-lmu-open="1" data-lmu-editable="{{ $editable ? '1' : '0' }}" @endif>
            {!! $manual->dutyHtml($resolved) !!}
         </td>
         <td class="lax-att-cell{{ $viewable ? ' lmu-open' : '' }}"
             @if($viewable) data-lmu-open="1" data-lmu-editable="{{ $editable ? '1' : '0' }}" @endif
             style="width:200px;min-width:200px;max-width:200px">
            {!! $manual->cardHtml($resolved) !!}
         </td>
      </tr>
      @endforeach
   </tbody>
</table>
@if(method_exists($data, 'links'))
{!! $data->links('components.global-pagination') !!}
@endif
