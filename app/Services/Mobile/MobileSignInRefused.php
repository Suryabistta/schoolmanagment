<?php

namespace App\Services\Mobile;

use RuntimeException;

/**
 * The password matched, but the app may not sign this staff account in yet: it still has a temporary
 * password, or it has two-factor sign-in and the code is missing or wrong. [field] is the form field the
 * app shows the message under, [reason] a stable code the app can branch on, [countsAsFailure] whether it
 * counts towards the sign-in lockout, and [websiteUrl] the school page where the person can fix it.
 */
class MobileSignInRefused extends RuntimeException
{
    public const PASSWORD_CHANGE_REQUIRED = 'password_change_required';

    public const TWO_FACTOR_REQUIRED = 'two_factor_required';

    public const TWO_FACTOR_INVALID = 'two_factor_invalid';

    public function __construct(
        public readonly string $field,
        string $message,
        public readonly string $reason,
        public readonly bool $countsAsFailure = false,
        public readonly ?string $websiteUrl = null,
    ) {
        parent::__construct($message);
    }
}
