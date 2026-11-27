<?php

use App\Enums\AdmissionNumberFormat;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Services\Mobile\MobileAuthService;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\StudentImporter;
use App\Services\SchoolManagement\StudentService;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

const RANDOM_ADMISSION_NUMBER = '/^2083-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$/';

beforeEach(function () {
    $this->s = schoolStructure();
});

afterEach(function () {
    StudentService::createRandomCodesUsing(null);
});

function useAdmissionNumbers(AdmissionNumberFormat $format): void
{
    app(SettingsService::class)->set(['admission_number_format' => $format->value]);
}

it('starts a school created in the console on random admission numbers', function () {
    $this->actAsConsole();
    $plan = Plan::firstOrCreate(['key' => 'all'], ['name' => 'All', 'modules' => []]);

    $this->actingAs(platformOwner())->post('/schools', [
        'name' => 'Janata Secondary School', 'subdomain' => 'janata', 'plan_id' => $plan->id, 'status' => 'active',
        'admin_name' => 'Head Teacher', 'admin_email' => 'head@janata.example', 'admin_password' => 'StrongPass123',
    ])->assertSessionHasNoErrors();

    $format = app(CurrentSchool::class)->run(School::firstWhere('subdomain', 'janata'), fn () => app(StudentService::class)->admissionNumberFormat());
    expect($format)->toBe(AdmissionNumberFormat::Random);
});

it('keeps sequential numbers for a school that never chose a format', function () {
    app(SettingsService::class)->set(['admission_number_format' => null]);

    expect(makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1)->admission_no)->toBe('2083-0001')
        ->and(app(SettingsService::class)->get('admission_number_format'))->toBeNull();
});

it('gives a random number from the admission form', function () {
    useAdmissionNumbers(AdmissionNumberFormat::Random);

    $this->actingAs(schoolAdmin())->post('/admin/students', [
        'first_name' => 'Asha', 'last_name' => 'Testkumari', 'gender' => 'female', 'admitted_on_bs' => '2083-01-15',
    ])->assertSessionHasNoErrors();

    $student = Student::sole();
    expect($student->admission_no)->toMatch(RANDOM_ADMISSION_NUMBER)
        ->and($student->admission_year)->toBe(2083)
        ->and($student->admission_sequence)->toBeNull();
});

it('gives random numbers to imported rows without one and keeps the typed ones', function () {
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    $handle = fopen('php://temp', 'w+');
    fputcsv($handle, StudentImporter::COLUMNS);
    fputcsv($handle, array_map(fn ($c) => ['first_name' => 'Asha', 'last_name' => 'Testkumar', 'gender' => 'female', 'admitted_on_bs' => '2083-01-15'][$c] ?? '', StudentImporter::COLUMNS));
    fputcsv($handle, array_map(fn ($c) => ['admission_no' => 'OLD-17', 'first_name' => 'Bimal', 'last_name' => 'Testkumar', 'gender' => 'male'][$c] ?? '', StudentImporter::COLUMNS));
    rewind($handle);
    $file = UploadedFile::fake()->createWithContent('students.csv', stream_get_contents($handle));

    $this->actingAs(schoolAdmin())->post('/admin/students/import', ['file' => $file, 'academic_year_id' => $this->s['year']->id])->assertSessionHasNoErrors();

    expect(Student::firstWhere('first_name', 'Asha')->admission_no)->toMatch(RANDOM_ADMISSION_NUMBER)
        ->and(Student::firstWhere('first_name', 'Bimal')->admission_no)->toBe('OLD-17');
});

it('draws again when a random number is already used in the school, also by a removed student', function () {
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    $taken = makeStudent('Taken', $this->s['g5a'], $this->s['year'], 1, ['admission_no' => '2083-AAAAAA']);
    $taken->delete();
    $codes = ['AAAAAA', 'BBBBBB'];
    StudentService::createRandomCodesUsing(function () use (&$codes) {
        return array_shift($codes);
    });

    expect(makeStudent('Asha', $this->s['g5a'], $this->s['year'], 2)->admission_no)->toBe('2083-BBBBBB');
});

it('uses the same random number in two schools without a clash', function () {
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    StudentService::createRandomCodesUsing(fn () => 'CCCCCC');
    $other = $this->makeSchool('other');
    $foreign = app(CurrentSchool::class)->run($other, function () {
        useAdmissionNumbers(AdmissionNumberFormat::Random);
        $s = schoolStructure();

        return makeStudent('Foreignstudent', $s['g5a'], $s['year'], 1);
    });

    expect(makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1)->admission_no)->toBe('2083-CCCCCC')
        ->and($foreign->admission_no)->toBe('2083-CCCCCC');
});

it('never changes existing numbers when the format changes', function () {
    $first = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1);
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    $second = makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 2);
    useAdmissionNumbers(AdmissionNumberFormat::Sequential);
    $third = makeStudent('Chandra', $this->s['g5a'], $this->s['year'], 3);

    expect($first->fresh()->admission_no)->toBe('2083-0001')
        ->and($second->fresh()->admission_no)->toMatch(RANDOM_ADMISSION_NUMBER)
        ->and($third->admission_no)->toBe('2083-0002');
});

it('saves the format from the settings page', function () {
    $this->actingAs(schoolAdmin())->put('/admin/settings', [
        'school_name' => 'Test School', 'color_primary' => '#15365B', 'color_secondary' => '#2563EB', 'color_accent' => '#D6A84F',
        'date_display' => 'both', 'admission_number_format' => 'random',
    ])->assertSessionHasNoErrors();

    expect(app(StudentService::class)->admissionNumberFormat())->toBe(AdmissionNumberFormat::Random);
    $this->get('/admin/settings')->assertOk()->assertSee('Admission numbers for new students');
});

it('rejects an unknown format', function () {
    $this->actingAs(schoolAdmin())->put('/admin/settings', [
        'school_name' => 'Test School', 'color_primary' => '#15365B', 'color_secondary' => '#2563EB', 'color_accent' => '#D6A84F',
        'date_display' => 'both', 'admission_number_format' => 'guessable',
    ])->assertSessionHasErrors('admission_number_format');
});

it('makes random parts of six unambiguous characters with at least one letter', function () {
    $codes = collect(range(1, 500))->map(fn () => StudentService::randomCode());

    expect($codes->every(fn (string $code) => preg_match('/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$/', $code) && preg_match('/[A-Z]/', $code)))->toBeTrue();
});

it('reads random admission numbers as admission numbers when signing in to the app', function () {
    $numbers = collect(range(1, 300))->map(fn () => '2083-'.StudentService::randomCode());

    expect($numbers->map(fn (string $number) => MobileAuthService::loginType($number))->unique()->all())->toBe(['admission'])
        ->and(MobileAuthService::loginType('2083-K7M4QX'))->toBe('admission')
        ->and(MobileAuthService::loginType('2083-234567'))->toBe('admission');
});

it('signs a student in to the app with a random admission number', function () {
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    $student = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $student->forceFill(['app_pin' => Hash::make('135790')])->save();
    $this->actAsConsole();

    $this->postJson('/api/v1/auth/login', ['login' => $student->admission_no, 'secret' => '135790', 'school' => 'test'])
        ->assertOk()->assertJsonPath('data.accounts.0.name', 'Sita Testkumar');
});

it('finds a student by a random admission number in the public fee lookup', function () {
    app(ModuleManager::class)->override($this->school, 'fees', true);
    useAdmissionNumbers(AdmissionNumberFormat::Random);
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1, ['date_of_birth' => '2015-05-15']);

    $this->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])->assertRedirect(route('fees.pay.dues'));
});
