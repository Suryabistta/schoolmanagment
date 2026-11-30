<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\StaffMember;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\StaffCheckIn;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolFeatures;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Staff checking themselves in and out from the app (server time, no location), and the office's view
 * of today's staff attendance. Rules: App\Services\Attendance\StaffCheckIn.
 * Checking in needs the school's "staff check-in from the phone" switch; the office's view of the day does
 * not, because it also shows the marks made on the web.
 */
class PortalStaffAttendanceController extends ApiController
{
    public function __construct(private PortalAccess $access, private StaffCheckIn $checkIn, private SchoolFeatures $features) {}

    /** Any app staff role: today's status (linked false when the account has no staff record). */
    public function show(Request $request): JsonResponse
    {
        $user = $this->staffUser($request);

        return response()->json(['data' => $this->checkIn->state($this->checkIn->staffFor($user))]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $user = $this->staffUser($request);
        $staff = $this->linkedStaff($request);
        $created = $this->checkIn->recordFor($staff, today()) === null;
        $this->checkIn->checkIn($staff, $user);

        return response()->json(['data' => $this->checkIn->state($staff)], $created ? 201 : 200);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $this->staffUser($request);
        $staff = $this->linkedStaff($request);
        $this->checkIn->checkOut($staff);

        return response()->json(['data' => $this->checkIn->state($staff)]);
    }

    /** School admins: every staff member's day (?date=Y-m-d, default today). */
    public function day(Request $request, AttendanceService $attendance): JsonResponse
    {
        $user = $this->access->admin($request);
        $this->requireModules();
        abort_unless($user->can('manage-staff'), 403, 'Only school admins can see this.');
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $date = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', $request->string('date')->toString()) : today();

        return response()->json(['data' => [
            'date' => $date->toDateString(),
            'date_bs' => NepaliDate::bs($date, 'Y-m-d'),
            'holiday' => $attendance->holidayOn($date),
            'day_starts_at' => $this->checkIn->dayStartsAt(),
            'late_after' => $this->checkIn->lateFrom($date)->format('H:i'),
            ...$this->checkIn->day($date),
        ]]);
    }

    /** Checking in from the phone: off until the school turns it on (SchoolFeatures::STAFF_CHECKIN). */
    private function staffUser(Request $request): User
    {
        $user = $this->access->staff($request);
        $this->requireModules();
        $this->features->require(SchoolFeatures::STAFF_CHECKIN);

        return $user;
    }

    private function linkedStaff(Request $request): StaffMember
    {
        return $this->checkIn->staffFor($request->user())
            ?? abort(422, 'Your account is not linked to a staff record. Ask a school admin to link it under Staff.');
    }

    /** Staff attendance lives in the attendance module and needs staff records. */
    private function requireModules(): void
    {
        $this->access->requireModule('attendance');
        $this->access->requireModule('staff');
    }
}
