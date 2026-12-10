<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /** The author, the project owner, or a manager/supervisor may delete a comment. */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->getKey()
            || $user->role->leadsAllProjects()
            || $comment->task->project->isOwner($user);
    }
}
