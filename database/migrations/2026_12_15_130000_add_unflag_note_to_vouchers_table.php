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
            if (! Schema::hasColumn('vouchers', 'unflag_note')) {
                $after = Schema::hasColumn('vouchers', 'unflagged_at') ? 'unflagged_at' : null;
                if ($after) {
                    $table->text('unflag_note')->nullable()->after($after);
                } else {
                    $table->text('unflag_note')->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vouchers')) {
            return;
        }

        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('vouchers', 'unflag_note')) {
                $table->dropColumn('unflag_note');
            }
        });
    }
};
