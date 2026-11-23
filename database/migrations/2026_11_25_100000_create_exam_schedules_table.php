<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Exam routine: when and where each subject's paper is, per class, for an exam term. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 50)->nullable();
            $table->timestamps();
            $table->unique(['exam_term_id', 'school_class_id', 'subject_id']);
            $table->index(['school_id', 'exam_date']);
        });

        Schema::table('exam_terms', function (Blueprint $table) {
            // Parents see the routine and admit cards only after the school publishes it.
            $table->timestamp('routine_published_at')->nullable()->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('exam_terms', fn (Blueprint $table) => $table->dropColumn('routine_published_at'));
        Schema::dropIfExists('exam_schedules');
    }
};
