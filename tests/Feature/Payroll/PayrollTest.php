<?php

use App\Models\AuditLog;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use App\Services\ModuleManager;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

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
        'tax_assessment' => 'single',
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
        'status' => 'active',
    ]);

    // Gross = 35000. TDS: (12 × 35000 − 12 × 4000 PF/CIT) = 3,72,000 taxable at 1% = 3,720 a year = 310 a month.
    // Deductions = 3000 + 1000 + 310 = 4310, Net = 30690
    $this->post(route('admin.payroll.generate'), [
        'year_bs' => 2081,
        'month_bs' => 8,
    ])->assertRedirect()
        ->assertSessionHas('status');

    $payroll = Payroll::where('staff_id', $staff->id)
        ->where('year_bs', 2081)
        ->where('month_bs', 8)
        ->firstOrFail();

    expect($payroll->net_salary)->toBe('30690.00')
        ->and($payroll->tds)->toBe('310.00');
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
        ->assertSee('रु 30,690.00');
});

describe('audit log', function () {
    it('records who generated a month\'s payroll and its total', function () {
        $admin = schoolAdmin();
        $staff = StaffMember::create(['name' => 'Sita Dahal', 'status' => 'active']);
        SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'hra_allowance' => 2000, 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.payroll.generate'), ['year_bs' => 2083, 'month_bs' => 8])->assertRedirect();

        $log = AuditLog::where('action', 'payroll.generated')->sole();
        expect($log->user_id)->toBe($admin->id)
            ->and($log->school_id)->toBe($this->school->id)
            ->and($log->changes)->toBe(['year_bs' => 2083, 'month_bs' => 8, 'payslips' => 1, 'total_net_salary' => '31680.00']); // 32000 less 320 TDS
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
        $structure = SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'hra_allowance' => 2000, 'cit_deduction' => 500, 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '35000',
            'hra_allowance' => '2000',
            'cit_deduction' => '750.50',
            'tax_assessment' => 'single',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        $log = AuditLog::where('action', 'payroll.salary_structure.updated')->sole();
        expect($log->auditable_id)->toBe($structure->id)
            ->and($log->changes)->toBe([
                'staff_id' => $staff->id,
                'basic_salary' => ['from' => '30000.00', 'to' => '35000.00'],
                'cit_deduction' => ['from' => '500.00', 'to' => '750.50'],
            ]);
    });

    it('records a new salary structure with its amounts', function () {
        $staff = StaffMember::create(['name' => 'Govinda Sharma', 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '28000',
            'tax_assessment' => 'single',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        expect(AuditLog::where('action', 'payroll.salary_structure.created')->sole()->changes)->toBe([
            'staff_id' => $staff->id,
            'basic_salary' => ['from' => null, 'to' => '28000.00'],
            'ssf_enrolled' => ['from' => null, 'to' => false],
            'tax_assessment' => ['from' => null, 'to' => 'single'],
            'status' => ['from' => null, 'to' => 'active'],
        ]);
    });

    it('does not log a salary structure save that changes nothing', function () {
        $staff = StaffMember::create(['name' => 'Govinda Sharma', 'status' => 'active']);
        SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 30000, 'status' => 'active']);

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.structures.update', $staff), [
            'basic_salary' => '30000.00',
            'tax_assessment' => 'single',
            'status' => 'active',
        ])->assertRedirect(route('admin.payroll.structures'));

        expect(AuditLog::where('action', 'like', 'payroll.salary_structure.%')->exists())->toBeFalse();
    });
});

/** An active salary structure for a new staff member. */
function payrollStructure(string $name, array $attributes = []): SalaryStructure
{
    $staff = StaffMember::create(['name' => $name, 'status' => 'active']);

    return SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 50000, 'status' => 'active', 'tax_assessment' => 'single', ...$attributes]);
}

/** The payslip generated from a structure for Mangsir 2083. */
function generatedPayslip(SalaryStructure $structure): Payroll
{
    test()->actingAs(schoolAdmin())->post(route('admin.payroll.generate'), ['year_bs' => 2083, 'month_bs' => 8])->assertRedirect();

    return Payroll::where('staff_id', $structure->staff_id)->sole();
}

it('stores SSF and TDS on the payslip and shows the school\'s SSF share as information', function () {
    $structure = payrollStructure('Sita Dahal', ['other_allowance' => 10000, 'ssf_enrolled' => true]);

    $payroll = generatedPayslip($structure);

    expect($payroll)
        ->ssf_enrolled->toBeTrue()
        ->ssf_employee->toBe('5500.00')
        ->ssf_employer->toBe('10000.00')
        ->tds->toBe('0.00')
        ->net_salary->toBe('54500.00');
    $this->get(route('admin.payroll.payslip', $payroll))->assertOk()
        ->assertSee('Social Security Fund (SSF), employee share')
        ->assertSee('Employer SSF contribution: रु 10,000.00')
        ->assertSee('रु 54,500.00');
});

