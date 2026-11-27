<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elective (optional) subjects (docs/07-EXAMS.md).
 * Existing subjects become "compulsory", which is exactly how they behaved before.
 * An elective may belong to a group ("Optional I") from which each student picks elective_picks subjects.
 * elective_choices records which electives an enrollment (a student in one year) takes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('kind', 20)->default('compulsory')->after('code');
            $table->string('elective_group', 50)->nullable()->after('kind');
            $table->unsignedTinyInteger('elective_picks')->nullable()->after('elective_group');
        });

        Schema::create('elective_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_id', 'subject_id']);
            $table->index(['school_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elective_choices');
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn(['kind', 'elective_group', 'elective_picks']);
        });
    }
};
