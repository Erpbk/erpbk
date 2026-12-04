<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roster_import_settings')) {
            Schema::create('roster_import_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('project_id');
                $table->boolean('enabled')->default(true);
                $table->string('format', 32)->default('fleetvalue'); // fleetvalue|keeta|custom
                $table->unsignedTinyInteger('header_rows_skip')->default(0);
                $table->string('date_format', 32)->default('YYYY-MM-DD');
                $table->string('match_key', 32)->default('rider_id'); // rider_id|transporter_id|name
                $table->json('column_map')->nullable();
                $table->json('slot_rules')->nullable();
                $table->json('accepted_statuses')->nullable();
                $table->boolean('merge_adjacent')->default(true);
                $table->boolean('merge_same_zone_only')->default(true);
                $table->unsignedTinyInteger('max_shifts_per_day')->default(4);
                $table->decimal('min_hours_per_day', 5, 2)->default(11);
                $table->string('overnight_mode', 32)->default('keep_split'); // keep_split|join
                $table->string('existing_mode', 32)->default('replace'); // replace|add|skip
                $table->string('missing_riders_mode', 32)->default('leave'); // leave|not_marked
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'project_id'], 'roster_import_settings_company_project_unique');
                $table->index('project_id');
            });
        }

        if (! Schema::hasTable('roster_import_batches')) {
            Schema::create('roster_import_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->json('project_ids')->nullable();
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();
                $table->unsignedInteger('rows_in_file')->default(0);
                $table->unsignedInteger('riders_in_file')->default(0);
                $table->unsignedInteger('shifts_imported')->default(0);
                $table->unsignedInteger('rider_days_under_min')->default(0);
                $table->unsignedInteger('skipped_not_found')->default(0);
                $table->unsignedInteger('skipped_other_project')->default(0);
                $table->string('status', 32)->default('pending'); // pending|running|completed|failed
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('roster_import_errors')) {
            Schema::create('roster_import_errors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedInteger('row_number')->nullable();
                $table->string('rider_id_raw', 64)->nullable();
                $table->string('date_raw', 64)->nullable();
                $table->string('error_type', 64)->nullable();
                $table->text('message')->nullable();
                $table->timestamps();

                $table->foreign('batch_id')
                    ->references('id')
                    ->on('roster_import_batches')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('roster_shifts')) {
            Schema::create('roster_shifts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('rider_id');
                $table->date('roster_date');
                $table->unsignedTinyInteger('shift_no');
                $table->time('start_time');
                $table->time('end_time');
                $table->boolean('end_next_day')->default(false);
                $table->decimal('hours', 4, 2)->default(0);
                $table->string('zone')->nullable();
                $table->string('status', 64)->nullable();
                $table->string('source', 16)->default('import'); // import|manual
                $table->unsignedBigInteger('import_batch_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['rider_id', 'roster_date', 'shift_no'], 'roster_shifts_rider_date_no_unique');
                $table->index(['project_id', 'roster_date'], 'roster_shifts_project_date_index');
                $table->index(['rider_id', 'roster_date'], 'roster_shifts_rider_date_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_shifts');
        Schema::dropIfExists('roster_import_errors');
        Schema::dropIfExists('roster_import_batches');
        Schema::dropIfExists('roster_import_settings');
    }
};
