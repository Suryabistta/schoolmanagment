<?php

namespace App\Http\Controllers\Site;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\StudentOutpass;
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
}
