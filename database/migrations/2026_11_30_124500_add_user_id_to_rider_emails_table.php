<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rider_emails')) {
            return;
        }

        Schema::table('rider_emails', function (Blueprint $table) {
            if (! Schema::hasColumn('rider_emails', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('rider_id');
                $table->index('user_id', 'idx_rider_emails_user_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rider_emails') || ! Schema::hasColumn('rider_emails', 'user_id')) {
            return;
        }

        Schema::table('rider_emails', function (Blueprint $table) {
            $table->dropIndex('idx_rider_emails_user_id');
            $table->dropColumn('user_id');
        });
    }
};
