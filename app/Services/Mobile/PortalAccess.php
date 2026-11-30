<?php

namespace App\Services\Mobile;

use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\ModuleManager;
use App\Services\Push\PushService;
use App\Services\SchoolFeatures;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\Request;

/**
 * Who may see what in the signed-in mobile portal. Every portal endpoint goes through here, so the
 * rules live in one place:
 * - guardian: only their own active children (a child id that is not theirs is a 403)
 * - teacher: only sections the Roster gives them
 * - admin: the whole school
 * - editor (content editor): notices and the website's inquiries only, no student or staff data
 */
class PortalAccess
{
    /** Modules the app can show, in the order of the app's menu. */
    public const FEATURES = ['attendance', 'fees', 'exams', 'homework', 'timetable', 'notices', 'events', 'push', 'transport', 'library', 'payroll', 'hostel', 'outpass', 'admissions', 'chat', 'meetings', 'permission_slips'];

    public function __construct(private ModuleManager $modules, private Roster $roster) {}

    /** The signed-in account's app role; 403 if it may not use the app. */
    public function role(Request $request): string
    {
        $account = $request->user();
        $role = MobileAuthService::roleOf($account);
        abort_if($role === null || ! $account->tokenCan('portal'), 403, 'This account cannot use the app.');
        if ($account instanceof User) {
            abort_unless($account->is_active, 403, 'This account is disabled.');
        }
        // A student who has left, graduated or transferred keeps no app access (sign-in checks this too).
        if ($account instanceof Student) {
            abort_unless($account->status === StudentStatus::Active, 403, 'This account is disabled.');
        }

        return $role;
    }

    /** The signed-in school admin, for the app's admin screens; 403 for every other role. */
    public function admin(Request $request): User
    {
        abort_unless($this->role($request) === 'admin', 403, 'Only school admins can see this.');

        return $request->user();
    }

    /**
     * A staff account of one of [roles] (default: anyone on the staff with an app role); 403 for the rest.
     *
     * @param  list<string>  $roles
     */
    public function staff(Request $request, array $roles = ['admin', 'teacher', 'accountant']): User
    {
        abort_unless(in_array($this->role($request), $roles, true), 403, 'Only school staff can see this.');

        return $request->user();
    }

    /** Parents and students both see a student's data ("family" roles). */
    public static function isFamily(string $role): bool
    {
        return $role === 'guardian' || $role === 'student';
    }

    /** A guardian's child (the requested one, which must be theirs, or the first); a student is always themselves. */
    public function child(Request $request): ?Student
    {
        $guardian = $request->user();
        if ($guardian instanceof Student) {
            $id = $request->integer('student') ?: null;
            abort_if($id !== null && $id !== $guardian->id, 403, 'You can only see your own data.');

            return $guardian->loadMissing(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear']);
        }
        abort_unless($guardian instanceof Guardian, 403, 'Only parents and students can see this.');

        $query = $guardian->students()->active()
            ->with(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear'])
            ->orderBy('first_name');
        $id = $request->integer('student') ?: null;

        return $id === null ? $query->first() : ($query->whereKey($id)->first() ?? abort(403, 'You can only see your own children.'));
    }

    /** @return list<array<string, mixed>> */
    public function children(Guardian|Student $guardian): array
    {
        if ($guardian instanceof Student) {
            return [$this->childJson($guardian->loadMissing('currentEnrollment.section.schoolClass'))];
        }

        return $guardian->students()->active()
            ->with('currentEnrollment.section.schoolClass')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $s) => $this->childJson($s))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public function childJson(Student $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->fullName(),
            'class' => $s->currentEnrollment?->section?->schoolClass?->name,
            'section' => $s->currentEnrollment?->section?->name,
            'roll_no' => $s->currentEnrollment?->roll_no,
            // The phone subscribes to this to get the child's absence alerts.
            'push_topic' => $this->modules->enabled('push') ? PushService::studentTopic($s) : null,
            // ...and to this one for announcements sent to the child's class or section.
            'section_push_topic' => $this->modules->enabled('push') && $s->currentEnrollment?->section
                ? PushService::sectionTopic($s->currentEnrollment->section) : null,
        ];
    }

    /** @return list<string> features switched on for this school (the app hides the rest) */
    public function features(): array
    {
        return [
            ...array_values(array_filter(self::FEATURES, fn (string $m) => $this->modules->enabled($m))),
            // The school's own switches inside those modules (leave, homework_submissions, staff_checkin, event_replies).
            ...app(SchoolFeatures::class)->forApp(),
        ];
    }

    /** Section ids the account may see; null = every section (admins). */
    public function sectionIds(Request $request): ?array
    {
        $account = $request->user();
        if ($account instanceof Student) {
            return array_values(array_filter([$account->currentEnrollment()->value('section_id')]));
        }
        if ($account instanceof Guardian) {
            return $account->students()->active()->with('currentEnrollment')->get()
                ->pluck('currentEnrollment.section_id')->filter()->unique()->values()->all();
        }

        return $this->roster->sectionIdsFor($account);
    }

    public function requireModule(string $module): void
    {
        abort_unless($this->modules->enabled($module), 404, 'This school does not use this feature.');
    }
}
