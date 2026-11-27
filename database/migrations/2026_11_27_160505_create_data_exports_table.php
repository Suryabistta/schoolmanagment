<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whole-school data exports (App\Services\Privacy\SchoolDataExporter, docs/03-SAAS-ARCHITECTURE.md §11).
 * The archive itself lives on the private disk under exports/{school_id}/ (encrypted when
 * BACKUP_ENCRYPTION_KEY is set); this row tracks who asked, its state and when it is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            // The only person who may download it: a platform user (console) or one of the school's admins.
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 20)->default('request'); // request | closure
            $table->string('status', 20)->default('pending'); // pending | running | ready | failed | expired
            $table->string('path')->nullable();
            $table->boolean('encrypted')->default(false);
            $table->unsignedBigInteger('size')->nullable();
            $table->json('summary')->nullable(); // {"tables": n, "rows": n, "files": n}
            $table->string('error', 255)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_exports');
    }
};
