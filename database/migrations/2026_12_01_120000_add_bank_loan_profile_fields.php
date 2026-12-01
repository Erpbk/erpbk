<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (! Schema::hasColumn('loans', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('loans', 'loan_account_no')) {
                $table->string('loan_account_no', 100)->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('loans', 'iban')) {
                $table->string('iban', 64)->nullable()->after('loan_account_no');
            }
            if (! Schema::hasColumn('loans', 'bank_branch_city')) {
                $table->string('bank_branch_city', 120)->nullable()->after('iban');
            }
            if (! Schema::hasColumn('loans', 'relationship_manager')) {
                $table->string('relationship_manager', 120)->nullable()->after('bank_branch_city');
            }
            if (! Schema::hasColumn('loans', 'rm_contact')) {
                $table->string('rm_contact', 40)->nullable()->after('relationship_manager');
            }
            if (! Schema::hasColumn('loans', 'rm_email')) {
                $table->string('rm_email', 120)->nullable()->after('rm_contact');
            }
        });

        Schema::table('loan_installments', function (Blueprint $table) {
            if (! Schema::hasColumn('loan_installments', 'paid_principal')) {
                $table->decimal('paid_principal', 15, 2)->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('loan_installments', 'paid_interest')) {
                $table->decimal('paid_interest', 15, 2)->default(0)->after('paid_principal');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'favorite_loan_ids')) {
                $table->json('favorite_loan_ids')->nullable()->after('favorite_employee_ids');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            foreach (['logo_path', 'loan_account_no', 'iban', 'bank_branch_city', 'relationship_manager', 'rm_contact', 'rm_email'] as $col) {
                if (Schema::hasColumn('loans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('loan_installments', function (Blueprint $table) {
            foreach (['paid_principal', 'paid_interest'] as $col) {
                if (Schema::hasColumn('loan_installments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'favorite_loan_ids')) {
                $table->dropColumn('favorite_loan_ids');
            }
        });
    }
};
