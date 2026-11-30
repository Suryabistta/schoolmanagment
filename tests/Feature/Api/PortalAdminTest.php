<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Enums\InquiryStatus;
use App\Enums\PublishStatus;
use App\Models\AdmissionInquiry;
use App\Models\AuditLog;
use App\Models\ContactInquiry;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->hari = makeStudent('Hari', $this->s['g6a'], $this->s['year'], 1, ['gender' => 'male']);
    $mother = Guardian::create(['name' => 'Durga Testkumar', 'phone' => '9801111111']);
    $this->sita->guardians()->attach($mother->id, ['relation' => 'mother', 'is_primary' => true, 'school_id' => $this->sita->school_id]);
    $this->admin = schoolAdmin();

    $this->invoice = fn (Student $student, string $number, int $amount, Carbon $due) => FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => $number, 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today()->subMonth(), 'due_on' => $due,
        'subtotal' => $amount, 'discount' => 0, 'amount' => $amount, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $this->mark = fn (Student $student, string $date, string $status) => StudentAttendance::create([
        'enrollment_id' => $student->currentEnrollment->id, 'section_id' => $student->currentEnrollment->section_id,
        'academic_year_id' => $this->s['year']->id, 'date' => $date, 'status' => $status,
    ]);
    $this->admissionInquiry = function (array $attributes = []): AdmissionInquiry {
        $sequence = AdmissionInquiry::count() + 1;

        return AdmissionInquiry::create([
            'reference' => sprintf('ADM-2083-%04d', $sequence), 'sequence' => $sequence, 'bs_year' => 2083,
            'guardian_name' => 'Parent '.$sequence, 'student_name' => 'Child '.$sequence, 'phone' => '9841234567',
            'applying_grade' => 'Grade 5', 'message' => 'Are seats available?', ...$attributes,
        ]);
    };
});

afterEach(fn () => Carbon::setTestNow());

dataset('other app accounts', [
    'teacher' => fn () => teacher(),
    'accountant' => fn () => accountant(),
    'guardian' => fn () => Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9802222222']),
]);

it('keeps every admin screen away from the other app roles', function ($account) {
    Sanctum::actingAs($account, ['portal']);

    foreach (['home', 'staff', 'attendance', 'inquiries?type=contact', 'notice-options'] as $path) {
        $this->getJson('/api/v1/portal/admin/'.$path)->assertForbidden();
    }
    $this->putJson('/api/v1/portal/admin/inquiries/contact/1', ['status' => 'closed'])->assertForbidden();
    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'Holiday'])->assertForbidden();
    expect(Notice::count())->toBe(0);
})->with('other app accounts');

