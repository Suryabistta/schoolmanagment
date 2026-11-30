<?php

use App\Models\AuditLog;
use App\Models\SocialLink;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\StaffCheckIn;
use App\Services\ModuleManager;
use App\Services\SchoolFeatures;
use App\Services\SettingsService;
use App\Support\ColorContrast;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function validSettings(array $overrides = []): array
{
    return [
        'school_name' => 'Everest Model Secondary School',
        'color_primary' => '#15365B',
        'color_secondary' => '#2563EB',
        'color_accent' => '#D6A84F',
        'date_display' => 'both',
        ...$overrides,
    ];
}

it('lets a super admin view settings', function () {
    $this->actingAs(schoolAdmin())->get('/admin/settings')->assertOk()->assertSee('School settings');
});

it('forbids content editors from settings', function () {
    $editor = editor();

    $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
    $this->actingAs($editor)->put('/admin/settings', validSettings())->assertForbidden();
});

it('hides the settings link from editors', function () {
    $this->actingAs(editor())->get('/admin')->assertOk()->assertDontSee(route('admin.settings.edit'));
});

it('saves settings and shows them on the public site', function () {
    $this->actingAs(schoolAdmin())
        ->put('/admin/settings', validSettings([
            'school_name_np' => 'सगरमाथा माध्यमिक विद्यालय',
            'phone' => '+977-1-5551234',
            'social' => ['facebook' => 'https://facebook.com/school', 'youtube' => ''],
        ]))
        ->assertRedirect('/admin/settings')
        ->assertSessionHas('success');

    expect(app(SettingsService::class)->get('school_name'))->toBe('Everest Model Secondary School')
        ->and(SocialLink::pluck('platform')->all())->toBe(['facebook']);

    $this->get('/')
        ->assertSee('Everest Model Secondary School')
        ->assertSee('सगरमाथा माध्यमिक विद्यालय')
        ->assertSee('+977-1-5551234')
        ->assertSee('https://facebook.com/school');
});

it('removes a social link when cleared', function () {
    SocialLink::create(['platform' => 'tiktok', 'url' => 'https://tiktok.com/@s']);

    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['social' => ['tiktok' => '']]));

    expect(SocialLink::count())->toBe(0);
});

it('validates colours and the map link', function () {
    $this->actingAs(schoolAdmin())
        ->put('/admin/settings', validSettings([
            'color_primary' => 'red;}</style><script>',
            'map_embed_url' => 'https://evil.example.com/embed',
        ]))
        ->assertSessionHasErrors(['color_primary', 'map_embed_url']);
});

it('uploads a logo, re-encodes it, and replaces the old one', function () {
    Storage::fake('public');
    $admin = schoolAdmin();

    $this->actingAs($admin)->put('/admin/settings', validSettings([
        'logo' => UploadedFile::fake()->image('logo.png', 800, 400),
    ]))->assertSessionHasNoErrors();

    $first = app(SettingsService::class)->get('logo');
    Storage::disk('public')->assertExists($first);
    expect($first)->toStartWith("schools/{$this->school->id}/logos/")->toEndWith('.webp');

    $this->actingAs($admin)->put('/admin/settings', validSettings([
        'logo' => UploadedFile::fake()->image('new.jpg', 300, 300),
    ]));

    Storage::disk('public')->assertMissing($first);
});

it('rejects files that are not images', function () {
    Storage::fake('public');

    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings([
        'logo' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
    ]))->assertSessionHasErrors('logo');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('darkens a brand colour too light for white text and says so', function () {
    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['color_primary' => '#FFD700']))
        ->assertRedirect('/admin/settings')
        ->assertSessionHas('warning', fn (string $message) => str_starts_with($message, 'The primary colour #FFD700 was too light to read with white text, so it was darkened to #'));

    $saved = app(SettingsService::class)->get('color_primary');
    expect($saved)->not->toBe('#FFD700')
        ->and(ColorContrast::readableWithWhite($saved))->toBeTrue();
});

