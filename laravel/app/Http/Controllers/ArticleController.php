<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends ArticleBaseController
{
    public function index(): View
    {
        $articles = $this->listArticles();

        return view('home', ['articles' => $articles]);
    }

    public function create(): View
    {
        return view('articles.create', $this->newArticleData());
    }

    public function store(Request $request): RedirectResponse
    {
        $article = $this->publishArticle($request);

        return redirect()->route('articles.show', $article)->with('status', 'Статья создана.');
    }

    public function show(string $article): View
    {
        $article = $this->findArticle($article);

        return view('galery', compact('article'));
    }

    public function edit(Article $article): View
    {
        return view('articles.edit', $this->editArticleData($article));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $article = $this->updateArticle($request, $article);

        return redirect()->route('articles.show', $article)
            ->with('status', 'Изменения сохранены.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->deleteArticle($article);

        return redirect()->route('home')
            ->with('status', 'Статья удалена.');
    }
}
