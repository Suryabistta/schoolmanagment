<?php

use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when payroll module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'payroll', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.payroll.index'))->assertNotFound();
});

it('allows admin to set salary structure for a staff member', function () {
    $this->actingAs(schoolAdmin());

    $staff = StaffMember::create([
        'name' => 'Govinda Sharma',
        'designation' => 'Senior Math Teacher',
        'department' => 'Mathematics',
        'status' => 'active',
    ]);

    $this->get(route('admin.payroll.structures'))
        ->assertOk()
        ->assertSee('Staff Salary Structures')
        ->assertSee('Govinda Sharma');

    $this->put(route('admin.payroll.structures.update', $staff), [
        'basic_salary' => 35000.00,
        'dearness_allowance' => 5000.00,
        'hra_allowance' => 4000.00,
        'pf_deduction' => 3500.00,
        'cit_deduction' => 2000.00,
        'tax_deduction' => 1000.00,
        'status' => 'active',
    ])->assertRedirect(route('admin.payroll.structures'))
      ->assertSessionHas('status');

    $this->assertDatabaseHas('salary_structures', [
        'staff_id' => $staff->id,
        'basic_salary' => 35000.00,
        'dearness_allowance' => 5000.00,
        'pf_deduction' => 3500.00,
    ]);
});

it('generates monthly payroll and marks payslip as paid', function () {
    $this->actingAs(schoolAdmin());

    $staff = StaffMember::create([
        'name' => 'Sita Dahal',
        'designation' => 'Primary Coordinator',
        'department' => 'Primary',
        'status' => 'active',
    ]);

    SalaryStructure::create([
        'staff_id' => $staff->id,
        'basic_salary' => 30000.00,
        'dearness_allowance' => 3000.00,
        'hra_allowance' => 2000.00,
        'pf_deduction' => 3000.00,
        'cit_deduction' => 1000.00,
        'tax_deduction' => 500.00,
        'status' => 'active',
    ]);

    // Gross = 35000, Deductions = 4500, Net = 30500
    $this->post(route('admin.payroll.generate'), [
        'year_bs' => 2081,
        'month_bs' => 8,
    ])->assertRedirect()
      ->assertSessionHas('status');

    $payroll = Payroll::where('staff_id', $staff->id)
        ->where('year_bs', 2081)
        ->where('month_bs', 8)
        ->firstOrFail();

    expect((float) $payroll->net_salary)->toBe(30500.0);
    expect($payroll->payment_status)->toBe('unpaid');

    // Mark paid
    $this->post(route('admin.payroll.pay', $payroll), [
        'payment_mode' => 'bank_transfer',
    ])->assertRedirect();

    expect($payroll->fresh()->payment_status)->toBe('paid');

    // View printable payslip
    $this->get(route('admin.payroll.payslip', $payroll))
        ->assertOk()
        ->assertSee('SALARY PAYSLIP')
        ->assertSee('Sita Dahal')
        ->assertSee('30,500.00');
});
