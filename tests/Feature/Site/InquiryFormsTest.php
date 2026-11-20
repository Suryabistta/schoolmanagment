<?php

use App\Enums\InquiryStatus;
use App\Mail\InquiryAcknowledgement;
use App\Mail\NewInquiryNotification;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Support\NepaliDate;
use App\Support\SpamGuard;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('public-forms');
    app(SettingsService::class)->set(['notification_email' => 'office@school.edu.np']);
});

function admissionPayload(array $overrides = []): array
{
    return [
        'guardian_name' => 'Ram Bahadur Thapa', 'student_name' => 'Sita Thapa', 'phone' => '+977 984-123-4567',
        'email' => 'ram@example.com', 'applying_grade' => 'Grade 6', 'previous_school' => 'Shree Janata School',
        'message' => 'Is there a bus from Kirtipur?', 'consent' => 1, ...humanFormFields(), ...$overrides,
    ];
}

it('shows the inquiry form on the admissions page', function () {
    $this->get('/admissions')->assertOk()->assertSee('Send inquiry')->assertSee('name="'.SpamGuard::HONEYPOT.'"', false);
});

it('saves an admission inquiry with a BS-year reference and emails the school and parent', function () {
    $this->post('/admissions/inquiry', admissionPayload())->assertRedirect('/admissions/thank-you');

    $bsYear = NepaliDate::bs(now(), 'Y');
    $inquiry = AdmissionInquiry::first();
    expect($inquiry->reference)->toBe("ADM-{$bsYear}-0001")
        ->and($inquiry->phone)->toBe('9841234567')
        ->and($inquiry->status)->toBe(InquiryStatus::New)
        ->and($inquiry->notified_at)->not->toBeNull()
        ->and($inquiry->school_id)->toBe($this->school->id);

    Mail::assertSent(NewInquiryNotification::class, fn ($m) => $m->hasTo('office@school.edu.np') && $m->hasReplyTo('ram@example.com'));
    Mail::assertSent(InquiryAcknowledgement::class, fn ($m) => $m->hasTo('ram@example.com'));

    $this->get('/admissions/thank-you')->assertOk()->assertSee("ADM-{$bsYear}-0001");
});

it('numbers references per school', function () {
    $this->post('/admissions/inquiry', admissionPayload());
    $this->post('/admissions/inquiry', admissionPayload(['student_name' => 'Gita Thapa']));

    $other = $this->makeSchool('other');
    $this->actAsSchool($other);
    $this->post('/admissions/inquiry', admissionPayload());

    $bsYear = NepaliDate::bs(now(), 'Y');
    expect(AdmissionInquiry::pluck('reference')->all())->toBe(["ADM-{$bsYear}-0001"]); // the other school's own sequence
    $this->actAsSchool($this->school);
    expect(AdmissionInquiry::pluck('reference')->all())->toBe(["ADM-{$bsYear}-0001", "ADM-{$bsYear}-0002"]);
});

it('does not show a thank-you page without a submission', function () {
    $this->get('/admissions/thank-you')->assertRedirect('/admissions');
});

it('validates the admission form', function () {
    $this->post('/admissions/inquiry', admissionPayload(['guardian_name' => '', 'phone' => '12345', 'email' => 'not-an-email', 'consent' => null]))
        ->assertSessionHasErrorsIn('inquiry', ['guardian_name', 'phone', 'email', 'consent']);

    expect(AdmissionInquiry::count())->toBe(0);
});

it('silently drops bot submissions that fill the honeypot', function () {
    $this->post('/admissions/inquiry', admissionPayload([SpamGuard::HONEYPOT => 'http://spam.example']))
        ->assertRedirect('/admissions/thank-you');

    expect(AdmissionInquiry::count())->toBe(0);
    Mail::assertNothingSent();
});

it('rejects forms sent too fast, too late or without the token', function (array $fields) {
    $this->post('/admissions/inquiry', [...admissionPayload(), ...$fields])->assertSessionHasErrorsIn('inquiry', ['form']);

    expect(AdmissionInquiry::count())->toBe(0);
})->with([
    'too fast' => fn () => humanFormFields(1),
    'too old' => fn () => humanFormFields(3 * 3600),
    'forged token' => fn () => [SpamGuard::STARTED => 'abc'],
]);

it('rate limits repeated submissions', function () {
    foreach (range(1, 3) as $i) {
        $this->post('/admissions/inquiry', admissionPayload(['student_name' => "Child {$i}"]))->assertRedirect();
    }

    $this->post('/admissions/inquiry', admissionPayload())->assertStatus(429);
    expect(AdmissionInquiry::count())->toBe(3);
});

it('keeps the inquiry when email fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    $this->post('/admissions/inquiry', admissionPayload())->assertRedirect('/admissions/thank-you');

    expect(AdmissionInquiry::first()->notified_at)->toBeNull();
});

it('is unavailable when admissions is off', function () {
    app(ModuleManager::class)->override($this->school, 'admissions', false);

    $this->post('/admissions/inquiry', admissionPayload())->assertNotFound();
});

it('sends a contact message', function () {
    $this->post('/contact', ['name' => 'Hari', 'phone' => '01-5550000', 'subject' => 'Bus route', 'message' => 'Which buses go to Kirtipur?', ...humanFormFields()])
        ->assertRedirect('/contact/thank-you');

    $message = ContactInquiry::first();
    expect($message->reference)->toStartWith('MSG-')->and($message->phone)->toBe('015550000');
    Mail::assertSent(NewInquiryNotification::class);
    Mail::assertNotSent(InquiryAcknowledgement::class); // no email given
});

it('requires a way to reply on the contact form', function () {
    $this->post('/contact', ['name' => 'Hari', 'subject' => 'Hi', 'message' => 'Hello there, a question.', ...humanFormFields()])
        ->assertSessionHasErrorsIn('contact', ['email', 'phone']);
});

it('escapes submitted text everywhere it is shown', function () {
    $this->post('/contact', ['name' => '<script>alert(1)</script>', 'email' => 'x@example.com', 'subject' => 'XSS', 'message' => '<img src=x onerror=alert(1)>', ...humanFormFields()]);
    $message = ContactInquiry::first();

    $this->actingAs(schoolAdmin())->get("/admin/contact-inquiries/{$message->reference}")
        ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
});
