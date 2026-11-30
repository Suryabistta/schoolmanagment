<?php

namespace App\Http\Controllers\Admin\Payroll;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Payroll\PayslipCalculator;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The school's SSF rates, and a read-only view of the tax slabs payroll uses (config/payroll.php). */
class PayrollSettingsController extends Controller
{
    public function __construct(private PayslipCalculator $calculator, private SettingsService $settings, private AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.payroll.settings', [
            'ssfRates' => $this->calculator->ssfRates(),
            'defaultRates' => ['employee' => config('payroll.ssf.employee_percent'), 'employer' => config('payroll.ssf.employer_percent')],
            'fiscalYear' => config('payroll.tds.fiscal_year'),
            'slabs' => config('payroll.tds.slabs'),
            'retirementDeduction' => config('payroll.tds.retirement_deduction'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ssf_employee_percent' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'ssf_employer_percent' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ]);

        $before = $this->calculator->ssfRates();
        $this->settings->set([
            PayslipCalculator::EMPLOYEE_SSF_SETTING => (string) (float) $validated['ssf_employee_percent'],
            PayslipCalculator::EMPLOYER_SSF_SETTING => (string) (float) $validated['ssf_employer_percent'],
        ]);
        $after = $this->calculator->ssfRates();

        $changes = collect(['employee' => 'ssf_employee_percent', 'employer' => 'ssf_employer_percent'])
            ->filter(fn (string $field, string $share) => $before[$share] !== $after[$share])
            ->mapWithKeys(fn (string $field, string $share) => [$field => ['from' => (string) $before[$share], 'to' => (string) $after[$share]]]);

        if ($changes->isNotEmpty()) {
            $this->audit->log('payroll.settings_updated', current_school(), $changes->all());
        }

        return redirect()->route('admin.payroll.settings')
            ->with('status', __('Payroll settings saved. New rates apply to payslips generated or regenerated from now on.'));
    }
}
