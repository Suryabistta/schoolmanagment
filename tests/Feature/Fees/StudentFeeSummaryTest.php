<?php

use App\Enums\Fees\InvoiceStatus;
use App\Models\Fees\FeeInvoice;
use App\Models\Student;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha owing Rs 5,000 after paying Rs 1,000 on 27 Nov 2026. */
function profileStudent(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-15',
        'subtotal' => 600000, 'discount' => 0, 'amount' => 600000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    test()->actingAs(accountant())->post("/admin/fees/collect/{$student->id}", ['amount' => '1000', 'method' => 'cash', 'paid_on' => '2026-11-27']);

    return $student;
}

it('shows the dues, the last payment and a collect button on the student profile to fee staff', function () {
    $asha = profileStudent();

    $this->actingAs(schoolAdmin())->get(route('admin.students.show', $asha))->assertOk()
        ->assertSee('Dues now')
        ->assertSee('रु 5,000.00')
        ->assertSee('रु 1,000.00')
        ->assertSee(route('admin.fees.collect', $asha));
});

it('leaves the fees card out while the fees module is off', function () {
    $asha = profileStudent();
    app(ModuleManager::class)->override($this->school, 'fees', false);

    $this->actingAs(schoolAdmin())->get(route('admin.students.show', $asha))->assertOk()
        ->assertDontSee('Dues now')
        ->assertDontSee('Collect fee');
});
