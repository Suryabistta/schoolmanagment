<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Section;
use App\Services\Exams\MissingMarks;
use App\Services\Exams\ResultService;
use App\Services\Exams\StudentResult;
use App\Services\SchoolManagement\Roster;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Section results (one term or the weighted annual result), printable marksheets and CSV export.
 * "?term=<id>" for one exam, "?term=annual" for the weighted combination of all terms.
 * Each student is shown on the subjects they take; a term view also lists missing marks.
 */
class ResultController extends Controller
{
    public function __construct(private Roster $roster, private ResultService $results, private MissingMarks $missing) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::latestFirst()->get();
        $year = $years->firstWhere('id', $request->integer('year')) ?? $this->roster->currentYear() ?? $years->first();
        $terms = $year ? ExamTerm::where('academic_year_id', $year->id)->ordered()->get() : collect();
        $sections = $this->roster->sectionsFor($request->user(), $year);
        $section = $sections->firstWhere('id', $request->integer('section'));
        [$term, $annual] = $this->term($request, $terms);

        $data = null;
        if ($section && $year && ($term || $annual)) {
            $data = $term ? $this->results->forTerm($term, $section) : $this->results->annual($year, $section);
        }
        $missing = $data && $term ? $this->missing->forTerm($term, $section) : null;

        return view('admin.exams.results.index', [
            'years' => $years->pluck('name', 'id')->all(),
            'year' => $year,
            'termOptions' => ['annual' => 'Annual (weighted)'] + $terms->mapWithKeys(fn ($t) => [$t->id => $t->name])->all(),
            'termKey' => $annual ? 'annual' : $term?->id,
            'term' => $term,
            'annual' => $annual,
            'sections' => $sections->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
            'section' => $section,
            'data' => $data,
            'missing' => $missing,
            'missingBySubject' => collect($missing['marks'] ?? [])->mapWithKeys(fn (array $row) => [$row['subject']->id => $row['missing']]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$year, $section, $term, $data] = $this->resolve($request);
        $name = Str::slug($section->label().'-'.($term?->name ?? 'annual').'-'.$year->name);

        $header = ['Roll', 'Admission no', 'Name'];
        foreach ($data['subjects'] as $subject) {
            $header[] = "{$subject->name} TH";
            if ($subject->hasPractical()) {
                $header[] = "{$subject->name} PR";
            }
            $header[] = "{$subject->name} grade";
        }
        array_push($header, 'Total', 'Full marks', 'Percentage', 'GPA', 'Grade', 'Rank');

        return Csv::download("results-{$name}.csv", $header, function ($write) use ($data) {
            foreach ($data['results'] as $r) {
                /** @var StudentResult $r */
                $row = [$r->enrollment->roll_no, $r->enrollment->student->admission_no, $r->enrollment->student->fullName()];
                foreach ($data['subjects'] as $subject) {
                    $cell = $r->subjects[$subject->id] ?? null; // null: an elective this student does not take
                    $row[] = $cell ? ($cell['absent'] ? 'Abs' : $cell['theory']) : '';
                    if ($subject->hasPractical()) {
                        $row[] = $cell ? ($cell['absent'] ? 'Abs' : $cell['practical']) : '';
                    }
                    $row[] = $cell ? $cell['grade']->finalGrade->letter : '';
                }
                array_push($row, $r->obtained, $r->full, $r->percent(), $r->gpa === null ? '' : number_format($r->gpa, 2), $r->isWithheld() ? 'Withheld' : $r->grade->letter, $r->rank ?? '');
                $write($row);
            }
        });
    }

    /** Every marksheet of a section, one per page. */
    public function marksheets(Request $request): View
    {
        [$year, $section, $term, $data] = $this->resolve($request);

        return $this->print($request, $year, $section, $term, $data, $data['results']);
    }

    public function marksheet(Request $request, Enrollment $enrollment): View
    {
        $year = AcademicYear::findOrFail($enrollment->academic_year_id);
        $section = Section::with('schoolClass')->findOrFail($enrollment->section_id);
        abort_unless($this->roster->canAccessSection($request->user(), $section, $year), 403);
        [$term, $annual] = $this->term($request, ExamTerm::where('academic_year_id', $year->id)->ordered()->get());
        abort_unless($term || $annual, 404);

        $data = $term ? $this->results->forTerm($term, $section) : $this->results->annual($year, $section);
        $mine = $data['results']->filter(fn (StudentResult $r) => $r->enrollment->id === $enrollment->id);
        abort_if($mine->isEmpty(), 404);

        return $this->print($request, $year, $section, $term, $data, $mine);
    }

    private function print(Request $request, AcademicYear $year, Section $section, ?ExamTerm $term, array $data, $results): View
    {
        return view('admin.exams.results.marksheet', [
            'year' => $year, 'section' => $section, 'term' => $term, 'subjects' => $data['subjects'],
            'results' => $results, 'count' => $data['results']->count(),
            'lang' => $request->query('lang') === 'ne' ? 'ne' : 'en',
            'school' => current_school(),
        ]);
    }

    /** @return array{0: AcademicYear, 1: Section, 2: ?ExamTerm, 3: array} */
    private function resolve(Request $request): array
    {
        $year = AcademicYear::find($request->integer('year')) ?? $this->roster->currentYear();
        abort_unless($year, 404);
        $section = Section::with('schoolClass')->findOrFail($request->integer('section'));
        abort_unless($this->roster->canAccessSection($request->user(), $section, $year), 403);
        [$term, $annual] = $this->term($request, ExamTerm::where('academic_year_id', $year->id)->ordered()->get());
        abort_unless($term || $annual, 404);

        return [$year, $section, $term, $term ? $this->results->forTerm($term, $section) : $this->results->annual($year, $section)];
    }

    /** @return array{0: ?ExamTerm, 1: bool} */
    private function term(Request $request, $terms): array
    {
        if ($request->query('term') === 'annual') {
            return [null, true];
        }

        return [$terms->firstWhere('id', $request->integer('term')), false];
    }
}
