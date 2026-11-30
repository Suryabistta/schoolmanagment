<?php

namespace App\Services\Messaging;

use App\Jobs\SendMessagePush;
use App\Models\Conversation;
use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\SubjectTeacher;
use App\Models\User;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Parent ↔ teacher messaging rules:
 * - a parent writes to the class teacher of their own child's section
 * - a teacher writes to parents of students in sections the Roster gives them
 * - each side sees only its own conversations; school admins may read all (safeguarding)
 * New messages push to the other side (the parent's own topic, or the teacher's private user topic),
 * from the queue worker (SendMessagePush), so writing a message never waits on Firebase.
 */
class ConversationService
{
    public function __construct(private Roster $roster, private ModuleManager $modules, private FcmClient $fcm) {}

    /**
     * Private topic for one staff member's phone (new messages). Renamed when they are switched off, their
     * role changes or they leave (PushService::rotateUserTopics()).
     */
    public static function userTopic(User $user): string
    {
        $hash = PushService::topicHash('user-topic|'.$user->school_id.'|'.$user->id, (int) $user->push_topic_version);

        return 'school-'.$user->school_id.'-user-'.$user->id.'-'.$hash;
    }

    /**
     * Private topic for one parent's phone (messages meant only for them, not the whole family).
     * Renamed when their app sign-in is reset or removed (PushService::rotateGuardianTopics()).
     */
    public static function guardianTopic(Guardian $guardian): string
    {
        $hash = PushService::topicHash('guardian-topic|'.$guardian->school_id.'|'.$guardian->id, (int) $guardian->push_topic_version);

        return 'school-'.$guardian->school_id.'-guardian-'.$guardian->id.'-'.$hash;
    }

    /** The teacher a parent can message about this child: the class teacher of the child's section. */
    public function classTeacherFor(Student $student): ?User
    {
        $staffId = $student->currentEnrollment?->section?->class_teacher_id;
        $userId = $staffId ? StaffMember::whereKey($staffId)->value('user_id') : null;

        return $userId ? User::where('is_active', true)->find($userId) : null;
    }

    /**
     * Teachers a parent may write to about this child: the class teacher, then the subject teachers
     * of the child's section this year (only those with an active app login).
     *
     * @return Collection<int, array{user: User, role: string}>
     */
    public function teachersFor(Student $student): Collection
    {
        $student->loadMissing('currentEnrollment.section');
        $enrollment = $student->currentEnrollment;
        $list = collect();
        if ($class = $this->classTeacherFor($student)) {
            $list->put($class->id, ['user' => $class, 'role' => 'Class teacher']);
        }
        if ($enrollment) {
            SubjectTeacher::with(['staff.user', 'subject'])
                ->where('academic_year_id', $enrollment->academic_year_id)->where('section_id', $enrollment->section_id)
                ->get()
                ->each(function (SubjectTeacher $st) use ($list) {
                    $user = $st->staff?->user;
                    if ($user && $user->is_active) {
                        $role = $list->has($user->id) ? $list[$user->id]['role'].', '.$st->subject?->name : (string) $st->subject?->name;
                        $list->put($user->id, ['user' => $user, 'role' => $role]);
                    }
                });
        }

        return $list->values();
    }

    /** Quiet hours (school setting): no push to teachers' phones; the message still arrives. */
    public function inQuietHours(?\DateTimeInterface $at = null): bool
    {
        $now = ($at ? Carbon::instance($at) : now())->format('H:i');
        $from = (string) setting('messages_quiet_from', '20:00');
        $to = (string) setting('messages_quiet_to', '07:00');
        if ($from === '' || $to === '' || $from === $to) {
            return false;
        }

        return $from < $to ? ($now >= $from && $now < $to) : ($now >= $from || $now < $to);
    }

    public function startByGuardian(Guardian $guardian, Student $student, string $body, ?int $teacherId = null, ?string $attachment = null): Conversation
    {
        abort_unless($guardian->students()->whereKey($student->id)->exists(), 403, 'You can only write about your own children.');
        abort_unless($student->status->value === 'active', 422, 'This student is no longer at the school.');
        $teachers = $this->teachersFor($student);
        $teacher = $teacherId
            ? ($teachers->firstWhere(fn ($t) => $t['user']->id === $teacherId)['user'] ?? abort(403, 'You can only write to your child\'s teachers.'))
            : ($teachers->first()['user'] ?? throw ValidationException::withMessages(['body' => 'Your child\'s class has no teacher on the app yet. Please contact the school office.']));
        $conversation = Conversation::firstOrCreate(['student_id' => $student->id, 'guardian_id' => $guardian->id, 'user_id' => $teacher->id]);
        $this->send($conversation, 'guardian', $body, $attachment);

        return $conversation;
    }

