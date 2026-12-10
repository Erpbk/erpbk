<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Roster;
use App\Models\RosterFavourite;
use App\Models\RosterRiderSetting;
use App\Models\RosterShift;
use App\Models\Riders;
use App\Support\AppTimezone;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RiderRosterService
{
    /** Non-time status labels shown in the work-block picker. */
    public const STATUS_VALUES = [
        'Week off',
        'Suspended',
        'Accident',
        'Absent',
        'Extra work',
    ];

    /**
     * Legacy preset shift labels (still accepted). Any valid "h:mm AM/PM" is allowed.
     *
     * @deprecated Prefer free-form times via normalizeValue(); kept for queries/back-compat.
     */
    public const SHIFTS = [
        '10:00 AM',
        '2:00 PM',
        '3:00 PM',
        '6:00 PM',
    ];

    /** @deprecated Use STATUS_VALUES + free-form times */
    public const VALUES = [
        '10:00 AM',
        '2:00 PM',
        '3:00 PM',
        '6:00 PM',
        'Week off',
        'Suspended',
        'Accident',
        'Absent',
        'Extra work',
    ];

    public const KEEP = [
        'Absent',
        'Accident',
        'Suspended',
    ];

    public const WEEKDAYS = [
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    /** How far ahead Week off / off-day regen writes (from the edited date). */
    public const WEEK_OFF_FORWARD_DAYS = 30;

    public function weekOffRangeEnd(Carbon $from): Carbon
    {
        return $from->copy()->startOfDay()->addDays(self::WEEK_OFF_FORWARD_DAYS);
    }

    public function allowedValues(): array
    {
        return array_values(array_unique(array_merge(self::SHIFTS, self::STATUS_VALUES)));
    }

    public function isShift(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }

        return (bool) preg_match('/^\d{1,2}:\d{2}\s*(AM|PM)$/i', trim($value));
    }

    public function normalizeValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '' || $value === '.' || strcasecmp($value, 'blank') === 0) {
            return null;
        }

        foreach (self::STATUS_VALUES as $allowed) {
            if (strcasecmp($allowed, $value) === 0) {
                return $allowed;
            }
        }

        $compact = strtoupper(preg_replace('/\s+/', ' ', $value) ?? '');
        $statusMap = [
            'WEEK OFF' => 'Week off',
            'SUSPENDED' => 'Suspended',
            'ACCIDENT' => 'Accident',
            'ABSENT' => 'Absent',
            'EXTRA WORK' => 'Extra work',
        ];
        if (isset($statusMap[$compact])) {
            return $statusMap[$compact];
        }

        // Accept "3 PM", "3:00 PM", "03:00 pm", etc.
        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/i', $compact, $m)) {
            $hour = (int) $m[1];
            $minute = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $ampm = strtoupper($m[3]);
            if ($hour >= 1 && $hour <= 12 && $minute >= 0 && $minute <= 59) {
                return sprintf('%d:%02d %s', $hour, $minute, $ampm);
            }
        }

        return null;
    }

    /**
     * SQL fragment / binding helpers for timed shift cells (any h:mm AM/PM).
     */
    public function scopeTimedShifts($query)
    {
        return $query->whereRaw("value REGEXP '^[0-9]{1,2}:[0-9]{2}[[:space:]]*(AM|PM)$'");
    }

    public function normalizeWeekday(?string $day): ?string
    {
        if ($day === null || trim($day) === '') {
            return null;
        }

        $day = trim($day);
        foreach (self::WEEKDAYS as $allowed) {
            if (strcasecmp($allowed, $day) === 0) {
                return $allowed;
            }
        }

        return null;
    }

    /**
     * Riders shown on the roster grid — same rule as attendance summary:
     * current status label must be Active only (excludes Inactive / Vacation / Absconded / etc.).
     */
    public function isRiderActive(Riders $rider): bool
    {
        $label = strtolower(trim(Riders::currentStatusDisplay($rider)['label'] ?? ''));

        return $label === 'active';
    }

    /**
     * @param  Collection<int, Riders>  $riders
     */
    public function maxOff(Collection $riders): int
    {
        $active = $riders->filter(fn(Riders $r) => $this->isRiderActive($r))->count();

        return max(0, (int) ceil($active / 7));
    }

    /**
     * @param  Collection<int, Riders>  $riders
     * @param  array<int, string|null>  $weekOffByRider  rider_id => weekday
     */
    public function weekOffCount(Collection $riders, array $weekOffByRider, string $day, ?int $exceptRiderId = null): int
    {
        $day = $this->normalizeWeekday($day);
        if ($day === null) {
            return 0;
        }

        return $riders
            ->filter(fn(Riders $r) => $this->isRiderActive($r))
            ->filter(function (Riders $r) use ($weekOffByRider, $day, $exceptRiderId) {
                if ($exceptRiderId !== null && (int) $r->id === $exceptRiderId) {
                    return false;
                }

                return ($weekOffByRider[(int) $r->id] ?? null) === $day;
            })
            ->count();
    }

    /**
     * @return array{cells: array<string, string|null>, settings: array{week_off_day: ?string, break_time: ?string}, toast: string}
     */
    public function setCell(int $projectId, int $riderId, string $date, ?string $rawValue, Carbon $rangeEnd): array
    {
        $value = $this->normalizeValue($rawValue);
        if ($rawValue !== null && trim((string) $rawValue) !== '' && $value === null) {
            throw new InvalidArgumentException('Invalid roster value.');
        }

        $date = Carbon::parse($date)->startOfDay();
        $rangeEnd = $rangeEnd->copy()->startOfDay();

        return DB::transaction(function () use ($projectId, $riderId, $date, $value, $rangeEnd) {
            $riders = $this->projectRiders($projectId);
            $settingsMap = $this->settingsMap($projectId, $riders->pluck('id')->all());
            $weekOffByRider = collect($settingsMap)->map(fn($s) => $s['week_off_day'] ?? null)->all();

            if ($value === 'Week off') {
                $day = self::WEEKDAYS[$date->dayOfWeek];
                $current = $weekOffByRider[$riderId] ?? null;
                if ($current !== $day) {
                    $count = $this->weekOffCount($riders, $weekOffByRider, $day, $riderId);
                    $max = $this->maxOff($riders);
                    if ($count >= $max) {
                        throw new InvalidArgumentException(
                            "{$day} already has {$max} riders on week off. Please choose another day."
                        );
                    }
                }

                $weekOffEnd = $this->weekOffRangeEnd($date);
                $cells = $this->applyWeekOffFromDate($projectId, $riderId, $date, $weekOffEnd);
                $this->upsertSetting($projectId, $riderId, ['week_off_day' => $day]);

                return [
                    'cells' => $cells,
                    'settings' => $this->settingFor($projectId, $riderId),
                    'toast' => 'Week offs set every 7 days for the next '.self::WEEK_OFF_FORWARD_DAYS.' days from '.$date->format('D, M j'),
                ];
            }

            if ($this->isShift($value)) {
                $cells = $this->applyDutyTimeFromDate($projectId, $riderId, $date, $rangeEnd, $value);
                $extra = max(0, count($cells) - 1);
                $toast = 'Duty time ' . $this->shortShift($value) . ' set from ' . $date->format('D, M j') . ' onward';
                if ($extra > 0) {
                    $toast .= ' (' . $extra . ' more day' . ($extra === 1 ? '' : 's') . ' updated)';
                }

                return [
                    'cells' => $cells,
                    'settings' => $this->settingFor($projectId, $riderId),
                    'toast' => $toast,
                ];
            }

            $this->upsertCell($projectId, $riderId, $date->format('Y-m-d'), $value);

            return [
                'cells' => [$date->format('Y-m-d') => $value],
                'settings' => $this->settingFor($projectId, $riderId),
                'toast' => $value ? 'Saved' : 'Work block unassigned',
            ];
        });
    }

    /**
     * @return array{cells: array<string, string|null>, settings: array{week_off_day: ?string, break_time: ?string}, toast: string}
     */
    public function setWeekOffDay(
        int $projectId,
        int $riderId,
        ?string $rawDay,
        Carbon $fromDate,
        Carbon $rangeEnd
    ): array {
        $day = $this->normalizeWeekday($rawDay);

        return DB::transaction(function () use ($projectId, $riderId, $day, $fromDate, $rangeEnd) {
            $riders = $this->projectRiders($projectId);
            $settingsMap = $this->settingsMap($projectId, $riders->pluck('id')->all());
            $weekOffByRider = collect($settingsMap)->map(fn($s) => $s['week_off_day'] ?? null)->all();
            $current = $weekOffByRider[$riderId] ?? null;

            if ($day !== null && $day !== $current) {
                $count = $this->weekOffCount($riders, $weekOffByRider, $day, $riderId);
                $max = $this->maxOff($riders);
                if ($count >= $max) {
                    throw new InvalidArgumentException(
                        "{$day} already has {$max} riders on week off. Please choose another day."
                    );
                }
            }

            $this->upsertSetting($projectId, $riderId, ['week_off_day' => $day]);

            $cells = [];
            if ($day !== null) {
                $weekOffEnd = $this->weekOffRangeEnd($fromDate);
                $cells = $this->regenFrom($projectId, $riderId, $fromDate, $weekOffEnd, $day);
                $toast = 'Schedule updated from '.$fromDate->format('D, M j').' for the next '.self::WEEK_OFF_FORWARD_DAYS.' days — '.$day.' off every week';
            } else {
                $toast = 'Off day cleared';
            }

            return [
                'cells' => $cells,
                'settings' => $this->settingFor($projectId, $riderId),
                'toast' => $toast,
            ];
        });
    }

    /**
     * @return array<string, string|null> date => value
     */
    public function applyDutyTimeFromDate(
        int $projectId,
        int $riderId,
        Carbon $from,
        Carbon $rangeEnd,
        string $duty
    ): array {
        $updated = [];
        $cursor = $from->copy();
        while ($cursor->lte($rangeEnd)) {
            $ymd = $cursor->format('Y-m-d');
            $existing = $this->cellValue($projectId, $riderId, $ymd);
            if ($cursor->equalTo($from) || ($this->isShift($existing) && $existing !== $duty)) {
                $this->upsertCell($projectId, $riderId, $ymd, $duty);
                $updated[$ymd] = $duty;
            }
            $cursor->addDay();
        }

        return $updated;
    }

    /**
     * Week off every 7 days from $from; convert other later week offs to lastTime.
     *
     * @return array<string, string|null>
     */
    public function applyWeekOffFromDate(
        int $projectId,
        int $riderId,
        Carbon $from,
        Carbon $rangeEnd
    ): array {
        $updated = [];
        $last = $this->lastTime($projectId, $riderId, $rangeEnd) ?? '3:00 PM';
        $fromYmd = $from->format('Y-m-d');
        $cursor = $from->copy();
        $i = 0;
        while ($cursor->lte($rangeEnd)) {
            $ymd = $cursor->format('Y-m-d');
            $existing = $this->cellValue($projectId, $riderId, $ymd);
            if (in_array($existing, self::KEEP, true)) {
                $cursor->addDay();
                $i++;
                continue;
            }

            if ($i % 7 === 0) {
                if ($existing !== 'Week off') {
                    $this->upsertCell($projectId, $riderId, $ymd, 'Week off');
                    $updated[$ymd] = 'Week off';
                } elseif ($ymd === $fromYmd) {
                    $this->upsertCell($projectId, $riderId, $ymd, 'Week off');
                    $updated[$ymd] = 'Week off';
                }
            } elseif ($existing === 'Week off') {
                $this->upsertCell($projectId, $riderId, $ymd, $last);
                $updated[$ymd] = $last;
            }

            $cursor->addDay();
            $i++;
        }

        return $updated;
    }

    /**
     * Rebuild from $from (typically tomorrow) using chosen weekday as off day.
     *
     * @return array<string, string|null>
     */
    public function regenFrom(
        int $projectId,
        int $riderId,
        Carbon $from,
        Carbon $rangeEnd,
        string $day
    ): array {
        $day = $this->normalizeWeekday($day);
        if ($day === null) {
            return [];
        }

        $updated = [];
        $last = $this->lastTime($projectId, $riderId, $rangeEnd) ?? '3:00 PM';
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($rangeEnd)) {
            $ymd = $cursor->format('Y-m-d');
            $existing = $this->cellValue($projectId, $riderId, $ymd);
            if (in_array($existing, self::KEEP, true)) {
                $cursor->addDay();
                continue;
            }

            $weekday = self::WEEKDAYS[$cursor->dayOfWeek];
            if ($weekday === $day) {
                if ($existing !== 'Week off') {
                    $this->upsertCell($projectId, $riderId, $ymd, 'Week off');
                    $updated[$ymd] = 'Week off';
                }
            } elseif (! $this->isShift($existing) && $existing !== 'Extra work') {
                $this->upsertCell($projectId, $riderId, $ymd, $last);
                $updated[$ymd] = $last;
            }

            $cursor->addDay();
        }

        return $updated;
    }

    public function lastTime(int $projectId, int $riderId, Carbon $rangeEnd): ?string
    {
        $query = Roster::query()
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->whereDate('date', '<=', $rangeEnd->format('Y-m-d'));

        $value = $this->scopeTimedShifts($query)
            ->orderByDesc('date')
            ->value('value');

        return $value ?: null;
    }

    public function cellValue(int $projectId, int $riderId, string $ymd): ?string
    {
        return Roster::query()
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->whereDate('date', $ymd)
            ->value('value');
    }

    public function upsertCell(int $projectId, int $riderId, string $ymd, ?string $value): void
    {
        if ($value === null) {
            Roster::query()
                ->where('project_id', $projectId)
                ->where('rider_id', $riderId)
                ->whereDate('date', $ymd)
                ->delete();

            return;
        }

        Roster::updateOrCreate(
            [
                'rider_id' => $riderId,
                'project_id' => $projectId,
                'date' => $ymd,
            ],
            ['value' => $value]
        );
    }

    /**
     * @param  array{week_off_day?: ?string, break_time?: ?string}  $data
     */
    public function upsertSetting(int $projectId, int $riderId, array $data): void
    {
        $payload = [];
        if (array_key_exists('week_off_day', $data)) {
            $payload['week_off_day'] = $this->normalizeWeekday($data['week_off_day']);
        }
        if (array_key_exists('break_time', $data)) {
            $break = trim((string) ($data['break_time'] ?? ''));
            $payload['break_time'] = $break !== '' ? $break : null;
        }

        if ($payload === []) {
            return;
        }

        RosterRiderSetting::updateOrCreate(
            [
                'rider_id' => $riderId,
                'project_id' => $projectId,
            ],
            $payload
        );
    }

    /**
     * @return array{week_off_day: ?string, break_time: ?string}
     */
    public function settingFor(int $projectId, int $riderId): array
    {
        $row = RosterRiderSetting::query()
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->first();

        return [
            'week_off_day' => $row?->week_off_day,
            'break_time' => $row?->break_time,
        ];
    }

    /**
     * @param  array<int>  $riderIds
     * @return array<int, array{week_off_day: ?string, break_time: ?string}>
     */
    public function settingsMap(?int $projectId, array $riderIds): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        foreach ($riderIds as $id) {
            $out[(int) $id] = ['week_off_day' => null, 'break_time' => null];
        }

        $query = RosterRiderSetting::query()->whereIn('rider_id', $riderIds);
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $query->get()->each(function (RosterRiderSetting $row) use (&$out) {
            $out[(int) $row->rider_id] = [
                'week_off_day' => $row->week_off_day,
                'break_time' => $row->break_time,
            ];
        });

        return $out;
    }

    /**
     * @param  array<int>  $riderIds
     * @return array<int, array<string, string|null>> rider_id => [ymd => value]
     */
    public function cellsMap(?int $projectId, array $riderIds, Carbon $from, Carbon $to): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        foreach ($riderIds as $id) {
            $out[(int) $id] = [];
        }

        $query = Roster::query()
            ->whereIn('rider_id', $riderIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')]);
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $query->get(['rider_id', 'date', 'value'])
            ->each(function (Roster $row) use (&$out) {
                $ymd = $row->date instanceof Carbon
                    ? $row->date->format('Y-m-d')
                    : Carbon::parse($row->date)->format('Y-m-d');
                $out[(int) $row->rider_id][$ymd] = $row->value;
            });

        return $out;
    }

    /**
     * Multi-shift map for roster UI.
     *
     * @param  array<int>  $riderIds
     * @return array<int, array<string, array{shifts:list<array>,total_hours:float,under_min:bool,count:int}>>
     */
    public function shiftsMap(?int $projectId, array $riderIds, Carbon $from, Carbon $to, float $minHours = 11.0): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        foreach ($riderIds as $id) {
            $out[(int) $id] = [];
        }

        $shiftQuery = RosterShift::query()
            ->whereIn('rider_id', $riderIds)
            ->whereBetween('roster_date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->orderBy('shift_no');
        if ($projectId) {
            $shiftQuery->where('project_id', $projectId);
        }

        $shiftQuery->get()
            ->groupBy(function (RosterShift $row) {
                $ymd = $row->roster_date instanceof Carbon
                    ? $row->roster_date->format('Y-m-d')
                    : Carbon::parse($row->roster_date)->format('Y-m-d');

                return ((int) $row->rider_id).'|'.$ymd;
            })
            ->each(function ($group, $key) use (&$out, $minHours) {
                [$riderId, $ymd] = explode('|', (string) $key, 2);
                $shifts = [];
                $total = 0.0;
                foreach ($group as $row) {
                    /** @var RosterShift $row */
                    $hours = (float) $row->hours;
                    $total += $hours;
                    $start = substr((string) $row->start_time, 0, 8);
                    $end = substr((string) $row->end_time, 0, 8);
                    $shifts[] = [
                        'shift_no' => (int) $row->shift_no,
                        'start_time' => $start,
                        'end_time' => $end,
                        'end_next_day' => (bool) $row->end_next_day,
                        'hours' => $hours,
                        'zone' => $row->zone,
                        'zone_code' => RosterImportMappingService::zoneCode($row->zone),
                        'status' => $row->status,
                    ];
                }
                $out[(int) $riderId][$ymd] = [
                    'shifts' => $shifts,
                    'count' => count($shifts),
                    'total_hours' => round($total, 2),
                    'under_min' => $total > 0 && $total < $minHours,
                    'min_hours' => $minHours,
                ];
            });

        return $out;
    }

    /**
     * Replace all shifts for a rider+date (manual editor).
     *
     * @param  list<array{start_time:string,end_time:string,zone?:?string,end_next_day?:bool}>  $shifts
     * @return array{shifts:list<array>,total_hours:float,under_min:bool,count:int,min_hours:float}
     */
    public function replaceShifts(
        int $projectId,
        int $riderId,
        string $date,
        array $shifts,
        float $minHours = 11.0,
        int $maxShifts = 4,
        ?int $userId = null
    ): array {
        $date = $this->normalizeRosterDate($date);

        if (count($shifts) > $maxShifts) {
            throw new InvalidArgumentException('Maximum '.$maxShifts.' shifts per day.');
        }

        $normalized = [];
        foreach ($shifts as $i => $s) {
            $rawEnd = (string) ($s['end_time'] ?? '');
            $isEndOfDay = in_array($rawEnd, ['24:00', '24:00:00'], true);
            $start = $this->normalizeClock((string) ($s['start_time'] ?? ''));
            $end = $this->normalizeClock($rawEnd, true);
            if ($start === null || $end === null) {
                throw new InvalidArgumentException('Invalid shift times.');
            }
            $startMin = $this->clockToMinutes($start);
            if ($startMin === null) {
                throw new InvalidArgumentException('Invalid shift times.');
            }

            // 2 PM → 2 AM means end is next calendar day (add 24h), not invalid.
            if ($isEndOfDay) {
                $endMin = 24 * 60;
                $nextDay = true;
                $endStored = '23:59:59';
            } else {
                $endMin = $this->clockToMinutes($end);
                if ($endMin === null) {
                    throw new InvalidArgumentException('Invalid shift times.');
                }
                $nextDay = ! empty($s['end_next_day']) || $endMin <= $startMin;
                if ($nextDay) {
                    $endMin += 24 * 60;
                }
                $endStored = $end;
            }

            if ($endMin <= $startMin) {
                throw new InvalidArgumentException('Shift end must be after start.');
            }
            $normalized[] = [
                'start_min' => $startMin,
                'end_min' => $endMin,
                'start_time' => $start,
                'end_time' => $endStored,
                'end_next_day' => $nextDay,
                'zone' => isset($s['zone']) ? trim((string) $s['zone']) : null,
                'hours' => round(($endMin - $startMin) / 60, 2),
            ];
        }

        usort($normalized, static fn ($a, $b) => $a['start_min'] <=> $b['start_min']);

        for ($i = 1; $i < count($normalized); $i++) {
            // Overnight tails land on the next morning — only block overlap on this roster day.
            $prevEndSameDay = min($normalized[$i - 1]['end_min'], 24 * 60);
            if ($normalized[$i]['start_min'] < $prevEndSameDay) {
                throw new InvalidArgumentException('Shift '.($i + 1).' overlaps shift '.$i);
            }
        }

        DB::transaction(function () use ($projectId, $riderId, $date, $normalized, $userId) {
            RosterShift::query()
                ->where('rider_id', $riderId)
                ->whereDate('roster_date', $date)
                ->delete();

            $n = 1;
            foreach ($normalized as $s) {
                RosterShift::create([
                    'company_id' => \App\Support\CompanyContext::id(),
                    'project_id' => $projectId,
                    'rider_id' => $riderId,
                    // Pass Y-m-d string only — never an int (date cast → Unix timestamp).
                    'roster_date' => $date,
                    'shift_no' => $n++,
                    'start_time' => $s['start_time'],
                    'end_time' => $s['end_time'],
                    'end_next_day' => $s['end_next_day'],
                    'hours' => $s['hours'],
                    'zone' => $s['zone'] !== '' ? $s['zone'] : null,
                    'status' => 'Confirmed',
                    'source' => 'manual',
                    'created_by' => $userId,
                ]);
            }

            if ($normalized !== []) {
                $first = $normalized[0];
                $label = $this->minutesTo12h($first['start_min']);
                Roster::query()->updateOrCreate(
                    ['rider_id' => $riderId, 'project_id' => $projectId, 'date' => $date],
                    ['value' => $label]
                );
            } else {
                Roster::query()
                    ->where('rider_id', $riderId)
                    ->where('project_id', $projectId)
                    ->whereDate('date', $date)
                    ->delete();
            }
        });

        $total = array_sum(array_column($normalized, 'hours'));
        $payloadShifts = [];
        $n = 1;
        foreach ($normalized as $s) {
            $payloadShifts[] = [
                'shift_no' => $n++,
                'start_time' => $s['start_time'],
                'end_time' => $s['end_time'],
                'end_next_day' => $s['end_next_day'],
                'hours' => $s['hours'],
                'zone' => $s['zone'],
                'zone_code' => RosterImportMappingService::zoneCode($s['zone']),
                'status' => 'Confirmed',
            ];
        }

        return [
            'shifts' => $payloadShifts,
            'count' => count($payloadShifts),
            'total_hours' => round($total, 2),
            'under_min' => $total > 0 && $total < $minHours,
            'min_hours' => $minHours,
        ];
    }

    public function clearShiftsForDate(int $riderId, string $date): void
    {
        $date = $this->normalizeRosterDate($date);

        RosterShift::query()
            ->where('rider_id', $riderId)
            ->whereDate('roster_date', $date)
            ->delete();
    }

    /**
     * Calendar day only. Numeric strings are rejected — Eloquent's date cast treats
     * them as Unix timestamps (e.g. rider id 2278 → 1970-01-01).
     */
    protected function normalizeRosterDate(string $date): string
    {
        $date = trim($date);
        if ($date === '' || preg_match('/^\d+$/', $date)) {
            throw new InvalidArgumentException('Invalid roster date.');
        }
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            throw new InvalidArgumentException('Invalid roster date format.');
        }
        if ((int) $m[1] < 2000 || (int) $m[1] > 2100) {
            throw new InvalidArgumentException('Invalid roster date.');
        }

        return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
    }

    protected function normalizeClock(string $value, bool $allowEndOfDay = false): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if ($allowEndOfDay && in_array($value, ['24:00', '24:00:00', '12 AM (end)'], true)) {
            return '23:59:59';
        }
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $value)) {
            $parts = explode(':', $value);

            return sprintf('%02d:%02d:%02d', (int) $parts[0], (int) $parts[1], (int) ($parts[2] ?? 0));
        }

        return null;
    }

    protected function clockToMinutes(string $time): ?int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})/', $time, $m)) {
            return null;
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }

    protected function minutesTo12h(int $minutes): string
    {
        $h = intdiv($minutes, 60) % 24;
        $i = $minutes % 60;
        $suffix = $h >= 12 ? 'PM' : 'AM';
        $h12 = $h % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }

        // Match roster UI / DB duty format: "7:00 AM" (always include minutes).
        return sprintf('%d:%02d %s', $h12, $i, $suffix);
    }

    /**
     * @param  array<int>  $riderIds
     * @return array<int, array<string, int|string>> rider_id => [ymd => orders]
     */
    public function ordersMap(array $riderIds, Carbon $from, Carbon $to): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        Attendance::query()
            ->where('ref_type', 'rider')
            ->whereIn('ref_id', $riderIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->whereNotNull('total_orders')
            ->where('total_orders', '>', 0)
            ->get(['ref_id', 'date', 'total_orders'])
            ->each(function (Attendance $row) use (&$out) {
                $ymd = $row->date instanceof Carbon
                    ? $row->date->format('Y-m-d')
                    : Carbon::parse($row->date)->format('Y-m-d');
                $out[(int) $row->ref_id][$ymd] = (int) $row->total_orders;
            });

        return $out;
    }

    /**
     * @return Collection<int, Riders>
     */
    public function projectRiders(?int $projectId, bool $activeOnly = false): Collection
    {
        $query = Riders::query()->select([
            'id',
            'name',
            'rider_id',
            'status',
            'rider_status',
            'designation',
            'image_name',
            'customer_id',
            'branch_id',
            'fleet_supervisor',
        ])->with(['bikes:id,rider_id,vehicle_type']);

        if ($projectId) {
            $query->where('customer_id', $projectId);
        }

        // Prefer Active at SQL level; hydrate + isRiderActive still confirm current display label.
        if ($activeOnly) {
            Riders::applyCurrentStatusFilter($query, 'Active');
        }

        $riders = $query->orderBy('name')->get();
        Riders::hydrateEmploymentStatusDays($riders);

        if ($activeOnly) {
            return $riders->filter(fn (Riders $r) => $this->isRiderActive($r))->values();
        }

        return $riders;
    }

    /**
     * @return array<int>
     */
    public function favouriteRiderIds(int $userId, int $projectId): array
    {
        return RosterFavourite::query()
            ->where('user_id', $userId)
            ->where('project_id', $projectId)
            ->pluck('rider_id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    public function toggleFavourite(int $userId, int $projectId, int $riderId): bool
    {
        $existing = RosterFavourite::query()
            ->where('user_id', $userId)
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        RosterFavourite::create([
            'user_id' => $userId,
            'project_id' => $projectId,
            'rider_id' => $riderId,
        ]);

        return true;
    }

    public function projectHasRoster(int $projectId): bool
    {
        return Roster::query()->where('project_id', $projectId)->exists()
            || RosterRiderSetting::query()->where('project_id', $projectId)->exists();
    }

    /**
     * @param  array<int>  $projectIds
     */
    public function anyProjectHasRoster(array $projectIds): bool
    {
        $projectIds = array_values(array_filter(array_map('intval', $projectIds)));
        if ($projectIds === []) {
            return false;
        }

        return Roster::query()->whereIn('project_id', $projectIds)->exists()
            || RosterRiderSetting::query()->whereIn('project_id', $projectIds)->exists();
    }

    /**
     * Today's roster value per rider for Live Activities duty/attendance cells.
     * When $today is null, each project's "today" uses that project's branch location tz.
     *
     * @param  array<int, int|null>  $riderProjectMap  rider_id => project_id
     * @return array<int, array{value: ?string, has_roster: bool, label: string}>
     */
    public function todayDutyByRider(array $riderProjectMap, ?Carbon $today = null, ?int $companyId = null): array
    {
        $fixedToday = $today?->copy()->startOfDay();
        $out = [];

        $byProject = [];
        foreach ($riderProjectMap as $riderId => $projectId) {
            $riderId = (int) $riderId;
            $projectId = $projectId !== null ? (int) $projectId : 0;
            if ($riderId <= 0) {
                continue;
            }
            if ($projectId <= 0) {
                $out[$riderId] = [
                    'value' => null,
                    'has_roster' => false,
                    'label' => '—',
                ];
                continue;
            }
            $byProject[$projectId][] = $riderId;
        }

        foreach ($byProject as $projectId => $riderIds) {
            $riderIds = array_values(array_unique(array_map('intval', $riderIds)));
            $projectToday = $fixedToday
                ?? AppTimezone::now(AppTimezone::forProject((int) $projectId, $companyId))->copy()->startOfDay();
            $ymd = $projectToday->format('Y-m-d');

            $hasRoster = $this->projectHasRoster((int) $projectId);
            if (! $hasRoster) {
                foreach ($riderIds as $riderId) {
                    $out[$riderId] = [
                        'value' => null,
                        'has_roster' => false,
                        'label' => '—',
                    ];
                }
                continue;
            }

            $cells = $this->cellsMap((int) $projectId, $riderIds, $projectToday, $projectToday);
            foreach ($riderIds as $riderId) {
                $value = $cells[$riderId][$ymd] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                if ($value === '') {
                    $value = null;
                }
                $out[$riderId] = [
                    'value' => $value,
                    'has_roster' => true,
                    'label' => $this->dutyDisplayLabel($value),
                ];
            }
        }

        return $out;
    }

    public function dutyDisplayLabel(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return 'Not rostered';
        }

        $value = trim($value);
        if (preg_match('/^(\d{1,2}):00\s*(AM|PM)$/i', $value, $m)) {
            return ((int) $m[1]) . ' ' . strtoupper($m[2]);
        }

        return $value;
    }

    /**
     * Minutes from midnight for a wall-clock shift label, or null if not a timed shift.
     * Timezone does not change the minute-of-day of a naive g:i A label.
     */
    public function dutyStartMinutes(?string $value): ?int
    {
        if (! $this->isShift($value)) {
            return null;
        }

        try {
            $dt = Carbon::createFromFormat('g:i A', (string) $value, AppTimezone::FALLBACK);
            if (! $dt) {
                return null;
            }

            return ((int) $dt->format('G')) * 60 + (int) $dt->format('i');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<int, int> project_id => roster cell count
     */
    public function rosterCountsByProject(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        return Roster::query()
            ->selectRaw('project_id, COUNT(*) as c')
            ->whereIn('project_id', $projectIds)
            ->groupBy('project_id')
            ->pluck('c', 'project_id')
            ->map(fn($c) => (int) $c)
            ->all();
    }

    public function shortShift(string $value): string
    {
        return str_replace(':00', '', $value);
    }

    /**
     * Import one logical row into a project.
     *
     * @return bool true if something was written
     */
    public function importRow(
        int $projectId,
        Riders $rider,
        ?Carbon $date,
        ?string $shiftOrStatus,
        ?string $weekOffDay,
        ?string $breakTime
    ): bool {
        $wrote = false;

        if ($weekOffDay !== null || $breakTime !== null) {
            $this->upsertSetting($projectId, (int) $rider->id, [
                'week_off_day' => $weekOffDay,
                'break_time' => $breakTime,
            ]);
            $wrote = true;
        }

        if ($date && $shiftOrStatus !== null) {
            $value = $this->normalizeValue($shiftOrStatus);
            if ($value !== null || trim((string) $shiftOrStatus) === '') {
                $this->upsertCell($projectId, (int) $rider->id, $date->format('Y-m-d'), $value);
                $wrote = true;
            }
        }

        return $wrote;
    }
}
