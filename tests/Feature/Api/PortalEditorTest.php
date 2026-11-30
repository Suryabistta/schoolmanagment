<?php

use App\Enums\InquiryStatus;
use App\Enums\PublishStatus;
use App\Models\AdmissionInquiry;
use App\Models\AuditLog;
use App\Models\ContactInquiry;
use App\Models\Notice;
use App\Services\ModuleManager;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00');
    app(ModuleManager::class)->override($this->school, 'admissions', true);
    $this->s = schoolStructure();
    makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->editor = editor(['name' => 'Sita Editor']);
    Sanctum::actingAs($this->editor, ['portal']);
});

afterEach(fn () => Carbon::setTestNow());

it('lets a content editor work through the website\'s inquiries', function () {
    $inquiry = AdmissionInquiry::create([
        'reference' => 'ADM-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'guardian_name' => 'Ram Thapa', 'student_name' => 'Hari Thapa',
        'phone' => '9841234567', 'applying_grade' => 'Grade 5',
    ]);
    ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);

    $this->getJson('/api/v1/portal/admin/inquiries?type=admission')->assertOk()->assertJsonPath('data.items.0.id', $inquiry->id);
    $this->getJson('/api/v1/portal/admin/inquiries?type=contact')->assertOk()->assertJsonPath('data.items.0.reference', 'MSG-2083-0001');
    $this->putJson("/api/v1/portal/admin/inquiries/admission/{$inquiry->id}", ['status' => 'contacted', 'admin_notes' => 'Called back.'])
        ->assertOk()->assertJsonPath('data.status', 'contacted');

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::Contacted)
        ->and($inquiry->fresh()->handled_by)->toBe($this->editor->id)
        ->and(AuditLog::where('action', 'admission_inquiry.updated')->sole()->user_id)->toBe($this->editor->id);
});

it('lets a content editor publish a notice for a class', function () {
    $this->getJson('/api/v1/portal/admin/notice-options')->assertOk()->assertJsonPath('data.audiences.0.value', 'class:'.$this->s['g5']->id);

    $this->postJson('/api/v1/portal/admin/notices', ['title' => 'Picnic', 'description' => 'On Friday.', 'audience' => 'section:'.$this->s['g5a']->id])
        ->assertCreated();

    expect(Notice::sole())->status->toBe(PublishStatus::Published)->section_id->toBe($this->s['g5a']->id);
});

it('gives a content editor the portal home, calendar and every notice, but no school figures', function () {
    Notice::create(['title' => 'Grade 6 trip', 'status' => PublishStatus::Published, 'published_at' => now()->subHour(), 'school_class_id' => $this->s['g6']->id]);

    $this->getJson('/api/v1/portal/overview')->assertOk()
        ->assertJsonPath('data.role', 'editor')
        ->assertJsonPath('data.stats', [])
        ->assertJsonPath('data.staff_push_topic', fn (?string $topic) => str_contains((string) $topic, '-user-'.$this->editor->id.'-'));
    $this->getJson('/api/v1/portal/calendar')->assertOk();
    $this->getJson('/api/v1/portal/notices')->assertOk()->assertJsonPath('data.0.title', 'Grade 6 trip');
});

it('keeps every other admin screen and the school\'s people away from content editors', function (string $method, string $path) {
    $this->json($method, '/api/v1/'.$path)->assertForbidden();
})->with([
    'admin home' => ['GET', 'portal/admin/home'],
    'attendance' => ['GET', 'portal/admin/attendance'],
    'students' => ['GET', 'portal/admin/students'],
    'staff' => ['GET', 'portal/admin/staff'],
    'fee overview' => ['GET', 'portal/accounts'],
    'roll call' => ['GET', 'portal/roll-call'],
    'messages' => ['GET', 'portal/messages'],
    'class notice' => ['POST', 'portal/broadcast'],
]);
