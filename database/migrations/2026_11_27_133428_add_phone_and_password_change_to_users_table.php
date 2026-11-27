<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff can sign in with a Nepali mobile number instead of an email (many teachers have no email),
 * so email becomes optional and phone is unique within a school. must_change_password marks an
 * account whose password was typed by someone else (a temporary password) until its owner picks one.
 * invited_at is when the latest "set your password" link was sent; sending a new one ends the old one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 10)->nullable()->after('email');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('invited_at')->nullable()->after('must_change_password');
            $table->unique(['school_id', 'phone']);
        });
    }

    /** Rolling back fails while any account has no email: give those accounts an email first. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'phone']);
            $table->dropColumn(['phone', 'must_change_password', 'invited_at']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
