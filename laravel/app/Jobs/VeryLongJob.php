<?php

namespace App\Jobs;

use App\Mail\ArticleCreated;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class VeryLongJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $articleId, public int $moderatorId)
    {
    }

    public function handle(): void
    {
        $article = Article::find($this->articleId);
        $moderator = User::whereRelation('role', 'slug', Role::MODERATOR)->find($this->moderatorId);

        // За время ожидания статью могли удалить, а модератора лишить роли.
        if (! $article || ! $moderator) {
            return;
        }

        $sent = Mail::to($moderator)->send(new ArticleCreated($article));
        if ($sent) {
            Log::info('Уведомление о статье отправлено', [
                'article_id' => $article->id,
                'message_id' => $sent->getMessageId(),
            ]);
        }
    }
}
