<?php

namespace App\Services\RiderActivities;

use App\Models\Customers;
use App\Models\Riders;
use App\Models\liveactivities;
use App\Services\Attendance\RiderRosterService;
use App\Support\AppTimezone;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Keeta Portal manual update for Live Activities (Roster is read-only).
 */
class LiveManualUpdateService
{
    public const STATUS_TAGS = [
        'present' => '✓ Shift completed',
        'online' => 'Shift in progress',
        'idle' => 'Online · no orders',
        'break' => 'Between shifts',
        'offline' => 'Shift incomplete',
        'late' => 'Late login',
        'absent' => 'Not logged in',
        'off' => 'Day off',
        'accident' => 'Marked',
        'suspended' => 'Marked',
        'restricted' => 'Account restricted',
        'upcoming' => 'Starts',
    ];

    /** Badge display labels (internal status keys stay present/absent for counts). */
    public const STATUS_LABELS = [
        'present' => 'Online',
        'online' => 'Online',
        'idle' => 'Idle',
        'break' => 'Break',
        'offline' => 'Offline',
        'absent' => 'Offline',
        'late' => 'Late',
        'off' => 'Off',
        'accident' => 'Accident',
        'suspended' => 'Suspended',
        'restricted' => 'Restricted',
        'upcoming' => 'Upcoming',
    ];

    public const CARD_CLASS = [
        'present' => 'lmu-green',
        'online' => 'lmu-green',
        'idle' => 'lmu-teal',
        'break' => 'lmu-green',
        'offline' => 'lmu-red',
        'absent' => 'lmu-red',
        'accident' => 'lmu-red',
        'off' => 'lmu-grey',
        'suspended' => 'lmu-grey',
        'late' => 'lmu-green',
        'restricted' => 'lmu-purple',
        'upcoming' => 'lmu-upcoming',
    ];

    public const BLOCK_STATUSES = ['off', 'absent', 'accident', 'suspended', 'restricted'];

    public function __construct(
        private readonly RiderRosterService $rosterService,
        private readonly LiveAttendanceResolver $attendanceResolver
    ) {}

    /**
     * @param  list<int>  $riderIds
     * @return array<int, list<array{start:string,end:string,zone:?string,hours:float,end_next_day:bool}>>
     */
    /**
     * @param  array<int, int|null>  $riderProjectMap
     * @return array<int, list<array{start:string,end:string,zone:?string,hours:float,end_next_day:bool}>>
     */
    public function rosterShiftsForRiders(array $riderIds, array $riderProjectMap, ?Carbon $date = null, ?int $companyId = null): array
    {
        $fixedDate = $date?->copy()->startOfDay();
        $byProject = [];
        foreach ($riderIds as $rid) {
            $pid = (int) ($riderProjectMap[(int) $rid] ?? 0);
            if ($pid > 0) {
                $byProject[$pid][] = (int) $rid;
            }
        }

        $out = [];
        foreach ($riderIds as $rid) {
            $out[(int) $rid] = [];
        }

        foreach ($byProject as $projectId => $ids) {
            $projectDate = $fixedDate
                ?? AppTimezone::now(AppTimezone::forProject((int) $projectId, $companyId))->copy()->startOfDay();
            $ymd = $projectDate->toDateString();
            $map = $this->rosterService->shiftsMap(
                (int) $projectId,
                array_values(array_unique($ids)),
                $projectDate,
                $projectDate
            );
            foreach ($ids as $rid) {
                $raw = $map[$rid][$ymd]['shifts'] ?? [];
                $out[$rid] = array_map(function (array $s) {
                    $start = substr((string) ($s['start_time'] ?? '00:00:00'), 0, 5);
                    $endRaw = (string) ($s['end_time'] ?? '00:00:00');
                    $endNext = ! empty($s['end_next_day']) || str_starts_with($endRaw, '23:59');
                    $end = $endNext && (str_starts_with($endRaw, '23:59') || $endRaw === '24:00:00')
                        ? '00:00'
                        : substr($endRaw, 0, 5);

                    return [
                        'start' => $start,
                        'end' => $end,
                        'zone' => $s['zone'] ?? null,
                        'hours' => (float) ($s['hours'] ?? $this->shiftHours($start, $end)),
                        'end_next_day' => $endNext || $this->endsNextDay($start, $end),
                    ];
                }, $raw);
            }
        }

        return $out;
    }

