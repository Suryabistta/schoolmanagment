<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inquiries hold personal data (names, phone numbers). They are school-scoped,
 * never shown publicly, and deletable on request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 30);
            $table->unsignedInteger('sequence'); // per school, per BS year
            $table->unsignedSmallInteger('bs_year');
            $table->string('guardian_name', 100);
            $table->string('student_name', 100);
            $table->string('phone', 20);
            $table->string('email', 150)->nullable();
            $table->string('applying_grade', 50);
            $table->string('previous_school', 150)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('notified_at')->nullable(); // school notification email sent
            $table->timestamps();

            $table->unique(['school_id', 'reference']);
            $table->unique(['school_id', 'bs_year', 'sequence']);
            $table->index(['school_id', 'status', 'created_at']);
        });

        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 30);
            $table->unsignedInteger('sequence');
            $table->unsignedSmallInteger('bs_year');
            $table->string('name', 100);
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('subject', 150);
            $table->text('message');
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'reference']);
            $table->unique(['school_id', 'bs_year', 'sequence']);
            $table->index(['school_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_inquiries');
        Schema::dropIfExists('admission_inquiries');
    }
};
