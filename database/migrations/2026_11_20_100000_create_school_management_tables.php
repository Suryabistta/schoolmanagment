<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * School management foundation (see docs/05-SCHOOL-MANAGEMENT.md).
 * Every table is school-owned (school_id + BelongsToSchool). Dates are stored in AD;
 * Bikram Sambat is derived for display.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20); // BS year label, e.g. "2083"
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'is_current']);
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('designation', 100)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->date('joined_on')->nullable();
            $table->string('status', 20)->default('active'); // active | on_leave | left
            $table->timestamps();

            $table->unique(['school_id', 'user_id']);
            $table->index(['school_id', 'status', 'name']);
        });

        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);              // e.g. "Nursery", "Grade 5", "Grade 11"
            $table->string('stream', 30)->nullable(); // Grade 11–12 faculty: science | management | humanities | education | law
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'sort_order']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20); // "A", "B", "Rose" …
            $table->foreignId('class_teacher_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->timestamps();

            $table->unique(['school_class_id', 'name']);
            $table->index(['school_id', 'class_teacher_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('admission_no', 30);
            $table->unsignedSmallInteger('admission_year')->nullable(); // BS year of the generated number
            $table->unsignedInteger('admission_sequence')->nullable();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('name_np', 150)->nullable(); // name in Devanagari
            $table->string('gender', 10);
            $table->date('date_of_birth')->nullable();
            $table->string('photo')->nullable();
            $table->string('address', 255)->nullable();
            $table->string('status', 20)->default('active'); // active | left | graduated | transferred
            $table->date('admitted_on');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'admission_no']);
            $table->unique(['school_id', 'admission_year', 'admission_sequence']);
            $table->index(['school_id', 'status', 'first_name']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('roll_no')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id']);               // one class per student per year
            $table->unique(['section_id', 'academic_year_id', 'roll_no']);    // roll numbers unique within a section-year
            $table->index(['school_id', 'academic_year_id', 'school_class_id']);
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('phone', 20); // normalised by NepalPhone::normalize()
            $table->string('email', 150)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'phone']);
        });

        Schema::create('guardian_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('relation', 20); // father | mother | guardian | grandparent | sibling | other
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['guardian_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_student');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('academic_years');
    }
};