it('never shows the student directory to parents or students', function () {
    Sanctum::actingAs(Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9802222222']), ['portal']);
    $this->getJson('/api/v1/portal/admin/students')->assertForbidden();
    $this->getJson('/api/v1/portal/admin/students/'.$this->sita->id)->assertForbidden();

    Sanctum::actingAs($this->sita, ['portal']);
    $this->getJson('/api/v1/portal/admin/students')->assertForbidden();
});

it('shows teachers only their own classes\' students, without parents\' contact details or dues', function () {
    $user = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $user->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    ($this->invoice)($this->sita, 'INV-1', 930000, today()->subDays(3));
    Sanctum::actingAs($user, ['portal']);

    $list = $this->getJson('/api/v1/portal/admin/students')->assertOk()->json('data');
    expect(collect($list['students'])->pluck('name')->all())->toBe(['Sita Testkumar'])
        ->and(collect($list['sections'])->pluck('id')->all())->toBe([$this->s['g5a']->id]);

    $this->getJson('/api/v1/portal/admin/students/'.$this->sita->id)->assertOk()
        ->assertJsonPath('data.guardians', [])
        ->assertJsonPath('data.date_of_birth_bs', null)
        ->assertJsonPath('data.fees', null);
    $this->getJson('/api/v1/portal/admin/students/'.$this->hari->id)->assertForbidden(); // another teacher's class
    expect(AuditLog::where('action', 'student.viewed')->count())->toBe(1);
});

it('lets accountants look up any student and what they owe, but not their parents\' details', function () {
    ($this->invoice)($this->sita, 'INV-1', 930000, today()->subDays(3));
    Sanctum::actingAs(accountant(), ['portal']);

    expect(collect($this->getJson('/api/v1/portal/admin/students')->assertOk()->json('data.students'))->pluck('name')->all())
        ->toBe(['Hari Testkumar', 'Sita Testkumar']);
    $this->getJson('/api/v1/portal/admin/students/'.$this->sita->id)->assertOk()
        ->assertJsonPath('data.fees', ['due' => 'रु 9,300', 'overdue' => true, 'invoices' => 1])
        ->assertJsonPath('data.guardians', []);
});

it('asks for a sign-in', function () {
    $this->getJson('/api/v1/portal/admin/home')->assertUnauthorized();
});

it('answers 404 for a feature the school does not use', function (string $module, string $method, string $path) {
    app(ModuleManager::class)->override($this->school, $module, false);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->json($method, '/api/v1/portal/admin/'.$path, $method === 'POST' ? ['title' => 'Holiday'] : [])->assertNotFound();
})->with([
    'students list' => ['students', 'GET', 'students'],
    'staff list' => ['staff', 'GET', 'staff'],
    'attendance' => ['attendance', 'GET', 'attendance'],
    'admission inquiries' => ['admissions', 'GET', 'inquiries?type=admission'],
    'notice options' => ['notices', 'GET', 'notice-options'],
    'new notice' => ['notices', 'POST', 'notices'],
]);

it('gives admins the dashboard figures, charts and what needs attention', function () {
    ($this->invoice)($this->sita, 'INV-1', 500000, today()->addDays(10));
    ($this->invoice)($this->hari, 'INV-2', 300000, today()->subDays(3));
    app(PaymentService::class)->record($this->sita, 120000, PaymentMethod::Cash, today(), by: $this->admin);
    ($this->mark)($this->sita, '2026-11-23', 'present');
    ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);
    Sanctum::actingAs($this->admin, ['portal']);

    $response = $this->getJson('/api/v1/portal/admin/home')->assertOk();
    $data = $response->json('data');

    expect($data['students'])->toBe(['active' => 2, 'admitted_this_year' => 2, 'year' => '2083', 'girls' => 1, 'boys' => 1])
        ->and($data['attendance'])->toMatchArray(['holiday' => null, 'percent' => 100.0, 'present' => 1, 'marked' => 1, 'sections' => 2, 'sections_marked' => 1])
        ->and($response->getContent())->toContain('"percent":100.0') // whole percentages and rupees stay decimals for the app
        ->and($data['fees'])->toMatchArray(['today' => 'रु 1,200', 'receipts' => 1])
        ->and($data['fees']['month_label'])->toBeString()
        ->and($data['dues'])->toMatchArray(['outstanding' => 'रु 6,800', 'overdue' => 'रु 3,000', 'students_owing' => 2])
        ->and($data['attendance_trend'])->toHaveKeys(['labels', 'values'])
        ->and($data['fee_trend']['values'])->toHaveCount(30)
        ->and($data['fee_trend']['total'])->toBe('रु 1,200')
        ->and(collect($data['attention'])->firstWhere('key', 'contact'))->toBe(['key' => 'contact', 'label' => 'New contact messages', 'count' => 1])
        ->and(collect($data['attention'])->pluck('key'))->toContain('deposits', 'admissions');
});

it('leaves the money figures out when the school does not use fees', function () {
    app(ModuleManager::class)->override($this->school, 'fees', false);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/admin/home')->assertOk()
        ->assertJsonPath('data.fees', null)
        ->assertJsonPath('data.dues', null)
        ->assertJsonPath('data.fee_trend', null)
        ->assertJsonPath('data.students.active', 2);
});

it('tells the app which admin areas the school uses', function () {
    Sanctum::actingAs($this->admin, ['portal']);
    $this->getJson('/api/v1/portal/admin/home')->assertOk()->assertJsonPath('data.modules', ['staff', 'admissions']);

    app(ModuleManager::class)->override($this->school, 'admissions', false);
    $this->getJson('/api/v1/portal/admin/home')->assertOk()->assertJsonPath('data.modules', ['staff']);
});

