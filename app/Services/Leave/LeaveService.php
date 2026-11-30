<?php

namespace App\Services\Leave;

use App\Enums\AttendanceStatus;
use App\Jobs\SendLeaveDecisionPush;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\Push\StaffAlerts;
use App\Services\SchoolManagement\Roster;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Leave rules:
 * - Parents request leave for their own children; staff request their own leave.
 * - Dates: up to 30 days, not more than 7 days in the past, not over an already-pending/approved request.
 * - Student leave is decided by the class teacher of the child's section (Roster) or a school admin;
 *   staff leave only by a school admin. Nobody decides their own leave.
 * - Approving student leave marks the register "Leave" for those school days (days already marked
 *   are left alone), and the parents get a push (from the queue worker, SendLeaveDecisionPush).
 * - The requester may cancel while it is still pending.
 * - A new request alerts the phones of those who may decide it (StaffAlerts).
 */
class LeaveService
{
    public const MAX_DAYS = 30;

    public const MAX_DAYS_BACK = 7;

    public function __construct(
        private Roster $roster,
        private AttendanceService $attendance,
        private AuditLogger $audit,
        private ModuleManager $modules,
        private FcmClient $fcm,
        private StaffAlerts $alerts,
    ) {}

    public function requestForStudent(Guardian $guardian, Student $student, Carbon $from, Carbon $to, string $reason): LeaveRequest
    {
        abort_unless($guardian->students()->whereKey($student->id)->exists(), 403, 'You can only request leave for your own children.');
        $this->checkDates($from, $to, fn (Builder $q) => $q->where('student_id', $student->id));

        $leave = new LeaveRequest(['type' => LeaveRequest::TYPE_STUDENT, 'student_id' => $student->id, 'from_date' => $from, 'to_date' => $to, 'reason' => trim($reason), 'status' => 'pending']);
        $leave->requestedBy()->associate($guardian);
        $leave->save();
        $this->alerts->leaveRequested($leave);

        return $leave;
    }

    public function requestForStaff(User $user, Carbon $from, Carbon $to, string $reason): LeaveRequest
    {
        $staff = StaffMember::where('user_id', $user->id)->first();
        if (! $staff) {
            throw ValidationException::withMessages(['from_date' => 'Your account is not linked to a staff record. Ask a school admin to link it under Staff.']);
        }
        $this->checkDates($from, $to, fn (Builder $q) => $q->where('staff_id', $staff->id));

        $leave = new LeaveRequest(['type' => LeaveRequest::TYPE_STAFF, 'staff_id' => $staff->id, 'from_date' => $from, 'to_date' => $to, 'reason' => trim($reason), 'status' => 'pending']);
        $leave->requestedBy()->associate($user);
        $leave->save();
        $this->audit->log('leave.requested', $leave);
        $this->alerts->leaveRequested($leave);

        return $leave;
    }

    /** Requests this user may decide (pending first). */
    public function reviewable(User $user): Builder
    {
        $query = LeaveRequest::query()->with(['student.currentEnrollment.section.schoolClass', 'staff', 'reviewer']);
        if ($user->isSchoolAdmin()) {
            return $query;
        }

        return $query->where('type', LeaveRequest::TYPE_STUDENT)
            ->whereHas('student.currentEnrollment', fn ($q) => $q->whereIn('section_id', $this->classTeacherSectionIds($user) ?: [0]));
    }

    public function canDecide(User $user, LeaveRequest $leave): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($leave->type === LeaveRequest::TYPE_STAFF) {
            return $user->isSchoolAdmin() && $leave->staff?->user_id !== $user->id;
        }
        if ($user->isSchoolAdmin()) {
            return true;
        }
        $section = $leave->student?->currentEnrollment?->section_id;

