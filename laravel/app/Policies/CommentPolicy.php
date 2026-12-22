<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function viewAny(?User $user): Response
    {
        return Response::allow();
    }

    public function view(?User $user, Comment $comment): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return $user->hasRole(Role::READER)
            ? Response::allow()
            : Response::deny('Добавлять комментарии могут читатели и модераторы.');
    }

    public function update(User $user, Comment $comment): Response
    {
        return $comment->user_id === $user->id
            ? Response::allow()
            : Response::deny('Управлять комментарием могут только автор и модератор.');
    }

    public function delete(User $user, Comment $comment): Response
    {
        return $this->update($user, $comment);
    }
}
