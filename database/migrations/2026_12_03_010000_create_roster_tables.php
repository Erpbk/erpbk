<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roster')) {
            Schema::create('roster', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('rider_id');
                $table->unsignedBigInteger('project_id');
                $table->date('date');
                $table->string('value', 64)->nullable();
                $table->timestamps();

                $table->unique(['rider_id', 'project_id', 'date'], 'roster_rider_project_date_unique');
                $table->index(['project_id', 'date'], 'roster_project_date_index');
            });
        }

        if (! Schema::hasTable('roster_rider_settings')) {
            Schema::create('roster_rider_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('rider_id');
                $table->unsignedBigInteger('project_id');
                $table->string('week_off_day', 16)->nullable();
                $table->string('break_time', 64)->nullable();
                $table->timestamps();

                $table->unique(['rider_id', 'project_id'], 'roster_rider_settings_unique');
            });
        }

        if (! Schema::hasTable('roster_favourites')) {
            Schema::create('roster_favourites', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('rider_id');
                $table->unsignedBigInteger('project_id');
                $table->timestamps();

                $table->unique(['user_id', 'rider_id', 'project_id'], 'roster_favourites_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_favourites');
        Schema::dropIfExists('roster_rider_settings');
        Schema::dropIfExists('roster');
    }
};
