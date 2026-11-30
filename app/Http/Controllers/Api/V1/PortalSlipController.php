<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SlipDecision;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\PermissionSlip;
use App\Models\PermissionSlipResponse;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Mobile\PortalAccess;
use App\Services\ModuleManager;
use App\Services\Push\PushService;
use App\Support\ClassAudience;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Permission slips (consent forms) in the app. School admins publish one for everyone, a class or a
 * section (App\Support\ClassAudience) and follow the answers class by class; parents answer Allow or
 * Decline for each child, with an optional note, until the end of the due date.
 */
class PortalSlipController extends ApiController
{
    /** Parents keep seeing a slip (and their answer) this many days after its due date. */
    private const RECENT_DAYS = 14;

    /** Slips in the admin list. */
    private const ADMIN_LIST = 30;

    public function __construct(private PortalAccess $access, private AuditLogger $audit) {}

    /** Parents: slips for their children (open first). Admins: the latest slips with answer counts. */
    public function index(Request $request): JsonResponse
    {
        if ($this->access->role($request) === 'guardian') {
            return $this->forGuardian($request->user());
        }
        $this->access->admin($request);
        $slips = PermissionSlip::with(['schoolClass', 'section.schoolClass'])
            ->orderByDesc('due_on')->orderByDesc('id')->limit(self::ADMIN_LIST)->get();

        return response()->json(['data' => [
            'slips' => $slips->map(fn (PermissionSlip $s) => [...$this->summary($s), 'counts' => $this->counts($s)])->values(),
        ]]);
    }

    /** "Who is this for?" choices for the new-slip form. */
    public function options(Request $request): JsonResponse
    {
        $this->access->admin($request);

        return response()->json(['data' => [
            'audiences' => collect(ClassAudience::options())
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
        ]]);
    }

    /**
     * Publish a slip: {title, details?, audience? (class:ID | section:ID; none = everyone), due_on (Y-m-d),
     * requires_response?}. Pushed to the audience's parents; audited as permission_slip.created.
     */
    public function store(Request $request, PushService $push, ModuleManager $modules): JsonResponse
    {
        $user = $this->access->admin($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'details' => ['nullable', 'string', 'max:5000'],
            'audience' => ['nullable', 'string', ClassAudience::RULE],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'requires_response' => ['sometimes', 'boolean'],
        ]);
        [$class, $section] = ClassAudience::resolve($data['audience'] ?? null);

        $slip = PermissionSlip::create([
            'title' => trim($data['title']),
            'details' => filled($data['details'] ?? null) ? trim($data['details']) : null,
            'school_class_id' => $section?->school_class_id ?? $class?->id,
            'section_id' => $section?->id,
            'due_on' => $data['due_on'],
            'requires_response' => $request->boolean('requires_response', true),
            'created_by' => $user->id,
        ]);
        $this->audit->log('permission_slip.created', $slip, [
            'title' => $slip->title,
            'audience' => ClassAudience::valueFor($slip->school_class_id, $slip->section_id) ?: 'everyone',
            'due_on' => $slip->due_on->toDateString(),
        ]);

        if ($modules->enabled('permission_slips') && $modules->enabled('push')) {
            $due = NepaliDate::bs($slip->due_on, 'j F Y').' BS';
            $push->queueAnnouncement(
                Str::limit('Permission slip: '.$slip->title, 100, ''),
                $slip->requires_response ? "Please answer for your child in the app by {$due}." : "Read it in the app (open until {$due}).",
                $user,
                class: $class,
                section: $section,
            );
        }
        $slip->load(['schoolClass', 'section.schoolClass']);

