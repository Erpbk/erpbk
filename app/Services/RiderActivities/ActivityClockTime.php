<?php

namespace App\Services\RiderActivities;

use App\Support\AppTimezone;
use App\Support\CompanyContext;
use Carbon\Carbon;

/**
 * Shared Excel/clock parsing for Live + Activities login/logout columns.
 */
class ActivityClockTime
{
    /**
     * Normalize Excel/time cell to H:i:s, or null.
     */
    public static function parseToHms(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        if (is_numeric($value)) {
            $seconds = (int) round(((float) $value - floor((float) $value)) * 86400);
            $seconds = max(0, min(86399, $seconds));

            return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
        }

        $raw = trim((string) $value);
        if ($raw === '' || self::isDashPlaceholder($raw)) {
            return null;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)?$/i', $raw, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            $sec = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0;
            $ap = isset($m[4]) ? strtoupper($m[4]) : null;
            if ($ap === 'PM' && $h < 12) {
                $h += 12;
            }
            if ($ap === 'AM' && $h === 12) {
                $h = 0;
            }
            if ($h > 23 || $min > 59) {
                return null;
            }

            return sprintf('%02d:%02d:%02d', $h, $min, $sec);
        }

        try {
            return Carbon::parse($raw, self::companyTz())->format('H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Combine Y-m-d + H:i:s into a Carbon datetime in company TZ.
     */
    public static function combineDateAndTime(string $date, string $timeHms, ?string $tz = null): Carbon
    {
        $tz = AppTimezone::normalize($tz ?? self::companyTz());

        return Carbon::parse(trim($date).' '.trim($timeHms), $tz);
    }

    private static function companyTz(): string
    {
        $companyId = (int) (CompanyContext::id() ?? 0);

        return AppTimezone::forCompany($companyId > 0 ? $companyId : null);
    }

    /**
     * Normalize a TIME / H:i / H:i:s / datetime value to H:i:s for TIME columns.
     */
    public static function toHms(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->format('H:i:s');
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m)) {
            return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0);
        }

        try {
            return Carbon::parse($raw, AppTimezone::FALLBACK)->format('H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function isDashPlaceholder(mixed $value): bool
    {
        if (! is_scalar($value)) {
            return false;
        }

        $normalized = trim((string) $value);

        return in_array($normalized, ['-', '–', '—', '−', '--', '---'], true);
    }
}
