<?php

use App\Models\Payroll;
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
