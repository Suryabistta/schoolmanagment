<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\Student;
use App\Services\Privacy\StudentEraser;
use App\Tenancy\CurrentSchool;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Retention for removed (soft-deleted) students: once a student has been deleted for longer than the
 * retention period, their personal data is erased exactly as a Privacy Act erasure would (StudentEraser);
 * fees, attendance and results stay under the admission number. Off by default: it does nothing until
 * privacy.deleted_student_retention_days (DELETED_STUDENT_RETENTION_DAYS) is set, or --days is given.
 */
#[Signature('students:purge-deleted {--days= : Erase students deleted at least this many days ago (overrides the config)} {--dry-run : Only count them}')]
#[Description('Erase the personal data of students deleted longer ago than the retention period')]
class PurgeDeletedStudentsCommand extends Command
{
    public function handle(StudentEraser $eraser, CurrentSchool $current): int
    {
        $days = $this->option('days') !== null ? (int) $this->option('days') : config('privacy.deleted_student_retention_days');
        if ($days === null) {
            $this->info('No retention period is set (DELETED_STUDENT_RETENTION_DAYS), so nothing was erased.');

            return self::SUCCESS;
        }
        if ($days < 1) {
            $this->error('The retention period must be at least 1 day.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $total = 0;
        School::query()->orderBy('id')->each(function (School $school) use ($eraser, $current, $cutoff, &$total) {
            $current->run($school, function () use ($eraser, $cutoff, $school, &$total) {
                $students = Student::onlyTrashed()->whereNull('erased_at')->where('deleted_at', '<=', $cutoff);
                if ($this->option('dry-run')) {
                    $count = $students->count();
                } else {
                    $count = 0;
                    // By id, not by page: erased students drop out of the query as it goes.
                    $students->lazyById(200)->each(function (Student $student) use ($eraser, &$count) {
                        $eraser->erase($student, 'retention');
                        $count++;
                    });
                }
                if ($count > 0) {
                    $this->line("  {$school->subdomain}: {$count}");
                }
                $total += $count;
            });
        });

        $this->info(($this->option('dry-run') ? 'Would erase' : 'Erased')." {$total} student(s) deleted before {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
