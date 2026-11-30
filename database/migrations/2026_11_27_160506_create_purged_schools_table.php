<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform-level record of a school that schools:purge-closed deleted for good. It has no foreign key
 * to schools (that row is gone) and holds counts only, never the school's data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purged_schools', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('former_school_id')->index();
            $table->string('name');
            $table->string('subdomain', 63);
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('close_reason', 255)->nullable();
            $table->timestamp('purged_at');
            $table->json('row_counts'); // {"students": 812, …} rows deleted per table
            $table->json('file_counts'); // {"public": 120, "private": 860}
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purged_schools');
    }
};
