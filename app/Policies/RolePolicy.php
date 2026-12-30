<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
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
     * @param \App\Models\User $user
     * @return boolean
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view roles');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function view(User $user, Role $role): bool
    {
        return $user->can('view roles');
    }

    /**
     * @param \App\Models\User $user
     * @return boolean
     */
    public function create(User $user): bool
    {
        return $user->can('create roles');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function update(User $user, Role $role): bool
    {
        return $user->can('edit roles');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function delete(User $user, Role $role): bool
    {
        if ($role->name === 'admin') {
            return false;
        }

        if ($role->users()->exists()) {
            return false;
        }

        return $user->can('delete roles');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function restore(User $user, Role $role): bool
    {
        return $this->update($user, $role);
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function forceDelete(User $user, Role $role): bool
    {
        return false;
    }

    /**
     * Attach role.
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function assign(User $user, Role $role): bool
    {
        return $user->can('edit users');
    }

    /**
     * Detach role
     * @param \App\Models\User $user
     * @param \App\Models\Role $role
     * @return boolean
     */
    public function revoke(User $user, Role $role): bool
    {
        return $user->can('edit users');
    }
}
