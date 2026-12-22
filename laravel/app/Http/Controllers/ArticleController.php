<?php

namespace App\Http\Controllers;

use App\Events\NewArticleEvent;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ArticlePublished;
use App\Support\ArticleCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Article::class);

        $page = Paginator::resolveCurrentPage();
        $key = ArticleCache::pageKey($page);
        $articles = Cache::remember($key, now()->addMinutes(10), fn () =>
            Article::query()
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

        return view('home', ['articles' => $articles]);
    }

    public function create(): View
    {
        $this->authorize('create', Article::class);

        return view('articles.create', [
            'article' => new Article(['date' => now()->toDateString()]),
            'images' => Article::IMAGE_PAIRS,
        ]);
    }

    public function store(Request $request): RedirectResponse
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

        return redirect()->route('articles.show', $article)->with('status', 'Статья создана.');
    }

    public function show(string $article): View
    {
        $id = filter_var($article, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        $article = Cache::rememberForever(ArticleCache::detailKey($id), fn () =>
            Article::with('approvedComments')->findOrFail($id)
        );
        $this->authorize('view', $article);

        return view('galery', compact('article'));
    }

    public function edit(Article $article): View
    {
        $this->authorize('update', $article);

        return view('articles.edit', [
            'article' => $article,
            'images' => Article::IMAGE_PAIRS,
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->authorize('update', $article);

        $article->update($this->validateArticle($request));
        Cache::flush();

        return redirect()->route('articles.show', $article)
            ->with('status', 'Изменения сохранены.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->authorize('delete', $article);

        DB::transaction(function () use ($article) {
            DatabaseNotification::where('type', ArticlePublished::class)
                ->where('data->article_id', $article->id)
                ->delete();
            $article->delete();
        });
        Cache::flush();

        return redirect()->route('home')
            ->with('status', 'Статья удалена.');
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
