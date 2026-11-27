<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Marks obtained by one enrollment in one subject in one exam term. Null marks = not entered. */
class Mark extends Model
{
    use BelongsToSchool;

    protected $fillable = ['exam_term_id', 'enrollment_id', 'subject_id', 'theory', 'practical', 'absent', 'entered_by'];

    protected function casts(): array
    {
        return ['theory' => 'float', 'practical' => 'float', 'absent' => 'boolean'];
    }

    /** Absent, or theory (and practical, when the subject has one) entered. Anything else is a missing mark. */
    public function isCompleteFor(Subject $subject): bool
    {
        return $this->absent || ($this->theory !== null && (! $subject->hasPractical() || $this->practical !== null));
    }

    public function examTerm(): BelongsTo
    {
        return $this->belongsTo(ExamTerm::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
