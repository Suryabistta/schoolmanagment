<?php

use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\DataExport;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\PurgedSchool;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Models\SchoolInvoice;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\MediaService;
use App\Services\ModuleManager;
use App\Services\Privacy\SchoolTables;
use App\Services\SchoolManagement\StudentService;
use App\Tenancy\CurrentSchool;
use App\Tenancy\HostResolver;
use App\Tenancy\SchoolScope;
use App\Tenancy\UserScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * Fills a school with a cross-section of its data: structure, students with guardians, attendance, an
 * invoice, a chat, a staff account with an app token, a custom domain, a module override, a platform
 * invoice and files on both disks.
 */
function populateSchool(School $school): void
{
    app(CurrentSchool::class)->run($school, function () use ($school) {
        $s = schoolStructure();
        $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
        makeStudent('Bimal', $s['g5b'], $s['year'], 1);
        app(StudentService::class)->syncGuardians($student, [['name' => 'Sample Mother', 'phone' => '9800000002', 'relation' => 'mother']]);
        $enrollment = $student->currentEnrollment;
        StudentAttendance::create(['enrollment_id' => $enrollment->id, 'section_id' => $s['g5a']->id, 'academic_year_id' => $s['year']->id, 'date' => '2026-11-20', 'status' => 'present']);
        FeeInvoice::create([
            'student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'academic_year_id' => $s['year']->id,
            'invoice_no' => 'INV-'.$school->id, 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2027-01-15',
            'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => 'unpaid',
        ]);
        $teacher = teacher(['email' => "teacher{$school->id}@test.example"]);
        $teacher->createToken('mobile');
        $conversation = Conversation::create(['student_id' => $student->id, 'guardian_id' => Guardian::first()->id, 'user_id' => $teacher->id]);
        ConversationMessage::create(['conversation_id' => $conversation->id, 'sender' => 'guardian', 'body' => 'Namaste']);
        Storage::disk(MediaService::DISK)->put("schools/{$school->id}/logos/logo.png", 'logo');
        Storage::disk(MediaService::PRIVATE_DISK)->put("schools/{$school->id}/students/asha.webp", 'photo');
    });
    SchoolDomain::create(['school_id' => $school->id, 'domain' => "www.{$school->subdomain}.edu.np", 'verified_at' => now()]);
    app(ModuleManager::class)->override($school, 'library', false);
    SchoolInvoice::create([
        'school_id' => $school->id, 'invoice_no' => 'PLAT-'.$school->id, 'description' => 'Plan', 'period_start' => '2026-04-14',
        'period_end' => '2027-04-13', 'amount' => 1000000, 'issued_on' => '2026-04-14', 'due_on' => '2026-05-14',
    ]);
}

/** @return array<string, int> rows per school_id table for a school */
function rowCounts(School $school): array
{
    return collect(SchoolTables::withSchoolColumn())->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('school_id', $school->id)->count()])->all();
}

function closeSchool(School $school, array $data = []): TestResponse
{
    return test()->post("/schools/{$school->id}/close", ['confirm_name' => $school->name, 'grace_days' => 30, ...$data]);
}

beforeEach(function () {
    $this->owner = platformOwner(['name' => 'Platform Owner']);
});

it('closes a school only when its name is typed exactly', function () {
    $this->actAsConsole();

    $this->actingAs($this->owner)->post("/schools/{$this->school->id}/close", ['confirm_name' => 'test school', 'grace_days' => 30])
        ->assertSessionHasErrorsIn('close', ['confirm_name' => 'Type the school\'s name exactly as shown to confirm.']);

    expect($this->school->fresh()->status)->toBe(SchoolStatus::Active);
});

it('closes a school: offline everywhere, everyone signed out, a final export made and the purge scheduled', function () {
    Storage::fake(MediaService::PRIVATE_DISK);
    $this->freezeTime();
    $admin = schoolAdmin(['remember_token' => 'remember-me']);
    $admin->createToken('mobile');
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    $student->createToken('mobile');
    $this->actAsConsole();

    $this->actingAs($this->owner)->post("/schools/{$this->school->id}/close", ['confirm_name' => 'Test School', 'grace_days' => 45, 'reason' => 'Moved to another system'])
        ->assertRedirect(route('console.schools.show', $this->school))->assertSessionHas('success');

    $school = $this->school->fresh();
    expect($school->status)->toBe(SchoolStatus::Closed)
        ->and($school->closed_by)->toBe($this->owner->id)
        ->and($school->close_reason)->toBe('Moved to another system')
        ->and($school->purge_after->toDateTimeString())->toBe(now()->addDays(45)->toDateTimeString())
        ->and(DB::table('personal_access_tokens')->count())->toBe(0)
        ->and($admin->fresh()->remember_token)->toBeNull()
        ->and(AuditLog::whereNull('school_id')->where('action', 'school.closed')->where('auditable_id', $school->id)->exists())->toBeTrue();

    $export = DataExport::withoutGlobalScope(SchoolScope::class)->sole();
    expect($export->reason)->toBe(DataExport::REASON_CLOSURE)
        ->and($export->requested_by)->toBe($this->owner->id)
        ->and($export->status)->toBe(DataExport::READY);

    $this->actingAs($this->owner)->get("/schools/{$this->school->id}")->assertOk()
        ->assertSee('This school is closed')->assertSee('Moved to another system')->assertSee('Reopen school');
});

