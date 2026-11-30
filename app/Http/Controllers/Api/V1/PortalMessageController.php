<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Guardian;
use App\Models\PushMessage;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Rules\ImagePixelLimit;
use App\Services\MediaService;
use App\Services\Messaging\ConversationService;
use App\Services\Mobile\PortalAccess;
use App\Services\Push\PushService;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Parent ↔ teacher messages in the app. Rules: App\Services\Messaging\ConversationService. */
class PortalMessageController extends ApiController
{
    public function __construct(private PortalAccess $access, private ConversationService $messages) {}

    public function index(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        abort_if(in_array($role, ['student', 'accountant', 'editor'], true), 403, 'Messages are between parents and teachers.');
        $account = $request->user();
        // Admins see every conversation in the school (read-only, for safeguarding).
        $list = Conversation::with(['student', 'guardian', 'teacher'])
            ->when($account instanceof Guardian, fn ($q) => $q->where('guardian_id', $account->id))
            ->when($account instanceof User && $role !== 'admin', fn ($q) => $q->where('user_id', $account->id))
            ->orderByDesc('last_message_at')->limit(100)->get();

        return response()->json(['data' => [
            'conversations' => $list->map(fn (Conversation $c) => $this->summary($c, $account))->values(),
            // Parents: who they can write to (the class teacher of each child).
            'can_start' => $account instanceof Guardian
                ? $account->students()->active()->with('currentEnrollment.section')->get()->map(fn (Student $s) => [
                    'student_id' => $s->id,
                    'student' => $s->fullName(),
                    'teacher' => $this->messages->classTeacherFor($s)?->name,
                    // Class teacher first, then subject teachers.
                    'teachers' => $this->messages->teachersFor($s)->map(fn ($t) => ['id' => $t['user']->id, 'name' => $t['user']->name, 'role' => $t['role']])->values(),
                ])->values()
                : [],
            'quiet_hours' => ['from' => setting('messages_quiet_from', '20:00'), 'to' => setting('messages_quiet_to', '07:00')],
        ]]);
    }

