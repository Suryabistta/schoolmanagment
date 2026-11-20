<?php

namespace App\Models\Fees;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Services\Fees\Money;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's discount or scholarship for one academic year. Percent (value 1–100) or fixed (paisa).
 * With a fee head it applies to that head on every invoice; without one, a fixed amount comes
 * off each invoice once and a percentage comes off every line.
 */
class FeeDiscount extends Model
{
    use BelongsToSchool;

    public const KINDS = ['discount' => 'Discount', 'scholarship' => 'Scholarship'];

    public const TYPES = ['percent' => 'Percentage', 'fixed' => 'Fixed amount'];

    protected $fillable = ['student_id', 'academic_year_id', 'fee_head_id', 'kind', 'type', 'value', 'reason'];

    protected function casts(): array
    {
        return ['value' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function valueLabel(): string
    {
        return $this->type === 'percent' ? $this->value.'%' : Money::format($this->value);
    }
}
