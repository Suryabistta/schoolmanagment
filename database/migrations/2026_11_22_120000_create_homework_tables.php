<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daily Homework & Digital Diary (Tier 1 Academic).
 * Every table is school-owned (school_id + BelongsToSchool).
 * Tracks assigned homework per class/section with due dates in AD and BS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homework', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();

            $table->string('title', 200);
            $table->text('description');
            $table->date('assigned_on');
            $table->date('due_on');
            $table->string('due_on_bs', 20)->nullable();
            $table->string('attachment')->nullable();
            $table->string('status', 20)->default('assigned'); // assigned | reviewed | closed
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id', 'school_class_id', 'section_id'], 'homework_section_index');
            $table->index(['school_id', 'staff_id'], 'homework_staff_index');
            $table->index(['school_id', 'due_on'], 'homework_due_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework');
    }
};
