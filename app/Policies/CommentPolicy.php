<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

/** Users can only change or remove their own comments. */
class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id;
    }
}
