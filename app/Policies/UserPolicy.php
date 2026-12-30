<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Adnin rights.
     * @param \App\Models\User $user
     * @param string $ability
     * @return boolean|null
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    /**
     * View user.
     * @param \App\Models\User $currentUser
     * @param \App\Models\User $user
     * @return boolean
     */
    public function view(User $currentUser, User $user): bool
    {
        return $currentUser->can('view users');
    }

    /**
     * Edit user.
     * @param \App\Models\User $currentUser
     * @param \App\Models\User $user
     * @return boolean
     */
    public function update(User $currentUser, User $user): bool
    {
        return $currentUser->can('edit users');
    }

    /**
     * Delete user.
     * Can't remove self or admin.
     * @param \App\Models\User $currentUser
     * @param \App\Models\User $user
     * @return boolean
     */
    public function delete(User $currentUser, User $user): bool
    {
        if ($currentUser->id === $user->id) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return false;
        }

        return $currentUser->can('delete users');
    }

    /**
     * Restore user.
     * @param \App\Models\User $currentUser
     * @param \App\Models\User $user
     * @return boolean
     */
    public function restore(User $currentUser, User $user): bool
    {
        return $this->update($currentUser, $user);
    }

    /**
     * Force delete
     * @param \App\Models\User $currentUser
     * @param \App\Models\User $user
     * @return boolean
     */
    public function forceDelete(User $currentUser, User $user): bool
    {
        return false;
    }
}
