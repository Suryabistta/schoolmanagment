<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parents' Going / Maybe / Not going to a published event: one reply per parent account (all their children). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->string('response', 10); // going | maybe | not_going
            $table->unsignedTinyInteger('attending')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'guardian_id']);
            $table->index('guardian_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_replies');
    }
};
