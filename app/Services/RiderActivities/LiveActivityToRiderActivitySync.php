<?php

namespace App\Services\RiderActivities;

use App\Models\RiderActivities;
use App\Models\Riders;
use App\Models\liveactivities;
use App\Support\RiderActivityProject;

/**
 * Push Live day login/logout (and metrics when creating) onto rider_activities.
 */
class LiveActivityToRiderActivitySync
{
    public static function syncFromLive(liveactivities $live): void
    {
        $riderId = (int) ($live->rider_id ?? 0);
        $date = self::dateString($live->date);
        if ($riderId <= 0 || $date === null) {
            return;
        }

        $projectId = self::projectIdForLive($live);
        $loginAt = $live->login_at;
        $logoutAt = self::effectiveLogoutHms($live);

        $existing = self::activityQuery($riderId, $date, $projectId)->first();

        if ($existing) {
            $updates = [];
            if ($loginAt !== null) {
                $updates['login_at'] = $loginAt;
            }
            if ($logoutAt !== null) {
                $updates['logout_at'] = $logoutAt;
            }
            if ($projectId && ! $existing->customer_id) {
                $updates['customer_id'] = $projectId;
            }
            if ($updates !== []) {
                $existing->fill($updates);
                $existing->save();
            }

            return;
        }

        // Creating: include core metrics so past cards are not hollow Absent shells.
        $payload = [
            'rider_id' => $riderId,
            'customer_id' => $projectId,
            'd_rider_id' => $live->d_rider_id,
            'date' => $date,
            'payout_type' => $live->payout_type,
            'login_hr' => $live->login_hr ?? 0,
            'delivered_orders' => $live->delivered_orders ?? 0,
            'rejected_orders' => $live->rejected_orders,
            'ontime_orders_percentage' => $live->ontime_orders_percentage,
            'delivery_rating' => $live->delivery_rating,
        ];
        if ($loginAt !== null) {
            $payload['login_at'] = $loginAt;
        }
        if ($logoutAt !== null) {
            $payload['logout_at'] = $logoutAt;
        }

        RiderActivities::query()->create($payload);
    }

    /**
     * Fill null activity times from the matching Live row (Activities import path).
     */
    public static function fillMissingTimesFromLive(RiderActivities $activity): void
    {
        $needsLogin = $activity->login_at === null;
        $needsLogout = $activity->logout_at === null || $activity->logout_at === '';
        if (! $needsLogin && ! $needsLogout) {
            return;
        }

        $riderId = (int) ($activity->rider_id ?? 0);
        $date = self::dateString($activity->date);
        if ($riderId <= 0 || $date === null) {
            return;
        }

        $projectId = RiderActivityProject::normalizeId($activity->customer_id);
        $liveQuery = liveactivities::query()
            ->where('rider_id', $riderId)
            ->whereDate('date', $date);
        if ($projectId) {
            $liveQuery->where(function ($q) use ($projectId) {
                $q->where('customer_id', $projectId)->orWhereNull('customer_id');
            });
        }
        $live = $liveQuery->orderByDesc('id')->first();

        if (! $live) {
            return;
        }

        $updates = [];
        if ($needsLogin && $live->login_at !== null) {
            $updates['login_at'] = $live->login_at;
        }
        if ($needsLogout) {
            $logout = self::effectiveLogoutHms($live);
            if ($logout !== null) {
                $updates['logout_at'] = $logout;
            }
        }

        if ($updates !== []) {
            $activity->fill($updates);
            $activity->save();
        }
    }

    public static function effectiveLogoutHms(liveactivities $live): ?string
    {
        $fromLogout = ActivityClockTime::toHms($live->logout_at);
        if ($fromLogout !== null) {
            return $fromLogout;
        }

        return ActivityClockTime::toHms($live->went_offline_at);
    }

    private static function projectIdForLive(liveactivities $live): ?int
    {
        $fromLive = RiderActivityProject::normalizeId($live->customer_id ?? null);
        if ($fromLive) {
            return $fromLive;
        }

        $rider = Riders::query()->find((int) ($live->rider_id ?? 0));

        return RiderActivityProject::forRider($rider);
    }

    private static function activityQuery(int $riderId, string $date, ?int $projectId)
    {
        $query = RiderActivities::query()
            ->where('rider_id', $riderId)
            ->whereDate('date', $date);
        if ($projectId) {
            $query->where('customer_id', $projectId);
        }

        return $query;
    }

    private static function dateString(mixed $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        try {
            return \Carbon\Carbon::parse((string) $date)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
