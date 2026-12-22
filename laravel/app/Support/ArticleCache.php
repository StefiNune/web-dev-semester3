<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Cache;

class ArticleCache
{
    public const PER_PAGE = 5;

    public static function pageKey(int $page): string
    {
        return "articles.page.{$page}";
    }

    public static function detailKey(int $id): string
    {
        return "articles.show.{$id}";
    }

    public static function forgetPages(): void
    {
        // После добавления статьи число страниц может увеличиться.
        $lastPage = max(1, (int) ceil(Article::count() / self::PER_PAGE));
        for ($page = 1; $page <= $lastPage; $page++) {
            Cache::forget(self::pageKey($page));
        }
    }

    public static function commentsChanged(int $articleId): void
    {
        Cache::forget(self::detailKey($articleId));
        self::forgetPages();
    }
}
