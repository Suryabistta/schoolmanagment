<?php

use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->me = teacher();
    $this->myStaff = StaffMember::create(['name' => 'Me', 'user_id' => $this->me->id, 'status' => 'active']);
    $this->other = StaffMember::create(['name' => 'Other', 'status' => 'active']);
    $row = ['year_bs' => 2083, 'month_bs' => 7, 'basic_salary' => 38000, 'total_allowance' => 4500, 'total_deduction' => 3800, 'net_salary' => 38700, 'payment_status' => 'paid'];
    $this->mine = Payroll::create([...$row, 'staff_id' => $this->myStaff->id]);
    $this->theirs = Payroll::create([...$row, 'staff_id' => $this->other->id, 'net_salary' => 99999]);
});

it('shows a teacher only their own payslips on the web', function () {
    $this->actingAs($this->me)->get(route('admin.payroll.mine'))->assertOk()->assertSee('38,700.00')->assertDontSee('99,999.00');
    $this->actingAs($this->me)->get(route('admin.payroll.mine.show', $this->mine))->assertOk()->assertSee('SALARY PAYSLIP');
    $this->actingAs($this->me)->get(route('admin.payroll.mine.show', $this->theirs))->assertForbidden();
    $this->actingAs($this->me)->get(route('admin.payroll.index'))->assertForbidden(); // managing payroll stays with admins
});

it('lists own payslips in the app', function () {
    Sanctum::actingAs($this->me, ['portal']);
    $this->getJson('/api/v1/portal/payslips')
        ->assertOk()
        ->assertJsonCount(1, 'data.payslips')
        ->assertJsonPath('data.payslips.0.month', 'Kartik 2083')
        ->assertJsonPath('data.payslips.0.status', 'paid');
});

it('gives the app each payslip\'s own lines, as on its PDF, not the current salary structure', function () {
    // The structure has changed since Mangsir was generated: the app must still show what the payslip says.
    SalaryStructure::create(['staff_id' => $this->myStaff->id, 'basic_salary' => 60000, 'dearness_allowance' => 9999, 'pf_deduction' => 7777, 'status' => 'active', 'tax_assessment' => 'single']);
    Payroll::create([
        'staff_id' => $this->myStaff->id, 'year_bs' => 2083, 'month_bs' => 8, 'basic_salary' => 38000, 'dearness_allowance' => 3000, 'hra_allowance' => 0,
        'other_allowance' => 1500, 'pf_deduction' => 0, 'cit_deduction' => 0, 'ssf_enrolled' => true, 'ssf_employee' => 4180, 'ssf_employer' => 7600,
        'tds' => 380, 'other_deduction' => 500, 'total_allowance' => 4500, 'total_deduction' => 5060, 'net_salary' => 37440, 'payment_status' => 'unpaid',
    ]);
    Sanctum::actingAs($this->me, ['portal']);

    $data = $this->getJson('/api/v1/portal/payslips')->assertOk()->json('data');

    $expected = [
        'Dearness allowance' => 'रु 3,000.00',
        'Other allowances' => 'रु 1,500.00',
        'SSF (employee share)' => '- रु 4,180.00',
        'Income tax (TDS)' => '- रु 380.00',
        'Other deductions' => '- रु 500.00',
    ];
    expect($data['breakdown'])->toBe($expected)
        ->and($data['payslips'][0])->toMatchArray([
            'month' => 'Mangsir 2083', 'basic' => 'रु 38,000.00', 'allowances' => 'रु 4,500.00', 'deductions' => 'रु 5,060.00',
            'net' => 'रु 37,440.00', 'gross' => 'रु 42,500.00', 'school_ssf' => 'रु 7,600.00', 'tds_adjusted' => false, 'breakdown' => $expected,
        ])
        ->and(array_column($data['payslips'][0]['lines'], 'amount', 'key'))->toBe([
            'basic_salary' => 3800000, 'dearness_allowance' => 300000, 'other_allowance' => 150000, 'ssf_employee' => 418000, 'tds' => 38000, 'other_deduction' => 50000,
        ])
        ->and($data['payslips'][1])->toMatchArray(['month' => 'Kartik 2083', 'breakdown' => [], 'school_ssf' => null]);
});
