<?php

namespace App\Services\Fees;

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Enrollment;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePaymentAllocation;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * One-off charges (exam form fee, uniform, tour, fine). Each is its own invoice (kind "charge") dated in a
 * BS month, so it shows in dues and is collected like any other invoice; a student holding an advance has
 * it applied straight away, except to library fines, which wait for the counter. Charges never get a late fine.
 */
class ChargeService
{
    public const LIBRARY_FINE_HEAD = 'Library fine';

    public function __construct(private PaymentService $payments, private FeeSettings $settings, private AuditLogger $audit) {}

    /**
     * Charge each of these enrollments' students (all in the current academic year).
     * $bookIssue: the late book return a library fine is for (one student).
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, FeeInvoice> the charges created
     */
    public function add(Collection $enrollments, FeeHead $head, int $amount, int $bsYear, int $bsMonth, ?Carbon $dueOn = null, ?string $note = null, ?User $by = null, ?Section $section = null, ?BookIssue $bookIssue = null): Collection
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('The amount must be more than zero.');
        }
        $dueOn ??= $this->defaultDueDate($bsYear, $bsMonth);
        $description = mb_substr($note ? $head->name.': '.$note : $head->name, 0, 150);

        $charges = DB::transaction(function () use ($enrollments, $head, $amount, $bsYear, $bsMonth, $dueOn, $description, $by, $bookIssue) {
            $sequence = FeeInvoice::lastNumber($bsYear, $bsMonth);
            $charges = collect();
            foreach ($enrollments as $enrollment) {
                $chargeNo = (int) FeeInvoice::where('student_id', $enrollment->student_id)->where('academic_year_id', $enrollment->academic_year_id)
                    ->where('bs_year', $bsYear)->where('bs_month', $bsMonth)->lockForUpdate()->max('charge_no') + 1;
                $invoice = FeeInvoice::create([
                    'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id, 'academic_year_id' => $enrollment->academic_year_id,
                    'kind' => InvoiceKind::Charge, 'invoice_no' => FeeInvoice::numberFor($bsYear, $bsMonth, ++$sequence),
                    'bs_year' => $bsYear, 'bs_month' => $bsMonth, 'charge_no' => $chargeNo, 'description' => $description,
                    'issued_on' => today(), 'due_on' => $dueOn, 'subtotal' => $amount, 'discount' => 0, 'amount' => $amount,
                    'status' => InvoiceStatus::Unpaid, 'created_by' => $by?->id, 'book_issue_id' => $bookIssue?->id,
                ]);
                $invoice->items()->create(['fee_head_id' => $head->id, 'description' => $description, 'amount' => $amount, 'discount' => 0]);
                $charges->push($invoice);
            }

            // Money the student already left with the school pays the new charge (library fines wait for the counter).
            $holding = FeeCreditEntry::whereIn('student_id', $charges->pluck('student_id'))->balances()->pluck('student_id');
            foreach (Student::withTrashed()->whereIn('id', $holding)->get() as $student) {
                $this->payments->applyAdvance($student, $by, includeLibraryFines: false);
            }

            return $charges;
        });

        if ($charges->isNotEmpty()) {
            $this->audit->log('fee.charge.added', $charges->count() === 1 ? $charges->first() : ($section ?? $head), array_filter([
                'fee_head' => $head->name, 'amount' => $amount, 'period' => BsCalendar::monthName($bsMonth).' '.$bsYear,
                'due_on' => $dueOn->toDateString(), 'note' => $note, 'students' => $charges->count(),
                'invoice_no' => $charges->count() === 1 ? $charges->first()->invoice_no : null,
                'book_issue_id' => $bookIssue?->id,
            ], fn ($value) => $value !== null));
        }

        return $charges->map->fresh();
    }

    /**
     * Post a library overdue fine to the student's fees (head "Library fine", this BS month, due today). It is
     * not paid from the student's advance automatically: it waits for the counter.
     */
    public function libraryFine(Student $student, int $amount, string $note, ?User $by = null, ?BookIssue $bookIssue = null): ?FeeInvoice
    {
        $enrollment = Enrollment::where('student_id', $student->id)->whereIn('academic_year_id', AcademicYear::current()->select('id'))->first();
        [$bsYear, $bsMonth] = BsCalendar::parts(today()) ?? [null, null];
        if (! $enrollment || ! $bsYear || $amount <= 0) {
            return null;
        }

        return $this->add(collect([$enrollment]), FeeHead::ensure(self::LIBRARY_FINE_HEAD, FeeFrequency::OneTime), $amount, $bsYear, $bsMonth, today(), $note, $by, bookIssue: $bookIssue)->first();
    }

    /**
     * Remove a charge added by mistake. Only while nothing has been paid or planned against it.
     * Removing a library fine also clears the fine recorded on the book issue.
     */
    public function remove(FeeInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = FeeInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $invoice->isCharge()) {
                throw new InvalidArgumentException('Only one-off charges can be removed.');
            }
            if ($invoice->paid > 0 || FeePaymentAllocation::where('fee_invoice_id', $invoice->id)->exists()) {
                throw new InvalidArgumentException('This charge has a payment (or a bank deposit awaiting approval) against it. Cancel that receipt first.');
            }

            $invoice->items()->delete();
            $invoice->delete();
            if ($invoice->isLibraryFine()) {
                BookIssue::whereKey($invoice->book_issue_id)->update(['fine_amount' => 0]);
            }

            $this->audit->log('fee.charge.removed', $invoice, array_filter([
                'invoice_no' => $invoice->invoice_no, 'student_id' => $invoice->student_id, 'amount' => $invoice->amount, 'description' => $invoice->description,
                'book_issue_id' => $invoice->book_issue_id,
            ], fn ($value) => $value !== null));
        });
    }

    /** The school's due day of that BS month, but never in the past (a charge added late is not overdue at once). */
    public function defaultDueDate(int $bsYear, int $bsMonth): Carbon
    {
        $dueOn = BsCalendar::toAd($bsYear, $bsMonth, $this->settings->dueDay()) ?? today();

        return $dueOn->lt(today()) ? today() : $dueOn;
    }
}
