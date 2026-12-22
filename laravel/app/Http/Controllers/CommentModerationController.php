<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Support\ArticleCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommentModerationController extends Controller
{
    public function index(): View
    {
        $comments = Comment::whereNull('is_approved')
            ->with('article')
            ->oldest('updated_at')
            ->orderBy('id')
            ->paginate(10);

        return view('comments.moderation', compact('comments'));
    }

    public function approve(Comment $comment): RedirectResponse
    {
        return $this->decide($comment, true);
    }

    public function reject(Comment $comment): RedirectResponse
    {
        return $this->decide($comment, false);
    }

    private function decide(Comment $comment, bool $approved): RedirectResponse
    {
        $changed = Comment::whereKey($comment->id)
            ->whereNull('is_approved')
            ->update(['is_approved' => $approved]);

        abort_unless($changed, 409, 'Этот комментарий уже проверен.');

        if ($approved) {
            ArticleCache::commentsChanged($comment->article_id);
        }

        return redirect()->route('moderation.index')->with('status',
            $approved ? 'Комментарий опубликован.' : 'Комментарий отклонён.'
        );
    }
}
