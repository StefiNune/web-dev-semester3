<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ArticlePolicy
{
    public function viewAny(?User $user): Response
    {
        return Response::allow();
    }

    public function view(?User $user, Article $article): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return Response::deny('Создание новостей доступно только модератору.');
    }

    public function update(User $user, Article $article): Response
    {
        return Response::deny('Редактирование новостей доступно только модератору.');
    }

    public function delete(User $user, Article $article): Response
    {
        return Response::deny('Удаление новостей доступно только модератору.');
    }
}
