<?php

use App\Models\Expense;
use App\Models\ExpenseCategory;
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
