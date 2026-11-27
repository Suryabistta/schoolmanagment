<?php

namespace App\Services\Privacy;

use App\Models\PurgedSchool;
use App\Models\School;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\ModuleManager;
use App\Tenancy\HostResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Deletes a closed school for good once its grace period is over (schools:purge-closed): every row with its
 * school_id (children before parents, see SchoolTables::deletionOrder()), its users and their app tokens,
 * sessions and password-reset rows, its domains, module overrides, platform invoices and exports, its cached
 * settings and hosts, its files on both disks, and finally the school row itself. What is left is a
 * PurgedSchool record and a platform audit entry with counts only. Safe to run again after an interruption.
 */
class SchoolPurger
{
    /** Cache keys kept per school (school_cache_key() and the services' own keys). */
    private const CACHE_KEYS = ['settings', 'modules', 'social_links', 'sitemap', 'privacy_page_published', 'sms-broadcast'];

    public function __construct(private AuditLogger $audit, private ModuleManager $modules) {}

    /**
     * What a purge would delete.
     *
     * @return array{rows: array<string, int>, files: array{public: int, private: int}}
     */
    public function plan(School $school): array
    {
        $rows = [];
        foreach (SchoolTables::deletionOrder() as $table) {
            $count = DB::table($table)->where('school_id', $school->id)->count();
            if ($count > 0) {
                $rows[$table] = $count;
            }
        }
        ksort($rows);

        return ['rows' => $rows, 'files' => [
            'public' => $this->countFiles(MediaService::DISK, 'schools/'.$school->id),
            'private' => $this->countFiles(MediaService::PRIVATE_DISK, 'schools/'.$school->id) + $this->countFiles(MediaService::PRIVATE_DISK, 'exports/'.$school->id),
        ]];
    }

    public function purge(School $school): PurgedSchool
    {
        if (! $school->isClosed()) {
            throw new LogicException("School {$school->id} is not closed; refusing to purge it.");
        }

        $plan = $this->plan($school);
        SchoolOffboarding::revokeSignIns($school);
        $emails = DB::table('users')->where('school_id', $school->id)->whereNotNull('email')->pluck('email');
        foreach ($emails->chunk(500) as $chunk) {
            DB::table('password_reset_tokens')->whereIn('email', $chunk->all())->delete();
        }
        $hosts = [$school->subdomainHost(), ...DB::table('school_domains')->where('school_id', $school->id)->pluck('domain')->all()];

        Storage::disk(MediaService::DISK)->deleteDirectory('schools/'.$school->id);
        Storage::disk(MediaService::PRIVATE_DISK)->deleteDirectory('schools/'.$school->id);
        Storage::disk(MediaService::PRIVATE_DISK)->deleteDirectory('exports/'.$school->id);

        foreach (SchoolTables::deletionOrder() as $table) {
            $this->deleteRows($table, $school->id);
        }

        $record = DB::transaction(function () use ($school, $plan) {
            $record = PurgedSchool::create([
                'former_school_id' => $school->id,
                'name' => $school->name,
                'subdomain' => $school->subdomain,
                'closed_at' => $school->closed_at,
                'closed_by' => $school->closed_by,
                'close_reason' => $school->close_reason,
                'purged_at' => now(),
                'row_counts' => $plan['rows'],
                'file_counts' => $plan['files'],
            ]);
            $school->forceDelete();

            return $record;
        });

        foreach ($hosts as $host) {
            HostResolver::forget($host);
        }
        foreach (self::CACHE_KEYS as $key) {
            Cache::forget("school:{$school->id}:{$key}");
        }
        $this->modules->flush($school);

        $this->audit->log('school.purged', $school, [
            'name' => $school->name, 'subdomain' => $school->subdomain, 'closed_by' => $school->closed_by,
            'purged_school_id' => $record->id, 'rows' => array_sum($plan['rows']), 'files' => array_sum($plan['files']),
        ]);

        return $record;
    }

    /** Deletes the school's rows of one table in chunks, so a big table never holds one huge lock. */
    private function deleteRows(string $table, int $schoolId): void
    {
        if (! Schema::hasColumn($table, 'id')) {
            DB::table($table)->where('school_id', $schoolId)->delete();

            return;
        }

        do {
            $ids = DB::table($table)->where('school_id', $schoolId)->orderBy('id')->limit(1000)->pluck('id');
            if ($ids->isNotEmpty()) {
                DB::table($table)->whereIn('id', $ids->all())->delete();
            }
        } while ($ids->count() === 1000);
    }

    private function countFiles(string $disk, string $folder): int
    {
        $count = 0;
        foreach (Storage::disk($disk)->getDriver()->listContents($folder, true) as $item) {
            $count += $item->isFile() ? 1 : 0;
        }

        return $count;
    }
}
