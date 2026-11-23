<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

/**
 * A student's own app sign-in (admission number + PIN), typically for grades 9–12. The PIN is
 * random, stored hashed and shown once. Resetting or removing signs the student out everywhere.
 */
class StudentAppPinController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function store(Student $student): RedirectResponse
    {
        $pin = str_pad((string) random_int(0, 999999), GuardianAppPinController::PIN_LENGTH, '0', STR_PAD_LEFT);
        $student->forceFill(['app_pin' => Hash::make($pin), 'app_pin_set_at' => now()])->save();
        $student->tokens()->delete();
        $this->audit->log('student.app_pin_issued', $student);

        return redirect()->route('admin.students.show', $student)->with(
            'success',
            "Student app PIN for {$student->fullName()}: {$pin}. They sign in with admission number {$student->admission_no} and this PIN. Give it to them privately; it will not be shown again.",
        );
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->forceFill(['app_pin' => null, 'app_pin_set_at' => null])->save();
        $student->tokens()->delete();
        $this->audit->log('student.app_access_revoked', $student);

        return redirect()->route('admin.students.show', $student)->with('success', "App access removed for {$student->fullName()}.");
    }
}
