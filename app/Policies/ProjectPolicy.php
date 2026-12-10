<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Superadmins pass every check before these methods run (Gate::before in AppServiceProvider).
 *
 *   Manager, Supervisor  see every project; work on tasks, manage members and delete projects everywhere.
 *   Staff                sees and works in the projects they belong to; manages the ones they own.
 */
class ProjectPolicy
{
    /** Every role may start a project. */
    public function create(User $user): bool
    {
        return $user->role->canCreateProjects();
    }

    /** Open the project: read the board and tasks, and comment. */
    public function view(User $user, Project $project): bool
    {
        return $user->role->seesAllProjects() || $project->hasMember($user);
    }

    /** Create and edit tasks. (Moving them has its own rule: TaskPolicy::move.) */
    public function work(User $user, Project $project): bool
    {
        return $user->role->leadsAllProjects() || $project->hasMember($user);
    }

    /** Add and remove members: the owner, or any manager/supervisor. */
    public function manageMembers(User $user, Project $project): bool
    {
        return $user->role->leadsAllProjects() || $project->isOwner($user);
    }

    /** Only the owner renames the project or edits its description. */
    public function update(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    /** The owner, or any manager/supervisor, may delete the project. */
    public function delete(User $user, Project $project): bool
    {
        return $user->role->leadsAllProjects() || $project->isOwner($user);
    }
}
