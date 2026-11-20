<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nepal-specific student health and government IEMIS fields
        Schema::table('students', function (Blueprint $table) {
            $table->string('blood_group', 5)->nullable()->after('gender'); // A+, B+, O+, AB+, etc.
            $table->string('emis_no', 30)->nullable()->after('admission_no'); // Government IEMIS 9-digit student code
            $table->string('birth_registration_no', 50)->nullable()->after('emis_no'); // Ward office birth registration no
        });

        // Official school certificates (Character, Transfer, Bonafide)
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // character | transfer | bonafide
            $table->string('certificate_no', 40);
            $table->date('issued_on');
            $table->string('bs_date', 20); // Bikram Sambat date
            $table->string('class_name', 50)->nullable();
            $table->string('gpa', 10)->nullable();
            $table->string('conduct', 50)->default('Good');
            $table->string('reason_for_leaving', 255)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'certificate_no']);
            $table->index(['school_id', 'type', 'issued_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['blood_group', 'emis_no', 'birth_registration_no']);
        });
    }
};