    public function startByTeacher(User $teacher, Student $student, Guardian $guardian, string $body, ?string $attachment = null): Conversation
    {
        abort_unless($this->roster->canViewStudent($teacher, $student), 403, 'You can only write to parents of your own students.');
        abort_unless($guardian->students()->whereKey($student->id)->exists(), 422, 'This parent is no longer linked to the student. Ask the school office to update the guardians.');
        $conversation = Conversation::firstOrCreate(['student_id' => $student->id, 'guardian_id' => $guardian->id, 'user_id' => $teacher->id]);
        $this->send($conversation, 'staff', $body, $attachment);

        return $conversation;
    }

    public function canRead(mixed $account, Conversation $c): bool
    {
        return match (true) {
            $account instanceof Guardian => $c->guardian_id === $account->id,
            $account instanceof User => $c->user_id === $account->id || $account->isSchoolAdmin(),
            default => false,
        };
    }

    /** Only the two people in the conversation can write (admins read only). */
    public function sideOf(mixed $account, Conversation $c): ?string
    {
        return match (true) {
            $account instanceof Guardian && $c->guardian_id === $account->id => 'guardian',
            $account instanceof User && $c->user_id === $account->id => 'staff',
            default => null,
        };
    }

    /**
     * Whether the conversation may still be written to: the student is still active, the parent is
     * still linked to them, and the teacher is active and still teaches them. Otherwise read-only.
     */
    public function isOpen(Conversation $c): bool
    {
        $c->loadMissing(['student', 'guardian', 'teacher']);
        $student = $c->student;

        return $student && ! $student->trashed() && $student->status->value === 'active'
            && $c->guardian && $c->guardian->students()->whereKey($student->id)->exists()
            && $c->teacher && $c->teacher->is_active
            && ($this->roster->canViewStudent($c->teacher, $student) || $this->teachersFor($student)->contains(fn ($t) => $t['user']->id === $c->user_id));
    }

    public function send(Conversation $c, string $side, ?string $body, ?string $attachment = null): void
    {
        $body = trim((string) $body);
        if ($body === '' && ! $attachment) {
            throw ValidationException::withMessages(['body' => 'Write a message or add a photo.']);
        }
        DB::transaction(function () use ($c, $side, $body, $attachment) {
            $c->messages()->create(['sender' => $side, 'body' => $body !== '' ? mb_substr($body, 0, 2000) : null, 'attachment' => $attachment]);
            $c->forceFill(['last_message_at' => now(), 'last_message_preview' => $body !== '' ? mb_strimwidth($body, 0, 140, '…') : '📷 Photo'])->save();
            $c->increment($side === 'guardian' ? 'staff_unread' : 'guardian_unread');
        });

        if ($this->pushes()) {
            SendMessagePush::dispatch($c->school_id, $c->id, $side)->afterCommit();
        }
    }

    public function markRead(Conversation $c, string $side): void
    {
        $c->update([$side === 'guardian' ? 'guardian_unread' : 'staff_unread' => 0]);
    }

    /**
     * The push for a new message, sent by the queue worker (SendMessagePush). Never throws: a failed push is
     * logged, and the message is there when the app is next opened.
     *
     * @param  'guardian'|'staff'  $side  who wrote the message
     */
    public function pushNewMessage(Conversation $c, string $side): void
    {
        if (! $this->pushes()) {
            return; // also when the school switched messages (chat) off after the message was written
        }
        $c->loadMissing(['student', 'guardian', 'teacher']);
        try {
            if ($side === 'guardian') {
                if ($this->inQuietHours()) {
                    return; // the teacher sees it next time they open the app
                }
                $this->fcm->sendToTopic(self::userTopic($c->teacher), "New message from {$c->guardian->name}", "About {$c->student->first_name}. Open the app to read it.",
                    ['type' => 'message', 'conversation' => (string) $c->id]);
            } else {
                // Only this parent's phone (not the whole family or the student), and no message text on the lock screen.
                $this->fcm->sendToTopic(self::guardianTopic($c->guardian), "New message from {$c->teacher->name}", "About {$c->student->first_name}. Open the app to read it.",
                    ['type' => 'message', 'conversation' => (string) $c->id, 'student' => (string) $c->student_id]);
            }
        } catch (Throwable $e) {
            Log::warning('Message push failed', ['conversation' => $c->id, 'error' => $e->getMessage()]);
        }
    }

    /** New messages push only while the school uses both messages (chat) and push, and Firebase is set up. */
    private function pushes(): bool
    {
        return $this->modules->enabled('chat') && $this->modules->enabled('push') && $this->fcm->isConfigured();
    }
}
