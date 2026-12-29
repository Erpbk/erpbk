<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fuel_data')) {
            return;
        }

        $existing = collect(DB::select('SHOW INDEX FROM fuel_data'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        Schema::table('fuel_data', function (Blueprint $table) use ($existing) {
            if (Schema::hasColumn('fuel_data', 'company_id') && ! in_array('idx_fuel_data_company_billing_month', $existing, true)) {
                $table->index(['company_id', 'billing_month'], 'idx_fuel_data_company_billing_month');
            }
            if (! in_array('idx_fuel_data_rider_billing_month', $existing, true)) {
                $table->index(['rider_id', 'billing_month'], 'idx_fuel_data_rider_billing_month');
            }
            if (! in_array('idx_fuel_data_inv_id', $existing, true)) {
                $table->index('inv_id', 'idx_fuel_data_inv_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('fuel_data')) {
            return;
        }

        $existing = collect(DB::select('SHOW INDEX FROM fuel_data'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        Schema::table('fuel_data', function (Blueprint $table) use ($existing) {
            if (in_array('idx_fuel_data_company_billing_month', $existing, true)) {
                $table->dropIndex('idx_fuel_data_company_billing_month');
            }
            if (in_array('idx_fuel_data_rider_billing_month', $existing, true)) {
                $table->dropIndex('idx_fuel_data_rider_billing_month');
            }
            if (in_array('idx_fuel_data_inv_id', $existing, true)) {
                $table->dropIndex('idx_fuel_data_inv_id');
            }
        });
    }
};
