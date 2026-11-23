<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A notice can be for everyone (public website + app), or only for one class or one section.
 * Targeted notices never appear publicly; parents of that class see them in the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->foreignId('school_class_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('school_class_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropConstrainedForeignId('school_class_id');
        });
    }
};
