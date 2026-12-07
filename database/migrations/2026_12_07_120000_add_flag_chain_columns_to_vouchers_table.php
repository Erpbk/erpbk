<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        Schema::table('vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('vouchers', 'flagged_at')) {
                $table->timestamp('flagged_at')->nullable()->after('flagged_by');
            }
            if (! Schema::hasColumn('vouchers', 'unflagged_by')) {
                $table->unsignedBigInteger('unflagged_by')->nullable()->after('flagged_at');
            }
            if (! Schema::hasColumn('vouchers', 'unflagged_at')) {
                $table->timestamp('unflagged_at')->nullable()->after('unflagged_by');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        Schema::table('vouchers', function (Blueprint $table) {
            foreach (['unflagged_at', 'unflagged_by', 'flagged_at'] as $column) {
                if (Schema::hasColumn('vouchers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
