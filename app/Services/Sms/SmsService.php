<?php

namespace App\Services\Sms;

use App\Jobs\SendQueuedSms;
use App\Models\Fees\FeeInvoice;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\User;
use App\Rules\NepalPhone;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SMS to Nepali mobiles through the school's gateway (Sparrow or Aakash); every message gets a row in sms_logs.
 * Broadcasts and absence alerts are queued: the row is saved as "queued" and App\Jobs\SendQueuedSms sends it
 * from the queue worker, so no web request waits on the gateway.
 * Statuses: queued → sending → sent | failed; skipped = not sent because no gateway is configured.
 */
class SmsService
{
    /** Messages per SendQueuedSms job. */
    public const CHUNK = 100;

    public const INVALID_NUMBER = 'Not a valid Nepali mobile number.';

    /**
     * Resolve the active SMS driver for the school.
     */
    public function driver(): SmsDriverInterface
    {
        return match ($this->gateway()) {
            'sparrow' => app(SparrowSmsDriver::class),
            'aakash' => app(AakashSmsDriver::class),
            default => app(MockSmsDriver::class),
        };
    }

    public function gateway(): string
    {
        return app(SmsSettings::class)->gateway();
    }

    /** True when messages would really go out. In production the mock driver never counts. */
    public function isConfigured(): bool
    {
        return $this->driver()->isConfigured();
    }

    /** Outside production, the mock driver records messages in the log without sending them. */
    public function isTestMode(): bool
    {
        return $this->gateway() === 'mock' && $this->isConfigured();
    }

    /** The 10-digit mobile number (96/97/98…), or null for anything an SMS cannot reach, such as a landline. */
    public static function mobileNumber(?string $phone): ?string
    {
        $normalized = NepalPhone::normalize((string) $phone);

        return $normalized !== null && preg_match('/^9[678]\d{8}$/', $normalized) ? $normalized : null;
    }

    /**
     * Send a single SMS now and record it in sms_logs. For scheduled commands; web requests queue instead.
     *
     * @return array{success: bool, id?: string, error?: string, skipped?: bool}
     */
    public function send(
        string $phone,
        string $message,
        string $purpose = 'custom',
        ?string $recipientName = null,
        string $recipientType = 'guardian',
        ?string $batchId = null,
    ): array {
        $log = $this->queue($phone, $message, $purpose, $recipientName, $recipientType, $batchId);

        return $log->status === 'queued'
            ? $this->deliver($log)
            : ['success' => false, 'error' => (string) $log->error_message];
    }

    /**
     * Record an SMS as queued without sending it (or as failed, for a number SMS cannot reach).
     * Pass the queued ids to dispatchQueued() to have the queue worker send them.
     */
    public function queue(
        string $phone,
        string $message,
        string $purpose = 'custom',
        ?string $recipientName = null,
        string $recipientType = 'guardian',
        ?string $batchId = null,
    ): SmsLog {
        $mobile = self::mobileNumber($phone);

        return SmsLog::create([
            'recipient_phone' => $mobile ?? Str::limit(trim($phone), 20, ''),
            'recipient_name' => $recipientName === null ? null : Str::limit($recipientName, 150, ''),
            'recipient_type' => $recipientType,
            'message' => $message,
            'gateway' => $this->gateway(),
            'status' => $mobile ? 'queued' : 'failed',
            'purpose' => $purpose,
            'error_message' => $mobile ? null : self::INVALID_NUMBER,
            'batch_id' => $batchId,
        ]);
    }

    /**
     * Hand queued messages to the queue worker, CHUNK per job, once the current transaction commits.
     *
     * @param  list<int>  $smsLogIds
     */
    public function dispatchQueued(array $smsLogIds): void
    {
        $schoolId = app(CurrentSchool::class)->getOrFail()->id;

        foreach (array_chunk($smsLogIds, self::CHUNK) as $chunk) {
            SendQueuedSms::dispatch($schoolId, $chunk)->afterCommit();
        }
    }

    /**
     * Send one queued message through the gateway and record the outcome. The row is claimed first,
     * so a message another attempt already took is never sent twice.
     *
     * @param  string|null  $message  the text to send when the log keeps a shortened copy (a sign-in link must not sit in the log)
     * @return array{success: bool, id?: string, error?: string, skipped?: bool}
     */
    public function deliver(SmsLog $log, ?string $message = null): array
    {
        $claimed = SmsLog::whereKey($log->getKey())->where('status', 'queued')->update(['status' => 'sending']);
        if ($claimed === 0) {
            return ['success' => false, 'error' => 'This message is already being sent.'];
        }

        $result = $this->driver()->send($log->recipient_phone, $message ?? $log->message);

        $log->forceFill([
            'gateway' => $this->gateway(),
            'status' => match (true) {
                $result['success'] => 'sent',
                ! empty($result['skipped']) => 'skipped',
                default => 'failed',
            },
            'error_message' => isset($result['error']) ? Str::limit((string) $result['error'], 250) : null,
        ])->save();

        return $result;
    }

