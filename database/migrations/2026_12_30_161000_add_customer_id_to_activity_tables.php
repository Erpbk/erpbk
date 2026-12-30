<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addCustomerId('rider_activities');
        $this->addCustomerId('liveactivities');
        $this->backfill('rider_activities');
        $this->backfill('liveactivities');
        $this->collapseDuplicates('rider_activities');
        $this->collapseDuplicates('liveactivities');
        $this->addUnique('rider_activities', 'rider_activities_rider_date_customer_unique');
        $this->addUnique('liveactivities', 'liveactivities_rider_date_customer_unique');
    }

    public function down(): void
    {
        $this->dropCustomerId('rider_activities', 'rider_activities_rider_date_customer_unique');
        $this->dropCustomerId('liveactivities', 'liveactivities_rider_date_customer_unique');
    }

    private function addCustomerId(string $table): void
    {
        if (! Schema::hasTable($table) || Schema::hasColumn($table, 'customer_id')) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            $blueprint->unsignedBigInteger('customer_id')->nullable()->after('rider_id');
            $blueprint->index('customer_id', $table.'_customer_id_index');
        });
    }

    private function backfill(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'customer_id')) {
            return;
        }

        $hasHistory = Schema::hasTable('rider_histories') && Schema::hasColumn('rider_histories', 'customer_id');
        $hasRiders = Schema::hasTable('riders');

        DB::table($table)
            ->whereNull('customer_id')
            ->whereNotNull('rider_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $hasHistory, $hasRiders) {
                $riderIds = collect($rows)->pluck('rider_id')->unique()->filter()->all();
                $currentByRider = [];
                if ($hasRiders && $riderIds !== []) {
                    $currentByRider = DB::table('riders')
                        ->whereIn('id', $riderIds)
                        ->pluck('customer_id', 'id')
                        ->all();
                }

                $historyByRider = [];
                if ($hasHistory && $riderIds !== []) {
                    $historyRows = DB::table('rider_histories')
                        ->whereIn('rider_id', $riderIds)
                        ->whereNotNull('customer_id')
                        ->where('customer_id', '!=', '')
                        ->orderBy('effective_date')
                        ->orderBy('id')
                        ->get(['rider_id', 'customer_id', 'effective_date']);
                    foreach ($historyRows as $history) {
                        $historyByRider[(int) $history->rider_id][] = $history;
                    }
                }

                foreach ($rows as $row) {
                    $riderId = (int) $row->rider_id;
                    $date = substr((string) $row->date, 0, 10);
                    $projectId = null;
                    foreach ($historyByRider[$riderId] ?? [] as $history) {
                        $effective = substr((string) $history->effective_date, 0, 10);
                        if ($effective !== '' && $effective <= $date) {
                            $candidate = (int) $history->customer_id;
                            if ($candidate > 0) {
                                $projectId = $candidate;
                            }
                        }
                    }
                    if ($projectId === null) {
                        $current = (int) ($currentByRider[$riderId] ?? 0);
                        $projectId = $current > 0 ? $current : null;
                    }
                    if ($projectId !== null) {
                        DB::table($table)->where('id', $row->id)->update(['customer_id' => $projectId]);
                    }
                }
            });
    }

    private function collapseDuplicates(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'customer_id')) {
            return;
        }

        $dupes = DB::table($table)
            ->select('rider_id', 'date', 'customer_id', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('rider_id')
            ->whereNotNull('date')
            ->groupBy('rider_id', 'date', 'customer_id')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($dupes as $dupe) {
            $query = DB::table($table)
                ->where('rider_id', $dupe->rider_id)
                ->whereDate('date', $dupe->date)
                ->where('id', '!=', $dupe->keep_id);
            if ($dupe->customer_id === null) {
                $query->whereNull('customer_id');
            } else {
                $query->where('customer_id', $dupe->customer_id);
            }
            $query->delete();
        }
    }

    private function addUnique(string $table, string $index): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'customer_id') || $this->indexExists($table, $index)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($index) {
            $blueprint->unique(['rider_id', 'date', 'customer_id'], $index);
        });
    }

    private function dropCustomerId(string $table, string $index): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $index) {
            if ($this->indexExists($table, $index)) {
                $blueprint->dropUnique($index);
            }
            if (Schema::hasColumn($table, 'customer_id')) {
                $blueprint->dropColumn('customer_id');
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $rows = DB::select('SHOW INDEX FROM `'.$table.'` WHERE Key_name = ?', [$index]);

        return $rows !== [];
    }
};
