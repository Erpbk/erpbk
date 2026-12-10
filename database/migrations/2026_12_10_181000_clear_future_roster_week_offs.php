<?php

use App\Support\AppTimezone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roster')) {
            return;
        }

        $from = AppTimezone::now()->startOfDay()->addDay()->toDateString();

        DB::table('roster')
            ->whereDate('date', '>=', $from)
            ->where('value', 'Week off')
            ->delete();
    }

    public function down(): void
    {
        // Cleared Week off cells cannot be restored.
    }
};
