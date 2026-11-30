<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Jobs\SendStaffAlert;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\PaymentService;
use App\Services\Leave\LeaveService;
use App\Services\Messaging\ConversationService;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    Mail::fake();
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    foreach (['push', 'fees', 'admissions', 'attendance'] as $module) {
        app(ModuleManager::class)->override($this->school, $module, true);
    }
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->admin = schoolAdmin();
    $this->editor = editor();
    schoolAdmin(['is_active' => false]); // switched off: never alerted
    $this->accountant = accountant();
    $this->classTeacher = teacher();
    $this->s['g5a']->update(['class_teacher_id' => StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->classTeacher->id, 'status' => 'active'])->id]);
    $this->otherTeacher = teacher();
    StaffMember::create(['name' => 'Hari Sir', 'user_id' => $this->otherTeacher->id, 'status' => 'active']);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * The private topics of these staff accounts (ConversationService::userTopic()).
 *
 * @return list<string>
 */
function staffAlertTopics(User ...$users): array
{
    return array_map(fn (User $user) => ConversationService::userTopic($user), $users);
}

it('alerts school admins and content editors of a website form, without what the visitor wrote', function (string $path, array $payload, string $model, string $type) {
    $this->postJson($path, $payload)->assertCreated();

    $inquiry = $model::sole();
    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe(staffAlertTopics($this->admin, $this->editor))
        ->and($this->fcm->sent[0]['data'])->toBe(['type' => 'inquiry', 'inquiry_type' => $type, 'id' => (string) $inquiry->id, 'school' => (string) $this->school->id])
        ->and($this->fcm->sent[0]['body'])->toContain($inquiry->reference)
        ->not->toContain('9841234567')->not->toContain('Sharma')->not->toContain('Bhaktapur');
})->with([
    'admission inquiry' => ['/api/v1/admission-inquiries', ['guardian_name' => 'Sita Sharma', 'student_name' => 'Ram Sharma', 'phone' => '9841234567', 'applying_grade' => 'Grade 8', 'consent' => true], AdmissionInquiry::class, 'admission'],
    'contact message' => ['/api/v1/contact', ['name' => 'Hari Sharma', 'phone' => '9841234567', 'subject' => 'Bus', 'message' => 'Is there a bus to Bhaktapur?'], ContactInquiry::class, 'contact'],
]);

it('alerts the class teacher and admins of a child\'s leave request, without the reason', function () {
    $guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $this->sita->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->sita->school_id]);
    Sanctum::actingAs($guardian, ['portal']);

    $id = $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-26', 'to_date' => '2026-11-27', 'reason' => 'Fever and a doctor visit'])
        ->assertCreated()->json('data.id');

    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe(staffAlertTopics($this->admin, $this->classTeacher))
        ->and($this->fcm->sent[0]['data'])->toBe(['type' => 'leave', 'id' => (string) $id, 'school' => (string) $this->school->id])
        ->and($this->fcm->sent[0]['title'])->toBe('New leave request')
        ->and($this->fcm->sent[0]['body'])->toBe('Sita, Grade 5 – A: 2083-08-10 to 2083-08-11 BS. Open the app to decide.');
});

it('alerts only admins of staff leave, and never the person who asked', function () {
    Sanctum::actingAs($this->classTeacher, ['portal']);
    $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-26', 'to_date' => '2026-11-26', 'reason' => 'Wedding'])->assertCreated();
    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe(staffAlertTopics($this->admin))
        ->and($this->fcm->sent[0]['body'])->toBe('Gita Miss: 2083-08-10 BS. Open the app to decide.');

    // An admin's own leave goes to the other admins only.
    $secondAdmin = schoolAdmin();
    StaffMember::create(['name' => 'Head Teacher', 'user_id' => $this->admin->id, 'status' => 'active']);
    $this->fcm->sent = [];
    Sanctum::actingAs($this->admin, ['portal']);
    $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-30', 'to_date' => '2026-11-30', 'reason' => 'Meeting'])->assertCreated();
    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe(staffAlertTopics($secondAdmin));
});

