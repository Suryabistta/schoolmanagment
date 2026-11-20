<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform (SaaS) tables. Runs first: every school-owned table references schools.id.
 * The module catalogue itself lives in code (config/modules.php), not the database.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('key', 50)->unique();
            $table->unsignedInteger('price_npr')->default(0);
            $table->string('billing_cycle', 20)->default('yearly');
            $table->json('modules'); // module keys included in the plan
            $table->unsignedInteger('storage_quota_mb')->default(2048);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subdomain', 63)->unique();
            $table->string('status', 20)->default('active'); // active | trial | suspended
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->date('trial_ends_at')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('school_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        // Per-school overrides on top of the plan: enabled = true forces on, false forces off.
        Schema::create('school_modules', function (Blueprint $table) {
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('module_key', 50);
            $table->boolean('enabled');
            $table->foreignId('changed_by')->nullable();
            $table->timestamps();

            $table->primary(['school_id', 'module_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_modules');
        Schema::dropIfExists('school_domains');
        Schema::dropIfExists('schools');
        Schema::dropIfExists('plans');
    }
};
