<?php

namespace App\Services\Homework;

use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Photos of finished homework, sent from the app:
 * - a student, or a parent for their own child, sends 1–3 photos (and a short note) for homework of the
 *   child's own section; sending again replaces them, until the teacher marks it seen;
 * - teachers of the section (Roster) and school admins see who sent it and who has not, open the photos
 *   and mark each one seen with an optional comment (audited);
 * - photos are re-encoded (no location data) and kept on the private disk, shown through short-lived
 *   signed links (MediaService::signedRoute).
 */
class HomeworkSubmissions
{
    public function __construct(private MediaService $media, private Roster $roster, private AuditLogger $audit) {}

    /** The homework is for the child's current section. */
    public function isFor(Homework $homework, Student $student): bool
    {
        return $student->currentEnrollment?->section_id === $homework->section_id;
    }

    public function canReview(User $user, Homework $homework): bool
    {
        return $user->is_active && $this->roster->canAccessSection($user, $homework->section);
    }

    public function find(Homework $homework, Student $student): ?HomeworkSubmission
    {
        return HomeworkSubmission::where('homework_id', $homework->id)->where('student_id', $student->id)->first();
    }

    /**
     * Saves the child's photos, replacing an earlier submission that the teacher has not seen yet.
     *
     * @param  list<UploadedFile>  $photos
     */
    public function submit(Homework $homework, Student $student, Guardian|Student $by, array $photos, ?string $note): HomeworkSubmission
    {
        abort_unless($this->isFor($homework, $student), 403, 'This homework is not for your class.');
        $submission = $this->find($homework, $student);
        if ($submission?->isSeen()) {
            throw ValidationException::withMessages(['photos' => 'The teacher has already seen this homework, so it can no longer be changed.']);
        }

        $paths = [];
        try {
            foreach (array_slice($photos, 0, HomeworkSubmission::MAX_PHOTOS) as $photo) {
                $paths[] = $this->media->storeImage($photo, 'homework-submissions', 1600, 80, MediaService::PRIVATE_DISK);
            }
            $previous = $submission?->photos ?? [];
            $submission ??= new HomeworkSubmission(['homework_id' => $homework->id, 'student_id' => $student->id]);
            $submission->fill(['photos' => $paths, 'note' => filled($note) ? trim($note) : null, 'submitted_at' => now()]);
            $submission->submittedBy()->associate($by);
            $submission->save();
        } catch (Throwable $e) {
            array_map(fn (string $path) => $this->media->delete($path, MediaService::PRIVATE_DISK), $paths);

            throw $e;
        }
        array_map(fn (string $path) => $this->media->delete($path, MediaService::PRIVATE_DISK), $previous);

        return $submission;
    }

    /** Marks a submission seen (or changes the comment on one already seen). */
    public function markSeen(HomeworkSubmission $submission, User $by, ?string $comment): HomeworkSubmission
    {
        abort_unless($this->canReview($by, $submission->homework), 403, 'You can only check homework of your own classes.');
        $submission->update([
            'seen_at' => $submission->seen_at ?? now(),
            'seen_by' => $by->id,
            'teacher_comment' => filled($comment) ? trim($comment) : null,
        ]);
        $this->audit->log('homework.submission_seen', $submission, ['homework_id' => $submission->homework_id, 'student_id' => $submission->student_id]);

        return $submission;
    }

    /**
     * Who in the homework's section has sent it and who has not (active students of that year, by roll).
     *
     * @return array{students: Collection<int, Student>, submissions: Collection<int, HomeworkSubmission>}
     */
    public function forClass(Homework $homework): array
    {
        $students = $this->roster->studentsIn($homework->section, $homework->academicYear);
        $submissions = HomeworkSubmission::where('homework_id', $homework->id)
            ->with(['student.currentEnrollment', 'submittedBy', 'seenBy'])
            ->get()->keyBy('student_id');

        return ['students' => $students, 'submissions' => $submissions];
    }

    /**
     * The app's view of one submission.
     *
     * @return array{id: int, photos: list<string>, note: ?string, submitted_bs: ?string, submitted_by: string, submitted_by_name: ?string, is_late: bool, seen: bool, seen_bs: ?string, seen_by: ?string, teacher_comment: ?string}
     */
    public function json(HomeworkSubmission $submission, Homework $homework): array
    {
        $by = $submission->submittedBy;

        return [
            'id' => $submission->id,
            'photos' => $submission->signedPhotoUrls(),
            'note' => $submission->note,
            'submitted_bs' => NepaliDate::bs($submission->submitted_at, 'Y-m-d').' '.$submission->submitted_at->format('H:i'),
            'submitted_by' => $by instanceof Guardian ? 'guardian' : 'student',
            'submitted_by_name' => $by instanceof Guardian ? $by->name : ($by instanceof Student ? $by->fullName() : null),
            'is_late' => $homework->due_on !== null && $submission->submitted_at->gt($homework->due_on->copy()->endOfDay()),
            'seen' => $submission->isSeen(),
            'seen_bs' => $submission->seen_at ? NepaliDate::bs($submission->seen_at, 'Y-m-d') : null,
            'seen_by' => $submission->seenBy?->name,
            'teacher_comment' => $submission->teacher_comment,
        ];
    }

    /** Status of a submission for the homework list: not_submitted, submitted or seen. */
    public static function status(?HomeworkSubmission $submission): string
    {
        return match (true) {
            $submission === null => 'not_submitted',
            $submission->isSeen() => 'seen',
            default => 'submitted',
        };
    }

    /**
     * Files of the given submissions, for deleting them with their homework or student.
     *
     * @param  Collection<int, HomeworkSubmission>  $submissions
     * @return list<string>
     */
    public static function photoPaths(Collection $submissions): array
    {
        return $submissions->flatMap(fn (HomeworkSubmission $s) => $s->photos ?? [])->values()->all();
    }
}
