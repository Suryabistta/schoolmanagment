<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\Exams\Electives;
use App\Services\Exams\ExamAccess;
use App\Services\Exams\MarkEntry;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Marks entry grid: one exam term, one section, one subject; a row per student.
 * Teachers only see and save the subject/section pairs assigned to them.
 * An elective lists only the students who take it (Electives).
 * Marks of a published term are locked until an admin unpublishes it.
 */
class MarkController extends Controller
{
    public function __construct(private Roster $roster, private ExamAccess $access, private AuditLogger $audit, private Electives $electives) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $year = $this->roster->currentYear();
        $terms = $year ? ExamTerm::where('academic_year_id', $year->id)->ordered()->get() : collect();
        $assignments = $year ? $this->access->assignmentsFor($user, $year) : collect();

        // The (section, subject) choices this user has.
        $sections = $assignments === null ? $this->roster->sectionsFor($user) : Section::whereIn('id', $assignments->pluck('section_id'))->with('schoolClass')->get();

        $term = $terms->firstWhere('id', $request->integer('term'));
        $section = $sections->firstWhere('id', $request->integer('section'));
        $subjects = $section ? Subject::where('school_class_id', $section->school_class_id)
            ->when($assignments !== null, fn ($q) => $q->whereIn('id', $assignments->where('section_id', $section->id)->pluck('subject_id')))
            ->ordered()->get() : collect();
        $subject = $subjects->firstWhere('id', $request->integer('subject'));

        $enrollments = collect();
        $marks = collect();
        if ($term && $section && $subject) {
            $enrollments = $this->electives->takers($subject, $this->roster->enrollmentsIn($section, $year));
            $marks = Mark::where('exam_term_id', $term->id)->where('subject_id', $subject->id)
                ->whereIn('enrollment_id', $enrollments->pluck('id'))->get()->keyBy('enrollment_id');
        }

        return view('admin.exams.marks.edit', [
            'year' => $year,
            'terms' => $terms->mapWithKeys(fn ($t) => [$t->id => $t->name.($t->isPublished() ? ' ('.__('published').')' : '')])->all(),
            'sections' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
            'subjectOptions' => $subjects->mapWithKeys(fn (Subject $s) => [$s->id => $s->name.($s->isElective() ? ' ('.__('elective').')' : '')])->all(),
            'term' => $term, 'section' => $section, 'subject' => $subject,
            'enrollments' => $enrollments, 'marks' => $marks,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $year = $this->roster->currentYear();
        abort_unless($year, 404);

        $term = ExamTerm::where('academic_year_id', $year->id)->findOrFail($request->integer('term'));
        $section = Section::findOrFail($request->integer('section'));
        $subject = Subject::where('school_class_id', $section->school_class_id)->findOrFail($request->integer('subject'));
        try {
            app(MarkEntry::class)->save($user, $year, $term, $section, $subject, (array) $request->input('marks', []));
        } catch (ValidationException $e) {
            if (isset($e->errors()['marks']) && $term->isPublished()) {
                return back()->with('error', $e->errors()['marks'][0]);
            }
            throw $e;
        }

        return redirect()->route('admin.exams.marks.edit', ['term' => $term->id, 'section' => $section->id, 'subject' => $subject->id])
            ->with('success', __('Marks saved for :subject.', ['subject' => $subject->name]));
    }
}
