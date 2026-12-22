<?php

namespace Tests\Feature;

use App\Events\NewArticleEvent;
use App\Jobs\VeryLongJob;
use App\Mail\ArticleCreated;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ArticleCrudTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->actingAs(User::factory()->moderator()->create(), 'web');
    }

    public function test_news_is_paginated(): void
    {
        $articles = Article::factory()->count(11)->create(['date' => '2025-01-01']);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('articles', fn ($list) => $list->count() === 5 && $list->total() === 11)
            ->assertSee($articles->last()->name)
            ->assertDontSee($articles->first()->name)
            ->assertSee('Вперёд');

        $this->get(route('home', ['page' => 3]))
            ->assertOk()
            ->assertViewHas('articles', fn ($list) => $list->count() === 1 && $list->currentPage() === 3)
            ->assertSee($articles->first()->name);
    }

    public function test_create_form_and_store_article(): void
    {
        $this->get(route('articles.create'))
            ->assertOk()
            ->assertSee('Создать статью')
            ->assertSee('name="_token"', false);

        $data = $this->articleData();
        $response = $this->post(route('articles.store'), $data + ['full_image' => 'unexpected.jpeg']);

        $article = Article::sole();
        $response->assertRedirect(route('articles.show', $article))
            ->assertSessionHas('status', 'Статья создана.');

        $this->assertSame($data['date'], $article->date->format('Y-m-d'));
        unset($data['date']);
        $this->assertDatabaseHas('articles', $data + ['full_image' => 'full.jpeg']);
        $this->get(route('articles.show', $article))
            ->assertOk()
            ->assertSee($data['name'])
            ->assertSee(asset('full.jpeg'));
    }

    public function test_only_new_articles_broadcast_a_public_link(): void
    {
        Event::fake([NewArticleEvent::class]);
        $this->post(route('articles.store'), [])->assertSessionHasErrors();
        Event::assertNotDispatched(NewArticleEvent::class);

        $this->post(route('articles.store'), $this->articleData())->assertRedirect();
        $article = Article::sole();
        Event::assertDispatched(NewArticleEvent::class, function (NewArticleEvent $event) use ($article) {
            $this->assertInstanceOf(ShouldBroadcast::class, $event);
            $this->assertSame(Channel::class, $event->broadcastOn()::class);
            $this->assertSame('articles', $event->broadcastOn()->name);
            $this->assertSame(['article' => ['id' => $article->id, 'name' => $article->name]], $event->broadcastWith());

            return $event->article->is($article);
        });

        $this->put(route('articles.update', $article), ['name' => 'Изменение'] + $this->articleData())
            ->assertRedirect();
        Event::assertDispatchedTimes(NewArticleEvent::class, 1);
    }

    public function test_database_worker_sends_notification_only_after_processing_job(): void
    {
        Event::fake([NewArticleEvent::class]);
        config(['queue.default' => 'database']);
        $moderator = auth()->user();
        User::factory()->create();

        $this->post(route('articles.store'), $this->articleData())->assertRedirect();
        $article = Article::sole();
        $this->assertDatabaseCount('jobs', 1);
        Mail::assertNothingSent();

        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        Mail::assertSent(ArticleCreated::class, fn ($mail) =>
            $mail->article->is($article) && $mail->hasTo($moderator));
    }

    public function test_job_skips_missing_article_or_revoked_moderator_role(): void
    {
        $article = Article::factory()->create();
        $moderator = User::factory()->moderator()->create();
        $job = new VeryLongJob($article->id, $moderator->id);
        $moderator->role()->dissociate()->save();
        $job->handle();

        $job = new VeryLongJob($article->id, auth()->id());
        $article->delete();
        $job->handle();
        Mail::assertNothingSent();
    }

    public function test_only_moderators_receive_individual_emails_after_creation(): void
    {
        $moderators = [auth()->user(), User::factory()->moderator()->create()];
        $reader = User::factory()->create();
        $this->post(route('articles.store'), $this->articleData())->assertRedirect();
        $article = Article::sole();

        Mail::assertSent(ArticleCreated::class, 2);
        foreach ($moderators as $moderator) {
            Mail::assertSent(ArticleCreated::class, fn (ArticleCreated $mail) =>
                $mail->article->is($article) && $mail->hasTo($moderator)
                && count($mail->to) === 1 && ! $mail->hasTo($reader));
        }

        $mail = new ArticleCreated($article);
        $mail->assertSeeInHtml($article->name);
        $mail->assertSeeInHtml($article->short_desc);
        $mail->assertSeeInHtml(route('articles.show', $article));
        $mail->assertHasSubject('Новая статья — '.$article->name);
    }

    public function test_edit_form_and_update_article(): void
    {
        $article = Article::factory()->create();

        $this->get(route('articles.edit', $article))
            ->assertOk()
            ->assertSee($article->name)
            ->assertSee('name="_method" value="PUT"', false);

        $data = $this->articleData();
        $data['preview_image'] = 'preview_2.jpg';
        $data['short_desc'] = null;

        $this->put(route('articles.update', $article), $data)
            ->assertRedirect(route('articles.show', $article))
            ->assertSessionHas('status', 'Изменения сохранены.');

        Mail::assertNothingSent();
        $this->assertSame($data['date'], $article->fresh()->date->format('Y-m-d'));
        unset($data['date']);
        $this->assertDatabaseHas('articles', $data + [
            'id' => $article->id,
            'full_image' => 'full_2.jpeg',
        ]);
    }

    public function test_delete_removes_article_and_old_urls_return_404(): void
    {
        $article = Article::factory()->create();
        $id = $article->id;

        $this->delete(route('articles.destroy', $article))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Статья удалена.');

        $this->assertDatabaseMissing('articles', ['id' => $id]);
        $this->get(route('articles.show', $id))->assertNotFound();
        $this->get(route('galery', $id))->assertNotFound();
        $this->get(route('articles.edit', $id))->assertNotFound();
    }

    public function test_invalid_creation_does_not_save_article(): void
    {
        $this->from(route('articles.create'))
            ->post(route('articles.store'), [
                'name' => '',
                'date' => '2025-02-31',
                'preview_image' => '../not-an-image.jpg',
                'short_desc' => str_repeat('x', 256),
                'description' => '',
            ])
            ->assertRedirect(route('articles.create'))
            ->assertSessionHasErrors(['name', 'date', 'preview_image', 'short_desc', 'description']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('articles', 0);
    }

    public function test_invalid_update_keeps_original_article(): void
    {
        $article = Article::factory()->create();

        $this->from(route('articles.edit', $article))
            ->put(route('articles.update', $article), [
                'name' => str_repeat('x', 256),
                'date' => 'not-a-date',
                'preview_image' => 'unknown.jpg',
                'description' => [],
            ])
            ->assertRedirect(route('articles.edit', $article))
            ->assertSessionHasErrors(['name', 'date', 'preview_image', 'description']);

        $this->assertSame($article->name, $article->fresh()->name);
        $this->assertDatabaseCount('articles', 1);
    }

    private function articleData(): array
    {
        return [
            'name' => 'Учебная статья',
            'date' => '2025-01-01',
            'preview_image' => 'preview.jpg',
            'short_desc' => 'Краткое описание',
            'description' => 'Полный текст учебной новости.',
        ];
    }
}
