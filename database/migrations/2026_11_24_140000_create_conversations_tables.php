<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parent ↔ teacher messages, one conversation per child + parent + teacher. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the teacher
            $table->timestamp('last_message_at')->nullable();
            $table->unsignedInteger('guardian_unread')->default(0);
            $table->unsignedInteger('staff_unread')->default(0);
            $table->timestamps();
            $table->unique(['student_id', 'guardian_id', 'user_id']);
            $table->index(['school_id', 'user_id', 'last_message_at']);
            $table->index(['school_id', 'guardian_id', 'last_message_at']);
        });

        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('sender', 10); // guardian | staff
            $table->string('body', 2000);
            $table->timestamp('created_at')->nullable();
            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
    }
};
