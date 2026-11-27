<?php

namespace App\Http\Controllers\Admin\Timetable;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Services\SchoolManagement\Roster;
use App\Services\Timetable\TimetableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(
        protected TimetableService $timetableService,
        protected Roster $roster,
    ) {}

    public function index(Request $request): View
    {
        $year = $request->filled('academic_year_id')
            ? AcademicYear::findOrFail($request->integer('academic_year_id'))
            : $this->roster->currentYear();

        $classes = SchoolClass::with('sections.schoolClass')->orderBy('sort_order')->get();
        $academicYears = AcademicYear::orderByDesc('starts_on')->get();

        $selectedSectionId = $request->integer('section_id');
        $selectedSection = $selectedSectionId
            ? Section::with('schoolClass')->find($selectedSectionId)
            : $classes->first()?->sections->first();

        $selectedSection?->loadMissing('schoolClass');

        $grid = collect();
        if ($selectedSection && $year) {
            $grid = $this->timetableService->getGridForSection($selectedSection, $year);
        }

        $periods = $this->timetableService->defaultPeriods();
        $days = TimetableSlot::DAYS;

        return view('admin.timetable.index', [
            'classes' => $classes,
            'academicYears' => $academicYears,
            'selectedYear' => $year,
            'selectedSection' => $selectedSection,
            'grid' => $grid,
            'periods' => $periods,
            'days' => $days,
        ]);
    }

    public function edit(Section $section, Request $request): View
    {
        $this->authorize('manage-timetable');

        $year = $request->filled('academic_year_id')
            ? AcademicYear::findOrFail($request->integer('academic_year_id'))
            : $this->roster->currentYear();

        abort_if(! $year, 404, __('No active academic year found.'));

        $section->load('schoolClass');
        $subjects = Subject::where('school_class_id', $section->school_class_id)->orderBy('sort_order')->get();
        $teachers = StaffMember::active()->orderBy('name')->get();

        $grid = $this->timetableService->getGridForSection($section, $year);
        $periods = $this->timetableService->defaultPeriods();
        $days = TimetableSlot::DAYS;

        return view('admin.timetable.edit', [
            'section' => $section,
            'year' => $year,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'grid' => $grid,
            'periods' => $periods,
            'days' => $days,
        ]);
    }

    public function update(Section $section, Request $request): RedirectResponse
    {
        $this->authorize('manage-timetable');

        $inSchool = fn (string $table) => Rule::exists($table, 'id')->where('school_id', current_school()->id);
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', $inSchool('academic_years')],
            'slots' => ['nullable', 'array'],
            'slots.*.day_of_week' => ['required', 'integer', 'between:1,6'],
            'slots.*.period_number' => ['required', 'integer', 'between:1,10'],
            'slots.*.subject_id' => ['nullable', 'integer', $inSchool('subjects')],
            'slots.*.staff_id' => ['nullable', 'integer', $inSchool('staff')],
            'slots.*.starts_at' => ['required', 'string'],
            'slots.*.ends_at' => ['required', 'string'],
            'slots.*.room_no' => ['nullable', 'string', 'max:50'],
            'slots.*.type' => ['nullable', 'string', 'max:20'],
        ]);

        $year = AcademicYear::findOrFail($validated['academic_year_id']);

        $this->timetableService->saveSectionRoutine(
            $section,
            $year,
            $validated['slots'] ?? []
        );

        return redirect()
            ->route('admin.timetable.index', [
                'section_id' => $section->id,
                'academic_year_id' => $year->id,
            ])
            ->with('status', 'Routine updated successfully.');
    }

    public function teacher(Request $request): View
    {
        $year = $request->filled('academic_year_id')
            ? AcademicYear::findOrFail($request->integer('academic_year_id'))
            : $this->roster->currentYear();

        $teachers = StaffMember::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('starts_on')->get();

        // If logged in as teacher, default to their linked staff record
        $currentStaffId = null;
        if (auth()->user()?->hasRole(Role::Teacher)) {
            $currentStaffId = StaffMember::where('user_id', auth()->id())->value('id');
        }

        $selectedTeacherId = $request->integer('staff_id') ?: $currentStaffId ?: $teachers->first()?->id;
        $selectedTeacher = $selectedTeacherId ? StaffMember::find($selectedTeacherId) : null;

        $grid = collect();
        if ($selectedTeacher && $year) {
            $grid = $this->timetableService->getGridForTeacher($selectedTeacher, $year);
        }

        $periods = $this->timetableService->defaultPeriods();
        $days = TimetableSlot::DAYS;

        return view('admin.timetable.teacher', [
            'teachers' => $teachers,
            'academicYears' => $academicYears,
            'selectedYear' => $year,
            'selectedTeacher' => $selectedTeacher,
            'grid' => $grid,
            'periods' => $periods,
            'days' => $days,
        ]);
    }

    public function print(Request $request): View
    {
        $year = $request->filled('academic_year_id')
            ? AcademicYear::findOrFail($request->integer('academic_year_id'))
            : $this->roster->currentYear();

        $type = $request->query('type', 'section');
        $periods = $this->timetableService->defaultPeriods();
        $days = TimetableSlot::DAYS;

        if ($type === 'teacher') {
            $teacher = StaffMember::findOrFail($request->integer('staff_id'));
            $grid = $year ? $this->timetableService->getGridForTeacher($teacher, $year) : collect();

            return view('admin.timetable.print', [
                'type' => 'teacher',
                'teacher' => $teacher,
                'year' => $year,
                'grid' => $grid,
                'periods' => $periods,
                'days' => $days,
            ]);
        }

        $section = Section::with('schoolClass')->findOrFail($request->integer('section_id'));
        $grid = $year ? $this->timetableService->getGridForSection($section, $year) : collect();

        return view('admin.timetable.print', [
            'type' => 'section',
            'section' => $section,
            'year' => $year,
            'grid' => $grid,
            'periods' => $periods,
            'days' => $days,
        ]);
    }
}
