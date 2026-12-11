<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Creating, editing and moving tasks is the project's "work" ability (ProjectPolicy::work,
 * checked on the routes). Deleting is stricter.
 */
class TaskPolicy
{
    /**
     * Change a task's status (drag on the board, or the Status field when editing):
     * one of its assignees, the person who created it, or a supervisor. Superadmins pass via Gate::before.
     * Managers and staff only move tasks they created or are assigned to.
     */
    public function move(User $user, Task $task): bool
    {
        return $user->role->movesAllTasks()
            || $task->reporter_id === $user->getKey()
            || $task->isAssignedTo($user);
    }

    /** Managers and supervisors (and superadmins) delete tasks; staff do not. */
    public function delete(User $user, Task $task): bool
    {
        return $user->role->leadsAllProjects();
    }
}
