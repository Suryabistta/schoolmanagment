<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Rules\NepalPhone;
use App\Rules\SignInEmailAvailable;
use App\Services\AccountInvitations;
use App\Services\Sms\SmsService;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Rules for a staff sign-in: an email (unique on the whole platform, see docs/03 §10, though only a clash
 * with this school's own accounts is named; see SignInEmailAvailable) and/or a Nepali mobile number
 * (unique within the school), so the person can sign in with either.
 * Shared by the Users form and the "give this staff member a login" option on the Staff form.
 */
trait StaffLoginRules
{
    /** Stores a typed mobile number as its 10 digits, so "+977 984-1234567" and "9841234567" are one number. */
    protected function normaliseLoginPhone(string $field): void
    {
        $mobile = SmsService::mobileNumber((string) $this->input($field));
        if ($mobile !== null) {
            $this->merge([$field => $mobile]);
        }
    }

    protected function loginEmailRules(string $phoneField, ?int $ignoreUserId = null): array
    {
        return ['nullable', "required_without:{$phoneField}", 'email', 'max:150', new SignInEmailAvailable($ignoreUserId)];
    }

    /**
     * @param  bool  $landlineWithEmail  a staff record may keep a landline when the login uses its email
     *                                   (the landline is then simply not used to sign in)
     */
    protected function loginPhoneRules(string $emailField, ?int $ignoreUserId = null, bool $landlineWithEmail = false): array
    {
        return [
            'nullable', "required_without:{$emailField}", 'string', 'max:20',
            function (string $attribute, mixed $value, Closure $fail) use ($emailField, $landlineWithEmail) {
                if (SmsService::mobileNumber((string) $value) !== null) {
                    return;
                }
                if ($landlineWithEmail && $this->filled($emailField) && NepalPhone::normalize((string) $value) !== null) {
                    return;
                }
                $fail(__('Enter a Nepali mobile number, e.g. 9841234567. A landline cannot be used to sign in.'));
            },
            Rule::unique('users', 'phone')->where('school_id', current_school()->id)->ignore($ignoreUserId),
        ];
    }

    /** @return array<string, string> */
    protected function loginMessages(string $emailField = 'email', string $phoneField = 'phone'): array
    {
        $either = __('Enter an email or a mobile number, so the person can sign in.');

        return [
            "{$emailField}.required_without" => $either,
            "{$phoneField}.required_without" => $either,
            "{$phoneField}.unique" => __('Another account in this school already signs in with this mobile number.'),
        ];
    }

    /** A sign-in link goes by email, or by SMS when the school's SMS gateway is set up. */
    protected function checkInvitationCanBeSent(Validator $validator, bool $inviting, string $emailField, string $phoneField): void
    {
        if (! $inviting || $validator->errors()->hasAny([$emailField, $phoneField]) || $this->filled($emailField)) {
            return;
        }

        if (! app(AccountInvitations::class)->canSendSms()) {
            $validator->errors()->add($phoneField, __('SMS is not set up for this school, so a sign-in link cannot be sent to a phone. Add an email, set up SMS under SMS & Alerts, or type a temporary password instead.'));
        }
    }
}
