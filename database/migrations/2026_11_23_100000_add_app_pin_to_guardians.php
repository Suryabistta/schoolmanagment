<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parents sign in to the mobile app with their phone and a school-issued PIN (stored hashed). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->string('app_pin')->nullable()->after('occupation');
            $table->timestamp('app_pin_set_at')->nullable()->after('app_pin');
            $table->timestamp('last_app_login_at')->nullable()->after('app_pin_set_at');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['app_pin', 'app_pin_set_at', 'last_app_login_at']);
        });
    }
};
