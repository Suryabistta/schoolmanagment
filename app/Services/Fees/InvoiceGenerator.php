<?php

namespace App\Services\Fees;

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\BedAllocation;
use App\Models\Enrollment;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeInvoiceItem;
use App\Models\Fees\FeeInvoiceRun;
use App\Models\Fees\FeeStructure;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Services\ModuleManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Monthly invoice generation for one BS month, in chunks of students (one transaction and a handful of
 * queries per chunk). Each student's invoice has the class fee structure plus, when those modules are on,
 * the bus fare of a transport assignment and the room fee of a hostel bed held at any time in that month
 * (fee heads "Transport" and "Hostel", created when first needed).
 *
 * Safe to run again: an invoice that already exists for the month only gets the lines it is missing
 * (for example a bus assignment made after the first run); lines already on it are never changed or removed.
 * Monthly heads are billed every month; annual and one-time heads only on the student's first invoice of
 * the academic year that does not already include them. A student holding an advance has it applied.
 */
class InvoiceGenerator
{
    public const CHUNK = 100;

    public const TRANSPORT_HEAD = 'Transport';

    public const HOSTEL_HEAD = 'Hostel';

    /** @var array<int, Collection<int, Collection<int, FeeStructure>>> class fee structures per academic year, grouped by class */
    private array $structures = [];

    /** @var array<string, ?FeeHead> */
    private array $heads = [];

    public function __construct(private PaymentService $payments, private ModuleManager $modules) {}

    /** The enrollments a generation covers: active students in that academic year (one class, or every class). */
    public function enrollments(AcademicYear|int $year, ?int $classId = null): Builder
    {
        return Enrollment::inYear($year)
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->whereHas('student', fn ($query) => $query->where('status', StudentStatus::Active->value));
    }

    /**
     * Generate the whole month in one go.
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function generate(AcademicYear $year, int $bsYear, int $bsMonth, Carbon $dueOn, ?int $classId = null): array
    {
        $totals = ['created' => 0, 'updated' => 0, 'skipped' => 0];
        $this->enrollments($year, $classId)->chunkById(self::CHUNK, function (Collection $enrollments) use ($year, $bsYear, $bsMonth, $dueOn, &$totals) {
            foreach ($this->generateFor($enrollments, $year, $bsYear, $bsMonth, $dueOn) as $key => $count) {
                $totals[$key] += $count;
            }
        });

        return $totals;
    }

    /**
     * Work through a run chunk by chunk, saving progress after each one, until every enrollment is done
     * (returns true) or the deadline passes (returns false: continue in another job).
     */
    public function continueRun(FeeInvoiceRun $run, ?Carbon $deadline = null): bool
    {
        $year = AcademicYear::findOrFail($run->academic_year_id);
        do {
            $chunk = $this->enrollments($year, $run->school_class_id)->where('id', '>', $run->last_enrollment_id)
                ->orderBy('id')->limit(self::CHUNK)->get();
            if ($chunk->isEmpty()) {
                return true;
            }

            $result = $this->generateFor($chunk, $year, $run->bs_year, $run->bs_month, $run->due_on);
            $run->forceFill([
                'processed' => $run->processed + $chunk->count(),
                'created_count' => $run->created_count + $result['created'],
                'updated_count' => $run->updated_count + $result['updated'],
                'skipped_count' => $run->skipped_count + $result['skipped'],
                'last_enrollment_id' => $chunk->last()->id,
            ])->save();
        } while ($deadline === null || now()->lt($deadline));

        return false;
    }

