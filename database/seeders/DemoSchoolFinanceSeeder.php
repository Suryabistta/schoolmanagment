<?php

namespace Database\Seeders;

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeePaymentAllocation;
use App\Models\Fees\FeeStructure;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\SchoolClass;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\ChargeService;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\InvoiceGenerator;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\Payroll\PayslipCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Demo part 3, the money: fee heads and per-class fee structures in NPR, the monthly bills of last month and
 * this month (InvoiceGenerator, so bus fares and hostel fees are on them), admission charges for this year's
 * new pupils, and the accountant's cash, bank and QR receipts (PaymentService): most of last month paid, some
 * part paid or overdue, some of this month paid early, one bank deposit still waiting for the admin, and a
 * cash hand-over for a past day. Then expense vouchers and one paid payroll month with salary structures.
 */
class DemoSchoolFinanceSeeder extends Seeder
{
    /**
     * Fee heads: name => [frequency, order]. Transport and Hostel are the heads InvoiceGenerator bills under.
     *
     * @var array<string, array{0: FeeFrequency, 1: int}>
     */
    public const HEADS = [
        'Admission' => [FeeFrequency::OneTime, 1],
        'Monthly tuition' => [FeeFrequency::Monthly, 2],
        'Computer' => [FeeFrequency::Monthly, 3],
        'Exam' => [FeeFrequency::Annual, 4],
        InvoiceGenerator::TRANSPORT_HEAD => [FeeFrequency::Monthly, 5],
        InvoiceGenerator::HOSTEL_HEAD => [FeeFrequency::Monthly, 6],
    ];

    /**
     * Rupees per class, typical of a mid-range English-medium school in the Kathmandu valley:
     * [monthly tuition, monthly computer fee, exam fee for the year].
     *
     * @var array<string, array{0: int, 1: int, 2: int}>
     */
    public const FEES = [
        'Nursery' => [3200, 0, 1200], 'LKG' => [3200, 0, 1200], 'UKG' => [3400, 0, 1200],
        'Grade 1' => [3800, 400, 1500], 'Grade 2' => [3800, 400, 1500], 'Grade 3' => [4000, 400, 1500],
        'Grade 4' => [4200, 400, 1500], 'Grade 5' => [4400, 400, 1500], 'Grade 6' => [4800, 500, 1800],
        'Grade 7' => [5000, 500, 1800], 'Grade 8' => [5400, 500, 1800], 'Grade 9' => [6000, 600, 2200],
        'Grade 10' => [6500, 600, 2200],
    ];

    /** Admission fee in rupees for this year's new pupils: pre-primary, then Grade 1 and up. */
    public const ADMISSION_FEE = ['pre_primary' => 12000, 'school' => 15000];

    /** @var array<string, array{0: string, 1: string}> name => [code, description] */
    public const EXPENSE_CATEGORIES = [
        'Utilities' => ['UTL', 'Electricity, water, internet and phone bills'],
        'Stationery and printing' => ['STA', 'Office stationery, answer sheets and printing'],
        'Repairs and maintenance' => ['MNT', 'Building, furniture and equipment repairs'],
        'Fuel and transport' => ['FUL', 'Diesel and servicing for the school buses'],
        'Events and programmes' => ['EVT', 'Sports week, celebrations and parents\' day'],
    ];

    /** @var list<array{0: int, 1: string, 2: int, 3: string, 4: string, 5: string}> [days ago, category, rupees, mode, paid to, note] */
    public const EXPENSES = [
        [40, 'Utilities', 8450, 'bank_transfer', 'Electricity office', 'Electricity bill for the month'],
        [33, 'Fuel and transport', 18200, 'cash', 'Fuel station', 'Diesel for both buses'],
        [26, 'Stationery and printing', 12600, 'cash', 'Local stationery supplier', 'Answer sheets and printing for the terminal exams'],
        [19, 'Repairs and maintenance', 4500, 'cash', 'Local plumber', 'Repaired the taps in the junior block'],
        [12, 'Utilities', 3390, 'bank_transfer', 'Internet service provider', 'Monthly internet'],
        [8, 'Events and programmes', 9750, 'cheque', 'Sports shop', 'Footballs, nets and medals for sports week'],
        [3, 'Fuel and transport', 17600, 'cash', 'Fuel station', 'Diesel for both buses'],
    ];

