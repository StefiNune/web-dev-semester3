<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MainController extends Controller
{
    private function articles(): array
    {
        return json_decode(
            file_get_contents(public_path('articles.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function index(): View
    {
        return view('home', ['articles' => $this->articles()]);
    }

    public function galery(int $article): View
    {
        $articles = $this->articles();
        abort_unless(isset($articles[$article - 1]), 404);

        return view('galery', ['article' => $articles[$article - 1]]);
    }
}
