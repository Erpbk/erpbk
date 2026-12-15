<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('liveactivities') || ! Schema::hasColumn('liveactivities', 'd_rider_id')) {
            return;
        }

        // External courier codes (e.g. Amazon alphanumeric IDs) must not use BIGINT.
        DB::statement(
            'ALTER TABLE `liveactivities` MODIFY `d_rider_id` VARCHAR(255) NULL'
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('liveactivities') || ! Schema::hasColumn('liveactivities', 'd_rider_id')) {
            return;
        }

        DB::statement(
            'ALTER TABLE `liveactivities` MODIFY `d_rider_id` BIGINT(20) UNSIGNED NULL'
        );
    }
};
