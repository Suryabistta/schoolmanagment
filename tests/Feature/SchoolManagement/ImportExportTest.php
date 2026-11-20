<?php

use App\Models\Enrollment;
use App\Models\Student;
use App\Services\SchoolManagement\StudentImporter;
use App\Services\SchoolManagement\StudentService;
use App\Support\Csv;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->actingAs(schoolAdmin());
    $this->s = schoolStructure();
});

function csvUpload(array $rows, ?array $header = null): UploadedFile
{
    $header ??= StudentImporter::COLUMNS;
    $handle = fopen('php://temp', 'w+');
    fputcsv($handle, $header);
    foreach ($rows as $row) {
        fputcsv($handle, array_map(fn ($h) => $row[$h] ?? '', $header));
    }
    rewind($handle);

    return UploadedFile::fake()->createWithContent('students.csv', "\xEF\xBB\xBF".stream_get_contents($handle));
}

it('exports the filtered list as CSV with BS dates and guards formulas', function () {
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 4, ['date_of_birth' => '2016-08-26', 'address' => '=HYPERLINK("x")']);
    app(StudentService::class)->syncGuardians($student, [['name' => 'Sample Mother', 'phone' => '9800000002', 'relation' => 'mother']]);
    makeStudent('Bimal', $this->s['g6a'], $this->s['year']);

    $response = $this->get("/admin/students/export?class={$this->s['g5']->id}")->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('admission_no,first_name')
        ->toContain('2083-0001,Asha,Testkumar')
        ->toContain('2073-05-10') // date of birth in BS
        ->toContain('"Grade 5",A,4')
        ->toContain('"Sample Mother",mother,9800000002')
        ->toContain("'=HYPERLINK")
        ->not->toContain('Bimal');
    $this->assertDatabaseHas('audit_logs', ['action' => 'students.exported']);
});

it('serves an import template', function () {
    $this->get('/admin/students/import')->assertOk()->assertSee('Download template');
    $csv = $this->get('/admin/students/import?template=1')->assertOk()->streamedContent();
    expect($csv)->toContain(implode(',', StudentImporter::COLUMNS));
});

it('imports students with placements, guardians and BS dates', function () {
    $file = csvUpload([
        ['first_name' => 'Asha', 'last_name' => 'Testkumari', 'gender' => 'Female', 'date_of_birth_bs' => '2073-05-10', 'admitted_on_bs' => '2083-01-01',
            'class' => 'grade 5', 'section' => 'b', 'roll_no' => '3', 'primary_guardian' => 'Sample Mother', 'guardian_relation' => 'mother', 'guardian_phone' => '+9779800000002'],
        ['admission_no' => 'OLD-17', 'first_name' => 'Bimal', 'last_name' => 'Testkumar', 'name_np' => 'बिमल', 'gender' => 'male', 'date_of_birth' => '2015-01-10', 'class' => 'Grade 6'],
        ['first_name' => 'Chandra', 'last_name' => 'Testkumar', 'gender' => 'other'],
    ]);

    $this->post('/admin/students/import', ['file' => $file, 'academic_year_id' => $this->s['year']->id])
        ->assertRedirect()->assertSessionHas('success', 'Imported 3 students.');

    $asha = Student::firstWhere('first_name', 'Asha');
    expect($asha->admission_no)->toBe('2083-0001')
        ->and($asha->admitted_on->toDateString())->toBe('2026-04-14')
        ->and($asha->guardians()->first()->phone)->toBe('9800000002');
    expect(Enrollment::firstWhere('student_id', $asha->id))->section_id->toBe($this->s['g5b']->id)->roll_no->toBe(3);

    $bimal = Student::firstWhere('first_name', 'Bimal');
    expect($bimal->admission_no)->toBe('OLD-17')->and($bimal->name_np)->toBe('बिमल')
        ->and(Enrollment::firstWhere('student_id', $bimal->id)->section_id)->toBe($this->s['g6a']->id); // first section
    expect(Enrollment::where('student_id', Student::firstWhere('first_name', 'Chandra')->id)->exists())->toBeFalse();
});

it('imports nothing when any row is invalid, and reports every problem', function () {
    makeStudent('Existing', $this->s['g5a'], $this->s['year'], 1, ['admission_no' => 'DUP-1']);
    $file = csvUpload([
        ['first_name' => 'Good', 'last_name' => 'Row', 'gender' => 'female'],
        ['admission_no' => 'DUP-1', 'first_name' => '', 'last_name' => 'Row', 'gender' => 'robot'],
        ['first_name' => 'Bad', 'last_name' => 'Dates', 'gender' => 'male', 'date_of_birth_bs' => '2073-15-40', 'class' => 'Grade 99'],
        ['first_name' => 'Bad', 'last_name' => 'Roll', 'gender' => 'male', 'class' => 'Grade 5', 'section' => 'A', 'roll_no' => '1',
            'primary_guardian' => 'Someone', 'guardian_phone' => '123', 'guardian_relation' => 'uncle'],
    ]);

    $this->post('/admin/students/import', ['file' => $file, 'academic_year_id' => $this->s['year']->id])
        ->assertRedirect()->assertSessionHas('error');
    $errors = collect(session('import_errors'))->join("\n");

    expect($errors)->toContain('Row 3: admission number DUP-1 is already used')
        ->toContain('Row 3: The first name field is required')
        ->toContain('Row 4: date_of_birth_bs "2073-15-40" is not a valid BS date')
        ->toContain('Row 4: class "Grade 99" does not exist')
        ->toContain('Row 5: roll number 1 is already taken')
        ->toContain('Row 5: guardian phone "123"')
        ->toContain('Row 5: guardian relation must be one of')
        ->not->toContain('Row 2');
    expect(Student::count())->toBe(1);

    $this->get('/admin/students/import')->assertSee('Problems found');
});

it('rejects files that are not CSV or lack required columns', function () {
    $this->post('/admin/students/import', ['file' => UploadedFile::fake()->image('x.png')])->assertSessionHasErrors('file');
    $this->post('/admin/students/import', ['file' => csvUpload([['name' => 'x']], ['name'])])->assertSessionHas('import_errors');
    $this->post('/admin/students/import', ['file' => csvUpload([])])->assertSessionHas('import_errors');
    expect(Student::count())->toBe(0);
});

it('round-trips an export through the importer', function () {
    makeStudent('Asha', $this->s['g5a'], $this->s['year'], 2, ['name_np' => 'आशा', 'date_of_birth' => '2016-08-26']);
    $csv = $this->get('/admin/students/export')->streamedContent();

    // Import into a fresh school with the same class names.
    $this->actAsSchool($other = $this->makeSchool('fresh'));
    $this->actingAs(schoolAdmin());
    $s = schoolStructure();
    $path = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($path, $csv);
    expect(Csv::read($path)[0]['class'])->toBe('Grade 5');

    $this->post('/admin/students/import', ['file' => new UploadedFile($path, 'export.csv', 'text/csv', null, true), 'academic_year_id' => $s['year']->id])
        ->assertSessionHas('success', 'Imported 1 students.');
    $copy = Student::first();
    expect($copy->admission_no)->toBe('2083-0001')->and($copy->name_np)->toBe('आशा')
        ->and($copy->date_of_birth->toDateString())->toBe('2016-08-26')
        ->and($copy->enrollments()->first()->roll_no)->toBe(2);
});
