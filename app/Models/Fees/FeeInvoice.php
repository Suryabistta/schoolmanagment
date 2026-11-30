<?php

namespace App\Models\Fees;

use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\BookIssue;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Services\Fees\BsCalendar;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A student's bill. Amounts in paisa; balance = amount + fine - paid.
 * Kind "monthly": the generator's bill for one BS month (one per student and month).
 * Kind "charge": a one-off charge (exam form, uniform, tour, library fine) dated in a BS month;
 * charge_no numbers a student's charges within the month. Charges never get a late fine.
 * book_issue_id: a library fine, posted when a book came back late. It is never paid automatically from the
 * student's advance; it waits for the counter.
 */
class FeeInvoice extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'student_id', 'enrollment_id', 'academic_year_id', 'kind', 'invoice_no', 'bs_year', 'bs_month', 'charge_no', 'description',
        'issued_on', 'due_on', 'subtotal', 'discount', 'amount', 'fine', 'paid', 'status', 'created_by', 'book_issue_id',
    ];

    protected $attributes = [
        'kind' => 'monthly',
        'charge_no' => 0,
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date', 'due_on' => 'date', 'status' => InvoiceStatus::class, 'kind' => InvoiceKind::class,
            'subtotal' => 'integer', 'discount' => 'integer', 'amount' => 'integer', 'fine' => 'integer', 'paid' => 'integer',
            'bs_year' => 'integer', 'bs_month' => 'integer', 'charge_no' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The late book return a library fine was posted for. */
    public function bookIssue(): BelongsTo
    {
        return $this->belongsTo(BookIssue::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class)->orderBy('id');
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->where('status', '!=', InvoiceStatus::Paid->value);
    }

    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('kind', InvoiceKind::Monthly->value);
    }

    public function scopeCharges(Builder $query): Builder
    {
        return $query->where('kind', InvoiceKind::Charge->value);
    }

    public function isCharge(): bool
    {
        return $this->kind === InvoiceKind::Charge;
    }

    /** A library fine posted by a late book return (waits for the counter: the advance never pays it automatically). */
    public function isLibraryFine(): bool
    {
        return ($this->attributes['book_issue_id'] ?? null) !== null;
    }

    public function balance(): int
    {
        return max(0, $this->amount + $this->fine - $this->paid);
    }

    /** "Mangsir 2083", or for a one-off charge "Mangsir 2083 · Exam form fee" (in the current language). */
    public function periodLabel(): string
    {
        $month = BsCalendar::monthLabel($this->bs_year, $this->bs_month);

        return $this->isCharge() && $this->description ? $month.' · '.$this->description : $month;
    }

    /** Recalculate status from amounts (call after changing paid/fine). */
    public function syncStatus(): void
    {
        $this->status = match (true) {
            $this->paid <= 0 => $this->amount + $this->fine === 0 ? InvoiceStatus::Paid : InvoiceStatus::Unpaid,
            $this->paid >= $this->amount + $this->fine => InvoiceStatus::Paid,
            default => InvoiceStatus::Partial,
        };
    }

    /**
     * The next invoice number for a BS month ("2083-08-0042"), shared by monthly bills and charges.
     * Call inside a transaction: the row lock keeps two writers from taking the same number.
     */
    public static function nextNumber(int $bsYear, int $bsMonth): string
    {
        return self::numberFor($bsYear, $bsMonth, self::lastNumber($bsYear, $bsMonth) + 1);
    }

    /** Highest sequence used in a BS month so far (0 if none); locks those rows. Call inside a transaction. */
    public static function lastNumber(int $bsYear, int $bsMonth): int
    {
        $prefix = sprintf('%d-%02d-', $bsYear, $bsMonth);
        // Longest first: "…-10000" sorts below "…-9999" as text.
        $last = self::where('invoice_no', 'like', $prefix.'%')->lockForUpdate()
            ->orderByRaw('length(invoice_no) desc')->orderByDesc('invoice_no')->value('invoice_no');

        return $last ? (int) substr($last, strlen($prefix)) : 0;
    }

    public static function numberFor(int $bsYear, int $bsMonth, int $sequence): string
    {
        return sprintf('%d-%02d-', $bsYear, $bsMonth).str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
