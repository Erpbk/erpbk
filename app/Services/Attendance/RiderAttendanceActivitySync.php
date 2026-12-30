<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Customers;
use App\Models\RiderActivities;
use App\Models\Riders;
use App\Support\RiderActivityProject;
use Carbon\Carbon;

class RiderAttendanceActivitySync
{
    /** @var list<string> */
    public const RIDER_METRIC_KEYS = [
        'total_orders',
        'working_hours',
        'cancelled_orders',
        'rejected_orders',
    ];

    /** @var list<string> */
    public const RIDER_ACTIVITY_EXTRA_KEYS = [
        'ontime_orders_percentage',
    ];

    /**
     * Mark or update rider attendance from imported / activity row data.
     *
     * Activity rows with 0 login hours and 0 orders are "off" for activities
     * insights only — they must not create/update an attendance mark (present/absent).
     *
     * @param  array<string, int|float|null>  $metricData
     */
    public static function syncAttendanceFromActivity(
        Riders $rider,
        string $date,
        array $metricData,
        ?string $status = 'present'
    ): ?Attendance {
        $normalizedDate = self::normalizeDate($date);
        $hours = array_key_exists('working_hours', $metricData)
            ? (float) self::castMetricValue('working_hours', $metricData['working_hours'])
            : null;
        $orders = array_key_exists('total_orders', $metricData)
            ? (int) self::castMetricValue('total_orders', $metricData['total_orders'])
            : null;

        // Explicit status from attendance import still applies; activity-metric sync skips off days.
        $explicitStatus = $status !== null && $status !== ''
            ? self::normalizeAttendanceStatus($status)
            : null;
        $isOffDay = ($hours !== null && $hours <= 0) && ($orders !== null && $orders <= 0);

        if ($isOffDay && ($status === null || $status === '' || $explicitStatus === 'present')) {
            // Clear a prior auto-synced present/absent-on-zero mark so the day stays unmarked.
            Attendance::query()
                ->where('ref_id', $rider->id)
                ->where('ref_type', 'rider')
                ->whereDate('date', $normalizedDate)
                ->whereIn('status', ['present', 'absent'])
                ->where(function ($q) {
                    $q->where('working_hours', '<=', 0)->orWhereNull('working_hours');
                })
                ->where(function ($q) {
                    $q->where('total_orders', '<=', 0)->orWhereNull('total_orders');
                })
                ->delete();

            return null;
        }

        $payload = [
            'ref_id' => $rider->id,
            'ref_type' => 'rider',
            'branch_id' => $rider->branch_id,
            'date' => $normalizedDate,
            'status' => $explicitStatus ?? 'present',
        ];

        foreach (self::RIDER_METRIC_KEYS as $key) {
            if (!array_key_exists($key, $metricData)) {
                continue;
            }
            $payload[$key] = self::castMetricValue($key, $metricData[$key]);
        }

        return Attendance::updateOrCreate(
            [
                'ref_id' => $rider->id,
                'ref_type' => 'rider',
                'date' => $normalizedDate,
            ],
            $payload
        );
    }

    /**
     * Persist rider activity when attendance is saved for a rider.
     *
     * @param  array<string, int|float|null>  $syncData
     */
    public static function syncActivityFromAttendance(
        int $riderId,
        string $date,
        array $syncData = [],
        mixed $projectId = null
    ): ?RiderActivities {
        $rider = Riders::find($riderId);
        if (!$rider) {
            return null;
        }

        $normalizedDate = self::normalizeDate($date);
        $activityPayload = [];

        $displayRiderId = self::resolveDisplayRiderId($rider);
        if ($displayRiderId !== null) {
            $activityPayload['d_rider_id'] = $displayRiderId;
        }

        if (!empty($rider->company_id)) {
            $activityPayload['company_id'] = $rider->company_id;
        }

        $projectId = RiderActivityProject::resolveWriteId(
            $projectId ?? ($syncData['customer_id'] ?? null),
            $rider
        );
        $activityPayload['customer_id'] = $projectId;

        $deliveredOrders = null;
        $loginHr = null;

        if (array_key_exists('total_orders', $syncData) && $syncData['total_orders'] !== null) {
            $deliveredOrders = (int) $syncData['total_orders'];
            $activityPayload['delivered_orders'] = $deliveredOrders;
        }
        if (array_key_exists('rejected_orders', $syncData) && $syncData['rejected_orders'] !== null) {
            $activityPayload['rejected_orders'] = (int) $syncData['rejected_orders'];
        }
        if (array_key_exists('working_hours', $syncData) && $syncData['working_hours'] !== null) {
            $loginHr = (float) $syncData['working_hours'];
            $activityPayload['login_hr'] = $loginHr;
        }
        if (array_key_exists('ontime_orders_percentage', $syncData) && $syncData['ontime_orders_percentage'] !== null) {
            $activityPayload['ontime_orders_percentage'] = self::normalizeOntimePercentage(
                $syncData['ontime_orders_percentage']
            );
        }

        if ($deliveredOrders !== null || $loginHr !== null) {
            $projectCustomer = RiderActivityProject::customerById($projectId);
            if (! $projectCustomer) {
                $rider->loadMissing('customer');
                $projectCustomer = $rider->customer;
            }
            $activityPayload['delivery_rating'] = self::resolveDeliveryRating(
                (float) ($loginHr ?? 0),
                (int) ($deliveredOrders ?? 0),
                $projectCustomer
            );
        }

        // Match by whereDate (DATE/DATETIME quirks). Also reclaim orphan rows
        // (null company_id) so we update the hollow shell the roster already shows
        // instead of inserting a second row with orders that the grid never reads.
        $matchQuery = function ($query) use ($rider, $normalizedDate, $projectId) {
            $query->where('rider_id', $rider->id)
                ->whereDate('date', $normalizedDate);
            if ($projectId) {
                $query->where(function ($inner) use ($projectId) {
                    $inner->where('customer_id', $projectId)->orWhereNull('customer_id');
                });
            }

            return $query->orderByDesc('id');
        };

        $matches = $matchQuery(RiderActivities::query())->get();

        if ($matches->isEmpty()) {
            $matches = $matchQuery(RiderActivities::withoutGlobalScopes())->get();
        }

        if ($matches->isNotEmpty()) {
            /** @var RiderActivities $keep */
            $keep = $matches->first();
            $keep->fill($activityPayload);
            $keep->date = $normalizedDate;
            if (
                ($keep->company_id === null || $keep->company_id === '')
                && ! empty($rider->company_id)
            ) {
                $keep->company_id = $rider->company_id;
            }
            $keep->save();

            // Collapse duplicates: leftover 0-order shells would still paint Absent.
            $matches->slice(1)->each(function (RiderActivities $dup): void {
                $dup->delete();
            });

            return $keep->fresh() ?? $keep;
        }

        return RiderActivities::query()->create(array_merge(
            [
                'rider_id' => $rider->id,
                'date' => $normalizedDate,
                'customer_id' => $projectId,
            ],
            $activityPayload
        ));
    }

