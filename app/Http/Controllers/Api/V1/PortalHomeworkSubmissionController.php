<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\User;
use App\Rules\ImagePixelLimit;
use App\Services\Homework\HomeworkSubmissions;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolFeatures;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Photos of finished homework in the app. Students and parents (?student=) send and replace them for
 * the child's own class; teachers of the section and school admins see who sent it and mark it seen.
 * Rules: App\Services\Homework\HomeworkSubmissions.
 * With the school's "homework photo submissions" switch off (SchoolFeatures::HOMEWORK_SUBMISSIONS) families
 * can no longer open or send one; teachers keep the list and "seen", so photos already sent still get checked.
 */
class PortalHomeworkSubmissionController extends ApiController
{
    public function __construct(private PortalAccess $access, private HomeworkSubmissions $submissions, private SchoolFeatures $features) {}

    /** Family: this homework and the child's submission (if any). */
    public function show(Request $request, Homework $homework): JsonResponse
    {
        $student = $this->familyChild($request, $homework);
        $submission = $this->submissions->find($homework, $student);

        return response()->json(['data' => $this->familyJson($homework, $submission)]);
    }

    /** Family: send (or replace) 1–3 photos and an optional note. */
    public function store(Request $request, Homework $homework): JsonResponse
    {
        $student = $this->familyChild($request, $homework);
        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.HomeworkSubmission::MAX_PHOTOS],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', new ImagePixelLimit],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['photos.*' => 'photo']);
        $existed = $this->submissions->find($homework, $student) !== null;

        $submission = $this->submissions->submit($homework, $student, $request->user(), array_values($request->file('photos')), $data['note'] ?? null);

        return response()->json(['data' => $this->familyJson($homework, $submission)], $existed ? 200 : 201);
    }

    /** Teachers of the section and admins: counts, every submission, and who has not sent one yet. */
    public function index(Request $request, Homework $homework): JsonResponse
    {
        $this->reviewer($request, $homework);
        ['students' => $students, 'submissions' => $submissions] = $this->submissions->forClass($homework);
        $roll = $students->mapWithKeys(fn (Student $s) => [$s->id => $s->enrollment->roll_no]);

        return response()->json(['data' => [
            'homework' => $this->homeworkJson($homework),
            'counts' => [
                'class_size' => $students->count(),
                'submitted' => $submissions->count(),
                'seen' => $submissions->filter(fn (HomeworkSubmission $s) => $s->isSeen())->count(),
                'not_submitted' => $students->reject(fn (Student $s) => $submissions->has($s->id))->count(),
            ],
            'submissions' => $submissions->sortBy(fn (HomeworkSubmission $s) => sprintf('%06d %s', $roll[$s->student_id] ?? 999999, $s->student?->first_name))
                ->map(fn (HomeworkSubmission $s) => [
                    ...$this->submissions->json($s, $homework),
                    'student' => ['id' => $s->student_id, 'name' => $s->student?->fullName(), 'roll_no' => $roll[$s->student_id] ?? $s->student?->currentEnrollment?->roll_no],
                ])->values(),
            'not_submitted' => $students->reject(fn (Student $s) => $submissions->has($s->id))
                ->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->fullName(), 'roll_no' => $s->enrollment->roll_no])->values(),
        ]]);
    }

    /** Teachers of the section and admins: mark one submission seen, with an optional comment. */
    public function seen(Request $request, HomeworkSubmission $submission): JsonResponse
    {
        $homework = $submission->homework;
        $user = $this->reviewer($request, $homework);
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:500']]);

        $this->submissions->markSeen($submission, $user, $data['comment'] ?? null);
        $submission->load(['student', 'submittedBy', 'seenBy']);

        return response()->json(['data' => [
            ...$this->submissions->json($submission, $homework),
            'student' => ['id' => $submission->student_id, 'name' => $submission->student?->fullName()],
        ]]);
    }

    /** The signed-in student, or the parent's chosen child, who must be in the homework's class. */
    private function familyChild(Request $request, Homework $homework): Student
    {
        $role = $this->access->role($request);
        $this->features->require(SchoolFeatures::HOMEWORK_SUBMISSIONS);
        abort_unless(PortalAccess::isFamily($role), 403, 'Only students and parents send homework.');
        $student = $this->access->child($request) ?? abort(404, 'No child is linked to your account yet.');
        abort_unless($this->submissions->isFor($homework, $student), 403, 'This homework is not for your class.');

        return $student;
    }

    private function reviewer(Request $request, Homework $homework): User
    {
        $user = $this->access->staff($request, ['admin', 'teacher']);
        abort_unless($this->submissions->canReview($user, $homework), 403, 'You can only check homework of your own classes.');

        return $user;
    }

    /** @return array<string, mixed> */
    private function familyJson(Homework $homework, ?HomeworkSubmission $submission): array
    {
        $submission?->loadMissing(['submittedBy', 'seenBy']);

        return [
            'homework' => $this->homeworkJson($homework),
            'status' => HomeworkSubmissions::status($submission),
            'can_submit' => ! $submission?->isSeen(),
            'max_photos' => HomeworkSubmission::MAX_PHOTOS,
            'submission' => $submission ? $this->submissions->json($submission, $homework) : null,
        ];
    }

    /** @return array{id: int, title: string, subject: ?string, class: string, due_on: ?string, due_on_bs: ?string} */
    private function homeworkJson(Homework $homework): array
    {
        $homework->loadMissing(['subject', 'section.schoolClass']);

        return [
            'id' => $homework->id,
            'title' => $homework->title,
            'subject' => $homework->subject?->name,
            'class' => trim(($homework->section?->schoolClass?->name ?? '').' – '.($homework->section?->name ?? ''), ' –'),
            'due_on' => $homework->due_on?->toDateString(),
            'due_on_bs' => $homework->due_on_bs,
        ];
    }
}
