<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('liveactivities')) {
            return;
        }

        Schema::table('liveactivities', function (Blueprint $table) {
            if (! Schema::hasColumn('liveactivities', 'first_login_at')) {
                $table->time('first_login_at')->nullable()->after('login_hr');
            }
            if (! Schema::hasColumn('liveactivities', 'logout_at')) {
                $table->time('logout_at')->nullable()->after('first_login_at');
            }
            if (! Schema::hasColumn('liveactivities', 'sessions_json')) {
                $table->json('sessions_json')->nullable()->after('logout_at');
            }
        });

        if (! $this->indexExists('liveactivities', 'liveactivities_rider_date_index')) {
            Schema::table('liveactivities', function (Blueprint $table) {
                $table->index(['rider_id', 'date'], 'liveactivities_rider_date_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('liveactivities')) {
            return;
        }

        if ($this->indexExists('liveactivities', 'liveactivities_rider_date_index')) {
            Schema::table('liveactivities', function (Blueprint $table) {
                $table->dropIndex('liveactivities_rider_date_index');
            });
        }

        Schema::table('liveactivities', function (Blueprint $table) {
            foreach (['sessions_json', 'logout_at', 'first_login_at'] as $column) {
                if (Schema::hasColumn('liveactivities', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $database = Schema::getConnection()->getDatabaseName();
        $row = DB::selectOne(
            'SELECT 1 AS ok FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $index]
        );

        return $row !== null;
    }
};
