<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\Exams\ExamAccess;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Marks entry grid: one exam term, one section, one subject; a row per student.
 * Teachers only see and save the subject/section pairs assigned to them.
 * Marks of a published term are locked until an admin unpublishes it.
 */
class MarkController extends Controller
{
    public function __construct(private Roster $roster, private ExamAccess $access, private AuditLogger $audit) {}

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
            $enrollments = $this->roster->enrollmentsIn($section, $year);
            $marks = Mark::where('exam_term_id', $term->id)->where('subject_id', $subject->id)
                ->whereIn('enrollment_id', $enrollments->pluck('id'))->get()->keyBy('enrollment_id');
        }

        return view('admin.exams.marks.edit', [
            'year' => $year,
            'terms' => $terms->mapWithKeys(fn ($t) => [$t->id => $t->name.($t->isPublished() ? ' (published)' : '')])->all(),
            'sections' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
            'subjectOptions' => $subjects->pluck('name', 'id')->all(),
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
        abort_unless($this->access->canEnter($user, $year, $subject, $section->id), 403);

        if ($term->isPublished()) {
            return back()->with('error', 'These results are published. Ask an admin to unpublish them before changing marks.');
        }

        $data = $request->validate([
            'marks' => ['array'],
            'marks.*.theory' => ['nullable', 'numeric', 'min:0', 'max:'.$subject->theory_full_marks],
            'marks.*.practical' => [$subject->hasPractical() ? 'nullable' : 'prohibited', 'numeric', 'min:0', 'max:'.$subject->practical_full_marks],
            'marks.*.absent' => ['nullable', 'boolean'],
        ], [
            'marks.*.theory.max' => 'Theory marks cannot be more than :max.',
            'marks.*.practical.max' => 'Practical marks cannot be more than :max.',
        ]);

        // Only students actually in this section this year.
        $enrollmentIds = $this->roster->enrollmentsIn($section, $year)->pluck('id')->flip();
        $rows = collect($data['marks'] ?? [])->filter(fn ($row, $id) => $enrollmentIds->has((int) $id));
        if ($rows->count() !== count($data['marks'] ?? [])) {
            throw ValidationException::withMessages(['marks' => 'Some students are not in this section.']);
        }

        DB::transaction(function () use ($rows, $term, $subject, $user) {
            foreach ($rows as $enrollmentId => $row) {
                $absent = (bool) ($row['absent'] ?? false);
                $theory = $absent || ! isset($row['theory']) || $row['theory'] === '' ? null : (float) $row['theory'];
                $practical = $absent || ! isset($row['practical']) || $row['practical'] === '' ? null : (float) $row['practical'];
                $match = ['exam_term_id' => $term->id, 'enrollment_id' => (int) $enrollmentId, 'subject_id' => $subject->id];

                if (! $absent && $theory === null && $practical === null) {
                    Mark::where($match)->delete();

                    continue;
                }
                Mark::updateOrCreate($match, ['theory' => $theory, 'practical' => $practical, 'absent' => $absent, 'entered_by' => $user->id]);
            }
        });
        $this->audit->log('marks.saved', $term, ['section' => $section->id, 'subject' => $subject->name, 'rows' => $rows->count()]);

        return redirect()->route('admin.exams.marks.edit', ['term' => $term->id, 'section' => $section->id, 'subject' => $subject->id])
            ->with('success', "Marks saved for {$subject->name}.");
    }
}
