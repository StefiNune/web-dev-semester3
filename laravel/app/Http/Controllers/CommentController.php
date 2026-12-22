<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use App\Support\ArticleCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Article $article): View
    {
        $this->authorize('viewAny', Comment::class);

        return view('comments.index', ['article' => $article->load('approvedComments')]);
    }

    public function create(Article $article): View
    {
        $this->authorize('create', Comment::class);

        return view('comments.create', [
            'article' => $article,
            'comment' => new Comment(),
        ]);
    }

    public function store(Request $request, Article $article): RedirectResponse
    {
        $this->authorize('create', Comment::class);

        $comment = new Comment($this->validateComment($request));
        $comment->user()->associate($request->user());
        $comment->author = $request->user()->name;
        $article->comments()->save($comment);

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('comment_status', true)
            ->with('status', 'Комментарий ожидает модерации.');
    }

    public function show(Article $article, Comment $comment): View
    {
        abort_unless($comment->is_approved, 404);
        $this->authorize('view', $comment);

        return view('comments.show', compact('article', 'comment'));
    }

    public function edit(Article $article, Comment $comment): View
    {
        $this->authorize('update', $comment);
        abort_unless($comment->is_approved, 404);

        return view('comments.edit', compact('article', 'comment'));
    }

    public function update(Request $request, Article $article, Comment $comment): RedirectResponse
    {
        $this->authorize('update', $comment);
        abort_unless($comment->is_approved, 404);

        $comment->fill($this->validateComment($request));
        $comment->is_approved = null;
        $comment->save();
        ArticleCache::commentsChanged($article->id);

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('comment_status', true)
            ->with('status', 'Комментарий изменён и ожидает модерации.');
    }

    public function destroy(Article $article, Comment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();
        if ($comment->is_approved) {
            ArticleCache::commentsChanged($article->id);
        }

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('comment_status', true)
            ->with('status', 'Комментарий удалён.');
    }

    private function validateComment(Request $request): array
    {
        return $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'string' => 'Поле «:attribute» должно быть текстом.',
            'max' => 'Поле «:attribute» должно содержать не более :max символов.',
        ], [
            'body' => 'Комментарий',
        ]);
    }
}
