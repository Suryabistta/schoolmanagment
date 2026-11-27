<?php

use App\Models\AuditLog;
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

describe('audit log', function () {
    it('records who generated a month\'s payroll and its total', function () {
        $admin = schoolAdmin();
        $staff = StaffMember::create(['name' => 'Sita Dahal', 'status' => 'active']);
        SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'hra_allowance' => 2000, 'tax_deduction' => 500, 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.payroll.generate'), ['year_bs' => 2083, 'month_bs' => 8])->assertRedirect();

        $log = AuditLog::where('action', 'payroll.generated')->sole();
        expect($log->user_id)->toBe($admin->id)
            ->and($log->school_id)->toBe($this->school->id)
            ->and($log->changes)->toBe(['year_bs' => 2083, 'month_bs' => 8, 'payslips' => 1, 'total_net_salary' => '31500.00']);
    });

    it('records marking a payslip paid', function () {
        $staff = StaffMember::create(['name' => 'Sita Dahal', 'status' => 'active']);
        $payroll = Payroll::create(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 8, 'basic_salary' => 30000, 'net_salary' => 30500]);

        $this->actingAs(schoolAdmin())->post(route('admin.payroll.pay', $payroll), ['payment_mode' => 'cash'])->assertRedirect();

        expect($payroll->fresh()->payment_mode)->toBe('cash');
        $log = AuditLog::where('action', 'payroll.marked_paid')->sole();
        expect($log->auditable_id)->toBe($payroll->id)
            ->and($log->changes)->toBe(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 8, 'net_salary' => '30500.00', 'payment_mode' => 'cash']);
    });

    it('does not re-mark or re-log a payslip that is already paid', function () {
        $staff = StaffMember::create(['name' => 'Sita Dahal', 'status' => 'active']);
        $payroll = Payroll::create(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 8, 'basic_salary' => 30000, 'net_salary' => 30500, 'payment_status' => 'paid', 'paid_at' => '2026-11-01', 'payment_mode' => 'cheque']);

        $this->actingAs(schoolAdmin())->post(route('admin.payroll.pay', $payroll), ['payment_mode' => 'cash'])
            ->assertRedirect()
            ->assertSessionHas('status', 'This payslip is already marked as paid.');

        expect($payroll->fresh())
            ->payment_mode->toBe('cheque')
            ->paid_at->toDateString()->toBe('2026-11-01');
        expect(AuditLog::where('action', 'payroll.marked_paid')->exists())->toBeFalse();
    });

    it('rejects an unknown payment mode', function () {
        $staff = StaffMember::create(['name' => 'Sita Dahal', 'status' => 'active']);
        $payroll = Payroll::create(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 8, 'basic_salary' => 30000, 'net_salary' => 30500]);

        $this->actingAs(schoolAdmin())->post(route('admin.payroll.pay', $payroll), ['payment_mode' => 'crypto'])
            ->assertSessionHasErrors(['payment_mode' => 'The selected payment mode is invalid.']);

        expect($payroll->fresh()->payment_status)->toBe('unpaid');
    });

    it('records only the salary structure fields that changed, old to new', function () {
        $staff = StaffMember::create(['name' => 'Govinda Sharma', 'status' => 'active']);
        $structure = SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'hra_allowance' => 2000, 'tax_deduction' => 500, 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '35000',
            'hra_allowance' => '2000',
            'tax_deduction' => '750.50',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        $log = AuditLog::where('action', 'payroll.salary_structure.updated')->sole();
        expect($log->auditable_id)->toBe($structure->id)
            ->and($log->changes)->toBe([
                'staff_id' => $staff->id,
                'basic_salary' => ['from' => '30000.00', 'to' => '35000.00'],
                'tax_deduction' => ['from' => '500.00', 'to' => '750.50'],
            ]);
    });

    it('records a new salary structure with its amounts', function () {
        $staff = StaffMember::create(['name' => 'Govinda Sharma', 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '28000',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        expect(AuditLog::where('action', 'payroll.salary_structure.created')->sole()->changes)->toBe([
            'staff_id' => $staff->id,
            'basic_salary' => ['from' => null, 'to' => '28000.00'],
            'status' => ['from' => null, 'to' => 'active'],
        ]);
    });

    it('does not log a salary structure save that changes nothing', function () {
        $staff = StaffMember::create(['name' => 'Govinda Sharma', 'status' => 'active']);
        SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '30000.00',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        expect(AuditLog::where('action', 'like', 'payroll.salary_structure.%')->exists())->toBeFalse();
    });
});