it('lists active students by name, 30 a page, with search and a section filter', function () {
    foreach (range(1, 30) as $i) {
        makeStudent(sprintf('Zed%02d', $i), $this->s['g6b'], $this->s['year'], $i);
    }
    makeStudent('Gone', $this->s['g5a'], $this->s['year'], 9, ['status' => 'left']);
    Sanctum::actingAs($this->admin, ['portal']);
    $names = fn (string $query) => collect($this->getJson('/api/v1/portal/admin/students'.$query)->assertOk()->json('data.students'))->pluck('name')->all();

    $first = $this->getJson('/api/v1/portal/admin/students')->assertOk()->json('data');
    expect($first)->toMatchArray(['page' => 1, 'last_page' => 2, 'total' => 32])
        ->and($first['students'])->toHaveCount(30)
        ->and($first['students'][0])->toBe([
            'id' => $this->hari->id, 'name' => 'Hari Testkumar', 'admission_no' => $this->hari->admission_no,
            'class' => 'Grade 6 – A', 'roll_no' => 1, 'gender' => 'male', 'photo_url' => null,
        ])
        ->and($first['sections'])->toBe([
            ['id' => $this->s['g5a']->id, 'name' => 'Grade 5 – A'], ['id' => $this->s['g5b']->id, 'name' => 'Grade 5 – B'],
            ['id' => $this->s['g6a']->id, 'name' => 'Grade 6 – A'], ['id' => $this->s['g6b']->id, 'name' => 'Grade 6 – B'],
        ]);

    expect($names('?page=2'))->toBe(['Zed29 Testkumar', 'Zed30 Testkumar'])
        ->and($names('?q=sita'))->toBe(['Sita Testkumar'])
        ->and($names('?q='.$this->hari->admission_no))->toBe(['Hari Testkumar'])
        ->and($names('?section='.$this->s['g5a']->id))->toBe(['Sita Testkumar']); // the student who left is not listed

    $this->getJson('/api/v1/portal/admin/students?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
    $this->getJson('/api/v1/portal/admin/students?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
});

it('shows a student with guardians, this year\'s attendance and dues, and audits the view', function () {
    foreach (['2026-11-18' => 'present', '2026-11-19' => 'late', '2026-11-20' => 'absent', '2026-11-22' => 'present'] as $date => $status) {
        ($this->mark)($this->sita, $date, $status);
    }
    ($this->invoice)($this->sita, 'INV-1', 930000, today()->subDays(3));
    Sanctum::actingAs($this->admin, ['portal']);

    $data = $this->getJson('/api/v1/portal/admin/students/'.$this->sita->id)->assertOk()->json('data');

    expect($data)->toMatchArray([
        'id' => $this->sita->id, 'name' => 'Sita Testkumar', 'admission_no' => $this->sita->admission_no,
        'status' => 'active', 'status_label' => 'Active', 'class' => 'Grade 5 – A', 'section_id' => $this->s['g5a']->id,
        'roll_no' => 1, 'gender' => 'female', 'admitted_on_bs' => NepaliDate::bs(Carbon::parse('2026-04-20'), 'Y-m-d'), 'photo_url' => null,
    ])
        ->and($data['guardians'])->toBe([['name' => 'Durga Testkumar', 'relation' => 'Mother', 'phone' => '9801111111', 'email' => null, 'is_primary' => true]])
        ->and($data['attendance'])->toEqual(['days' => 4, 'present' => 2, 'absent' => 1, 'late' => 1, 'leave' => 0, 'percent' => 75.0])
        ->and($data['fees'])->toBe(['due' => 'रु 9,300', 'overdue' => true, 'invoices' => 1]);

    $audit = AuditLog::where('action', 'student.viewed')->sole();
    expect($audit->auditable_id)->toBe($this->sita->id)
        ->and($audit->user_id)->toBe($this->admin->id);

    $this->getJson('/api/v1/portal/admin/students/'.$this->hari->id)->assertOk()
        ->assertJsonPath('data.fees', ['due' => 'रु 0', 'overdue' => false, 'invoices' => 0])
        ->assertJsonPath('data.attendance.percent', null);
});

it('shows former students too, but never another school\'s', function () {
    $left = makeStudent('Gone', $this->s['g5a'], $this->s['year'], 9, ['status' => 'left']);
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), function () {
        $structure = schoolStructure();

        return makeStudent('Foreign', $structure['g5a'], $structure['year'], 1);
    });
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/admin/students/'.$left->id)->assertOk()
        ->assertJsonPath('data.status', 'left')
        ->assertJsonPath('data.status_label', 'Left');
    $this->getJson('/api/v1/portal/admin/students/'.$foreign->id)->assertNotFound();
    expect(AuditLog::where('action', 'student.viewed')->where('auditable_id', $foreign->id)->exists())->toBeFalse();
});

