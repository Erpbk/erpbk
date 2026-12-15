<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('riders', 'wps_salary')) {
            Schema::table('riders', function (Blueprint $table) {
                $table->decimal('wps_salary', 12, 2)->nullable()->after('wps');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('riders', 'wps_salary')) {
            Schema::table('riders', function (Blueprint $table) {
                $table->dropColumn('wps_salary');
            });
        }
    }
};
