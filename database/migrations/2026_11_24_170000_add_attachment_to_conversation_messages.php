<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A message may carry one photo (doctor's note, homework page). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $t) {
            $t->string('attachment')->nullable()->after('body');
            $t->string('body', 2000)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', fn (Blueprint $t) => $t->dropColumn('attachment'));
    }
};
