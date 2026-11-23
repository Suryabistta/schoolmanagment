<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One paper in an exam routine: a class's subject on a date, with time and room. */
class ExamSchedule extends Model
{
    use BelongsToSchool;

    protected $fillable = ['exam_term_id', 'school_class_id', 'subject_id', 'exam_date', 'starts_at', 'ends_at', 'room'];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(ExamTerm::class, 'exam_term_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function startTime(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    public function endTime(): string
    {
        return substr((string) $this->ends_at, 0, 5);
    }
}
