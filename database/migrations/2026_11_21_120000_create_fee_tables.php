<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fees module (docs/08-FEES.md). Every table is school-owned (school_id + BelongsToSchool).
 * Money is stored as integer paisa (1 rupee = 100 paisa); never floats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('frequency', 20); // monthly | annual | one_time
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount'); // paisa
            $table->timestamps();

            $table->unique(['academic_year_id', 'school_class_id', 'fee_head_id'], 'fee_structures_unique');
            $table->index(['school_id', 'academic_year_id']);
        });

        Schema::create('fee_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->nullable()->constrained()->cascadeOnDelete(); // null = whole invoice
            $table->string('kind', 20);   // discount | scholarship
            $table->string('type', 10);   // percent | fixed
            $table->unsignedBigInteger('value'); // percent (1–100) or paisa
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'academic_year_id']);
        });

        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no', 30);
            $table->unsignedSmallInteger('bs_year');
            $table->unsignedTinyInteger('bs_month');
            $table->date('issued_on');
            $table->date('due_on');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('amount')->default(0); // subtotal - discount
            $table->unsignedBigInteger('fine')->default(0);   // late fines charged so far
            $table->unsignedBigInteger('paid')->default(0);   // sum of valid receipts
            $table->string('status', 20)->default('unpaid');  // unpaid | partial | paid
            $table->timestamps();

            $table->unique(['school_id', 'invoice_no']);
            $table->unique(['student_id', 'academic_year_id', 'bs_year', 'bs_month'], 'fee_invoices_period_unique');
            $table->index(['school_id', 'status', 'due_on']);
        });

        Schema::create('fee_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 150);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('discount')->default(0);
            $table->timestamps();
        });

        Schema::create('fee_receipt_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('fiscal_year', 10); // "2083/84" (starts 1 Shrawan)
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'fiscal_year']);
        });

        Schema::create('fee_online_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete(); // pays the student's dues, oldest first
            $table->string('gateway', 20);              // esewa | khalti
            $table->string('mode', 20);                 // sandbox | production
            $table->string('transaction_uuid', 64)->unique();
            $table->string('gateway_ref', 100)->nullable(); // Khalti pidx
            $table->string('gateway_txn', 100)->nullable(); // eSewa ref_id / Khalti transaction_id
            $table->unsignedBigInteger('amount'); // paisa, includes fine
            $table->unsignedBigInteger('fine')->default(0);
            $table->string('status', 20)->default('pending'); // pending | completed | failed
            $table->json('response')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'gateway', 'gateway_ref']);
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_online_payment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('fiscal_year', 10);
            $table->unsignedInteger('sequence');
            $table->string('receipt_no', 30);
            $table->unsignedBigInteger('amount'); // paisa received, including fines
            $table->unsignedBigInteger('fine')->default(0);
            $table->unsignedBigInteger('tendered')->nullable(); // cash handed over by the payer
            $table->string('method', 20); // cash | bank | cheque | esewa | khalti
            $table->string('reference', 100)->nullable(); // voucher / cheque no / gateway txn
            $table->date('paid_on');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval', 20)->default('approved'); // approved | pending | rejected (bank deposits)
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 20)->default('valid'); // valid | cancelled
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'fiscal_year', 'sequence']);
            $table->unique(['school_id', 'receipt_no']);
            $table->index(['school_id', 'status', 'paid_on']);
        });

        // How a receipt was split over invoices (oldest dues first).
        Schema::create('fee_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount'); // includes fine
            $table->unsignedBigInteger('fine')->default(0);
            $table->timestamps();
        });

        // Daily cash book: a collector's cash for a day, marked as handed over by an admin.
        Schema::create('fee_day_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // collector
            $table->date('closed_on');
            $table->unsignedBigInteger('cash_total');
            $table->unsignedInteger('receipt_count');
            $table->foreignId('handed_over_to')->constrained('users')->cascadeOnDelete();
            $table->timestamp('handed_over_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'user_id', 'closed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_day_closings');
        Schema::dropIfExists('fee_payment_allocations');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_online_payments');
        Schema::dropIfExists('fee_receipt_counters');
        Schema::dropIfExists('fee_invoice_items');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('fee_discounts');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
