<?php

namespace App\Http\Controllers\Site;

use App\Enums\StaffStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentOutpass;
use App\Services\MediaService;
use App\Services\ModuleManager;
use App\Services\SignedLinks;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Opened by scanning an ID card's QR with any phone camera (gate, library, exam hall), by anyone.
 * Shows only what a guard needs to match the card to the person: photo, name, class, school, year,
 * whether the card is valid today and whether the student has a gate pass (never its reason or who
 * collects the student). The signature is checked before any record is looked up, and every failure
 * (unsigned, edited, unknown, another school's card) gets the same page, so the page never tells
 * which ids exist.
 */
class VerifyIdController extends Controller
{
    public function __construct(private SignedLinks $links) {}

    public function student(Request $request, string $enrollment, ModuleManager $modules): View
    {
        $card = $this->links->hasValidSignature($request)
            ? Enrollment::with(['student', 'academicYear', 'section.schoolClass'])->find($enrollment)
            : null;
        $student = $card?->student;
        if (! $student) {
            return view('site.verify-student', ['forged' => true]);
        }

        $valid = $student->status === StudentStatus::Active && $card->academicYear?->is_current;

        return view('site.verify-student', [
            'forged' => false,
            'valid' => $valid,
            'student' => $student,
            'enrollment' => $card,
            'gatePass' => $valid && $modules->enabled('outpass') ? $this->gatePass($student) : null,
        ]);
    }

    public function staff(Request $request, string $staff): View
    {
        $member = $this->links->hasValidSignature($request) ? StaffMember::with('teacherProfile')->find($staff) : null;
        if (! $member) {
            return view('site.verify-staff', ['forged' => true]);
        }

        return view('site.verify-staff', [
            'forged' => false,
            'staff' => $member,
            'valid' => $member->status === StaffStatus::Active,
            'photo' => $member->teacherProfile?->photo ? MediaService::url($member->teacherProfile->photo) : null,
        ]);
    }

    /**
     * Whether the student may be outside today: a pass approved for today, or one they are out on.
     *
     * @return array{active: bool, until: ?string}
     */
    private function gatePass(Student $student): array
    {
        $pass = StudentOutpass::where('student_id', $student->id)
            ->where(fn ($query) => $query->where('status', 'departed')
                ->orWhere(fn ($query) => $query->where('status', 'approved')->whereDate('departure_at', today())))
            ->latest('departure_at')
            ->first();
        $back = $pass?->expected_return_at;

        return [
            'active' => $pass !== null,
            'until' => $back ? ($back->isToday() ? '' : (NepaliDate::bs($back, 'Y-m-d') ?? $back->toDateString()).' ').$back->format('h:i A') : null,
        ];
    }
}