        return $section !== null && in_array($section, $this->classTeacherSectionIds($user), true);
    }

    public function decide(User $user, LeaveRequest $leave, bool $approve, ?string $note = null): LeaveRequest
    {
        abort_unless($this->canDecide($user, $leave), 403, 'You cannot decide this leave request.');
        abort_unless($leave->isPending(), 422, 'This request has already been decided.');

        DB::transaction(function () use ($user, $leave, $approve, $note) {
            $leave->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_note' => filled($note) ? trim($note) : null,
            ]);
            if ($approve && $leave->type === LeaveRequest::TYPE_STUDENT) {
                $this->markRegister($leave, $user);
            }
        });
        $this->audit->log($approve ? 'leave.approved' : 'leave.rejected', $leave);
        if ($leave->type === LeaveRequest::TYPE_STUDENT && $this->modules->enabled('push') && $this->fcm->isConfigured()) {
            SendLeaveDecisionPush::dispatch($leave->school_id, $leave->id)->afterCommit();
        }

        return $leave;
    }

    public function cancel(LeaveRequest $leave): void
    {
        abort_unless($leave->isPending(), 422, 'Only pending requests can be cancelled.');
        $leave->update(['status' => 'cancelled']);
    }

    /** @return list<int> sections whose class teacher is this user */
    private function classTeacherSectionIds(User $user): array
    {
        $staff = StaffMember::where('user_id', $user->id)->value('id');

        return $staff ? Section::where('class_teacher_id', $staff)->pluck('id')->all() : [];
    }

    private function checkDates(Carbon $from, Carbon $to, callable $owner): void
    {
        $errors = match (true) {
            $to->lt($from) => 'The end date must be on or after the start date.',
            $from->lt(today()->subDays(self::MAX_DAYS_BACK)) => 'Leave can be requested at most '.self::MAX_DAYS_BACK.' days back.',
            $from->diffInDays($to) + 1 > self::MAX_DAYS => 'Leave can be at most '.self::MAX_DAYS.' days at a time.',
            LeaveRequest::query()->tap($owner)->whereIn('status', ['pending', 'approved'])
                ->whereDate('from_date', '<=', $to)->whereDate('to_date', '>=', $from)->exists() => 'There is already a leave request for these dates.',
            default => null,
        };
        if ($errors) {
            throw ValidationException::withMessages(['from_date' => $errors]);
        }
    }

    /** "Leave" on each school day of the request that has no record yet. */
    private function markRegister(LeaveRequest $leave, User $user): void
    {
        $enrollment = $leave->student?->currentEnrollment;
        if (! $enrollment) {
            return;
        }
        foreach (CarbonPeriod::create($leave->from_date, $leave->to_date) as $day) {
            if ($this->attendance->holidayOn($day)) {
                continue;
            }
            StudentAttendance::firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'date' => $day->toDateString()],
                ['section_id' => $enrollment->section_id, 'academic_year_id' => $enrollment->academic_year_id,
                    'status' => AttendanceStatus::Leave, 'remark' => 'Approved leave', 'marked_by' => $user->id],
            );
        }
    }

    /**
     * The family's push about a decided student leave request, sent by the queue worker (SendLeaveDecisionPush).
     * Never throws: a failed push is logged, and the decision shows in the app anyway.
     */
    public function pushDecision(LeaveRequest $leave): void
    {
        $student = $leave->type === LeaveRequest::TYPE_STUDENT && in_array($leave->status, ['approved', 'rejected'], true) ? $leave->student : null;
        if (! $student || ! $this->modules->enabled('push') || ! $this->fcm->isConfigured()) {
            return;
        }
        $approved = $leave->status === 'approved';
        try {
            $this->fcm->sendToTopic(
                PushService::studentTopic($student),
                $approved ? "Leave approved for {$student->first_name}" : "Leave not approved for {$student->first_name}",
                trim($leave->from_date->toDateString().' to '.$leave->to_date->toDateString().'. '.($leave->review_note ?? '')),
                ['type' => 'leave', 'student' => (string) $student->id, 'status' => $leave->status],
            );
        } catch (Throwable $e) {
            Log::warning('Leave push failed', ['leave' => $leave->id, 'error' => $e->getMessage()]);
        }
    }
}
