<?php

namespace App\Services\Rider;

use App\Models\RiderHistory;
use App\Models\Riders;
use Illuminate\Support\Facades\Schema;

class RiderHistoricalIdResolver
{
    /** @var array<string, Riders|null|false> */
    private array $cache = [];

    public function resolve(string $businessId, string $activityDate): ?Riders
    {
        $code = trim($businessId);
        $date = trim($activityDate);
        if ($code === '' || $date === '') {
            return null;
        }

        $cacheKey = $code . '|' . $date;
        if (array_key_exists($cacheKey, $this->cache)) {
            $cached = $this->cache[$cacheKey];

            return $cached instanceof Riders ? $cached : null;
        }

        $current = Riders::query()->where('rider_id', $code)->first();
        if ($current) {
            $this->cache[$cacheKey] = $current;

            return $current;
        }

        $historical = $this->resolveFromHistory($code, $date);
        $this->cache[$cacheKey] = $historical;

        return $historical;
    }

    private function resolveFromHistory(string $code, string $activityDate): ?Riders
    {
        if (! Schema::hasTable('rider_histories')) {
            return null;
        }

        $events = RiderHistory::query()
            ->whereIn('event_type', ['field_change', 'field_cleared'])
            ->where('meta->column', 'rider_id')
            ->where(function ($q) use ($code) {
                $q->where('meta->previous_value', $code)
                    ->orWhere('meta->new_value', $code);
            })
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get(['id', 'rider_id', 'meta', 'effective_date']);

        if ($events->isEmpty()) {
            return null;
        }

        /** @var array<int, list<array{0: string, 1: ?string}>> $intervalsByRider */
        $intervalsByRider = [];
        /** @var array<int, ?string> $holdingSince */
        $holdingSince = [];

        foreach ($events as $event) {
            $riderPk = (int) $event->rider_id;
            if ($riderPk <= 0) {
                continue;
            }

            $meta = is_array($event->meta) ? $event->meta : [];
            $prev = trim((string) ($meta['previous_value'] ?? ''));
            $new = trim((string) ($meta['new_value'] ?? ''));
            $effective = $event->effective_date
                ? $event->effective_date->format('Y-m-d')
                : null;
            if ($effective === null) {
                continue;
            }

            if (! isset($intervalsByRider[$riderPk])) {
                $intervalsByRider[$riderPk] = [];
                $holdingSince[$riderPk] = null;
            }

            $gained = $new === $code;
            $released = $prev === $code && $new !== $code;

            if ($gained) {
                $holdingSince[$riderPk] = $effective;
            }

            if ($released) {
                $start = $holdingSince[$riderPk] ?? '0000-01-01';
                $intervalsByRider[$riderPk][] = [$start, $effective];
                $holdingSince[$riderPk] = null;
            }
        }

        $candidateIds = [];
        foreach ($intervalsByRider as $riderPk => $intervals) {
            $openStart = $holdingSince[$riderPk] ?? null;
            $rider = Riders::withTrashed()->find($riderPk);
            if (! $rider) {
                continue;
            }

            if ($openStart !== null && (string) ($rider->rider_id ?? '') === $code) {
                $intervals[] = [$openStart, null];
            } elseif ($openStart === null && (string) ($rider->rider_id ?? '') === $code) {
                // Current still holds code but gain event missing — treat as held since earliest history.
                $intervals[] = ['0000-01-01', null];
            }

            foreach ($intervals as [$start, $end]) {
                if ($activityDate < $start) {
                    continue;
                }
                if ($end !== null && $activityDate >= $end) {
                    continue;
                }
                $candidateIds[$riderPk] = true;
                break;
            }
        }

        if (count($candidateIds) !== 1) {
            return null;
        }

        $id = (int) array_key_first($candidateIds);

        return Riders::withTrashed()->find($id);
    }
}
