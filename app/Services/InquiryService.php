<?php

namespace App\Services;

use App\Mail\InquiryAcknowledgement;
use App\Mail\NewInquiryNotification;
use App\Models\AdmissionInquiry;
use App\Support\NepaliDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Saves a public inquiry with a per-school reference such as ADM-2083-0001
 * (Bikram Sambat year), then emails the school. The inquiry is always saved
 * first, so a mail failure never loses it; the admin shows unsent notifications.
 */
class InquiryService
{
    public function __construct(private SettingsService $settings) {}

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

        $this->notify($inquiry);

        return $inquiry;
    }

    public function notify(Model $inquiry): bool
    {
        $site = $this->settings->all();
        $to = $site['notification_email'] ?: ($inquiry instanceof AdmissionInquiry ? $site['admission_email'] : null) ?: $site['email'];

        try {
            if ($to) {
                Mail::to($to)->send(new NewInquiryNotification($inquiry, $site));
                $inquiry->forceFill(['notified_at' => now()])->save();
            }
            if ($inquiry->email) {
                Mail::to($inquiry->email)->send(new InquiryAcknowledgement($inquiry, $site));
            }

            return (bool) $to;
        } catch (Throwable $e) {
            Log::warning('Inquiry notification failed', ['reference' => $inquiry->reference, 'school' => $inquiry->school_id, 'error' => $e->getMessage()]);

            return false;
        }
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
