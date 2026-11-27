<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Part of the keyed hash in a staff member's private push topic (new parent messages, see
 * ConversationService::userTopic()). Raising it renames the topic, so a phone that kept the old name
 * stops getting their messages once they are switched off, change role or leave. 0 keeps the topic
 * names phones already subscribe to. See PushService::rotateUserTopics().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('push_topic_version')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('push_topic_version');
        });
    }
};
