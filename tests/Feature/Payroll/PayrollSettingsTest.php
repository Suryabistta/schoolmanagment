<?php

use App\Models\AuditLog;
use App\Services\Payroll\PayslipCalculator;

it('shows the default SSF rates and the tax slabs with a reminder to verify them', function () {
    $this->actingAs(schoolAdmin())->get(route('admin.payroll.settings'))->assertOk()
        ->assertSee('value="11"', false)
        ->assertSee('value="20"', false)
        ->assertSee('Income tax slabs (FY 2083/84)')
        ->assertSee('Check these figures with your accountant');
});

it('saves the school\'s SSF rates and logs the change', function () {
    $this->actingAs(schoolAdmin())->put(route('admin.payroll.settings.update'), [
        'ssf_employee_percent' => '11',
        'ssf_employer_percent' => '18.5',
    ])->assertRedirect(route('admin.payroll.settings'));

    expect(app(PayslipCalculator::class)->ssfRates())->toBe(['employee' => 11.0, 'employer' => 18.5]);
    expect(AuditLog::where('action', 'payroll.settings_updated')->sole()->changes)
        ->toBe(['ssf_employer_percent' => ['from' => '20', 'to' => '18.5']]);
});

it('rejects a rate above 100%', function () {
    $this->actingAs(schoolAdmin())->put(route('admin.payroll.settings.update'), [
        'ssf_employee_percent' => '111',
        'ssf_employer_percent' => '20',
    ])->assertSessionHasErrors(['ssf_employee_percent' => 'The ssf employee percent field must not be greater than 100.']);

    expect(app(PayslipCalculator::class)->ssfRates()['employee'])->toBe(11.0);
});

it('forbids teachers', function () {
    $this->actingAs(teacher())->put(route('admin.payroll.settings.update'), ['ssf_employee_percent' => '1', 'ssf_employer_percent' => '1'])
        ->assertForbidden();
});
