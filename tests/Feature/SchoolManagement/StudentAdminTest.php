<?php

use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\SchoolManagement\StudentService;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->actingAs(schoolAdmin());
    $this->s = schoolStructure();
});

function admission(array $overrides = []): array
{
    return [
        'first_name' => 'Asha', 'last_name' => 'Testkumari', 'name_np' => 'आशा', 'gender' => 'female',
        'date_of_birth_bs' => '2073-05-10', 'admitted_on_bs' => '2083-01-15', 'address' => 'Ward 1, Example Municipality',
        'guardians' => [
            ['name' => 'Sample Father', 'phone' => '+977-9800000001', 'relation' => 'father'],
            ['name' => 'Sample Mother', 'phone' => '9800000002', 'relation' => 'mother', 'occupation' => 'Teacher'],
            ['name' => '', 'phone' => '', 'relation' => ''],
        ],
        'primary_guardian' => 1,
        ...$overrides,
    ];
}

it('admits a student with BS dates, a generated admission number, guardians and a class place', function () {
    Storage::fake('local');
    $this->get('/admin/students/create')->assertOk()->assertSee('Grade 5 – A');

    $response = $this->post('/admin/students', admission([
        'academic_year_id' => $this->s['year']->id, 'section_id' => $this->s['g5b']->id, 'roll_no' => 7,
        'photo' => UploadedFile::fake()->image('p.jpg', 300, 400),
    ]))->assertSessionHasNoErrors();

    $student = Student::firstWhere('first_name', 'Asha');
    $response->assertRedirect("/admin/students/{$student->id}");
    expect($student->admission_no)->toBe('2083-0001')
        ->and($student->admitted_on->toDateString())->toBe('2026-04-28') // 15 Baisakh 2083
        ->and(NepaliDate::bs($student->date_of_birth, 'Y-m-d'))->toBe('2073-05-10')
        ->and($student->photo)->not->toBeNull();

    $enrollment = Enrollment::firstWhere('student_id', $student->id);
    expect($enrollment->section_id)->toBe($this->s['g5b']->id)
        ->and($enrollment->school_class_id)->toBe($this->s['g5']->id)
        ->and($enrollment->roll_no)->toBe(7);

    $guardians = $student->guardians()->get();
    expect($guardians)->toHaveCount(2)
        ->and($guardians->first()->name)->toBe('Sample Mother') // primary first
        ->and($guardians->firstWhere('name', 'Sample Father')->phone)->toBe('9800000001');

    $this->get("/admin/students/{$student->id}")->assertOk()
        ->assertSee('2083-0001')->assertSee('Sample Mother')->assertSee('Grade 5 – B')->assertSee('Ward 1');

    // Second admission gets the next number; personal values never go into the audit log.
    $this->post('/admin/students', admission(['first_name' => 'Bimal', 'gender' => 'male', 'guardians' => []]))->assertSessionHasNoErrors();
    expect(Student::firstWhere('first_name', 'Bimal')->admission_no)->toBe('2083-0002');
    expect(AuditLog::where('action', 'student.created')->get()->pluck('changes')->toJson())->not->toContain('Ward 1');
});

it('validates admissions', function () {
    makeStudent('Existing', $this->s['g5a'], $this->s['year'], 3, ['admission_no' => 'ADM-1']);

    $this->post('/admin/students', [
        'admission_no' => 'ADM-1', 'first_name' => '', 'last_name' => '', 'gender' => 'robot',
        'date_of_birth_bs' => '2099-99-99', 'admitted_on' => '',
        'guardians' => [['name' => 'No Phone', 'phone' => '', 'relation' => 'father'], ['name' => 'Bad', 'phone' => '12345', 'relation' => 'uncle']],
        'academic_year_id' => $this->s['year']->id, 'section_id' => $this->s['g5a']->id, 'roll_no' => 3,
    ])->assertSessionHasErrors([
        'admission_no', 'first_name', 'last_name', 'gender', 'date_of_birth', 'admitted_on',
        'guardians.0.phone', 'guardians.1.phone', 'guardians.1.relation', 'roll_no',
    ]);
    expect(Student::count())->toBe(1);
});

it('rejects a section or year from another school', function () {
    $other = $this->makeSchool('other');
    $foreign = app(CurrentSchool::class)->run($other, fn () => schoolStructure());

    $this->post('/admin/students', admission(['academic_year_id' => $foreign['year']->id, 'section_id' => $foreign['g5a']->id]))
        ->assertSessionHasErrors(['academic_year_id', 'section_id']);
});

