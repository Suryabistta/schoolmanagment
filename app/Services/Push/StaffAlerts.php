<?php

namespace App\Services\Push;

use App\Enums\Role;
use App\Jobs\SendStaffAlert;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Fees\FeePayment;
use App\Models\LeaveRequest;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\Fees\Money;
use App\Services\Leave\LeaveService;
use App\Services\Messaging\ConversationService;
use App\Services\ModuleManager;
use App\Services\SchoolFeatures;
use App\Support\NepaliDate;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Phone alerts for the staff who must act on something (the app's Inbox lists the same items):
 * - a new admission inquiry or contact message → whoever may handle it (InquiryPolicy: school admins, content editors)
 * - a fee receipt waiting for approval (bank deposit, cheque, QR) → school admins (administer-fees)
 * - a new leave request → whoever may decide it (LeaveService::canDecide(): the class teacher and school admins for a
 *   student's leave, school admins for staff leave)
 * Each alert goes to the private topic of each of those people (ConversationService::userTopic()), never to the person
 * who caused it, from the queue worker (SendStaffAlert) once the change is committed. Like the new-message push it is
 * not kept in the notification inbox, and the lock screen shows no personal details (no message, reason or phone):
 * the app opens the screen where the item is handled.
 * The school can switch these alerts off (SchoolFeatures::STAFF_ALERTS), and leave alerts stop with leave
 * requests from the app (SchoolFeatures::LEAVE); both are checked again when the alert is sent.
 */
class StaffAlerts
{
    public const ADMISSION = 'admission';

    public const CONTACT = 'contact';

    public const DEPOSIT = 'deposit';

    public const LEAVE = 'leave';

    public function __construct(private ModuleManager $modules, private FcmClient $fcm, private SchoolFeatures $features) {}

    public function inquiryReceived(AdmissionInquiry|ContactInquiry $inquiry): void
    {
        $this->queue($inquiry instanceof AdmissionInquiry ? self::ADMISSION : self::CONTACT, $inquiry);
    }

    /** A receipt recorded with approval pending (FeeSettings::requiresApproval()). */
    public function receiptAwaitingApproval(FeePayment $payment): void
    {
        if ($payment->isPending()) {
            $this->queue(self::DEPOSIT, $payment, $payment->received_by);
        }
    }

    public function leaveRequested(LeaveRequest $leave): void
    {
        if (! $this->features->enabled(SchoolFeatures::LEAVE)) {
            return;
        }
        $this->queue(self::LEAVE, $leave, $leave->requested_by_type === (new User)->getMorphClass() ? (int) $leave->requested_by_id : null);
    }

    /**
     * Sends one alert, from the queue worker (SendStaffAlert). Who gets it is worked out now, so someone whose access
     * changed meanwhile is left out; an item already handled sends nothing. Never throws: a failed push is logged, and
     * the item waits in the app's Inbox anyway.
     */
    public function deliver(string $kind, int $id, ?int $actorId = null): void
    {
        if (! $this->sending()) {
            return;
        }

        $alert = match ($kind) {
            self::ADMISSION, self::CONTACT => $this->inquiryAlert($kind, $id),
            self::DEPOSIT => $this->depositAlert($id),
            self::LEAVE => $this->leaveAlert($id),
            default => null,
        };
        if ($alert === null) {
            return;
        }

        $data = [...$alert['data'], 'id' => (string) $id, 'school' => (string) current_school()->id];
        foreach ($alert['to']->reject(fn (User $user) => $user->id === $actorId) as $user) {
            try {
                $this->fcm->sendToTopic(ConversationService::userTopic($user), $alert['title'], $alert['body'], $data);
            } catch (Throwable $e) {
                Log::warning('Staff alert push failed', ['kind' => $kind, 'id' => $id, 'user' => $user->id, 'error' => $e->getMessage()]);
            }
        }
    }

    private function queue(string $kind, Model $subject, ?int $actorId = null): void
    {
        if ($this->sending()) {
            SendStaffAlert::dispatch((int) $subject->school_id, $kind, (int) $subject->getKey(), $actorId)->afterCommit();
        }
    }

    /** The school uses push (and has not switched staff alerts off) and Firebase is set up. */
    private function sending(): bool
    {
        return $this->features->enabled(SchoolFeatures::STAFF_ALERTS) && $this->fcm->isConfigured();
    }

    /** @return array{to: Collection<int, User>, title: string, body: string, data: array<string, string>}|null */
    private function inquiryAlert(string $kind, int $id): ?array
    {
        $admission = $kind === self::ADMISSION;
        if ($admission && ! $this->modules->enabled('admissions')) {
            return null;
        }
        $inquiry = ($admission ? AdmissionInquiry::class : ContactInquiry::class)::find($id);
        if (! $inquiry) {
            return null;
        }

        return [
            'to' => $this->activeUsers([Role::SchoolAdmin, Role::Editor])->filter(fn (User $user) => $user->can('update', $inquiry))->values(),
            'title' => $admission ? 'New admission inquiry' : 'New contact message',
            'body' => $admission
                ? trim($inquiry->reference.($inquiry->applying_grade ? ', for '.$inquiry->applying_grade : '')).'. Open the app to follow it up.'
                : $inquiry->reference.' from the school website. Open the app to read it.',
            'data' => ['type' => 'inquiry', 'inquiry_type' => $kind],
        ];
    }

    /** @return array{to: Collection<int, User>, title: string, body: string, data: array<string, string>}|null */
    private function depositAlert(int $id): ?array
    {
        $payment = $this->modules->enabled('fees') ? FeePayment::with('receiver')->find($id) : null;
        if (! $payment || ! $payment->isPending() || $payment->isCancelled()) {
            return null;
        }
        $by = $payment->receiver?->name;

        return [
            'to' => $this->activeUsers([Role::SchoolAdmin])->filter(fn (User $user) => $user->can('administer-fees'))->values(),
            'title' => 'Receipt waiting for approval',
            'body' => $payment->method->shortLabel().' of '.Money::format((int) $payment->amount).($by ? ' recorded by '.$by : '').'. Open the app to approve or reject it.',
            'data' => ['type' => 'deposit'],
        ];
    }

    /** @return array{to: Collection<int, User>, title: string, body: string, data: array<string, string>}|null */
    private function leaveAlert(int $id): ?array
    {
        $leave = $this->features->enabled(SchoolFeatures::LEAVE)
            ? LeaveRequest::with(['student.currentEnrollment.section.schoolClass', 'staff'])->find($id)
            : null;
        if (! $leave || ! $leave->isPending()) {
            return null;
        }

        $student = $leave->type === LeaveRequest::TYPE_STUDENT;
        $section = $student ? $leave->student?->currentEnrollment?->section : null;
        $classTeacherUserId = $section?->class_teacher_id ? StaffMember::whereKey($section->class_teacher_id)->value('user_id') : null;
        $leaveService = app(LeaveService::class);
        $who = $student
            ? trim($leave->student?->first_name.($section ? ', '.$section->label() : ''))
            : (string) $leave->staff?->name;
        $dates = $this->dateRange($leave->from_date, $leave->to_date);

        return [
            'to' => $this->activeUsers([Role::SchoolAdmin], $classTeacherUserId)->filter(fn (User $user) => $leaveService->canDecide($user, $leave))->values(),
            'title' => $student ? 'New leave request' : 'New staff leave request',
            'body' => "{$who}: {$dates}. Open the app to decide.",
            'data' => ['type' => 'leave'],
        ];
    }

    /**
     * Active accounts of the current school with one of these roles (plus one more account by id).
     *
     * @param  list<Role>  $roles
     * @return Collection<int, User>
     */
    private function activeUsers(array $roles, ?int $alsoUserId = null): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereIn('role', array_map(fn (Role $role) => $role->value, $roles))
                ->when($alsoUserId, fn ($query, int $userId) => $query->orWhere('id', $userId)))
            ->orderBy('id')
            ->get();
    }

    /** "2083-08-08 to 2083-08-09 BS" (one day: "2083-08-08 BS"); AD dates outside the BS calendar. */
    private function dateRange(DateTimeInterface $from, DateTimeInterface $to): string
    {
        [$fromBs, $toBs] = [NepaliDate::bs($from, 'Y-m-d'), NepaliDate::bs($to, 'Y-m-d')];
        if ($fromBs === null || $toBs === null) {
            return $from->format('Y-m-d').($from->format('Y-m-d') === $to->format('Y-m-d') ? '' : ' to '.$to->format('Y-m-d'));
        }

        return ($fromBs === $toBs ? $fromBs : $fromBs.' to '.$toBs).' BS';
    }
}
