<?php

use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeeReceiptCounter;
use App\Models\Student;
use App\Services\Fees\PaymentService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00'); // Mangsir 2083 BS: fiscal year 2083/84
});

/** A Rs 1,000 cash receipt kept as advance (the student has no dues). */
function issueReceipt(Student $student): FeePayment
{
    return app(PaymentService::class)->record($student, 100000, PaymentMethod::Cash, today(), keepAdvance: true);
}

function receiptStudent(): Student
{
    $s = schoolStructure();

    return makeStudent('Asha', $s['g5a'], $s['year'], 1);
}

it('numbers the receipts of a fiscal year from 1', function () {
    $student = receiptStudent();

    expect(issueReceipt($student)->receipt_no)->toBe('2083/84-00001')
        ->and(issueReceipt($student)->receipt_no)->toBe('2083/84-00002')
        ->and(FeeReceiptCounter::where('fiscal_year', '2083/84')->sole()->last_number)->toBe(2);
});

it('issues the receipt when another cashier creates the year\'s counter at the same moment', function () {
    $student = receiptStudent();
    // The other cashier's request creates the counter just after this one first touches the table
    // (with "find, else create" this request then failed on the unique index).
    $otherCashierDone = false;
    DB::listen(function (QueryExecuted $query) use (&$otherCashierDone) {
        if ($otherCashierDone || ! str_contains($query->sql, 'fee_receipt_counters')) {
            return;
        }
        $otherCashierDone = true;
        DB::table('fee_receipt_counters')->insertOrIgnore(['school_id' => $this->school->id, 'fiscal_year' => '2083/84', 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
    });

    $payment = issueReceipt($student);

    $counter = FeeReceiptCounter::where('fiscal_year', '2083/84')->sole();
    expect($otherCashierDone)->toBeTrue()
        ->and($payment->sequence)->toBe($counter->last_number)
        ->and($payment->receipt_no)->toBe('2083/84-'.str_pad((string) $counter->last_number, 5, '0', STR_PAD_LEFT));
});

it('keeps each school\'s receipt numbers separate', function () {
    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    FeeReceiptCounter::create(['fiscal_year' => '2083/84', 'last_number' => 99]);
    $this->actAsSchool($this->school);

    expect(issueReceipt(receiptStudent())->receipt_no)->toBe('2083/84-00001')
        ->and(FeeReceiptCounter::withoutGlobalScopes()->where('school_id', $other->id)->sole()->last_number)->toBe(99);
});
