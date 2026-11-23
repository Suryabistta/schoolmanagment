<?php

namespace App\Http\Requests\Site\Concerns;

use App\Rules\NepalPhone;
use App\Support\SpamGuard;
use Illuminate\Validation\Validator;

trait GuardsAgainstSpam
{
    public function after(): array
    {
        return [function (Validator $validator) {
            if (! SpamGuard::isHoneypotFilled($this) && ($error = SpamGuard::timingError($this))) {
                $validator->errors()->add('form', __($error));
            }
        }];
    }

    /** True when a bot filled the hidden field: the controller pretends success without saving. */
    public function isSpam(): bool
    {
        return SpamGuard::isHoneypotFilled($this);
    }

    protected function normalizedPhone(?string $value): ?string
    {
        return filled($value) ? NepalPhone::normalize($value) : null;
    }
}
