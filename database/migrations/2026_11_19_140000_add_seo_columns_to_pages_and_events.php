<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Optional search-result title and description, as news articles already have. */
    public function up(): void
    {
        foreach (['pages', 'events'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('seo_title')->nullable();
                $table->string('seo_description', 300)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'events'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn(['seo_title', 'seo_description']));
        }
    }
};
