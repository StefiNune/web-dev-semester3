<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Notifications\ArticlePublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ArticleNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_readers_receive_a_database_notification_on_publication(): void
    {
        Mail::fake();
        $moderator = User::factory()->moderator()->create();
        User::factory()->moderator()->create();
        $readers = User::factory()->count(2)->create();
        $data = Article::factory()->make()->only(['name', 'preview_image', 'description']);
        $data['date'] = '2026-01-05';

        $this->actingAs($moderator)->post(route('articles.store'), $data)->assertRedirect();
        $article = Article::sole();
        $this->assertDatabaseCount('notifications', 2);
        foreach ($readers as $reader) {
            $notice = $reader->unreadNotifications()->sole();
            $this->assertSame(ArticlePublished::class, $notice->type);
            $this->assertSame(['article_id' => $article->id, 'name' => $article->name], $notice->data);
        }

        $this->get(route('home'))->assertOk()->assertDontSee('Уведомления');
        $this->put(route('articles.update', $article), $data)->assertRedirect();
        $this->assertDatabaseCount('notifications', 2);
        $this->delete(route('articles.destroy', $article))->assertRedirect();
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_opening_one_unread_item_preserves_the_other_and_opens_article(): void
    {
        $reader = User::factory()->create();
        $first = Article::factory()->create(['name' => 'Первая новость']);
        $second = Article::factory()->create(['name' => 'Вторая новость']);
        $reader->notify(new ArticlePublished($first));
        $notice = $reader->unreadNotifications()->sole();
        $reader->notify(new ArticlePublished($second));
        $url = route('notifications.open', $notice->id);

        $this->actingAs($reader)->get('/about')->assertOk()
            ->assertSee('class="notice-count">2</span>', false)
            ->assertSee($first->name)->assertSee($second->name)->assertSee($url);
        $this->post($url)->assertRedirect(route('articles.show', $first));
        $this->assertNotNull($notice->refresh()->read_at);
        $this->get(route('articles.show', $first))->assertOk()->assertSee($first->name)
            ->assertSee('class="notice-count">1</span>', false)->assertDontSee($url);
        $this->get('/about')->assertDontSee($first->name)->assertSee($second->name);
        $this->post(route('notifications.open', $reader->unreadNotifications()->sole()->id))->assertRedirect();
        $this->get('/about')->assertSee('Нет непрочитанных уведомлений');
    }

    public function test_guest_and_other_reader_cannot_open_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new ArticlePublished(Article::factory()->create()));
        $notice = $owner->unreadNotifications()->sole();
        $url = route('notifications.open', $notice->id);

        $this->get('/about')->assertDontSee('Уведомления');
        $this->post($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($url)->assertNotFound();
        $this->assertNull($notice->refresh()->read_at);
    }
}
