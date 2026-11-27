<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

/**
 * A student's own app sign-in (admission number + PIN), typically for grades 9–12. The PIN is
 * random, stored hashed and shown once. Resetting or removing signs the student out everywhere and
 * renames the student's private push topic (see PushService::rotateStudentTopics()).
 */
class StudentAppPinController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function store(Student $student): RedirectResponse
    {
        $isReset = $student->hasAppAccess();
        $pin = str_pad((string) random_int(0, 999999), GuardianAppPinController::PIN_LENGTH, '0', STR_PAD_LEFT);
        $student->forceFill(['app_pin' => Hash::make($pin), 'app_pin_set_at' => now()])->save();
        $student->tokens()->delete();
        if ($isReset) {
            PushService::rotateStudentTopics([$student->id]);
        }
        $this->audit->log('student.app_pin_issued', $student);

        return redirect()->route('admin.students.show', $student)->with(
            'success',
            __('Student app PIN for :name: :pin. They sign in with admission number :number and this PIN. Give it to them privately; it will not be shown again.', [
                'name' => $student->fullName(),
                'pin' => $pin,
                'number' => $student->admission_no,
            ]),
        );
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->forceFill(['app_pin' => null, 'app_pin_set_at' => null])->save();
        $student->tokens()->delete();
        PushService::rotateStudentTopics([$student->id]);
        $this->audit->log('student.app_access_revoked', $student);

        return redirect()->route('admin.students.show', $student)->with('success', __('App access removed for :name.', ['name' => $student->fullName()]));
    }
}
