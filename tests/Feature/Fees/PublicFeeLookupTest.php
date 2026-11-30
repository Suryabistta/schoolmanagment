<?php

use App\Http\Controllers\Site\Fees\PayFeeController;
use App\Models\SchoolDomain;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\StudentService;
use Illuminate\Support\Facades\URL;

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

it('locks one IP out of an admission number after 10 failed lookups, even with the right details, while other IPs can still use it', function () {
    $student = lookupStudent();
    foreach (range(1, PayFeeController::MAX_FAILED_LOOKUPS) as $i) {
        $this->travel(61)->seconds(); // stay under the per-IP limit of 5 lookups a minute
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2010-01-01'])
            ->assertSessionHasErrors('admission_no');
    }
    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->post('/pay-fees', ['admission_no' => " {$student->admission_no} ", 'date_of_birth' => '2015-05-15'])
        ->assertSessionHasErrors(['admission_no' => 'Too many attempts. Please try again later or contact the school office.']);
    expect(session('fee_student_id'))->toBeNull();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])
        ->assertRedirect(route('fees.pay.dues'));
    expect(session('fee_student_id'))->toBe($student->id);
});

it('locks an admission number for every IP after 60 failed lookups from many IPs', function () {
    $student = lookupStudent();
    foreach (range(1, PayFeeController::MAX_FAILED_LOOKUPS_ALL_IPS) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.intdiv($i, 250).'.'.($i % 250 + 1)])
            ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2010-01-01']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
        ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])
        ->assertSessionHasErrors(['admission_no' => 'Too many attempts. Please try again later or contact the school office.']);

    expect(session('fee_student_id'))->toBeNull();
});

it('does not lock an admission number for other IPs after 10 failed lookups spread over several IPs', function () {
    $student = lookupStudent();
    foreach (range(1, PayFeeController::MAX_FAILED_LOOKUPS) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
            ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2010-01-01']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])
        ->assertRedirect(route('fees.pay.dues'));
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

it('opens the app\'s pay link after the school moved to its own domain, and refuses an edited one there', function () {
    $student = lookupStudent();
    $other = makeStudent('Bina', $student->currentEnrollment->section, $student->currentEnrollment->academicYear, 2);
    $link = URL::temporarySignedRoute('fees.pay.app', now()->addMinutes(30), ['student' => $student->id]); // made on http://test.localhost
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);
    $onPrimaryDomain = str_replace('//test.localhost/', '//test-school.edu.np/', $link);

    $this->get($link)->assertMovedPermanently()->assertRedirect($onPrimaryDomain);
    $this->get(str_replace('/app/'.$student->id, '/app/'.$other->id, $onPrimaryDomain))->assertForbidden();
    $this->get($onPrimaryDomain)->assertRedirectContains('/pay-fees/dues')->assertSessionHas('fee_student_id', $student->id);
});