    /**
     * Monthly salary in rupees by staff (email local part): [basic, dearness, house rent, other, SSF enrolled, tax assessment].
     *
     * @var array<string, array{0: int, 1: int, 2: int, 3: int, 4: bool, 5: string}>
     */
    public const SALARIES = [
        'sushila.shrestha' => [62000, 5000, 6000, 2000, true, 'couple'],
        'bishnu.dahal' => [42000, 3000, 3000, 1000, true, 'couple'],
        'pramila.rai' => [38000, 3000, 3000, 0, true, 'single'],
        'sarita.gurung' => [40000, 3000, 3000, 0, false, 'couple'],
        'ramesh.neupane' => [34000, 2500, 2500, 0, false, 'single'],
        'rajesh.karki' => [39000, 3000, 3000, 1000, true, 'single'],
        'nirmala.chaudhary' => [32000, 2500, 2500, 0, false, 'single'],
        'kamala.pokharel' => [41000, 3000, 3000, 1500, true, 'couple'],
        'suman.bhattarai' => [33000, 2500, 2500, 0, false, 'single'],
        'dipak.magar' => [37000, 3000, 3000, 0, true, 'couple'],
        'anil.maharjan' => [35000, 2500, 2500, 1000, false, 'single'],
        'laxmi.basnet' => [28000, 2000, 2000, 0, true, 'couple'],
        'sabina.lama' => [27000, 2000, 2000, 0, false, 'single'],
        'gita.tamang' => [28000, 2000, 2000, 0, false, 'couple'],
        'hari.khadka' => [32000, 2500, 2500, 0, true, 'couple'],
        'mina.joshi' => [24000, 2000, 2000, 0, false, 'single'],
    ];

    public function __construct(
        private PaymentService $payments,
        private AttendanceService $attendance,
        private AuditLogger $audit,
    ) {}

    public function run(InvoiceGenerator $generator, ChargeService $charges, FeeSettings $feeSettings, PayslipCalculator $calculator): void
    {
        $year = DemoSchoolSeeder::year();
        $admin = DemoSchoolSeeder::admin();
        $accountant = User::where('email', DemoSchoolSeeder::email('hari.khadka'))->firstOrFail();

        // Bank deposits taken at the counter wait for an admin's approval, so the demo can show one waiting.
        if (! $feeSettings->bankRequiresApproval()) {
            $feeSettings->save(['fees_bank_requires_approval' => '1']);
        }

        $heads = $this->heads();
        $this->structures($year, $heads);
        $months = $this->months();
        foreach ($months as [$bsYear, $bsMonth]) {
            $generator->generate($year, $bsYear, $bsMonth, DemoSchoolSeeder::bs($bsYear, $bsMonth, $feeSettings->dueDay()));
            // Bills of a month are issued on its first day, not on the day the demo was made.
            FeeInvoice::monthly()->where('bs_year', $bsYear)->where('bs_month', $bsMonth)->whereDate('issued_on', today())
                ->update(['issued_on' => (new FeeInvoice)->fromDateTime(DemoSchoolSeeder::bs($bsYear, $bsMonth, 1))]);
        }
        $this->admissionCharges($charges, $year, $heads['Admission'], $accountant);
        $this->receipts($year, $months, $accountant, $admin);
        $this->cashHandOver($accountant, $admin);
        $this->expenses($accountant);
        $this->payroll($calculator);
    }

    /** @return Collection<string, FeeHead> */
    private function heads(): Collection
    {
        return collect(self::HEADS)->map(fn (array $head, string $name) => FeeHead::firstOrCreate(['name' => $name], [
            'frequency' => $head[0], 'is_active' => true, 'sort_order' => $head[1],
        ]));
    }

    /** @param  Collection<string, FeeHead>  $heads */
    private function structures(AcademicYear $year, Collection $heads): void
    {
        $classes = SchoolClass::whereIn('name', array_keys(self::FEES))->whereNull('stream')->get();
        foreach ($classes as $class) {
            [$tuition, $computer, $exam] = self::FEES[$class->name];
            foreach (['Monthly tuition' => $tuition, 'Computer' => $computer, 'Exam' => $exam] as $head => $rupees) {
                if ($rupees > 0) {
                    FeeStructure::firstOrCreate(
                        ['academic_year_id' => $year->id, 'school_class_id' => $class->id, 'fee_head_id' => $heads[$head]->id],
                        ['amount' => $rupees * 100],
                    );
                }
            }
        }
    }