it('lists staff who have not left, searchable by name, designation, department or phone', function () {
    $bishnu = StaffMember::create(['name' => 'Bishnu Dahal', 'designation' => 'Teacher', 'department' => 'Science', 'phone' => '9800000011', 'email' => 'bishnu@example.test', 'status' => 'active']);
    StaffMember::create(['name' => 'Anita Rai', 'designation' => 'Accountant', 'status' => 'on_leave']);
    StaffMember::create(['name' => 'Old Timer', 'designation' => 'Teacher', 'status' => 'left']);
    Sanctum::actingAs($this->admin, ['portal']);
    $names = fn (string $query) => collect($this->getJson('/api/v1/portal/admin/staff'.$query)->assertOk()->json('data'))->pluck('name')->all();

    $data = $this->getJson('/api/v1/portal/admin/staff')->assertOk()->json('data');
    expect(collect($data)->pluck('name')->all())->toBe(['Anita Rai', 'Bishnu Dahal'])
        ->and($data[0])->toMatchArray(['department' => null, 'phone' => null, 'status' => 'on_leave', 'status_label' => 'On leave'])
        ->and($data[1])->toBe([
            'id' => $bishnu->id, 'name' => 'Bishnu Dahal', 'designation' => 'Teacher', 'department' => 'Science',
            'phone' => '9800000011', 'email' => 'bishnu@example.test', 'status' => 'active', 'status_label' => 'Active',
        ]);

    expect($names('?q=science'))->toBe(['Bishnu Dahal'])
        ->and($names('?q=accountant'))->toBe(['Anita Rai'])
        ->and($names('?q=980-0000011'))->toBe(['Bishnu Dahal'])
        ->and($names('?q=teacher'))->toBe(['Bishnu Dahal']); // not the one who left
});

it('shows the school\'s attendance on a day by section and refuses future days', function () {
    $mina = makeStudent('Mina', $this->s['g5a'], $this->s['year'], 2);
    ($this->mark)($this->sita, '2026-11-22', 'present');
    ($this->mark)($mina, '2026-11-22', 'late');
    ($this->mark)($this->hari, '2026-11-22', 'absent');
    Sanctum::actingAs($this->admin, ['portal']);

    $data = $this->getJson('/api/v1/portal/admin/attendance?date=2026-11-22')->assertOk()->json('data');

    expect($data)->toMatchArray(['date' => '2026-11-22', 'date_bs' => NepaliDate::bs(Carbon::parse('2026-11-22'), 'Y-m-d'), 'holiday' => null])
        ->and($data['totals'])->toEqual(['students' => 3, 'marked' => 3, 'present' => 1, 'absent' => 1, 'late' => 1, 'leave' => 0, 'percent' => 66.7])
        ->and($data['sections'])->toEqual([ // sections without students are left out
            ['id' => $this->s['g5a']->id, 'name' => 'Grade 5 – A', 'students' => 2, 'marked' => 2, 'present' => 1, 'absent' => 0, 'late' => 1, 'leave' => 0],
            ['id' => $this->s['g6a']->id, 'name' => 'Grade 6 – A', 'students' => 1, 'marked' => 1, 'present' => 0, 'absent' => 1, 'late' => 0, 'leave' => 0],
        ]);

    $this->getJson('/api/v1/portal/admin/attendance')->assertOk()
        ->assertJsonPath('data.date', '2026-11-23')
        ->assertJsonPath('data.totals.marked', 0)
        ->assertJsonPath('data.totals.percent', null);
    $this->getJson('/api/v1/portal/admin/attendance?date=2026-11-21')->assertOk()->assertJsonPath('data.holiday', 'Saturday');
    $this->getJson('/api/v1/portal/admin/attendance?date=2026-11-24')->assertUnprocessable()->assertJsonValidationErrors('date');
});

