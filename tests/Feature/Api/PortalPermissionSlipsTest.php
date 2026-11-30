<?php

use App\Enums\SlipDecision;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\PermissionSlip;
use App\Models\PermissionSlipResponse;
use App\Models\PushMessage;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->gita = makeStudent('Gita', $this->s['g5b'], $this->s['year'], 1);
    $this->hari = makeStudent('Hari', $this->s['g6a'], $this->s['year'], 1, ['gender' => 'male']);
    $this->parent = Guardian::create(['name' => 'Durga Testkumar', 'phone' => '9801111111']);
    $this->sita->guardians()->attach($this->parent->id, ['relation' => 'mother', 'is_primary' => true, 'school_id' => $this->school->id]);
    $this->admin = schoolAdmin();
});

afterEach(fn () => Carbon::setTestNow());

it('publishes a slip for a class, pushes it to that class\'s parents and audits it', function () {
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/slips', [
        'title' => 'Picnic to Godawari', 'details' => 'Bus leaves at 8:00.', 'audience' => 'class:'.$this->s['g5']->id, 'due_on' => '2026-11-27',
    ])->assertCreated()
        ->assertJsonPath('data.audience', 'Grade 5')
        ->assertJsonPath('data.requires_response', true)
        ->assertJsonPath('data.counts', ['students' => 2, 'allowed' => 0, 'declined' => 0, 'waiting' => 2]);

    $slip = PermissionSlip::sole();
    expect($slip->school_class_id)->toBe($this->s['g5']->id)
        ->and($slip->created_by)->toBe($this->admin->id)
        ->and(AuditLog::where('action', 'permission_slip.created')->where('auditable_id', $slip->id)->exists())->toBeTrue()
        ->and(PushMessage::sole()->school_class_id)->toBe($this->s['g5']->id)
        ->and(collect($this->fcm->sent)->pluck('topic')->sort()->values()->all())
        ->toBe(collect([PushService::sectionTopic($this->s['g5a']), PushService::sectionTopic($this->s['g5b'])])->sort()->values()->all());
});

it('refuses a slip without a title or due in the past, and another school\'s section', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => schoolStructure()['g5a']);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/slips', ['due_on' => '2026-11-22'])
        ->assertUnprocessable()->assertJsonValidationErrors([
            'title' => 'The title field is required.',
            'due_on' => 'The due date field must be a date after or equal to today.',
        ]);
    $this->postJson('/api/v1/portal/slips', ['title' => 'Trip', 'due_on' => '2026-11-27', 'audience' => 'section:'.$foreign->id])->assertNotFound();
    expect(PermissionSlip::count())->toBe(0);
});

it('keeps creating and tracking slips to school admins', function ($account) {
    $slip = PermissionSlip::factory()->create();
    Sanctum::actingAs($account, ['portal']);

    $this->postJson('/api/v1/portal/slips', ['title' => 'Trip', 'due_on' => '2026-11-27'])->assertForbidden();
    $this->getJson('/api/v1/portal/slips/options')->assertForbidden();
    $this->getJson('/api/v1/portal/slips/'.$slip->id)->assertForbidden();
})->with([
    'teacher' => fn () => teacher(),
    'accountant' => fn () => accountant(),
    'student' => fn () => $this->sita,
]);

it('shows parents only the slips meant for their child', function () {
    $everyone = PermissionSlip::factory()->create(['title' => 'Photos on the website']);
    $mine = PermissionSlip::factory()->create(['title' => 'Picnic', 'section_id' => $this->s['g5a']->id, 'school_class_id' => $this->s['g5']->id]);
    $other = PermissionSlip::factory()->create(['title' => 'Grade 6 trip', 'school_class_id' => $this->s['g6']->id]);
    Sanctum::actingAs($this->parent, ['portal']);

    $slips = collect($this->getJson('/api/v1/portal/slips')->assertOk()->json('data.slips'));
    expect($slips->pluck('id')->sort()->values()->all())->toBe([$everyone->id, $mine->id])
        ->and($slips->firstWhere('id', $mine->id)['children'])->toBe([[
            'student_id' => $this->sita->id, 'name' => 'Sita Testkumar', 'decision' => null, 'note' => null, 'answered_by' => null, 'answered_bs' => null,
        ]]);
    $this->getJson('/api/v1/portal/slips/'.$other->id)->assertForbidden();
});

