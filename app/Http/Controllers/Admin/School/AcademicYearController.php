<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\AcademicYearRequest;
use App\Models\AcademicYear;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\StudentService;
use App\Services\SchoolManagement\YearRollover;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.school.academic-years.index', [
            'years' => AcademicYear::withCount('enrollments')->latestFirst()->get(),
        ]);
    }

    public function create(): View
    {
        // Suggest the next BS year; schools usually start in Baisakh (mid-April).
        $last = AcademicYear::latestFirst()->first();
        $bs = $last ? ((int) $last->name) + 1 : StudentService::bsYear(today());
        $starts = $last ? $last->ends_on->copy()->addDay() : Carbon::create(today()->year, 4, 14);

        return view('admin.school.academic-years.form', ['year' => new AcademicYear([
            'name' => (string) $bs, 'starts_on' => $starts, 'ends_on' => $starts->copy()->addYear()->subDay(), 'is_current' => ! $last,
        ])]);
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        $year = AcademicYear::create([...$request->safe()->except('is_current'), 'is_current' => false]);
        if ($request->boolean('is_current') || AcademicYear::current()->doesntExist()) {
            $year->makeCurrent();
        }
        $this->audit->log('academic_year.created', $year, ['name' => $year->name]);

        return redirect()->route('admin.academic-years.index')->with('success', __('Academic year :year added.', ['year' => $year->name]));
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.school.academic-years.form', ['year' => $academicYear]);
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update($request->safe()->except('is_current'));
        if ($request->boolean('is_current') && ! $academicYear->is_current) {
            $academicYear->makeCurrent();
        }
        $this->audit->log('academic_year.updated', $academicYear, array_keys($academicYear->getChanges()));

        return redirect()->route('admin.academic-years.index')->with('success', 'Academic year saved.');
    }

    public function current(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->makeCurrent();
        $this->audit->log('academic_year.made_current', $academicYear, ['name' => $academicYear->name]);

        return back()->with('success', __(':year is now the current academic year.', ['year' => $academicYear->name]));
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->enrollments()->exists()) {
            return back()->with('error', 'This year has student enrollments and cannot be deleted.');
        }
        $academicYear->delete();
        $this->audit->log('academic_year.deleted', $academicYear, ['name' => $academicYear->name]);

        return redirect()->route('admin.academic-years.index')->with('success', 'Academic year deleted.');
    }

    /** Copy fee structures and/or the timetable from another year into this one. */
    public function copy(Request $request, AcademicYear $academicYear, YearRollover $rollover): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'integer'],
            'fees' => ['boolean'],
            'timetable' => ['boolean'],
        ]);
        if (! $request->boolean('fees') && ! $request->boolean('timetable')) {
            return back()->with('error', 'Choose what to copy.');
        }
        $copied = $rollover->copy(AcademicYear::findOrFail($data['from']), $academicYear, $request->boolean('fees'), $request->boolean('timetable'));

        return back()->with('success', __('Copied into :year: :fees fee amounts, :timetable timetable periods. Existing entries were kept.', [
            'year' => $academicYear->name, 'fees' => $copied['fees'], 'timetable' => $copied['timetable'],
        ]));
    }
}
