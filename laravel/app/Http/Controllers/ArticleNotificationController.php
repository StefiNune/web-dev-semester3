<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Role;
use App\Notifications\ArticlePublished;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArticleNotificationController extends Controller
{
    public function open(Request $request, string $notification): RedirectResponse
    {
        $reader = $request->user();
        abort_unless($reader->hasRole(Role::READER), 403);

        $notice = $reader->notifications()
            ->where('type', ArticlePublished::class)
            ->findOrFail($notification);

        $article = Article::findOrFail($notice->data['article_id']);
        $this->authorize('view', $article);
        $notice->markAsRead();

        return redirect()->route('articles.show', $article);
    }
}
