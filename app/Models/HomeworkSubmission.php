<?php

namespace App\Models;

use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A student's finished homework, sent from the app as 1–3 photos (kept on the private disk) by the student
 * or a parent. One per homework and student; it can be replaced until the teacher marks it seen.
 * Rules: App\Services\Homework\HomeworkSubmissions.
 */
class HomeworkSubmission extends Model
{
    use BelongsToSchool;

    public const MAX_PHOTOS = 3;

    protected $fillable = ['homework_id', 'student_id', 'photos', 'note', 'submitted_at', 'seen_at', 'seen_by', 'teacher_comment'];

    protected function casts(): array
    {
        return ['photos' => 'array', 'submitted_at' => 'datetime', 'seen_at' => 'datetime'];
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** The Guardian or Student who sent it. */
    public function submittedBy(): MorphTo
    {
        return $this->morphTo();
    }

    public function seenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seen_by');
    }

    public function isSeen(): bool
    {
        return $this->seen_at !== null;
    }

    /**
     * For the mobile app: one short-lived signed link per photo (no sign-in needed).
     *
     * @return list<string>
     */
    public function signedPhotoUrls(): array
    {
        return array_map(
            fn (int $index) => MediaService::signedRoute('media.homework-submission', ['submission' => $this->id, 'photo' => $index]),
            array_keys(array_values($this->photos ?? [])),
        );
    }
}
