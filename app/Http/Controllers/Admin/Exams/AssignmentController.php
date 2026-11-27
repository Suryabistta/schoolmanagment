<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Subject teachers per section for the current year. Teachers enter marks only for these. */
class AssignmentController extends Controller
{
    public function __construct(private Roster $roster, private AuditLogger $audit) {}

    public function edit(Request $request): View
    {
        $year = $this->roster->currentYear();
        $sections = $this->roster->sectionsFor($request->user());
        $section = $sections->firstWhere('id', $request->integer('section'));

        return view('admin.exams.assignments.edit', [
            'year' => $year,
            'sections' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
            'section' => $section,
            'subjects' => $section ? Subject::where('school_class_id', $section->school_class_id)->ordered()->get() : collect(),
            'assigned' => $section && $year ? SubjectTeacher::where('academic_year_id', $year->id)->where('section_id', $section->id)->pluck('staff_id', 'subject_id')->all() : [],
            'staff' => StaffMember::active()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $year = $this->roster->currentYear();
        abort_unless($year, 422, __('Set a current academic year first.'));

        $subjectIds = Subject::where('school_class_id', $section->school_class_id)->pluck('id')->all();
        $data = $request->validate([
            'teachers' => ['array'],
            'teachers.*' => ['nullable', 'integer', Rule::exists('staff', 'id')->where('school_id', current_school()->id)],
        ]);

        foreach ($subjectIds as $subjectId) {
            $staffId = $data['teachers'][$subjectId] ?? null;
            $match = ['academic_year_id' => $year->id, 'subject_id' => $subjectId, 'section_id' => $section->id];
            if ($staffId) {
                SubjectTeacher::updateOrCreate($match, ['staff_id' => (int) $staffId]);
            } else {
                SubjectTeacher::where($match)->delete();
            }
        }
        $this->audit->log('subject_teachers.updated', $section, ['year' => $year->name]);

        return redirect()->route('admin.exams.assignments.edit', ['section' => $section->id])->with('success', 'Subject teachers saved.');
    }
}