    /**
     * Bill one chunk of enrollments for the month.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return array{created: int, updated: int, skipped: int}
     */
    public function generateFor(Collection $enrollments, AcademicYear $year, int $bsYear, int $bsMonth, Carbon $dueOn): array
    {
        $studentIds = $enrollments->pluck('student_id')->unique()->values()->all();
        $structures = $this->structuresFor($year);
        $existing = FeeInvoice::monthly()->with('items:id,fee_invoice_id,fee_head_id')
            ->where('academic_year_id', $year->id)->where('bs_year', $bsYear)->where('bs_month', $bsMonth)
            ->whereIn('student_id', $studentIds)->get()->keyBy('student_id');
        $billedHeads = FeeInvoiceItem::query()
            ->join('fee_invoices', 'fee_invoices.id', '=', 'fee_invoice_items.fee_invoice_id')
            ->where('fee_invoices.academic_year_id', $year->id)->where('fee_invoices.kind', InvoiceKind::Monthly->value)
            ->whereIn('fee_invoices.student_id', $studentIds)->whereNotNull('fee_invoice_items.fee_head_id')
            ->get(['fee_invoices.student_id', 'fee_invoice_items.fee_head_id'])
            ->groupBy('student_id')->map(fn ($rows) => $rows->pluck('fee_head_id')->flip());
        $discounts = FeeDiscount::where('academic_year_id', $year->id)->whereIn('student_id', $studentIds)->get()->groupBy('student_id');

        $range = BsCalendar::monthRange($bsYear, $bsMonth);
        $fares = $range ? $this->transportFares($studentIds, $year, ...$range) : [];
        $roomFees = $range ? $this->hostelFees($studentIds, ...$range) : [];

        $new = [];
        $topUps = [];
        $skipped = 0;
        foreach ($enrollments as $enrollment) {
            $studentId = $enrollment->student_id;
            $invoice = $existing->get($studentId);
            $studentDiscounts = $discounts->get($studentId, collect());
            // Whole-invoice fixed discounts were already taken off an existing invoice: not again on added lines.
            $lines = $this->lines($structures->get($enrollment->school_class_id, collect()), $billedHeads->get($studentId, collect()), $studentDiscounts, wholeInvoiceFixed: $invoice === null);
            $classHeads = array_column($lines, 'fee_head_id');
            foreach ([self::TRANSPORT_HEAD => $fares[$studentId] ?? 0, self::HOSTEL_HEAD => $roomFees[$studentId] ?? 0] as $headName => $amount) {
                // A head is billed once per invoice: a class-wide amount for the same head in the fee structure wins.
                foreach ($this->extraLine($headName, $amount, $studentDiscounts) as $line) {
                    if (! in_array($line['fee_head_id'], $classHeads, true)) {
                        $lines[] = $line;
                    }
                }
            }

            if ($invoice) {
                $onInvoice = $invoice->items->pluck('fee_head_id')->filter()->flip();
                $missing = array_values(array_filter($lines, fn (array $line) => ! $onInvoice->has($line['fee_head_id'])));
                if ($missing === []) {
                    $skipped++;
                } else {
                    $topUps[] = [$invoice, $missing];
                }
            } elseif ($lines === []) {
                $skipped++;
            } else {
                $new[] = [$enrollment, $lines];
            }
        }

        DB::transaction(function () use ($new, $topUps, $year, $bsYear, $bsMonth, $dueOn) {
            $this->insertInvoices($new, $year, $bsYear, $bsMonth, $dueOn);
            foreach ($topUps as [$invoice, $lines]) {
                $this->addLines($invoice, $lines);
            }

            // Money the students already left with the school pays the new bills (library fines wait for the counter).
            $billed = [...array_map(fn (array $row) => $row[0]->student_id, $new), ...array_map(fn (array $row) => $row[0]->student_id, $topUps)];
            if ($billed !== []) {
                $holding = FeeCreditEntry::whereIn('student_id', $billed)->balances()->pluck('student_id');
                foreach (Student::withTrashed()->whereIn('id', $holding)->get() as $student) {
                    $this->payments->applyAdvance($student, includeLibraryFines: false);
                }
            }
        });

        return ['created' => count($new), 'updated' => count($topUps), 'skipped' => $skipped];
    }

