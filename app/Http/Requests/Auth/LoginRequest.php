<?php

namespace App\Http\Requests\Auth;

use App\Services\Sms\SmsService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Staff sign-in. The "email" field also takes a Nepali mobile number (9841234567, +977 984-1234567 …),
 * so teachers without an email can sign in with the number the school saved for them.
 * The field keeps its name so password managers and existing forms keep working.
 */
class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->signInField() === null) {
                    $fail(__('Enter your email address or your mobile number, e.g. 9841234567.'));
                }
            }],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array{0: 'email'|'phone', 1: string}|null the users column to look in and the normalised value */
    public function signInField(): ?array
    {
        $typed = trim((string) $this->input('email'));

        if (str_contains($typed, '@')) {
            return filter_var($typed, FILTER_VALIDATE_EMAIL) ? ['email', $typed] : null;
        }

        $mobile = SmsService::mobileNumber($typed);

        return $mobile === null ? null : ['phone', $mobile];
    }

    /** Credentials for the guard: the email or the mobile number, the password, and only active accounts. */
    public function credentials(): array
    {
        [$column, $value] = $this->signInField();

        return [$column => $value, 'password' => (string) $this->input('password'), 'is_active' => true];
    }

    /** Failed attempts are counted per account and address, the same for every way of writing the number. */
    public function throttleKey(): string
    {
        return $this->normalisedSignInName().'|'.$this->ip();
    }

    /**
     * Failed attempts on one account from any address, so guesses spread over many addresses still add up.
     * Counted within this school (or the console): a mobile number is unique only within a school, so the
     * same number at another school is another person's account.
     */
    public function accountThrottleKey(): string
    {
        return 'login-account:'.(current_school()?->id ?? 'console').'|'.$this->normalisedSignInName();
    }

    /** The email lower-cased or the mobile number as its 10 digits (what was typed, when it is neither). */
    private function normalisedSignInName(): string
    {
        return Str::transliterate(Str::lower($this->signInField()[1] ?? (string) $this->input('email')));
    }
}