    /**
     * Queue an announcement to many people: one SMS per distinct mobile number (a guardian of three
     * siblings gets one copy), all under one batch id so the log can show each recipient's status.
     * The sender is recorded on each row; a sender who is not a school admin also has their own daily limit.
     *
     * @param  list<array{phone: ?string, name?: ?string, type?: string}>  $recipients
     * @return array{queued: int, duplicates: int, invalid: int, batch_id: string, credits: int}
     *
     * @throws ValidationException when no gateway is set up, or the school's or the sender's daily limit would be passed
     */
    public function queueBroadcast(array $recipients, string $message, string $purpose = 'emergency', ?User $sender = null): array
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'message' => 'No SMS gateway is configured, so nothing was sent. Add your Sparrow or Aakash SMS details under Gateway settings first.',
            ]);
        }

        ['valid' => $valid, 'invalid' => $invalid, 'duplicates' => $duplicates] = $this->partition($recipients);

        $schoolId = app(CurrentSchool::class)->getOrFail()->id;
        $batchId = (string) Str::uuid();

        // One broadcast at a time per school, so two admins sending together cannot pass the daily limit.
        return Cache::lock("school:{$schoolId}:sms-broadcast", 30)->block(10, function () use ($valid, $invalid, $duplicates, $message, $purpose, $schoolId, $batchId, $sender) {
            $left = $this->broadcastsLeftToday();
            if (count($valid) > $left) {
                throw ValidationException::withMessages(['message' => sprintf(
                    'This broadcast needs %s SMS, but only %s of today\'s %s broadcast SMS are left. Send to a smaller group or try again tomorrow.',
                    number_format(count($valid)), number_format($left), number_format($this->dailyBroadcastLimit()),
                )]);
            }

            if ($sender !== null && $this->limitsSender($sender)) {
                $senderLeft = $this->senderBroadcastsLeftToday($sender);
                if (count($valid) > $senderLeft) {
                    throw ValidationException::withMessages(['message' => __(
                        'This broadcast needs :needed SMS, but you have only :left of your :limit broadcast SMS left today. Send to fewer sections or try again tomorrow.',
                        ['needed' => number_format(count($valid)), 'left' => number_format($senderLeft), 'limit' => number_format($this->dailySenderLimit())],
                    )]);
                }
            }

            DB::transaction(function () use ($valid, $invalid, $message, $purpose, $schoolId, $batchId, $sender) {
                $gateway = $this->gateway();
                $now = now();
                $row = fn (array $r, string $status, ?string $error) => [
                    'school_id' => $schoolId,
                    'recipient_phone' => Str::limit($r['phone'], 20, ''),
                    'recipient_name' => $r['name'] === null ? null : Str::limit($r['name'], 150, ''),
                    'recipient_type' => $r['type'],
                    'message' => $message,
                    'gateway' => $gateway,
                    'status' => $status,
                    'purpose' => $purpose,
                    'error_message' => $error,
                    'batch_id' => $batchId,
                    'sent_by' => $sender?->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $rows = [
                    ...array_map(fn (array $r) => $row($r, 'queued', null), array_values($valid)),
                    ...array_map(fn (array $r) => $row($r, 'failed', self::INVALID_NUMBER), array_values($invalid)),
                ];
                foreach (array_chunk($rows, 500) as $chunk) {
                    SmsLog::insert($chunk);
                }

                $this->dispatchQueued(SmsLog::where('batch_id', $batchId)->where('status', 'queued')->orderBy('id')->pluck('id')->all());
            });

            return ['queued' => count($valid), 'duplicates' => $duplicates, 'invalid' => count($invalid), 'batch_id' => $batchId, 'credits' => count($valid) * SmsSegments::count($message)];
        });
    }

    /**
     * What a broadcast would cost before it is queued: distinct valid numbers (after removing repeats),
     * repeats and invalid numbers dropped, and SMS credits (each number × the message's SMS parts).
     *
     * @param  list<array{phone: ?string, name?: ?string, type?: string}>  $recipients
     * @return array{recipients: int, duplicates: int, invalid: int, encoding: 'gsm7'|'unicode', length: int, segments: int, credits: int}
     */
    public function estimate(array $recipients, string $message): array
    {
        ['valid' => $valid, 'invalid' => $invalid, 'duplicates' => $duplicates] = $this->partition($recipients);
        $text = SmsSegments::analyse($message);

        return [
            'recipients' => count($valid),
            'duplicates' => $duplicates,
            'invalid' => count($invalid),
            'encoding' => $text['encoding'],
            'length' => $text['length'],
            'segments' => $text['segments'],
            'credits' => count($valid) * $text['segments'],
        ];
    }

    /**
     * Split recipients into distinct valid mobiles and invalid numbers (keyed by number) and count repeats.
     * The same mobile typed differently ("+977 984-1234567") is a repeat.
     *
     * @param  list<array{phone: ?string, name?: ?string, type?: string}>  $recipients
     * @return array{valid: array<string, array{phone: string, name: ?string, type: string}>, invalid: array<string, array{phone: string, name: ?string, type: string}>, duplicates: int}
     */
    public function partition(array $recipients): array
    {
        $valid = [];
        $invalid = [];
        $duplicates = 0;
        foreach ($recipients as $recipient) {
            $phone = trim((string) ($recipient['phone'] ?? ''));
            if ($phone === '') {
                continue;
            }
            $mobile = self::mobileNumber($phone);
            $key = $mobile ?? 'invalid:'.$phone;
            if (isset($valid[$key]) || isset($invalid[$key])) {
                $duplicates++;

                continue;
            }
            $row = ['phone' => $mobile ?? $phone, 'name' => $recipient['name'] ?? null, 'type' => $recipient['type'] ?? 'custom'];
            if ($mobile) {
                $valid[$key] = $row;
            } else {
                $invalid[$key] = $row;
            }
        }

        return ['valid' => $valid, 'invalid' => $invalid, 'duplicates' => $duplicates];
    }

    /** Broadcast SMS one school may queue per day (config services.sms.daily_broadcast_limit). */
    public function dailyBroadcastLimit(): int
    {
        return max(0, (int) config('services.sms.daily_broadcast_limit', 5000));
    }

    /** Broadcast SMS queued or sent today. Automatic alerts (absence, fee reminders) do not count. */
    public function broadcastsToday(): int
    {
        return SmsLog::whereNotNull('batch_id')
            ->whereIn('status', ['queued', 'sending', 'sent'])
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    public function broadcastsLeftToday(): int
    {
        return max(0, $this->dailyBroadcastLimit() - $this->broadcastsToday());
    }

    /**
     * Whether this sender has a daily limit of their own. Class teachers do, so one of them cannot use up
     * the school's limit; school admins have only the school's.
     */
    public function limitsSender(User $sender): bool
    {
        return ! $sender->isSchoolAdmin();
    }

    /** Broadcast SMS one class teacher may queue per day (config services.sms.daily_sender_limit). */
    public function dailySenderLimit(): int
    {
        return max(0, (int) config('services.sms.daily_sender_limit', 300));
    }

    /** Broadcast SMS this person queued or sent today (same counting as broadcastsToday()). */
    public function broadcastsTodayBy(User $sender): int
    {
        return SmsLog::whereNotNull('batch_id')
            ->where('sent_by', $sender->id)
            ->whereIn('status', ['queued', 'sending', 'sent'])
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    public function senderBroadcastsLeftToday(User $sender): int
    {
        return max(0, $this->dailySenderLimit() - $this->broadcastsTodayBy($sender));
    }

    /**
     * What this person may still send today, for the composer and the review page: the school's allowance,
     * and for a class teacher the smaller of that and their own.
     *
     * @return array{left: int, limit: int}
     */
    public function allowanceFor(User $sender): array
    {
        if (! $this->limitsSender($sender)) {
            return ['left' => $this->broadcastsLeftToday(), 'limit' => $this->dailyBroadcastLimit()];
        }

        return [
            'left' => min($this->broadcastsLeftToday(), $this->senderBroadcastsLeftToday($sender)),
            'limit' => $this->dailySenderLimit(),
        ];
    }

    /**
     * Queue the morning roll-call absence alert to the primary guardian (sent by the queue worker).
     */
    public function queueAbsenceAlert(Student $student, DateTimeInterface $date): ?SmsLog
    {
        $guardian = $student->primaryGuardian();
        if (! $guardian || empty($guardian->phone)) {
            return null;
        }

        $schoolName = current_school()?->name ?? 'School';
        $bsDate = NepaliDate::bs($date, 'Y-m-d') ?? $date->format('Y-m-d');

        $message = "Dear Guardian, your ward {$student->fullName()} was marked ABSENT today ({$bsDate} BS) at {$schoolName}. If unexpected, please contact the school.";

        return $this->queue(
            phone: $guardian->phone,
            message: $message,
            purpose: 'absence_alert',
            recipientName: $guardian->name,
            recipientType: 'guardian',
        );
    }

    /**
     * Send fee due reminder before deadline to primary guardian.
     */
    public function sendFeeDueReminder(FeeInvoice $invoice): ?array
    {
        $student = $invoice->student;
        $guardian = $student?->primaryGuardian();
        if (! $guardian || empty($guardian->phone)) {
            return null;
        }

        $schoolName = current_school()?->name ?? 'School';
        $dueRupees = number_format($invoice->balance() / 100, 2);
        $dueBs = $invoice->due_on ? (NepaliDate::bs($invoice->due_on, 'Y-m-d') ?? $invoice->due_on->toDateString()) : 'soon';

        $message = "Dear Guardian, fee reminder for {$student->fullName()}: Rs. {$dueRupees} is due by {$dueBs} BS. Please clear dues at the earliest. - {$schoolName}";

        return $this->send(
            phone: $guardian->phone,
            message: $message,
            purpose: 'fee_due',
            recipientName: $guardian->name,
            recipientType: 'guardian',
        );
    }
}
