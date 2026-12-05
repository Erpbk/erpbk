<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rider_shift_changes')) {
            return;
        }

        Schema::create('rider_shift_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('rider_id');
            $table->date('date');
            $table->string('roster_time', 32)->nullable();
            $table->string('new_time', 32)->nullable();
            $table->string('status', 32); // late|off|absent|accident|suspended|changed
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'rider_id', 'date'], 'rider_shift_changes_company_rider_date_unique');
            $table->index(['rider_id', 'date'], 'rider_shift_changes_rider_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_shift_changes');
    }
};
