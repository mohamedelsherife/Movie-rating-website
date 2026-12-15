<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Comment;
use App\Models\User;

/**
 * Users can only change or remove their own comments.
 * Admins can remove any comment, but never change what a user wrote.
 */
class CommentPolicy
{
    public function update(User|Admin $user, Comment $comment): bool
    {
        return $this->isAuthor($user, $comment);
    }

    public function delete(User|Admin $user, Comment $comment): bool
    {
        return $user instanceof Admin || $this->isAuthor($user, $comment);
    }

    /** Admins and users have separate ids, so an admin is never the author. */
    private function isAuthor(User|Admin $user, Comment $comment): bool
    {
        return $user instanceof User && $comment->user_id === $user->id;
    }
}
