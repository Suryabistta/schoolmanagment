<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Consent forms parents answer per child (Allow / Decline) until the due date. Audience: everyone, a class or a section. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('details')->nullable();
            // A slip for a class that is removed goes with it (it must never widen to "everyone").
            $table->foreignId('school_class_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('due_on');
            $table->boolean('requires_response')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_slips');
    }
};
