<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_outpasses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('pass_type', 30)->default('day_outpass'); // day_outpass, homepass, medical, emergency
            $table->string('reason');
            $table->dateTime('departure_at');
            $table->dateTime('expected_return_at');
            $table->dateTime('actual_return_at')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending'); // pending, approved, departed, returned, rejected
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'departure_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_outpasses');
    }
};
