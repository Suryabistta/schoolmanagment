<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fee collection from the phone (docs/04-API.md): the app sends a UUID it made for each collection, so a
 * retry after a dropped connection finds the receipt already saved instead of taking the money twice.
 * Null for receipts recorded on the web or from a gateway.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->after('received_by');
            $table->unique(['school_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'request_id']);
            $table->dropColumn('request_id');
        });
    }
};
