@php
$favoriteIds = collect(auth()->user()->favorite_rider_ids ?? [])->map(fn ($id) => (int) $id)->all();
$rosterDutyByRider = $rosterDutyByRider ?? [];
$rosterService = app(\App\Services\Attendance\RiderRosterService::class);
$dubaiNow = $dubaiNow ?? now('Asia/Dubai');
$nowMinutes = ((int) $dubaiNow->format('G')) * 60 + (int) $dubaiNow->format('i');
@endphp
<table class="table table-striped dataTable no-footer la-table" id="dataTableBuilder">
   <thead class="text-center">
      <tr role="row">
         <th title="Date">Date</th>
         <th title="Name" class="text-left">Name</th>
         <th title="Fleet Supr">Fleet Supr</th>
         <th title="Project">Project</th>
         <th title="Status">Status</th>
         <th title="Today Duty">Today Duty</th>
         <th title="Attendance">Attendance</th>
      </tr>
   </thead>
   <tbody>
      @foreach($data as $r)
      @php
         $rider = $r->rider ?? null;
         $hours = (float) ($r->login_hr ?? 0);
         $isPresent = $hours > 0;
         $attendance = $isPresent ? 'Present' : 'Absent';
         $date = \Carbon\Carbon::parse($r->date);
         $dutyMeta = $rider
            ? ($rosterDutyByRider[(int) $rider->id] ?? ['value' => null, 'has_roster' => false, 'label' => '—'])
            : ['value' => null, 'has_roster' => false, 'label' => '—'];
         $dutyValue = $dutyMeta['value'] ?? null;
         $hasRoster = !empty($dutyMeta['has_roster']);
         $dutyLabel = $dutyMeta['label'] ?? '—';
         $dutyMinutes = $rosterService->dutyStartMinutes(is_string($dutyValue) ? $dutyValue : null);
         $isShift = $rosterService->isShift(is_string($dutyValue) ? $dutyValue : null);
         $isWeekOff = is_string($dutyValue) && strcasecmp($dutyValue, 'Week off') === 0;
         $isSpecial = is_string($dutyValue) && in_array($dutyValue, ['Accident', 'Suspended', 'Absent', 'Extra work'], true);

         // Today Duty block class
         if (! $hasRoster) {
            $dutyClass = 'none';
            $dutyText = '—';
         } elseif ($dutyValue === null) {
            $dutyClass = 'none';
            $dutyText = 'Not rostered';
         } elseif ($isWeekOff) {
            $dutyClass = 'off';
            $dutyText = 'Week off';
         } elseif ($isSpecial) {
            $dutyClass = $dutyValue === 'Extra work' ? 'extra' : 'late';
            $dutyText = $dutyValue;
         } elseif ($isShift) {
            $dutyClass = 'sh';
            $dutyText = $dutyLabel;
         } else {
            $dutyClass = 'off';
            $dutyText = $dutyLabel;
         }

         // Attendance cell rules
         $attClass = 'ok';
         $attText = '';
         $attTitle = $attendance;
         if (! $hasRoster) {
            $attClass = $isPresent ? 'ok' : 'late';
            $attText = '';
            $attTitle = $isPresent ? 'Present (no roster)' : 'Absent (no roster)';
         } elseif ($isWeekOff) {
            $attClass = 'off';
            $attText = 'Week off';
            $attTitle = 'Week off';
         } elseif ($isSpecial) {
            $attClass = $dutyValue === 'Extra work' ? 'extra' : 'late';
            $attText = $dutyValue;
            $attTitle = $dutyValue;
         } elseif ($isShift) {
            $attText = $dutyLabel;
            if ($isPresent) {
               $attClass = 'ok';
               $attTitle = 'Logged in · ' . $dutyLabel;
            } elseif ($dutyMinutes !== null && $nowMinutes < $dutyMinutes) {
               $attClass = 'wait';
               $attTitle = 'Shift not started yet · ' . $dutyLabel;
            } else {
               $attClass = 'late';
               $attTitle = 'Shift time passed · not logged in · ' . $dutyLabel;
            }
         } else {
            // Rostered project but no shift today
            $attClass = $isPresent ? 'ok' : 'late';
            $attText = '';
            $attTitle = $isPresent ? 'Present' : 'Absent';
         }
      @endphp
      <tr class="text-center"
         data-delivered="{{ $r->delivered_orders ?? 0 }}"
         data-rejected="{{ $r->rejected_orders ?? 0 }}"
         data-hours="{{ $hours }}"
         data-ontime="{{ $r->ontime_orders_percentage ?? 0 }}"
         data-valid="{{ $isPresent ? 1 : 0 }}"
         data-invalid="0"
         data-off="{{ $isPresent ? 0 : 1 }}">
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
            @if($rider)
            {{ optional($rider->customer)->name ?? '-' }}
            @else
            -
            @endif
         </td>
         @php
         $hasActiveBike = $rider ? company_table('bikes')->where('rider_id', $rider->id)->where('warehouse', 'Active')->exists() : false;
         $isWalker = $rider && $rider->designation === 'Walker';
         $employmentStatus = $rider
            ? \App\Models\Riders::employmentStatusDisplay($rider->status ?? null)
            : ['label' => 'Inactive', 'badge' => 'bg-label-secondary'];
         $isEmploymentInactive = $rider && (int) ($rider->status ?? 1) !== 1;

         if ($isEmploymentInactive) {
           $statusText = $employmentStatus['label'];
         } elseif ($isWalker) {
           $statusText = 'Active';
         } else {
           $statusText = $hasActiveBike ? 'Active' : 'Inactive';
         }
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
         <td>
            @if($dutyClass === 'none')
              <span class="la-none">{{ $dutyText }}</span>
            @else
              <span class="la-blk {{ $dutyClass }}">{{ $dutyText }}</span>
            @endif
         </td>
         <td>
            <span
              class="la-blk la-att {{ $attClass }}"
              title="{{ $attTitle }}"
              data-present="{{ $isPresent ? '1' : '0' }}"
              data-duty-min="{{ $dutyMinutes ?? '' }}"
              data-duty-label="{{ $attText }}"
              data-mode="{{ $isShift && $hasRoster && ! $isPresent ? 'shift' : 'static' }}">@if($attText !== ''){{ $attText }}@else&nbsp;@endif</span>
         </td>
      </tr>
      @endforeach
   </tbody>
</table>
@if(method_exists($data, 'links'))
{!! $data->links('components.global-pagination') !!}
@endif
