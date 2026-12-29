<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * All money columns are integers in sen (RM 260.00 = 26000).
 * All month columns are 'YYYY-MM' strings, which sort and compare correctly in SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The ledger's own login, separate from the app's users table.
        Schema::create('ledger_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('ledger_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedInteger('rent_per_person')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('ledger_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('ledger_rooms')->restrictOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();          // for the WhatsApp reminder link later
            $table->date('moved_in_on')->nullable();
            $table->date('moved_out_on')->nullable();     // null = still living here
            $table->date('contract_ends_on')->nullable();
            // Deposits are money held for the tenant, in sen. They never count as rent.
            $table->unsignedInteger('security_deposit')->default(0);
            $table->unsignedInteger('utility_deposit')->default(0);
            $table->date('deposits_returned_on')->nullable();
            $table->timestamps();
        });

        // Recurring bill templates. The estimate is copied into each month and can be edited there.
        Schema::create('ledger_bills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('estimated_amount')->default(0);
            $table->string('starts_month', 7)->nullable(); // first month to generate; null = always
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // One row per rent line, bill line or empty-room record per month.
        Schema::create('ledger_monthly_entries', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->index();
            $table->string('kind', 10);                    // rent | bill | vacancy
            $table->foreignId('room_id')->nullable()->constrained('ledger_rooms')->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('ledger_tenants')->nullOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained('ledger_bills')->nullOnDelete();
            $table->string('label');                       // snapshot, survives renames and deletes
            $table->unsignedTinyInteger('slots')->default(1); // vacancy rows: number of empty slots
            $table->unsignedInteger('expected_amount')->default(0);
            $table->unsignedInteger('amount')->default(0);
            $table->string('status', 10)->default('unpaid'); // unpaid | paid
            $table->date('paid_on')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['month', 'kind']);
        });

        // Single row holding the loan terms.
        Schema::create('ledger_loans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('House loan');
            $table->unsignedBigInteger('principal');
            $table->decimal('annual_rate', 5, 3);          // percent, e.g. 4.600
            $table->unsignedSmallInteger('term_months');
            $table->unsignedInteger('monthly_payment');
            $table->string('starts_month', 7)->nullable(); // null = repayments not started
            $table->timestamps();
        });

        Schema::create('ledger_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('ledger_loans')->cascadeOnDelete();
            $table->string('month', 7);
            $table->unsignedInteger('expected_amount')->default(0);
            $table->unsignedInteger('amount')->default(0);
            $table->string('status', 10)->default('unpaid');
            $table->date('paid_on')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['loan_id', 'month']);
        });

        Schema::create('ledger_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_settings');
        Schema::dropIfExists('ledger_loan_payments');
        Schema::dropIfExists('ledger_loans');
        Schema::dropIfExists('ledger_monthly_entries');
        Schema::dropIfExists('ledger_bills');
        Schema::dropIfExists('ledger_tenants');
        Schema::dropIfExists('ledger_rooms');
        Schema::dropIfExists('ledger_users');
    }
};
