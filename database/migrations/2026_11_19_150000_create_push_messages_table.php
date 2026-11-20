<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every app notification a school sent (automatic or written by staff), with its delivery result. */
    public function up(): void
    {
        Schema::create('push_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20); // notices | news | events | announcements
            $table->string('title', 100);
            $table->string('body', 255);
            $table->nullableMorphs('pushable'); // the notice/article/event it announces; null for custom announcements
            $table->string('status', 20)->default('pending'); // pending | sent | failed | skipped
            $table->string('error', 500)->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // One automatic notification per item, ever: re-publishing never notifies parents twice.
            $table->unique(['school_id', 'pushable_type', 'pushable_id']);
            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_messages');
    }
};
