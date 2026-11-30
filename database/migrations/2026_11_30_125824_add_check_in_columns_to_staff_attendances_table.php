<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Self check-in from the app: when the staff member arrived and left, and where the day's mark came from. */
    public function up(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->timestamp('check_in_at')->nullable()->after('remark');
            $table->timestamp('check_out_at')->nullable()->after('check_in_at');
            $table->string('source', 10)->default('web')->after('check_out_at'); // web (marked by the office) | app (checked in)
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_at', 'check_out_at', 'source']);
        });
    }
};
