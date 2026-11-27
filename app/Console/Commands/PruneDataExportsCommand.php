<?php

namespace App\Console\Commands;

use App\Models\DataExport;
use App\Services\MediaService;
use App\Services\Privacy\SchoolDataExporter;
use App\Tenancy\SchoolScope;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Daily: deletes whole-school export archives once they expire (privacy.export_keep_days after they were
 * ready), marks exports stuck for longer than the job may run as failed, and clears leftovers of interrupted
 * builds and downloads from storage/app/private/exports/tmp.
 */
#[Signature('data:prune-exports')]
#[Description('Delete expired school data exports and leftovers of interrupted ones')]
class PruneDataExportsCommand extends Command
{
    public function handle(SchoolDataExporter $exporter): int
    {
        $expired = 0;
        DataExport::withoutGlobalScope(SchoolScope::class)
            ->where('status', DataExport::READY)->where('expires_at', '<=', now())
            ->each(function (DataExport $export) use ($exporter, &$expired) {
                $exporter->expire($export);
                $expired++;
            });

        $stuck = DataExport::withoutGlobalScope(SchoolScope::class)->inProgress()
            ->where('created_at', '<', now()->subSeconds((int) config('privacy.export_timeout', 3600) * 2 + 3600))
            ->update(['status' => DataExport::FAILED, 'error' => 'The export did not finish in time.', 'finished_at' => now()]);

        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        $leftovers = 0;
        $cutoff = now()->subDay()->getTimestamp();
        foreach ([...$disk->directories('exports/tmp'), ...$disk->files('exports/tmp')] as $path) {
            if ((int) @filemtime($disk->path($path)) < $cutoff) {
                is_dir($disk->path($path)) ? $disk->deleteDirectory($path) : $disk->delete($path);
                $leftovers++;
            }
        }

        $this->info("Expired exports deleted: {$expired}. Stuck exports marked failed: {$stuck}. Leftover temporary files removed: {$leftovers}.");

        return self::SUCCESS;
    }
}
