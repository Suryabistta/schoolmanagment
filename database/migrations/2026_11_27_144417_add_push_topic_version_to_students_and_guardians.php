<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part of the keyed hash in a student's (absence, leave, fee alerts) and a parent's (messages) private
 * push topic. Raising it renames the topic, so a phone that kept the old name (a guardian who was
 * unlinked, a sign-in the school revoked) stops getting those alerts. 0 keeps the topic names phones
 * already subscribe to, so nobody misses an alert on the day this is deployed. See PushService.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['students', 'guardians'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedInteger('push_topic_version')->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['students', 'guardians'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('push_topic_version');
            });
        }
    }
};