    /**
     * Build rider activity sync data from saved attendance and request input.
     *
     * @return array<string, int|float|null>
     */
    public static function syncDataFromAttendance(Attendance $attendance, array $input = []): array
    {
        $syncData = self::syncDataFromRequest($input);

        $fallback = [
            'total_orders' => $attendance->total_orders,
            'working_hours' => $attendance->working_hours,
            'rejected_orders' => $attendance->rejected_orders,
            'cancelled_orders' => $attendance->cancelled_orders,
        ];

        foreach ($fallback as $key => $value) {
            if ((!array_key_exists($key, $syncData) || $syncData[$key] === null) && $value !== null && $value !== '') {
                $syncData[$key] = self::castMetricValue($key, $value);
            }
        }

        if (
            (!array_key_exists('working_hours', $syncData) || $syncData['working_hours'] === null)
            && $attendance->check_in
            && $attendance->check_out
        ) {
            $syncData['working_hours'] = self::calculateWorkingHours(
                $attendance->check_in,
                $attendance->check_out
            );
        }

        return $syncData;
    }

    /**
     * @return array<string, int|float|null>
     */
    public static function metricDataFromRequest(array $input): array
    {
        return self::extractSyncData($input, self::RIDER_METRIC_KEYS);
    }

    /**
     * @return array<string, int|float|null>
     */
    public static function syncDataFromRequest(array $input): array
    {
        return self::extractSyncData(
            $input,
            array_merge(self::RIDER_METRIC_KEYS, self::RIDER_ACTIVITY_EXTRA_KEYS)
        );
    }

    public static function normalizeAttendanceStatus(?string $status): string
    {
        $value = strtolower(trim((string) $status));

        return match (true) {
            str_contains($value, 'absent') => 'absent',
            str_contains($value, 'late') => 'late',
            str_contains($value, 'half') => 'half day',
            str_contains($value, 'weekend') => 'weekend',
            str_contains($value, 'holiday') => 'weekend',
            str_contains($value, 'leave') => 'on leave',
            default => 'present',
        };
    }

    public static function normalizeDate(string $date): string
    {
        return Carbon::parse($date)->format('Y-m-d');
    }

    public static function formatOntimePercentageDisplay(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $numeric = (float) $value;

        return number_format($numeric <= 1 ? $numeric * 100 : $numeric, 2);
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, int|float|null>
     */
    private static function extractSyncData(array $input, array $keys): array
    {
        $data = [];

        foreach ($keys as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }

            $value = $input[$key];
            if ($value === '' || $value === null) {
                continue;
            }

            if ($key === 'ontime_orders_percentage') {
                $data[$key] = self::normalizeOntimePercentage($value);
                continue;
            }

            $data[$key] = self::castMetricValue($key, $value);
        }

        return $data;
    }

    private static function normalizeOntimePercentage(mixed $value): ?float
    {
        if ($value === '' || $value === null) {
            return null;
        }

        $normalized = (float) str_replace('%', '', (string) $value);
        if ($normalized > 1) {
            $normalized /= 100;
        }

        return max(0, min(1, $normalized));
    }

    private static function castMetricValue(string $key, mixed $value): int|float|null
    {
        if ($value === '' || $value === null) {
            return null;
        }

        if ($key === 'working_hours') {
            return max(0, (float) $value);
        }

        return max(0, (int) $value);
    }

    private static function calculateWorkingHours(mixed $checkIn, mixed $checkOut): float
    {
        $start = Carbon::parse($checkIn);
        $end = Carbon::parse($checkOut);

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        return round($start->diffInMinutes($end) / 60, 2);
    }

    private static function resolveDeliveryRating(
        float $loginHr,
        int $deliveredOrders,
        ?Customers $customer = null
    ): string {
        return Customers::deliveryRatingValue($customer, $loginHr, (float) $deliveredOrders);
    }

    private static function resolveDisplayRiderId(Riders $rider): ?string
    {
        $riderId = trim((string) ($rider->rider_id ?? ''));

        return $riderId !== '' ? $riderId : null;
    }
}