    /** Teachers: students of their own sections with their parents, to start a conversation. */
    public function contacts(Request $request, Roster $roster): JsonResponse
    {
        abort_unless($this->access->role($request) === 'teacher', 403, 'Only teachers start conversations with parents.');
        $students = $roster->visibleStudents($request->user())->active()
            ->with(['guardians', 'currentEnrollment.section.schoolClass'])
            ->orderBy('first_name')->limit(500)->get();

        return response()->json(['data' => $students->filter(fn (Student $s) => $s->guardians->isNotEmpty())->map(fn (Student $s) => [
            'student_id' => $s->id,
            'student' => $s->fullName(),
            'class' => trim(($s->currentEnrollment?->section?->schoolClass?->name ?? '').' '.($s->currentEnrollment?->section?->name ?? '')),
            'guardians' => $s->guardians->map(fn (Guardian $g) => ['id' => $g->id, 'name' => $g->name, 'relation' => $g->pivot->relation])->values(),
        ])->values()]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->access->role($request);
        $account = $request->user();
        abort_unless($this->messages->canRead($account, $conversation), 403);
        if ($side = $this->messages->sideOf($account, $conversation)) {
            $this->messages->markRead($conversation, $side);
        }
        $conversation->load(['student', 'guardian', 'teacher']);

        $open = $this->messages->isOpen($conversation);

        return response()->json(['data' => [
            ...$this->summary($conversation, $account),
            'can_reply' => $side !== null && $open,
            'closed' => ! $open,
            'messages' => $conversation->messages()->latest('id')->limit(200)->get()->reverse()->map(fn (ConversationMessage $m) => [
                'id' => $m->id,
                'mine' => $m->sender === $side,
                'from' => $m->sender === 'guardian' ? $conversation->guardian?->name : $conversation->teacher?->name,
                'body' => $m->body,
                'photo_url' => $m->signedAttachmentUrl(),
                'sent_bs' => NepaliDate::bs($m->created_at, 'Y-m-d').' '.$m->created_at->format('H:i'),
            ])->values(),
        ]]);
    }

    /** Start (or continue) a conversation. Parent: {student, body}. Teacher: {student, guardian, body}. */
    public function store(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        $data = $request->validate([
            'student' => ['required', 'integer'], 'guardian' => ['nullable', 'integer'], 'teacher' => ['nullable', 'integer'],
            'body' => ['required_without:photo', 'nullable', 'string', 'max:2000'], 'photo' => $this->photoRules(),
        ]);
        $student = Student::findOrFail($data['student']);
        $account = $request->user();
        $photo = $this->storePhoto($request);

        $conversation = match (true) {
            $account instanceof Guardian => $this->messages->startByGuardian($account, $student, (string) ($data['body'] ?? ''), $data['teacher'] ?? null, $photo),
            $account instanceof User && $role === 'teacher' => $this->messages->startByTeacher($account, $student, Guardian::findOrFail($data['guardian'] ?? 0), (string) ($data['body'] ?? ''), $photo),
            default => abort(403, 'Messages are between parents and teachers.'),
        };

        return response()->json(['data' => ['id' => $conversation->id]], 201);
    }

    public function reply(Request $request, Conversation $conversation): JsonResponse
    {
        $this->access->role($request);
        $side = $this->messages->sideOf($request->user(), $conversation) ?? abort(403, 'Only the parent and teacher in this conversation can write.');
        abort_unless($this->messages->isOpen($conversation), 422, 'This conversation is closed because the student, parent or teacher has changed. Start a new message instead.');
        $data = $request->validate(['body' => ['required_without:photo', 'nullable', 'string', 'max:2000'], 'photo' => $this->photoRules()]);
        $this->messages->send($conversation, $side, $data['body'] ?? null, $this->storePhoto($request));

        return response()->json(['data' => ['sent' => true]], 201);
    }

    public const BROADCASTS_PER_DAY = 5;

    /** Teachers: sections they can send a class notice to. */
    public function broadcastSections(Request $request, Roster $roster): JsonResponse
    {
        abort_unless(in_array($this->access->role($request), ['teacher', 'admin'], true), 403, 'Only teachers can send class notices.');
        $user = $request->user();
        $sent = PushMessage::where('sent_by', $user->id)->where('created_at', '>=', now()->startOfDay())->count();

        return response()->json(['data' => [
            'remaining_today' => max(0, self::BROADCASTS_PER_DAY - $sent),
            'sections' => $roster->sectionsFor($user)->map(fn (Section $s) => ['id' => $s->id, 'name' => trim($s->schoolClass?->name.' – '.$s->name)])->values(),
        ]]);
    }

    /** Teachers: push a short notice to the families of one of their sections (shows in their inbox too). */
    public function broadcast(Request $request, Roster $roster, PushService $push): JsonResponse
    {
        abort_unless(in_array($this->access->role($request), ['teacher', 'admin'], true), 403, 'Only teachers can send class notices.');
        $this->access->requireModule('push');
        $data = $request->validate(['section' => ['required', 'integer'], 'title' => ['required', 'string', 'max:65'], 'body' => ['required', 'string', 'max:240']]);
        $user = $request->user();
        $section = Section::with('schoolClass')->findOrFail($data['section']);
        abort_unless($roster->canAccessSection($user, $section), 403, 'You can only send notices to your own classes.');
        if (PushMessage::where('sent_by', $user->id)->where('created_at', '>=', now()->startOfDay())->count() >= self::BROADCASTS_PER_DAY) {
            throw ValidationException::withMessages(['body' => 'You have sent '.self::BROADCASTS_PER_DAY.' class notices today. Try again tomorrow.']);
        }
        // Delivered by the queue worker; "pending" here means accepted for sending.
        $message = $push->queueAnnouncement($data['title'], $data['body'], $user, section: $section);

        return response()->json(['data' => ['status' => $message->status, 'audience' => $message->audienceLabel()]], 201);
    }

    /** One photo per message: JPG/PNG/WebP up to 5 MB and 16 megapixels, re-encoded (strips location data). */
    private function photoRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', new ImagePixelLimit];
    }

    private function storePhoto(Request $request): ?string
    {
        return $request->hasFile('photo') ? app(MediaService::class)->storeImage($request->file('photo'), 'messages', 1600, 80, MediaService::PRIVATE_DISK) : null;
    }

    /** @return array<string, mixed> */
    private function summary(Conversation $c, mixed $account): array
    {
        $isGuardian = $account instanceof Guardian;

        return [
            'id' => $c->id,
            'student' => $c->student?->fullName(),
            'with' => $isGuardian ? $c->teacher?->name : $c->guardian?->name,
            'unread' => $isGuardian ? $c->guardian_unread : ($c->user_id === $account->id ? $c->staff_unread : 0),
            'last_bs' => $c->last_message_at ? NepaliDate::bs($c->last_message_at, 'Y-m-d') : null,
            'teacher' => $c->teacher?->name,
            'preview' => $c->last_message_preview,
        ];
    }
}
