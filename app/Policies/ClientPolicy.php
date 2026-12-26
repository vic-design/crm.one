<?php

namespace App\Policies;

use App\Enums\ClientUserRole;
use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Check for admin
     * @param \App\Models\User $user
     * @param string $ability
     * @return boolean|null
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'delete') {
            return null;
        }

        return $user->hasRole('admin') ? true : null;
    }

    /**
     * Determine whether the user can view any models.
     * @param \App\Models\User $user
     * @return boolean
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view clients');
    }

    /**
     * Determine whether the user can view the model.
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return boolean
     */
    public function view(User $user, Client $client): bool
    {
        return $client->managers()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     * @param \App\Models\User $user
     * @return boolean
     */
    public function create(User $user): bool
    {
        return $user->can('create clients');
    }

    /**
     * Determine whether the user can update the model.
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return boolean
     */
    public function update(User $user, Client $client): bool
    {
        return $client->managers()
            ->where('user_id', $user->id)
            ->whereIn('role', [ClientUserRole::OWNER->value, ClientUserRole::CREATOR->value])
            ->exists();
    }

     /**
     * Determine whether the user can delete the model.
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return boolean
     */
    public function delete(User $user, Client $client): bool
    {
        if ($client->children()->count() > 0) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return $user->can('delete clients');
        }

        $canManage = $client->managers()
            ->where('user_id', $user->id)
            ->whereIn('role', [ClientUserRole::CREATOR->value, ClientUserRole::OWNER->value])
            ->exists();

        return $canManage && $user->can('delete clients');
    }

    /**
     * Determine whether the user can restore the model.
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return boolean
     */
    public function restore(User $user, Client $client): bool
    {
        return $this->update($user, $client);
    }

    /**
     * Determine whether the user can permanently delete the model.
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return boolean
     */
    public function forceDelete(User $user, Client $client): bool
    {
        return false;
    }
}
