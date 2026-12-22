<?php

namespace App\Http\Controllers;

use App\Events\NewArticleEvent;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ArticlePublished;
use App\Support\ArticleCache;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

abstract class ArticleBaseController extends Controller
{
    protected function listArticles(): LengthAwarePaginator
    {
        $this->authorize('viewAny', Article::class);

        $page = Paginator::resolveCurrentPage();
        $key = ArticleCache::pageKey($page);
        $articles = Cache::remember($key, now()->addMinutes(10), fn () => Article::query()
            ->withCount('approvedComments as comments_count')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(ArticleCache::PER_PAGE, ['*'], 'page', $page)
        );

        if ($page > $articles->lastPage()) {
            Cache::forget($key);
        }
        // Главная и /articles используют одни данные, но разные ссылки.
        $articles->withPath(request()->url());

        return $articles;
    }

    protected function newArticleData(): array
    {
        $this->authorize('create', Article::class);

        return [
            'article' => new Article(['date' => now()->toDateString()]),
            'images' => Article::IMAGE_PAIRS,
        ];
    }

    protected function publishArticle(Request $request): Article
    {
        $this->authorize('create', Article::class);

        $data = $this->validateArticle($request);
        $article = DB::transaction(function () use ($data, $request) {
            $article = Article::create($data);

            User::whereRelation('role', 'slug', Role::READER)
                ->whereKeyNot($request->user()->id)
                ->chunkById(100, function ($readers) use ($article) {
                    Notification::send($readers, new ArticlePublished($article));
                });

            return $article;
        });

        ArticleCache::forgetPages();
        NewArticleEvent::dispatch($article);

        $moderatorIds = User::whereRelation('role', 'slug', Role::MODERATOR)->pluck('id');
        foreach ($moderatorIds as $moderatorId) {
            VeryLongJob::dispatch($article->id, $moderatorId);
        }

        return $article;
    }

    protected function findArticle(string $article): Article
    {
        $id = filter_var($article, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $article = Cache::rememberForever(ArticleCache::detailKey($id), fn () => Article::with('approvedComments')->findOrFail($id)
        );
        $this->authorize('view', $article);

        return $article;
    }

    protected function editArticleData(Article $article): array
    {
        $this->authorize('update', $article);

        return [
            'article' => $article,
            'images' => Article::IMAGE_PAIRS,
        ];
    }

    protected function updateArticle(Request $request, Article $article): Article
    {
        $this->authorize('update', $article);

        if ($request->isMethod('patch')) {
            $request->mergeIfMissing($article->only(['name', 'preview_image', 'short_desc', 'description'])
                + ['date' => $article->date->toDateString()]);
        }

        $article->update($this->validateArticle($request));
        Cache::flush();

        return $article;
    }

    protected function deleteArticle(Article $article): void
    {
        $this->authorize('delete', $article);

        DB::transaction(function () use ($article) {
            DatabaseNotification::where('type', ArticlePublished::class)
                ->where('data->article_id', $article->id)
                ->delete();
            $article->delete();
        });
        Cache::flush();
    }

    private function validateArticle(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'preview_image' => ['required', 'string', Rule::in(array_keys(Article::IMAGE_PAIRS))],
            'short_desc' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'string' => 'Поле «:attribute» должно быть текстом.',
            'max' => 'Поле «:attribute» должно содержать не более :max символов.',
            'date_format' => 'Укажите дату в формате ГГГГ-ММ-ДД.',
            'in' => 'Выберите изображение из списка.',
        ], [
            'name' => 'Название',
            'date' => 'Дата',
            'preview_image' => 'Изображение',
            'short_desc' => 'Краткое описание',
            'description' => 'Текст статьи',
        ]);

        $data['short_desc'] = $data['short_desc'] ?? null;
        $data['full_image'] = Article::IMAGE_PAIRS[$data['preview_image']];

        return $data;
    }
}