    /**
     * @param  array{value:?string,has_roster:bool,label:string}|null  $dutyMeta
     * @param  list<array{start:string,end:string,zone:?string,hours?:float}>  $rosterShifts
     * @return array<string, mixed>
     */
    /**
     * @param  array{min_hours?:float,min_orders?:?int,mode?:string,customer?:?Customers}|null  $dutyRequirements
     */
    public function resolve(
        ?liveactivities $row,
        ?array $dutyMeta,
        array $rosterShifts,
        ?Carbon $now = null,
        bool $rowIsToday = true,
        ?string $tz = null,
        ?array $dutyRequirements = null
    ): array {
        $tz = AppTimezone::normalize($tz ?? ($now?->getTimezone()->getName()) ?? AppTimezone::FALLBACK);
        $now = $now ?? AppTimezone::now($tz);
        $rosterLabel = (string) ($dutyMeta['label'] ?? '—');
        $rosterValue = is_string($dutyMeta['value'] ?? null) ? trim((string) $dutyMeta['value']) : null;
        if ($rosterValue === '') {
            $rosterValue = null;
        }

        $importedHours = (float) ($row->login_hr ?? 0);
        $importedOrders = (int) ($row->delivered_orders ?? 0);

        $manualShifts = is_array($row?->shifts) ? $row->shifts : null;
        // Cell-only roster rows can have a timed duty without RosterShift records.
        // Treat that duty as a real shift so missing live rows still resolve Upcoming/Offline.
        if ($rosterShifts === [] && $manualShifts === null) {
            $rosterShifts = $this->shiftsFromDutyValue($rosterValue);
        }
        $rosterNormalized = $this->normalizeShifts($rosterShifts);
        $changedFromRoster = $manualShifts !== null && ! $this->shiftsEqualRoster($manualShifts, $rosterNormalized);

        $effective = $this->effectiveShiftsForRow($row, $rosterShifts, $rosterValue);

        $totalShiftHours = $this->totalShiftHours($effective);
        // Missed shifts do not count toward the expected online window.
        // e.g. 3 shifts / 12h with 2 missed (6h) → expected online max = 6h attended.
        $scheduledHours = $this->attendedShiftHours($effective);
        $onlineMinutes = $this->liveOnlineMinutes($row, $now);
        if ($effective !== []) {
            $onlineMinutes = $this->capOnlineToAttended($onlineMinutes, $scheduledHours);
        }
        $onlineHours = round($onlineMinutes / 60, 1);
        $orders = $row?->orders_manual !== null ? (int) $row->orders_manual : $importedOrders;
        $area = $row?->area;
        if ($area === null || $area === '') {
            $area = $effective[0]['zone'] ?? null;
        }
        $alerts = is_array($row?->alerts) ? array_values($row->alerts) : [];
        $note = $row?->note;

        $loginAt = $row?->login_at;
        $loginDisplay = null;
        if ($loginAt) {
            $formattedLogin = $this->attendanceResolver->formatLoginDisplay($loginAt);
            $loginDisplay = $formattedLogin !== '—' ? $formattedLogin : null;
        }

        // Prefer manual "went offline at"; fall back to imported Logout Time.
        $logoutDisplay = null;
        if ($row?->went_offline_at) {
            $offlineDisp = $this->attendanceResolver->formatLoginDisplay($row->went_offline_at);
            $logoutDisplay = $offlineDisp !== '—' ? $offlineDisp : null;
        } elseif ($row?->logout_at) {
            $importedLogout = $this->attendanceResolver->formatLoginDisplay($row->logout_at);
            $logoutDisplay = $importedLogout !== '—' ? $importedLogout : null;
        }

        [$status, $tag, $cardClass, $countsPresent, $countsAbsent] = $this->resolveStatus(
            $row,
            $effective,
            $rosterValue,
            $onlineMinutes,
            $scheduledHours,
            $orders,
            $now,
            $rowIsToday
        );

        $missed = 0;
        foreach ($effective as $s) {
            if (($s['attendance'] ?? 'auto') === 'no') {
                $missed++;
            }
        }
        if ($missed > 0 && $status !== 'absent') {
            $tag = $missed === 1 ? '1 shift missed' : "{$missed} shifts missed";
            if ($status === 'online') {
                $cardClass = 'lmu-orange';
            }
        }
        if ($row?->status_manual) {
            $tag = ($tag ? $tag.' · ' : '').'manual';
        }

        $minHours = (float) ($dutyRequirements['min_hours'] ?? 11);
        /** @var Customers|null $customer */
        $customer = $dutyRequirements['customer'] ?? null;
        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $runningNow = $this->runningShift($effective, $nowMin);
        $laterNow = $rowIsToday ? $this->laterShift($effective, $nowMin) : null;
        // Break between shifts is still an open duty day — do not apply end-of-day under-min yet.
        $stillOnDuty = $rowIsToday && ($runningNow || $status === 'break' || $laterNow !== null);
        $dutyValid = true;
        $underMin = false;
        if (($onlineHours > 0 || $orders > 0) && ! $stillOnDuty) {
            $dutyValid = $customer
                ? $customer->meetsDutyRequirements($onlineHours, (float) $orders, $minHours)
                : ($onlineHours >= $minHours);
            $underMin = ! $dutyValid;
            // Keep Online/Break labels; warn with orange when customer requirements are not met.
            if ($underMin && in_array($status, ['present', 'online', 'idle', 'break', 'late', 'offline'], true)) {
                $cardClass = 'lmu-orange';
            }
        }
        $scheduledMinutesNow = (int) round($scheduledHours * 60);
        if (
            ! $stillOnDuty
            && $onlineMinutes > 0
            && $scheduledMinutesNow > 0
            && $onlineMinutes < $scheduledMinutesNow
            && in_array($status, ['present', 'online', 'idle', 'late'], true)
        ) {
            $cardClass = 'lmu-orange';
        }

        $duty = $this->buildDutyPayload($status, $effective, $rosterLabel, $rosterValue, $changedFromRoster, $now);

        return [
            'status' => $status,
            'tag' => $tag,
            'card_class' => $cardClass,
            'counts_present' => $countsPresent,
            'counts_absent' => $countsAbsent,
            'online_minutes' => $onlineMinutes,
            'online_hours' => $onlineHours,
            'scheduled_hours' => $scheduledHours,
            'total_shift_hours' => $totalShiftHours,
            'orders' => $orders,
            'login_display' => $loginDisplay,
            'login_at' => $loginAt?->toIso8601String(),
            'logout_display' => $logoutDisplay,
            'area' => $area,
            'alerts' => $alerts,
            'note' => $note,
            'shifts' => $effective,
            'roster_shifts' => $rosterNormalized,
            'changed_from_roster' => $changedFromRoster,
            'roster_label' => $rosterLabel,
            'roster_value' => $rosterValue,
            'live_status' => $row?->live_status,
            'status_manual' => $row?->status_manual,
            'online_saved_at' => $row?->online_saved_at?->toIso8601String(),
            'went_offline_at' => $row?->went_offline_at ? substr((string) $row->went_offline_at, 0, 5) : null,
            'has_manual' => $row?->hasManualUpdate() ?? false,
            'imported_hours' => $importedHours,
            'imported_orders' => $importedOrders,
            'duty' => $duty,
            'timezone' => $tz,
            'min_hours' => $minHours,
            'min_orders' => $dutyRequirements['min_orders'] ?? null,
            'duty_valid' => $dutyValid,
            'under_min' => $underMin,
            'show_line2' => ! in_array($status, ['upcoming'], true)
                && ! ($status === 'absent' && $onlineMinutes <= 0),
        ];
    }

