<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Website content (news, notices, pages, gallery, …): school admins and content editors.
 * School isolation is enforced separately by the tenant scope (another school's record
 * can't even be loaded), and module switches by the route middleware.
 */
class ContentPolicy
{
    private function canManage(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Editor);
    }

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->canManage($user);
    }
}
