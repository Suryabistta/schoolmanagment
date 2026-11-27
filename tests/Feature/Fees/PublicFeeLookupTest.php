<?php

use App\Http\Controllers\Site\Fees\PayFeeController;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\StudentService;

beforeEach(function () {
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha, born 15 May 2015, whose father's phone is 9841234567. */
function lookupStudent(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1, ['date_of_birth' => '2015-05-15']);
    app(StudentService::class)->syncGuardians($student, [['name' => 'Ram Testkumar', 'phone' => '9841234567', 'relation' => 'father']]);

    return $student;
}

it('gives one generic message for every failed lookup', function (Closure $form) {
    $student = lookupStudent();

    $this->post('/pay-fees', $form($student))
        ->assertSessionHasErrors(['admission_no' => 'We could not find a student with these details. Check the admission number and the date of birth or guardian phone.'])
        ->assertSessionDoesntHaveErrors('date_of_birth');

    expect(session('fee_student_id'))->toBeNull();
})->with([
    'unknown admission number' => fn (Student $s) => ['admission_no' => 'NO-SUCH-NUMBER', 'date_of_birth' => '2015-05-15'],
    'wrong date of birth' => fn (Student $s) => ['admission_no' => $s->admission_no, 'date_of_birth' => '2010-01-01'],
    'wrong guardian phone' => fn (Student $s) => ['admission_no' => $s->admission_no, 'phone' => '9800000000'],
]);

it('locks an admission number after 10 failed lookups, from any IP, even with the right details', function () {
    $student = lookupStudent();
    foreach (range(1, PayFeeController::MAX_FAILED_LOOKUPS) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
            ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2010-01-01']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/pay-fees', ['admission_no' => " {$student->admission_no} ", 'date_of_birth' => '2015-05-15'])
        ->assertSessionHasErrors(['admission_no' => 'Too many attempts. Please try again later or contact the school office.']);

    expect(session('fee_student_id'))->toBeNull();
});

it('finds the student by a guardian phone typed with the +977 prefix', function () {
    $student = lookupStudent();

    $this->post('/pay-fees', ['admission_no' => $student->admission_no, 'phone' => '+977-984-1234567'])
        ->assertRedirect(route('fees.pay.dues'));

    expect(session('fee_student_id'))->toBe($student->id);
});

it('starts a new session id on a successful lookup', function () {
    $student = lookupStudent();
    $this->get('/pay-fees');
    $before = session()->getId();

    $this->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])->assertRedirect(route('fees.pay.dues'));

    expect(session()->getId())->not->toBe($before);
});

it('forgets the looked-up student after 30 minutes without activity', function () {
    $student = lookupStudent();
    $this->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15']);
    $this->travel(PayFeeController::IDLE_MINUTES + 1)->minutes();

    $this->get('/pay-fees/dues')->assertRedirect(route('fees.pay.show'));

    expect(session('fee_student_id'))->toBeNull();
    $this->get('/pay-fees')->assertOk()->assertSee('For your security, please look up the student again.');
});

it('keeps the looked-up student while the payer keeps using the pages', function () {
    $student = lookupStudent();
    $this->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15']);
    $this->travel(20)->minutes();
    $this->get('/pay-fees/dues')->assertOk();
    $this->travel(20)->minutes();

    $this->get('/pay-fees/dues')->assertOk()->assertSee('Asha');
});