        return response()->json(['data' => [...$this->summary($slip), 'counts' => $this->counts($slip)]], 201);
    }

    /** Parents: the slip with their children's answers. Admins: every student of the audience by section. */
    public function show(Request $request, PermissionSlip $slip): JsonResponse
    {
        $slip->load(['schoolClass', 'section.schoolClass']);
        if ($this->access->role($request) === 'guardian') {
            $children = $this->childrenFor($request->user(), $slip);
            abort_if($children->isEmpty(), 403, 'This permission slip is not for your children\'s classes.');
            $answers = $slip->responses()->with('guardian')->whereIn('student_id', $children->pluck('id'))->get()->keyBy('student_id');

            return response()->json(['data' => [...$this->summary($slip), 'children' => $this->answers($children, $answers)]]);
        }

        $this->access->admin($request);
        $enrollments = $slip->audienceEnrollments()->with(['student', 'section.schoolClass'])->get()
            ->sortBy(fn (Enrollment $e) => [$e->section->schoolClass->sort_order, $e->section->schoolClass->name, $e->section->name, $e->roll_no ?? PHP_INT_MAX, $e->student->first_name]);
        $answers = $slip->responses()->with('guardian')->get()->keyBy('student_id');

        $sections = $enrollments->groupBy('section_id')->map(function (Collection $group) use ($answers) {
            $students = $group->map(fn (Enrollment $e) => [
                ...$this->answer($e->student, $answers->get($e->student_id)),
                'roll_no' => $e->roll_no,
            ])->values();

            return [
                'id' => $group->first()->section_id,
                'name' => $group->first()->section->label(),
                'counts' => $this->tally($students),
                'students' => $students,
            ];
        })->values();

        return response()->json(['data' => [
            ...$this->summary($slip),
            'counts' => $this->tally($sections->flatMap(fn (array $s) => $s['students'])),
            'sections' => $sections,
        ]]);
    }

    /** Parents: {student, decision: allow|decline, note?}; may be changed until the due date. */
    public function respond(Request $request, PermissionSlip $slip): JsonResponse
    {
        abort_unless($this->access->role($request) === 'guardian', 403, 'Only parents answer permission slips.');
        $data = $request->validate([
            'student' => ['required', 'integer'],
            'decision' => ['required', Rule::enum(SlipDecision::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $student = $this->access->child($request);
        $enrollment = $student->currentEnrollment;
        abort_unless($enrollment && $slip->isFor($enrollment), 403, "This permission slip is not for {$student->first_name}'s class.");
        if (! $slip->isOpen()) {
            throw ValidationException::withMessages(['decision' => 'The due date has passed. Please contact the school.']);
        }

        $answer = PermissionSlipResponse::updateOrCreate(
            ['permission_slip_id' => $slip->id, 'student_id' => $student->id],
            ['guardian_id' => $request->user()->id, 'decision' => $data['decision'], 'note' => filled($data['note'] ?? null) ? trim($data['note']) : null],
        );

        return response()->json(['data' => $this->answer($student, $answer->load('guardian'))]);
    }

    private function forGuardian(Guardian $guardian): JsonResponse
    {
        $children = $guardian->students()->active()->with('currentEnrollment')->orderBy('first_name')->get()
            ->filter(fn (Student $s) => $s->currentEnrollment !== null)->values();
        if ($children->isEmpty()) {
            return response()->json(['data' => ['slips' => []]]);
        }

        $slips = PermissionSlip::with(['schoolClass', 'section.schoolClass'])
            ->where('due_on', '>=', today()->subDays(self::RECENT_DAYS))
            ->where(function ($q) use ($children) {
                foreach ($children as $child) {
                    $q->orWhere(fn ($q) => $q->forEnrollment($child->currentEnrollment));
                }
            })
            ->orderBy('due_on')->limit(50)->get()
            // Still open first (soonest due on top), then closed ones (latest first).
            ->sortBy(fn (PermissionSlip $s) => $s->isOpen() ? $s->due_on->timestamp : PHP_INT_MAX - $s->due_on->timestamp);
        $answers = PermissionSlipResponse::with('guardian')
            ->whereIn('permission_slip_id', $slips->pluck('id'))->whereIn('student_id', $children->pluck('id'))
            ->get()->groupBy('permission_slip_id');

        return response()->json(['data' => [
            'slips' => $slips->map(fn (PermissionSlip $s) => [
                ...$this->summary($s),
                'children' => $this->answers(
                    $children->filter(fn (Student $c) => $s->isFor($c->currentEnrollment))->values(),
                    $answers->get($s->id, collect())->keyBy('student_id'),
                ),
            ])->values(),
        ]]);
    }

    /** @return Collection<int, Student> the parent's active children this slip is for */
    private function childrenFor(Guardian $guardian, PermissionSlip $slip): Collection
    {
        return $guardian->students()->active()->with('currentEnrollment')->orderBy('first_name')->get()
            ->filter(fn (Student $s) => $s->currentEnrollment !== null && $slip->isFor($s->currentEnrollment))->values();
    }

    /**
     * @param  Collection<int, Student>  $children
     * @param  Collection<int, PermissionSlipResponse>  $answers  keyed by student id
     * @return list<array{student_id: int, name: string, decision: ?string, note: ?string, answered_by: ?string, answered_bs: ?string}>
     */
    private function answers(Collection $children, Collection $answers): array
    {
        return $children->map(fn (Student $s) => $this->answer($s, $answers->get($s->id)))->values()->all();
    }

    /** @return array{student_id: int, name: string, decision: ?string, note: ?string, answered_by: ?string, answered_bs: ?string} */
    private function answer(Student $student, ?PermissionSlipResponse $answer): array
    {
        return [
            'student_id' => $student->id,
            'name' => $student->fullName(),
            'decision' => $answer?->decision->value,
            'note' => $answer?->note,
            'answered_by' => $answer?->guardian?->name,
            'answered_bs' => $answer ? NepaliDate::bs($answer->updated_at, 'Y-m-d') : null,
        ];
    }

    /**
     * @param  Collection<int, array{decision: ?string}>  $students
     * @return array{students: int, allowed: int, declined: int, waiting: int}
     */
    private function tally(Collection $students): array
    {
        $allowed = $students->where('decision', SlipDecision::Allow->value)->count();
        $declined = $students->where('decision', SlipDecision::Decline->value)->count();

        return ['students' => $students->count(), 'allowed' => $allowed, 'declined' => $declined, 'waiting' => $students->count() - $allowed - $declined];
    }

    /**
     * Answers from the students the slip is for now (a child who changed class no longer counts).
     *
     * @return array{students: int, allowed: int, declined: int, waiting: int}
     */
    private function counts(PermissionSlip $slip): array
    {
        $students = $slip->audienceEnrollments()->count();
        $decisions = PermissionSlipResponse::where('permission_slip_id', $slip->id)
            ->whereIn('student_id', $slip->audienceEnrollments()->select('student_id'))
            ->toBase()->selectRaw('decision, COUNT(*) as total')->groupBy('decision')->pluck('total', 'decision');
        $allowed = (int) ($decisions[SlipDecision::Allow->value] ?? 0);
        $declined = (int) ($decisions[SlipDecision::Decline->value] ?? 0);

        return ['students' => $students, 'allowed' => $allowed, 'declined' => $declined, 'waiting' => max(0, $students - $allowed - $declined)];
    }

    /**
     * @return array{id: int, title: string, details: ?string, audience: ?string, due_on: string, due_bs: ?string, requires_response: bool, is_open: bool}
     */
    private function summary(PermissionSlip $slip): array
    {
        return [
            'id' => $slip->id,
            'title' => $slip->title,
            'details' => $slip->details,
            'audience' => $slip->audienceLabel(),
            'due_on' => $slip->due_on->toDateString(),
            'due_bs' => NepaliDate::bs($slip->due_on, 'Y-m-d'),
            'requires_response' => $slip->requires_response,
            'is_open' => $slip->isOpen(),
        ];
    }
}
