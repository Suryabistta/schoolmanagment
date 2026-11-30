<?php

namespace App\Services\Privacy;

use App\Enums\SchoolStatus;
use App\Models\DataExport;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ModuleManager;
use App\Tenancy\HostResolver;
use Illuminate\Support\Facades\DB;

/**
 * Closing a school from the console ("Close school") and reopening it during the grace period.
 * Closing stops the website, the admin panel and the API (IdentifyTenant shows the "closed" page),
 * signs everyone out (app tokens, browser sessions, remember-me), queues a final whole-school export
 * for the person who closed it, and schedules the permanent purge (schools:purge-closed) after the
 * grace period. Reopening cancels the purge; people sign in again.
 */
class SchoolOffboarding
{
    public function __construct(private SchoolDataExporter $exporter, private AuditLogger $audit, private ModuleManager $modules) {}

    /** Closes the school and returns its final export (an export already being made counts). */
    public function close(School $school, User $by, int $graceDays, ?string $reason = null): DataExport
    {
        DB::transaction(function () use ($school, $by, $graceDays, $reason) {
            $school->forceFill([
                'status' => SchoolStatus::Closed,
                'closed_at' => now(),
                'closed_by' => $by->id,
                'close_reason' => $reason,
                'purge_after' => now()->addDays($graceDays),
            ])->save();
            self::revokeSignIns($school);
        });
        $this->forgetCaches($school);
        $this->audit->log('school.closed', $school, ['grace_days' => $graceDays, 'purge_after' => $school->purge_after->toDateString(), 'reason' => $reason]);

        return $school->dataExports()->inProgress()->first()
            ?? $this->exporter->request($school, $by, DataExport::REASON_CLOSURE);
    }

    /** Cancels a closure: the school is served again (as active) and nothing is purged. */
    public function reopen(School $school): void
    {
        $school->forceFill(['status' => SchoolStatus::Active, 'closed_at' => null, 'closed_by' => null, 'close_reason' => null, 'purge_after' => null])->save();
        $this->forgetCaches($school);
        $this->audit->log('school.reopened', $school);
    }

    /**
     * Ends every sign-in of the school's people: mobile app tokens of staff, parents and students,
     * staff browser sessions (database session driver) and remember-me cookies.
     */
    public static function revokeSignIns(School $school): void
    {
        foreach ([User::class => 'users', Student::class => 'students', Guardian::class => 'guardians'] as $model => $table) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', (new $model)->getMorphClass())
                ->whereIn('tokenable_id', DB::table($table)->where('school_id', $school->id)->select('id'))
                ->delete();
        }

        $userIds = DB::table('users')->where('school_id', $school->id)->pluck('id');
        DB::table('users')->where('school_id', $school->id)->update(['remember_token' => null]);
        if (config('session.driver') === 'database') {
            foreach ($userIds->chunk(500) as $chunk) {
                DB::connection(config('session.connection'))->table(config('session.table'))->whereIn('user_id', $chunk->all())->delete();
            }
        }
    }

    /** Hosts, modules and settings are cached per school; drop them so the new status is seen at once. */
    public function forgetCaches(School $school): void
    {
        HostResolver::forget($school->subdomainHost());
        $school->domains()->pluck('domain')->each(fn (string $domain) => HostResolver::forget($domain));
        $this->modules->flush($school);
    }
}