describe('editing a payslip', function () {
    it('saves new allowances and deductions, works TDS out again and logs the changes', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));
        $admin = schoolAdmin();

        $this->actingAs($admin)->put(route('admin.payroll.update', $payroll), [
            'other_allowance' => '10000',
            'other_deduction' => '2000',
            'override_tds' => '0',
            'notes' => 'Advance recovered',
        ])->assertRedirect(route('admin.payroll.index', ['year_bs' => 2083, 'month_bs' => 8]));

        // 12 × 60,000 = 7,20,000 at 1% = 600 a month.
        expect($payroll->fresh())
            ->other_allowance->toBe('10000.00')
            ->tds_computed->toBe('600.00')
            ->tds->toBe('600.00')
            ->total_deduction->toBe('2600.00')
            ->net_salary->toBe('57400.00');
        $log = AuditLog::where('action', 'payroll.payslip.updated')->sole();
        expect($log->user_id)->toBe($admin->id)
            ->and($log->changes)->toBe([
                'staff_id' => $payroll->staff_id,
                'year_bs' => 2083,
                'month_bs' => 8,
                'other_allowance' => ['from' => '0.00', 'to' => '10000.00'],
                'other_deduction' => ['from' => '0.00', 'to' => '2000.00'],
                'tds' => ['from' => '500.00', 'to' => '600.00'],
                'net_salary' => ['from' => '49500.00', 'to' => '57400.00'],
                'notes' => ['from' => null, 'to' => 'Advance recovered'],
            ]);
    });

    it('replaces the computed TDS with an override and keeps the reason', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.update', $payroll), [
            'override_tds' => '1',
            'tds' => '150',
            'tds_override_reason' => 'Life insurance premium deduction',
        ])->assertRedirect();

        expect($payroll->fresh())
            ->tds_computed->toBe('500.00')
            ->tds->toBe('150.00')
            ->tds_override_reason->toBe('Life insurance premium deduction')
            ->net_salary->toBe('49850.00');
        expect(AuditLog::where('action', 'payroll.payslip.updated')->sole()->changes)
            ->toMatchArray(['tds_override_reason' => ['from' => null, 'to' => 'Life insurance premium deduction']]);
        $this->get(route('admin.payroll.index', ['year_bs' => 2083, 'month_bs' => 8]))->assertSee('(adjusted)');
    });

    it('requires a reason for a TDS override', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.update', $payroll), ['override_tds' => '1', 'tds' => '150'])
            ->assertSessionHasErrors(['tds_override_reason' => 'Give a reason for changing the computed TDS.']);

        expect($payroll->fresh()->tds)->toBe('500.00');
    });

    it('rejects deductions larger than the gross pay', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));

        $this->actingAs(schoolAdmin())->put(route('admin.payroll.update', $payroll), ['other_deduction' => '60000'])
            ->assertSessionHasErrors(['other_deduction' => 'The deductions (रु 60,500.00) are more than the gross pay (रु 50,000.00).']);

        expect($payroll->fresh()->net_salary)->toBe('49500.00');
    });

    it('keeps a paid payslip locked', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));
        $payroll->update(['payment_status' => 'paid', 'paid_at' => today()]);

        $this->actingAs(schoolAdmin())->get(route('admin.payroll.edit', $payroll))
            ->assertRedirect(route('admin.payroll.index', ['year_bs' => 2083, 'month_bs' => 8]))
            ->assertSessionHas('error', 'This payslip is already paid, so it is locked and cannot be changed.');
        $this->put(route('admin.payroll.update', $payroll), ['other_allowance' => '99999'])
            ->assertSessionHas('error');

        expect($payroll->fresh()->other_allowance)->toBe('0.00');
        expect(AuditLog::where('action', 'payroll.payslip.updated')->exists())->toBeFalse();
    });

    it('does not let an accountant of another school open a payslip', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));
        $other = $this->makeSchool('everest');
        $this->actAsSchool($other);

        $this->actingAs(accountant(['school_id' => $other->id]))->get(route('admin.payroll.edit', $payroll))->assertNotFound();
    });

    it('forbids teachers', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));

        $this->actingAs(teacher())->put(route('admin.payroll.update', $payroll), ['other_allowance' => '99999'])->assertForbidden();

        expect($payroll->fresh()->other_allowance)->toBe('0.00');
    });
});

