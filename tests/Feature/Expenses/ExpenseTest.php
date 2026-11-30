<?php

use App\Enums\Fees\CreditEntryType;
use App\Enums\Fees\PaymentMethod;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when expenses module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'expenses', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.expenses.index'))->assertNotFound();
});

it('allows admin to create an expense category', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.expenses.categories'))
        ->assertOk()
        ->assertSee('Expense Categories');

    $this->post(route('admin.expenses.categories.store'), [
        'name' => 'Office Supplies',
        'code' => 'EXP-OFF',
        'description' => 'Paper, pens, toner cartridges',
    ])->assertRedirect(route('admin.expenses.categories'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('expense_categories', [
        'name' => 'Office Supplies',
        'code' => 'EXP-OFF',
    ]);
});

it('allows admin to record an operational expense voucher', function () {
    $this->actingAs(schoolAdmin());

    $category = ExpenseCategory::create([
        'name' => 'Diesel & Generator Fuel',
        'code' => 'EXP-FUEL',
    ]);

    $this->get(route('admin.expenses.create'))
        ->assertOk()
        ->assertSee('Record School Expense');

    $this->post(route('admin.expenses.store'), [
        'voucher_no' => 'EXP-2081-0099',
        'date' => today()->toDateString(),
        'expense_category_id' => $category->id,
        'amount' => 15000.00,
        'payment_mode' => 'cash',
        'paid_to' => 'Shree Krishna Fuel Centre',
        'notes' => '100 Litres diesel for school generator',
    ])->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('expenses', [
        'voucher_no' => 'EXP-2081-0099',
        'amount' => 15000.00,
        'paid_to' => 'Shree Krishna Fuel Centre',
    ]);
});

it('renders income and expense financial summary', function () {
    $this->actingAs(schoolAdmin());

    $category = ExpenseCategory::create([
        'name' => 'Maintenance',
        'code' => 'EXP-MAINT',
    ]);

    Expense::create([
        'voucher_no' => 'EXP-2081-0100',
        'date' => today()->toDateString(),
        'expense_category_id' => $category->id,
        'amount' => 8000.00,
        'payment_mode' => 'bank_transfer',
        'paid_to' => 'Plumbing Works',
    ]);

    $this->get(route('admin.expenses.summary'))
        ->assertOk()
        ->assertSee('Income &amp; Expense Summary', false)
        ->assertSee('Total Expenses (Outflow)')
        ->assertSee('8,000.00');
});

/** A fee receipt written straight to the table (no invoice), for the summary's arithmetic. */
function summaryReceipt(Student $student, int $paisa, string $paidOn, string $fiscalYear, array $attributes = []): FeePayment
{
    $sequence = FeePayment::count() + 1;

    return FeePayment::create([
        'student_id' => $student->id, 'fiscal_year' => $fiscalYear, 'sequence' => $sequence, 'receipt_no' => "R-{$sequence}",
        'amount' => $paisa, 'method' => PaymentMethod::Cash, 'paid_on' => $paidOn, 'approval' => 'approved', ...$attributes,
    ]);
}

/** Fiscal year 2083/84 runs 2026-07-17 to 2027-07-16; 2082/83 ends 2026-07-16. */
function summaryLedger(): void
{
    $student = makeStudent('Asha', test()->s['g5a'], test()->s['year']);
    summaryReceipt($student, 500000, '2026-11-20', '2083/84');                              // Rs 5,000: counts
    summaryReceipt($student, 100000, '2026-11-20', '2083/84', ['approval' => 'pending']);    // bank deposit awaiting approval
    summaryReceipt($student, 200000, '2026-11-20', '2083/84', ['approval' => 'rejected']);   // rejected deposit
    summaryReceipt($student, 300000, '2026-11-20', '2083/84', ['is_test' => true]);          // sandbox gateway, not real money
    summaryReceipt($student, 400000, '2026-11-21', '2083/84')->forceFill(['status' => 'cancelled'])->save();
    summaryReceipt($student, 700000, '2026-06-01', '2082/83');                              // Rs 7,000 in the previous year

    $category = ExpenseCategory::create(['name' => 'Maintenance']);
    $expense = ['expense_category_id' => $category->id, 'payment_mode' => 'cash', 'paid_to' => 'Plumbing Works'];
    Expense::create([...$expense, 'voucher_no' => 'E-1', 'date' => '2026-11-20', 'amount' => 8000.00]);
    Expense::create([...$expense, 'voucher_no' => 'E-2', 'date' => '2027-07-16', 'amount' => 250.50]); // last day of 2083/84
    Expense::create([...$expense, 'voucher_no' => 'E-3', 'date' => '2026-06-01', 'amount' => 1000.00]);
}

it('compares only counted fee receipts, in rupees, with expenses of the current fiscal year', function () {
    $this->travelTo('2026-11-27 10:00:00');
    summaryLedger();

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary'))->assertOk()
        ->assertViewHas('fiscalYear', '2083/84')
        ->assertViewHas('totalIncome', 500000)
        ->assertViewHas('totalExpense', 825050)
        ->assertSee('रु 5,000.00')
        ->assertSee('रु 8,250.50')
        ->assertSee('रु -3,250.50');
});

it('takes advance refunded to payers in the fiscal year off the fee income, as its own line', function () {
    $this->travelTo('2026-11-27 10:00:00');
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    $receipt = summaryReceipt($student, 500000, '2026-08-01', '2083/84');
    $testReceipt = summaryReceipt($student, 300000, '2026-08-01', '2083/84', ['is_test' => true]);
    $refund = ['student_id' => $student->id, 'type' => CreditEntryType::Refund, 'method' => PaymentMethod::Cash];
    FeeCreditEntry::create([...$refund, 'fee_payment_id' => $receipt->id, 'amount' => -120000, 'entry_on' => '2026-11-20']);
    FeeCreditEntry::create([...$refund, 'fee_payment_id' => $receipt->id, 'amount' => -30000, 'entry_on' => '2026-07-10']); // in 2082/83
    FeeCreditEntry::create([...$refund, 'fee_payment_id' => $testReceipt->id, 'amount' => -40000, 'entry_on' => '2026-11-20']); // sandbox money

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary'))->assertOk()
        ->assertViewHas('feeReceipts', 500000)
        ->assertViewHas('refunds', 120000)
        ->assertViewHas('totalIncome', 380000)
        ->assertViewHas('netBalance', 380000)
        ->assertSeeInOrder(['Fee receipts', 'रु 5,000.00', 'Refunds', '− रु 1,200.00']);
});

it('shows the fiscal year picked in the selector', function () {
    $this->travelTo('2026-11-27 10:00:00');
    summaryLedger();

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary', ['fiscal_year' => '2082/83']))->assertOk()
        ->assertSee('रु 7,000.00')
        ->assertSee('रु 1,000.00')
        ->assertSee('रु 6,000.00');
});

it('falls back to the current fiscal year for an unknown selection', function () {
    $this->travelTo('2026-11-27 10:00:00');

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary', ['fiscal_year' => '1999/00']))->assertOk()
        ->assertViewHas('fiscalYear', '2083/84');
});

/** A voucher in a new "Maintenance" category. */
function maintenanceVoucher(array $attributes = []): Expense
{
    $category = ExpenseCategory::firstOrCreate(['name' => 'Maintenance']);

    return Expense::create([
        'voucher_no' => 'EXP-2083-0001', 'date' => '2026-11-20', 'expense_category_id' => $category->id,
        'amount' => 8000.00, 'payment_mode' => 'cash', 'paid_to' => 'Plumbing Works', ...$attributes,
    ]);
}

describe('editing an expense', function () {
    it('saves the corrected voucher and logs what changed', function () {
        $expense = maintenanceVoucher();
        $admin = schoolAdmin();

        $this->actingAs($admin)->put(route('admin.expenses.update', $expense), [
            'voucher_no' => 'EXP-2083-0001', 'date' => '2026-11-20', 'expense_category_id' => $expense->expense_category_id,
            'amount' => '8500.50', 'payment_mode' => 'bank_transfer', 'paid_to' => 'Plumbing Works',
        ])->assertRedirect(route('admin.expenses.index'));

        expect($expense->fresh())->amount->toBe('8500.50')->payment_mode->toBe('bank_transfer');
        $log = AuditLog::where('action', 'expense.updated')->sole();
        expect($log->user_id)->toBe($admin->id)
            ->and($log->changes)->toBe([
                'voucher_no' => 'EXP-2083-0001',
                'amount' => ['from' => '8000.00', 'to' => '8500.50'],
                'payment_mode' => ['from' => 'cash', 'to' => 'bank_transfer'],
            ]);
    });

    it('rejects a voucher number already used by another voucher', function () {
        maintenanceVoucher(['voucher_no' => 'EXP-2083-0002']);
        $expense = maintenanceVoucher();

        $this->actingAs(schoolAdmin())->put(route('admin.expenses.update', $expense), [
            'voucher_no' => 'EXP-2083-0002', 'date' => '2026-11-20', 'expense_category_id' => $expense->expense_category_id,
            'amount' => '8000', 'payment_mode' => 'cash', 'paid_to' => 'Plumbing Works',
        ])->assertSessionHasErrors(['voucher_no' => 'The voucher no has already been taken.']);
    });

    it('rejects another school\'s expense category', function () {
        $other = $this->makeSchool('everest');
        $this->actAsSchool($other);
        $foreignCategory = ExpenseCategory::create(['name' => 'Foreign']);
        $this->actAsSchool($this->school);

        $this->actingAs(schoolAdmin())->post(route('admin.expenses.store'), [
            'voucher_no' => 'EXP-2083-0009', 'date' => '2026-11-20', 'expense_category_id' => $foreignCategory->id,
            'amount' => '100', 'payment_mode' => 'cash', 'paid_to' => 'Someone',
        ])->assertSessionHasErrors(['expense_category_id' => 'The selected expense category id is invalid.']);

        expect(Expense::count())->toBe(0);
    });

    it('forbids teachers', function () {
        $expense = maintenanceVoucher();

        $this->actingAs(teacher())->put(route('admin.expenses.update', $expense), ['amount' => '1'])->assertForbidden();

        expect($expense->fresh()->amount)->toBe('8000.00');
    });
});

describe('voiding an expense', function () {
    it('keeps the voucher listed, takes it out of every total and logs the reason', function () {
        $this->travelTo('2026-11-27 10:00:00');
        $expense = maintenanceVoucher();
        maintenanceVoucher(['voucher_no' => 'EXP-2083-0002', 'amount' => 1500.00]);
        $admin = schoolAdmin();

        $this->actingAs($admin)->post(route('admin.expenses.void', $expense), ['void_reason' => 'Entered twice'])
            ->assertRedirect(route('admin.expenses.index'));

        expect($expense->fresh())
            ->isVoided()->toBeTrue()
            ->voided_by->toBe($admin->id)
            ->void_reason->toBe('Entered twice');
        expect(AuditLog::where('action', 'expense.voided')->sole()->changes)
            ->toBe(['voucher_no' => 'EXP-2083-0001', 'amount' => '8000.00', 'reason' => 'Entered twice']);
        $this->get(route('admin.expenses.index'))->assertOk()
            ->assertViewHas('stats', fn (array $stats) => (float) $stats['total_expenses_amount'] === 1500.0 && $stats['total_vouchers'] === 1 && $stats['voided_vouchers'] === 1)
            ->assertSee('EXP-2083-0001')
            ->assertSee('Voided 2026-11-27: Entered twice');
        $this->get(route('admin.expenses.summary'))->assertViewHas('totalExpense', 150000);
        $this->get(route('admin.expenses.categories'))->assertSee('रु 1,500.00');

        $this->get(route('admin.expenses.edit', $expense))
            ->assertRedirect(route('admin.expenses.index'))
            ->assertSessionHas('error', 'This voucher is voided, so it can no longer be edited.');
    });

    it('requires a reason', function () {
        $expense = maintenanceVoucher();

        $this->actingAs(schoolAdmin())->post(route('admin.expenses.void', $expense), ['void_reason' => ''])
            ->assertSessionHasErrors(['void_reason' => 'Say why this voucher is being voided.']);

        expect($expense->fresh()->isVoided())->toBeFalse();
    });
});
