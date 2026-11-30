<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Role;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha with an unpaid Rs 5,000 invoice due next year (no late fine). */
function cashBookStudent(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2027-01-15',
        'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);

    return $student;
}

function collectCash(User $by, Student $student, string $rupees, string $paidOn): TestResponse
{
    return test()->actingAs($by)->post("/admin/fees/collect/{$student->id}", ['amount' => $rupees, 'method' => 'cash', 'paid_on' => $paidOn]);
}

function handOver(User $admin, User $collector, string $day): TestResponse
{
    return test()->actingAs($admin)->post('/admin/fees/reports/cash-book/hand-over', ['user_id' => $collector->id, 'closed_on' => $day]);
}

/** The accountant took Rs 1,000 on 26 Nov 2026 and the admin confirmed the hand-over that evening; now it is the next morning. */
function handedOverDay(): array
{
    $student = cashBookStudent();
    $accountant = accountant();
    $admin = schoolAdmin();
    test()->travelTo('2026-11-26 15:00:00');
    collectCash($accountant, $student, '1000', '2026-11-26')->assertRedirect();
    test()->travelTo('2026-11-26 17:00:00');
    handOver($admin, $accountant, '2026-11-26')->assertRedirect();
    test()->travelTo('2026-11-27 10:00:00');

    return [$student, $accountant, $admin];
}

it('refuses an accountant\'s cash receipt dated on a day already handed over', function () {
    [$student, $accountant] = handedOverDay();

    collectCash($accountant, $student, '2000', '2026-11-26')
        ->assertSessionHasErrors(['paid_on' => 'Cash for 2026-11-26 (2083-08-10 BS) has already been handed over. Ask a school admin to record this receipt.']);

    expect(FeePayment::count())->toBe(1)
        ->and(FeeInvoice::sole()->paid)->toBe(100000);
});

it('still lets the accountant take cash dated on a day not handed over', function () {
    [$student, $accountant] = handedOverDay();

    collectCash($accountant, $student, '2000', '2026-11-27')->assertRedirect()->assertSessionHasNoErrors();

    expect(FeePayment::count())->toBe(2);
});

it('lets a school admin backdate cash into a handed-over day, and the cash book shows the day reopened', function () {
    [$student, , $admin] = handedOverDay();

    collectCash($admin, $student, '2000', '2026-11-26')->assertRedirect()->assertSessionHasNoErrors();

    $late = FeePayment::latest('id')->first();
    $this->actingAs($admin)->get('/admin/fees/reports/cash-book?date=2026-11-26')->assertOk()
        ->assertViewHas('reopened', true)
        ->assertSee('Day reopened')
        ->assertSee("were entered after this day's cash had been handed over: {$late->receipt_no}", false)
        ->assertSee('Entered after hand-over');
});

it('shows the hand-over snapshot against the current cash and flags the difference', function () {
    [$student, $accountant, $admin] = handedOverDay();
    $receipt = FeePayment::sole();

    $this->actingAs($admin)->post("/admin/fees/receipts/{$receipt->id}/cancel", ['reason' => 'Entered for the wrong student'])->assertRedirect();

    $response = $this->actingAs($admin)->get('/admin/fees/reports/cash-book?date=2026-11-26')->assertOk();
    $row = $response->viewData('byCollector')->get($accountant->id);
    expect($row['total'])->toBe(0)
        ->and($row['closing']->cash_total)->toBe(100000)
        ->and($row['mismatch'])->toBeTrue()
        ->and($row['difference'])->toBe(-100000);
    $response->assertSee('Mismatch: −रु 1,000.00 since hand-over')->assertSee('Confirm New Hand-over');
});

it('keeps every hand-over: handing a reopened day over again adds a row and keeps the first snapshot', function () {
    [$student, $accountant, $admin] = handedOverDay();
    $first = FeeDayClosing::sole();
    $this->actingAs($admin)->post('/admin/fees/receipts/'.FeePayment::sole()->id.'/cancel', ['reason' => 'Entered for the wrong student']);

    handOver($admin, $accountant, '2026-11-26')->assertRedirect()
        ->assertSessionHas('success', "Cash hand-over of रु 0.00 from {$accountant->name} recorded. Change since the previous hand-over: रु -1,000.00.");

    expect(FeeDayClosing::count())->toBe(2)
        ->and($first->fresh()->cash_total)->toBe(100000)
        ->and(FeeDayClosing::latest('id')->first()->cash_total)->toBe(0);
    $this->actingAs($admin)->get('/admin/fees/reports/cash-book?date=2026-11-26')->assertViewHas('reopened', false);
});

it('does not add a hand-over row when nothing changed since the last one', function () {
    [, $accountant, $admin] = handedOverDay();

    handOver($admin, $accountant, '2026-11-26')->assertRedirect()
        ->assertSessionHas('info', "{$accountant->name}'s cash for 2026-11-26 is already handed over; nothing has changed since.");

    expect(FeeDayClosing::count())->toBe(1);
});

it('refuses a hand-over for a user of another school', function () {
    [, , $admin] = handedOverDay();
    $other = $this->makeSchool('other');
    $outsider = User::factory()->create(['school_id' => $other->id, 'role' => Role::Accountant]);

    handOver($admin, $outsider, '2026-11-26')->assertSessionHasErrors('user_id');

    expect(FeeDayClosing::count())->toBe(1);
});
