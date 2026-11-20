<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Exams\ExamTermRequest;
use App\Models\AcademicYear;
use App\Models\ExamTerm;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Exam terms of a year (first terminal … final), their weightage, and publishing. */
class ExamTermController extends Controller
{
    /** Suggested terms for a new year (names and weightage can be changed). */
    public const DEFAULTS = [
        ['First terminal', 'प्रथम त्रैमासिक', 20],
        ['Second terminal', 'दोस्रो त्रैमासिक', 20],
        ['Third terminal', 'तेस्रो त्रैमासिक', 20],
        ['Final', 'वार्षिक', 40],
    ];

    public function __construct(private AuditLogger $audit, private Roster $roster) {}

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

        return redirect()->route('admin.exams.terms.index', ['year' => $term->academic_year_id])->with('success', "{$term->name} added.");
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

    public function publish(ExamTerm $term): RedirectResponse
    {
        $term->forceFill(['published_at' => now()])->save();
        $this->audit->log('exam_term.published', $term, ['name' => $term->name]);

        return back()->with('success', "{$term->name} results published. Marks are now locked.");
    }

    public function unpublish(ExamTerm $term): RedirectResponse
    {
        $term->forceFill(['published_at' => null])->save();
        $this->audit->log('exam_term.unpublished', $term, ['name' => $term->name]);

        return back()->with('success', "{$term->name} results unpublished. Marks can be edited again.");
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
