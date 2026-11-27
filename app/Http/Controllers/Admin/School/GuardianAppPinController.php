<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Push\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

/**
 * Issues (or resets) a parent's mobile app PIN. The PIN is random, stored hashed and shown to the
 * admin exactly once, to pass on privately. Resetting or removing signs the parent out of every
 * phone and renames their and their children's private push topics, so a phone that is signed out
 * (or a copy of the app that kept the topic names) stops getting the children's alerts.
 */
class GuardianAppPinController extends Controller
{
    public const PIN_LENGTH = 6;

    public function __construct(private AuditLogger $audit) {}

    public function store(Student $student, Guardian $guardian): RedirectResponse
    {
        abort_unless($student->guardians()->whereKey($guardian->id)->exists(), 404);

        $isReset = $guardian->hasAppAccess();
        $pin = str_pad((string) random_int(0, 10 ** self::PIN_LENGTH - 1), self::PIN_LENGTH, '0', STR_PAD_LEFT);
        $guardian->forceFill(['app_pin' => Hash::make($pin), 'app_pin_set_at' => now()])->save();
        $guardian->tokens()->delete();
        if ($isReset) {
            PushService::rotateGuardianTopics($guardian);
        }
        $this->audit->log('guardian.app_pin_issued', $guardian);

        return redirect()->route('admin.students.show', $student)->with(
            'success',
            __('App PIN for :name (:phone): :pin. Give it to them privately; it will not be shown again. They sign in with their phone number and this PIN.', [
                'name' => $guardian->name,
                'phone' => $guardian->phone,
                'pin' => $pin,
            ]),
        );
    }

    public function destroy(Student $student, Guardian $guardian): RedirectResponse
    {
        abort_unless($student->guardians()->whereKey($guardian->id)->exists(), 404);

        $guardian->forceFill(['app_pin' => null, 'app_pin_set_at' => null])->save();
        $guardian->tokens()->delete();
        PushService::rotateGuardianTopics($guardian);
        $this->audit->log('guardian.app_access_revoked', $guardian);

        return redirect()->route('admin.students.show', $student)->with('success', __('App access removed for :name.', ['name' => $guardian->name]));
    }
}
