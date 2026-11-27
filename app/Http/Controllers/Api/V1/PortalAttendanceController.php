<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use App\Services\Attendance\AbsenceAlerts;
use App\Services\Attendance\AttendanceService;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Roll call from the app (teachers and school admins). Same rules as the web register:
 * the Roster decides which sections, old days are locked, holidays are refused, and parents of
 * children who just became absent are alerted.
 */
class PortalAttendanceController extends ApiController
{
    public function __construct(private PortalAccess $access, private AttendanceService $attendance, private Roster $roster) {}

    /** Sections the user can mark, with today's progress. */
    public function sections(Request $request): JsonResponse
    {
        $user = $this->staff($request);
        $year = $this->roster->currentYear();
        $today = today();

        $sections = $year ? $this->roster->sectionsFor($user, $year)->filter(fn (Section $s) => $this->attendance->canMark($user, $s)) : collect();

        return response()->json(['data' => [
            'date' => $today->toDateString(),
            'date_bs' => NepaliDate::bs($today, 'Y-m-d'),
            'holiday' => $this->attendance->holidayOn($today),
            'sections' => $sections->map(fn (Section $s) => [
                'id' => $s->id,
                'name' => trim(($s->schoolClass?->name ?? '').' – '.$s->name),
                'students' => $this->attendance->enrollments($s, $year)->count(),
                'marked' => $this->attendance->recordsFor($s, $today)->count(),
            ])->values(),
        ]]);
    }

    /** One section's register for a day (?date=Y-m-d, default today). */
    public function show(Request $request, Section $section): JsonResponse
    {
        $user = $this->staff($request);
        abort_unless($this->attendance->canMark($user, $section), 403, 'You cannot take attendance for this section.');
        $date = $this->date($request);
        $year = $this->attendance->yearFor($date);
        abort_if($year === null, 422, 'Set up an academic year first.');

        $section->loadMissing('schoolClass');
        $records = $this->attendance->recordsFor($section, $date);

        return response()->json(['data' => [
            'section' => ['id' => $section->id, 'name' => trim(($section->schoolClass?->name ?? '').' – '.$section->name)],
            'date' => $date->toDateString(),
            'date_bs' => NepaliDate::bs($date, 'Y-m-d'),
            'holiday' => $this->attendance->holidayOn($date),
            'locked' => $this->attendance->isLocked($date, $user),
            'statuses' => array_map(fn (AttendanceStatus $s) => ['value' => $s->value, 'label' => $s->label(), 'code' => $s->code()], AttendanceStatus::cases()),
            'students' => $this->attendance->enrollments($section, $year)->map(fn (Enrollment $e) => [
                'enrollment_id' => $e->id,
                'roll_no' => $e->roll_no,
                'name' => $e->student?->fullName(),
                'status' => $records->get($e->id)?->status->value,
                'remark' => $records->get($e->id)?->remark,
            ])->values(),
        ]]);
    }

    /** Save a section's day: {date, attendance: {enrollment_id: {status, remark?}}}. */
    public function update(Request $request, Section $section, AbsenceAlerts $alerts): JsonResponse
    {
        $user = $this->staff($request);
        abort_unless($this->attendance->canMark($user, $section), 403, 'You cannot take attendance for this section.');
        $date = $this->date($request);

        abort_if($date->gt(today()), 422, 'Attendance cannot be marked for a future date.');
        abort_if($this->attendance->isLocked($date, $user), 422, "Attendance older than {$this->attendance->lockDays()} days is locked. Ask a school admin to change it.");
        if ($holiday = $this->attendance->holidayOn($date)) {
            abort(422, "{$holiday} is a holiday; attendance is not taken.");
        }
        $year = $this->attendance->yearFor($date);
        abort_if($year === null, 422, 'Set up an academic year first.');

        $data = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'attendance.*.remark' => ['nullable', 'string', 'max:150'],
        ]);

        $result = $this->attendance->saveSection($section, $year, $date, $data['attendance'], $user);
        $alerts->queue($result['newly_absent'], $date);

        return response()->json(['data' => [
            'created' => $result['created'],
            'changed' => $result['changed'],
            'alerted' => count($result['newly_absent']),
        ]]);
    }

    private function staff(Request $request): User
    {
        $this->access->requireModule('attendance');
        $role = $this->access->role($request);
        abort_unless(in_array($role, ['teacher', 'admin'], true), 403, 'Only staff can take attendance.');

        return $request->user();
    }

    private function date(Request $request): Carbon
    {
        $value = $request->input('date');

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value)->startOfDay() : today();
    }
}
