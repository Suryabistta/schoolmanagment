<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A parent's slot at a meeting. The unique keys are the double-booking guard: one family per slot,
 * and one slot per child per meeting. Cancelling deletes the row, so the slot is free again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_meeting_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->dateTime('slot_at');
            $table->timestamps();
            $table->unique(['parent_meeting_id', 'slot_at']);
            $table->unique(['parent_meeting_id', 'student_id']);
            $table->index(['school_id', 'slot_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_meeting_bookings');
    }
};
