<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /** The author, or the project owner, may delete a comment. */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->getKey()
            || $comment->task->project->isOwner($user);
    }
}