    public function dutyHtml(array $resolved): string
    {
        $d = $resolved['duty'];
        $cls = e($d['class']);
        $line1 = e($d['line1']);
        $line2 = $d['line2'] ? '<small>'.e($d['line2']).'</small>' : '';

        return '<span class="la-blk '.$cls.'">'.$line1.$line2.'</span>';
    }

    public static function statusLabel(?string $status): string
    {
        $key = strtolower(trim((string) $status));

        return self::STATUS_LABELS[$key] ?? ($key !== '' ? ucfirst($key) : 'Offline');
    }

    public function cardHtml(array $resolved): string
    {
        $cls = e($resolved['card_class']);
        if (strtolower((string) ($resolved['status'] ?? '')) === 'late') {
            $cls .= ' lmu-late';
        }
        $status = e(self::statusLabel($resolved['status'] ?? null));
        $tag = e($resolved['tag'] ?? '');
        $html = '<div class="lmu-card '.$cls.'" data-lmu-card="1">'
            .'<div class="lmu-l1"><i class="lmu-dot"></i><b>'.$status.'</b>'
            .($tag !== '' ? '<span class="lmu-tag">'.$tag.'</span>' : '')
            .'</div>';

        // Always render line 2 so Offline/Upcoming match Online badge height.
        $html .= '<div class="lmu-l2">';
        if (! empty($resolved['show_line2'])) {
            $oh = e((string) $resolved['online_hours']);
            $sh = e((string) $resolved['scheduled_hours']);
            $ord = e((string) $resolved['orders']);
            $html .= '<span class="lmu-pill">⏱ '.$oh.'/'.$sh.'h</span>'
                .'<span class="lmu-pill">📦 '.$ord.'</span>';
            if (! empty($resolved['login_display'])) {
                $html .= '<span class="lmu-pill lmu-login" title="Login time">🕒 '.e($resolved['login_display']).'</span>';
            }
            if (! empty($resolved['logout_display'])) {
                $html .= '<span class="lmu-pill">OUT '.e($resolved['logout_display']).'</span>';
            }
        }
        $html .= '</div></div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function save(Riders $rider, string $date, array $payload, ?int $userId = null): liveactivities
    {
        $tz = AppTimezone::forRiderDuty($rider);
        $today = AppTimezone::now($tz)->toDateString();
        if ($date !== $today) {
            throw ValidationException::withMessages(['date' => 'Manual updates are only allowed for today.']);
        }

        $liveStatus = $payload['live_status'] ?? null;
        if ($liveStatus !== null && ! in_array($liveStatus, ['online', 'offline'], true)) {
            $liveStatus = null;
        }

        $onlineMinutes = isset($payload['online_minutes']) && $payload['online_minutes'] !== '' && $payload['online_minutes'] !== null
            ? max(0, min(1440, (int) $payload['online_minutes']))
            : null;

        $ordersManual = array_key_exists('orders_manual', $payload) && $payload['orders_manual'] !== null && $payload['orders_manual'] !== ''
            ? max(0, (int) $payload['orders_manual'])
            : null;

        $statusManual = $payload['status_manual'] ?? null;
        $allowedManual = ['present', 'online', 'idle', 'break', 'offline', 'late', 'absent', 'off', 'accident', 'suspended', 'restricted'];
        if ($statusManual !== null && $statusManual !== '' && ! in_array($statusManual, $allowedManual, true)) {
            throw ValidationException::withMessages(['status_manual' => 'Invalid status.']);
        }
        if ($statusManual === '' || $statusManual === 'auto') {
            $statusManual = null;
        }

        $wentOffline = $payload['went_offline_at'] ?? null;
        if (is_string($wentOffline) && preg_match('/^\d{1,2}:\d{2}/', $wentOffline)) {
            $wentOffline = substr($wentOffline, 0, 5).':00';
        } else {
            $wentOffline = null;
        }

        $incomingShifts = is_array($payload['shifts'] ?? null) ? $payload['shifts'] : [];
        if (count($incomingShifts) > 4) {
            throw ValidationException::withMessages(['shifts' => 'Maximum 4 shifts.']);
        }
        $normalized = $this->normalizeShifts($incomingShifts);
        foreach ($normalized as $s) {
            if (! preg_match('/^\d{2}:\d{2}$/', $s['start']) || ! preg_match('/^\d{2}:\d{2}$/', $s['end'])) {
                throw ValidationException::withMessages(['shifts' => 'Invalid shift times (HH:MM).']);
            }
        }

        // Online time cannot exceed attended shift hours (missed shifts excluded).
        if ($onlineMinutes !== null && $normalized !== []) {
            $onlineMinutes = $this->capOnlineToAttended(
                $onlineMinutes,
                $this->attendedShiftHours($normalized)
            );
        }

        $now = AppTimezone::now($tz);
        $loginAt = $this->calculateLoginAt($liveStatus, $onlineMinutes, $wentOffline, $now);

        $alerts = is_array($payload['alerts'] ?? null)
            ? array_values(array_filter(array_map(fn ($a) => trim((string) $a), $payload['alerts'])))
            : [];

        $projectId = $rider->customer_id ? (int) $rider->customer_id : null;
        $rowQuery = liveactivities::query()
            ->where('rider_id', (int) $rider->id)
            ->whereDate('date', $date);
        if ($projectId) {
            $rowQuery->where(function ($q) use ($projectId) {
                $q->where('customer_id', $projectId)->orWhereNull('customer_id');
            });
        }
        $row = $rowQuery->orderByDesc('id')->first();

        if (! $row) {
            $row = new liveactivities([
                'rider_id' => (int) $rider->id,
                'customer_id' => $projectId,
                'd_rider_id' => $rider->rider_id,
                'date' => $date,
                'login_hr' => 0,
                'delivered_orders' => 0,
            ]);
        } elseif (! $row->customer_id && $projectId) {
            $row->customer_id = $projectId;
        }

        // Always persist shifts JSON on manual save (attendance is embedded per shift).
        // "Same as roster" is detected on read by comparing to roster — not by storing null.
        $fill = [
            'shifts' => $normalized,
            'shift_attendance' => null,
            'live_status' => $liveStatus,
            'online_minutes' => $onlineMinutes,
            'online_saved_at' => $now,
            'went_offline_at' => $liveStatus === 'offline' ? $wentOffline : null,
            'orders_manual' => $ordersManual,
            'status_manual' => $statusManual,
            'area' => isset($payload['area']) ? (trim((string) $payload['area']) ?: null) : null,
            'alerts' => $alerts === [] ? null : $alerts,
            'note' => isset($payload['note']) ? (trim((string) $payload['note']) ?: null) : null,
            'manual_updated_by' => $userId,
            'manual_updated_at' => $now,
        ];
        // Only overwrite login_at when calc produced a value — preserve imported login otherwise.
        if ($loginAt !== null) {
            $fill['login_at'] = $loginAt;
        }
        $row->fill($fill);
        $row->save();

        LiveActivityToRiderActivitySync::syncFromLive($row->fresh());

        return $row->fresh();
    }

    public function reset(Riders $rider, string $date): ?liveactivities
    {
        $projectId = $rider->customer_id ? (int) $rider->customer_id : null;
        $rowQuery = liveactivities::query()
            ->where('rider_id', (int) $rider->id)
            ->whereDate('date', $date);
        if ($projectId) {
            $rowQuery->where(function ($q) use ($projectId) {
                $q->where('customer_id', $projectId)->orWhereNull('customer_id');
            });
        }
        $row = $rowQuery->orderByDesc('id')->first();

        if (! $row) {
            return null;
        }

        foreach (liveactivities::MANUAL_COLUMNS as $col) {
            $row->{$col} = null;
        }
        $row->save();

        return $row->fresh();
    }

    public function liveOnlineMinutes(?liveactivities $row, ?Carbon $now = null, ?string $tz = null): int
    {
        $now = $now ?? AppTimezone::now($tz);
        if (! $row) {
            return 0;
        }

        if ($row->online_minutes !== null) {
            $mins = (int) $row->online_minutes;
            if ($row->live_status === 'online' && $row->online_saved_at) {
                $extra = max(0, $row->online_saved_at->diffInMinutes($now, false));
                $mins += (int) $extra;
            }

            return min(1440, max(0, $mins));
        }

        return (int) round(((float) ($row->login_hr ?? 0)) * 60);
    }

    /**
     * @param  list<array{start:string,end:string}>  $shifts
     */
    public function shiftHours(string $start, string $end): float
    {
        $a = $this->hmToMinutes($start);
        $b = $this->hmToMinutes($end);
        if ($a === null || $b === null) {
            return 0.0;
        }
        if ($b <= $a) {
            $b += 24 * 60;
        }

        return round(($b - $a) / 60, 2);
    }

    /**
     * Effective shifts for live cards: manual override, else roster, else timed duty cell.
     *
     * @param  list<array<string,mixed>>  $rosterShifts
     * @return list<array{start:string,end:string,zone:?string,hours:float,attendance:string,end_next_day:bool}>
     */
    public function effectiveShiftsForRow(?liveactivities $row, array $rosterShifts, ?string $rosterValue): array
    {
        $manualShifts = is_array($row?->shifts) ? $row->shifts : null;
        $shiftAttendance = is_array($row?->shift_attendance) ? array_values($row->shift_attendance) : [];
        if ($rosterShifts === [] && $manualShifts === null) {
            $rosterShifts = $this->shiftsFromDutyValue($rosterValue);
        }

        $effective = $this->normalizeShifts($manualShifts ?? $rosterShifts);
        if ($manualShifts === null && $shiftAttendance !== []) {
            foreach ($effective as $i => $_) {
                $effective[$i]['attendance'] = $shiftAttendance[$i] ?? 'auto';
            }
        } elseif ($manualShifts !== null) {
            foreach ($effective as $i => $s) {
                $effective[$i]['attendance'] = $s['attendance'] ?? 'auto';
            }
        } else {
            foreach ($effective as $i => $_) {
                $effective[$i]['attendance'] = 'auto';
            }
        }

        return $effective;
    }

    /**
     * Currently running shift at $now, including overnight windows.
     *
     * @param  list<array{start:string,end:string,attendance?:string}>  $shifts
     * @return array{start:string,end:string,attendance?:string}|null
     */
    public function runningShiftAt(array $shifts, Carbon $now): ?array
    {
        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');

        return $this->runningShift($shifts, $nowMin);
    }

    public function formatHmDisplay(string $hm): string
    {
        return $this->hmToDisplay($hm);
    }

    /**
     * Minutes elapsed since the shift start at $now. Overnight starts after midnight
     * count from the previous evening start.
     *
     * @param  array{start:string,end:string}  $shift
     */
    public function minutesSinceShiftStart(array $shift, Carbon $now): ?int
    {
        $start = $this->hmToMinutes((string) ($shift['start'] ?? ''));
        $end = $this->hmToMinutes((string) ($shift['end'] ?? ''));
        if ($start === null || $end === null) {
            return null;
        }

        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        if ($end <= $start && $nowMin < $start) {
            $nowMin += 24 * 60;
        }
        if ($nowMin < $start) {
            return null;
        }

        return $nowMin - $start;
    }

    /**
     * @param  list<array<string,mixed>>  $shifts
     * @return list<array{start:string,end:string,zone:?string,hours:float,attendance:string,end_next_day:bool}>
     */
    public function normalizeShifts(array $shifts): array
    {
        $out = [];
        foreach ($shifts as $s) {
            if (! is_array($s)) {
                continue;
            }
            $start = $this->normalizeHm((string) ($s['start'] ?? $s['start_time'] ?? ''));
            $end = $this->normalizeHm((string) ($s['end'] ?? $s['end_time'] ?? ''));
            if ($start === null || $end === null) {
                continue;
            }
            $att = (string) ($s['attendance'] ?? 'auto');
            if (! in_array($att, ['auto', 'yes', 'part', 'no'], true)) {
                $att = 'auto';
            }
            $out[] = [
                'start' => $start,
                'end' => $end,
                'zone' => isset($s['zone']) ? (string) $s['zone'] : null,
                'hours' => (float) ($s['hours'] ?? $this->shiftHours($start, $end)),
                'attendance' => $att,
                'end_next_day' => $this->endsNextDay($start, $end),
            ];
        }
        usort($out, fn ($a, $b) => strcmp($a['start'], $b['start']));

        return array_slice($out, 0, 4);
    }

    /**
     * Parse "3:12" or "3.2" hours into minutes.
     */
    public function parseOnlineInput(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value) && ! is_string($value)) {
            return (int) round(((float) $value) * 60);
        }
        $raw = trim((string) $value);
        if (preg_match('/^(\d+):(\d{1,2})$/', $raw, $m)) {
            return ((int) $m[1]) * 60 + (int) $m[2];
        }
        if (is_numeric($raw)) {
            return (int) round(((float) $raw) * 60);
        }

