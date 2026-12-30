<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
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
        return $user->can('view todos');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function view(User $user, Task $task): bool
    {
        return $user->can('view todos');
    }

    /**
     * @param \App\Models\User $user
     * @return boolean
     */
    public function create(User $user): bool
    {
        return $user->can('create todos');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function update(User $user, Task $task): bool
    {
        return $user->can('edit todos')
            && ($task->isCreatedBy($user) || $task->isAssignedTo($user));
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->can('delete todos') && $task->isCreatedBy($user);
    }

    /**
     * Менять исполнителя могут только создатель или текущий исполнитель.
     */
    /**
     * Performer's change only creator or current performer
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function changeAssignee(User $user, Task $task): bool
    {
        return $task->isCreatedBy($user) || $task->isAssignedTo($user);
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function comment(User $user, Task $task): bool
    {
        return $user->can('view todos');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function worklog(User $user, Task $task): bool
    {
        return $user->can('view todos');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function observe(User $user, Task $task): bool
    {
        return $user->can('view todos');
    }

    /**
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function attach(User $user, Task $task): bool
    {
        return $task->isCreatedBy($user)
            || $task->isAssignedTo($user)
            || $task->observers()->where('users.id', $user->id)->exists();
    }

    /**
     * Creator and performer only can manage observers
     * @param \App\Models\User $user
     * @param \App\Models\Task $task
     * @return boolean
     */
    public function manageObservers(User $user, Task $task): bool
    {
        return $task->isCreatedBy($user) || $task->isAssignedTo($user);
    }
}
