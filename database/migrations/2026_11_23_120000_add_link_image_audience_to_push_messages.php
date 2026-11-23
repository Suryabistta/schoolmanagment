<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Announcements can carry a link and an image, and can be sent to one class or section instead of everyone. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_messages', function (Blueprint $table) {
            $table->string('link_url', 500)->nullable()->after('body');
            $table->string('image')->nullable()->after('link_url'); // storage path, or an absolute URL for content images
            $table->foreignId('school_class_id')->nullable()->after('image')->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('school_class_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('push_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['link_url', 'image']);
        });
    }
};
