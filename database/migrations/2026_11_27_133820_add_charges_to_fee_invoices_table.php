<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-off charges (docs/08-FEES.md): an exam form fee, uniform, tour or library fine is its own invoice
 * (kind "charge") next to the student's monthly invoice, collectable like any other dues.
 * - kind: monthly | charge.
 * - charge_no: 0 for the monthly invoice, 1, 2, … for a student's charges in the same BS month, so the
 *   unique index still allows one monthly invoice per student and month but any number of charges.
 * - description: what a charge is for (shown with the period), created_by: who added it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->string('kind', 10)->default('monthly')->after('academic_year_id');
            $table->unsignedSmallInteger('charge_no')->default(0)->after('bs_month');
            $table->string('description', 150)->nullable()->after('charge_no');
            $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
        });

        // New index first: on MySQL the old unique index also serves the student_id foreign key.
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->unique(['student_id', 'academic_year_id', 'bs_year', 'bs_month', 'charge_no'], 'fee_invoices_period_charge_unique');
        });

        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->dropUnique('fee_invoices_period_unique');
        });
    }

    /** Restoring the one-invoice-per-month rule fails while a student has a charge in a month that also has a monthly invoice. */
    public function down(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->unique(['student_id', 'academic_year_id', 'bs_year', 'bs_month'], 'fee_invoices_period_unique');
        });

        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->dropUnique('fee_invoices_period_charge_unique');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['kind', 'charge_no', 'description']);
        });
    }
};
