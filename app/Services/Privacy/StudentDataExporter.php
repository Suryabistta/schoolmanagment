<?php

namespace App\Services\Privacy;

use App\Models\BedAllocation;
use App\Models\BookIssue;
use App\Models\Certificate;
use App\Models\Conversation;
use App\Models\Enrollment;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\LeaveRequest;
use App\Models\Mark;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentOutpass;
use App\Models\StudentTransport;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * "Download this student's data" (Individual Privacy Act 2075 access request): one ZIP with data.json (everything
 * the school holds about the student, machine-readable), summary.html (the same, readable in any browser,
 * Nepali included), the photo and the photos sent in parent-teacher chats. Built in the request (one student
 * is small) and deleted once sent. App PINs, tokens and other people's private details are left out.
 */
class StudentDataExporter
{
    /** Attributes never put in a student's export. */
    private const OMIT = ['school_id', 'app_pin', 'push_topic_version'];

    public function __construct(private AuditLogger $audit, private CurrentSchool $current) {}

    /**
     * Everything the school holds about the student.
     *
     * @return array<string, mixed>
     */
    public function data(Student $student): array
    {
        $student->loadMissing('guardians');
        $enrollments = Enrollment::where('student_id', $student->id)->with(['academicYear', 'section.schoolClass', 'electiveChoices.subject'])->get()
            ->sortBy(fn (Enrollment $e) => $e->academicYear?->starts_on)->values();
        $enrollmentIds = $enrollments->pluck('id');
        $invoices = FeeInvoice::where('student_id', $student->id)->with('items')->orderBy('issued_on')->orderBy('id')->get();
        $receipts = FeePayment::where('student_id', $student->id)->with('allocations')->orderBy('paid_on')->orderBy('id')->get();

        return [
            'format' => 'student-data-export',
            'generated_at' => now()->toIso8601String(),
            'school' => ['name' => setting('school_name', $this->current->getOrFail()->name), 'subdomain' => $this->current->getOrFail()->subdomain],
            'student' => [...$this->row($student), 'photo_file' => $student->photo ? $this->photoName($student) : null],
            'guardians' => $student->guardians->map(fn ($g) => [
                'name' => $g->name, 'phone' => $g->phone, 'email' => $g->email, 'occupation' => $g->occupation,
                'relation' => $g->pivot->relation, 'is_primary' => (bool) $g->pivot->is_primary, 'has_app_access' => $g->hasAppAccess(),
            ])->all(),
            'enrollments' => $enrollments->map(fn (Enrollment $e) => [
                'academic_year' => $e->academicYear?->name, 'class' => $e->section?->schoolClass?->label(), 'section' => $e->section?->name,
                'roll_no' => $e->roll_no, 'electives' => $e->electiveChoices->map(fn ($c) => $c->subject?->name)->filter()->values()->all(),
            ])->all(),
            'attendance' => StudentAttendance::whereIn('enrollment_id', $enrollmentIds)->orderBy('date')->get(['date', 'status', 'remark'])
                ->map(fn (StudentAttendance $a) => ['date' => $a->date?->toDateString(), 'status' => $a->status?->value, 'remark' => $a->remark])->all(),
            'marks' => Mark::whereIn('enrollment_id', $enrollmentIds)->with(['examTerm.academicYear', 'subject'])->get()->map(fn (Mark $m) => [
                'academic_year' => $m->examTerm?->academicYear?->name, 'exam' => $m->examTerm?->name, 'subject' => $m->subject?->name,
                'theory' => $m->theory, 'practical' => $m->practical, 'absent' => (bool) $m->absent,
            ])->all(),
            'certificates' => $this->rows(Certificate::where('student_id', $student->id)->orderBy('issued_on')->get()),
            'fees' => [
                'amounts_note' => 'Amounts are in paisa (100 paisa = Rs 1).',
                'invoices' => $invoices->map(fn (FeeInvoice $i) => [...$this->row($i), 'items' => $this->rows($i->items)])->all(),
                'receipts' => $receipts->map(fn (FeePayment $p) => [...$this->row($p), 'allocations' => $this->rows($p->allocations)])->all(),
                'credit_entries' => $this->rows(FeeCreditEntry::where('student_id', $student->id)->orderBy('entry_on')->get()),
                'discounts' => $this->rows(FeeDiscount::where('student_id', $student->id)->get()),
                'online_payments' => $this->rows(FeeOnlinePayment::where('student_id', $student->id)->orderBy('id')->get(), ['response']),
            ],
            'library' => BookIssue::where('student_id', $student->id)->with('book')->orderBy('issued_at')->get()
                ->map(fn (BookIssue $b) => [...$this->row($b), 'book' => $b->book?->title])->all(),
            'transport' => StudentTransport::where('student_id', $student->id)->with(['route', 'pickupPoint', 'academicYear'])->get()
                ->map(fn (StudentTransport $t) => [...$this->row($t), 'route' => $t->route?->name, 'stop' => $t->pickupPoint?->stop_name, 'academic_year' => $t->academicYear?->name])->all(),
            'hostel' => BedAllocation::where('student_id', $student->id)->with('room.building')->get()
                ->map(fn (BedAllocation $b) => [...$this->row($b), 'building' => $b->room?->building?->name, 'room' => $b->room?->room_no])->all(),
            'gate_passes' => $this->rows(StudentOutpass::where('student_id', $student->id)->orderBy('departure_at')->get()),
            'leave_requests' => $this->rows(LeaveRequest::where('student_id', $student->id)->orderBy('from_date')->get(), ['requested_by_type', 'requested_by_id']),
            'messages' => Conversation::where('student_id', $student->id)->with(['guardian', 'teacher', 'messages' => fn ($q) => $q->orderBy('id')])->get()
                ->map(fn (Conversation $c) => [
                    'guardian' => $c->guardian?->name,
                    'teacher' => $c->teacher?->name,
                    'messages' => $c->messages->map(fn ($m) => [
                        'sender' => $m->sender, 'body' => $m->body, 'sent_at' => $m->created_at?->toIso8601String(),
                        'photo_file' => $m->attachment ? 'attachments/'.$m->id.'-'.basename($m->attachment) : null,
                    ])->all(),
                ])->all(),
        ];
    }

