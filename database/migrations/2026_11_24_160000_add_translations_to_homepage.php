<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional Nepali versions of school-written homepage text: {"ne": {"heading": "…"}}. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['hero_slides', 'homepage_sections'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['hero_slides', 'homepage_sections'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('translations'));
        }
    }
};