it('keeps readable brand colours exactly as chosen', function () {
    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings())->assertSessionMissing('warning');

    expect(app(SettingsService::class)->get('color_primary'))->toBe('#15365B');
});

it('saves how many days back teachers may change attendance', function () {
    $this->actingAs(schoolAdmin())->get('/admin/settings')->assertSee('Lock attendance after (days)');

    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['attendance_lock_days' => 3]))->assertSessionHasNoErrors();

    expect(app(AttendanceService::class)->lockDays())->toBe(3);
    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['attendance_lock_days' => 400]))->assertSessionHasErrors('attendance_lock_days');
});

it('saves when the staff day starts and how late a check-in may be', function () {
    $this->actingAs(schoolAdmin())->get('/admin/settings')->assertSee('Staff day starts at');

    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['staff_day_starts_at' => '09:30', 'staff_late_after_minutes' => 5]))->assertSessionHasNoErrors();

    expect(app(StaffCheckIn::class)->lateFrom(today())->format('H:i'))->toBe('09:35');
    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['staff_day_starts_at' => '25:00', 'staff_late_after_minutes' => 500]))
        ->assertSessionHasErrors(['staff_day_starts_at', 'staff_late_after_minutes']);
});

it('offers the app & features switches of the modules the school has, with staff check-in off at first', function () {
    app(ModuleManager::class)->override($this->school, 'events', false);

    $page = $this->actingAs(schoolAdmin())->get('/admin/settings')->assertOk()
        ->assertSeeText('App & features')
        ->assertSeeText('Leave requests from the app')
        ->assertSeeText('Homework photo submissions')
        ->assertSeeText('Staff check-in from the phone')
        ->assertSeeText('Alerts to staff')
        ->assertDontSeeText('Event replies');

    expect($page->getContent())
        ->toContain('name="feature_leave" value="1" checked')
        ->toMatch('/name="feature_staff_checkin" value="1"\s+class/');
});

it('saves the feature switches and records who turned which one on or off', function () {
    $admin = schoolAdmin();

    $this->actingAs($admin)->put('/admin/settings', validSettings(['feature_leave' => '0', 'feature_staff_checkin' => '1', 'feature_event_replies' => '1']))
        ->assertSessionHasNoErrors();

    $features = app(SchoolFeatures::class);
    expect($features->enabled(SchoolFeatures::LEAVE))->toBeFalse()
        ->and($features->enabled(SchoolFeatures::STAFF_CHECKIN))->toBeTrue()
        ->and($features->enabled(SchoolFeatures::EVENT_REPLIES))->toBeTrue()
        ->and(AuditLog::where('action', 'settings.updated')->sole()->changes)->toContain('feature_leave', 'feature_staff_checkin')
        ->and(AuditLog::where('action', 'settings.features_updated')->sole())
        ->user_id->toBe($admin->id)
        ->changes->toBe(['feature_leave' => ['from' => 'on', 'to' => 'off'], 'feature_staff_checkin' => ['from' => 'off', 'to' => 'on']]);

    // A save that leaves the switches as they are records no switch change.
    $this->actingAs($admin)->put('/admin/settings', validSettings(['feature_leave' => '0']))->assertSessionHasNoErrors();
    expect(AuditLog::where('action', 'settings.features_updated')->count())->toBe(1);
});

it('refuses a feature switch that is not on or off', function () {
    $this->actingAs(schoolAdmin())->put('/admin/settings', validSettings(['feature_leave' => 'maybe']))
        ->assertSessionHasErrors(['feature_leave' => 'The feature leave field must be true or false.']);

    expect(app(SchoolFeatures::class)->enabled(SchoolFeatures::LEAVE))->toBeTrue();
});

it('keeps a switch off while its module is off, whatever was saved', function () {
    app(SettingsService::class)->set(['feature_homework_submissions' => '1']);
    app(ModuleManager::class)->override($this->school, 'homework', false);

    expect(app(SchoolFeatures::class)->enabled(SchoolFeatures::HOMEWORK_SUBMISSIONS))->toBeFalse()
        ->and(app(SchoolFeatures::class)->forApp())->toBe(['leave', 'event_replies']);
});
