<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceStatus;
use App\Enums\GuardianRelation;
use App\Models\Enrollment;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Rules\NepalPhone;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\Mobile\PortalAccess;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * School admins in the app: the student list and profile, and the staff list. Same permissions as the web
 * (StudentPolicy, "view-student-details", "manage-staff"); opening a profile is audited like on the web.
 */
class PortalAdminPeopleController extends ApiController
{
    /** Students per page of the list. */
    private const STUDENTS_PER_PAGE = 30;

    /** Most staff rows in one answer. */
    private const STAFF_LIMIT = 300;

    public function __construct(private PortalAccess $access) {}

    /** Active students by name, 30 per page. ?q= name or admission number, ?section= section id (this year). */
    public function students(Request $request, Roster $roster): JsonResponse
    {
        // Teachers see their own sections and accountants everyone, as on the web (view-students + Roster).
        $user = $this->access->staff($request);
        $this->access->requireModule('students');
        $this->authorize('viewAny', Student::class);
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'section' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $term = trim($request->string('q')->toString());
        $sectionId = $request->integer('section') ?: null;

        $students = $roster->visibleStudents($user)->active()
            ->with('currentEnrollment.section.schoolClass')
            ->when($term !== '', fn ($q) => $q->search($term))
            ->when($sectionId, fn ($q) => $q->whereHas('currentEnrollment', fn ($e) => $e->where('section_id', $sectionId)))
            ->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(self::STUDENTS_PER_PAGE);

        return response()->json(['data' => [
            'students' => collect($students->items())->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->fullName(),
                'admission_no' => $student->admission_no,
                'class' => $student->currentEnrollment?->section?->label(),
                'roll_no' => $student->currentEnrollment?->roll_no,
                'gender' => $student->gender?->value,
                'photo_url' => $student->signedPhotoUrl(),
            ])->values(),
            'page' => $students->currentPage(),
            'last_page' => $students->lastPage(),
            'total' => $students->total(),
            'sections' => $roster->sectionsFor($user)
                ->map(fn (Section $section) => ['id' => $section->id, 'name' => $section->label()])->values(),
        ]]);
    }

    /**
     * One student's profile (any status, so leavers can be looked up), with this year's attendance and the dues.
     * Audited as "student.viewed" (Individual Privacy Act 2075), as the web profile is.
     */
    public function student(Request $request, Student $student, ModuleManager $modules, PaymentService $payments, AuditLogger $audit): JsonResponse
    {
        $user = $this->access->staff($request);
        $this->access->requireModule('students');
        $this->authorize('view', $student);
        $details = $user->can('view-student-details');

        $student->load(['currentEnrollment.section.schoolClass', ...($details ? ['guardians'] : [])]);
        $enrollment = $student->currentEnrollment;
        $audit->log('student.viewed', $student);

        return response()->json(['data' => [
            'id' => $student->id,
            'name' => $student->fullName(),
            'name_np' => $student->name_np,
            'admission_no' => $student->admission_no,
            'status' => $student->status->value,
            'status_label' => $student->status->label(),
            'class' => $enrollment?->section?->label(),
            'section_id' => $enrollment?->section_id,
            'roll_no' => $enrollment?->roll_no,
            'gender' => $student->gender?->value,
            'date_of_birth_bs' => $details && $student->date_of_birth ? NepaliDate::bs($student->date_of_birth, 'Y-m-d') : null,
            'blood_group' => $student->blood_group,
            'address' => $details ? $student->address : null,
            'admitted_on_bs' => $student->admitted_on ? NepaliDate::bs($student->admitted_on, 'Y-m-d') : null,
            'photo_url' => $student->signedPhotoUrl(),
            'guardians' => $details ? $student->guardians->map(fn (Guardian $guardian) => [
                'name' => $guardian->name,
                'relation' => GuardianRelation::tryFrom((string) $guardian->pivot->relation)?->label() ?? ($guardian->pivot->relation ?: null),
                'phone' => $guardian->phone,
                'email' => $guardian->email,
                'is_primary' => (bool) $guardian->pivot->is_primary,
            ])->values() : [],
            'attendance' => $modules->enabled('attendance') && $enrollment ? $this->attendanceSummary($enrollment) : null,
            'fees' => $modules->enabled('fees') && $user->can('manage-fees') ? $this->feeSummary($student, $payments) : null,
        ]], options: JSON_PRESERVE_ZERO_FRACTION);
    }

    /** Staff who have not left, by name. ?q= name, designation, department or phone. */
    public function staff(Request $request): JsonResponse
    {
        $user = $this->access->admin($request);
        $this->access->requireModule('staff');
        abort_unless($user->can('manage-staff'), 403, 'Only school admins can see this.');
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($request->string('q')->toString());
        $like = '%'.addcslashes($term, '%_\\').'%';

        $staff = StaffMember::active()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('designation', 'like', $like)->orWhere('department', 'like', $like)->orWhere('phone', 'like', $like)
                ->when(NepalPhone::normalize($term), fn ($q, string $phone) => $q->orWhere('phone', $phone))))
            ->orderBy('name')->orderBy('id')
            ->limit(self::STAFF_LIMIT)
            ->get();

        return response()->json(['data' => $staff->map(fn (StaffMember $member) => [
            'id' => $member->id,
            'name' => $member->name,
            'designation' => $member->designation,
            'department' => $member->department,
            'phone' => $member->phone,
            'email' => $member->email,
            'status' => $member->status->value,
            'status_label' => $member->status->label(),
        ])->values()]);
    }

    /**
     * Days marked for the enrollment, by status; percent = (present + late) / days, null before the first day.
     *
     * @return array{days: int, present: int, absent: int, late: int, leave: int, percent: ?float}
     */
    private function attendanceSummary(Enrollment $enrollment): array
    {
        $byStatus = StudentAttendance::where('enrollment_id', $enrollment->id)
            ->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [];
        foreach (AttendanceStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $days = array_sum($counts);

        return [
            'days' => $days,
            ...$counts,
            'percent' => $days > 0 ? round(($counts['present'] + $counts['late']) / $days * 100, 1) : null,
        ];
    }

    /**
     * What the student owes now (late fines included, as on the web profile), whether any of it is past due,
     * and how many invoices it is spread over.
     *
     * @return array{due: string, overdue: bool, invoices: int}
     */
    private function feeSummary(Student $student, PaymentService $payments): array
    {
        $dues = $payments->dues($student);

        return [
            'due' => Money::whole((int) $dues->sum('due')),
            'overdue' => $dues->contains(fn (FeeInvoice $invoice) => $invoice->due_on?->lt(today())),
            'invoices' => $dues->count(),
        ];
    }
}
