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
use Illuminate\Database\Eloquent\Builder;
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
            $weekOffByRider = collect($settingsMap)->map(fn ($s) => $s['week_off_day'] ?? null)->all();
            $ymd = $date->format('Y-m-d');
            $dayName = self::WEEKDAYS[$date->dayOfWeek];
            $previousPreferred = $weekOffByRider[$riderId] ?? null;
            $existing = $this->cellValue($projectId, $riderId, $ymd);
            $wasWeekOff = is_string($existing) && strcasecmp(trim($existing), 'Week off') === 0;

            if ($value === 'Week off') {
                if ($previousPreferred !== $dayName) {
                    $count = $this->weekOffCount($riders, $weekOffByRider, $dayName, $riderId);
                    $max = $this->maxOff($riders);
                    if ($count >= $max) {
                        throw new InvalidArgumentException(
                            "{$dayName} already has {$max} riders on week off. Please choose another day."
                        );
                    }
                }

                $cells = [];
                // Changing preferred weekday via a manual mark — clear the old day's upcoming offs.
                if (is_string($previousPreferred) && $previousPreferred !== '' && $previousPreferred !== $dayName) {
                    $cells = array_merge(
                        $cells,
                        $this->clearFutureWeekOffForWeekday($projectId, $riderId, $previousPreferred, $date)
                    );
                }

                $this->clearShiftsForDate($riderId, $ymd);
                $this->upsertCell($projectId, $riderId, $ymd, 'Week off');
                $this->upsertSetting($projectId, $riderId, ['week_off_day' => $dayName]);
                $cells[$ymd] = 'Week off';

                return [
                    'cells' => $cells,
                    'settings' => $this->settingFor($projectId, $riderId),
                    'toast' => 'Week off saved for '.$date->format('D, M j')
                        .($previousPreferred && $previousPreferred !== $dayName
                            ? ' · preferred off day set to '.$dayName
                            : ''),
                ];
            }

            // Clearing / replacing a Week off that matches preferred day → same sync as off-day field clear.
            if ($wasWeekOff && $previousPreferred === $dayName) {
                $cells = $this->clearFutureWeekOffForWeekday($projectId, $riderId, $dayName, $date);
                $this->upsertSetting($projectId, $riderId, ['week_off_day' => null]);

                if ($this->isShift($value)) {
                    $dutyCells = $this->applyDutyTimeFromDate($projectId, $riderId, $date, $rangeEnd, $value);
                    $cells = array_merge($cells, $dutyCells);
                    $extra = max(0, count($dutyCells) - 1);
                    $toast = 'Duty time '.$this->shortShift($value).' set from '.$date->format('D, M j').' onward'
                        .' · preferred off day cleared';
                    if ($extra > 0) {
                        $toast .= ' ('.$extra.' more day'.($extra === 1 ? '' : 's').' updated)';
                    }

                    return [
                        'cells' => $cells,
                        'settings' => $this->settingFor($projectId, $riderId),
                        'toast' => $toast,
                    ];
                }

                $this->upsertCell($projectId, $riderId, $ymd, $value);
                $cells[$ymd] = $value;

                return [
                    'cells' => $cells,
                    'settings' => $this->settingFor($projectId, $riderId),
                    'toast' => ($value ? 'Saved' : 'Work block unassigned')
                        .' · preferred off day cleared',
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

            $this->upsertCell($projectId, $riderId, $ymd, $value);

            return [
                'cells' => [$ymd => $value],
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
        Carbon $rangeEnd,
        int $weeks = 1
    ): array {
        $day = $this->normalizeWeekday($rawDay);
        $weeks = max(0, min(52, $weeks));

        return DB::transaction(function () use ($projectId, $riderId, $day, $fromDate, $weeks) {
            $riders = $this->projectRiders($projectId);
            $settingsMap = $this->settingsMap($projectId, $riders->pluck('id')->all());
            $weekOffByRider = collect($settingsMap)->map(fn ($s) => $s['week_off_day'] ?? null)->all();
            $previousDay = $weekOffByRider[$riderId] ?? null;

            if ($day !== null && $day !== $previousDay) {
                $count = $this->weekOffCount($riders, $weekOffByRider, $day, $riderId);
                $max = $this->maxOff($riders);
                if ($count >= $max) {
                    throw new InvalidArgumentException(
                        "{$day} already has {$max} riders on week off. Please choose another day."
                    );
                }
            }

            // Drop previously marked Week off days (old weekday and/or same weekday before re-apply).
            $cells = [];
            $daysToClear = [];
            if (is_string($previousDay) && $previousDay !== '') {
                $daysToClear[] = $previousDay;
            }
            if (is_string($day) && $day !== '') {
                $daysToClear[] = $day;
            }
            foreach (array_unique($daysToClear) as $clearDay) {
                $cells = array_merge(
                    $cells,
                    $this->clearFutureWeekOffForWeekday($projectId, $riderId, $clearDay, $fromDate)
                );
            }

            $this->upsertSetting($projectId, $riderId, ['week_off_day' => $day]);

            $marked = 0;
            if ($day !== null && $weeks > 0) {
                $applied = $this->applyWeekOffForWeeks($projectId, $riderId, $day, $fromDate, $weeks);
                $cells = array_merge($cells, $applied);
                $marked = count($applied);
            }

            $cleared = count(array_filter($cells, static fn ($v) => $v === null));
            if ($day === null) {
                $toast = $cleared > 0
                    ? 'Off day cleared · removed '.$cleared.' upcoming Week off mark'
                        .($cleared === 1 ? '' : 's')
                    : 'Off day cleared';
            } elseif ($weeks <= 1) {
                $toast = $marked > 0
                    ? 'Off day '.$day.' · Week off marked for this week'
                    : 'Preferred off day set to '.$day.' (no upcoming day left this week)';
            } else {
                $toast = 'Off day '.$day.' · Week off marked for '.$weeks.' week'
                    .($weeks === 1 ? '' : 's')
                    .($marked > 0 ? ' ('.$marked.' day'.($marked === 1 ? '' : 's').')' : '');
            }

            return [
                'cells' => $cells,
                'settings' => $this->settingFor($projectId, $riderId),
                'toast' => $toast,
            ];
        });
    }

    /**
     * Remove future Week off roster cells for a weekday (from today/anchor onward).
     *
     * @return array<string, null> ymd => null
     */
    protected function clearFutureWeekOffForWeekday(
        int $projectId,
        int $riderId,
        string $day,
        Carbon $fromDate
    ): array {
        $targetDow = array_search($day, self::WEEKDAYS, true);
        if ($targetDow === false) {
            return [];
        }

        $today = AppTimezone::now()->startOfDay();
        $from = $fromDate->copy()->startOfDay();
        if ($from->lt($today)) {
            $from = $today->copy();
        }

        $rows = Roster::query()
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereRaw('LOWER(TRIM(value)) = ?', ['week off'])
            ->get(['date']);

        $cells = [];
        foreach ($rows as $row) {
            $d = Carbon::parse($row->date)->startOfDay();
            if ((int) $d->dayOfWeek !== (int) $targetDow) {
                continue;
            }
            $ymd = $d->toDateString();
            $this->upsertCell($projectId, $riderId, $ymd, null);
            $cells[$ymd] = null;
        }

        return $cells;
    }

    /**
     * Mark Week off on the chosen weekday for N weeks from the week containing $fromDate.
     * Skips dates before today. Clears confirmed shifts on marked days.
     *
     * @return array<string, string> ymd => 'Week off'
     */
    protected function applyWeekOffForWeeks(
        int $projectId,
        int $riderId,
        string $day,
        Carbon $fromDate,
        int $weeks
    ): array {
        $targetDow = array_search($day, self::WEEKDAYS, true);
        if ($targetDow === false) {
            return [];
        }

        $today = AppTimezone::now()->startOfDay();
        $anchor = $fromDate->copy()->startOfDay();
        if ($anchor->lt($today)) {
            $anchor = $today->copy();
        }

        // WEEKDAYS[0] = Sunday — match Carbon::dayOfWeek.
        $weekStart = $anchor->copy()->startOfWeek(Carbon::SUNDAY);
        $cells = [];

        for ($w = 0; $w < $weeks; $w++) {
            $d = $weekStart->copy()->addWeeks($w)->addDays((int) $targetDow)->startOfDay();
            if ($d->lt($today)) {
                continue;
            }
            $ymd = $d->toDateString();
            $this->clearShiftsForDate($riderId, $ymd);
            $this->upsertCell($projectId, $riderId, $ymd, 'Week off');
            $cells[$ymd] = 'Week off';
        }

        return $cells;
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
        int $maxShifts = 48,
        ?int $userId = null,
        bool $mergeAdjacent = true,
        bool $mergeSameZoneOnly = true
    ): array {
        $date = $this->normalizeRosterDate($date);
        $maxShifts = max(1, min(48, $maxShifts));

        // Allow more raw rows when adjacent merge will collapse them (same as import).
        if (count($shifts) > 48) {
            throw new InvalidArgumentException('Maximum 48 shift rows per save.');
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
            // Starts must be on the roster calendar day (12 AM–11 PM).
            if ($startMin < 0 || $startMin >= 24 * 60) {
                throw new InvalidArgumentException('Shift '.($i + 1).' must start within today (from 12 AM).');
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

        // Back-to-back blocks → one shift (same behaviour as roster import merge_adjacent).
        $normalized = $this->mergeAdjacentNormalizedShifts(
            $normalized,
            $mergeAdjacent,
            $mergeSameZoneOnly
        );

        if (count($normalized) > $maxShifts) {
            throw new InvalidArgumentException('Maximum '.$maxShifts.' shifts per day after merging consecutive blocks.');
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
            'date' => $date,
            'shifts' => $payloadShifts,
            'count' => count($payloadShifts),
            'total_hours' => round($total, 2),
            'under_min' => $total > 0 && $total < $minHours,
            'min_hours' => $minHours,
        ];
    }

    /**
     * Apply the same shift template across N calendar days starting at $date.
     * Days already marked Week off (or matching the rider's preferred week_off_day)
     * are skipped so the off day stays intact. The first day always receives the save.
     *
     * @param  list<array<string, mixed>>  $shifts
     * @return array{
     *   shifts: array<string, mixed>,
     *   shifts_by_date: array<string, array<string, mixed>>,
     *   applied: list<string>,
     *   skipped: list<string>,
     *   toast: string
     * }
     */
    public function replaceShiftsAcrossDays(
        int $projectId,
        int $riderId,
        string $date,
        array $shifts,
        int $applyDays,
        float $minHours = 11.0,
        int $maxShifts = 48,
        ?int $userId = null,
        bool $mergeAdjacent = true,
        bool $mergeSameZoneOnly = true
    ): array {
        $date = $this->normalizeRosterDate($date);
        $applyDays = max(1, min(60, $applyDays));
        $preferredOff = $this->settingFor($projectId, $riderId)['week_off_day'] ?? null;
        if (is_string($preferredOff)) {
            $preferredOff = $this->normalizeWeekday($preferredOff);
        } else {
            $preferredOff = null;
        }

        $start = Carbon::parse($date)->startOfDay();
        $applied = [];
        $skipped = [];
        $shiftsByDate = [];
        $primary = null;

        for ($offset = 0; $offset < $applyDays; $offset++) {
            $cursor = $start->copy()->addDays($offset);
            $ymd = $cursor->toDateString();
            $dayName = self::WEEKDAYS[(int) $cursor->dayOfWeek];

            // Always write the day the user opened; later days respect Week off.
            if ($offset > 0) {
                $existing = $this->cellValue($projectId, $riderId, $ymd);
                $isWeekOffCell = is_string($existing) && strcasecmp(trim($existing), 'Week off') === 0;
                $isPreferredOff = $preferredOff !== null && strcasecmp($preferredOff, $dayName) === 0;
                if ($isWeekOffCell || $isPreferredOff) {
                    $skipped[] = $ymd;
                    continue;
                }
            }

            $payload = $this->replaceShifts(
                $projectId,
                $riderId,
                $ymd,
                $shifts,
                $minHours,
                $maxShifts,
                $userId,
                $mergeAdjacent,
                $mergeSameZoneOnly
            );
            $shiftsByDate[$ymd] = $payload;
            $applied[] = $ymd;
            if ($primary === null) {
                $primary = $payload;
            }
        }

        $toast = 'Shifts saved';
        if ($applyDays > 1) {
            $toast = 'Shifts saved for '.count($applied).' day'.(count($applied) === 1 ? '' : 's');
            if ($skipped !== []) {
                $toast .= ' · skipped '.count($skipped).' Week off';
            }
        }

        return [
            'shifts' => $primary ?? [
                'date' => $date,
                'shifts' => [],
                'count' => 0,
                'total_hours' => 0,
                'under_min' => false,
                'min_hours' => $minHours,
            ],
            'shifts_by_date' => $shiftsByDate,
            'applied' => $applied,
            'skipped' => $skipped,
            'toast' => $toast,
        ];
    }

    /**
     * Merge back-to-back shifts (next start === previous end), matching import merge_adjacent.
     *
     * @param  list<array{start_min:int,end_min:int,start_time:string,end_time:string,end_next_day:bool,zone:?string,hours:float}>  $normalized
     * @return list<array{start_min:int,end_min:int,start_time:string,end_time:string,end_next_day:bool,zone:?string,hours:float}>
     */
    protected function mergeAdjacentNormalizedShifts(
        array $normalized,
        bool $mergeAdjacent = true,
        bool $mergeSameZoneOnly = true
    ): array {
        if (! $mergeAdjacent || $normalized === []) {
            return $normalized;
        }

        $merged = [];
        foreach ($normalized as $slot) {
            if ($merged === []) {
                $merged[] = $slot;
                continue;
            }

            $prev = &$merged[count($merged) - 1];
            $zonesMatch = ($slot['zone'] ?? null) === ($prev['zone'] ?? null);
            $canMerge = $slot['start_min'] === $prev['end_min']
                && (! $mergeSameZoneOnly || $zonesMatch);

            if ($canMerge) {
                $prev['end_min'] = $slot['end_min'];
                $prev['end_time'] = $slot['end_time'];
                $prev['end_next_day'] = ! empty($slot['end_next_day']) || $slot['end_min'] >= 24 * 60;
                if (($prev['zone'] === null || $prev['zone'] === '')
                    && $slot['zone'] !== null && $slot['zone'] !== '') {
                    $prev['zone'] = $slot['zone'];
                }
                if ($prev['end_min'] === 24 * 60) {
                    $prev['end_time'] = '23:59:59';
                    $prev['end_next_day'] = true;
                }
                $prev['hours'] = round(($prev['end_min'] - $prev['start_min']) / 60, 2);
            } else {
                $merged[] = $slot;
            }
            unset($prev);
        }

        return $merged;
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
     * Drop today-and-future roster cells and shifts. Past days stay for history.
     * Pass $projectId to clear one project; pass null to clear every project for the rider.
     */
    public function clearFutureRoster(?int $projectId, int $riderId, ?string $fromDate = null): void
    {
        if ($riderId <= 0) {
            return;
        }

        $from = $fromDate !== null && trim($fromDate) !== ''
            ? $this->normalizeRosterDate($fromDate)
            : AppTimezone::now()->toDateString();

        if (\Illuminate\Support\Facades\Schema::hasTable('roster_shifts')) {
            $shiftQuery = RosterShift::query()
                ->where('rider_id', $riderId)
                ->whereDate('roster_date', '>=', $from);
            if ($projectId !== null && $projectId > 0) {
                $shiftQuery->where('project_id', $projectId);
            }
            $shiftQuery->delete();
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('roster')) {
            $rosterQuery = Roster::query()
                ->where('rider_id', $riderId)
                ->whereDate('date', '>=', $from);
            if ($projectId !== null && $projectId > 0) {
                $rosterQuery->where('project_id', $projectId);
            }
            $rosterQuery->delete();
        }
    }

    /**
     * If confirmed shifts exist for the day, put the first start-time label back on the roster cell.
     * Used when clearing a status without wiping shifts.
     */
    public function restoreCellFromShifts(int $projectId, int $riderId, string $date): ?string
    {
        $date = $this->normalizeRosterDate($date);
        $first = RosterShift::query()
            ->where('project_id', $projectId)
            ->where('rider_id', $riderId)
            ->whereDate('roster_date', $date)
            ->orderBy('shift_no')
            ->first();

        if (! $first) {
            return null;
        }

        $start = substr((string) $first->start_time, 0, 8);
        $startMin = $this->clockToMinutes($this->normalizeClock($start) ?? $start);
        if ($startMin === null) {
            return null;
        }

        $label = $this->minutesTo12h($startMin);
        $this->upsertCell($projectId, $riderId, $date, $label);

        return $label;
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
     * Base rider query for roster listing (no bikes by default — grid does not use them).
     */
    public function projectRidersQuery(?int $projectId, bool $activeOnly = false, bool $withBikes = false, array $projectIds = []): Builder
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
        ]);

        if ($withBikes) {
            $query->with(['bikes:id,rider_id,vehicle_type']);
        }

        if ($projectId) {
            $query->where('customer_id', $projectId);
        } elseif ($projectIds !== []) {
            $query->whereIn('customer_id', array_values(array_unique(array_map('intval', $projectIds))));
        }

        if ($activeOnly) {
            Riders::applyCurrentStatusFilter($query, 'Active');
        }

        return $query;
    }

    /**
     * @return Collection<int, Riders>
     */
    public function projectRiders(?int $projectId, bool $activeOnly = false, bool $withBikes = false): Collection
    {
        $riders = $this->projectRidersQuery($projectId, $activeOnly, $withBikes)
            ->orderBy('name')
            ->get();

        Riders::hydrateEmploymentStatusDays($riders);

        if ($activeOnly) {
            return $riders->filter(fn (Riders $r) => $this->isRiderActive($r))->values();
        }

        return $riders;
    }

    /**
     * Lightweight Active rider count (SQL status filter; no model hydrate).
     */
    public function countActiveProjectRiders(?int $projectId, array $projectIds = []): int
    {
        return (int) $this->projectRidersQuery($projectId, true, false, $projectIds)->count();
    }

    /**
     * Slim id/name/code list for filter dropdowns (all matching Active riders).
     *
     * @return list<array{id:int,name:string,rider_id:string}>
     */
    public function projectRiderOptions(?int $projectId, array $projectIds = []): array
    {
        return $this->projectRidersQuery($projectId, true, false, $projectIds)
            ->orderBy('name')
            ->get(['id', 'name', 'rider_id'])
            ->map(fn (Riders $r) => [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'rider_id' => (string) ($r->rider_id ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Week-off day counts for Active riders (for cap UI without full cell maps).
     *
     * @return array<string, int> weekday => count
     */
    public function weekOffCountsByDay(?int $projectId, array $projectIds = []): array
    {
        $counts = array_fill_keys(self::WEEKDAYS, 0);
        $riderIds = $this->projectRidersQuery($projectId, true, false, $projectIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if ($riderIds === []) {
            return $counts;
        }

        $query = RosterRiderSetting::query()
            ->whereIn('rider_id', $riderIds)
            ->whereNotNull('week_off_day')
            ->where('week_off_day', '!=', '');
        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $query->get(['rider_id', 'week_off_day'])
            ->groupBy(fn (RosterRiderSetting $row) => (int) $row->rider_id)
            ->each(function ($rows) use (&$counts) {
                $day = $this->normalizeWeekday((string) ($rows->first()->week_off_day ?? ''));
                if ($day !== null && isset($counts[$day])) {
                    $counts[$day]++;
                }
            });

        return $counts;
    }

    /**
     * Distinct fleet supervisors for Active riders in scope.
     *
     * @return list<string>
     */
    public function fleetSupervisorsForProject(?int $projectId, array $projectIds = []): array
    {
        return $this->projectRidersQuery($projectId, true, false, $projectIds)
            ->whereNotNull('fleet_supervisor')
            ->where('fleet_supervisor', '!=', '')
            ->distinct()
            ->orderBy('fleet_supervisor')
            ->pluck('fleet_supervisor')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values()
            ->all();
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
