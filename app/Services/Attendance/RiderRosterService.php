<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Roster;
use App\Models\RosterFavourite;
use App\Models\RosterRiderSetting;
use App\Models\Riders;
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
     * Riders shown on the roster grid: Active, plus Cyclist / Walker (no bike).
     */
    public function isRiderActive(Riders $rider): bool
    {
        $label = strtolower(trim(Riders::currentStatusDisplay($rider)['label'] ?? ''));
        if (in_array($label, ['active', 'walker', 'cyclist'], true)) {
            return true;
        }

        $designation = strtolower(trim((string) ($rider->designation ?? '')));

        return in_array($designation, ['walker', 'cyclist'], true);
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

                $cells = $this->applyWeekOffFromDate($projectId, $riderId, $date, $rangeEnd);
                $this->upsertSetting($projectId, $riderId, ['week_off_day' => $day]);

                return [
                    'cells' => $cells,
                    'settings' => $this->settingFor($projectId, $riderId),
                    'toast' => 'Next week offs set every 7 days from ' . $date->format('D, M j'),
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
                $cells = $this->regenFrom($projectId, $riderId, $fromDate, $rangeEnd, $day);
                $toast = 'Schedule updated from tomorrow (' . $fromDate->format('D, M j') . ') — ' . $day . ' off every week';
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
    public function settingsMap(int $projectId, array $riderIds): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        foreach ($riderIds as $id) {
            $out[(int) $id] = ['week_off_day' => null, 'break_time' => null];
        }

        RosterRiderSetting::query()
            ->where('project_id', $projectId)
            ->whereIn('rider_id', $riderIds)
            ->get()
            ->each(function (RosterRiderSetting $row) use (&$out) {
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
    public function cellsMap(int $projectId, array $riderIds, Carbon $from, Carbon $to): array
    {
        if ($riderIds === []) {
            return [];
        }

        $out = [];
        foreach ($riderIds as $id) {
            $out[(int) $id] = [];
        }

        Roster::query()
            ->where('project_id', $projectId)
            ->whereIn('rider_id', $riderIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get(['rider_id', 'date', 'value'])
            ->each(function (Roster $row) use (&$out) {
                $ymd = $row->date instanceof Carbon
                    ? $row->date->format('Y-m-d')
                    : Carbon::parse($row->date)->format('Y-m-d');
                $out[(int) $row->rider_id][$ymd] = $row->value;
            });

        return $out;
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
    public function projectRiders(?int $projectId): Collection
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

        if ($projectId) {
            $query->where('customer_id', $projectId);
        }

        $riders = $query->orderBy('name')->get();
        Riders::hydrateEmploymentStatusDays($riders);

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
     * Today's roster value per rider for Live Activities duty/attendance cells.
     *
     * @param  array<int, int|null>  $riderProjectMap  rider_id => project_id
     * @return array<int, array{value: ?string, has_roster: bool, label: string}>
     */
    public function todayDutyByRider(array $riderProjectMap, ?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::now('Asia/Dubai'))->copy()->startOfDay();
        $ymd = $today->format('Y-m-d');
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

            $cells = $this->cellsMap((int) $projectId, $riderIds, $today, $today);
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
     * Minutes from midnight in Asia/Dubai for a shift label, or null if not a timed shift.
     */
    public function dutyStartMinutes(?string $value): ?int
    {
        if (! $this->isShift($value)) {
            return null;
        }

        try {
            $dt = Carbon::createFromFormat('g:i A', (string) $value, 'Asia/Dubai');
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
