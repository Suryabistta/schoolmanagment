<?php

use App\Mail\PlatformAnnouncementMail;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Mail;

it('lets the platform owner open a school admin once, recorded in the school\'s audit log', function () {
    $admin = schoolAdmin(['name' => 'Head Teacher']);
    $school = $this->school;

    $this->actAsConsole();
    $redirect = $this->actingAs(platformOwner(['name' => 'Platform Support']))->post("/schools/{$school->id}/support")->assertRedirect()->headers->get('Location');
    expect($redirect)->toStartWith('http://test.localhost/admin/support/enter/'.$admin->id);

    $this->actAsSchool($school);
    auth()->logout();
    $path = parse_url($redirect, PHP_URL_PATH).'?'.parse_url($redirect, PHP_URL_QUERY);
    $this->get($path)->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.dashboard'))->assertSee('Support session');
    expect(AuditLog::where('action', 'support.session_started')->exists())->toBeTrue();

    auth()->logout();
    $this->get($path)->assertForbidden(); // one use only
    $this->get(str_replace('signature=', 'signature=x', $path))->assertForbidden();
});

it('emails a platform announcement to each school admin in their own language', function () {
    Mail::fake();
    schoolAdmin(['email' => 'head@test.np', 'locale' => 'ne']);
    schoolAdmin(['email' => 'deputy@test.np']);

    $this->actAsConsole();
    $this->actingAs(platformOwner())->post('/announcements', ['title' => 'Maintenance Saturday', 'body' => 'Short downtime 6–8 AM.', 'level' => 'warning', 'email' => '1'])
        ->assertSessionHas('success');

    Mail::assertQueued(PlatformAnnouncementMail::class, 2);
    Mail::assertQueued(PlatformAnnouncementMail::class, fn ($m) => $m->hasBcc('head@test.np') && ! $m->hasBcc('deputy@test.np') && $m->locale === 'ne');
    Mail::assertQueued(PlatformAnnouncementMail::class, fn ($m) => $m->hasBcc('deputy@test.np') && $m->locale === 'en');
});

it('shows platform announcements to school admins and can email them', function () {
    Mail::fake();
    schoolAdmin(['email' => 'head@test.np']);

    $this->actAsConsole();
    $this->actingAs(platformOwner())->post('/announcements', ['title' => 'Maintenance Saturday', 'body' => 'Short downtime 6–8 AM.', 'level' => 'warning', 'email' => '1'])
        ->assertSessionHas('success');
    Mail::assertQueued(PlatformAnnouncementMail::class, fn ($m) => $m->hasBcc('head@test.np'));

    $this->actAsSchool($this->school);
    $this->actingAs(schoolAdmin())->get(route('admin.dashboard'))->assertSee('Maintenance Saturday');
    $this->actingAs(teacher())->get(route('admin.dashboard'))->assertDontSee('Maintenance Saturday');
});
