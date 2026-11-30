<?php

namespace App\Services\Attendance;

use App\Jobs\SendAbsenceAlerts;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\Sms\SmsService;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells parents when their child is marked absent: a push to the child's private topic (parents'
 * phones subscribe after signing in) and, if the school switched it on, an SMS. Only for children
 * who have just become absent, and at most once per child per day, so re-saving never alerts twice.
 * Saving a register only queues the alerts (queue()); the queue worker sends them (send()).
 */
class AbsenceAlerts
{
    public function __construct(private ModuleManager $modules, private FcmClient $fcm, private SmsService $sms) {}

    /**
     * Queue the alerts for a register that was just saved. They go out once the save has committed,
     * so a slow push or SMS provider never holds up the teacher.
     *
     * @param  list<int>  $enrollmentIds  enrollments that were just marked absent
     */
    public function queue(array $enrollmentIds, Carbon $date): void
    {
        if ($enrollmentIds === [] || ! $date->isToday()) {
            return; // corrections to past days do not alert anyone
        }

        SendAbsenceAlerts::dispatch(app(CurrentSchool::class)->getOrFail()->id, array_values($enrollmentIds), $date->toDateString())
            ->afterCommit();
    }

    /**
     * Send the alerts now (from the SendAbsenceAlerts job). Stops at $deadline if one is given.
     *
     * @param  list<int>  $enrollmentIds  enrollments that were just marked absent
     * @return list<int> enrollments not reached before the deadline
     */
    public function send(array $enrollmentIds, Carbon $date, ?CarbonInterface $deadline = null): array
    {
        if ($enrollmentIds === [] || ! $date->isToday()) {
            return []; // a job that waited past midnight must not say "absent today"
        }

        $push = $this->modules->enabled('push') && $this->fcm->isConfigured();
        $sms = $this->modules->enabled('messaging') && setting('sms_absence_enabled', false);
        if (! $push && ! $sms) {
            return [];
        }

        $enrollments = Enrollment::with('student', 'section.schoolClass')->whereIn('id', $enrollmentIds)->orderBy('id')->get()->values();
        $smsIds = [];
        $left = [];
        foreach ($enrollments as $index => $enrollment) {
            if ($deadline && now()->gte($deadline)) {
                $left = $enrollments->slice($index)->pluck('id')->values()->all();
                break;
            }
            $student = $enrollment->student;
            if (! $student || ! Cache::add("absence-alert:{$enrollment->school_id}:{$enrollment->id}:{$date->toDateString()}", true, now()->addDays(2))) {
                continue;
            }
            if ($push) {
                $this->push($student, $enrollment, $date);
            }
            if ($sms && ($log = $this->sms->queueAbsenceAlert($student, $date)) && $log->status === 'queued') {
                $smsIds[] = $log->id;
            }
        }

        $this->sms->dispatchQueued($smsIds);

        return $left;
    }

    private function push(Student $student, Enrollment $enrollment, Carbon $date): void
    {
        $class = trim(($enrollment->section?->schoolClass?->name ?? '').' '.($enrollment->section?->name ?? ''));
        $bs = NepaliDate::bs($date, 'Y-m-d') ?? $date->toDateString();

        try {
            $this->fcm->sendToTopic(
                PushService::studentTopic($student),
                "{$student->first_name} was marked absent",
                "Absent in {$class} on {$bs} BS. If this is unexpected, please contact the school.",
                ['type' => 'attendance', 'student' => (string) $student->id, 'date' => $date->toDateString()],
            );
        } catch (Throwable $e) {
            // A failed push must never undo or block saving attendance.
            Log::warning('Absence push failed', ['student' => $student->id, 'error' => $e->getMessage()]);
        }
    }
}
