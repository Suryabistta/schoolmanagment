<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per platform support session (App\Services\Platform\SupportSession), so a session whose
 * browser was closed still gets its "ended" audit entry and is signed out once its time is up
 * (support:end-expired, every five minutes). session_id is the Laravel session it runs in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // the school admin signed in as
            $table->foreignId('platform_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('platform_user'); // "Name (email)", as the audit entries name them
            $table->string('session_id');
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 20)->nullable(); // ended | signed_out | expired

            $table->index(['ended_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_sessions');
    }
};
