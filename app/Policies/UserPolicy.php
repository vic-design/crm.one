<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Adnin rights.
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
     */
    public function view(User $currentUser, User $user): bool
    {
        return $currentUser->can('view users');
    }

    /**
     * Edit user.
     */
    public function update(User $currentUser, User $user): bool
    {
        return $currentUser->can('edit users');
    }

    /**
     * Delete user.
     * Can't remove self or admin.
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
     */
    public function restore(User $currentUser, User $user): bool
    {
        return $this->update($currentUser, $user);
    }

    /**
     * Force delete
     */
    public function forceDelete(User $currentUser, User $user): bool
    {
        return false;
    }
}
