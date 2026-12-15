<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('riders', 'academic_qualification')) {
            Schema::table('riders', function (Blueprint $table) {
                $table->string('academic_qualification', 191)->nullable()->after('ethnicity');
            });
        }

        if (Schema::hasTable('rider_labour_contracts')) {
            return;
        }

        Schema::create('rider_labour_contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('rider_id')->index();
            $table->unsignedBigInteger('expense_account_id')->nullable()->index();

            $table->string('contract_type', 191)->default('Employment Contract – Full Work');
            $table->string('work_permit_type', 191)->nullable();
            $table->string('work_style', 64)->nullable();
            $table->string('transaction_no', 191)->nullable();
            $table->string('job_offer_no', 191)->nullable();
            $table->date('contract_date')->nullable();

            $table->string('profession', 191)->nullable();
            $table->json('work_locations')->nullable();
            $table->string('working_hours', 64)->nullable();
            $table->unsignedTinyInteger('probation_months')->nullable();
            $table->string('annual_leave', 64)->nullable();
            $table->json('weekly_rest_days')->nullable();

            $table->unsignedTinyInteger('term_years')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('notice_months')->nullable();
            $table->string('renewal_text', 255)->nullable();

            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('housing_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('total_salary', 12, 2)->default(0);

            $table->string('noncompete_period', 64)->nullable();
            $table->json('noncompete_area')->nullable();
            $table->decimal('training_cost', 12, 2)->default(0);
            $table->string('refund_period_text', 191)->nullable();

            $table->json('employer_snapshot')->nullable();
            $table->json('employee_snapshot')->nullable();
            $table->string('mohre_pdf_file', 255)->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['rider_id', 'contract_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_labour_contracts');

        if (Schema::hasColumn('riders', 'academic_qualification')) {
            Schema::table('riders', function (Blueprint $table) {
                $table->dropColumn('academic_qualification');
            });
        }
    }
};
