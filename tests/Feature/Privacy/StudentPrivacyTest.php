<?php

use App\Enums\StudentStatus;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentOutpass;
use App\Services\MediaService;
use App\Services\SchoolManagement\StudentService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1, [
        'name_np' => 'आशा', 'date_of_birth' => '2015-05-15', 'address' => 'Ward 1, Example Municipality', 'blood_group' => 'B+',
        'emis_no' => 'EMIS-123', 'birth_registration_no' => 'BR-456', 'photo' => "schools/{$this->school->id}/students/asha.webp",
    ]);
    // Asha's mother is only hers; her father is also Bimal's.
    $this->bimal = makeStudent('Bimal', $this->s['g6a'], $this->s['year'], 1);
    $students = app(StudentService::class);
    $students->syncGuardians($this->asha, [
        ['name' => 'Sample Mother', 'phone' => '9800000002', 'relation' => 'mother'],
        ['name' => 'Sample Father', 'phone' => '9800000001', 'relation' => 'father'],
    ]);
    $students->syncGuardians($this->bimal, [['name' => 'Sample Father', 'phone' => '9800000001', 'relation' => 'father']]);
    $this->mother = Guardian::firstWhere('phone', '9800000002');
    $this->father = Guardian::firstWhere('phone', '9800000001');
});

/** Gives Asha a record in each module the erasure keeps or removes. */
function ashaRecords(Student $asha, Guardian $mother, array $s): void
{
    $enrollment = $asha->currentEnrollment;
    StudentAttendance::create(['enrollment_id' => $enrollment->id, 'section_id' => $s['g5a']->id, 'academic_year_id' => $s['year']->id, 'date' => '2026-11-20', 'status' => 'present']);
    FeeInvoice::create([
        'student_id' => $asha->id, 'enrollment_id' => $enrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2027-01-15',
        'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => 'unpaid',
    ]);
    $book = Book::create(['accession_no' => 'LIB-1', 'title' => 'Muna Madan', 'author' => 'Devkota', 'total_copies' => 1, 'available_copies' => 1]);
    BookIssue::create(['book_id' => $book->id, 'student_id' => $asha->id, 'issued_at' => '2026-11-10', 'due_at' => '2026-11-24', 'status' => 'returned']);
    StudentOutpass::create(['student_id' => $asha->id, 'pass_type' => 'medical', 'reason' => 'Dentist appointment', 'departure_at' => now(), 'expected_return_at' => now()->addHour(), 'guardian_name' => 'Sample Mother', 'status' => 'approved']);
    LeaveRequest::create(['type' => LeaveRequest::TYPE_STUDENT, 'student_id' => $asha->id, 'from_date' => '2026-11-01', 'to_date' => '2026-11-02', 'reason' => 'Fever', 'status' => 'approved']);
    $conversation = Conversation::create(['student_id' => $asha->id, 'guardian_id' => $mother->id, 'user_id' => teacher()->id]);
    ConversationMessage::create(['conversation_id' => $conversation->id, 'sender' => 'guardian', 'body' => 'She has a fever today', 'attachment' => "schools/{$asha->school_id}/messages/note.webp"]);
    Storage::disk(MediaService::PRIVATE_DISK)->put("schools/{$asha->school_id}/students/asha.webp", 'asha-photo');
    Storage::disk(MediaService::PRIVATE_DISK)->put("schools/{$asha->school_id}/messages/note.webp", 'note-photo');
}

