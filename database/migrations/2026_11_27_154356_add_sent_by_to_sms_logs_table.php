<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who queued a broadcast SMS (null for automatic alerts and rows from before this column), so a class
 * teacher's own daily limit can be counted (SmsService::senderBroadcastsLeftToday()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->foreignId('sent_by')->nullable()->after('batch_id')->constrained('users')->nullOnDelete();
            $table->index(['sent_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropIndex(['sent_by', 'created_at']);
            $table->dropConstrainedForeignId('sent_by');
        });
    }
};
