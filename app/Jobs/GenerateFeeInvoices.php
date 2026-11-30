<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\Fees\FeeInvoiceRun;
use App\Services\AuditLogger;
use App\Services\Fees\InvoiceGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Generates one invoice run (docs/08-FEES.md) in chunks, saving progress after each chunk so the
 * admin sees "Generating… 640 of 2,000". Students not reached within TIME_BUDGET_SECONDS go to a
 * follow-up job that continues after the last enrollment done. Safe to retry: generation is idempotent.
 */
class GenerateFeeInvoices implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public const TIME_BUDGET_SECONDS = 45;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public int $schoolId, public int $runId) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $run = FeeInvoiceRun::find($this->runId);
            if (! $run || $run->isFinished()) {
                return;
            }
            $run->forceFill(['status' => FeeInvoiceRun::RUNNING, 'error' => null])->save();

            $done = app(InvoiceGenerator::class)->continueRun($run, now()->addSeconds(self::TIME_BUDGET_SECONDS));
            if (! $done) {
                self::dispatch($this->schoolId, $this->runId);

                return;
            }

            $run->forceFill(['status' => FeeInvoiceRun::COMPLETED, 'finished_at' => now()])->save();
            app(AuditLogger::class)->log('fee.invoices.generated', $run, [
                'period' => $run->periodLabel(), 'class_id' => $run->school_class_id, 'started_by' => $run->started_by,
                'created' => $run->created_count, 'updated' => $run->updated_count, 'skipped' => $run->skipped_count,
            ]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->runForSchool(function () use ($exception) {
            FeeInvoiceRun::whereKey($this->runId)->update([
                'status' => FeeInvoiceRun::FAILED,
                'error' => mb_substr($exception?->getMessage() ?: 'The job failed.', 0, 255),
            ]);
        });
    }
}
