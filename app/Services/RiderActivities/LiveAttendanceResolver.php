<?php

namespace App\Services\RiderActivities;

use App\Models\RiderShiftChange;
use App\Models\liveactivities;
use App\Services\Attendance\RiderRosterService;
use App\Support\AppTimezone;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Resolves Live Activities Today Duty + Attendance badge state (spec §3–§5).
 * Never writes to roster tables.
 */
class LiveAttendanceResolver
{
    public const ATT_PRESENT = 'present';
    public const ATT_LATE = 'late';
    public const ATT_ABSENT = 'absent';
    public const ATT_OFF = 'off';
    public const ATT_UPCOMING = 'upcoming';

    private const BLOCK_NAMES = [
        RiderShiftChange::STATUS_OFF => 'Off',
        RiderShiftChange::STATUS_ABSENT => 'Absent (marked)',
        RiderShiftChange::STATUS_ACCIDENT => 'Accident',
        RiderShiftChange::STATUS_SUSPENDED => 'Suspended',
    ];

    public function __construct(
        private readonly RiderRosterService $rosterService
    ) {}

    /**
     * @param  array{value:?string,has_roster:bool,label:string}|null  $dutyMeta
     * @return array{
     *   att_state:string,
     *   att_class:string,
     *   att_word:string,
     *   att_right:string,
     *   att_line2:?string,
     *   counts_present:bool,
     *   counts_absent:bool,
     *   duty_label:string,
     *   duty_sub:?string,
     *   duty_block_class:string,
     *   duty_clickable:bool,
     *   roster_label:string,
     *   effective_duty_label:string,
     *   shift_status:?string,
     *   login_display:string,
     *   hours:float,
     *   delivered:int,
     *   duty_minutes:?int
     * }
     */
    public function resolve(
        ?liveactivities $row,
        ?array $dutyMeta,
        ?RiderShiftChange $change,
        ?Carbon $now = null,
        bool $rowIsToday = true,
        ?string $tz = null
    ): array {
        $tz = AppTimezone::normalize($tz ?? ($now?->getTimezone()->getName()) ?? AppTimezone::FALLBACK);
        $now = $now ?? AppTimezone::now($tz);
        $nowMinutes = ((int) $now->format('G')) * 60 + (int) $now->format('i');

        $hasRoster = ! empty($dutyMeta['has_roster']);
        $rosterValue = is_string($dutyMeta['value'] ?? null) ? trim((string) $dutyMeta['value']) : null;
        if ($rosterValue === '') {
            $rosterValue = null;
        }
        $rosterLabel = (string) ($dutyMeta['label'] ?? '—');
        if ($rosterLabel === '' || $rosterLabel === '—') {
            $rosterLabel = $rosterValue
                ? $this->rosterService->dutyDisplayLabel($rosterValue)
                : ($hasRoster ? 'Not rostered' : '—');
        }

        $hours = (float) ($row->login_hr ?? 0);
        $delivered = (int) ($row->delivered_orders ?? 0);
        $loginDisplay = $this->formatLoginDisplay($row?->login_at);

        $changeStatus = $change ? (string) $change->status : null;
        $isBlock = $change && $change->isBlockStatus();

        // Effective duty time for attendance rules
        $effectiveLabel = $rosterLabel;
        if ($change && ! $isBlock && ! empty($change->new_time)) {
            $effectiveLabel = $this->normalizeDisplayTime((string) $change->new_time);
        }

        $dutyMinutes = $this->parseDutyMinutes($effectiveLabel);
        if ($dutyMinutes === null && $rosterValue !== null) {
            $dutyMinutes = $this->rosterService->dutyStartMinutes($rosterValue);
        }

        // Duty cell presentation
        $dutyLabel = $effectiveLabel;
        $dutySub = null;
        $dutyBlockClass = 'sh';

        if ($isBlock && $changeStatus) {
            $dutyLabel = self::BLOCK_NAMES[$changeStatus] ?? ucfirst($changeStatus);
            $dutySub = 'was ' . $rosterLabel;
            $dutyBlockClass = 'lax-off';
        } elseif ($change && $changeStatus === RiderShiftChange::STATUS_LATE) {
            $dutyLabel = $effectiveLabel;
            $dutySub = 'Late · was ' . $rosterLabel;
            $dutyBlockClass = 'lax-late';
        } elseif ($change) {
            $dutyLabel = $effectiveLabel;
            $dutySub = 'Changed · was ' . $rosterLabel;
            $dutyBlockClass = 'sh';
        } elseif (! $hasRoster) {
            $dutyLabel = '—';
            $dutyBlockClass = 'none';
        } elseif ($rosterValue === null) {
            $dutyLabel = 'Not rostered';
            $dutyBlockClass = 'none';
        } elseif (is_string($rosterValue) && strcasecmp($rosterValue, 'Week off') === 0) {
            $dutyLabel = 'Week off';
            $dutyBlockClass = 'off';
        } elseif (is_string($rosterValue) && in_array($rosterValue, ['Accident', 'Suspended', 'Absent', 'Extra work'], true)) {
            $dutyLabel = $rosterValue;
            $dutyBlockClass = $rosterValue === 'Extra work' ? 'extra' : 'late';
        } elseif ($this->rosterService->isShift($rosterValue)) {
            $dutyBlockClass = 'sh';
        } else {
            $dutyBlockClass = 'off';
        }

        // Attendance rules (spec §3)
        $attState = self::ATT_ABSENT;
        $attClass = 'lax-a';
        $attWord = 'Absent';
        $attRight = 'Not logged in';
        $attLine2 = null;
        $countsPresent = false;
        $countsAbsent = false;

        $online = $this->isOnlineDuringDuty($row, $dutyMinutes, $hours);
        $rosterIsWeekOff = is_string($rosterValue) && strcasecmp($rosterValue, 'Week off') === 0;
        $rosterBlock = is_string($rosterValue) && in_array($rosterValue, ['Accident', 'Suspended', 'Absent'], true)
            ? strtolower($rosterValue)
            : null;

        if ($changeStatus === RiderShiftChange::STATUS_OFF) {
            $attState = self::ATT_OFF;
            $attClass = 'lax-o';
            $attWord = 'Off';
            $attRight = 'Day off';
            $note = trim((string) ($change->note ?? ''));
            $attLine2 = $note !== '' ? $note : 'Rider said off';
        } elseif ($isBlock && $changeStatus) {
            $attState = self::ATT_ABSENT;
            $attClass = 'lax-a';
            $attWord = 'Absent';
            $attRight = self::BLOCK_NAMES[$changeStatus] ?? ucfirst($changeStatus);
            $countsAbsent = true;
        } elseif (! $change && $rosterIsWeekOff) {
            // Roster week-off with no today override — not counted as absent.
            $attState = self::ATT_OFF;
            $attClass = 'lax-o';
            $attWord = 'Off';
            $attRight = 'Day off';
            $attLine2 = 'Week off';
        } elseif (! $change && $rosterBlock) {
            $attState = self::ATT_ABSENT;
            $attClass = 'lax-a';
            $attWord = 'Absent';
            $attRight = self::BLOCK_NAMES[$rosterBlock] ?? ucfirst($rosterBlock);
            $countsAbsent = true;
        } elseif ($online) {
            $isLate = $changeStatus === RiderShiftChange::STATUS_LATE;
            $attState = $isLate ? self::ATT_LATE : self::ATT_PRESENT;
            $attClass = $isLate ? 'lax-l' : 'lax-p';
            $attWord = $isLate ? 'Present · Late' : 'Present';
            $attRight = '🕒 Login ' . $loginDisplay;
            $attLine2 = $this->ordersLineHtml($hours, $delivered);
            $countsPresent = true;
        } elseif ($dutyMinutes !== null && $dutyMinutes > $nowMinutes && $rowIsToday) {
            $attState = self::ATT_UPCOMING;
            $attClass = 'lax-u';
            $attWord = 'Upcoming';
            $attRight = 'Duty ' . $effectiveLabel;
        } else {
            $attState = self::ATT_ABSENT;
            $attClass = 'lax-a';
            $attWord = 'Absent';
            $attRight = 'Not logged in';
            $countsAbsent = true;
        }

        return [
            'att_state' => $attState,
            'att_class' => $attClass,
            'att_word' => $attWord,
            'att_right' => $attRight,
            'att_line2' => $attLine2,
            'counts_present' => $countsPresent,
            'counts_absent' => $countsAbsent,
            'duty_label' => $dutyLabel,
            'duty_sub' => $dutySub,
            'duty_block_class' => $dutyBlockClass,
            'duty_clickable' => false,
            'roster_label' => $rosterLabel,
            'effective_duty_label' => $effectiveLabel,
            'shift_status' => $changeStatus,
            'login_display' => $loginDisplay,
            'hours' => $hours,
            'delivered' => $delivered,
            'duty_minutes' => $dutyMinutes,
            'note' => $change?->note,
            'has_change' => $change !== null,
        ];
    }

