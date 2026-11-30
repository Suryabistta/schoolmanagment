<?php

namespace App\Console\Commands;

use App\Models\ConversationMessage;
use App\Models\Homework;
use App\Models\Student;
use App\Services\MediaService;
use App\Tenancy\SchoolScope;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * One-off after upgrading: moves children's photos, chat photos and homework files that were
 * uploaded before they became private from the public disk (anyone with the URL) to the
 * private disk. Paths stay the same (schools/{id}/...), so no database rows change.
 * Safe to run more than once; website media (news, gallery, staff photos) is left alone.
 */
#[Signature('media:make-private {--dry-run : Only report what would be moved}')]
#[Description('Move student photos, chat photos and homework files from the public disk to the private disk')]
class MovePrivateMediaCommand extends Command
{
    /** @var array<class-string<Model>, string> model => column holding the file path */
    private const PRIVATE_FILES = [
        Student::class => 'photo',
        ConversationMessage::class => 'attachment',
        Homework::class => 'attachment',
    ];

    public function handle(): int
    {
        $public = Storage::disk(MediaService::DISK);
        $private = Storage::disk(MediaService::PRIVATE_DISK);
        $dryRun = (bool) $this->option('dry-run');
        $moved = $missing = $failed = 0;

        foreach (self::PRIVATE_FILES as $model => $column) {
            $query = $model::withoutGlobalScope(SchoolScope::class)->whereNotNull($column);
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $query->withTrashed();
            }

            $query->select(['id', $column])->chunkById(500, function ($rows) use ($column, $public, $private, $dryRun, &$moved, &$missing, &$failed) {
                foreach ($rows as $row) {
                    $path = $row->{$column};
                    if (! $public->exists($path)) {
                        $private->exists($path) || $missing++;

                        continue;
                    }
                    if ($dryRun) {
                        $moved++;

                        continue;
                    }
                    if (! $private->exists($path) || $private->size($path) !== $public->size($path)) {
                        $stream = $public->readStream($path);
                        try {
                            $private->writeStream($path, $stream);
                        } finally {
                            is_resource($stream) && fclose($stream);
                        }
                    }
                    // Only remove the public copy once the private one is complete.
                    if ($private->exists($path) && $private->size($path) === $public->size($path) && $public->delete($path)) {
                        $moved++;
                    } else {
                        $failed++;
                        $this->error("Could not move {$path}");
                    }
                }
            });
        }

        $this->info(($dryRun ? 'Would move' : 'Moved')." {$moved} file(s) to the private disk.".($missing ? " {$missing} file(s) were not found on either disk." : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
