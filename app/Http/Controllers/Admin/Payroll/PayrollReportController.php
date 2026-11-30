<?php

namespace App\Http\Controllers\Admin\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use App\Services\Payroll\PayslipCalculator;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Month-end payroll outputs: the bank sheet for salary transfers and the SSF contribution summary. */
class PayrollReportController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * CSV for the bank: the month's unpaid payslips (the salaries still to transfer) with each person's
     * bank account from their salary structure. Blank account = pay that person another way.
     */
    public function bankSheet(Request $request): StreamedResponse
    {
        [$yearBs, $monthBs] = PayrollController::selectedMonth($request);

        $payslips = $this->payslips($yearBs, $monthBs, fn ($query) => $query->where('payment_status', 'unpaid'))
            ->load('salaryStructure');

        $this->audit->log('payroll.bank_sheet_exported', null, [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
            'rows' => $payslips->count(),
            'total_net_salary' => Money::decimal($payslips->sum(fn (Payroll $payroll) => PayslipCalculator::paisa($payroll->net_salary))),
        ]);

        return Csv::download(
            sprintf('bank-sheet-%d-%02d.csv', $yearBs, $monthBs),
            ['staff_name', 'designation', 'bank_name', 'account_number', 'net_pay'],
            fn (callable $write) => $payslips->each(fn (Payroll $payroll) => $write([
                $payroll->staff?->name,
                $payroll->staff?->designation,
                $payroll->salaryStructure?->bank_name,
                $payroll->salaryStructure?->bank_account_no,
                Money::decimal(PayslipCalculator::paisa($payroll->net_salary)),
            ])),
        );
    }

    /** SSF contributions for a month: each enrolled person's share and the school's, with totals (CSV with ?export=1). */
    public function ssf(Request $request): View|StreamedResponse
    {
        [$yearBs, $monthBs] = PayrollController::selectedMonth($request);

        $rows = $this->payslips($yearBs, $monthBs, fn ($query) => $query->where('ssf_enrolled', true))
            ->map(fn (Payroll $payroll) => [
                'name' => $payroll->staff?->name,
                'designation' => $payroll->staff?->designation,
                'basic' => PayslipCalculator::paisa($payroll->basic_salary),
                'employee' => PayslipCalculator::paisa($payroll->ssf_employee),
                'employer' => PayslipCalculator::paisa($payroll->ssf_employer),
                'status' => $payroll->payment_status,
            ]);

        if ($request->boolean('export')) {
            return Csv::download(
                sprintf('ssf-contributions-%d-%02d.csv', $yearBs, $monthBs),
                ['staff_name', 'designation', 'basic_salary', 'employee_contribution', 'employer_contribution', 'total_contribution'],
                fn (callable $write) => $rows->each(fn (array $row) => $write([
                    $row['name'], $row['designation'], Money::decimal($row['basic']), Money::decimal($row['employee']),
                    Money::decimal($row['employer']), Money::decimal($row['employee'] + $row['employer']),
                ])),
            );
        }

        return view('admin.payroll.ssf', [
            'rows' => $rows,
            'totals' => ['basic' => $rows->sum('basic'), 'employee' => $rows->sum('employee'), 'employer' => $rows->sum('employer')],
            'selectedYear' => $yearBs,
            'selectedMonth' => $monthBs,
            'months' => PayrollController::MONTHS_BS,
        ]);
    }

    /**
     * The month's payslips ordered by staff name.
     *
     * @param  callable(Builder<Payroll>): mixed  $filter
     * @return Collection<int, Payroll>
     */
    private function payslips(int $yearBs, int $monthBs, callable $filter): Collection
    {
        return Payroll::with('staff')
            ->where('year_bs', $yearBs)
            ->where('month_bs', $monthBs)
            ->tap($filter)
            ->get()
            ->sortBy(fn (Payroll $payroll) => $payroll->staff?->name)
            ->values();
    }
}