    /** @return list<array{0: int, 1: int}> last month (when it is in this academic year) and this month, in BS */
    private function months(): array
    {
        [$bsYear, $bsMonth] = BsCalendar::parts(today());

        return $bsMonth > 1 ? [[$bsYear, $bsMonth - 1], [$bsYear, $bsMonth]] : [[$bsYear, $bsMonth]];
    }

    /** This year's new pupils pay an admission fee, charged in Baisakh and issued on their admission day. */
    private function admissionCharges(ChargeService $charges, AcademicYear $year, FeeHead $head, User $accountant): void
    {
        $charged = FeeInvoice::charges()->where('academic_year_id', $year->id)
            ->whereHas('items', fn ($q) => $q->where('fee_head_id', $head->id))->pluck('student_id')->flip();
        $grades = SchoolClass::get()->mapWithKeys(fn (SchoolClass $class) => [$class->id => DemoSchoolSeeder::grade($class)]);

        Enrollment::inYear($year)->with('student')
            ->whereHas('student', fn ($q) => $q->where('status', 'active')->whereDate('admitted_on', '>=', $year->starts_on->toDateString()))
            ->orderBy('id')->get()
            ->reject(fn (Enrollment $e) => $charged->has($e->student_id))
            ->groupBy(fn (Enrollment $e) => ($grades[$e->school_class_id] ?? 1) <= 0 ? 'pre_primary' : 'school')
            ->each(function (Collection $enrollments, string $band) use ($charges, $year, $head, $accountant) {
                $bsYear = (int) $year->name;
                $created = $charges->add($enrollments->values(), $head, self::ADMISSION_FEE[$band] * 100, $bsYear, 1, DemoSchoolSeeder::bs($bsYear, 1, 25), 'new admission', $accountant);
                foreach ($created as $invoice) {
                    $admittedOn = $enrollments->firstWhere('student_id', $invoice->student_id)?->student?->admitted_on;
                    $invoice->forceFill(['issued_on' => $admittedOn ?? $year->starts_on])->save();
                }
            });
    }

