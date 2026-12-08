<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /** Members can see the project and work on its tasks. */
    public function view(User $user, Project $project): bool
    {
        return $project->hasMember($user);
    }

    /** Only the owner can change settings, manage members or delete the project. */
    public function update(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function delete(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }
}
