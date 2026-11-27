<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentIdCardController extends Controller
{
    public function __construct(private Roster $roster) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::latestFirst()->pluck('name', 'id')->all();
        $yearId = $request->integer('year') ?: AcademicYear::current()->value('id');
        $year = AcademicYear::find($yearId);

        $classes = SchoolClass::ordered()->with('sections')->get();
        $classId = $request->integer('class') ?: $classes->first()?->id;
        $selectedClass = $classes->firstWhere('id', $classId);

        $sectionId = $request->integer('section') ?: $selectedClass?->sections->first()?->id;
        $layout = in_array($request->query('layout'), ['portrait', 'landscape'], true) ? $request->query('layout') : 'portrait';
        $side = in_array($request->query('side'), ['front', 'back', 'both'], true) ? $request->query('side') : 'front';

        $students = collect();
        if ($sectionId && $year) {
            $section = Section::find($sectionId);
            if ($section) {
                $students = $this->roster->studentsIn($section, $year);
                $students->load('guardians');
                // Every card is for this section: hand it to each enrollment instead of lazy-loading it per card.
                $section->loadMissing('schoolClass');
                $students->each(fn ($student) => $student->enrollment?->setRelation('section', $section));

                $selectedIds = $request->input('selected_students');
                if (! empty($selectedIds) && is_array($selectedIds)) {
                    $selectedInts = array_map('intval', $selectedIds);
                    $students = $students->filter(fn ($s) => in_array($s->id, $selectedInts, true));
                }
            }
        }

        return view('admin.school.students.id_cards', [
            'years' => $years,
            'year' => $year,
            'classes' => $classes,
            'classId' => $classId,
            'sectionId' => $sectionId,
            'layout' => $layout,
            'side' => $side,
            'students' => $students,
        ]);
    }

    public function show(Student $student, Request $request): View
    {
        $student->load(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear', 'guardians']);
        $layout = in_array($request->query('layout'), ['portrait', 'landscape'], true) ? $request->query('layout') : 'portrait';
        $year = $student->currentEnrollment?->academicYear ?? AcademicYear::current()->first();

        return view('admin.school.students.id_card_single', [
            'student' => $student,
            'enrollment' => $student->currentEnrollment,
            'year' => $year,
            'layout' => $layout,
        ]);
    }
}
