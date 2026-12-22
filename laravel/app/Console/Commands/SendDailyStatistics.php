<?php

namespace App\Console\Commands;

use App\Mail\DailyStatistics;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendDailyStatistics extends Command
{
    protected $signature = 'statistics:send';

    protected $description = 'Отправить модераторам статистику просмотров и комментариев за сегодня';

    public function handle(): int
    {
        $start = today();
        $end = $start->copy()->addDay();
        $date = $start->format('d.m.Y');
        $views = ArticleView::where('created_at', '>=', $start)->where('created_at', '<', $end)->count();
        $comments = Comment::where('created_at', '>=', $start)->where('created_at', '<', $end)->count();

        $moderators = User::whereRelation('role', 'slug', Role::MODERATOR)->get();
        if ($moderators->isEmpty()) {
            $this->warn('Нет модераторов для отправки отчёта.');

            return self::FAILURE;
        }

        $failed = false;
        foreach ($moderators as $moderator) {
            try {
                $sent = Mail::to($moderator)->send(new DailyStatistics($date, $views, $comments));
                if ($sent) {
                    Log::info('Отправлена статистика за день', [
                        'date' => $date,
                        'views' => $views,
                        'comments' => $comments,
                        'message_id' => $sent->getMessageId(),
                    ]);
                }
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                $this->error("Не удалось отправить отчёт модератору №{$moderator->id}.");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
