<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\DataExport;
use App\Services\Privacy\SchoolDataExporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Builds one whole-school export (SchoolDataExporter::build()) and tells the requester it is ready.
 * A big school can take many minutes (every table plus every uploaded file), so the job may run up to
 * privacy.export_timeout seconds; production runs it on the "exports" queue connection, whose
 * retry_after is longer than that (docs/02-SETUP.md). If a second worker still picks it up, the
 * overlap lock drops the duplicate instead of building the archive twice.
 */
class BuildSchoolDataExport implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public int $timeout;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [60];

    public function __construct(public int $schoolId, public int $exportId)
    {
        $this->timeout = (int) config('privacy.export_timeout', 3600);
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('data-export-'.$this->exportId))->dontRelease()->expireAfter($this->timeout + 60)];
    }

    public function handle(): void
    {
        $this->runForSchool(function () {
            $export = DataExport::find($this->exportId);
            if (! $export || ! $export->isInProgress()) {
                return;
            }

            $exporter = app(SchoolDataExporter::class);
            $exporter->build($export);
            $exporter->notifyReady($export);
        });
    }

    /** The final export made when a school is closed must still be built after the school went offline. */
    protected function runsForClosedSchool(): bool
    {
        return true;
    }

    /** After the last attempt (or a timeout), the export is marked failed so the page stops waiting for it. */
    public function failed(?Throwable $exception): void
    {
        $this->runForSchool(function () use ($exception) {
            DataExport::whereKey($this->exportId)->whereIn('status', [DataExport::PENDING, DataExport::RUNNING])->update([
                'status' => DataExport::FAILED,
                'error' => mb_substr($exception?->getMessage() ?: 'The export job failed.', 0, 255),
                'finished_at' => now(),
            ]);
        });
    }
}
