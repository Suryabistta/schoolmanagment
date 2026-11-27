<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Student $student): View
    {
        $student->load(['certificates.academicYear', 'currentEnrollment.section.schoolClass']);

        return view('admin.school.certificates.index', [
            'student' => $student,
            'certificates' => $student->certificates()->latest('id')->get(),
        ]);
    }

    public function create(Student $student, Request $request): View
    {
        $student->load(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear', 'guardians']);
        $type = $request->query('type');
        $type = is_string($type) && array_key_exists($type, Certificate::TYPES) ? $type : 'character';
        $year = $student->currentEnrollment?->academicYear ?? AcademicYear::current()->first();

        // Default BS date
        $bsDate = NepaliDate::bs(today(), 'Y-m-d') ?? today()->format('Y-m-d');

        return view('admin.school.certificates.create', [
            'student' => $student,
            'type' => $type,
            'year' => $year,
            'bsDate' => $bsDate,
            'types' => Certificate::TYPES,
        ]);
    }

    public function store(Student $student, Request $request): RedirectResponse
    {
        $schoolId = current_school()->id;
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Certificate::TYPES))],
            'academic_year_id' => ['nullable', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'issued_on' => ['required', 'date'],
            'issued_on_bs' => ['nullable', 'string', 'max:15'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'gpa' => ['nullable', 'string', 'max:10'],
            'conduct' => ['required', 'string', 'max:50'],
            'reason_for_leaving' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $prefix = match ($data['type']) {
            'character' => 'CC',
            'transfer' => 'TC',
            'bonafide' => 'BC',
            default => 'CERT',
        };

        $yearName = AcademicYear::find($data['academic_year_id'] ?? null)?->name ?? (string) (BsCalendar::parts(today())[0] ?? date('Y'));
        $count = Certificate::where('type', $data['type'])->count() + 1;
        $certificateNo = sprintf('%s-%s-%04d', $prefix, $yearName, $count);

        $bsDate = filled($data['issued_on_bs'] ?? null)
            ? $data['issued_on_bs']
            : (NepaliDate::bs(Carbon::parse($data['issued_on']), 'Y-m-d') ?? $data['issued_on']);

        $certificate = Certificate::create([
            'student_id' => $student->id,
            'academic_year_id' => $data['academic_year_id'] ?? null,
            'type' => $data['type'],
            'certificate_no' => $certificateNo,
            'issued_on' => $data['issued_on'],
            'bs_date' => $bsDate,
            'class_name' => $data['class_name'] ?? $student->currentEnrollment?->section?->label(),
            'gpa' => $data['gpa'] ?? null,
            'conduct' => $data['conduct'],
            'reason_for_leaving' => $data['reason_for_leaving'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('student.certificate.issued', $certificate, [
            'student_id' => $student->id,
            'certificate_no' => $certificateNo,
            'type' => $data['type'],
        ]);

        return redirect()->route('admin.certificates.show', $certificate)
            ->with('success', __('Certificate :number issued successfully.', ['number' => $certificateNo]));
    }

    public function show(Certificate $certificate): View
    {
        $certificate->load(['student.guardians', 'academicYear', 'creator']);

        return view('admin.school.certificates.show', [
            'certificate' => $certificate,
            'student' => $certificate->student,
        ]);
    }
}
