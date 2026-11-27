<?php

use App\Models\AuditLog;
use App\Models\NewsArticle;
use App\Models\SupportSessionRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Opens the school's admin as support, the way the console's "Open admin as support" button does. */
function enterSupport(User $owner): void
{
    test()->actAsConsole();
    $link = test()->actingAs($owner)->post('/schools/'.test()->school->id.'/support')->headers->get('Location');

    test()->actAsSchool(test()->school);
    auth()->logout();
    test()->get(parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY))->assertRedirect(route('admin.dashboard'));
}

beforeEach(function () {
    $this->admin = schoolAdmin(['name' => 'Head Teacher']);
    $this->owner = platformOwner(['name' => 'Platform Support']);
});

it('names the platform user on the entries of a support session, also in the activity log', function () {
    enterSupport($this->owner);

    $started = AuditLog::where('action', 'support.session_started')->sole();
    expect($started->user_id)->toBe($this->admin->id)
        ->and($started->support_user_id)->toBe($this->owner->id);
    $this->get('/admin/activity')->assertOk()->assertSee('via platform support (Platform Support)');
});

it('refuses changes during a support session', function () {
    enterSupport($this->owner);

    $this->from('/admin/news/create')->post('/admin/news', ['title' => 'Written by support', 'status' => 'draft'])
        ->assertRedirect('/admin/news/create')
        ->assertSessionHas('error', 'Support sessions are read-only: nothing was changed. Ask the school to make this change.');

    expect(NewsArticle::count())->toBe(0);
    $this->assertAuthenticatedAs($this->admin);
});

it('lets support end the session and records the end', function (string $uri, string $reason) {
    enterSupport($this->owner);

    $this->post($uri)->assertRedirect('/admin/login');

    $this->assertGuest();
    $ended = AuditLog::where('action', 'support.session_ended')->sole();
    expect($ended->support_user_id)->toBe($this->owner->id)
        ->and($ended->changes['reason'])->toBe($reason);
})->with([
    'with the end button' => ['/admin/support/end', 'ended'],
    'by signing out' => ['/admin/logout', 'signed_out'],
]);

it('ends a support session after 30 minutes and records that it expired', function () {
    enterSupport($this->owner);
    $this->travel(31)->minutes();

    $this->get('/admin')->assertRedirect('/admin/login');

    $this->assertGuest();
    $ended = AuditLog::where('action', 'support.session_ended')->sole();
    expect($ended->support_user_id)->toBe($this->owner->id)
        ->and($ended->user_id)->toBe($this->admin->id)
        ->and($ended->changes['reason'])->toBe('expired');
});

it('shows in the banner how long the support session has left', function () {
    $this->freezeTime();
    enterSupport($this->owner);
    $this->travel(10)->minutes();

    $this->get('/admin')->assertOk()->assertSee('Support session')->assertSee('Ends automatically in')->assertSee('20 min');
});

it('ends a support session opened before the time limit existed', function () {
    $this->actingAs($this->admin)->withSession(['support_by' => 'Platform Support (support@example.com)']);

    $this->get('/admin')->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('does not limit a school admin\'s own session', function () {
    $this->actingAs($this->admin);
    $this->travel(2)->hours();

    $this->post('/admin/news', ['title' => 'Written by the school', 'status' => 'draft'])->assertSessionHasNoErrors();

    expect(NewsArticle::count())->toBe(1);
});

it('lists what support did in the school on the console\'s school page', function () {
    enterSupport($this->owner);
    $this->post('/admin/support/end');

    $this->actAsConsole();
    $this->actingAs($this->owner)->get("/schools/{$this->school->id}")
        ->assertOk()
        ->assertSee('Support access')
        ->assertSee('Support session started')
        ->assertSee('via platform support (Platform Support)');
});

describe('support sessions whose browser was closed', function () {
    /** A support session row, as SupportSession::begin() leaves it, with its Laravel session in the sessions table. */
    function openSupportRecord(User $admin, User $owner, string $sessionId, int $minutesAgo): SupportSessionRecord
    {
        DB::table('sessions')->insert(['id' => $sessionId, 'user_id' => $admin->id, 'payload' => '', 'last_activity' => now()->subMinutes($minutesAgo)->timestamp]);

        return SupportSessionRecord::create([
            'school_id' => $admin->school_id, 'user_id' => $admin->id, 'platform_user_id' => $owner->id,
            'platform_user' => 'Platform Support (owner@example.com)', 'session_id' => $sessionId,
            'started_at' => now()->subMinutes($minutesAgo), 'expires_at' => now()->subMinutes($minutesAgo)->addMinutes(30),
        ]);
    }

    it('tracks each support session from the moment it starts', function () {
        $this->freezeSecond();
        enterSupport($this->owner);

        $record = SupportSessionRecord::sole();
        expect($record->only(['school_id', 'user_id', 'platform_user_id', 'ended_at']))->toBe([
            'school_id' => $this->school->id, 'user_id' => $this->admin->id, 'platform_user_id' => $this->owner->id, 'ended_at' => null,
        ])->and($record->expires_at->equalTo(now()->addMinutes(30)))->toBeTrue();
    });

    it('records the end and destroys the session once it is past its 30 minutes', function () {
        config(['session.driver' => 'database']);
        $this->freezeTime();
        $overdue = openSupportRecord($this->admin, $this->owner, str_repeat('a', 40), 31);
        $current = openSupportRecord($this->admin, $this->owner, str_repeat('b', 40), 10);

        $this->artisan('support:end-expired')->expectsOutputToContain('Support sessions ended: 1.')->assertSuccessful();

        $ended = AuditLog::where('action', 'support.session_ended')->sole();
        expect($ended->only(['school_id', 'user_id', 'support_user_id', 'auditable_id']))->toBe([
            'school_id' => $this->school->id, 'user_id' => $this->admin->id, 'support_user_id' => $this->owner->id, 'auditable_id' => $this->admin->id,
        ])->and($ended->changes)->toBe(['platform_user' => 'Platform Support (owner@example.com)', 'reason' => 'expired', 'minutes' => 30])
            ->and($overdue->fresh()->end_reason)->toBe('expired')
            ->and($current->fresh()->ended_at)->toBeNull();
        $this->assertDatabaseMissing('sessions', ['id' => str_repeat('a', 40)]);
        $this->assertDatabaseHas('sessions', ['id' => str_repeat('b', 40)]);
    });

    it('records the end once, whether the browser or the scheduled command gets there first', function () {
        enterSupport($this->owner);
        $this->post('/admin/support/end')->assertRedirect('/admin/login');
        $this->travel(31)->minutes();

        $this->artisan('support:end-expired')->expectsOutputToContain('Support sessions ended: 0.')->assertSuccessful();

        expect(AuditLog::where('action', 'support.session_ended')->sole()->changes['reason'])->toBe('ended')
            ->and(SupportSessionRecord::sole()->end_reason)->toBe('ended');
    });

    it('does not record the end again when the browser comes back after the scheduled command', function () {
        enterSupport($this->owner);
        $this->travel(31)->minutes();
        $this->artisan('support:end-expired')->assertSuccessful();

        $this->get('/admin')->assertRedirect('/admin/login');

        $this->assertGuest();
        expect(AuditLog::where('action', 'support.session_ended')->count())->toBe(1);
    });
});
