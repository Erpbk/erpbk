<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'duty_req_orders')) {
                $table->unsignedInteger('duty_req_orders')->nullable()->after('status');
            }
            if (! Schema::hasColumn('customers', 'duty_req_hours')) {
                $table->decimal('duty_req_hours', 8, 2)->nullable()->after('duty_req_orders');
            }
            if (! Schema::hasColumn('customers', 'duty_req_mode')) {
                $table->string('duty_req_mode', 16)->nullable()->after('duty_req_hours');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            foreach (['duty_req_mode', 'duty_req_hours', 'duty_req_orders'] as $col) {
                if (Schema::hasColumn('customers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
