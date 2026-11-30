<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Rules\NepalPhone;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The search box in the admin top bar: students by name or admission number (only those the user may
 * see, via the Roster), staff by name or phone and guardians by phone (school admins only: those are
 * contact details).
 */
class GlobalSearchController extends Controller
{
    public const PER_GROUP = 10;

    public function __invoke(Request $request, ModuleManager $modules, Roster $roster): View
    {
        $user = $request->user();
        $scopes = self::scopesFor($user, $modules);
        abort_if($scopes === [], 403);

        $term = mb_substr(trim((string) $request->query('q')), 0, 50);
        $searched = mb_strlen($term) >= 2;
        $phone = $searched ? NepalPhone::normalize($term) : null;
        $like = '%'.addcslashes($term, '%_\\').'%';

        return view('admin.search', [
            'term' => $term,
            'searched' => $searched,
            'scopes' => $scopes,
            'students' => $searched && in_array('students', $scopes, true)
                ? $roster->visibleStudents($user)->search($term)->with('currentEnrollment.section.schoolClass')
                    ->orderBy('first_name')->orderBy('last_name')->limit(self::PER_GROUP)->get()
                : collect(),
            'staff' => $searched && in_array('staff', $scopes, true)
                ? StaffMember::where(fn ($q) => $q->where('name', 'like', $like)->when($phone, fn ($q) => $q->orWhere('phone', $phone)))
                    ->orderBy('name')->limit(self::PER_GROUP)->get()
                : collect(),
            'guardians' => $phone && in_array('guardians', $scopes, true)
                ? Guardian::where('phone', $phone)->with('students')->limit(self::PER_GROUP)->get()
                : collect(),
        ]);
    }

    /** @return list<'students'|'staff'|'guardians'> what this user's search covers (empty: no search box) */
    public static function scopesFor(User $user, ModuleManager $modules): array
    {
        $students = $modules->enabled('students') && $user->can('viewAny', Student::class);

        return array_values(array_filter([
            $students ? 'students' : null,
            $modules->enabled('staff') && $user->can('manage-staff') ? 'staff' : null,
            $students && $user->can('view-student-details') ? 'guardians' : null,
        ]));
    }
}
