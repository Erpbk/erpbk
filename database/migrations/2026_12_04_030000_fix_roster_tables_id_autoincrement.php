<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Some MySQL dumps / recreate paths left roster* id columns as PK without AUTO_INCREMENT.
     * Eloquent inserts then fail with: Field 'id' doesn't have a default value.
     */
    public function up(): void
    {
        foreach (['roster', 'roster_rider_settings', 'roster_favourites'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $col = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'id'");
            if (! $col) {
                continue;
            }

            $extra = strtolower((string) ($col->Extra ?? ''));
            if (str_contains($extra, 'auto_increment')) {
                continue;
            }

            $maxId = (int) (DB::table($table)->max('id') ?? 0);
            $next = max(1, $maxId + 1);

            DB::statement("ALTER TABLE `{$table}` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next}");
        }
    }

    public function down(): void
    {
        // Irreversible on purpose — removing AUTO_INCREMENT would break inserts again.
    }
};
