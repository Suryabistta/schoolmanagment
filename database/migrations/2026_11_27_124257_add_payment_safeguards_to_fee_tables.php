<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fee accounting safeguards (docs/08-FEES.md):
 * - fee_payments.is_test: settled through a gateway's sandbox (no real money); never counted in totals.
 * - fee_payments.unallocated: paisa received above the dues (refund or hold as advance), never silently absorbed.
 * - fee_online_payments.status_note / checked_at: why a payment has its status (e.g. an amount mismatch), when the gateway was last asked.
 * - fee_day_closings become append-only (one row per hand-over), so a re-done hand-over keeps the earlier snapshot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->boolean('is_test')->default(false)->after('approval');
            $table->unsignedBigInteger('unallocated')->default(0)->after('fine');
        });

        Schema::table('fee_online_payments', function (Blueprint $table) {
            $table->string('status_note', 255)->nullable()->after('status'); // why it has its status: the gateway's last answer, an amount mismatch
            $table->timestamp('checked_at')->nullable()->after('verified_at'); // last time the gateway was asked
            $table->index(['school_id', 'status', 'created_at']);
        });

        // Index first: on MySQL the unique index also serves the school_id foreign key.
        Schema::table('fee_day_closings', function (Blueprint $table) {
            $table->index(['school_id', 'user_id', 'closed_on'], 'fee_day_closings_collector_day_index');
            $table->dropUnique(['school_id', 'user_id', 'closed_on']);
        });

        DB::table('fee_payments')
            ->whereIn('fee_online_payment_id', DB::table('fee_online_payments')->where('mode', 'sandbox')->select('id'))
            ->update(['is_test' => true]);

        // Earlier online payments kept any excess implicitly (amount minus what was allocated).
        DB::table('fee_payments')->whereNotNull('fee_online_payment_id')->orderBy('id')->chunkById(200, function ($payments) {
            $allocated = DB::table('fee_payment_allocations')->whereIn('fee_payment_id', $payments->pluck('id'))
                ->groupBy('fee_payment_id')->selectRaw('fee_payment_id, sum(amount) as total')->pluck('total', 'fee_payment_id');
            foreach ($payments as $payment) {
                $excess = max(0, (int) $payment->amount - (int) ($allocated[$payment->id] ?? 0));
                if ($excess > 0) {
                    DB::table('fee_payments')->where('id', $payment->id)->update(['unallocated' => $excess]);
                }
            }
        });
    }

    /** Restoring the one-row-per-day rule fails while a day has more than one hand-over row. */
    public function down(): void
    {
        Schema::table('fee_day_closings', function (Blueprint $table) {
            $table->unique(['school_id', 'user_id', 'closed_on']);
            $table->dropIndex('fee_day_closings_collector_day_index');
        });

        Schema::table('fee_online_payments', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'status', 'created_at']);
            $table->dropColumn(['status_note', 'checked_at']);
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropColumn(['is_test', 'unallocated']);
        });
    }
};