it('lists open inquiries newest first, with counts by status', function () {
    $older = ($this->admissionInquiry)(['guardian_name' => 'Ram Thapa', 'student_name' => 'Sita Thapa', 'phone' => '9800000999']);
    $newer = ($this->admissionInquiry)(['status' => InquiryStatus::Contacted]);
    $closed = ($this->admissionInquiry)(['status' => InquiryStatus::Closed]);
    ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);
    Sanctum::actingAs($this->admin, ['portal']);
    $ids = fn (string $query) => collect($this->getJson('/api/v1/portal/admin/inquiries'.$query)->assertOk()->json('data.items'))->pluck('id')->all();

    $data = $this->getJson('/api/v1/portal/admin/inquiries?type=admission')->assertOk()->json('data');
    expect(collect($data['items'])->pluck('id')->all())->toBe([$newer->id, $older->id])
        ->and($data)->toMatchArray(['page' => 1, 'last_page' => 1])
        ->and($data['counts'])->toBe(['new' => 1, 'contacted' => 1, 'under_review' => 0, 'closed' => 1])
        ->and($data['items'][1])->toBe([
            'id' => $older->id, 'type' => 'admission', 'reference' => $older->reference, 'name' => 'Ram Thapa',
            'student_name' => 'Sita Thapa', 'applying_grade' => 'Grade 5', 'subject' => null, 'phone' => '9800000999',
            'email' => null, 'message' => 'Are seats available?', 'status' => 'new', 'status_label' => 'New', 'admin_notes' => null,
            'created_at' => '2026-11-23T10:00:00+05:45', 'created_bs' => NepaliDate::bs(today(), 'Y-m-d'),
        ]);

    expect($ids('?type=admission&status=closed'))->toBe([$closed->id])
        ->and($ids('?type=admission&status=all'))->toHaveCount(3);

    $this->getJson('/api/v1/portal/admin/inquiries?type=contact')->assertOk()
        ->assertJsonPath('data.items.0.name', 'Visitor')
        ->assertJsonPath('data.items.0.subject', 'Hello')
        ->assertJsonPath('data.items.0.student_name', null);
    $this->getJson('/api/v1/portal/admin/inquiries')->assertUnprocessable()->assertJsonValidationErrors('type');
});

it('keeps contact messages when the school does not take admissions online', function () {
    app(ModuleManager::class)->override($this->school, 'admissions', false);
    $inquiry = ($this->admissionInquiry)();
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/admin/inquiries?type=contact')->assertOk();
    $this->putJson("/api/v1/portal/admin/inquiries/admission/{$inquiry->id}", ['status' => 'closed'])->assertNotFound();
});

it('updates an inquiry, records who handled it and audits the change', function () {
    $inquiry = ($this->admissionInquiry)();
    Sanctum::actingAs($this->admin, ['portal']);

    $this->putJson("/api/v1/portal/admin/inquiries/admission/{$inquiry->id}", ['status' => 'contacted', 'admin_notes' => 'Called; visiting Sunday.'])
        ->assertOk()
        ->assertJsonPath('data.id', $inquiry->id)
        ->assertJsonPath('data.status', 'contacted')
        ->assertJsonPath('data.status_label', 'Contacted')
        ->assertJsonPath('data.admin_notes', 'Called; visiting Sunday.');

    $inquiry->refresh();
    expect($inquiry->status)->toBe(InquiryStatus::Contacted)
        ->and($inquiry->handled_by)->toBe($this->admin->id)
        ->and(AuditLog::where('action', 'admission_inquiry.updated')->sole()->changes)->toBe(['status' => 'contacted']);

    $this->putJson("/api/v1/portal/admin/inquiries/admission/{$inquiry->id}", ['status' => 'lost'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');
});

it('cannot update another school\'s inquiry', function () {
    $other = $this->makeSchool('everest');
    $foreign = app(CurrentSchool::class)->run($other, fn () => ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'Hi']));
    Sanctum::actingAs($this->admin, ['portal']);

    $this->putJson("/api/v1/portal/admin/inquiries/contact/{$foreign->id}", ['status' => 'closed'])->assertNotFound();
    expect(app(CurrentSchool::class)->run($other, fn () => $foreign->fresh()->status))->toBe(InquiryStatus::New);
});