it('alerts school admins of a bank deposit waiting for approval, but not the accountant who recorded it', function () {
    Queue::fake([SendStaffAlert::class]);
    app(FeeSettings::class)->save(['fees_bank_requires_approval' => '1']);
    FeeInvoice::create([
        'student_id' => $this->sita->id, 'enrollment_id' => $this->sita->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today()->subMonth(), 'due_on' => today()->addDays(5),
        'subtotal' => 900000, 'discount' => 0, 'amount' => 900000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $payments = app(PaymentService::class);

    $deposit = $payments->record($this->sita, 400000, PaymentMethod::Bank, today(), 'V-1', by: $this->accountant);
    $payments->record($this->sita, 100000, PaymentMethod::Cash, today(), by: $this->accountant); // counts straight away
    $payments->record($this->sita, 100000, PaymentMethod::Bank, today(), 'V-2', by: $this->admin); // an admin's own: approved

    Queue::assertPushed(SendStaffAlert::class, 1);
    Queue::assertPushed(SendStaffAlert::class, fn (SendStaffAlert $job) => $job->kind === 'deposit' && $job->subjectId === $deposit->id && $job->actorId === $this->accountant->id);

    runAsWorker(new SendStaffAlert($this->school->id, 'deposit', $deposit->id, $this->accountant->id));
    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe(staffAlertTopics($this->admin))
        ->and($this->fcm->sent[0]['data'])->toBe(['type' => 'deposit', 'id' => (string) $deposit->id, 'school' => (string) $this->school->id])
        ->and($this->fcm->sent[0]['body'])->toContain('Bank deposit of रु 4,000');
});

it('sends nothing for a request handled before the queue worker got to it', function () {
    $leave = app(LeaveService::class)->requestForStaff($this->classTeacher, today()->addDays(3), today()->addDays(3), 'Wedding');
    $this->fcm->sent = [];
    $leave->update(['status' => 'cancelled']);

    expect(runAsWorker(new SendStaffAlert($this->school->id, 'leave', $leave->id, $this->classTeacher->id)))->toBeNull()
        ->and($this->fcm->sent)->toBe([])
        ->and(LeaveRequest::sole()->status)->toBe('cancelled');
});

it('queues nothing while the school has push notifications off', function () {
    Queue::fake([SendStaffAlert::class]);
    app(ModuleManager::class)->override($this->school, 'push', false);

    $this->postJson('/api/v1/contact', ['name' => 'Hari', 'phone' => '9841234567', 'subject' => 'Bus', 'message' => 'Is there a bus?'])->assertCreated();

    Queue::assertNothingPushed();
});

it('sends nothing while the school has staff alerts switched off', function () {
    Queue::fake([SendStaffAlert::class]);
    app(SettingsService::class)->set(['feature_staff_alerts' => '0']);

    $this->postJson('/api/v1/contact', ['name' => 'Hari', 'phone' => '9841234567', 'subject' => 'Bus', 'message' => 'Is there a bus?'])->assertCreated();
    Queue::assertNothingPushed();

    // Switched off after the alert was queued: the worker sends nothing either.
    runAsWorker(new SendStaffAlert($this->school->id, 'contact', ContactInquiry::sole()->id));
    expect($this->fcm->sent)->toBe([]);
});

it('sends no leave alert while leave requests from the app are switched off', function () {
    app(SettingsService::class)->set(['feature_leave' => '0']);

    // Staff can still ask on the web; admins see it on the Leave page.
    $this->actingAs($this->classTeacher)->post(route('admin.attendance.leave.store'), ['from_date' => '2026-11-26', 'to_date' => '2026-11-26', 'reason' => 'Wedding'])
        ->assertRedirect();
    $leave = LeaveRequest::sole();
    runAsWorker(new SendStaffAlert($this->school->id, 'leave', $leave->id, $this->classTeacher->id));

    expect($this->fcm->sent)->toBe([]);
});
