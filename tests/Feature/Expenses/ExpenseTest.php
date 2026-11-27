<?php

use App\Enums\Fees\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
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
        ->assertSee('Rs. 5,000.00')
        ->assertSee('Rs. 8,250.50')
        ->assertSee('Rs. -3,250.50');
});

it('shows the fiscal year picked in the selector', function () {
    $this->travelTo('2026-11-27 10:00:00');
    summaryLedger();

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary', ['fiscal_year' => '2082/83']))->assertOk()
        ->assertSee('Rs. 7,000.00')
        ->assertSee('Rs. 1,000.00')
        ->assertSee('Rs. 6,000.00');
});

it('falls back to the current fiscal year for an unknown selection', function () {
    $this->travelTo('2026-11-27 10:00:00');

    $this->actingAs(schoolAdmin())->get(route('admin.expenses.summary', ['fiscal_year' => '1999/00']))->assertOk()
        ->assertViewHas('fiscalYear', '2083/84');
});
