<?php

namespace App\Rules;

use App\Models\User;
use App\Tenancy\UserScope;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A sign-in email no other account uses. Emails are unique on the whole platform (one account per
 * email, so password resets need no school; docs/03 §10), but only a clash with one of this school's
 * own accounts is named as such. A clash with another school's account or with platform staff gets
 * a message that does not say whose it is, so a school cannot probe who else uses the platform.
 */
class SignInEmailAvailable implements ValidationRule
{
    /** @param  int|null  $ignoreUserId  the account being edited, which may keep its own email */
    public function __construct(private ?int $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $owner = User::withoutGlobalScope(UserScope::class)
            ->where('email', $value)
            ->when($this->ignoreUserId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->first(['id', 'school_id']);

        if ($owner === null) {
            return;
        }

        $fail($owner->school_id !== null && (int) $owner->school_id === current_school()?->id
            ? __('Another account in this school already signs in with this email.')
            : __('This email can\'t be used. Use another address or ask platform support.'));
    }
}
