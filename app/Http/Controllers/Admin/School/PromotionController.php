<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\SchoolManagement\PromotionService;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Year-end promotion of a class (or section) into the next year's class, or graduation. */
class PromotionController extends Controller
{
    public function create(Request $request, Roster $roster): View
    {
        $years = AcademicYear::latestFirst()->get();
        $current = $roster->currentYear();
        $fromYear = $request->filled('from_year_id') ? $years->firstWhere('id', $request->integer('from_year_id')) : $current;
        $fromClass = $request->filled('from_class_id') ? SchoolClass::find($request->integer('from_class_id')) : null;
        $fromSection = $fromClass && $request->filled('from_section_id')
            ? Section::where('school_class_id', $fromClass->id)->find($request->integer('from_section_id')) : null;

        // Suggest the year after the source year, and the class after the source class.
        $toYear = $fromYear ? $years->filter(fn ($y) => $y->starts_on->gt($fromYear->starts_on))->sortBy('starts_on')->first() : null;
        $classes = SchoolClass::ordered()->with('sections')->get();
        $nextClass = $fromClass ? $classes->skipUntil(fn ($c) => $c->is($fromClass))->skip(1)
            ->first(fn ($c) => ! $fromClass->stream || $c->stream === $fromClass->stream) : null;

        $enrollments = $fromYear && $fromClass
            ? Enrollment::inYear($fromYear)->where('school_class_id', $fromClass->id)
                ->when($fromSection, fn ($q) => $q->where('section_id', $fromSection->id))
                ->whereHas('student', fn ($q) => $q->active())
                ->with(['student', 'section'])->orderBy('section_id')->byRoll()->get()
            : collect();

        return view('admin.school.students.promote', [
            'years' => $years->pluck('name', 'id')->all(),
            'classes' => $classes,
            'fromYear' => $fromYear,
            'fromClass' => $fromClass,
            'fromSection' => $fromSection,
            'toYear' => $toYear,
            'nextClass' => $nextClass,
            'enrollments' => $enrollments,
        ]);
    }

    public function store(Request $request, PromotionService $promotion): RedirectResponse
    {
        $inSchool = fn (string $table) => Rule::exists($table, 'id')->where('school_id', current_school()->id);
        $data = $request->validate([
            'from_year_id' => ['required', 'integer', $inSchool('academic_years')],
            'from_class_id' => ['required', 'integer', $inSchool('school_classes')],
            'from_section_id' => ['nullable', 'integer', $inSchool('sections')],
            'to_year_id' => ['required_with:to_class_id', 'nullable', 'integer', $inSchool('academic_years')],
            'to_class_id' => ['nullable', 'integer', $inSchool('school_classes')],
            'to_section_id' => ['nullable', 'integer', $inSchool('sections')],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
            'keep_roll_numbers' => ['boolean'],
        ], ['to_year_id.required_with' => __('Choose the academic year to promote into.')]);

        $fromYear = AcademicYear::findOrFail($data['from_year_id']);
        $toClass = filled($data['to_class_id'] ?? null) ? SchoolClass::findOrFail($data['to_class_id']) : null;
        $toYear = $toClass ? AcademicYear::findOrFail($data['to_year_id']) : $fromYear;

        $result = $promotion->promote(
            $fromYear,
            SchoolClass::findOrFail($data['from_class_id']),
            filled($data['from_section_id'] ?? null) ? Section::findOrFail($data['from_section_id']) : null,
            $toYear,
            $toClass,
            $toClass && filled($data['to_section_id'] ?? null) ? Section::findOrFail($data['to_section_id']) : null,
            $request->boolean('select_students') ? array_map('intval', $data['student_ids'] ?? []) : null,
            $request->boolean('keep_roll_numbers'),
        );

        $message = $toClass
            ? __('Promoted :count students to :class for :year.', ['count' => $result['promoted'], 'class' => $toClass->label(), 'year' => $toYear->name])
            : __('Marked :count students as graduated.', ['count' => $result['graduated']]);
        if ($result['skipped']) {
            $message .= ' '.__(':count already had a place in :year and were skipped.', ['count' => $result['skipped'], 'year' => $toYear->name]);
        }

        return redirect()->route('admin.students.index', $toClass ? ['year' => $toYear->id, 'class' => $toClass->id] : [])->with('success', $message);
    }
}
