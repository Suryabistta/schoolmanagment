<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nepal SMS Gateway & Communication Logs (Tier 2).
 * Records sent SMS with provider response, purpose, and delivery status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_phone', 20);
            $table->string('recipient_name', 150)->nullable();
            $table->string('recipient_type', 30)->default('guardian'); // guardian | student | staff | custom
            $table->text('message');
            $table->string('gateway', 30)->default('mock'); // sparrow | aakash | mock
            $table->string('status', 20)->default('sent'); // sent | failed | queued
            $table->string('purpose', 50)->default('custom'); // absence_alert | fee_due | emergency | custom
            $table->string('error_message', 255)->nullable();
            $table->string('batch_id', 50)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status', 'created_at']);
            $table->index(['school_id', 'purpose']);
            $table->index(['school_id', 'recipient_phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
