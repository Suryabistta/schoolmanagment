<?php

namespace App\Services\Sms;

use App\Models\Fees\FeeInvoice;
use App\Models\SmsLog;
use App\Models\Student;
use App\Rules\NepalPhone;
use App\Support\NepaliDate;
use DateTimeInterface;
use Illuminate\Support\Str;

class SmsService
{
    /**
     * Resolve the active SMS driver for the school.
     */
    public function driver(): SmsDriverInterface
    {
        $gateway = setting('sms_gateway', app()->environment('testing') ? 'mock' : 'mock');

        return match ($gateway) {
            'sparrow' => app(SparrowSmsDriver::class),
            'aakash' => app(AakashSmsDriver::class),
            default => app(MockSmsDriver::class),
        };
    }

    /**
     * Send a single SMS and record in sms_logs.
     *
     * @return array{success: bool, id?: string, error?: string}
     */
    public function send(
        string $phone,
        string $message,
        string $purpose = 'custom',
        ?string $recipientName = null,
        string $recipientType = 'guardian',
        ?string $batchId = null,
    ): array {
        $normalizedPhone = NepalPhone::normalize($phone) ?? preg_replace('/\D+/', '', $phone);
        $gatewayName = setting('sms_gateway', 'mock');

        if (empty($normalizedPhone)) {
            SmsLog::create([
                'recipient_phone' => $phone,
                'recipient_name' => $recipientName,
                'recipient_type' => $recipientType,
                'message' => $message,
                'gateway' => $gatewayName,
                'status' => 'failed',
                'purpose' => $purpose,
                'error_message' => 'Invalid mobile number.',
                'batch_id' => $batchId,
            ]);

            return ['success' => false, 'error' => 'Invalid mobile number.'];
        }

        $result = $this->driver()->send($normalizedPhone, $message);

        SmsLog::create([
            'recipient_phone' => $normalizedPhone,
            'recipient_name' => $recipientName,
            'recipient_type' => $recipientType,
            'message' => $message,
            'gateway' => $gatewayName,
            'status' => $result['success'] ? 'sent' : 'failed',
            'purpose' => $purpose,
            'error_message' => $result['error'] ?? null,
            'batch_id' => $batchId,
        ]);

        return $result;
    }

    /**
     * Send automated morning roll-call absence alert to primary guardian.
     */
    public function sendAbsenceAlert(Student $student, DateTimeInterface $date): ?array
    {
        $guardian = $student->primaryGuardian();
        if (! $guardian || empty($guardian->phone)) {
            return null;
        }

        $schoolName = current_school()?->name ?? 'School';
        $bsDate = NepaliDate::bs($date, 'Y-m-d') ?? $date->format('Y-m-d');

        $message = "Dear Guardian, your ward {$student->fullName()} was marked ABSENT today ({$bsDate} BS) at {$schoolName}. If unexpected, please contact the school.";

        return $this->send(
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
        $dueRupees = number_format($invoice->balance_due / 100, 2);
        $dueBs = $invoice->due_date ? (NepaliDate::bs($invoice->due_date, 'Y-m-d') ?? $invoice->due_date->toDateString()) : 'soon';

        $message = "Dear Guardian, fee reminder for {$student->fullName()}: Rs. {$dueRupees} is due by {$dueBs} BS. Please clear dues at the earliest. - {$schoolName}";

        return $this->send(
            phone: $guardian->phone,
            message: $message,
            purpose: 'fee_due',
            recipientName: $guardian->name,
            recipientType: 'guardian',
        );
    }

    /**
     * Broadcast an announcement SMS to multiple recipients.
     *
     * @param  list<array{phone: string, name?: string, type?: string}>  $recipients
     * @return array{total: int, sent: int, failed: int}
     */
    public function broadcast(array $recipients, string $message, string $purpose = 'emergency'): array
    {
        $batchId = (string) Str::uuid();
        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            $phone = $recipient['phone'] ?? '';
            if (empty($phone)) {
                $failed++;
                continue;
            }

            $res = $this->send(
                phone: $phone,
                message: $message,
                purpose: $purpose,
                recipientName: $recipient['name'] ?? null,
                recipientType: $recipient['type'] ?? 'custom',
                batchId: $batchId,
            );

            if ($res['success']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => count($recipients),
            'sent' => $sent,
            'failed' => $failed,
            'batch_id' => $batchId,
        ];
    }
}
