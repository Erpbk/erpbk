<?php

namespace App\Support;

use App\Models\Customers;
use App\Models\Riders;

class RiderActivityProject
{
    public static function normalizeId(mixed $id): ?int
    {
        $id = (int) $id;

        return $id > 0 ? $id : null;
    }

    public static function forRider(?Riders $rider): ?int
    {
        return self::normalizeId($rider?->customer_id ?? null);
    }

    public static function customerById(mixed $id): ?Customers
    {
        $normalized = self::normalizeId($id);

        return $normalized ? Customers::query()->find($normalized) : null;
    }

    /**
     * Project to write onto an activity row from attendance / forms.
     */
    public static function resolveWriteId(mixed $requested, ?Riders $rider, mixed $existing = null): ?int
    {
        return self::normalizeId($requested)
            ?? self::normalizeId($existing)
            ?? self::forRider($rider);
    }

    public static function applyFilter($query, mixed $projectId): void
    {
        $id = self::normalizeId($projectId);
        if ($id) {
            $query->where($query->getModel()->getTable().'.customer_id', $id);
        }
    }

    /**
     * Keep rows for the viewed project. Null activity project falls back to the rider's current project.
     */
    public static function rowMatches(?int $rowProjectId, ?int $wantedProjectId, ?int $riderCurrentProjectId = null): bool
    {
        if ($wantedProjectId === null || $wantedProjectId <= 0) {
            return true;
        }

        $rowId = self::normalizeId($rowProjectId);
        if ($rowId !== null) {
            return $rowId === $wantedProjectId;
        }

        return self::normalizeId($riderCurrentProjectId) === $wantedProjectId;
    }

    public static function customerForActivity($activity): ?Customers
    {
        $id = self::normalizeId($activity->customer_id ?? null);
        if ($id) {
            if (is_object($activity) && method_exists($activity, 'relationLoaded') && $activity->relationLoaded('project') && $activity->project) {
                return $activity->project;
            }

            return Customers::query()->find($id);
        }

        $rider = $activity->rider ?? null;
        if ($rider && method_exists($rider, 'loadMissing')) {
            $rider->loadMissing('customer');

            return $rider->customer;
        }

        $fallbackId = self::normalizeId($rider->customer_id ?? null);

        return $fallbackId ? Customers::query()->find($fallbackId) : null;
    }

    public static function nameForActivity($activity): string
    {
        $customer = self::customerForActivity($activity);
        $name = trim((string) ($customer?->name ?? ''));

        return $name !== '' ? $name : '-';
    }

    /**
     * Consecutive project stints from activity days. Returning to an earlier project starts a new stint.
     *
     * @param  iterable<int, object>  $activities
     * @return list<array{customer_id:?int, date_from:string, date_to:string, dates:list<string>, rows:list<object>}>
     */
    public static function stints(iterable $activities): array
    {
        $sorted = collect($activities)->sortBy(function ($row) {
            $date = $row->date ?? '';
            if ($date instanceof \DateTimeInterface) {
                $date = $date->format('Y-m-d');
            }

            return sprintf('%s-%010d', (string) $date, (int) ($row->id ?? 0));
        })->values();

        $stints = [];
        $current = null;
        foreach ($sorted as $row) {
            $date = $row->date ?? '';
            if ($date instanceof \DateTimeInterface) {
                $date = $date->format('Y-m-d');
            }
            $date = substr((string) $date, 0, 10);
            if ($date === '') {
                continue;
            }
            $projectId = self::normalizeId($row->customer_id ?? null);
            if ($current === null || $current['customer_id'] !== $projectId) {
                if ($current !== null) {
                    $stints[] = $current;
                }
                $current = [
                    'customer_id' => $projectId,
                    'date_from' => $date,
                    'date_to' => $date,
                    'dates' => [$date],
                    'rows' => [$row],
                ];
                continue;
            }
            $current['date_to'] = $date;
            $current['dates'][] = $date;
            $current['rows'][] = $row;
        }
        if ($current !== null) {
            $stints[] = $current;
        }

        return $stints;
    }
}
