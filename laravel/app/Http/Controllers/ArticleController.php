<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return view('home', ['articles' => $articles]);
    }

    public function galery(Article $article): View
    {
        return view('galery', ['article' => $article]);
    }
}
