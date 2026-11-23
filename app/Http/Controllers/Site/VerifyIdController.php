<?php

namespace App\Http\Controllers\Site;

use App\Enums\StaffStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\StaffMember;
use App\Models\StudentOutpass;
use App\Services\MediaService;
use App\Services\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Opened by scanning a student ID card's QR with any phone camera (gate, library, exam hall).
 * Shows only what a guard needs: photo, name, class and whether the card is valid today.
 */
class VerifyIdController extends Controller
{
    public function student(Request $request, Enrollment $enrollment, ModuleManager $modules): View
    {
        if (! $request->hasValidSignature()) {
            return view('site.verify-student', ['forged' => true]);
        }

        $enrollment->load(['student', 'academicYear', 'section.schoolClass']);
        $student = $enrollment->student;
        $valid = $student->status === StudentStatus::Active && $enrollment->academicYear?->is_current;

        $pass = $valid && $modules->enabled('outpass')
            ? StudentOutpass::where('student_id', $student->id)
                ->whereIn('status', ['approved', 'departed'])
                ->whereDate('departure_at', today())
                ->latest('departure_at')->first()
            : null;

        return view('site.verify-student', [
            'forged' => false,
            'valid' => $valid,
            'student' => $student,
            'enrollment' => $enrollment,
            'pass' => $pass,
        ]);
    }

    public function staff(Request $request, StaffMember $staff): View
    {
        if (! $request->hasValidSignature()) {
            return view('site.verify-staff', ['forged' => true]);
        }
        $staff->load('teacherProfile');

        return view('site.verify-staff', [
            'forged' => false,
            'staff' => $staff,
            'valid' => $staff->status === StaffStatus::Active,
            'photo' => $staff->teacherProfile?->photo ? MediaService::url($staff->teacherProfile->photo) : null,
        ]);
    }
}
