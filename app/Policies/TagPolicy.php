<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

class TagPolicy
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
        return $user->can('view tags');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Tag $tag
     * @return boolean
     */
    public function view(User $user, Tag $tag): bool
    {
        return $user->can('view tags');
    }

    /**
     * @param \App\Models\User $user
     * @return boolean
     */
    public function create(User $user): bool
    {
        return $user->can('create tags');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Tag $tag
     * @return boolean
     */
    public function update(User $user, Tag $tag): bool
    {
        return $user->can('edit tags');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Tag $tag
     * @return boolean
     */
    public function delete(User $user, Tag $tag): bool
    {
        return $user->can('delete tags');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Tag $tag
     * @return boolean
     */
    public function restore(User $user, Tag $tag): bool
    {
        return $this->update($user, $tag);
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Tag $tag
     * @return boolean
     */
    public function forceDelete(User $user, Tag $tag): bool
    {
        return false;
    }
}
