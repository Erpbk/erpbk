<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_template_variables')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE whatsapp_template_variables MODIFY placeholder_key VARCHAR(255) NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('whatsapp_template_variables')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("UPDATE whatsapp_template_variables SET placeholder_key = '' WHERE placeholder_key IS NULL");
            DB::statement('ALTER TABLE whatsapp_template_variables MODIFY placeholder_key VARCHAR(255) NOT NULL');
        }
    }
};
