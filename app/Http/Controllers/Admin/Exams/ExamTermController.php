<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Exams\ExamTermRequest;
use App\Models\AcademicYear;
use App\Models\ExamTerm;
use App\Services\AuditLogger;
use App\Services\Exams\MissingMarks;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Exam terms of a year (first terminal … final), their weightage, and publishing.
 * Publishing first shows what is missing (MissingMarks); with anything missing it needs an
 * explicit "Publish anyway", which is audit-logged with the missing counts.
 */
class ExamTermController extends Controller
{
    /** Suggested terms for a new year (names and weightage can be changed). */
    public const DEFAULTS = [
        ['First terminal', 'प्रथम त्रैमासिक', 20],
        ['Second terminal', 'दोस्रो त्रैमासिक', 20],
        ['Third terminal', 'तेस्रो त्रैमासिक', 20],
        ['Final', 'वार्षिक', 40],
    ];

    public function __construct(private AuditLogger $audit, private Roster $roster, private MissingMarks $missing) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::latestFirst()->get();
        $year = $years->firstWhere('id', $request->integer('year')) ?? $this->roster->currentYear() ?? $years->first();
        $terms = $year ? ExamTerm::where('academic_year_id', $year->id)->withCount('marks')->ordered()->get() : collect();

        return view('admin.exams.terms.index', [
            'years' => $years->pluck('name', 'id')->all(),
            'year' => $year,
            'terms' => $terms,
            'totalWeight' => $terms->sum('weightage'),
        ]);
    }

    public function create(Request $request): View
    {
        $year = AcademicYear::find($request->integer('year')) ?? $this->roster->currentYear();
        $count = $year ? ExamTerm::where('academic_year_id', $year->id)->count() : 0;
        [$name, $np, $weight] = self::DEFAULTS[$count] ?? [null, null, 0];

        return $this->form(new ExamTerm(['academic_year_id' => $year?->id, 'name' => $name, 'name_np' => $np, 'weightage' => $weight, 'sort_order' => $count + 1]));
    }

    public function store(ExamTermRequest $request): RedirectResponse
    {
        $term = new ExamTerm($this->data($request));
        $term->academic_year_id = $request->integer('academic_year_id');
        $term->save();
        $this->audit->log('exam_term.created', $term, ['name' => $term->name]);

        return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', __(':term added.', ['term' => $term->name]));
    }

    public function edit(ExamTerm $term): View
    {
        return $this->form($term);
    }

    public function update(ExamTermRequest $request, ExamTerm $term): RedirectResponse
    {
        $term->update($this->data($request));
        $this->audit->log('exam_term.updated', $term, array_keys($term->getChanges()));

        return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', 'Exam saved.');
    }

    public function destroy(ExamTerm $term): RedirectResponse
    {
        if ($term->marks()->exists()) {
            return back()->with('error', 'This exam has marks entered and cannot be deleted.');
        }
        $term->delete();
        $this->audit->log('exam_term.deleted', $term, ['name' => $term->name]);

        return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', 'Exam deleted.');
    }

    /** Before publishing: missing marks per section and subject, and missing elective choices. */
    public function review(ExamTerm $term): View
    {
        return view('admin.exams.terms.publish', ['term' => $term, 'missing' => $this->missing->forTerm($term)]);
    }

    public function publish(Request $request, ExamTerm $term): RedirectResponse
    {
        if ($term->isPublished()) {
            return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', __(':term is already published.', ['term' => $term->name]));
        }
        $missing = $this->missing->forTerm($term);
        if ($missing['total'] > 0 && ! $request->boolean('publish_anyway')) {
            return redirect()->route('admin.exams.terms.review', $term)
                ->with('error', __(':count marks or elective choices are still missing. Fill them in, or tick "Publish anyway" to publish as it is.', ['count' => $missing['total']]));
        }

        $term->forceFill(['published_at' => now()])->save();
        $this->audit->log($missing['total'] > 0 ? 'exam_term.published_with_missing' : 'exam_term.published', $term, array_filter([
            'name' => $term->name,
            'missing_total' => $missing['total'] ?: null,
            'missing' => MissingMarks::summary($missing) ?: null,
        ]));

        return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', __(':term results published. Marks are now locked.', ['term' => $term->name]));
    }

    public function unpublish(ExamTerm $term): RedirectResponse
    {
        $term->forceFill(['published_at' => null])->save();
        $this->audit->log('exam_term.unpublished', $term, ['name' => $term->name]);

        return back()->with('success', __(':term results unpublished. Marks can be edited again.', ['term' => $term->name]));
    }

    private function form(ExamTerm $term): View
    {
        return view('admin.exams.terms.form', [
            'term' => $term,
            'years' => AcademicYear::latestFirst()->pluck('name', 'id')->all(),
        ]);
    }

    private function data(ExamTermRequest $request): array
    {
        $data = $request->safe()->except('academic_year_id');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
