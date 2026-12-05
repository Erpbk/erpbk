<?php

namespace App\Support;

use App\Models\CompanyLocationProfile;
use App\Models\Customers;
use App\Models\Riders;
use Carbon\Carbon;
use DateTimeZone;
use Throwable;

/**
 * Resolve operational timezones from Company Details location profiles (vals.tz).
 *
 * Absolute timestamps use app timezone (UTC). Company/branch wall clocks
 * come from Company Details location profiles (vals.tz), not env overrides.
 * - Duty/roster/live: forRiderDuty (project branch → rider → HO)
 * - Display/assignment Time: forSubject / forPerson (subject branch → HO)
 * - Finance month windows: forCompany / nowForCompany (HO only)
 */
class AppTimezone
{
    public const FALLBACK = 'Asia/Dubai';

    /** @var list<string> Same allowlist as company-details-settings.js TZ */
    public const ALLOWED = [
        'Asia/Dubai',
        'Asia/Muscat',
        'Asia/Riyadh',
        'Asia/Qatar',
        'Asia/Karachi',
        'Asia/Kolkata',
        'Europe/Belgrade',
        'UTC',
    ];

    /** @var array<string, string> */
    private static array $branchCache = [];

    /** @var array<int, string> */
    private static array $companyCache = [];

    /** @var array<int, array{branch_id:?int,company_id:?int}> */
    private static array $projectCache = [];

    public static function clearCache(): void
    {
        self::$branchCache = [];
        self::$companyCache = [];
        self::$projectCache = [];
    }

    public static function normalize(?string $tz): string
    {
        $tz = trim((string) $tz);
        if ($tz === '') {
            return self::FALLBACK;
        }
        if (! in_array($tz, self::ALLOWED, true)) {
            try {
                new DateTimeZone($tz);
            } catch (Throwable) {
                return self::FALLBACK;
            }
        }

        return $tz;
    }

    public static function now(?string $tz = null): Carbon
    {
        return Carbon::now(self::normalize($tz));
    }

    public static function nowForCompany(?int $companyId = null): Carbon
    {
        if ($companyId === null || $companyId <= 0) {
            $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        }

        return self::now(self::forCompany($companyId));
    }

    /**
     * Display / assignment clocks: subject branch → HO.
     * Do not use for finance month windows (use forCompany) or duty/roster (use forRiderDuty).
     */
    public static function forSubject(?int $branchId, ?int $companyId = null): string
    {
        if ($companyId === null || $companyId <= 0) {
            $companyId = (int) (CompanyContext::id() ?? 0) ?: null;
        }

        return self::forBranch($branchId, $companyId);
    }

    public static function nowForSubject(?int $branchId, ?int $companyId = null): Carbon
    {
        return self::now(self::forSubject($branchId, $companyId));
    }

    /**
     * Person-scoped display clock (employee or rider branch → HO).
     *
     * @param  object{branch_id?: mixed, company_id?: mixed}  $person
     */
    public static function forPerson(object $person): string
    {
        $branchId = isset($person->branch_id) && $person->branch_id !== null && $person->branch_id !== ''
            ? (int) $person->branch_id
            : null;
        $companyId = isset($person->company_id) && $person->company_id !== null && $person->company_id !== ''
            ? (int) $person->company_id
            : null;

        return self::forSubject($branchId, $companyId);
    }

    public static function nowForPerson(object $person): Carbon
    {
        return self::now(self::forPerson($person));
    }

    /**
     * Head-office / company calendar timezone.
     */
    public static function forCompany(?int $companyId): string
    {
        if ($companyId === null || $companyId <= 0) {
            return self::FALLBACK;
        }
        if (isset(self::$companyCache[$companyId])) {
            return self::$companyCache[$companyId];
        }

        $ho = CompanyLocationProfile::query()
            ->where('company_id', $companyId)
            ->where('entity_type', CompanyLocationProfile::TYPE_HEAD_OFFICE)
            ->first();

        $tz = self::normalize(is_array($ho?->vals ?? null) ? ($ho->vals['tz'] ?? null) : null);
        self::$companyCache[$companyId] = $tz;

        return $tz;
    }

