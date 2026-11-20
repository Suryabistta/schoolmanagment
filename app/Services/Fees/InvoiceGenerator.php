<?php

namespace App\Services\Fees;

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeInvoiceItem;
use App\Models\Fees\FeeStructure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Bulk invoice generation for one BS month. Safe to run again: students who already have an
 * invoice for that month are skipped. Monthly heads are billed every month; annual and one-time
 * heads only on the student's first invoice of the academic year that does not already include them.
 */
class InvoiceGenerator
{
    /** @return array{created: int, skipped: int} */
    public function generate(AcademicYear $year, int $bsYear, int $bsMonth, Carbon $dueOn, ?int $classId = null): array
    {
        $structures = FeeStructure::with('feeHead')->where('academic_year_id', $year->id)
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->get()->filter(fn ($s) => $s->feeHead->is_active)
            ->sortBy(fn ($s) => [$s->feeHead->sort_order, $s->feeHead->name])
            ->groupBy('school_class_id');

        $enrollments = Enrollment::inYear($year)->whereIn('school_class_id', $structures->keys())
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active->value))
            ->get();

        $existing = FeeInvoice::where('academic_year_id', $year->id)->where('bs_year', $bsYear)->where('bs_month', $bsMonth)
            ->pluck('student_id')->flip();
        $billedHeads = FeeInvoiceItem::query()
            ->join('fee_invoices', 'fee_invoices.id', '=', 'fee_invoice_items.fee_invoice_id')
            ->where('fee_invoices.academic_year_id', $year->id)->whereNotNull('fee_invoice_items.fee_head_id')
            ->get(['fee_invoices.student_id', 'fee_invoice_items.fee_head_id'])
            ->groupBy('student_id')->map(fn ($rows) => $rows->pluck('fee_head_id')->flip());
        $discounts = FeeDiscount::where('academic_year_id', $year->id)->get()->groupBy('student_id');

        $created = 0;
        $skipped = 0;
        foreach ($enrollments as $enrollment) {
            if ($existing->has($enrollment->student_id)) {
                $skipped++;

                continue;
            }

            $lines = $this->lines($structures[$enrollment->school_class_id], $billedHeads->get($enrollment->student_id, collect()), $discounts->get($enrollment->student_id, collect()));
            if ($lines === []) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($enrollment, $year, $bsYear, $bsMonth, $dueOn, $lines) {
                $subtotal = array_sum(array_column($lines, 'amount'));
                $discount = array_sum(array_column($lines, 'discount'));
                $invoice = FeeInvoice::create([
                    'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id, 'academic_year_id' => $year->id,
                    'invoice_no' => $this->nextNumber($bsYear, $bsMonth),
                    'bs_year' => $bsYear, 'bs_month' => $bsMonth, 'issued_on' => today(), 'due_on' => $dueOn,
                    'subtotal' => $subtotal, 'discount' => $discount, 'amount' => $subtotal - $discount,
                    'status' => InvoiceStatus::Unpaid,
                ]);
                $invoice->syncStatus();
                $invoice->save();
                foreach ($lines as $line) {
                    $invoice->items()->create($line);
                }
            });
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * @param  Collection<int, FeeStructure>  $structures
     * @param  Collection<int, int>  $alreadyBilled  fee_head_id => x
     * @param  Collection<int, FeeDiscount>  $discounts
     * @return list<array{fee_head_id: int, description: string, amount: int, discount: int}>
     */
    public function lines(Collection $structures, Collection $alreadyBilled, Collection $discounts): array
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

    private function nextNumber(int $bsYear, int $bsMonth): string
    {
        $prefix = sprintf('%d-%02d-', $bsYear, $bsMonth);
        $last = FeeInvoice::where('invoice_no', 'like', $prefix.'%')->orderByDesc('invoice_no')->value('invoice_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
