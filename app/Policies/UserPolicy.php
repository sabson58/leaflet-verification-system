<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.manage');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can('users.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.manage');
    }

    /** Non-super-admins cannot touch Super Administrator accounts. */
    public function update(User $actor, User $target): bool
    {
        return $actor->can('users.manage') && ($actor->isSuperAdmin() || ! $target->isSuperAdmin());
    }

    /** Nobody can deactivate themselves (prevents locking out the last admin by accident). */
    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $this->update($actor, $target);
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }

    /** Changing one's own roles/permissions is not allowed. */
    public function assignRoles(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $this->update($actor, $target);
    }
}
