<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Admin\Messaging\MessagingController;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Mobile\PortalAccess;
use App\Services\Sms\SmsRecipients;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsService;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * SMS from the app, with the web composer's rules (Admin\Messaging\MessagingController, docs/13-SMS.md): school admins
 * text all guardians, a whole class, chosen sections or all staff; class teachers (gate send-sms) the guardians of
 * their own sections. options → estimate (numbers after removing repeats, SMS parts, credits; nothing is queued) →
 * send (worked out again and refused if it changed since the estimate; queued for the worker and audited as on the
 * web) → history. Numbers typed in by hand stay on the web.
 */
class PortalSmsController extends ApiController
{
    /** Groups a school admin may text from the app (the web's, without typed-in numbers); class teachers: "sections". */
    public const TARGETS = ['all_guardians', 'class', 'sections', 'all_staff'];

    /** Longest message, as on the web. */
    public const MAX_LENGTH = 500;

    /** Broadcasts listed by history(). */
    private const HISTORY = 20;

    public function __construct(
        private PortalAccess $access,
        private SmsService $sms,
        private SmsRecipients $recipients,
        private AuditLogger $audit,
    ) {}

    /**
     * What this person may text: the groups with how many numbers each reaches (after removing repeated numbers),
     * the classes and sections to choose from, the purposes, today's allowance, whether a gateway is set up, and
     * the SMS part rules for the live counter. "balance" is the gateway's credit balance when it reports one.
     */
    public function options(Request $request): JsonResponse
    {
        $user = $this->sender($request);
        $fullAccess = $this->hasFullAccess($user);
        $ownSections = $fullAccess ? null : $this->recipients->classTeacherSectionIds($user);
        $guardians = collect($this->recipients->guardiansWithSection($ownSections));
        $count = fn (iterable $rows): int => count($this->sms->partition(collect($rows)->values()->all())['valid']);

        $classes = SchoolClass::ordered()
            ->with(['sections' => fn ($query) => $query->orderBy('name')])
            ->when($ownSections !== null, fn ($query) => $query->whereHas('sections', fn ($query) => $query->whereKey($ownSections)))
            ->get()
            ->map(fn (SchoolClass $class) => [
                'id' => $class->id,
                'name' => $class->label(),
                'recipients' => $fullAccess ? $count($guardians->where('class_id', $class->id)) : null,
                'sections' => $class->sections
                    ->when($ownSections !== null, fn ($sections) => $sections->whereIn('id', $ownSections))
                    ->map(fn (Section $section) => [
                        'id' => $section->id,
                        'name' => $section->name,
                        'label' => $class->label().' – '.$section->name,
                        'recipients' => $count($guardians->where('section_id', $section->id)),
                    ])->values(),
            ])->values();

        return response()->json(['data' => [
            'full_access' => $fullAccess,
            'targets' => collect($fullAccess ? self::TARGETS : ['sections'])->map(fn (string $target) => [
                'value' => $target,
                'recipients' => match ($target) {
                    'all_guardians' => $count($guardians),
                    'all_staff' => $count($this->recipients->staff()),
                    default => null, // depends on the class or sections chosen
                },
            ])->values(),
            'classes' => $classes,
            'purposes' => MessagingController::PURPOSES,
            'max_length' => self::MAX_LENGTH,
            'gateway_ready' => $this->sms->isConfigured(),
            'test_mode' => $this->sms->isTestMode(),
            'allowance' => $this->sms->allowanceFor($user),
            'balance' => null, // neither Sparrow nor Aakash is asked for its balance yet
            'parts' => [
                'gsm7_single' => SmsSegments::GSM7_SINGLE,
                'gsm7_part' => SmsSegments::GSM7_PART,
                'unicode_single' => SmsSegments::UNICODE_SINGLE,
                'unicode_part' => SmsSegments::UNICODE_PART,
                'gsm7_basic' => SmsSegments::GSM7_BASIC,
                'gsm7_extended' => SmsSegments::GSM7_EXTENDED,
            ],
        ]]);
    }

