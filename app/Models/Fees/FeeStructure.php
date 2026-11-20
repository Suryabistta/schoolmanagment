<?php

namespace App\Models\Fees;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Amount (paisa) of one fee head for one class in one academic year. */
class FeeStructure extends Model
{
    use BelongsToSchool;

    protected $fillable = ['academic_year_id', 'school_class_id', 'fee_head_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
