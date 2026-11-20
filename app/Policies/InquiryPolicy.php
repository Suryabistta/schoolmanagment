<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Inquiries contain personal data: staff can read and update them; only school admins can delete or export. */
class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Editor);
    }

    public function view(User $user, Model $inquiry): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $inquiry): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Model $inquiry): bool
    {
        return $user->is_active && $user->isSchoolAdmin();
    }

    public function export(User $user): bool
    {
        return $user->is_active && $user->isSchoolAdmin();
    }
}
