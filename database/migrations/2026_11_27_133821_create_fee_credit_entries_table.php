<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Advance (credit) ledger per student (docs/08-FEES.md). Every entry names the receipt the money came
 * from, so a receipt's advance is traceable and cancelling the receipt can take back exactly what is left.
 * amount is signed paisa: + money kept as advance, - advance applied to an invoice, refunded or cancelled.
 * fee_payment_allocations.from_advance marks the parts of a receipt applied later from its advance.
 * Existing fee_payments.unallocated amounts (excess with no action) become advance entries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_credit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete(); // the receipt the money came from
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->nullOnDelete(); // "applied": the invoice it paid
            $table->string('type', 20); // advance | applied | refund | cancelled
            $table->bigInteger('amount'); // signed paisa
            $table->string('method', 20)->nullable(); // refund: how the money was given back
            $table->string('reference', 100)->nullable();
            $table->string('note', 255)->nullable();
            $table->date('entry_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });

        Schema::table('fee_payment_allocations', function (Blueprint $table) {
            $table->boolean('from_advance')->default(false)->after('fine');
        });

        DB::table('fee_payments')->where('unallocated', '>', 0)->where('status', 'valid')->where('approval', 'approved')
            ->orderBy('id')->chunkById(200, function ($payments) {
                DB::table('fee_credit_entries')->insert($payments->map(fn ($payment) => [
                    'school_id' => $payment->school_id,
                    'student_id' => $payment->student_id,
                    'fee_payment_id' => $payment->id,
                    'type' => 'advance',
                    'amount' => $payment->unallocated,
                    'note' => 'Excess recorded before advances were tracked',
                    'entry_on' => substr((string) $payment->paid_on, 0, 10),
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::table('fee_payment_allocations', function (Blueprint $table) {
            $table->dropColumn('from_advance');
        });

        Schema::dropIfExists('fee_credit_entries');
    }
};
