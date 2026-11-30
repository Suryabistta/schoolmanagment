<?php

namespace App\Http\Controllers\Admin\School;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\EnrollmentRequest;
use App\Http\Requests\Admin\School\StudentRequest;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Fees\PaymentService;
use App\Services\Privacy\StudentDataExporter;
use App\Services\Privacy\StudentEraser;
use App\Services\SchoolManagement\Roster;
use App\Services\SchoolManagement\StudentService;
use App\Support\Csv;
use App\Support\NepaliDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Students. Admins manage everything; teachers and accountants get the list and profiles
 * they are allowed to see (Roster + StudentPolicy), without sensitive fields.
 */
class StudentController extends Controller
{
    public function __construct(private Roster $roster, private StudentService $students, private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Student::class);
        $filters = $this->filters($request);
        $user = $request->user();

        $students = $this->sortedForList($this->query($request, $filters), $filters)
            ->paginate(30)->withQueryString();

        return view('admin.school.students.index', [
            ...$filters,
            'students' => $students,
            'years' => AcademicYear::latestFirst()->pluck('name', 'id')->all(),
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'sections' => $this->roster->sectionsFor($user)->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Student::class);

        return view('admin.school.students.form', [
            'student' => new Student(['status' => StudentStatus::Active, 'admitted_on' => today()]),
            'guardians' => [],
            ...$this->formOptions(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $this->authorize('create', Student::class);
        $student = $this->students->create($request->studentData(), $request->guardianRows(), $request->enrollmentData(), $request->file('photo'));

        return redirect()->route('admin.students.show', $student)->with('success', __(':name admitted with admission number :number.', ['name' => $student->fullName(), 'number' => $student->admission_no]));
    }

    public function show(Request $request, Student $student, PaymentService $fees): View
    {
        $this->authorize('view', $student);
        $details = $request->user()->can('view-student-details');

        $student->load(['enrollments' => fn ($q) => $q->with(['academicYear', 'section.schoolClass'])]);
        $student->setRelation('enrollments', $student->enrollments->sortByDesc(fn ($e) => $e->academicYear->starts_on)->values());
        if ($details) {
            $student->load('guardians');
        }
        $this->audit->log('student.viewed', $student);

        return view('admin.school.students.show', [
            'student' => $student,
            'details' => $details,
            'current' => $this->roster->currentYear(),
            // Dues card (fees module): only for staff who collect fees.
            'feeSummary' => module_enabled('fees') && $request->user()->can('manage-fees') ? $fees->summary($student) : null,
            ...($request->user()->can('manage-students') ? $this->formOptions() : []),
        ]);
    }

    public function edit(Student $student): View
    {
        $this->authorize('update', $student);
        $student->load('guardians');

        return view('admin.school.students.form', [
            'student' => $student,
            'guardians' => $student->guardians->map(fn ($g) => [
                'name' => $g->name, 'phone' => $g->phone, 'relation' => $g->pivot->relation,
                'email' => $g->email, 'occupation' => $g->occupation, 'is_primary' => (bool) $g->pivot->is_primary,
            ])->all(),
            ...$this->formOptions(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);
        $this->students->update($student, $request->studentData(), $request->guardianRows(), $request->file('photo'), $request->boolean('remove_photo'));

        return redirect()->route('admin.students.show', $student)->with('success', 'Student saved.');
    }

    public function enroll(EnrollmentRequest $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);
        $data = $request->enrollmentData();
        $this->students->enroll($student, AcademicYear::findOrFail($data['academic_year_id']), Section::findOrFail($data['section_id']), $data['roll_no']);

        return back()->with('success', 'Enrollment saved.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $this->authorize('delete', $student);
        $this->students->delete($student);

        return redirect()->route('admin.students.index')->with('success', __(':name removed.', ['name' => $student->fullName()]));
    }

    /** Everything the school holds about this student (Individual Privacy Act request), as a ZIP. Audit-logged. */
    public function exportData(Student $student, StudentDataExporter $exporter): BinaryFileResponse
    {
        $this->authorize('exportData', $student);

        return $exporter->download($student);
    }

    /**
     * Erases a former student's personal data, keeping fees and registers (StudentEraser). The admin types
     * the admission number to confirm. Active students must be marked as left first.
     */
    public function erase(Request $request, Student $student, StudentEraser $eraser): RedirectResponse
    {
        $this->authorize('erase', $student);
        if ($student->isErased()) {
            return back()->with('error', __('This student\'s personal data has already been erased.'));
        }
        if ($student->status === StudentStatus::Active) {
            return back()->with('error', __('Only students who have left can be erased. Change the status to left, graduated or transferred first.'));
        }

        $request->validateWithBag('erase', [
            'confirm_admission_no' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($student) {
                if (mb_strtoupper(trim((string) $value)) !== mb_strtoupper($student->admission_no)) {
                    $fail(__('Type the admission number :number exactly to confirm.', ['number' => $student->admission_no]));
                }
            }],
        ], ['confirm_admission_no.required' => __('Type the admission number :number exactly to confirm.', ['number' => $student->admission_no])]);

        $eraser->erase($student);

        return redirect()->route('admin.students.show', $student)
            ->with('success', __('Personal data of :number was erased. Fees, attendance and results are kept under the admission number.', ['number' => $student->admission_no]));
    }

    /** CSV of the filtered list. School admins only; the export itself is audit-logged. */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', Student::class);
        $filters = $this->filters($request);
        $this->audit->log('students.exported', null, array_filter([
            'year' => $filters['year']?->name, 'class_id' => $filters['classId'], 'section_id' => $filters['sectionId'], 'status' => $filters['status']?->value,
        ]));

        $header = ['admission_no', 'first_name', 'last_name', 'name_np', 'gender', 'date_of_birth', 'date_of_birth_bs', 'status', 'admitted_on',
            'academic_year', 'class', 'section', 'roll_no', 'address', 'primary_guardian', 'guardian_relation', 'guardian_phone'];

        return Csv::download('students-'.now()->format('Y-m-d').'.csv', $header, function (callable $write) use ($request, $filters) {
            $this->query($request, $filters)->with('guardians')->orderBy('admission_no')->chunk(300, function ($rows) use ($write) {
                foreach ($rows as $s) {
                    $e = $s->enrollments->first();
                    $g = $s->guardians->firstWhere('pivot.is_primary', true) ?? $s->guardians->first();
                    $write([
                        $s->admission_no, $s->first_name, $s->last_name, $s->name_np, $s->gender, $s->date_of_birth?->toDateString(),
                        $s->date_of_birth ? NepaliDate::bs($s->date_of_birth, 'Y-m-d') : '', $s->status, $s->admitted_on?->toDateString(),
                        $e?->academicYear?->name, $e?->section?->schoolClass?->label(), $e?->section?->name, $e?->roll_no, $s->address,
                        $g?->name, $g?->pivot->relation, $g?->phone,
                    ]);
                }
            });
        });
    }

    /** @return array{year: ?AcademicYear, classId: ?int, sectionId: ?int, status: ?StudentStatus, search: string} */
    private function filters(Request $request): array
    {
        $year = $request->filled('year') ? AcademicYear::find($request->integer('year')) : null;

        return [
            'year' => $year ?? $this->roster->currentYear(),
            'classId' => $request->filled('class') ? $request->integer('class') : null,
            'sectionId' => $request->filled('section') ? $request->integer('section') : null,
            'status' => StudentStatus::tryFrom((string) $request->query('status')),
            'search' => mb_substr((string) $request->query('q'), 0, 100),
        ];
    }

    private function query(Request $request, array $f)
    {
        $yearId = $f['year']?->id ?? 0;
        $placed = $f['classId'] || $f['sectionId'];

        return $this->roster->visibleStudents($request->user(), $f['year'])
            ->when($placed, fn ($q) => $q->whereHas('enrollments', fn ($q) => $q->where('academic_year_id', $yearId)
                ->when($f['classId'], fn ($q) => $q->where('school_class_id', $f['classId']))
                ->when($f['sectionId'], fn ($q) => $q->where('section_id', $f['sectionId']))))
            ->when($f['status'], fn ($q) => $q->where('status', $f['status']))
            ->when($f['search'] !== '', fn ($q) => $q->search($f['search']))
            ->with(['enrollments' => fn ($q) => $q->where('academic_year_id', $yearId)->with(['academicYear', 'section.schoolClass'])]);
    }

    /** A section's list follows the register (roll number, students without one last); otherwise by name. */
    private function sortedForList(Builder $query, array $f): Builder
    {
        if ($f['sectionId']) {
            $roll = Enrollment::query()->select('roll_no')->whereColumn('enrollments.student_id', 'students.id')
                ->where('academic_year_id', $f['year']?->id ?? 0)->where('section_id', $f['sectionId'])->limit(1);
            $query->orderByRaw('('.$roll->toSql().') is null', $roll->getBindings())->orderBy($roll);
        }

        return $query->orderBy('first_name')->orderBy('last_name');
    }

    private function formOptions(): array
    {
        $current = $this->roster->currentYear();

        return [
            'years' => AcademicYear::latestFirst()->pluck('name', 'id')->all(),
            'currentYearId' => $current?->id,
            'sectionOptions' => $this->roster->sectionsFor(auth()->user())->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all(),
        ];
    }
}
