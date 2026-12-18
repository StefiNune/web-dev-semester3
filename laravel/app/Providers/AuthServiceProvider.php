<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\CommentPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Article::class => ArticlePolicy::class,
        Comment::class => CommentPolicy::class,
    ];

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole(Role::MODERATOR) ? true : null;
        });

        Gate::define('moderate', function (User $user): Response {
            return Response::deny('У вас нет прав модератора.');
        });
    }
}
