<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One "generate invoices" request (docs/08-FEES.md), processed in chunks by a queued job.
 * last_enrollment_id is the cursor: a re-run or a follow-up job continues after it, and generation is
 * idempotent anyway (existing invoices only get the lines they are missing).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoice_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained()->cascadeOnDelete(); // null = whole school
            $table->unsignedSmallInteger('bs_year');
            $table->unsignedTinyInteger('bs_month');
            $table->date('due_on');
            $table->string('status', 20)->default('queued'); // queued | running | completed | failed
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedBigInteger('last_enrollment_id')->default(0);
            $table->string('error', 255)->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoice_runs');
    }
};
