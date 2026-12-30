<?php

use App\Models\Riders;
use App\Support\AppTimezone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riders')) {
            return;
        }

        $from = AppTimezone::now()->toDateString();

        if (Schema::hasTable('roster')) {
            DB::delete(
                'DELETE roster FROM roster
                 INNER JOIN riders ON riders.id = roster.rider_id
                 WHERE roster.date >= ?
                   AND (
                     riders.customer_id IS NULL
                     OR riders.customer_id = 0
                     OR roster.project_id <> riders.customer_id
                   )',
                [$from]
            );
        }

        if (Schema::hasTable('roster_shifts')) {
            DB::delete(
                'DELETE roster_shifts FROM roster_shifts
                 INNER JOIN riders ON riders.id = roster_shifts.rider_id
                 WHERE roster_shifts.roster_date >= ?
                   AND (
                     riders.customer_id IS NULL
                     OR riders.customer_id = 0
                     OR roster_shifts.project_id <> riders.customer_id
                   )',
                [$from]
            );
        }

        $hasRoster = Schema::hasTable('roster');
        $hasShifts = Schema::hasTable('roster_shifts');
        if (! $hasRoster && ! $hasShifts) {
            return;
        }

        Riders::withTrashed()->orderBy('id')->chunkById(200, function ($riders) use ($from, $hasRoster, $hasShifts) {
            foreach ($riders as $rider) {
                if (strtolower(Riders::historyStatusLabel($rider)) === 'active') {
                    continue;
                }
                $riderId = (int) $rider->id;
                if ($hasShifts) {
                    DB::table('roster_shifts')
                        ->where('rider_id', $riderId)
                        ->whereDate('roster_date', '>=', $from)
                        ->delete();
                }
                if ($hasRoster) {
                    DB::table('roster')
                        ->where('rider_id', $riderId)
                        ->whereDate('date', '>=', $from)
                        ->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Cleared leftover future duty cannot be restored.
    }
};
