<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Older students can sign in to the app with their admission number and a school-issued PIN (hashed). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('app_pin')->nullable()->after('status');
            $table->timestamp('app_pin_set_at')->nullable()->after('app_pin');
            $table->timestamp('last_app_login_at')->nullable()->after('app_pin_set_at');
            $table->index('admission_no');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['admission_no']);
            $table->dropColumn(['app_pin', 'app_pin_set_at', 'last_app_login_at']);
        });
    }
};
