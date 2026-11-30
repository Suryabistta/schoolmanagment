<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Enums\SubjectKind;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Exams\Electives;
use App\Services\SchoolManagement\Roster;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Elective choices per section for the current year: a student × elective grid with
 * "tick for everyone" per subject, the same layout as a CSV export/import, and
 * "copy from last year" for promoted students who have no choices yet.
 */
class ElectiveController extends Controller
{
    /** CSV cell values that mean "takes this subject". */
    private const YES = ['1', 'y', 'yes', 'x', 'true', '✓'];

    public function __construct(private Roster $roster, private Electives $electives) {}

    public function edit(Request $request): View
    {
        $year = $this->roster->currentYear();
        $sections = $this->roster->sectionsFor($request->user());
        $section = $sections->firstWhere('id', $request->integer('section'));
        $subjects = $section ? $this->electiveSubjects($section) : collect();
        $enrollments = $section && $year && $subjects->isNotEmpty() ? $this->roster->enrollmentsIn($section, $year) : collect();
        $choices = $this->electives->choicesFor($enrollments->pluck('id'));
        $classSubjects = $section ? Subject::where('school_class_id', $section->school_class_id)->ordered()->get() : collect();

        return view('admin.exams.electives.edit', [
            'year' => $year,
            'sections' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
            'section' => $section,
            'subjects' => $subjects,
            'groups' => $this->electives->groups($subjects),
            'enrollments' => $enrollments,
            'choices' => $choices,
            'missing' => $enrollments->mapWithKeys(fn ($e) => [$e->id => $this->electives->missingChoices($classSubjects, $choices[$e->id] ?? [])])->filter()->all(),
            'hasPreviousYear' => $year && AcademicYear::where('starts_on', '<', $year->starts_on)->exists(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $year = $this->year($request, $section);
        $request->validate(['choices' => ['array'], 'choices.*' => ['array'], 'choices.*.*' => ['integer']]);
        $choices = (array) $request->input('choices', []);

        // Every student on the sheet: an unticked row means "no electives".
        $all = $this->roster->enrollmentsIn($section, $year)->mapWithKeys(fn ($e) => [$e->id => $choices[$e->id] ?? []])->all();
        $result = $this->electives->save($section, $year, $all + $choices);

        return redirect()->route('admin.exams.electives.edit', ['section' => $section->id])
            ->with('success', __('Elective choices saved: :added added, :removed removed.', $result));
    }

    public function export(Request $request, Section $section): StreamedResponse
    {
        $year = $this->year($request, $section);
        $subjects = $this->electiveSubjects($section);
        $enrollments = $this->roster->enrollmentsIn($section, $year);
        $choices = $this->electives->choicesFor($enrollments->pluck('id'));

        $header = ['roll_no', 'admission_no', 'name', ...$subjects->map(fn (Subject $s) => $this->column($s))->all()];

        return Csv::download('electives-'.Str::slug($section->label().'-'.$year->name).'.csv', $header, function (callable $write) use ($enrollments, $subjects, $choices) {
            foreach ($enrollments as $e) {
                $write([$e->roll_no, $e->student->admission_no, $e->student->fullName(),
                    ...$subjects->map(fn (Subject $s) => in_array($s->id, $choices[$e->id] ?? [], true) ? 'yes' : '')->all()]);
            }
        });
    }

    /** Upload the exported sheet back. All-or-nothing; students not in the file keep their choices. */
    public function import(Request $request, Section $section): RedirectResponse
    {
        $year = $this->year($request, $section);
        $request->validate(
            ['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel']],
            ['file.mimes' => __('Upload a .csv file (in Excel: File → Save As → CSV UTF-8).')],
        );
        $back = redirect()->route('admin.exams.electives.edit', ['section' => $section->id]);
        $rows = Csv::read($request->file('file')->getRealPath(), 2000);
        if (! $rows || ! array_key_exists('admission_no', $rows[0])) {
            return $back->with('error', __('The file needs an admission_no column. Export the sheet first and edit that file.'));
        }

        $subjects = $this->electiveSubjects($section)->keyBy(fn (Subject $s) => mb_strtolower($this->column($s)));
        $unknown = array_diff(array_keys($rows[0]), ['roll_no', 'admission_no', 'name', ...$subjects->keys()->all()]);
        $enrollments = $this->roster->enrollmentsIn($section, $year)->keyBy(fn ($e) => mb_strtolower((string) $e->student->admission_no));
        $errors = $unknown ? [__('Unknown column(s): :columns. Use the subject names or codes from the export.', ['columns' => implode(', ', $unknown)])] : [];
        $choices = [];

        foreach ($rows as $i => $row) {
            $enrollment = $enrollments->get(mb_strtolower($row['admission_no'] ?? ''));
            if (! $enrollment) {
                $errors[] = __('Row :line: no student with admission number ":admission" in :section.', ['line' => $i + 2, 'admission' => $row['admission_no'] ?? '', 'section' => $section->label()]);

                continue;
            }
            $choices[$enrollment->id] = $subjects->filter(fn (Subject $s, $column) => in_array(mb_strtolower($row[$column] ?? ''), self::YES, true))->pluck('id')->values()->all();
        }
        if ($errors) {
            return $back->with('error', __('Nothing was imported. Fix the rows below and upload the file again.'))->with('import_errors', array_slice($errors, 0, 50));
        }

        $result = $this->electives->save($section, $year, $choices, 'csv');

        return $back->with('success', __('Elective choices saved: :added added, :removed removed.', $result));
    }

    public function copyPrevious(Request $request, Section $section): RedirectResponse
    {
        $copied = $this->electives->copyFromPreviousYear($section->load('schoolClass'), $this->year($request, $section));

        return redirect()->route('admin.exams.electives.edit', ['section' => $section->id])
            ->with($copied ? 'success' : 'error', $copied
                ? __('Copied :count elective choices from last year.', ['count' => $copied])
                : __('Nothing to copy: no student here without choices took a matching elective last year.'));
    }

    /** @return Collection<int, Subject> */
    private function electiveSubjects(Section $section): Collection
    {
        return Subject::where('school_class_id', $section->school_class_id)->where('kind', SubjectKind::Elective->value)
            ->orderByRaw('elective_group is null')->orderBy('elective_group')->ordered()->get();
    }

    /** The CSV column for a subject: its code, else its name. */
    private function column(Subject $subject): string
    {
        return $subject->code ?: $subject->name;
    }

    private function year(Request $request, Section $section): AcademicYear
    {
        abort_unless($this->roster->canAccessSection($request->user(), $section), 403);

        return $this->roster->currentYear() ?? abort(422, __('Set a current academic year first.'));
    }
}