describe('download this student\'s data', function () {
    it('gives a ZIP of everything held about the student, without PINs or other students', function () {
        Storage::fake(MediaService::PRIVATE_DISK);
        ashaRecords($this->asha, $this->mother, $this->s);
        $this->asha->forceFill(['app_pin' => Hash::make('135790')])->save();

        $response = $this->actingAs(schoolAdmin())->post(route('admin.students.data-export', $this->asha))->assertOk()->assertDownload();

        $entries = zipEntries($response->baseResponse->getFile()->getPathname());
        $data = json_decode($entries['data.json'], true);
        expect(array_keys($entries))->toContain('data.json', 'summary.html', 'photo.webp', 'attachments/'.ConversationMessage::first()->id.'-note.webp')
            ->and($data['student']['first_name'])->toBe('Asha')
            ->and($data['student'])->not->toHaveKey('app_pin')
            ->and(collect($data['guardians'])->pluck('name')->all())->toEqualCanonicalizing(['Sample Mother', 'Sample Father'])
            ->and($data['attendance'][0])->toBe(['date' => '2026-11-20', 'status' => 'present', 'remark' => null])
            ->and($data['fees']['invoices'][0]['invoice_no'])->toBe('INV-1')
            ->and($data['library'][0]['book'])->toBe('Muna Madan')
            ->and($data['gate_passes'][0]['reason'])->toBe('Dentist appointment')
            ->and($data['leave_requests'][0]['reason'])->toBe('Fever')
            ->and($data['messages'][0]['messages'][0]['body'])->toBe('She has a fever today')
            ->and($entries['data.json'])->not->toContain('Bimal')->not->toContain($this->asha->fresh()->app_pin)
            ->and($entries['summary.html'])->toContain('Asha Testkumar')->toContain('Muna Madan')->not->toContain('Bimal')
            ->and(AuditLog::where('action', 'student.data_exported')->where('auditable_id', $this->asha->id)->exists())->toBeTrue();
    });

    it('escapes what people typed in the readable summary', function () {
        Storage::fake(MediaService::PRIVATE_DISK);
        $this->asha->update(['address' => '<script>alert("x")</script>']);

        $response = $this->actingAs(schoolAdmin())->post(route('admin.students.data-export', $this->asha));

        expect(zipEntries($response->baseResponse->getFile()->getPathname())['summary.html'])
            ->toContain('&lt;script&gt;')->not->toContain('<script>alert');
    });

    it('is for school admins only', function () {
        $this->actingAs(teacher())->post(route('admin.students.data-export', $this->asha))->assertForbidden();
        $this->actingAs(accountant())->post(route('admin.students.data-export', $this->asha))->assertForbidden();
    });

    it('returns 404 for another school\'s student', function () {
        $other = $this->makeSchool('other');
        $foreign = app(CurrentSchool::class)->run($other, function () {
            $s = schoolStructure();

            return makeStudent('Foreignstudent', $s['g5a'], $s['year'], 1);
        });

        $this->actingAs(schoolAdmin())->post(route('admin.students.data-export', $foreign->id))->assertNotFound();
        $this->post(route('admin.students.erase', $foreign->id), ['confirm_admission_no' => $foreign->admission_no])->assertNotFound();
        expect(app(CurrentSchool::class)->run($other, fn () => Student::find($foreign->id)->first_name))->toBe('Foreignstudent');
    });
});

