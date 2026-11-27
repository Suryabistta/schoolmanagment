<?php

use App\Jobs\BuildSchoolDataExport;
use App\Mail\DataExportReady;
use App\Models\AuditLog;
use App\Models\DataExport;
use App\Models\Guardian;
use App\Models\Setting;
use App\Models\User;
use App\Services\Backup\BackupEncryptor;
use App\Services\MediaService;
use App\Services\Privacy\SchoolDataExporter;
use App\Services\Privacy\SchoolTables;
use App\Tenancy\CurrentSchool;
use App\Tenancy\SchoolScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

/**
 * The entries of an export's archive, read from the private disk (decrypted first when it is encrypted).
 *
 * @return array<string, string> entry name => contents
 */
function exportEntries(DataExport $export): array
{
    $disk = Storage::disk(MediaService::PRIVATE_DISK);
    $zipPath = $disk->path($export->path);
    if ($export->encrypted) {
        $zipPath = sys_get_temp_dir().'/export-test-'.uniqid().'.zip';
        app(BackupEncryptor::class)->decrypt($disk->path($export->path), $zipPath);
    }

    return zipEntries($zipPath);
}

function requestExport(User $admin, string $password = 'password'): TestResponse
{
    return test()->actingAs($admin)->post('/admin/settings/data-export', ['password' => $password]);
}

it('builds a ZIP with a CSV per school table, the school\'s files and a manifest, and nothing of another school', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    Storage::fake(MediaService::DISK);
    $admin = schoolAdmin(['email' => 'head@test.example']);
    $s = schoolStructure();
    $asha = makeStudent('Asha', $s['g5a'], $s['year'], 1, ['photo' => "schools/{$this->school->id}/students/asha.webp"]);
    $asha->forceFill(['app_pin' => Hash::make('135790')])->save();
    Storage::disk(MediaService::PRIVATE_DISK)->put("schools/{$this->school->id}/students/asha.webp", 'asha-photo');
    Storage::disk(MediaService::DISK)->put("schools/{$this->school->id}/logos/logo.png", 'logo');
    Setting::create(['key' => 'sparrow_token', 'value' => 'SPARROW-SECRET-TOKEN', 'group' => 'sms']);
    Setting::create(['key' => 'fees_esewa_secret_key', 'value' => 'ESEWA-SECRET-KEY', 'group' => 'fees']);
    $admin->forceFill(['two_factor_secret' => 'TWOFACTORSECRET', 'remember_token' => 'REMEMBERTOKEN123'])->save();

    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, function () use ($other) {
        $s = schoolStructure();
        makeStudent('Foreignstudent', $s['g5a'], $s['year'], 1);
        Guardian::create(['name' => 'Foreign Guardian', 'phone' => '9800000099']);
        Storage::disk(MediaService::PRIVATE_DISK)->put("schools/{$other->id}/students/foreign.webp", 'foreign-photo');
    });

    requestExport($admin)->assertRedirect(route('admin.data-export.index'))->assertSessionHas('success');

    $export = DataExport::sole();
    expect($export->status)->toBe(DataExport::READY)
        ->and($export->requested_by)->toBe($admin->id)
        ->and($export->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();

    $entries = exportEntries($export);
    $all = implode("\n", $entries);
    $manifest = json_decode($entries['manifest.json'], true);

    expect(array_keys($entries))->toContain('manifest.json', 'README.txt', 'files/private/students/asha.webp', 'files/public/logos/logo.png')
        ->and(array_keys($entries))->toContain(...array_map(fn ($t) => "tables/{$t}.csv", SchoolTables::exported()))
        ->and(array_keys($entries))->not->toContain('files/private/students/foreign.webp')
        ->and($entries['files/private/students/asha.webp'])->toBe('asha-photo')
        ->and($entries['tables/students.csv'])->toStartWith("\xEF\xBB\xBF")->toContain('Asha')
        ->and(str_getcsv(strtok(substr($entries['tables/students.csv'], 3), "\n"), escape: ''))->toContain('admission_no', 'app_pin_set_at')->not->toContain('app_pin')
        ->and(str_getcsv(strtok(substr($entries['tables/users.csv'], 3), "\n"), escape: ''))->toContain('email')->not->toContain('password', 'remember_token', 'two_factor_secret')
        ->and($all)->not->toContain('Foreignstudent')->not->toContain('Foreign Guardian')->not->toContain('foreign-photo')
        ->not->toContain('SPARROW-SECRET-TOKEN')->not->toContain('ESEWA-SECRET-KEY')->not->toContain('TWOFACTORSECRET')
        ->not->toContain('REMEMBERTOKEN123')->not->toContain($asha->fresh()->app_pin)->not->toContain($admin->fresh()->password)
        ->and($manifest['school']['id'])->toBe($this->school->id)
        ->and($manifest['tables']['students'])->toBe(1)
        ->and($manifest['files']['private']['count'])->toBe(1)
        ->and($manifest['app']['schema_version'])->not->toBeNull()
        ->and($manifest['readme'])->toHaveKey('tables/students.csv');
});

