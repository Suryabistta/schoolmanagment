<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Rules\NepalPhone;
use App\Services\SchoolManagement\Roster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Typeahead for <x-admin.student-picker>: active students by name, admission number or (for staff
 * allowed to see guardian contacts) guardian phone, with their current class and section.
 *
 * "for" names the form asking, which decides the permission and whose students are offered:
 * the library, hostel and transport forms offer every student (as their old lists did); the gate
 * pass form and the default offer only the students the user may see (Roster).
 * Tenant-scoped through BelongsToSchool; the forms still validate the id with a school-scoped rule.
 */
class StudentSearchController extends Controller
{
    public const MAX_RESULTS = 15;

    /** @var array<string, array{module: string, ability: string, roster: bool}> */
    private const PURPOSES = [
        'students' => ['module' => 'students', 'ability' => 'view-students', 'roster' => true],
        'library' => ['module' => 'library', 'ability' => 'manage-library', 'roster' => false],
        'hostel' => ['module' => 'hostel', 'ability' => 'manage-hostel', 'roster' => false],
        'transport' => ['module' => 'transport', 'ability' => 'manage-transport', 'roster' => false],
        'outpass' => ['module' => 'outpass', 'ability' => 'manage-outpass', 'roster' => true],
    ];

    public function __invoke(Request $request, Roster $roster): JsonResponse
    {
        $purpose = self::PURPOSES[(string) $request->query('for', 'students')] ?? abort(404);
        abort_unless(module_enabled($purpose['module']), 404);
        abort_unless($request->user()->can($purpose['ability']), 403);

        $term = mb_substr(trim((string) $request->query('q')), 0, 50);
        $id = $request->integer('id');
        if ($id === 0 && mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $phone = $request->user()->can('view-student-details') ? NepalPhone::normalize($term) : null;

        $students = ($purpose['roster'] ? $roster->visibleStudents($request->user()) : Student::query())
            ->active()
            ->when($id, fn (Builder $q) => $q->whereKey($id), fn (Builder $q) => $q->where(fn (Builder $w) => $w->search($term)
                ->when($phone, fn (Builder $w) => $w->orWhereHas('guardians', fn (Builder $g) => $g->where('phone', $phone)))))
            ->with('currentEnrollment.section.schoolClass')
            ->orderBy('first_name')->orderBy('last_name')
            ->limit(self::MAX_RESULTS)
            ->get();

        return response()->json(['results' => $students->map(fn (Student $s) => [
            'id' => $s->id,
            'name' => $s->fullName(),
            'admission_no' => $s->admission_no,
            'class' => $s->currentEnrollment?->section?->label(),
        ])->values()]);
    }
}