    /**
     * Load today's shift changes keyed by rider_id.
     *
     * @param  list<int>  $riderIds
     * @return Collection<int, RiderShiftChange>
     */
    public function changesForDate(array $riderIds, Carbon|string $date): Collection
    {
        $riderIds = array_values(array_unique(array_filter(array_map('intval', $riderIds))));
        if ($riderIds === []) {
            return collect();
        }

        $ymd = $date instanceof Carbon ? $date->toDateString() : (string) $date;

        return RiderShiftChange::query()
            ->whereDate('date', $ymd)
            ->whereIn('rider_id', $riderIds)
            ->get()
            ->keyBy(fn (RiderShiftChange $c) => (int) $c->rider_id);
    }

    public function formatLoginDisplay(mixed $firstLoginAt): string
    {
        if ($firstLoginAt === null || $firstLoginAt === '') {
            return '—';
        }

        try {
            if ($firstLoginAt instanceof Carbon) {
                return $firstLoginAt->format('g:i A');
            }
            $raw = trim((string) $firstLoginAt);
            if ($raw === '') {
                return '—';
            }
            // Already a display string
            if (preg_match('/^\d{1,2}(?::\d{2})?\s*(AM|PM)$/i', $raw)) {
                return $this->normalizeDisplayTime($raw);
            }
            // H:i:s or H:i from DB time column
            if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $raw, $m)) {
                $h = (int) $m[1];
                $min = (int) $m[2];
                $ap = $h >= 12 ? 'PM' : 'AM';
                $h12 = $h % 12;
                if ($h12 === 0) {
                    $h12 = 12;
                }

                return $min === 0
                    ? sprintf('%d %s', $h12, $ap)
                    : sprintf('%d:%02d %s', $h12, $min, $ap);
            }