    /**
     * The review step, as on the web: who would get it and what it costs. Nothing is queued.
     * Body: {target, class_id?, section_ids?, message}.
     */
    public function estimate(Request $request): JsonResponse
    {
        $user = $this->sender($request);
        $validated = $this->validated($request, $user);
        $estimate = $this->estimateOrFail($validated);
        $allowance = $this->sms->allowanceFor($user);

        return response()->json(['data' => [
            ...$estimate,
            'allowance' => $allowance,
            'gateway_ready' => $this->sms->isConfigured(),
            'test_mode' => $this->sms->isTestMode(),
            'can_send' => $this->sms->isConfigured() && $estimate['recipients'] <= $allowance['left'],
        ]]);
    }

    /**
     * Queues the broadcast (the worker sends it) and audits it as sms.broadcast_queued, like the web.
     * Body: the estimate's, plus {purpose?, expected_recipients, expected_credits} from the estimate shown;
     * a different count now is a 422, so the sender reviews again.
     */
    public function send(Request $request): JsonResponse
    {
        $user = $this->sender($request);
        $validated = $this->validated($request, $user, [
            'expected_recipients' => ['required', 'integer', 'min:0'],
            'expected_credits' => ['required', 'integer', 'min:0'],
        ]);
        $estimate = $this->estimateOrFail($validated);
        if ((int) $validated['expected_recipients'] !== $estimate['recipients'] || (int) $validated['expected_credits'] !== $estimate['credits']) {
            throw ValidationException::withMessages(['target' => __(
                'The recipients changed after you reviewed them: it is now :recipients SMS using :credits credits. Review the message again before sending.',
                ['recipients' => number_format($estimate['recipients']), 'credits' => number_format($estimate['credits'])],
            )]);
        }

        $result = $this->sms->queueBroadcast(
            recipients: $this->recipientsFor($validated),
            message: $validated['message'],
            purpose: $validated['purpose'],
            sender: $user,
        );

        $this->audit->log('sms.broadcast_queued', null, [
            'batch_id' => $result['batch_id'],
            'target' => $validated['target'],
            'class_id' => $validated['class_id'] ?? null,
            'section_ids' => $validated['section_ids'] ?? null,
            'queued' => $result['queued'],
            'segments' => $estimate['segments'],
            'credits' => $result['credits'],
        ]);

        return response()->json(['data' => $result], 201);
    }