describe('regenerating a month', function () {
    it('rebuilds unpaid payslips from the current structures and leaves paid ones alone', function () {
        $edited = payrollStructure('Edited');
        $paid = payrollStructure('Paid');
        $onHold = payrollStructure('On hold');
        $this->actingAs(schoolAdmin())->post(route('admin.payroll.generate'), ['year_bs' => 2083, 'month_bs' => 8]);
        Payroll::where('staff_id', $edited->staff_id)->sole()->update(['other_deduction' => 1000, 'tds' => 0, 'tds_override_reason' => 'Manual', 'net_salary' => 49000]);
        Payroll::where('staff_id', $paid->staff_id)->sole()->update(['payment_status' => 'paid', 'paid_at' => today()]);
        $edited->update(['basic_salary' => 60000]);
        $paid->update(['basic_salary' => 60000]);
        $onHold->update(['status' => 'inactive']);
        $newcomer = payrollStructure('Newcomer');

        $this->post(route('admin.payroll.regenerate'), ['year_bs' => 2083, 'month_bs' => 8])
            ->assertRedirect(route('admin.payroll.index', ['year_bs' => 2083, 'month_bs' => 8]))
            ->assertSessionHas('status', 'Regenerated Mangsir 2083: 1 rebuilt, 1 added, 1 removed. 1 paid payslips were left as they are.');

        expect(Payroll::where('staff_id', $edited->staff_id)->sole())
            ->basic_salary->toBe('60000.00')
            ->other_deduction->toBe('0.00')
            ->tds_override_reason->toBeNull()
            ->tds->toBe('600.00');
        expect(Payroll::where('staff_id', $paid->staff_id)->sole()->basic_salary)->toBe('50000.00');
        expect(Payroll::where('staff_id', $onHold->staff_id)->exists())->toBeFalse();
        expect(Payroll::where('staff_id', $newcomer->staff_id)->exists())->toBeTrue();
        expect(AuditLog::where('action', 'payroll.regenerated')->sole()->changes)->toBe([
            'year_bs' => 2083,
            'month_bs' => 8,
            'rebuilt' => 1,
            'created' => 1,
            'removed_staff_ids' => [$onHold->staff_id],
            'paid_kept' => 1,
            'total_unpaid_net_salary' => '108900.00', // 59,400 rebuilt + 49,500 new
        ]);
    });
});

/**
 * Someone else marks the payslip paid (by cheque) just as this request opens its transaction, after it has read
 * the payslip but before it can lock the row.
 */
function paidByAnotherRequestMeanwhile(Payroll $payroll): void
{
    $done = false;
    Event::listen(TransactionBeginning::class, function () use (&$done, $payroll) {
        if (! $done) {
            $done = true;
            DB::table('payrolls')->where('id', $payroll->id)->update(['payment_status' => 'paid', 'paid_at' => today(), 'payment_mode' => 'cheque']);
        }
    });
}

describe('a payslip marked paid meanwhile', function () {
    it('is not changed by an edit that started while it was unpaid', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));
        paidByAnotherRequestMeanwhile($payroll);

        $this->put(route('admin.payroll.update', $payroll), ['other_allowance' => '10000', 'override_tds' => '0'])
            ->assertRedirect(route('admin.payroll.index', ['year_bs' => 2083, 'month_bs' => 8]))
            ->assertSessionHas('error', 'This payslip is already paid, so it is locked and cannot be changed.');

        expect($payroll->fresh())->other_allowance->toBe('0.00')->net_salary->toBe('49500.00')
            ->and(AuditLog::where('action', 'payroll.payslip.updated')->exists())->toBeFalse();
    });

    it('is marked paid, and audited, only once', function () {
        $payroll = generatedPayslip(payrollStructure('Sita Dahal'));
        paidByAnotherRequestMeanwhile($payroll);

        $this->post(route('admin.payroll.pay', $payroll), ['payment_mode' => 'cash'])
            ->assertSessionHas('status', 'This payslip is already marked as paid.');

        expect($payroll->fresh()->payment_mode)->toBe('cheque')
            ->and(AuditLog::where('action', 'payroll.marked_paid')->exists())->toBeFalse();
    });

    it('is left alone when the month is regenerated', function () {
        $structure = payrollStructure('Sita Dahal');
        $payroll = generatedPayslip($structure);
        $structure->update(['basic_salary' => 60000]);
        paidByAnotherRequestMeanwhile($payroll);

        $this->post(route('admin.payroll.regenerate'), ['year_bs' => 2083, 'month_bs' => 8])
            ->assertSessionHas('status', 'Regenerated Mangsir 2083: 0 rebuilt, 0 added, 0 removed. 1 paid payslips were left as they are.');

        expect($payroll->fresh())->basic_salary->toBe('50000.00')->payment_status->toBe('paid');
    });
});