    /**
     * The accountant's receipts, recorded oldest first so receipt numbers run in date order: admission fees
     * in cash on the admission day; last month mostly paid in full, some half paid, some not at all (overdue
     * now); this month paid by some families already. Bank deposits are approved by the admin, except the last.
     *
     * @param  list<array{0: int, 1: int}>  $months
     */
    private function receipts(AcademicYear $year, array $months, User $accountant, User $admin): void
    {
        $invoices = FeeInvoice::where('academic_year_id', $year->id)->with('student')->orderBy('id')->get();
        $started = FeePaymentAllocation::whereIn('fee_invoice_id', $invoices->pluck('id'))->pluck('fee_invoice_id')->flip();
        $open = $invoices->reject(fn (FeeInvoice $i) => $started->has($i->id) || $i->paid > 0 || $i->amount === 0 || ! $i->student);
        $order = Enrollment::inYear($year)->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->join('sections', 'sections.id', '=', 'enrollments.section_id')
            ->orderBy('school_classes.sort_order')->orderBy('sections.name')->orderBy('enrollments.roll_no')
            ->pluck('enrollments.student_id')->flip();

        $plans = [];
        foreach ($open->filter(fn (FeeInvoice $i) => $i->isCharge() && ! $i->isLibraryFine()) as $invoice) {
            $plans[] = ['date' => $this->counterDay($invoice->issued_on, $invoice->issued_on), 'invoice' => $invoice, 'half' => false, 'method' => PaymentMethod::Cash];
        }
        [, , $currentDay] = BsCalendar::parts(today());
        $last = count($months) - 1;
        foreach ($months as $m => [$bsYear, $bsMonth]) {
            $isCurrent = $m === $last;
            foreach ($open->filter(fn (FeeInvoice $i) => ! $i->isCharge() && $i->bs_year === $bsYear && $i->bs_month === $bsMonth) as $invoice) {
                $i = (int) ($order[$invoice->student_id] ?? $invoice->student_id);
                $pattern = $i % 20;
                $half = $isCurrent ? $pattern === 5 : in_array($pattern, [14, 15], true);
                if (! $half && $pattern > ($isCurrent ? 4 : 13)) {
                    continue; // not paid (yet)
                }
                $day = $isCurrent ? 1 + ($i * 5) % max(1, $currentDay) : 2 + ($i * 7) % 24;
                $method = match (true) {
                    ($i * 7 + $m * 3) % 20 < 12 => PaymentMethod::Cash,
                    ($i * 7 + $m * 3) % 20 < 17 => PaymentMethod::Qr,
                    default => PaymentMethod::Bank,
                };
                $start = DemoSchoolSeeder::bs($bsYear, $bsMonth, 1);
                $plans[] = ['date' => $this->counterDay(DemoSchoolSeeder::bs($bsYear, $bsMonth, $day), $start), 'invoice' => $invoice, 'half' => $half, 'method' => $method];
            }
        }
        if ($plans === []) {
            return;
        }

        usort($plans, fn (array $a, array $b) => [$a['date']->toDateString(), $a['invoice']->id] <=> [$b['date']->toDateString(), $b['invoice']->id]);
        // The bank deposit left waiting: the last one that is also that family's last payment.
        $waiting = null;
        $laterPayers = [];
        for ($n = count($plans) - 1; $n >= 0; $n--) {
            $studentId = $plans[$n]['invoice']->student_id;
            if ($waiting === null && $plans[$n]['method'] === PaymentMethod::Bank && ! isset($laterPayers[$studentId])) {
                $waiting = $n;
            }
            $laterPayers[$studentId] = true;
        }

        foreach ($plans as $n => $plan) {
            $invoice = $plan['invoice']->fresh();
            $due = $invoice->balance() + $this->payments->pendingFine($invoice, $plan['date']);
            $amount = $plan['half'] ? intdiv($due, 2) - intdiv($due, 2) % 10000 : $due;
            if ($amount <= 0) {
                continue;
            }
            $payment = $this->payments->record(
                $invoice->student, $amount, $plan['method'], $plan['date'], $this->reference($plan['method'], $n), $accountant,
                tendered: $plan['method'] === PaymentMethod::Cash ? (int) ceil($amount / 50000) * 50000 : null,
            );
            // Entered at the counter during that school day (the cash book compares entry times with hand-overs).
            $enteredAt = $plan['date']->copy()->setTime(10, 0)->addMinutes(($n * 17) % 330)->min(now());
            FeePayment::whereKey($payment->id)->update(['created_at' => $enteredAt, 'updated_at' => $enteredAt]);
            if ($payment->isPending() && $n !== $waiting) {
                $this->payments->decide($payment, true, $admin);
            }
        }
    }

    /** A counter day near $date: back to the last school day, but not before $earliest, and never after today. */
    private function counterDay(Carbon $date, Carbon $earliest): Carbon
    {
        $day = $date->copy()->startOfDay();
        while ($this->attendance->holidayOn($day) !== null && $day->gt($earliest)) {
            $day->subDay();
        }
        while ($this->attendance->holidayOn($day) !== null && $day->lt(today())) {
            $day->addDay();
        }

        return $day->min(today());
    }

    private function reference(PaymentMethod $method, int $n): ?string
    {
        return match ($method) {
            PaymentMethod::Bank => 'Deposit voucher '.(41870 + $n * 13),
            PaymentMethod::Qr => 'QR '.(730154000 + $n * 389),
            default => null,
        };
    }

    /** The accountant hands over the cash of the latest past day with cash receipts (as the cash book page does). */
    private function cashHandOver(User $accountant, User $admin): void
    {
        if (FeeDayClosing::where('user_id', $accountant->id)->exists()) {
            return;
        }
        $cash = fn () => FeePayment::counted()->where('received_by', $accountant->id)->where('method', PaymentMethod::Cash->value);
        $day = $cash()->whereDate('paid_on', '<', today()->toDateString())->max('paid_on');
        if (! $day) {
            return;
        }
        $day = Carbon::parse($day)->startOfDay();
        $total = (int) $cash()->whereDate('paid_on', $day->toDateString())->sum('amount');

        $closing = FeeDayClosing::create([
            'user_id' => $accountant->id, 'closed_on' => $day->toDateString(),
            'cash_total' => $total, 'receipt_count' => $cash()->whereDate('paid_on', $day->toDateString())->count(),
            'handed_over_to' => $admin->id, 'handed_over_at' => $day->copy()->setTime(16, 30),
            'note' => 'Counted with the day\'s receipts at closing time.',
        ]);
        $this->audit->log('fee.cash_book.handed_over', $closing, ['collector' => $accountant->name, 'cash_total' => $total, 'closed_on' => $day->toDateString()]);
    }