    /**
     * Class fee lines for one student.
     *
     * @param  Collection<int, FeeStructure>  $structures
     * @param  Collection<int, int>  $alreadyBilled  fee_head_id => x
     * @param  Collection<int, FeeDiscount>  $discounts
     * @param  bool  $wholeInvoiceFixed  take whole-invoice fixed discounts off these lines (a new invoice)
     * @return list<array{fee_head_id: int, description: string, amount: int, discount: int}>
     */
    public function lines(Collection $structures, Collection $alreadyBilled, Collection $discounts, bool $wholeInvoiceFixed = true): array
    {
        $lines = [];
        foreach ($structures as $structure) {
            $head = $structure->feeHead;
            if ($head->frequency !== FeeFrequency::Monthly && $alreadyBilled->has($head->id)) {
                continue;
            }
            $amount = $structure->amount;
            $off = 0;
            foreach ($discounts as $d) {
                if ($d->fee_head_id === $head->id || ($d->fee_head_id === null && $d->type === 'percent')) {
                    $off += $d->type === 'percent' ? intdiv($amount * min(100, $d->value), 100) : $d->value;
                }
            }
            $lines[] = ['fee_head_id' => $head->id, 'description' => $head->name, 'amount' => $amount, 'discount' => min($amount, $off)];
        }

        if (! $wholeInvoiceFixed) {
            return $lines;
        }

        // Whole-invoice fixed discounts come off the remaining total, line by line.
        $fixed = $discounts->filter(fn ($d) => $d->fee_head_id === null && $d->type === 'fixed')->sum('value');
        foreach ($lines as &$line) {
            if ($fixed <= 0) {
                break;
            }
            $take = min($fixed, $line['amount'] - $line['discount']);
            $line['discount'] += $take;
            $fixed -= $take;
        }

        return $lines;
    }

    /**
     * A transport or hostel line. Only discounts given for that head apply (whole-invoice discounts and
     * scholarships cover class fees). Nothing when the amount is 0 or the school switched the head off.
     *
     * @param  Collection<int, FeeDiscount>  $discounts
     * @return list<array{fee_head_id: int, description: string, amount: int, discount: int}>
     */
    private function extraLine(string $headName, int $amount, Collection $discounts): array
    {
        if ($amount <= 0) {
            return [];
        }
        $head = $this->heads[$headName] ??= FeeHead::ensure($headName, FeeFrequency::Monthly);
        if (! $head->is_active) {
            return [];
        }

        $off = 0;
        foreach ($discounts->where('fee_head_id', $head->id) as $d) {
            $off += $d->type === 'percent' ? intdiv($amount * min(100, $d->value), 100) : $d->value;
        }

        return [['fee_head_id' => $head->id, 'description' => $head->name, 'amount' => $amount, 'discount' => min($amount, $off)]];
    }

