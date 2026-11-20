<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class Routine & Timetable Management (Tier 1 Academic).
 * Every table is school-owned (school_id + BelongsToSchool).
 * Sunday to Friday (1=Sunday, 6=Friday, Saturday is weekly holiday in Nepal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetable_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();

            $table->unsignedTinyInteger('day_of_week'); // 1 = Sunday, ..., 6 = Friday
            $table->unsignedTinyInteger('period_number'); // 1 to 8 (or 10)
            $table->string('type', 20)->default('class'); // class | break | assembly | other
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room_no', 50)->nullable();
            $table->timestamps();

            // A section can have only one assigned slot per day and period
            $table->unique(['academic_year_id', 'section_id', 'day_of_week', 'period_number'], 'timetable_slot_unique');
            $table->index(['school_id', 'academic_year_id', 'school_class_id', 'section_id'], 'timetable_section_index');
            $table->index(['school_id', 'staff_id', 'day_of_week', 'period_number'], 'timetable_staff_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
    }
};