    /** Builds the ZIP and returns it as a download that is deleted once sent. Audit-logged. */
    public function download(Student $student): BinaryFileResponse
    {
        $data = $this->data($student);
        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        $disk->makeDirectory('exports/tmp');
        $path = $disk->path('exports/tmp/student-'.Str::lower(Str::random(24)).'.zip');

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Could not create the archive.');
        }
        $zip->addFromString('data.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $zip->addFromString('summary.html', view('admin.school.students.data-summary', ['data' => $data, 'student' => $student])->render());
        if ($student->photo && $disk->exists($student->photo)) {
            $zip->addFile($disk->path($student->photo), $this->photoName($student));
        }
        foreach (Conversation::where('student_id', $student->id)->with('messages')->get()->flatMap->messages as $message) {
            if ($message->attachment && $disk->exists($message->attachment)) {
                $zip->addFile($disk->path($message->attachment), 'attachments/'.$message->id.'-'.basename($message->attachment));
            }
        }
        if (! $zip->close()) {
            @unlink($path);

            throw new RuntimeException('Could not write the archive.');
        }

        $this->audit->log('student.data_exported', $student, ['admission_no' => $student->admission_no]);
        $filename = 'student-'.Str::slug($student->admission_no).'-data-'.now()->format('Ymd').'.zip';

        return (new BinaryFileResponse($path, 200, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store'], false))
            ->setContentDisposition('attachment', $filename)
            ->deleteFileAfterSend();
    }

    /** @return array<string, mixed> */
    private function row(Model $model, array $omit = []): array
    {
        return Arr::except($model->attributesToArray(), [...self::OMIT, ...$omit]);
    }

    /** @return list<array<string, mixed>> */
    private function rows(Collection $models, array $omit = []): array
    {
        return $models->map(fn (Model $m) => $this->row($m, $omit))->values()->all();
    }

    private function photoName(Student $student): string
    {
        return 'photo.'.(pathinfo((string) $student->photo, PATHINFO_EXTENSION) ?: 'jpg');
    }
}
