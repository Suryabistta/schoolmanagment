<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CMS pages grouped by type: about, academic, admission, policy, general.
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->default('general');
            $table->string('title');
            $table->string('slug');
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->string('image')->nullable();
            $table->json('data')->nullable(); // type-specific extras, e.g. principal name/designation
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'type', 'status', 'sort_order']);

            $table->unique(['school_id', 'slug']);
        });

        // Homepage blocks: on/off switch plus heading text; "data" holds block-specific items.
        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('key', 50);
            $table->string('title')->nullable();
            $table->string('subtitle', 500)->nullable();
            $table->text('content')->nullable();
            $table->string('image')->nullable();
            $table->json('data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });

        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('heading');
            $table->string('description', 500)->nullable();
            $table->string('image')->nullable();
            $table->string('primary_label', 50)->nullable();
            $table->string('primary_url', 500)->nullable();
            $table->string('secondary_label', 50)->nullable();
            $table->string('secondary_url', 500)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active', 'sort_order']);
        });

        Schema::create('statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('label', 100);
            $table->string('value', 20);
            $table->string('suffix', 10)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('question', 300);
            $table->text('answer');
            $table->string('group', 30)->default('admission');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'group', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('statistics');
        Schema::dropIfExists('hero_slides');
        Schema::dropIfExists('homepage_sections');
        Schema::dropIfExists('pages');
    }
};
