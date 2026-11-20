<?php

namespace App\Models\Fees;

use App\Enums\Fees\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\Fees\BsCalendar;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A student's bill for one BS month. Amounts in paisa; balance = amount + fine - paid. */
class FeeInvoice extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'student_id', 'enrollment_id', 'academic_year_id', 'invoice_no', 'bs_year', 'bs_month',
        'issued_on', 'due_on', 'subtotal', 'discount', 'amount', 'fine', 'paid', 'status',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date', 'due_on' => 'date', 'status' => InvoiceStatus::class,
            'subtotal' => 'integer', 'discount' => 'integer', 'amount' => 'integer', 'fine' => 'integer', 'paid' => 'integer',
            'bs_year' => 'integer', 'bs_month' => 'integer',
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

    public function balance(): int
    {
        return max(0, $this->amount + $this->fine - $this->paid);
    }

    public function periodLabel(): string
    {
        return BsCalendar::monthName($this->bs_month).' '.$this->bs_year;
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
}
