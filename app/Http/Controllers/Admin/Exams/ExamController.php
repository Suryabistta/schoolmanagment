<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\ExamTerm;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Services\Exams\ExamAccess;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Exams home: the year's terms and, for teachers, the subjects/sections they enter marks for. */
class ExamController extends Controller
{
    public function index(Request $request, Roster $roster, ExamAccess $access): View
    {
        $year = $roster->currentYear();
        $terms = $year ? ExamTerm::where('academic_year_id', $year->id)->ordered()->get() : collect();
        // No current year yet (a new school): the page shows its "set a current academic year" state instead.
        $assignments = $year ? $access->assignmentsFor($request->user(), $year) : null;
        $assignments?->load(['subject', 'section.schoolClass']);

        return view('admin.exams.index', [
            'year' => $year,
            'terms' => $terms,
            'assignments' => $assignments,
            'subjectCount' => Subject::count(),
            'isAdmin' => $access->isAdmin($request->user()),
            'unassigned' => $year && $assignments === null ? max(0, Subject::count() - SubjectTeacher::where('academic_year_id', $year->id)->distinct()->count('subject_id')) : 0,
        ]);
    }
}