it('encrypts the stored archive when a backup key is set and decrypts it for the download', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    config(['backup.encryption_key' => base64_encode(random_bytes(32))]);
    $admin = schoolAdmin();
    $s = schoolStructure();
    makeStudent('Asha', $s['g5a'], $s['year'], 1);

    requestExport($admin);
    $export = DataExport::sole();
    $stored = Storage::disk(MediaService::PRIVATE_DISK)->path($export->path);

    expect($export->encrypted)->toBeTrue()
        ->and($export->path)->toEndWith('.zip.enc')
        ->and(app(BackupEncryptor::class)->isEncrypted($stored))->toBeTrue();

    $response = $this->get(app(SchoolDataExporter::class)->downloadUrl($export, console: false))->assertOk()->assertDownload('test-data-'.$export->finished_at->format('Ymd-His').'.zip');
    expect(zipEntries($response->baseResponse->getFile()->getPathname())['tables/students.csv'])->toContain('Asha');
});

it('lets only the admin who asked download the export, through a signed link, and logs the download', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $admin = schoolAdmin();
    requestExport($admin);
    $export = DataExport::sole();
    $url = app(SchoolDataExporter::class)->downloadUrl($export, console: false);

    $this->actingAs(schoolAdmin())->get($url)->assertForbidden();
    $this->actingAs($admin)->get("/admin/settings/data-export/{$export->id}/download")->assertForbidden();
    $this->actingAs($admin)->get($url)->assertOk();

    expect($export->fresh()->download_count)->toBe(1)
        ->and(AuditLog::where('action', 'school.data_export.downloaded')->where('user_id', $admin->id)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'school.data_export.requested')->where('user_id', $admin->id)->exists())->toBeTrue();
});

it('shows the download link only to the admin who asked', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $admin = schoolAdmin(['name' => 'Asking Admin']);
    requestExport($admin);

    $this->actingAs($admin)->get('/admin/settings/data-export')->assertOk()->assertSee('/download?expires=', false);
    $this->actingAs(schoolAdmin())->get('/admin/settings/data-export')->assertOk()
        ->assertDontSee('/download?expires=', false)->assertSee('Only Asking Admin can download it');
});

it('returns 404 for another school\'s export, even with a valid link', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $other = $this->makeSchool('other');
    $foreign = app(CurrentSchool::class)->run($other, fn () => DataExport::create(['requested_by' => null]));
    $url = app(SchoolDataExporter::class)->downloadUrl($foreign, console: false);

    $this->actingAs(schoolAdmin())->get($url)->assertNotFound();
});

it('asks for the admin\'s password before exporting', function () {
    requestExport(schoolAdmin(), 'wrong-password')->assertSessionHasErrors(['password' => 'That is not your current password.']);

    expect(DataExport::count())->toBe(0);
});

it('keeps other roles out of the data export', function () {
    $this->actingAs(teacher())->get('/admin/settings/data-export')->assertForbidden();
    $this->actingAs(editor())->post('/admin/settings/data-export', ['password' => 'password'])->assertForbidden();

    expect(DataExport::count())->toBe(0);
});

it('does not start a second export while one is being prepared', function () {
    DataExport::create(['requested_by' => null]);

    requestExport(schoolAdmin())->assertSessionHasErrors(['password' => 'An export is already being prepared. You will get an email when it is ready.']);

    expect(DataExport::count())->toBe(1);
});

