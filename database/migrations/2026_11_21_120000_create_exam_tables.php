<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exams & results (docs/07-EXAMS.md). Every table is school-owned (school_id + BelongsToSchool).
 * Marks reference enrollment_id, the student's place in a year (docs/05-SCHOOL-MANAGEMENT.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('name_np', 100)->nullable();
            $table->string('code', 20)->nullable();
            $table->decimal('credit_hours', 4, 2);
            $table->decimal('theory_full_marks', 6, 2);
            $table->decimal('theory_pass_marks', 6, 2);
            $table->decimal('practical_full_marks', 6, 2)->default(0); // 0 = no practical
            $table->decimal('practical_pass_marks', 6, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_class_id', 'name']);
            $table->index(['school_id', 'school_class_id', 'sort_order']);
        });

        // Who teaches a subject to a section in a year. Teachers enter marks only for these.
        Schema::create('subject_teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'subject_id', 'section_id']);
            $table->index(['school_id', 'staff_id']);
        });

        Schema::create('exam_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);            // "First terminal", "Final"
            $table->string('name_np', 100)->nullable();
            $table->unsignedTinyInteger('weightage')->default(0); // % share in the annual result
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->date('starts_on')->nullable();
            $table->date('result_on')->nullable();  // shown on the marksheet
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'name']);
            $table->index(['school_id', 'academic_year_id', 'sort_order']);
        });

        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('theory', 6, 2)->nullable();
            $table->decimal('practical', 6, 2)->nullable();
            $table->boolean('absent')->default(false);
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_term_id', 'enrollment_id', 'subject_id']);
            $table->index(['school_id', 'exam_term_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marks');
        Schema::dropIfExists('exam_terms');
        Schema::dropIfExists('subject_teachers');
        Schema::dropIfExists('subjects');
    }
};
