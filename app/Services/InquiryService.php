<?php

namespace App\Services;

use App\Mail\InquiryAcknowledgement;
use App\Mail\NewInquiryNotification;
use App\Models\AdmissionInquiry;
use App\Services\Push\StaffAlerts;
use App\Support\NepaliDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Saves a public inquiry with a per-school reference such as ADM-2083-0001
 * (Bikram Sambat year), then emails the school. The inquiry is always saved
 * first, so a mail failure never loses it; the admin shows unsent notifications.
 * The staff who handle inquiries also get a phone alert (StaffAlerts).
 *
 * The acknowledgement goes to an address anyone can type, so it is capped per
 * recipient: the inquiry is still saved, only the extra "we received it" emails stop.
 *
 * Languages: the school's email is in the school's default language (site_locale); the visitor's
 * acknowledgement is in the language of the form they filled in (the school's default on a resend).
 */
class InquiryService
{
    /** Acknowledgements one address can receive from one school per day. */
    public const ACKS_PER_SCHOOL_PER_DAY = 3;

    /** Acknowledgements one address can receive from all schools on the platform per day. */
    public const ACKS_PER_ADDRESS_PER_DAY = 10;

    public function __construct(private SettingsService $settings, private StaffAlerts $alerts) {}

    /**
     * @param  class-string<Model>  $modelClass  AdmissionInquiry or ContactInquiry
     */
    public function submit(string $modelClass, array $data, Request $request): Model
    {
        $inquiry = $this->createWithReference($modelClass, [
            ...$data,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        $this->notify($inquiry, app()->getLocale());
        $this->alerts->inquiryReceived($inquiry);

        return $inquiry;
    }

    /**
     * @param  string|null  $visitorLocale  the language the visitor used the form in; null (an admin resending) means the school's default
     */
    public function notify(Model $inquiry, ?string $visitorLocale = null): bool
    {
        $site = $this->settings->all();
        $to = $site['notification_email'] ?: ($inquiry instanceof AdmissionInquiry ? $site['admission_email'] : null) ?: $site['email'];
        $schoolLocale = in_array($site['site_locale'] ?? null, ['en', 'ne'], true) ? $site['site_locale'] : 'en';

        try {
            if ($to) {
                Mail::to($to)->locale($schoolLocale)->send(new NewInquiryNotification($inquiry, $site));
                $inquiry->forceFill(['notified_at' => now()])->save();
            }
            if ($inquiry->email && $this->mayAcknowledge($inquiry)) {
                Mail::to($inquiry->email)->locale(in_array($visitorLocale, ['en', 'ne'], true) ? $visitorLocale : $schoolLocale)
                    ->send(new InquiryAcknowledgement($inquiry, $site));
            }

            return (bool) $to;
        } catch (Throwable $e) {
            Log::warning('Inquiry notification failed', ['reference' => $inquiry->reference, 'school' => $inquiry->school_id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** Counts the acknowledgement against the recipient's daily caps; false once either cap is reached. */
    private function mayAcknowledge(Model $inquiry): bool
    {
        $address = $this->recipientKey($inquiry->email);
        $limits = [
            "inquiry-ack:{$inquiry->school_id}:{$address}" => self::ACKS_PER_SCHOOL_PER_DAY,
            "inquiry-ack:all:{$address}" => self::ACKS_PER_ADDRESS_PER_DAY,
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                Log::info('Inquiry acknowledgement skipped: recipient cap reached', ['reference' => $inquiry->reference, 'school' => $inquiry->school_id]);

                return false;
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 86400);
        }

        return true;
    }

    /** One key per mailbox: case-insensitive, and "name+anything@" counts as "name@". */
    private function recipientKey(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', Str::lower(trim($email)), 2), 2, '');

        return hash('sha256', Str::before($local, '+').'@'.$domain);
    }

    private function createWithReference(string $modelClass, array $attributes): Model
    {
        $bsYear = (int) (NepaliDate::bs(now(), 'Y') ?? now()->year);

        // Retry on the rare race where two submissions take the same sequence number.
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($modelClass, $attributes, $bsYear) {
                    $sequence = (int) $modelClass::where('bs_year', $bsYear)->lockForUpdate()->max('sequence') + 1;

                    return $modelClass::create([
                        ...$attributes,
                        'bs_year' => $bsYear,
                        'sequence' => $sequence,
                        'reference' => sprintf('%s-%d-%04d', $modelClass::REFERENCE_PREFIX, $bsYear, $sequence),
                    ]);
                });
            } catch (QueryException $e) {
                if ($attempt >= 3 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }
    }
}
