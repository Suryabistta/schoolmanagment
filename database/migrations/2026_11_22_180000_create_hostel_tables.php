<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('co-ed'); // boys, girls, co-ed
            $table->string('warden_name');
            $table->string('warden_phone');
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_building_id')->constrained('hostel_buildings')->cascadeOnDelete();
            $table->string('room_no');
            $table->string('room_type', 30)->default('dormitory'); // single, double, triple, dormitory
            $table->unsignedInteger('total_beds')->default(4);
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'hostel_building_id', 'room_no']);
        });

        Schema::create('bed_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bed_no');
            $table->date('allocated_at');
            $table->date('vacated_at')->nullable();
            $table->string('status', 20)->default('allocated'); // allocated, vacated
            $table->timestamps();

            $table->unique(['school_id', 'hostel_room_id', 'bed_no', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_allocations');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostel_buildings');
    }
};