    /**
     * Recent broadcasts, newest first, with each one's delivery so far: the school's for admins, a class
     * teacher's own (the web's delivery log, which lists every broadcast, stays with admins).
     */
    public function history(Request $request): JsonResponse
    {
        $user = $this->sender($request);
        $fullAccess = $this->hasFullAccess($user);

        $batches = SmsLog::query()
            ->whereNotNull('batch_id')
            ->when(! $fullAccess, fn ($query) => $query->where('sent_by', $user->id))
            ->toBase()
            ->selectRaw('batch_id, MIN(id) as first_id, COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent")
            ->selectRaw("SUM(CASE WHEN status IN ('queued', 'sending') THEN 1 ELSE 0 END) as pending")
            ->selectRaw('SUM(CASE WHEN error_message = ? THEN 1 ELSE 0 END) as invalid', [SmsService::INVALID_NUMBER])
            ->groupBy('batch_id')
            ->orderByDesc('first_id')
            ->limit(self::HISTORY)
            ->get();
        $firsts = SmsLog::whereIn('id', $batches->pluck('first_id'))->get()->keyBy('id');
        $senders = $fullAccess ? User::whereIn('id', $firsts->pluck('sent_by')->filter()->unique())->pluck('name', 'id') : collect();

        return response()->json(['data' => [
            'batches' => $batches->map(function (object $batch) use ($firsts, $senders) {
                $first = $firsts[$batch->first_id];
                [$total, $sent, $pending, $invalid] = [(int) $batch->total, (int) $batch->sent, (int) $batch->pending, (int) $batch->invalid];
                $segments = SmsSegments::count((string) $first->message);
                $createdAt = Carbon::parse($first->created_at);

                return [
                    'batch_id' => $batch->batch_id,
                    'message' => $first->message,
                    'purpose' => $first->purpose,
                    'sent_by' => $senders[$first->sent_by] ?? null,
                    'created_at' => $createdAt->toIso8601String(),
                    'created_bs' => NepaliDate::bs($createdAt, 'Y-m-d'),
                    'recipients' => $total - $invalid,
                    'sent' => $sent,
                    'pending' => $pending,
                    'failed' => $total - $sent - $pending - $invalid,
                    'invalid' => $invalid,
                    'segments' => $segments,
                    'credits' => ($total - $invalid) * $segments,
                ];
            })->values(),
        ]]);
    }

    /** A school admin or class teacher (send-sms); 403 for everyone else. */
    private function sender(Request $request): User
    {
        $user = $this->access->staff($request, ['admin', 'teacher']);
        abort_unless($user->can('send-sms'), 403, 'Only school admins and class teachers can send SMS.');

        return $user;
    }

    /** School admins reach every group; class teachers only their own sections (as on the web). */
    private function hasFullAccess(User $user): bool
    {
        return $user->can('manage-settings');
    }

    /**
     * The web composer's validation. Line breaks are normalised to "\n" first, so the length and SMS parts counted
     * here match the app's live count.
     *
     * @param  array<string, list<mixed>>  $extraRules
     * @return array{target: string, class_id?: int, section_ids?: list<int>, message: string, purpose: string, expected_recipients?: int, expected_credits?: int}
     */
    private function validated(Request $request, User $user, array $extraRules = []): array
    {
        $request->merge(['message' => str_replace(["\r\n", "\r"], "\n", (string) $request->input('message'))]);
        $fullAccess = $this->hasFullAccess($user);
        $schoolId = current_school()->id;

        $validated = $request->validate([
            'target' => ['required', Rule::in($fullAccess ? self::TARGETS : ['sections'])],
            'class_id' => ['exclude_unless:target,class', 'required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'section_ids' => ['exclude_unless:target,sections', 'required', 'array', 'max:200'],
            'section_ids.*' => ['integer', 'distinct', $fullAccess
                ? Rule::exists('sections', 'id')->where('school_id', $schoolId)
                : Rule::in($this->recipients->classTeacherSectionIds($user))],
            'message' => ['required', 'string', 'max:'.self::MAX_LENGTH],
            'purpose' => ['nullable', Rule::in(MessagingController::PURPOSES)],
            ...$extraRules,
        ], [
            'section_ids.required' => __('Choose at least one section.'),
            'section_ids.*.in' => __('You can only message the guardians of sections where you are the class teacher.'),
        ]);

        return [...$validated, 'purpose' => $validated['purpose'] ?? 'announcement'];
    }

    /**
     * SmsService::estimate() for the chosen group; a 422 when it reaches no valid mobile number.
     *
     * @param  array<string, mixed>  $validated
     * @return array{recipients: int, duplicates: int, invalid: int, encoding: 'gsm7'|'unicode', length: int, segments: int, credits: int}
     */
    private function estimateOrFail(array $validated): array
    {
        $estimate = $this->sms->estimate($this->recipientsFor($validated), $validated['message']);
        if ($estimate['recipients'] === 0) {
            throw ValidationException::withMessages(['target' => __('No valid mobile numbers found for the selected recipient group.')]);
        }

        return $estimate;
    }

    /**
     * Phone numbers of the chosen group; SmsService removes repeated numbers.
     *
     * @param  array<string, mixed>  $validated
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    private function recipientsFor(array $validated): array
    {
        return match ($validated['target']) {
            'all_guardians' => $this->recipients->guardians(),
            'class' => $this->recipients->guardians(classId: (int) $validated['class_id']),
            'sections' => $this->recipients->guardians(sectionIds: array_map('intval', $validated['section_ids'])),
            'all_staff' => $this->recipients->staff(),
        };
    }
}
