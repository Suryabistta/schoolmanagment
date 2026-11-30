<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offboarding (App\Services\Privacy\SchoolOffboarding): a closed school stops being served, and once
 * purge_after has passed schools:purge-closed deletes everything it owns. Reopening clears these columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('suspension_reason');
            $table->foreignId('closed_by')->nullable()->after('closed_at')->constrained('users')->nullOnDelete();
            $table->string('close_reason', 255)->nullable()->after('closed_by');
            $table->timestamp('purge_after')->nullable()->after('close_reason');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn(['closed_at', 'close_reason', 'purge_after']);
        });
    }
};
