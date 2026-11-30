<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\StaffStatus;
use App\Models\LeaveRequest;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\NepaliDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Staff checking themselves in and out from the app (docs/06-ATTENDANCE.md):
 * - anyone with an app staff role whose account is linked to a staff record (not "Left");
 * - server time only, no location; present, or late after the school's start time plus the grace
 *   minutes (settings "staff_day_starts_at" and "staff_late_after_minutes");
 * - one record per day (StaffAttendance), refused on holidays and weekly days off;
 * - the office's mark on the web wins: once it has marked the day, the app cannot check in, and the
 *   office can still change a checked-in day (StaffAttendanceController).
 */
class StaffCheckIn
{
    public const DEFAULT_DAY_STARTS_AT = '10:00';

    public const DEFAULT_LATE_AFTER_MINUTES = 15;

    public function __construct(private AttendanceService $attendance, private AuditLogger $audit) {}

    /** The user's own staff record, if they have one and have not left. */
    public function staffFor(User $user): ?StaffMember
    {
        return StaffMember::active()->where('user_id', $user->id)->first();
    }

    /** When the school day starts for staff ("HH:MM"). */
    public function dayStartsAt(): string
    {
        $value = (string) setting('staff_day_starts_at', self::DEFAULT_DAY_STARTS_AT);

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : self::DEFAULT_DAY_STARTS_AT;
    }

    /** Minutes after the start a check-in is still on time. */
    public function lateAfterMinutes(): int
    {
        return max(0, min(240, (int) setting('staff_late_after_minutes', self::DEFAULT_LATE_AFTER_MINUTES)));
    }

    /** A check-in after this moment of the day counts as late. */
    public function lateFrom(Carbon $day): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->dayStartsAt()));

        return $day->copy()->setTime($hour, $minute)->addMinutes($this->lateAfterMinutes());
    }

    public function recordFor(StaffMember $staff, Carbon $day): ?StaffAttendance
    {
        return StaffAttendance::where('staff_id', $staff->id)->whereDate('date', $day->toDateString())->first();
    }

    /** Checks the staff member in now: present, or late after the grace time. Checking in twice changes nothing. */
    public function checkIn(StaffMember $staff, User $user): StaffAttendance
    {
        $today = today();
        if ($holiday = $this->attendance->holidayOn($today)) {
            throw ValidationException::withMessages(['check_in' => "There is no check-in today: {$holiday}."]);
        }
        $record = $this->recordFor($staff, $today);
        if ($record?->check_in_at) {
            return $record;
        }
        if ($record) {
            throw ValidationException::withMessages(['check_in' => 'The office has already marked your attendance today ('.$record->status->label().').']);
        }

        $now = now();
        $status = $now->gt($this->lateFrom($today)) ? AttendanceStatus::Late : AttendanceStatus::Present;
        try {
            $record = StaffAttendance::create([
                'staff_id' => $staff->id, 'date' => $today->toDateString(), 'status' => $status,
                'check_in_at' => $now, 'source' => StaffAttendance::SOURCE_APP, 'marked_by' => $user->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->recordFor($staff, $today); // a second tap at the same moment
        }
        $this->audit->log('staff_attendance.checked_in', $record, ['date' => $today->toDateString(), 'status' => $status->value]);

        return $record;
    }

    public function checkOut(StaffMember $staff): StaffAttendance
    {
        $record = $this->recordFor($staff, today());
        if (! $record?->check_in_at) {
            throw ValidationException::withMessages(['check_out' => 'You have not checked in today.']);
        }
        if ($record->check_out_at) {
            throw ValidationException::withMessages(['check_out' => 'You have already checked out today.']);
        }
        $record->update(['check_out_at' => now()]);
        $this->audit->log('staff_attendance.checked_out', $record, ['date' => $record->date->toDateString()]);

        return $record;
    }

    /**
     * Today's check-in card for one person.
     *
     * @return array{linked: bool, date: string, date_bs: ?string, holiday: ?string, status: ?string, check_in: ?string, check_out: ?string, source: ?string, by_office: bool, can_check_in: bool, can_check_out: bool, day_starts_at: string, late_after: string}
     */
    public function state(?StaffMember $staff): array
    {
        $today = today();
        $holiday = $this->attendance->holidayOn($today);
        $record = $staff ? $this->recordFor($staff, $today) : null;

        return [
            'linked' => $staff !== null,
            'date' => $today->toDateString(),
            'date_bs' => NepaliDate::bs($today, 'Y-m-d'),
            'holiday' => $holiday,
            'status' => $record?->status->value,
            'check_in' => $record?->check_in_at?->format('H:i'),
            'check_out' => $record?->check_out_at?->format('H:i'),
            'source' => $record?->source,
            'by_office' => $record !== null && $record->check_in_at === null,
            'can_check_in' => $staff !== null && $holiday === null && $record === null,
            'can_check_out' => $record?->check_in_at !== null && $record->check_out_at === null,
            'day_starts_at' => $this->dayStartsAt(),
            'late_after' => $this->lateFrom($today)->format('H:i'),
        ];
    }

    /**
     * Every staff member's day for the office: arrived (present or late), late, on leave (marked, an
     * approved leave request, or staff status "On leave"), absent, or not yet.
     *
     * @return array{totals: array{staff: int, checked_in: int, late: int, on_leave: int, absent: int, not_yet: int}, staff: list<array{id: int, name: string, designation: ?string, state: string, status: ?string, check_in: ?string, check_out: ?string, source: ?string, remark: ?string}>}
     */
    public function day(Carbon $date): array
    {
        $records = StaffAttendance::whereDate('date', $date->toDateString())->get()->keyBy('staff_id');
        $onLeave = LeaveRequest::where('type', LeaveRequest::TYPE_STAFF)->where('status', 'approved')
            ->whereDate('from_date', '<=', $date->toDateString())->whereDate('to_date', '>=', $date->toDateString())
            ->pluck('staff_id')->map(fn ($id) => (int) $id)->all();

        $rows = StaffMember::active()->orderBy('name')->get()->map(function (StaffMember $staff) use ($records, $onLeave) {
            $record = $records->get($staff->id);
            $state = match (true) {
                $record !== null => $record->status === AttendanceStatus::Leave ? 'leave' : $record->status->value,
                in_array($staff->id, $onLeave, true) || $staff->status === StaffStatus::OnLeave => 'leave',
                default => 'not_yet',
            };

            return [
                'id' => $staff->id,
                'name' => $staff->name,
                'designation' => $staff->designation,
                'state' => $state,
                'status' => $record?->status->value,
                'check_in' => $record?->check_in_at?->format('H:i'),
                'check_out' => $record?->check_out_at?->format('H:i'),
                'source' => $record?->source,
                'remark' => $record?->remark,
            ];
        })->values();
        $count = fn (string ...$states) => $rows->whereIn('state', $states)->count();

        return [
            'totals' => [
                'staff' => $rows->count(),
                'checked_in' => $count('present', 'late'),
                'late' => $count('late'),
                'on_leave' => $count('leave'),
                'absent' => $count('absent'),
                'not_yet' => $count('not_yet'),
            ],
            'staff' => $rows->all(),
        ];
    }
}
