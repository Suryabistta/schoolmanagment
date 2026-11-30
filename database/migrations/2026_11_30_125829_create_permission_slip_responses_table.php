<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One answer per child per slip; a parent may change it until the due date. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_slip_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_slip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('decision', 10); // allow | decline
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['permission_slip_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_slip_responses');
    }
};
