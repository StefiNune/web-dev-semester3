<?php

namespace Tests\Feature;

use App\Mail\DailyStatistics;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DailyStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_successful_article_gets_count_including_cached_and_gallery_views(): void
    {
        $article = Article::factory()->create();
        $url = route('articles.show', $article);
        $gallery = route('galery', $article);

        $this->get('/')->assertOk();
        $this->get('/articles')->assertOk();
        $this->get('/articles/99999')->assertNotFound();
        $this->head($url)->assertOk();
        $this->get($url.'?source=home')->assertOk();
        $this->get($url)->assertOk();
        $this->get($gallery)->assertOk();

        $this->assertSame([$url, $url, $gallery], ArticleView::orderBy('id')->pluck('url')->all());
    }

    public function test_report_counts_today_only_and_sends_separate_emails_to_moderators(): void
    {
        Mail::fake();
        $this->travelTo(now()->setTime(15, 0));
        $moderators = User::factory()->moderator()->count(2)->create();
        $reader = User::factory()->create();

        foreach ([today()->subSecond(), today(), now(), today()->addDay()] as $when) {
            $view = new ArticleView(['url' => url('/articles/1')]);
            $view->created_at = $when;
            $view->save();
            Comment::factory()->create(['created_at' => $when]);
        }
        Comment::factory()->create(['is_approved' => true]);

        $this->artisan('statistics:send')->assertSuccessful();
        Mail::assertSent(DailyStatistics::class, 2);
        foreach ($moderators as $user) {
            Mail::assertSent(DailyStatistics::class, function (DailyStatistics $mail) use ($user, $reader) {
                return $mail->hasTo($user) && count($mail->to) === 1 && ! $mail->hasTo($reader)
                    && $mail->articleViews === 2 && $mail->commentsCount === 3
                    && $mail->date === today()->format('d.m.Y');
            });
        }

        $mail = new DailyStatistics(today()->format('d.m.Y'), 42, 17);
        $mail->assertSeeInHtml('Просмотры новостей');
        $mail->assertSeeInHtml('Новые комментарии');
        $mail->assertSeeInHtml('>42</td>', false);
        $mail->assertSeeInHtml('>17</td>', false);
    }

    public function test_report_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, 'statistics:send'));

        $this->assertSame('* * * * *', $event->expression);
    }
}