    /**
     * Timezone for a branch location profile (applies Company Details inh['tz'] → HO).
     */
    public static function forBranch(?int $branchId, ?int $companyId = null): string
    {
        if ($branchId === null || $branchId <= 0) {
            return $companyId ? self::forCompany($companyId) : self::FALLBACK;
        }

        $cacheKey = $branchId.'|'.(int) $companyId;
        if (isset(self::$branchCache[$cacheKey])) {
            return self::$branchCache[$cacheKey];
        }

        $profile = CompanyLocationProfile::query()
            ->where('branch_id', $branchId)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->first();

        if (! $profile) {
            $tz = $companyId ? self::forCompany($companyId) : self::FALLBACK;
            self::$branchCache[$cacheKey] = $tz;

            return $tz;
        }

        $companyId = $companyId ?: (int) $profile->company_id;
        $vals = is_array($profile->vals) ? $profile->vals : [];
        $inh = is_array($profile->inh) ? $profile->inh : [];

        // Branch rows default to "Same as Head Office" for tz when inh key is unset (matches UI).
        $inheritsTz = $profile->isBranch()
            ? (array_key_exists('tz', $inh) ? (bool) $inh['tz'] : true)
            : false;

        if ($inheritsTz) {
            $tz = self::forCompany($companyId);
        } else {
            $raw = trim((string) ($vals['tz'] ?? ''));
            $tz = $raw !== '' ? self::normalize($raw) : self::forCompany($companyId);
        }

        self::$branchCache[$cacheKey] = $tz;

        return $tz;
    }

    /**
     * Duty/roster context: project (customer) branch first, then rider branch, then HO.
     */
    public static function forProject(?int $projectId, ?int $companyId = null, ?int $riderBranchId = null): string
    {
        $projectBranchId = null;
        if ($projectId !== null && $projectId > 0) {
            if (! isset(self::$projectCache[$projectId])) {
                $row = Customers::query()->where('id', $projectId)->first(['branch_id', 'company_id']);
                self::$projectCache[$projectId] = [
                    'branch_id' => $row?->branch_id !== null ? (int) $row->branch_id : null,
                    'company_id' => $row?->company_id !== null ? (int) $row->company_id : null,
                ];
            }
            $projectBranchId = self::$projectCache[$projectId]['branch_id'];
            if ($companyId === null) {
                $companyId = self::$projectCache[$projectId]['company_id'];
            }
        }

        if ($projectBranchId) {
            return self::forBranch($projectBranchId, $companyId);
        }
        if ($riderBranchId) {
            return self::forBranch($riderBranchId, $companyId);
        }

        return $companyId ? self::forCompany($companyId) : self::FALLBACK;
    }

    public static function forRider(Riders $rider): string
    {
        $companyId = (int) ($rider->company_id ?? 0) ?: null;
        $branchId = $rider->branch_id !== null && $rider->branch_id !== ''
            ? (int) $rider->branch_id
            : null;

        return self::forBranch($branchId, $companyId);
    }

    /**
     * Duty/roster/live ops clock: project (customer) branch preferred over rider branch.
     */
    public static function forRiderDuty(Riders $rider, ?int $projectId = null): string
    {
        $projectId = $projectId
            ?? ($rider->customer_id !== null && $rider->customer_id !== '' ? (int) $rider->customer_id : null);
        $companyId = (int) ($rider->company_id ?? 0) ?: null;
        $riderBranchId = $rider->branch_id !== null && $rider->branch_id !== ''
            ? (int) $rider->branch_id
            : null;

        return self::forProject($projectId, $companyId, $riderBranchId);
    }

    public static function nowForRiderDuty(Riders $rider, ?int $projectId = null): Carbon
    {
        return self::now(self::forRiderDuty($rider, $projectId));
    }

    /**
     * Parse a wall-clock time on a calendar date in the given timezone.
     */
    public static function parseLocalDateTime(string $dateYmd, string $timePart, ?string $tz = null): ?Carbon
    {
        $tz = self::normalize($tz);
        $timePart = trim($timePart);
        if ($dateYmd === '' || $timePart === '') {
            return null;
        }

        try {
            // H:i:s or H:i from roster_shifts
            if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $timePart)) {
                $normalized = strlen($timePart) === 5 ? $timePart.':00' : $timePart;

                return Carbon::createFromFormat('Y-m-d H:i:s', $dateYmd.' '.$normalized, $tz);
            }

            return Carbon::parse($dateYmd.' '.$timePart, $tz);
        } catch (Throwable) {
            return null;
        }
    }
}
