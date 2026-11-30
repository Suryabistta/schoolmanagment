<?php

namespace App\Http\Controllers\Admin\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\Money;
use App\Services\Payroll\IncomeTax;
use App\Services\Payroll\PayslipCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    /** Salary structure fields recorded old -> new in the audit log (bank details too, so a changed account is traceable). */
    private const STRUCTURE_FIELDS = ['basic_salary', 'dearness_allowance', 'hra_allowance', 'other_allowance', 'pf_deduction', 'cit_deduction', 'ssf_enrolled', 'tax_assessment', 'bank_name', 'bank_account_no', 'status'];

    /** Payslip fields recorded old -> new when an unpaid payslip is edited. */
    private const PAYSLIP_FIELDS = ['dearness_allowance', 'hra_allowance', 'other_allowance', 'pf_deduction', 'cit_deduction', 'other_deduction', 'tds', 'tds_override_reason', 'net_salary', 'notes'];

    private const AMOUNT_RULES = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'];

    public function __construct(private AuditLogger $audit, private PayslipCalculator $calculator) {}

    /**
     * The BS year and month asked for in the query string, or the current month.
     *
     * @return array{0: int, 1: int}
     */
    public static function selectedMonth(Request $request): array
    {
        [$currentYearBs, $currentMonthBs] = BsCalendar::parts(today()) ?? throw new RuntimeException('Today is outside the supported BS calendar range.');
        $year = $request->integer('year_bs', $currentYearBs);
        $month = $request->integer('month_bs', $currentMonthBs);

        return [
            $year >= 2070 && $year <= 2100 ? $year : $currentYearBs,
            $month >= 1 && $month <= 12 ? $month : $currentMonthBs,
        ];
    }

    public function index(Request $request): View
    {
        [$currentYearBs] = BsCalendar::parts(today()) ?? throw new RuntimeException('Today is outside the supported BS calendar range.');
        // Years that have payroll, plus the current year and the next one.
        $firstYear = min((int) (Payroll::min('year_bs') ?: $currentYearBs), $currentYearBs);
        $years = range($currentYearBs + 1, $firstYear);

        [$selectedYear, $selectedMonth] = self::selectedMonth($request);

        $payrolls = Payroll::with('staff')
            ->where('year_bs', $selectedYear)
            ->where('month_bs', $selectedMonth)
            ->get()
            ->sortBy(fn (Payroll $payroll) => $payroll->staff?->name)
            ->values();

        $sum = fn (Collection $rows, string ...$columns) => Money::decimal($rows->sum(
            fn (Payroll $payroll) => array_sum(array_map(fn (string $column) => PayslipCalculator::paisa($payroll->{$column}), $columns)),
        ));
        $paid = $payrolls->filter->isPaid();
        $unpaid = $payrolls->reject->isPaid();

        $stats = [
            'total_disbursed' => $sum($paid, 'net_salary'),
            'total_pending' => $sum($unpaid, 'net_salary'),
            'paid_count' => $paid->count(),
            'unpaid_count' => $unpaid->count(),
            'total_tds' => $sum($payrolls, 'tds'),
            'total_ssf' => $sum($payrolls, 'ssf_employee', 'ssf_employer'),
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

    /** Creates payslips for active salary structures that have none for the month yet. */
    public function generate(Request $request): RedirectResponse
    {
        [$yearBs, $monthBs] = $this->validatedMonth($request);

        $structures = SalaryStructure::where('status', 'active')->get();
        $existing = Payroll::where('year_bs', $yearBs)->where('month_bs', $monthBs)->pluck('staff_id')->all();

        $created = DB::transaction(fn () => $structures
            ->reject(fn (SalaryStructure $structure) => in_array($structure->staff_id, $existing, true))
            ->map(fn (SalaryStructure $structure) => $this->createPayslip($structure, $yearBs, $monthBs))
            ->values());

        $this->audit->log('payroll.generated', null, [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
            'payslips' => $created->count(),
            'total_net_salary' => Money::decimal($created->sum(fn (Payroll $payroll) => PayslipCalculator::paisa($payroll->net_salary))),
        ]);

        return redirect()->route('admin.payroll.index', [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
        ])->with('status', __('Generated :count monthly payslips for :month :year.', ['count' => $created->count(), 'month' => __(self::MONTHS_BS[$monthBs]), 'year' => $yearBs]));
    }

    /**
     * Rebuilds the month's unpaid payslips from the current salary structures (manual edits and TDS overrides
     * on them are replaced), adds missing ones and removes unpaid ones whose structure is no longer active.
     * Paid payslips are never touched: the month's payslips are locked while this runs, so one marked paid
     * meanwhile is seen as paid.
     */
    public function regenerate(Request $request): RedirectResponse
    {
        [$yearBs, $monthBs] = $this->validatedMonth($request);

        $structures = SalaryStructure::where('status', 'active')->get()->keyBy('staff_id');

        $result = DB::transaction(function () use ($structures, $yearBs, $monthBs) {
            $payslips = Payroll::where('year_bs', $yearBs)->where('month_bs', $monthBs)->lockForUpdate()->get()->keyBy('staff_id');
            $unpaid = $payslips->reject->isPaid();
            $rebuilt = $unpaid->filter(fn (Payroll $payroll) => $structures->has($payroll->staff_id))
                ->each(fn (Payroll $payroll) => $payroll->update($this->calculator->fromStructure($structures[$payroll->staff_id])));
            $removed = $unpaid->reject(fn (Payroll $payroll) => $structures->has($payroll->staff_id))
                ->each(fn (Payroll $payroll) => $payroll->delete());
            $created = $structures->reject(fn (SalaryStructure $structure) => $payslips->has($structure->staff_id))
                ->map(fn (SalaryStructure $structure) => $this->createPayslip($structure, $yearBs, $monthBs));

            return ['rebuilt' => $rebuilt, 'removed' => $removed, 'created' => $created, 'paid' => $payslips->count() - $unpaid->count()];
        });

        $this->audit->log('payroll.regenerated', null, [
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
            'rebuilt' => $result['rebuilt']->count(),
            'created' => $result['created']->count(),
            'removed_staff_ids' => $result['removed']->keys()->values()->all(),
            'paid_kept' => $result['paid'],
            'total_unpaid_net_salary' => Money::decimal($result['rebuilt']->merge($result['created'])->sum(fn (Payroll $payroll) => PayslipCalculator::paisa($payroll->net_salary))),
        ]);

        return redirect()->route('admin.payroll.index', ['year_bs' => $yearBs, 'month_bs' => $monthBs])->with('status', __(
            'Regenerated :month :year: :rebuilt rebuilt, :created added, :removed removed. :paid paid payslips were left as they are.',
            [
                'month' => self::MONTHS_BS[$monthBs],
                'year' => $yearBs,
                'rebuilt' => $result['rebuilt']->count(),
                'created' => $result['created']->count(),
                'removed' => $result['removed']->count(),
                'paid' => $result['paid'],
            ],
        ));
    }

    public function edit(Payroll $payroll): View|RedirectResponse
    {
        if ($payroll->isPaid()) {
            return $this->lockedPayslip($payroll);
        }

        return view('admin.payroll.edit', [
            'payroll' => $payroll->loadMissing('staff'),
            'monthName' => self::MONTHS_BS[$payroll->month_bs] ?? "Month {$payroll->month_bs}",
        ]);
    }

    /**
     * Saves an unpaid payslip's allowances, deductions and TDS override; SSF stays, TDS is worked out again.
     * The payslip is locked and checked again before it is saved, so one marked paid meanwhile stays as paid.
     */
    public function update(Request $request, Payroll $payroll): RedirectResponse
    {
        if ($payroll->isPaid()) {
            return $this->lockedPayslip($payroll);
        }

        $validated = $request->validate([
            ...array_fill_keys([...PayslipCalculator::ALLOWANCES, ...PayslipCalculator::DEDUCTIONS], self::AMOUNT_RULES),
            'override_tds' => ['nullable', 'boolean'],
            'tds' => ['exclude_unless:override_tds,1', 'required', ...array_slice(self::AMOUNT_RULES, 1)],
            'tds_override_reason' => ['exclude_unless:override_tds,1', 'required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'tds_override_reason.required' => __('Give a reason for changing the computed TDS.'),
        ]);

        $override = $request->boolean('override_tds')
            ? ['amount' => $validated['tds'], 'reason' => trim($validated['tds_override_reason'])]
            : null;
        $amounts = array_intersect_key($validated, array_flip([...PayslipCalculator::ALLOWANCES, ...PayslipCalculator::DEDUCTIONS]));

        $saved = DB::transaction(function () use ($payroll, $amounts, $override, $validated) {
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if ($payroll->isPaid()) {
                return null;
            }

            $lines = $this->calculator->recalculate($payroll, $amounts, $override);
            $gross = PayslipCalculator::paisa($lines['basic_salary']) + PayslipCalculator::paisa($lines['total_allowance']);
            if (PayslipCalculator::paisa($lines['total_deduction']) > $gross) {
                throw ValidationException::withMessages(['other_deduction' => __('The deductions (:deductions) are more than the gross pay (:gross).', [
                    'deductions' => Money::rupees($lines['total_deduction']),
                    'gross' => Money::rupees(Money::decimal($gross)),
                ])]);
            }

            $before = $payroll->only(self::PAYSLIP_FIELDS);
            $payroll->update([...$lines, 'notes' => $validated['notes'] ?? null]);

            $changes = collect($payroll->only(self::PAYSLIP_FIELDS))
                ->map(fn ($value, string $field) => ['from' => $before[$field], 'to' => $value])
                ->reject(fn (array $change) => $change['from'] === $change['to']);

            if ($changes->isNotEmpty()) {
                $this->audit->log('payroll.payslip.updated', $payroll, [
                    'staff_id' => $payroll->staff_id,
                    'year_bs' => $payroll->year_bs,
                    'month_bs' => $payroll->month_bs,
                    ...$changes->all(),
                ]);
            }

            return $payroll;
        });

        if (! $saved) {
            return $this->lockedPayslip($payroll);
        }
        $payroll = $saved;

        return redirect()->route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs])
            ->with('status', __('Payslip saved for :name.', ['name' => $payroll->staff?->name]));
    }

    public function markPaid(Request $request, Payroll $payroll): RedirectResponse
    {
        $validated = $request->validate([
            'payment_mode' => ['nullable', Rule::in(self::PAYMENT_MODES)],
        ]);

        // Locked and checked again here, so two clicks (or two people) mark it paid, and audit it, once.
        $marked = DB::transaction(function () use ($payroll, $validated) {
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if ($payroll->isPaid()) {
                return false;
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

            return true;
        });

        if (! $marked) {
            return back()->with('status', 'This payslip is already marked as paid.');
        }

        return back()->with('status', 'Payroll marked as paid.');
    }

    public function payslip(Payroll $payroll): View
    {
        $payroll->loadMissing('staff');

        return view('admin.payroll.payslip', [
            'payroll' => $payroll,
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
            // What a payslip from each structure would come to this month (SSF and TDS included).
            'estimates' => $structures->map(fn (SalaryStructure $structure) => $this->calculator->fromStructure($structure)),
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
            'ssf_enrolled' => false,
            'tax_assessment' => 'single',
            'status' => 'active',
        ]);

        return view('admin.payroll.structure_edit', [
            'staff' => $staff,
            'structure' => $structure,
            'ssfRates' => $this->calculator->ssfRates(),
        ]);
    }

    public function updateStructure(Request $request, StaffMember $staff): RedirectResponse
    {
        $validated = $request->validate([
            'basic_salary' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'dearness_allowance' => self::AMOUNT_RULES,
            'hra_allowance' => self::AMOUNT_RULES,
            'other_allowance' => self::AMOUNT_RULES,
            'pf_deduction' => self::AMOUNT_RULES,
            'cit_deduction' => self::AMOUNT_RULES,
            'ssf_enrolled' => ['nullable', 'boolean'],
            'tax_assessment' => ['required', Rule::in(IncomeTax::ASSESSMENTS)],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:50', 'regex:/^[0-9A-Za-z\- ]+$/'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'bank_account_no.regex' => __('Use only letters, digits, spaces and hyphens in the account number.'),
        ]);
        $validated['ssf_enrolled'] = $request->boolean('ssf_enrolled');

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

        return redirect()->route('admin.payroll.structures')->with('status', __('Salary structure updated for :name.', ['name' => $staff->name]));
    }

    private function createPayslip(SalaryStructure $structure, int $yearBs, int $monthBs): Payroll
    {
        return Payroll::create([
            ...$this->calculator->fromStructure($structure),
            'staff_id' => $structure->staff_id,
            'year_bs' => $yearBs,
            'month_bs' => $monthBs,
            'payment_mode' => 'bank_transfer',
            'payment_status' => 'unpaid',
        ]);
    }

    /** @return array{0: int, 1: int} */
    private function validatedMonth(Request $request): array
    {
        $validated = $request->validate([
            'year_bs' => ['required', 'integer', 'min:2070', 'max:2100'],
            'month_bs' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return [(int) $validated['year_bs'], (int) $validated['month_bs']];
    }

    private function lockedPayslip(Payroll $payroll): RedirectResponse
    {
        return redirect()->route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs])
            ->with('error', __('This payslip is already paid, so it is locked and cannot be changed.'));
    }
}
