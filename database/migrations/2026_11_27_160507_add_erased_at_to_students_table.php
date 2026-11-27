<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a student's personal data was erased (Individual Privacy Act request, or the retention period for
 * deleted students; App\Services\Privacy\StudentEraser). The row stays so fees and registers still add up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('erased_at')->nullable()->after('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('erased_at');
        });
    }
};