        return null;
    }

    public function formatMinutesAsHmm(int $minutes): string
    {
        $h = intdiv(max(0, $minutes), 60);
        $m = max(0, $minutes) % 60;

        return sprintf('%d:%02d', $h, $m);
    }

    private function calculateLoginAt(?string $liveStatus, ?int $onlineMinutes, ?string $wentOfflineAt, Carbon $now): ?Carbon
    {
        if ($onlineMinutes === null) {
            return null;
        }
        if ($liveStatus === 'online') {
            return $now->copy()->subMinutes($onlineMinutes);
        }
        if ($liveStatus === 'offline' && $wentOfflineAt) {
            $hm = substr($wentOfflineAt, 0, 5);
            [$h, $m] = array_map('intval', explode(':', $hm));
            $off = $now->copy()->startOfDay()->setTime($h, $m, 0);
            if ($off->greaterThan($now)) {
                $off->subDay();
            }

            return $off->subMinutes($onlineMinutes);
        }

        return null;
    }

    /**
     * @param  list<array{start:string,end:string}>  $a
     * @param  list<array{start:string,end:string}>  $b
     */
    private function shiftsEqualRoster(array $a, array $b): bool
    {
        $na = $this->normalizeShifts($a);
        $nb = $this->normalizeShifts($b);
        if (count($na) !== count($nb)) {
            return false;
        }
        foreach ($na as $i => $s) {
            if ($s['start'] !== $nb[$i]['start'] || $s['end'] !== $nb[$i]['end']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<array{start?:string,end?:string,hours?:float,attendance?:string}>  $shifts
     */
    public function totalShiftHours(array $shifts): float
    {
        $sum = 0.0;
        foreach ($shifts as $s) {
            if (! is_array($s)) {
                continue;
            }
            $sum += (float) ($s['hours'] ?? $this->shiftHours((string) ($s['start'] ?? ''), (string) ($s['end'] ?? '')));
        }

        return round($sum, 2);
    }

    /**
     * Hours that still count toward expected online time (excludes missed shifts).
     *
     * @param  list<array{start?:string,end?:string,hours?:float,attendance?:string}>  $shifts
     */
    public function attendedShiftHours(array $shifts): float
    {
        $sum = 0.0;
        foreach ($shifts as $s) {
            if (! is_array($s)) {
                continue;
            }
            if (($s['attendance'] ?? 'auto') === 'no') {
                continue;
            }
            $sum += (float) ($s['hours'] ?? $this->shiftHours((string) ($s['start'] ?? ''), (string) ($s['end'] ?? '')));
        }

        return round($sum, 2);
    }

    public function capOnlineToAttended(int $onlineMinutes, float $attendedHours): int
    {
        $cap = (int) round(max(0, $attendedHours) * 60);

        return max(0, min($onlineMinutes, $cap));
    }

    /**
     * @param  list<array<string,mixed>>  $effective
     * @return array{0:string,1:string,2:string,3:bool,4:bool}
     */
    private function resolveStatus(
        ?liveactivities $row,
        array $effective,
        ?string $rosterValue,
        int $onlineMinutes,
        float $scheduledHours,
        int $orders,
        Carbon $now,
        bool $rowIsToday
    ): array {
        $manual = $row?->status_manual;
        if ($manual) {
            $tag = self::STATUS_TAGS[$manual] ?? 'Marked';
            $cls = self::CARD_CLASS[$manual] ?? 'lmu-grey';
            $present = in_array($manual, ['present', 'online', 'idle', 'break', 'late'], true);
            $absent = in_array($manual, ['absent', 'accident'], true)
                || ($manual === 'offline' && $onlineMinutes <= 0);

            return [$manual, $tag, $cls, $present, $absent];
        }

        $live = $row?->live_status;
        $weekOff = $rosterValue && strcasecmp($rosterValue, 'Week off') === 0;
        if ($effective === [] && $weekOff) {
            return ['off', self::STATUS_TAGS['off'], self::CARD_CLASS['off'], false, false];
        }

        $scheduledMinutes = (int) round($scheduledHours * 60);
        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $running = $this->runningShift($effective, $nowMin);
        $later = $rowIsToday ? $this->laterShift($effective, $nowMin) : null;
        $firstStart = $effective[0]['start'] ?? null;
        $firstStartMin = $firstStart ? $this->hmToMinutes($firstStart) : null;
        $worked = $onlineMinutes > 0;

        // Orders or online time before the first shift starts must not mark
        // the rider Offline. A rider who is online right now still shows Online.
        if (
            $rowIsToday
            && $firstStartMin !== null
            && $nowMin < $firstStartMin
            && $live !== 'online'
        ) {
            return [
                'upcoming',
                'Starts '.$this->hmToDisplay((string) $firstStart),
                self::CARD_CLASS['upcoming'],
                false,
                false,
            ];
        }

        if ($live === 'online') {
            return ['online', self::STATUS_TAGS['online'], self::CARD_CLASS['online'], true, false];
        }

        if ($worked && $scheduledMinutes > 0 && $onlineMinutes >= $scheduledMinutes) {
            return ['present', self::STATUS_TAGS['present'], self::CARD_CLASS['present'], true, false];
        }

        // On shift and not working → Offline. Break is only for the gap after a worked shift.
        if ($running) {
            if (! $worked) {
                return ['absent', self::STATUS_TAGS['absent'], self::CARD_CLASS['absent'], false, true];
            }
            if ($live === 'offline') {
                return ['offline', self::STATUS_TAGS['offline'], self::CARD_CLASS['offline'], false, true];
            }

            return ['online', self::STATUS_TAGS['online'], self::CARD_CLASS['online'], true, false];
        }

        if ($later && $worked) {
            $nextStart = (string) ($later['start'] ?? '');

            return [
                'break',
                $nextStart !== '' ? 'Next '.$this->hmToDisplay($nextStart) : self::STATUS_TAGS['break'],
                self::CARD_CLASS['break'],
                true,
                false,
            ];
        }

        // No online time yet. Keeta "Online Status = No" must not mark a rider
        // Offline before the first shift starts, or when there is no shift.
        if (! $worked) {
            // Upcoming only when a real shift start exists and has not begun yet.
            if ($firstStartMin !== null) {
                if ($rowIsToday && $nowMin >= $firstStartMin) {
                    return ['absent', self::STATUS_TAGS['absent'], self::CARD_CLASS['absent'], false, true];
                }

                return [
                    'upcoming',
                    'Starts '.$this->hmToDisplay((string) $firstStart),
                    self::CARD_CLASS['upcoming'],
                    false,
                    false,
                ];
            }

            // No shifts today — mirror roster block statuses, otherwise leave unmarked
            // so the roster cell can render (do not invent "Upcoming · Starts —").
            if (is_string($rosterValue) && trim($rosterValue) !== '') {
                $rv = strtolower(trim($rosterValue));
                if ($rv === 'absent') {
                    return ['absent', self::STATUS_TAGS['absent'], self::CARD_CLASS['absent'], false, true];
                }
                if ($rv === 'suspended') {
                    return ['suspended', self::STATUS_TAGS['suspended'], self::CARD_CLASS['suspended'], false, false];
                }
                if ($rv === 'accident') {
                    return ['accident', self::STATUS_TAGS['accident'], self::CARD_CLASS['accident'], false, true];
                }
                if ($rv === 'extra work') {
                    return ['online', 'Extra work', self::CARD_CLASS['online'], true, false];
                }
            }

            return ['unmarked', '', 'lmu-none', false, false];
        }

        // Last shift is over and the rider did work. Short hours are an under-min /
        // orange warning, not Offline — Offline is reserved for on-shift inactivity.
        return ['present', self::STATUS_TAGS['present'], self::CARD_CLASS['present'], true, false];
    }

    /**
     * @param  list<array<string,mixed>>  $effective
     * @return array{class:string,line1:string,line2:?string}
     */
    private function buildDutyPayload(
        string $status,
        array $effective,
        string $rosterLabel,
        ?string $rosterValue,
        bool $changedFromRoster,
        Carbon $now
    ): array {
        if (in_array($status, self::BLOCK_STATUSES, true)) {
            return [
                'class' => 'lax-off',
                'line1' => ucfirst($status === 'off' ? 'Off' : $status),
                'line2' => 'was '.$rosterLabel,
            ];
        }

        if ($effective === []) {
            $text = $rosterValue ?: ($rosterLabel !== '—' ? $rosterLabel : 'No shift');

            return [
                'class' => 'lax-off',
                'line1' => $text,
                'line2' => null,
            ];
        }

        $nowMin = ((int) $now->format('G')) * 60 + (int) $now->format('i');
        $current = $this->runningShift($effective, $nowMin);
        $focus = $current ?? $this->laterShift($effective, $nowMin) ?? $effective[0];
        $line1 = $this->hmToDisplay($focus['start']).' – '.$this->hmToDisplay($focus['end']);
        $line2 = null;
        if (count($effective) > 1) {
            $nowLabel = $this->hmToDisplay($focus['start']);
            $line2 = count($effective).' shifts · '.$nowLabel.' now';
        }
        if ($changedFromRoster) {
            $line2 = ($line2 ? $line2.' · ' : '').'Changed · was '.$rosterLabel;
        }

        return [
            'class' => 'sh',
            'line1' => $line1,
            'line2' => $line2,
        ];
    }

    /**
     * @param  list<array{start:string,end:string}>  $shifts
     */
    private function runningShift(array $shifts, int $nowMin): ?array
    {
        foreach ($shifts as $s) {
            $a = $this->hmToMinutes($s['start']);
            $b = $this->hmToMinutes($s['end']);
            if ($a === null || $b === null) {
                continue;
            }
            $end = $b;
            if ($b <= $a) {
                $end = $b + 24 * 60;
            }
            $now = $nowMin;
            if ($b <= $a && $now < $a) {
                $now += 24 * 60;
            }
            if ($now >= $a && $now < $end) {
                return $s;
            }
        }

        return null;
    }

    /**
     * Next attended shift that has not started yet today.
     * Overnight shifts that already ended this morning are not treated as later.
     *
     * @param  list<array{start:string,end:string,attendance?:string}>  $shifts
     */
    private function laterShift(array $shifts, int $nowMin): ?array
    {
        $best = null;
        $bestMin = null;
        foreach ($shifts as $s) {
            if (($s['attendance'] ?? 'auto') === 'no') {
                continue;
            }
            $a = $this->hmToMinutes((string) ($s['start'] ?? ''));
            $b = $this->hmToMinutes((string) ($s['end'] ?? ''));
            if ($a === null || $b === null) {
                continue;
            }
            $overnight = $b <= $a;
            if ($overnight && $nowMin >= $b && $nowMin < $a) {
                continue;
            }
            if ($a <= $nowMin) {
                continue;
            }
            if ($bestMin === null || $a < $bestMin) {
                $bestMin = $a;
                $best = $s;
            }
        }

        return $best;
    }

    /**
     * Legacy roster cells store a start label ("10:00 AM") without RosterShift rows.
     * Use a 12-hour duty window so live status can still resolve.
     *
     * @return list<array{start:string,end:string,hours:float,end_next_day:bool}>
     */
    private function shiftsFromDutyValue(?string $rosterValue): array
    {
        if (! $this->rosterService->isShift($rosterValue)) {
            return [];
        }

        $startMin = $this->rosterService->dutyStartMinutes($rosterValue);
        if ($startMin === null) {
            return [];
        }

        $hours = 12.0;
        $endMin = ($startMin + (int) round($hours * 60)) % (24 * 60);

        return [[
            'start' => sprintf('%02d:%02d', intdiv($startMin, 60), $startMin % 60),
            'end' => sprintf('%02d:%02d', intdiv($endMin, 60), $endMin % 60),
            'hours' => $hours,
            'end_next_day' => $endMin <= $startMin,
        ]];
    }

    private function endsNextDay(string $start, string $end): bool
    {
        $a = $this->hmToMinutes($start);
        $b = $this->hmToMinutes($end);

        return $a !== null && $b !== null && $b <= $a;
    }

    private function normalizeHm(string $raw): ?string
    {
        $raw = trim($raw);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $raw, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h === 24 && $min === 0) {
                return '00:00';
            }
            if ($h > 23 || $min > 59) {
                return null;
            }

            return sprintf('%02d:%02d', $h, $min);
        }
        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/i', $raw, $m)) {
            $h = (int) $m[1] % 12;
            if (strcasecmp($m[3], 'PM') === 0) {
                $h += 12;
            }
            $min = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;

            return sprintf('%02d:%02d', $h, $min);
        }

        return null;
    }

    private function hmToMinutes(string $hm): ?int
    {
        $n = $this->normalizeHm($hm);
        if ($n === null) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $n));

        return $h * 60 + $m;
    }

    private function hmToDisplay(string $hm): string
    {
        $n = $this->normalizeHm($hm);
        if ($n === null) {
            return $hm;
        }
        [$h, $m] = array_map('intval', explode(':', $n));
        $ap = $h >= 12 ? 'PM' : 'AM';
        $h12 = $h % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }

        return $m === 0 ? sprintf('%d %s', $h12, $ap) : sprintf('%d:%02d %s', $h12, $m, $ap);
    }
}