it('emails the admin who asked a link to the download page', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    Mail::fake();
    $admin = schoolAdmin(['email' => 'head@test.example']);

    requestExport($admin);

    Mail::assertSent(DataExportReady::class, fn (DataExportReady $mail) => $mail->hasTo('head@test.example')
        && $mail->link === 'http://test.localhost/admin/settings/data-export');
});

it('does not let a platform support session download the school\'s data', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $admin = schoolAdmin();
    requestExport($admin);
    $export = DataExport::sole();
    auth()->logout();

    $this->actAsConsole();
    $link = $this->actingAs(platformOwner())->post('/schools/'.$this->school->id.'/support')->headers->get('Location');
    $this->actAsSchool($this->school);
    auth()->logout();
    $this->get(parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY))->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);

    $this->get(app(SchoolDataExporter::class)->downloadUrl($export, console: false))->assertForbidden();
});

it('deletes archives once they expire, and only those', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $admin = schoolAdmin();
    requestExport($admin);
    $export = DataExport::sole();
    $path = $export->path;

    $this->travel(6)->days();
    $this->artisan('data:prune-exports')->assertSuccessful();
    Storage::disk(MediaService::PRIVATE_DISK)->assertExists($path);

    $this->travel(2)->days();
    $this->artisan('data:prune-exports')->assertSuccessful();

    Storage::disk(MediaService::PRIVATE_DISK)->assertMissing($path);
    expect($export->fresh()->status)->toBe(DataExport::EXPIRED)->and($export->fresh()->path)->toBeNull();
    $this->actingAs($admin)->get(app(SchoolDataExporter::class)->downloadUrl($export->fresh(), console: false))->assertNotFound();
});

it('marks the export failed after the job\'s last attempt, so the page stops waiting', function () {
    $export = DataExport::create(['requested_by' => schoolAdmin()->id]);

    runAsWorker(new class($this->school->id, $export->id) extends BuildSchoolDataExport
    {
        public function handle(): void
        {
            $this->failed(new RuntimeException('Disk full'));
        }
    });

    expect($export->fresh()->only(['status', 'error']))->toBe(['status' => DataExport::FAILED, 'error' => 'Disk full']);
    $this->actingAs(schoolAdmin())->get('/admin/settings/data-export')->assertOk()->assertSee('Failed');
});

describe('console', function () {
    beforeEach(fn () => $this->actAsConsole());

    it('lets platform staff export a school and download it, and nobody else', function () {
        Storage::fake(MediaService::PRIVATE_DISK);
        Mail::fake();
        $owner = platformOwner(['email' => 'owner@platform.example']);

        $this->actingAs($owner)->post("/schools/{$this->school->id}/exports")->assertRedirect()->assertSessionHas('success');

        $export = DataExport::withoutGlobalScope(SchoolScope::class)->sole();
        $url = app(SchoolDataExporter::class)->downloadUrl($export, console: true);
        expect($export->status)->toBe(DataExport::READY)->and($export->school_id)->toBe($this->school->id);
        Mail::assertSent(DataExportReady::class, fn (DataExportReady $mail) => $mail->hasTo('owner@platform.example')
            && $mail->link === "http://admin.localhost/schools/{$this->school->id}#data-export");

        $this->actingAs(platformOwner())->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk()->assertDownload();
        $this->actingAs($owner)->get("/schools/{$this->school->id}")->assertOk()->assertSee('Data export')->assertSee('/download?expires=', false);
        expect(AuditLog::whereNull('school_id')->where('action', 'school.data_export.downloaded')->where('user_id', $owner->id)->exists())->toBeTrue();
    });

    it('returns 404 for an export through another school\'s address', function () {
        Storage::fake(MediaService::PRIVATE_DISK);
        $owner = platformOwner();
        $this->actingAs($owner)->post("/schools/{$this->school->id}/exports");
        $export = DataExport::withoutGlobalScope(SchoolScope::class)->sole();
        $other = $this->makeSchool('other');

        $path = app(SchoolDataExporter::class)->downloadUrl($export, console: true);
        $this->actingAs($owner)->get(str_replace("/schools/{$this->school->id}/", "/schools/{$other->id}/", $path))->assertForbidden();
        $this->actingAs($owner)->get(URL::temporarySignedRoute('console.schools.exports.download', now()->addMinutes(5), ['school' => $other->id, 'export' => $export->id], absolute: false))
            ->assertNotFound();
    });
});
