<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_templates') || Schema::hasColumn('whatsapp_templates', 'buttons')) {
            return;
        }

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->json('buttons')->nullable()->after('body_preview');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('whatsapp_templates') || ! Schema::hasColumn('whatsapp_templates', 'buttons')) {
            return;
        }

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->dropColumn('buttons');
        });
    }
};