    /**
     * Monthly bus fare (paisa) per student whose transport assignment for this academic year ran at any time
     * in the month: assigned (created) before the month ended, and still active or discontinued
     * (last updated) on or after its first day.
     *
     * @param  list<int>  $studentIds
     * @return array<int, int>
     */
    private function transportFares(array $studentIds, AcademicYear $year, Carbon $start, Carbon $end): array
    {
        if (! $this->modules->enabled('transport')) {
            return [];
        }

        return StudentTransport::with('pickupPoint:id,monthly_fare')
            ->whereIn('student_id', $studentIds)
            ->where(fn ($query) => $query->where('academic_year_id', $year->id)->orWhereNull('academic_year_id'))
            ->where('created_at', '<=', $end->copy()->endOfDay())
            ->where(fn ($query) => $query->where('status', 'active')->orWhere('updated_at', '>=', $start->copy()->startOfDay()))
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $rows) => (int) $rows->max(fn (StudentTransport $row) => Money::parse((string) $row->pickupPoint?->monthly_fare) ?? 0))
            ->filter()
            ->all();
    }

    /**
     * Monthly room fee (paisa) per student who held a hostel bed at any time in the month: allocated on or
     * before its last day and not vacated before its first day. Charged once, at the dearest room of the month.
     *
     * @param  list<int>  $studentIds
     * @return array<int, int>
     */
    private function hostelFees(array $studentIds, Carbon $start, Carbon $end): array
    {
        if (! $this->modules->enabled('hostel')) {
            return [];
        }

        return BedAllocation::with('room:id,monthly_fee')
            ->whereIn('student_id', $studentIds)
            ->whereDate('allocated_at', '<=', $end)
            ->where(fn ($query) => $query->whereDate('vacated_at', '>=', $start)
                ->orWhere(fn ($open) => $open->whereNull('vacated_at')->where('status', '!=', 'vacated')))
            ->get()
            ->groupBy('student_id')
            ->map(fn (Collection $rows) => (int) $rows->max(fn (BedAllocation $row) => Money::parse((string) $row->room?->monthly_fee) ?? 0))
            ->filter()
            ->all();
    }

    /**
     * Insert new invoices and their lines in bulk (inside the chunk's transaction).
     *
     * @param  list<array{0: Enrollment, 1: list<array{fee_head_id: int, description: string, amount: int, discount: int}>}>  $new
     */
    private function insertInvoices(array $new, AcademicYear $year, int $bsYear, int $bsMonth, Carbon $dueOn): void
    {
        if ($new === []) {
            return;
        }

        $model = new FeeInvoice;
        $schoolId = current_school()->id;
        $now = $model->fromDateTime(now());
        $sequence = FeeInvoice::lastNumber($bsYear, $bsMonth);
        $rows = [];
        foreach ($new as [$enrollment, $lines]) {
            $subtotal = array_sum(array_column($lines, 'amount'));
            $discount = array_sum(array_column($lines, 'discount'));
            $rows[] = [
                'school_id' => $schoolId, 'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id,
                'academic_year_id' => $year->id, 'kind' => InvoiceKind::Monthly->value,
                'invoice_no' => FeeInvoice::numberFor($bsYear, $bsMonth, ++$sequence),
                'bs_year' => $bsYear, 'bs_month' => $bsMonth, 'charge_no' => 0,
                'issued_on' => $model->fromDateTime(today()), 'due_on' => $model->fromDateTime($dueOn),
                'subtotal' => $subtotal, 'discount' => $discount, 'amount' => $subtotal - $discount, 'fine' => 0, 'paid' => 0,
                // A fully discounted bill is already settled.
                'status' => ($subtotal - $discount === 0 ? InvoiceStatus::Paid : InvoiceStatus::Unpaid)->value,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        FeeInvoice::insert($rows);

        $ids = FeeInvoice::whereIn('invoice_no', array_column($rows, 'invoice_no'))->pluck('id', 'invoice_no');
        $items = [];
        foreach ($new as $index => [, $lines]) {
            foreach ($lines as $line) {
                $items[] = ['school_id' => $schoolId, 'fee_invoice_id' => $ids[$rows[$index]['invoice_no']], ...$line, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($items, 500) as $batch) {
            FeeInvoiceItem::insert($batch);
        }
    }

    /** @param  list<array{fee_head_id: int, description: string, amount: int, discount: int}>  $lines */
    private function addLines(FeeInvoice $invoice, array $lines): void
    {
        $invoice = FeeInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
        foreach ($lines as $line) {
            $invoice->items()->create($line);
        }
        $invoice->subtotal += array_sum(array_column($lines, 'amount'));
        $invoice->discount += array_sum(array_column($lines, 'discount'));
        $invoice->amount = $invoice->subtotal - $invoice->discount;
        $invoice->syncStatus();
        $invoice->save();
    }

    /** @return Collection<int, Collection<int, FeeStructure>> active heads' structures for the year, in head order, by class */
    private function structuresFor(AcademicYear $year): Collection
    {
        return $this->structures[$year->id] ??= FeeStructure::with('feeHead')->where('academic_year_id', $year->id)->get()
            ->filter(fn ($s) => $s->feeHead->is_active)
            ->sortBy(fn ($s) => [$s->feeHead->sort_order, $s->feeHead->name])
            ->groupBy('school_class_id');
    }
}
