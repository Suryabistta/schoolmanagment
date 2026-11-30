<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Http\Requests\Admin\Concerns\StaffLoginRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * A staff sign-in account. It needs an email or a Nepali mobile number (or both). A new account gets
 * its password either from a "set your password" link (password_setup=invite, the default) or from a
 * temporary password typed here, which its owner must change at first sign-in.
 */
class UserRequest extends FormRequest
{
    use StaffLoginRules;

    public function authorize(): bool
    {
        return $this->user()->can('manage-users');
    }

    protected function prepareForValidation(): void
    {
        $this->normaliseLoginPhone('phone');

        if (! $this->route('user') && ! $this->filled('password_setup')) {
            $this->merge(['password_setup' => $this->filled('password') ? 'temporary' : 'invite']);
        }
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => $this->loginEmailRules('phone', $user?->id),
            'phone' => $this->loginPhoneRules('email', $user?->id),
            'role' => ['required', Rule::in(array_map(fn (Role $r) => $r->value, Role::schoolRoles()))],
            'is_active' => ['boolean'],
            'password_setup' => [$user ? 'exclude' : 'required', 'in:invite,temporary'],
            'password' => [$user ? 'nullable' : 'required_if:password_setup,temporary', 'nullable', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return $this->loginMessages();
    }

    /** An invitation needs a way to reach the person. */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkInvitationCanBeSent($validator, $this->input('password_setup') === 'invite', 'email', 'phone'),
        ];
    }

    public function wantsInvitation(): bool
    {
        return ! $this->route('user') && $this->validated('password_setup') === 'invite';
    }
}
