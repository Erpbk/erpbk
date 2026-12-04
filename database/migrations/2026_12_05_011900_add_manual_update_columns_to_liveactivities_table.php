<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('liveactivities')) {
            return;
        }

        Schema::table('liveactivities', function (Blueprint $table) {
            if (! Schema::hasColumn('liveactivities', 'shifts')) {
                $table->json('shifts')->nullable()->after('sessions_json');
            }
            if (! Schema::hasColumn('liveactivities', 'shift_attendance')) {
                $table->json('shift_attendance')->nullable()->after('shifts');
            }
            if (! Schema::hasColumn('liveactivities', 'live_status')) {
                $table->string('live_status', 16)->nullable()->after('shift_attendance');
            }
            if (! Schema::hasColumn('liveactivities', 'online_minutes')) {
                $table->unsignedInteger('online_minutes')->nullable()->after('live_status');
            }
            if (! Schema::hasColumn('liveactivities', 'online_saved_at')) {
                $table->dateTime('online_saved_at')->nullable()->after('online_minutes');
            }
            if (! Schema::hasColumn('liveactivities', 'went_offline_at')) {
                $table->time('went_offline_at')->nullable()->after('online_saved_at');
            }
            if (! Schema::hasColumn('liveactivities', 'login_at')) {
                $table->dateTime('login_at')->nullable()->after('went_offline_at');
            }
            if (! Schema::hasColumn('liveactivities', 'orders_manual')) {
                $table->unsignedInteger('orders_manual')->nullable()->after('login_at');
            }
            if (! Schema::hasColumn('liveactivities', 'status_manual')) {
                $table->string('status_manual', 32)->nullable()->after('orders_manual');
            }
            if (! Schema::hasColumn('liveactivities', 'area')) {
                $table->string('area', 191)->nullable()->after('status_manual');
            }
            if (! Schema::hasColumn('liveactivities', 'alerts')) {
                $table->json('alerts')->nullable()->after('area');
            }
            if (! Schema::hasColumn('liveactivities', 'note')) {
                $table->text('note')->nullable()->after('alerts');
            }
            if (! Schema::hasColumn('liveactivities', 'manual_updated_by')) {
                $table->unsignedBigInteger('manual_updated_by')->nullable()->after('note');
            }
            if (! Schema::hasColumn('liveactivities', 'manual_updated_at')) {
                $table->dateTime('manual_updated_at')->nullable()->after('manual_updated_by');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('liveactivities')) {
            return;
        }

        Schema::table('liveactivities', function (Blueprint $table) {
            foreach ([
                'manual_updated_at',
                'manual_updated_by',
                'note',
                'alerts',
                'area',
                'status_manual',
                'orders_manual',
                'login_at',
                'went_offline_at',
                'online_saved_at',
                'online_minutes',
                'live_status',
                'shift_attendance',
                'shifts',
            ] as $column) {
                if (Schema::hasColumn('liveactivities', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