it('shows a closed page on the website and admin, and 503 on the API, once closed', function () {
    $this->school->forceFill(['status' => SchoolStatus::Closed, 'closed_at' => now(), 'purge_after' => now()->addDays(30)])->save();
    HostResolver::forget('test.localhost');

    $this->get('/')->assertStatus(410)->assertSee('This school has closed its account');
    $this->get('/admin/login')->assertStatus(410);
    $this->getJson('/api/v1/home')->assertStatus(503)->assertJsonPath('school_status', 'closed');
    $this->actAsConsole();
    $this->getJson('/api/v1/schools')->assertOk()->assertJsonMissing(['code' => 'test']);
});

it('reopens a closed school during its grace period, so it is not purged', function () {
    $this->actAsConsole();
    $this->actingAs($this->owner);
    closeSchool($this->school);

    $this->delete("/schools/{$this->school->id}/close")->assertRedirect()->assertSessionHas('success');

    $school = $this->school->fresh();
    expect($school->status)->toBe(SchoolStatus::Active)->and($school->purge_after)->toBeNull();
    $this->travel(31)->days();
    $this->artisan('schools:purge-closed')->assertSuccessful();
    expect(School::find($school->id))->not->toBeNull();
    $this->actAsSchool($school);
    $this->get('/')->assertOk();
});

it('does not let the edit form close or reopen a school', function () {
    $this->actAsConsole();
    $payload = ['name' => 'Test School', 'subdomain' => 'test', 'plan_id' => $this->school->plan_id];

    $this->actingAs($this->owner)->put("/schools/{$this->school->id}", [...$payload, 'status' => 'closed'])->assertSessionHasErrors('status');
    closeSchool($this->school);
    $this->put("/schools/{$this->school->id}", [...$payload, 'status' => 'active'])->assertSessionHasErrors('status');
    $this->get("/schools/{$this->school->id}/edit")->assertOk()->assertSee('Closed schools are reopened from the school&#039;s page.', false);

    expect($this->school->fresh()->status)->toBe(SchoolStatus::Closed);
});

it('previews a purge without deleting anything', function () {
    populateSchool($this->school);
    $before = rowCounts($this->school);
    $this->actAsConsole();
    $this->actingAs($this->owner);
    closeSchool($this->school);

    $this->artisan('schools:purge-closed', ['--dry-run' => true, '--school' => 'test'])
        ->expectsOutputToContain('would delete')
        ->expectsOutputToContain('Dry run: nothing was deleted.')
        ->assertSuccessful();

    expect(School::find($this->school->id))->not->toBeNull()
        ->and(rowCounts($this->school)['students'])->toBe($before['students']);
});

it('purges a closed school once its grace period is over and leaves other schools untouched', function () {
    Storage::fake(MediaService::DISK);
    Storage::fake(MediaService::PRIVATE_DISK);
    populateSchool($this->school);
    $other = $this->makeSchool('other');
    populateSchool($other);
    $otherBefore = rowCounts($other);
    $otherUsers = User::withoutGlobalScope(UserScope::class)->where('school_id', $other->id)->count();
    $this->actAsConsole();
    $this->actingAs($this->owner);
    closeSchool($this->school, ['grace_days' => 10]);
    $schoolId = $this->school->id;

    $this->travel(9)->days();
    $this->artisan('schools:purge-closed')->expectsOutputToContain('No closed school is due')->assertSuccessful();
    expect(School::find($schoolId))->not->toBeNull();

    $this->travel(2)->days();
    $this->artisan('schools:purge-closed')->expectsOutputToContain('Purged Test School')->assertSuccessful();

    expect(School::withTrashed()->find($schoolId))->toBeNull()
        ->and(array_filter(rowCounts($this->school)))->toBe([])
        ->and(rowCounts($other))->toBe($otherBefore)
        ->and(User::withoutGlobalScope(UserScope::class)->where('school_id', $other->id)->count())->toBe($otherUsers)
        ->and(DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())->count())->toBe(1);
    Storage::disk(MediaService::DISK)->assertMissing("schools/{$schoolId}/logos/logo.png");
    Storage::disk(MediaService::PRIVATE_DISK)->assertMissing("schools/{$schoolId}/students/asha.webp");
    Storage::disk(MediaService::PRIVATE_DISK)->assertExists("schools/{$other->id}/students/asha.webp");
    expect(Storage::disk(MediaService::PRIVATE_DISK)->allFiles("exports/{$schoolId}"))->toBe([]);

    $record = PurgedSchool::sole();
    expect($record->former_school_id)->toBe($schoolId)
        ->and($record->name)->toBe('Test School')
        ->and($record->closed_by)->toBe($this->owner->id)
        ->and($record->row_counts['students'])->toBe(2)
        ->and($record->file_counts['public'])->toBe(1)
        ->and(AuditLog::whereNull('school_id')->where('action', 'school.purged')->where('auditable_id', $schoolId)->exists())->toBeTrue();

    $this->actAsSchool($other);
    expect(Student::count())->toBe(2);
    $this->get('http://test.localhost/')->assertNotFound();
});
