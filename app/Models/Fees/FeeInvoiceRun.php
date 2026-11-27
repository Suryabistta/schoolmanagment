<?php

namespace App\Models\Fees;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Fees\BsCalendar;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One "generate invoices" request for a BS month (whole school or one class), worked through in
 * chunks by GenerateFeeInvoices. Status: queued → running → completed | failed.
 */
class FeeInvoiceRun extends Model
{
    use BelongsToSchool;

    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    /** A queued or running run not touched for this long has lost its worker: a new run may start. */
    public const STALE_MINUTES = 10;

    protected $fillable = [
        'academic_year_id', 'school_class_id', 'bs_year', 'bs_month', 'due_on', 'status', 'total', 'processed',
        'created_count', 'updated_count', 'skipped_count', 'last_enrollment_id', 'error', 'started_by', 'finished_at',
    ];

    /** Mirrors the column defaults: the generator reads the counters of a run it just created. */
    protected $attributes = [
        'status' => self::QUEUED, 'total' => 0, 'processed' => 0, 'created_count' => 0, 'updated_count' => 0,
        'skipped_count' => 0, 'last_enrollment_id' => 0,
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date', 'finished_at' => 'datetime', 'bs_year' => 'integer', 'bs_month' => 'integer',
            'total' => 'integer', 'processed' => 'integer', 'created_count' => 'integer', 'updated_count' => 'integer',
            'skipped_count' => 'integer', 'last_enrollment_id' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /** Queued or running and still being worked on. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::QUEUED, self::RUNNING])->where('updated_at', '>=', now()->subMinutes(self::STALE_MINUTES));
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::COMPLETED, self::FAILED], true);
    }

    public function periodLabel(): string
    {
        return BsCalendar::monthName($this->bs_month).' '.$this->bs_year;
    }

    public function percent(): int
    {
        return $this->total > 0 ? (int) min(100, floor($this->processed * 100 / $this->total)) : ($this->isFinished() ? 100 : 0);
    }
}
