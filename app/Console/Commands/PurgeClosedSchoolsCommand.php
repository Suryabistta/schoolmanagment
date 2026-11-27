<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Services\Privacy\SchoolPurger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Daily: permanently deletes schools closed from the console whose grace period (purge_after) has passed
 * (App\Services\Privacy\SchoolPurger). --dry-run lists what would be deleted and changes nothing; with
 * --school it also previews a closed school whose date has not come yet. A school is never purged early.
 */
#[Signature('schools:purge-closed {--dry-run : Only show what would be deleted} {--school= : Only this school (subdomain or id)}')]
#[Description('Permanently delete closed schools whose grace period is over')]
class PurgeClosedSchoolsCommand extends Command
{
    public function handle(SchoolPurger $purger): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $only = $this->option('school');

        $schools = School::where('status', SchoolStatus::Closed)
            ->when($only !== null, fn ($query) => $query->where(fn ($q) => $q->where('subdomain', $only)->orWhere('id', ctype_digit((string) $only) ? (int) $only : 0)))
            ->when(! ($dryRun && $only !== null), fn ($query) => $query->whereNotNull('purge_after')->where('purge_after', '<=', now()))
            ->orderBy('id')
            ->get();

        if ($schools->isEmpty()) {
            $this->info($only !== null ? "No closed school \"{$only}\" is due for deletion." : 'No closed school is due for deletion.');

            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($schools as $school) {
            if ($dryRun) {
                $plan = $purger->plan($school);
                $this->line("<options=bold>{$school->name}</> ({$school->subdomain}, id {$school->id}), closed {$school->closed_at?->toDateString()}, due {$school->purge_after?->toDateString()}: would delete");
                $this->table(['Table', 'Rows'], collect($plan['rows'])->map(fn (int $rows, string $table) => [$table, $rows])->values()->all());
                $this->line("  Files: {$plan['files']['public']} public, {$plan['files']['private']} private.");

                continue;
            }

            try {
                $record = $purger->purge($school);
                $this->info("Purged {$record->name} ({$record->subdomain}): ".array_sum($record->row_counts).' rows, '.array_sum($record->file_counts).' files.');
            } catch (Throwable $e) {
                report($e);
                $this->error("Could not purge {$school->subdomain}: {$e->getMessage()} (run again to continue).");
                $failed++;
            }
        }

        if ($dryRun) {
            $this->comment('Dry run: nothing was deleted.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
