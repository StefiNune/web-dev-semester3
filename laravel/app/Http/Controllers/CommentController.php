<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Article $article): View
    {
        $this->authorize('viewAny', Comment::class);

        return view('comments.index', ['article' => $article->load('comments')]);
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

        $article->comments()->create($this->validateComment($request));

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('status', 'Комментарий добавлен.');
    }

    public function show(Article $article, Comment $comment): View
    {
        $this->authorize('view', $comment);

        return view('comments.show', compact('article', 'comment'));
    }

    public function edit(Article $article, Comment $comment): View
    {
        $this->authorize('moderate');

        return view('comments.edit', compact('article', 'comment'));
    }

    public function update(Request $request, Article $article, Comment $comment): RedirectResponse
    {
        $this->authorize('update', $comment);

        $comment->update($this->validateComment($request));

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('status', 'Комментарий изменён.');
    }

    public function destroy(Article $article, Comment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return redirect()->to(route('articles.show', $article) . '#comments')
            ->with('status', 'Комментарий удалён.');
    }

    private function validateComment(Request $request): array
    {
        return $request->validate([
            'author' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'string' => 'Поле «:attribute» должно быть текстом.',
            'max' => 'Поле «:attribute» должно содержать не более :max символов.',
        ], [
            'author' => 'Имя автора',
            'body' => 'Комментарий',
        ]);
    }
}