it('offers the notice categories and audiences', function () {
    Sanctum::actingAs($this->admin, ['portal']);

    $data = $this->getJson('/api/v1/portal/admin/notice-options')->assertOk()->json('data');

    expect($data['categories'])->toBe(NoticeCategory::orderBy('sort_order')->orderBy('id')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->all())
        ->and($data['audiences'])->toContain(
            ['value' => 'class:'.$this->s['g5']->id, 'label' => 'Grade 5 (all sections)'],
            ['value' => 'section:'.$this->s['g5a']->id, 'label' => 'Grade 5 – A'],
        );
});

it('publishes a notice now, its plain text made safe, for the chosen audience', function () {
    $category = NoticeCategory::create(['name' => 'Exam notices', 'sort_order' => 99]);
    Sanctum::actingAs($this->admin, ['portal']);

    $response = $this->postJson('/api/v1/portal/admin/notices', [
        'title' => 'Exam routine',
        'description' => "Exams start on Sunday.\nBring your admit card.\n\n<script>alert('x')</script> & more",
        'category_id' => $category->id,
        'audience' => 'section:'.$this->s['g5a']->id,
        'is_pinned' => true,
        'expires_at' => '2026-12-01',
    ])->assertCreated();

    $notice = Notice::sole();
    expect($response->json('data'))->toBe(['id' => $notice->id, 'slug' => 'exam-routine', 'title' => 'Exam routine'])
        ->and($notice->status)->toBe(PublishStatus::Published)
        ->and($notice->published_at->equalTo(now()))->toBeTrue()
        ->and($notice->category_id)->toBe($category->id)
        ->and($notice->school_class_id)->toBe($this->s['g5']->id)
        ->and($notice->section_id)->toBe($this->s['g5a']->id)
        ->and($notice->is_pinned)->toBeTrue()
        ->and($notice->expires_at->toDateString())->toBe('2026-12-01')
        ->and($notice->description)->toContain('<p>Exams start on Sunday.<br')
        ->and($notice->description)->toContain('&lt;script&gt;')
        ->and($notice->description)->not->toContain('<script')
        ->and(substr_count($notice->description, '<p>'))->toBe(2)
        ->and(AuditLog::where('action', 'notice.created')->where('auditable_id', $notice->id)->exists())->toBeTrue();

    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'For all of Grade 6', 'audience' => 'class:'.$this->s['g6']->id])->assertCreated();
    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'School closed'])->assertCreated();
    expect(Notice::where('title', 'For all of Grade 6')->sole()->only(['school_class_id', 'section_id']))->toBe(['school_class_id' => $this->s['g6']->id, 'section_id' => null])
        ->and(Notice::published()->pluck('title')->all())->toBe(['School closed']); // only the everyone notice is public
});

it('refuses a notice without a title, for another school\'s section, or already expired', function () {
    $foreignSection = app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => schoolStructure()['g5a']);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/admin/notices', [])->assertUnprocessable()->assertJsonValidationErrors('title');
    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'T', 'audience' => 'section:'.$foreignSection->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['audience' => 'Choose a class or section from the list.']);
    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'T', 'audience' => 'everyone'])->assertUnprocessable()->assertJsonValidationErrors('audience');
    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'T', 'expires_at' => '2026-11-22'])->assertUnprocessable()->assertJsonValidationErrors('expires_at');
    expect(Notice::count())->toBe(0);
});
