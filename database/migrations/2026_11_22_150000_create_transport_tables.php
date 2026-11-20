<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('bus_no');
            $table->string('model')->nullable();
            $table->unsignedInteger('capacity')->default(30);
            $table->string('driver_name');
            $table->string('driver_phone');
            $table->string('helper_name')->nullable();
            $table->string('helper_phone')->nullable();
            $table->string('status', 20)->default('active'); // active, maintenance, inactive
            $table->timestamps();

            $table->unique(['school_id', 'bus_no']);
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('start_point');
            $table->string('end_point');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('pickup_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->string('stop_name');
            $table->string('pickup_time')->nullable();
            $table->string('drop_time')->nullable();
            $table->decimal('monthly_fare', 10, 2)->default(0);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('student_transports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained('pickup_points')->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained('transport_routes')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('active'); // active, discontinued
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'academic_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transports');
        Schema::dropIfExists('pickup_points');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('vehicles');
    }
};