describe('erase personal data', function () {
    it('erases a former student\'s personal data and keeps the school\'s records', function () {
        Storage::fake(MediaService::PRIVATE_DISK);
        ashaRecords($this->asha, $this->mother, $this->s);
        $this->asha->update(['status' => StudentStatus::Left]);
        $this->asha->forceFill(['app_pin' => Hash::make('135790')])->save();
        $this->asha->createToken('mobile');
        $this->mother->createToken('mobile');
        SmsLog::create(['recipient_phone' => '9800000002', 'recipient_name' => 'Sample Mother', 'message' => 'Asha was absent today']);
        $version = $this->asha->push_topic_version;
        $admissionNo = $this->asha->admission_no;

        $this->actingAs(schoolAdmin())->post(route('admin.students.erase', $this->asha), ['confirm_admission_no' => strtolower(" {$admissionNo} ")])
            ->assertRedirect(route('admin.students.show', $this->asha))->assertSessionHas('success');

        $asha = $this->asha->fresh();
        expect($asha->only(['first_name', 'last_name', 'name_np', 'date_of_birth', 'address', 'blood_group', 'emis_no', 'birth_registration_no', 'photo', 'app_pin']))
            ->toBe(['first_name' => 'Erased', 'last_name' => 'Student', 'name_np' => null, 'date_of_birth' => null, 'address' => null, 'blood_group' => null, 'emis_no' => null, 'birth_registration_no' => null, 'photo' => null, 'app_pin' => null])
            ->and($asha->admission_no)->toBe($admissionNo)
            ->and($asha->isErased())->toBeTrue()
            ->and($asha->push_topic_version)->toBe($version + 1)
            ->and(DB::table('personal_access_tokens')->count())->toBe(0)
            ->and(Guardian::find($this->mother->id))->toBeNull()
            ->and(Guardian::find($this->father->id))->not->toBeNull()
            ->and($this->father->students()->pluck('students.id')->all())->toBe([$this->bimal->id])
            ->and(SmsLog::sole()->only(['recipient_phone', 'recipient_name', 'message']))->toBe(['recipient_phone' => 'erased', 'recipient_name' => null, 'message' => '[erased]'])
            ->and(Conversation::count())->toBe(0)
            ->and(ConversationMessage::count())->toBe(0)
            ->and(LeaveRequest::count())->toBe(0)
            ->and(StudentOutpass::count())->toBe(0)
            ->and(FeeInvoice::where('student_id', $asha->id)->count())->toBe(1)
            ->and(StudentAttendance::count())->toBe(1)
            ->and(BookIssue::where('student_id', $asha->id)->count())->toBe(1)
            ->and($asha->enrollments()->count())->toBe(1);
        Storage::disk(MediaService::PRIVATE_DISK)->assertMissing("schools/{$this->school->id}/students/asha.webp");
        Storage::disk(MediaService::PRIVATE_DISK)->assertMissing("schools/{$this->school->id}/messages/note.webp");

        $log = AuditLog::where('action', 'student.erased')->sole();
        expect($log->changes)->toMatchArray(['admission_no' => $admissionNo, 'trigger' => 'request', 'guardians_deleted' => 1, 'guardians_unlinked' => 1])
            ->and(json_encode($log->changes))->not->toContain('Asha');
        $this->get(route('admin.students.show', $asha))->assertOk()->assertSee('personal data was erased');
    });

    it('refuses to erase a student who is still active', function () {
        $this->actingAs(schoolAdmin())->post(route('admin.students.erase', $this->asha), ['confirm_admission_no' => $this->asha->admission_no])
            ->assertSessionHas('error', 'Only students who have left can be erased. Change the status to left, graduated or transferred first.');

        expect($this->asha->fresh()->first_name)->toBe('Asha');
    });

    it('needs the admission number typed to confirm', function () {
        $this->asha->update(['status' => StudentStatus::Graduated]);

        $this->actingAs(schoolAdmin())->post(route('admin.students.erase', $this->asha), ['confirm_admission_no' => '2083-9999'])
            ->assertSessionHasErrorsIn('erase', ['confirm_admission_no' => "Type the admission number {$this->asha->admission_no} exactly to confirm."]);

        expect($this->asha->fresh()->first_name)->toBe('Asha');
    });

    it('is for school admins only', function () {
        $this->asha->update(['status' => StudentStatus::Left]);

        $this->actingAs(teacher())->post(route('admin.students.erase', $this->asha), ['confirm_admission_no' => $this->asha->admission_no])->assertForbidden();
        expect($this->asha->fresh()->first_name)->toBe('Asha');
    });
});

describe('students:purge-deleted', function () {
    it('does nothing until a retention period is configured', function () {
        app(StudentService::class)->delete($this->asha);
        $this->travel(400)->days();

        $this->artisan('students:purge-deleted')->expectsOutputToContain('No retention period is set')->assertSuccessful();

        expect(Student::withTrashed()->find($this->asha->id)->first_name)->toBe('Asha');
    });

    it('erases students deleted longer ago than the retention period, in every school', function () {
        config(['privacy.deleted_student_retention_days' => 365]);
        app(StudentService::class)->delete($this->asha);
        $this->travel(200)->days();
        app(StudentService::class)->delete($this->bimal);
        $other = $this->makeSchool('other');
        $foreign = app(CurrentSchool::class)->run($other, function () {
            $s = schoolStructure();
            $student = makeStudent('Foreignstudent', $s['g5a'], $s['year'], 1);
            $student->delete();

            return $student;
        });
        $this->travel(170)->days();

        $this->artisan('students:purge-deleted', ['--dry-run' => true])->expectsOutputToContain('Would erase 1 student(s)')->assertSuccessful();
        expect(Student::withTrashed()->find($this->asha->id)->first_name)->toBe('Asha');

        $this->artisan('students:purge-deleted')->expectsOutputToContain('Erased 1 student(s)')->assertSuccessful();

        expect(Student::withTrashed()->find($this->asha->id)->first_name)->toBe('Erased')
            ->and(Student::withTrashed()->find($this->bimal->id)->first_name)->toBe('Bimal')
            ->and(app(CurrentSchool::class)->run($other, fn () => Student::withTrashed()->find($foreign->id)->first_name))->toBe('Foreignstudent')
            ->and(AuditLog::where('action', 'student.erased')->sole()->changes['trigger'])->toBe('retention');

        $this->artisan('students:purge-deleted', ['--days' => 30])->expectsOutputToContain('Erased 2 student(s)')->assertSuccessful();
    });
});
