<?php

namespace App\Console\Commands;

use App\Models\Fees\FeeOnlinePayment;
use App\Models\School;
use App\Services\Fees\OnlinePaymentVerifier;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Every 15 minutes, for every school that uses fees: ask eSewa/Khalti again about online payments
 * without a final answer (pending ones from the last 7 days, failed ones from the last 48 hours) and
 * settle those the gateway now confirms, through the same idempotent path as the payer's return.
 * A payer who closed the browser on the gateway's page still gets their receipt.
 */
class ReconcileOnlinePaymentsCommand extends Command
{
    public const PENDING_DAYS = 7;

    public const FAILED_HOURS = 48;

    /** Payments younger than this are left alone: the payer may still be on the gateway's page. */
    public const MIN_AGE_MINUTES = 10;

    protected $signature = 'fees:reconcile-online
        {--failed-hours='.self::FAILED_HOURS.' : Re-check failed payments started within this many hours (widen once to catch up older ones)}';

    protected $description = 'Re-check unconfirmed eSewa/Khalti fee payments with the gateway and settle confirmed ones';

    public function handle(ModuleManager $modules, CurrentSchool $current, OnlinePaymentVerifier $verifier): int
    {
        $counts = ['checked' => 0, 'completed' => 0, 'review' => 0, 'errors' => 0];
        $failedHours = max(0, (int) $this->option('failed-hours'));

        School::all()->filter->isAccessible()->each(function (School $school) use ($modules, $current, $verifier, $failedHours, &$counts) {
            if (! $modules->enabled('fees', $school)) {
                return;
            }
            $current->run($school, function () use ($verifier, $failedHours, &$counts) {
                $candidates = FeeOnlinePayment::query()
                    ->where('created_at', '<=', now()->subMinutes(self::MIN_AGE_MINUTES))
                    ->where(fn ($query) => $query
                        ->where(fn ($pending) => $pending->where('status', 'pending')->where('created_at', '>=', now()->subDays(self::PENDING_DAYS)))
                        ->orWhere(fn ($failed) => $failed->where('status', 'failed')->where('created_at', '>=', now()->subHours($failedHours))));

                foreach ($candidates->lazyById(100) as $online) {
                    try {
                        $status = $verifier->check($online);
                        $counts['checked']++;
                        if (in_array($status, ['completed', 'review'], true)) {
                            $counts[$status]++;
                        }
                    } catch (Throwable $e) {
                        $counts['errors']++;
                        Log::warning('Online fee payment re-check failed', ['online_payment' => $online->id, 'error' => $e->getMessage()]);
                    }
                }
            });
        });

        $this->info("Online payments checked: {$counts['checked']}, settled: {$counts['completed']}, flagged for review: {$counts['review']}, errors: {$counts['errors']}.");

        return self::SUCCESS;
    }
}
