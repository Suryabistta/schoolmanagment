<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the platform bills each school for its plan (managed in the platform console). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_no', 30)->unique();
            $table->string('description', 255);
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('amount'); // paisa
            $table->string('status', 10)->default('unpaid'); // unpaid | paid | void
            $table->date('issued_on');
            $table->date('due_on');
            $table->date('paid_on')->nullable();
            $table->string('payment_method', 20)->nullable(); // bank | esewa | khalti | cash | cheque
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->string('suspension_reason', 255)->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_invoices');
        Schema::table('schools', fn (Blueprint $table) => $table->dropColumn('suspension_reason'));
    }
};