            $dt = Carbon::parse($raw, AppTimezone::FALLBACK);

            return $dt->format('g:i A');
        } catch (\Throwable $e) {
            return '—';
        }
    }

    /**
     * Normalize "7:00 AM" / "7 AM" / "07:30 PM" → "7 AM" / "7:30 PM".
     */
    public function normalizeDisplayTime(string $label): string
    {
        $label = trim($label);
        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/i', $label, $m)) {
            $h = (int) $m[1];
            $min = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $ap = strtoupper($m[3]);
            if ($h < 1 || $h > 12) {
                return $label;
            }

            return $min === 0
                ? sprintf('%d %s', $h, $ap)
                : sprintf('%d:%02d %s', $h, $min, $ap);
        }

        return $label;
    }

    public function parseDutyMinutes(?string $label): ?int
    {
        if ($label === null || trim($label) === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/i', trim($label), $m)) {
            $h = (int) $m[1] % 12;
            if (strcasecmp($m[3], 'PM') === 0) {
                $h += 12;
            }
            $min = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;

            return $h * 60 + $min;
        }

        // Try roster canonical "g:i A"
        $canonical = trim($label);
        if (! str_contains($canonical, ':')) {
            // "11 AM" → "11:00 AM"
            if (preg_match('/^(\d{1,2})\s*(AM|PM)$/i', $canonical, $m2)) {
                $canonical = $m2[1] . ':00 ' . strtoupper($m2[2]);
            }
        }

        return $this->rosterService->dutyStartMinutes($canonical);
    }

    public function badgeHtml(array $resolved): string
    {
        $cls = e($resolved['att_class']);
        $word = e($resolved['att_word']);
        $right = e($resolved['att_right']);
        $line2 = $resolved['att_line2'];
        $html = '<span class="lax-att ' . $cls . '"><span class="l1">' . $word
            . '<span class="lg">' . $right . '</span></span>';
        if ($line2) {
            $html .= '<span class="l2">' . $line2 . '</span>';
        }
        $html .= '</span>';

        return $html;
    }

    public function dutyHtml(array $resolved): string
    {
        $block = $resolved['duty_block_class'];
        $label = e($resolved['duty_label']);
        $sub = $resolved['duty_sub'] ? '<small>' . e($resolved['duty_sub']) . '</small>' : '';

        if ($block === 'none') {
            return '<span class="la-none">' . $label . '</span>';
        }

        return '<span class="la-blk ' . e($block) . '">' . $label . $sub . '</span>';
    }

    private function ordersLineHtml(float $hours, int $delivered): string
    {
        $h = (int) round($hours);

        return '<span class="lax-hrs">⏱ ' . e((string) $h) . 'h</span>'
            . '<span class="lax-ord">📦 ' . e((string) $delivered) . ' orders</span>';
    }

    /**
     * Online during duty hours: session overlap if available, else login_hr > 0.
     */
    private function isOnlineDuringDuty(?liveactivities $row, ?int $dutyStartMinutes, float $hours): bool
    {
        if (! $row) {
            return false;
        }

        $sessions = $row->sessions_json;
        if (is_array($sessions) && $sessions !== [] && $dutyStartMinutes !== null) {
            $dutyEnd = $dutyStartMinutes + (12 * 60); // soft 12h window when end unknown
            foreach ($sessions as $session) {
                if (! is_array($session)) {
                    continue;
                }
                $start = $this->parseDutyMinutes($session['login'] ?? $session['start'] ?? null);
                $end = $this->parseDutyMinutes($session['logout'] ?? $session['end'] ?? null);
                if ($start === null) {
                    continue;
                }
                if ($end === null) {
                    $end = $start + 1;
                }
                if ($end < $start) {
                    $end += 24 * 60;
                }
                if ($start < $dutyEnd && $end > $dutyStartMinutes) {
                    return true;
                }
            }
        }

        $loginAt = $row->login_at ?? null;
        $logoutAt = $row->logout_at ?? null;
        if ($loginAt !== null && $loginAt !== '' && $dutyStartMinutes !== null) {
            $start = $this->timeColumnToMinutes($loginAt);
            $end = ($logoutAt !== null && $logoutAt !== '')
                ? $this->timeColumnToMinutes($logoutAt)
                : ($start !== null ? $start + max(1, (int) round($hours * 60)) : null);
            if ($start !== null && $end !== null) {
                $dutyEnd = $dutyStartMinutes + (12 * 60);
                if ($end < $start) {
                    $end += 24 * 60;
                }
                if ($start < $dutyEnd && $end > $dutyStartMinutes) {
                    return true;
                }
            }
        }

        return $hours > 0;
    }

    private function timeColumnToMinutes(mixed $value): ?int
    {
        if ($value instanceof Carbon) {
            return ((int) $value->format('G')) * 60 + (int) $value->format('i');
        }
        if ($value instanceof \DateTimeInterface) {
            return ((int) $value->format('G')) * 60 + (int) $value->format('i');
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        // Datetime strings from login_at (Y-m-d H:i:s).
        if (preg_match('/\d{4}-\d{2}-\d{2}[ T](\d{1,2}):(\d{2})(?::\d{2})?/', $raw, $m)) {
            return ((int) $m[1]) * 60 + (int) $m[2];
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $raw, $m)) {
            return ((int) $m[1]) * 60 + (int) $m[2];
        }

        return $this->parseDutyMinutes($raw);
    }
}
