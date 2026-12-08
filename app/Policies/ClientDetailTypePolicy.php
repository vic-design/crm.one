<?php

namespace App\Policies;

use App\Models\ClientDetailType;
use App\Models\User;

class ClientDetailTypePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('manage client detail types');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClientDetailType $clientDetailType): bool
    {
        return $user->can('manage client detail types');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('manage client detail types');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClientDetailType $clientDetailType): bool
    {
        // Системные типы нельзя редактировать
        if ($clientDetailType->is_system) {
            return false;
        }

        return $user->can('manage client detail types');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ClientDetailType $clientDetailType): bool
    {
        // Системные типы нельзя удалять
        if ($clientDetailType->is_system) {
            return false;
        }

        return $user->can('manage client detail types');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ClientDetailType $clientDetailType): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ClientDetailType $clientDetailType): bool
    {
        return false;
    }
}