it('records a parent\'s answer per child and lets them change it until the due date', function () {
    $slip = PermissionSlip::factory()->create(['due_on' => '2026-11-25']);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->sita->id, 'decision' => 'allow', 'note' => 'She is allergic to peanuts.'])
        ->assertOk()->assertJsonPath('data.decision', 'allow')->assertJsonPath('data.answered_by', 'Durga Testkumar');
    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->sita->id, 'decision' => 'decline'])
        ->assertOk()->assertJsonPath('data.decision', 'decline')->assertJsonPath('data.note', null);
    expect(PermissionSlipResponse::sole())->decision->toBe(SlipDecision::Decline)->guardian_id->toBe($this->parent->id);

    Carbon::setTestNow('2026-11-26 08:00:00');
    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->sita->id, 'decision' => 'allow'])
        ->assertUnprocessable()->assertJsonValidationErrors(['decision' => 'The due date has passed. Please contact the school.']);
    expect(PermissionSlipResponse::sole()->decision)->toBe(SlipDecision::Decline);
});

it('forbids answering for someone else\'s child or a child the slip is not for', function () {
    $slip = PermissionSlip::factory()->create(['school_class_id' => $this->s['g6']->id]);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->hari->id, 'decision' => 'allow'])->assertForbidden();
    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->sita->id, 'decision' => 'allow'])
        ->assertForbidden()->assertJsonPath('message', 'This permission slip is not for Sita\'s class.');
    expect(PermissionSlipResponse::count())->toBe(0);
});

it('shows admins every answer and who has not answered, class by class', function () {
    $slip = PermissionSlip::factory()->create();
    PermissionSlipResponse::factory()->create(['permission_slip_id' => $slip->id, 'student_id' => $this->sita->id, 'guardian_id' => $this->parent->id, 'note' => 'Fine']);
    PermissionSlipResponse::factory()->declined()->create(['permission_slip_id' => $slip->id, 'student_id' => $this->hari->id]);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/slips')->assertOk()
        ->assertJsonPath('data.slips.0.counts', ['students' => 3, 'allowed' => 1, 'declined' => 1, 'waiting' => 1]);
    $data = $this->getJson('/api/v1/portal/slips/'.$slip->id)->assertOk()->json('data');
    expect($data['counts'])->toBe(['students' => 3, 'allowed' => 1, 'declined' => 1, 'waiting' => 1])
        ->and(collect($data['sections'])->pluck('name')->all())->toBe(['Grade 5 – A', 'Grade 5 – B', 'Grade 6 – A'])
        ->and($data['sections'][0]['students'][0])->toMatchArray(['name' => 'Sita Testkumar', 'decision' => 'allow', 'note' => 'Fine', 'answered_by' => 'Durga Testkumar'])
        ->and($data['sections'][1]['counts'])->toBe(['students' => 1, 'allowed' => 0, 'declined' => 0, 'waiting' => 1])
        ->and($data['sections'][1]['students'][0])->toMatchArray(['name' => 'Gita Testkumar', 'decision' => null]);
});

it('answers 404 for another school\'s slip', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => PermissionSlip::factory()->create());
    Sanctum::actingAs($this->parent, ['portal']);

    $this->getJson('/api/v1/portal/slips/'.$foreign->id)->assertNotFound();
    $this->postJson("/api/v1/portal/slips/{$foreign->id}/respond", ['student' => $this->sita->id, 'decision' => 'allow'])->assertNotFound();
});