    private function expenses(User $accountant): void
    {
        $categories = collect(self::EXPENSE_CATEGORIES)->map(fn (array $category, string $name) => ExpenseCategory::firstOrCreate(
            ['name' => $name], ['code' => $category[0], 'description' => $category[1]],
        ));

        foreach (self::EXPENSES as $n => [$daysAgo, $category, $rupees, $mode, $paidTo, $note]) {
            $date = today()->subDays($daysAgo);
            $expense = Expense::firstOrCreate(['voucher_no' => sprintf('EXP-%d-%04d', $date->year, $n + 1)], [
                'date' => $date->toDateString(), 'expense_category_id' => $categories[$category]->id, 'amount' => $rupees,
                'payment_mode' => $mode, 'paid_to' => $paidTo, 'notes' => $note, 'created_by' => $accountant->id,
            ]);
            if ($expense->wasRecentlyCreated) {
                $this->audit->log('expense.created', $expense, $expense->only(['voucher_no', 'date', 'amount', 'paid_to']));
            }
        }
    }

    /** Salary structures (SSF for some) and last month's payslips, paid by bank transfer on the 1st of this month. */
    private function payroll(PayslipCalculator $calculator): void
    {
        $staff = StaffMember::whereIn('email', array_map(fn (string $key) => DemoSchoolSeeder::email($key), array_keys(self::SALARIES)))->get();
        foreach ($staff as $n => $member) {
            [$basic, $dearness, $houseRent, $other, $ssf, $assessment] = self::SALARIES[strstr((string) $member->email, '@', true)];
            $structure = SalaryStructure::firstOrCreate(['staff_id' => $member->id], [
                'basic_salary' => $basic, 'dearness_allowance' => $dearness, 'hra_allowance' => $houseRent, 'other_allowance' => $other,
                // Staff outside SSF save 10% of the basic salary in the provident fund.
                'pf_deduction' => $ssf ? 0 : intdiv($basic, 10), 'cit_deduction' => 0, 'ssf_enrolled' => $ssf, 'tax_assessment' => $assessment,
                'bank_name' => 'Demo Bank Ltd.', 'bank_account_no' => sprintf('0010-%07d', 4521000 + $member->id), 'status' => 'active',
            ]);
            if ($structure->wasRecentlyCreated) {
                $this->audit->log('payroll.salary_structure.created', $structure, ['staff_id' => $member->id, 'basic_salary' => $basic, 'ssf_enrolled' => $ssf]);
            }
        }

        [$bsYear, $bsMonth] = BsCalendar::parts(today());
        [$payYear, $payMonth] = $bsMonth > 1 ? [$bsYear, $bsMonth - 1] : [$bsYear - 1, 12];
        $existing = Payroll::where('year_bs', $payYear)->where('month_bs', $payMonth)->pluck('staff_id')->all();
        $created = SalaryStructure::where('status', 'active')->orderBy('id')->get()
            ->reject(fn (SalaryStructure $s) => in_array($s->staff_id, $existing, true))
            ->map(fn (SalaryStructure $s) => Payroll::create([
                ...$calculator->fromStructure($s),
                'staff_id' => $s->staff_id, 'year_bs' => $payYear, 'month_bs' => $payMonth,
                'payment_mode' => 'bank_transfer', 'payment_status' => 'unpaid',
            ]))->values();
        if ($created->isEmpty()) {
            return;
        }
        $this->audit->log('payroll.generated', null, [
            'year_bs' => $payYear, 'month_bs' => $payMonth, 'payslips' => $created->count(),
            'total_net_salary' => Money::decimal($created->sum(fn (Payroll $p) => PayslipCalculator::paisa($p->net_salary))),
        ]);

        $paidOn = DemoSchoolSeeder::bs($bsYear, $bsMonth, 1);
        foreach ($created as $payroll) {
            $payroll->update(['payment_status' => 'paid', 'paid_at' => $paidOn, 'payment_mode' => 'bank_transfer']);
            $this->audit->log('payroll.marked_paid', $payroll, [
                'staff_id' => $payroll->staff_id, 'year_bs' => $payYear, 'month_bs' => $payMonth,
                'net_salary' => $payroll->net_salary, 'payment_mode' => 'bank_transfer',
            ]);
        }
    }
}
