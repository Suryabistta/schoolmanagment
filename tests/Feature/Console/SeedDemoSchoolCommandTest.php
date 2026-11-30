<?php

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Guardian;
use App\Models\Mark;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Privacy\SchoolTables;
use App\Tenancy\CurrentSchool;
use Database\Seeders\DemoSchoolSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Rows each school-owned table holds for one school.
 *
 * @return array<string, int>
 */
function demoSchoolRowCounts(School $school): array
{
    return collect(SchoolTables::withSchoolColumn())
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('school_id', $school->id)->count()])
        ->all();
}

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00'); // Friday 11 Mangsir 2083
    $this->admin = schoolAdmin(['email' => 'admin@test.example']);
});

it('fills the school with classes, people, fees, results and attendance, prints the sign-ins and leaves other schools alone', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => SchoolClass::create(['name' => 'Grade 1', 'sort_order' => 3])->sections()->create(['name' => 'A']));
    $otherBefore = demoSchoolRowCounts($other);

    $this->artisan('demo:seed-school', ['subdomain' => 'test'])
        ->expectsOutputToContain('FICTIONAL')
        ->expectsOutputToContain('bishnu.dahal@test-demo.test')
        ->expectsOutputToContain(DemoSchoolSeeder::PASSWORD)
        ->expectsOutputToContain(DemoSchoolSeeder::PIN)
        ->assertSuccessful();

    $year = DemoSchoolSeeder::year();
    expect($year->is_current)->toBeTrue()
        ->and(SchoolClass::count())->toBe(13)
        ->and(Section::count())->toBe(16)
        ->and(Student::count())->toBe(192)
        ->and(Enrollment::where('academic_year_id', $year->id)->count())->toBe(192)
        ->and(StaffMember::count())->toBe(16)
        ->and(User::whereIn('role', [Role::Teacher->value, Role::Accountant->value])->where('must_change_password', false)->count())->toBe(14)
        ->and(User::where('role', Role::SchoolAdmin->value)->pluck('id')->all())->toBe([$this->admin->id])
        ->and(FeeInvoice::monthly()->where('bs_year', 2083)->where('bs_month', 7)->count())->toBe(192)
        ->and(FeeInvoice::monthly()->where('bs_year', 2083)->where('bs_month', 8)->count())->toBe(192)
        ->and(FeeInvoice::monthly()->where('bs_month', 7)->where('status', 'unpaid')->whereDate('due_on', '<', today())->exists())->toBeTrue()
        ->and(FeePayment::where('approval', 'pending')->count())->toBe(1)
        ->and(FeeDayClosing::count())->toBe(1)
        ->and(ExamTerm::published()->pluck('name')->all())->toBe(['First Terminal 2083'])
        ->and(Mark::count())->toBeGreaterThan(0)
        ->and(StudentAttendance::whereDate('date', '<=', today())->count())->toBe(192 * 15)
        ->and(TimetableSlot::count())->toBe(9 * 7 * 6);
    expect(demoSchoolRowCounts($other))->toBe($otherBefore);
});

it('adds nothing when it runs a second time', function () {
    $this->artisan('demo:seed-school', ['subdomain' => 'test'])->assertSuccessful();
    $afterFirstRun = demoSchoolRowCounts($this->school);

    $this->artisan('demo:seed-school', ['subdomain' => 'test'])->assertSuccessful();

    expect(demoSchoolRowCounts($this->school))->toBe($afterFirstRun);
});

it('refuses to run on production without --force and changes nothing', function () {
    app()->detectEnvironment(fn () => 'production');
    $before = demoSchoolRowCounts($this->school);

    $this->artisan('demo:seed-school', ['subdomain' => 'test'])
        ->expectsOutputToContain('FICTIONAL')
        ->expectsOutputToContain('production server')
        ->assertFailed();

    expect(demoSchoolRowCounts($this->school))->toBe($before);
});

it('refuses a subdomain that no school uses', function () {
    $this->artisan('demo:seed-school', ['subdomain' => 'nope'])
        ->expectsOutputToContain('No school uses the subdomain')
        ->assertFailed();
});

it('stops before adding anything when the school has no active admin', function () {
    $this->admin->forceFill(['is_active' => false])->save();

    $this->artisan('demo:seed-school', ['subdomain' => 'test'])
        ->expectsOutputToContain('no active school admin')
        ->assertFailed();

    expect(Student::count())->toBe(0)->and(StaffMember::count())->toBe(0);
});

it('lets a demo parent, teacher and student sign in to the mobile app', function () {
    $this->artisan('demo:seed-school', ['subdomain' => 'test'])->assertSuccessful();
    $parentPhone = Guardian::whereNotNull('app_pin')->orderBy('id')->value('phone');
    $admissionNo = DemoSchoolSeeder::studentsWithApp()->first()->admission_no;
    $this->actAsConsole();

    $this->postJson('/api/v1/auth/login', ['login' => $parentPhone, 'secret' => DemoSchoolSeeder::PIN])
        ->assertOk()
        ->assertJsonPath('data.accounts.0.role', 'guardian')
        ->assertJsonPath('data.accounts.0.school.code', 'test');
    app('auth')->forgetGuards();

    $this->postJson('/api/v1/auth/login', ['login' => 'bishnu.dahal@test-demo.test', 'secret' => DemoSchoolSeeder::PASSWORD])
        ->assertOk()
        ->assertJsonPath('data.accounts.0.role', 'teacher')
        ->assertJsonPath('data.accounts.0.name', 'Bishnu Prasad Dahal');
    app('auth')->forgetGuards();

    $this->postJson('/api/v1/auth/login', ['login' => $admissionNo, 'secret' => DemoSchoolSeeder::PIN, 'school' => 'test'])
        ->assertOk()
        ->assertJsonPath('data.accounts.0.role', 'student');
});
