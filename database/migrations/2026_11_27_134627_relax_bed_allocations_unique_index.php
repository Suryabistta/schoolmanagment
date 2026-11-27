<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The unique (school, room, bed, status) index allowed only one "vacated" row per bed, so the second
 * student to leave a bed could not be recorded. History rows may repeat; HostelController now checks
 * that a bed and a student have at most one "allocated" row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bed_allocations', function (Blueprint $table) {
            $table->index(['hostel_room_id', 'status']);
            $table->dropUnique(['school_id', 'hostel_room_id', 'bed_no', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('bed_allocations', function (Blueprint $table) {
            $table->unique(['school_id', 'hostel_room_id', 'bed_no', 'status']);
            $table->dropIndex(['hostel_room_id', 'status']);
        });
    }
};
