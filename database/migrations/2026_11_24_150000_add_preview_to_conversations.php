<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inbox preview stored on the conversation (avoids a query per row). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', fn (Blueprint $t) => $t->string('last_message_preview', 140)->nullable()->after('last_message_at'));
    }

    public function down(): void
    {
        Schema::table('conversations', fn (Blueprint $t) => $t->dropColumn('last_message_preview'));
    }
};
