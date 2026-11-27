<?php

namespace App\Http\Controllers\Admin\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PayrollController extends Controller
{
    public const MONTHS_BS = [
        1 => 'Baisakh',
        2 => 'Jestha',
        3 => 'Asar',
        4 => 'Shrawan',
        5 => 'Bhadra',
        6 => 'Asoj',
        7 => 'Kartik',
        8 => 'Mangsir',
        9 => 'Poush',
        10 => 'Magh',
        11 => 'Falgun',
        12 => 'Chaitra',
    ];

    public const PAYMENT_MODES = ['bank_transfer', 'cash', 'cheque'];

    /** Salary structure fields recorded old -> new in the audit log. */
    private const STRUCTURE_FIELDS = ['basic_salary', 'dearness_allowance', 'hra_allowance', 'other_allowance', 'pf_deduction', 'cit_deduction', 'tax_deduction', 'status'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        [$currentYearBs, $currentMonthBs] = BsCalendar::parts(today()) ?? throw new RuntimeException('Today is outside the supported BS calendar range.');
        // Years that have payroll, plus the current year and the next one.
        $firstYear = min((int) (Payroll::min('year_bs') ?: $currentYearBs), $currentYearBs);
        $years = range($currentYearBs + 1, $firstYear);

        $selectedYear = (int) $request->input('year_bs', $currentYearBs);
        $selectedMonth = (int) $request->input('month_bs', $currentMonthBs);

        $payrolls = Payroll::with('staff')
            ->where('year_bs', $selectedYear)
            ->where('month_bs', $selectedMonth)
            ->get();

        $stats = [
            'total_disbursed' => (float) $payrolls->where('payment_status', 'paid')->sum('net_salary'),
            'total_pending' => (float) $payrolls->where('payment_status', 'unpaid')->sum('net_salary'),
            'paid_count' => $payrolls->where('payment_status', 'paid')->count(),
            'unpaid_count' => $payrolls->where('payment_status', 'unpaid')->count(),
        ];

        return view('admin.payroll.index', [
            'payrolls' => $payrolls,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'years' => $years,
            'months' => self::MONTHS_BS,
            'stats' => $stats,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year_bs' => ['required', 'integer', 'min:2070', 'max:2100'],
            'month_bs' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $yearBs = (int) $validated['year_bs'];
        $monthBs = (int) $validated['month_bs'];

        $structures = SalaryStructure::with('staff')->where('status', 'active')->get();

        $generated = 0;
        $totalNet = 0.0;
        foreach ($structures as $st) {
            $existing = Payroll::where('staff_id', $st->staff_id)
                ->where('year_bs', $yearBs)
                ->where('month_bs', $monthBs)
                ->exists();

            if (! $existing) {
                $totalAllowance = $st->dearness_allowance + $st->hra_allowance + $st->other_allowance;
                $totalDeduction = $st->pf_deduction + $st->cit_deduction + $st->tax_deduction;
                $netSalary = max(0, $st->basic_salary + $totalAllowance - $totalDeduction);

                Payroll::create([
                    'staff_id' => $st->staff_id,
                    'year_bs' => $yearBs,
                    'month_bs' => $monthBs,
                    'basic_salary' => $st->basic_salary,
                    'total_allowance' => $totalAllowance,
                    'total_deduction' => $totalDeduction,
                    'net_salary' => $netSalary,
                    'payment_mode' => 'bank_transfer',
                    'payment_status' => 'unpaid',
                ]);

                $generated++;
                $totalNet += $netSalary;
            }
        }

        $this->audit->log('payroll.generated', null, [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
            'payslips' => $generated,
            'total_net_salary' => number_format($totalNet, 2, '.', ''),
        ]);

        return redirect()->route('admin.payroll.index', [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
        ])->with('status', "Generated {$generated} monthly payslips for ".self::MONTHS_BS[$monthBs]." {$yearBs}.");
    }

    public function markPaid(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'payment_mode' => ['nullable', Rule::in(self::PAYMENT_MODES)],
        ]);

        if ($payroll->payment_status === 'paid') {
            return back()->with('status', 'This payslip is already marked as paid.');
        }

        $payroll->update([
            'payment_status' => 'paid',
            'paid_at' => today(),
            'payment_mode' => $validated['payment_mode'] ?? 'bank_transfer',
        ]);

        $this->audit->log('payroll.marked_paid', $payroll, [
            'staff_id' => $payroll->staff_id,
            'year_bs' => $payroll->year_bs,
            'month_bs' => $payroll->month_bs,
            'net_salary' => $payroll->net_salary,
            'payment_mode' => $payroll->payment_mode,
        ]);

        return back()->with('status', 'Payroll marked as paid.');
    }

    public function payslip(Payroll $payroll): View
    {
        $payroll->loadMissing('staff');
        $structure = SalaryStructure::where('staff_id', $payroll->staff_id)->first();

        return view('admin.payroll.payslip', [
            'payroll' => $payroll,
            'structure' => $structure,
            'monthName' => self::MONTHS_BS[$payroll->month_bs] ?? "Month {$payroll->month_bs}",
        ]);
    }

    public function structures(): View
    {
        $staffMembers = StaffMember::with('user')->orderBy('name')->get();
        $structures = SalaryStructure::all()->keyBy('staff_id');

        return view('admin.payroll.structures', [
            'staffMembers' => $staffMembers,
            'structures' => $structures,
        ]);
    }

    public function editStructure(StaffMember $staff): View
    {
        $structure = SalaryStructure::firstOrNew(['staff_id' => $staff->id], [
            'basic_salary' => 25000,
            'dearness_allowance' => 0,
            'hra_allowance' => 0,
            'other_allowance' => 0,
            'pf_deduction' => 0,
            'cit_deduction' => 0,
            'tax_deduction' => 0,
            'status' => 'active',
        ]);

        return view('admin.payroll.structure_edit', [
            'staff' => $staff,
            'structure' => $structure,
        ]);
    }

    public function updateStructure(Request $request, StaffMember $staff): RedirectResponse
    {
        $validated = $request->validate([
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'dearness_allowance' => ['nullable', 'numeric', 'min:0'],
            'hra_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'pf_deduction' => ['nullable', 'numeric', 'min:0'],
            'cit_deduction' => ['nullable', 'numeric', 'min:0'],
            'tax_deduction' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $structure = SalaryStructure::firstOrNew(['staff_id' => $staff->id]);
        $before = $structure->exists ? $structure->only(self::STRUCTURE_FIELDS) : [];
        $structure->fill($validated)->save();

        $changes = collect($structure->only(self::STRUCTURE_FIELDS))
            ->map(fn ($value, string $field) => ['from' => $before[$field] ?? null, 'to' => $value])
            ->reject(fn (array $change) => $change['from'] === $change['to']);

        if ($changes->isNotEmpty()) {
            $this->audit->log(
                $structure->wasRecentlyCreated ? 'payroll.salary_structure.created' : 'payroll.salary_structure.updated',
                $structure,
                ['staff_id' => $staff->id, ...$changes->all()],
            );
        }

        return redirect()->route('admin.payroll.structures')->with('status', "Salary structure updated for {$staff->name}.");
    }
}
