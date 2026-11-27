<?php

namespace App\Http\Requests\Admin\School;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Http\Requests\Admin\Concerns\AcceptsBsDates;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Http\Requests\Admin\Concerns\StaffLoginRules;
use App\Rules\NepalPhone;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * A staff record. "login" can also give the person a sign-in account in the same step:
 * none (no account), existing (link the account picked in user_id) or new (create one with
 * login_role, signing in with the record's email and/or mobile number).
 */
class StaffRequest extends FormRequest
{
    use AcceptsBsDates, SchoolRules, StaffLoginRules;

    protected function prepareForValidation(): void
    {
        $this->mergeBsDates(['joined_on']);
        $this->normaliseLoginPhone('phone');
    }

    public function rules(): array
    {
        $staff = $this->route('staffMember');
        $newLogin = $this->input('login') === 'new';

        return [
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'phone' => $newLogin ? $this->loginPhoneRules('email', landlineWithEmail: true) : ['nullable', 'string', 'max:20', new NepalPhone],
            'email' => $newLogin ? $this->loginEmailRules('phone') : ['nullable', 'email', 'max:150'],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::enum(StaffStatus::class)],
            'login' => ['nullable', 'in:none,existing,new'],
            'user_id' => ['exclude_if:login,new', 'exclude_if:login,none', 'nullable', 'integer', $this->existsInSchool('users'), $this->uniqueInSchool('staff', 'user_id', $staff?->id)],
            'login_role' => ['exclude_unless:login,new', 'required', Rule::in(array_map(fn (Role $r) => $r->value, Role::schoolRoles()))],
            'login_setup' => ['exclude_unless:login,new', 'required', 'in:invite,temporary'],
            'login_password' => ['exclude_unless:login,new', 'nullable', 'required_if:login_setup,temporary', Password::defaults()],
            'teacher_profile_id' => ['nullable', 'integer', $this->existsInSchool('teacher_profiles')],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => __('That account is already linked to another staff record.'),
            'login_password.required_if' => __('Type the temporary password, or choose to send a sign-in link instead.'),
            ...($this->input('login') === 'new' ? $this->loginMessages() : []),
            ...$this->bsDateMessages(['joined_on']),
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkInvitationCanBeSent($validator, $this->wantsNewLogin() && $this->input('login_setup') === 'invite', 'email', 'phone'),
        ];
    }

    public function wantsNewLogin(): bool
    {
        return $this->input('login') === 'new';
    }

    /** Validated staff fields with the phone normalised (the sign-in fields are not staff data). */
    public function staffData(): array
    {
        $data = collect($this->validated())->except(['login', 'login_role', 'login_setup', 'login_password'])->all();
        $data['phone'] = filled($data['phone'] ?? null) ? NepalPhone::normalize($data['phone']) : null;
        if (in_array($this->input('login'), ['none', 'new'], true)) {
            $data['user_id'] = null;
        }

        return $data;
    }

    /**
     * The account to create for login=new: the staff member's name, email and mobile number.
     *
     * @return array{name: string, email: ?string, phone: ?string, role: string}
     */
    public function loginData(): array
    {
        return [
            'name' => $this->validated('name'),
            'email' => $this->validated('email'),
            'phone' => SmsService::mobileNumber((string) $this->validated('phone')),
            'role' => $this->validated('login_role'),
        ];
    }

    /** The temporary password for the new account, or null to send a sign-in link. */
    public function temporaryPassword(): ?string
    {
        return $this->validated('login_setup') === 'temporary' ? $this->validated('login_password') : null;
    }
}