it('edits a student and their guardians, removing orphaned guardians', function () {
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    app(StudentService::class)->syncGuardians($student, [['name' => 'Old Guardian', 'phone' => '9800000009', 'relation' => 'guardian']]);

    $this->get("/admin/students/{$student->id}/edit")->assertOk()->assertSee('Old Guardian');
    $this->put("/admin/students/{$student->id}", admission([
        'first_name' => 'Asha Maya', 'status' => 'left', 'admission_no' => '',
        'guardians' => [['name' => 'New Guardian', 'phone' => '9811111111', 'relation' => 'mother']], 'primary_guardian' => 0,
    ]))->assertSessionHasNoErrors();

    $student->refresh();
    expect($student->first_name)->toBe('Asha Maya')
        ->and($student->status->value)->toBe('left')
        ->and($student->admission_no)->toBe('2083-0001') // blank keeps the number
        ->and($student->guardians()->pluck('name')->all())->toBe(['New Guardian'])
        ->and(Guardian::where('name', 'Old Guardian')->exists())->toBeFalse();
});

it('signs a guardian out of the app when they are removed from their only child', function () {
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    app(StudentService::class)->syncGuardians($student, [['name' => 'Old Guardian', 'phone' => '9800000009', 'relation' => 'guardian']]);
    $guardian = Guardian::firstWhere('phone', '9800000009');
    $guardian->createToken('mobile', ['portal']);

    $this->put("/admin/students/{$student->id}", admission([
        'status' => 'active', 'guardians' => [['name' => 'New Guardian', 'phone' => '9811111111', 'relation' => 'mother']], 'primary_guardian' => 0,
    ]))->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_type' => $guardian->getMorphClass(), 'tokenable_id' => $guardian->id]);
});

it('shares a guardian between siblings by phone', function () {
    $this->post('/admin/students', admission())->assertSessionHasNoErrors();
    $this->post('/admin/students', admission(['first_name' => 'Sibling']))->assertSessionHasNoErrors();

    expect(Guardian::count())->toBe(2)
        ->and(Guardian::firstWhere('phone', '9800000002')->students()->count())->toBe(2);
});

it('changes a student\'s placement and checks roll numbers', function () {
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1);
    makeStudent('Bina', $this->s['g5b'], $this->s['year'], 2);

    $this->put("/admin/students/{$student->id}/enrollment", ['academic_year_id' => $this->s['year']->id, 'section_id' => $this->s['g5b']->id, 'roll_no' => 2])
        ->assertSessionHasErrors('roll_no');
    $this->put("/admin/students/{$student->id}/enrollment", ['academic_year_id' => $this->s['year']->id, 'section_id' => $this->s['g5b']->id, 'roll_no' => 1])
        ->assertSessionHasNoErrors();
    // Same roll for the student itself is fine.
    $this->put("/admin/students/{$student->id}/enrollment", ['academic_year_id' => $this->s['year']->id, 'section_id' => $this->s['g5b']->id, 'roll_no' => 1])
        ->assertSessionHasNoErrors();

    expect($student->enrollments()->count())->toBe(1)
        ->and($student->enrollments()->first()->section_id)->toBe($this->s['g5b']->id);
});

it('lists, filters and searches students', function () {
    makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    makeStudent('Bimal', $this->s['g6a'], $this->s['year']);
    makeStudent('Chandra', $this->s['g6b'], $this->s['year'], null, ['status' => 'left']);

    $this->get('/admin/students')->assertOk()->assertSee('Asha')->assertSee('Bimal')->assertSee('Chandra')->assertSee('Grade 6 – B');
    $this->get("/admin/students?class={$this->s['g6']->id}")->assertDontSee('Asha')->assertSee('Bimal')->assertSee('Chandra');
    $this->get("/admin/students?section={$this->s['g6b']->id}")->assertDontSee('Bimal')->assertSee('Chandra');
    $this->get('/admin/students?status=left')->assertDontSee('Asha')->assertSee('Chandra');
    $this->get('/admin/students?q=bim')->assertSee('Bimal')->assertDontSee('Asha');
});

it('lists a section by roll number, students without one last', function () {
    makeStudent('Asha', $this->s['g5a'], $this->s['year'], 3);
    makeStudent('Bimal', $this->s['g5a'], $this->s['year']);
    makeStudent('Chandra', $this->s['g5a'], $this->s['year'], 1);

    $this->get("/admin/students?section={$this->s['g5a']->id}")->assertOk()->assertSeeInOrder(['Chandra', 'Asha', 'Bimal']);
    $this->get('/admin/students')->assertOk()->assertSeeInOrder(['Asha', 'Bimal', 'Chandra']);
});

it('archives a student without losing class history', function () {
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);

    $this->delete("/admin/students/{$student->id}")->assertRedirect('/admin/students');
    expect(Student::find($student->id))->toBeNull()
        ->and(Student::withTrashed()->find($student->id))->not->toBeNull()
        ->and(Enrollment::where('student_id', $student->id)->exists())->toBeTrue();
    $this->get("/admin/students/{$student->id}")->assertNotFound();
});
