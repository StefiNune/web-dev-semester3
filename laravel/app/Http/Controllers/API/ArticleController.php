<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\ArticleBaseController;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleController extends ArticleBaseController
{
    public function index(): JsonResponse
    {
        return response()->json($this->listArticles());
    }

    public function create(): JsonResponse
    {
        return response()->json($this->newArticleData());
    }

    public function store(Request $request): JsonResponse
    {
        $article = $this->publishArticle($request);

        return response()->json(['message' => 'Статья создана.', 'article' => $article], 201)
            ->header('Location', route('api.articles.show', $article));
    }

    public function show(string $article): JsonResponse
    {
        return response()->json(['article' => $this->findArticle($article)]);
    }

    public function edit(Article $article): JsonResponse
    {
        return response()->json($this->editArticleData($article));
    }

    public function update(Request $request, Article $article): JsonResponse
    {
        return response()->json([
            'message' => 'Изменения сохранены.',
            'article' => $this->updateArticle($request, $article),
        ]);
    }

    public function destroy(Article $article): JsonResponse
    {
        $this->deleteArticle($article);

        return response()->json(['message' => 'Статья удалена.']);
    }
}
