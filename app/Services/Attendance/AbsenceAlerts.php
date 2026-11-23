<?php

namespace App\Services\Attendance;

use App\Models\Enrollment;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\Sms\SmsService;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells parents when their child is marked absent: a push to the child's private topic (parents'
 * phones subscribe after signing in) and, if the school switched it on, an SMS. Only for children
 * who have just become absent, so re-saving a register never alerts twice.
 */
class AbsenceAlerts
{
    public function __construct(private ModuleManager $modules, private FcmClient $fcm) {}

    /** @param  list<int>  $enrollmentIds  enrollments that were just marked absent */
    public function send(array $enrollmentIds, Carbon $date): void
    {
        if ($enrollmentIds === [] || ! $date->isToday()) {
            return; // corrections to past days do not alert anyone
        }

        $push = $this->modules->enabled('push') && $this->fcm->isConfigured();
        $sms = $this->modules->enabled('messaging') && setting('sms_absence_enabled', false);
        if (! $push && ! $sms) {
            return;
        }

        $students = Enrollment::with('student', 'section.schoolClass')->whereIn('id', $enrollmentIds)->get();
        foreach ($students as $enrollment) {
            $student = $enrollment->student;
            if (! $student) {
                continue;
            }
            if ($push) {
                $this->push($student, $enrollment, $date);
            }
            if ($sms) {
                app(SmsService::class)->sendAbsenceAlert($student, $date);
            }
        }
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
