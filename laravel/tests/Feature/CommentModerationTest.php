<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_comment_waits_for_review_and_cannot_approve_itself(): void
    {
        $article = Article::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->post(route('articles.comments.store', $article), [
            'body' => 'На проверке',
            'is_approved' => true,
        ])->assertRedirect(route('articles.show', $article).'#comments');

        $comment = Comment::sole();
        $this->assertNull($comment->is_approved);
        $this->get(route('articles.show', $article))->assertOk()
            ->assertSee('Комментарий ожидает модерации.')->assertDontSee($comment->body);
        $this->get(route('home'))->assertSee('Комментарии: 0')->assertDontSee('Модерация');
        $this->get(route('articles.comments.index', $article))->assertDontSee($comment->body);
        $this->get(route('articles.comments.show', [$article, $comment]))->assertNotFound();
        $this->get(route('moderation.index'))->assertForbidden();
        $this->patch(route('moderation.approve', $comment))->assertForbidden();
        $this->patch(route('moderation.reject', $comment))->assertForbidden();
        $this->assertNull($comment->fresh()->is_approved);
    }

    public function test_guest_sees_only_approved_comments(): void
    {
        $article = Article::factory()->create();
        $published = Comment::factory()->for($article)->create(['is_approved' => true]);
        $pending = Comment::factory()->for($article)->create();
        $rejected = Comment::factory()->for($article)->create(['is_approved' => false]);

        $this->get(route('home'))->assertSee('Комментарии: 1')->assertDontSee('Модерация');
        foreach (['articles.show', 'galery', 'articles.comments.index'] as $route) {
            $this->get(route($route, $article))->assertOk()->assertSee($published->body)
                ->assertDontSee($pending->body)->assertDontSee($rejected->body);
        }
        $this->get(route('articles.comments.show', [$article, $rejected]))->assertNotFound();
        $this->get(route('moderation.index'))->assertRedirect(route('login'));
        $this->patchJson(route('moderation.approve', $pending))->assertUnauthorized();
        $this->patchJson(route('moderation.reject', $pending))->assertUnauthorized();
    }

    public function test_moderator_can_decide_once_and_queue_shows_only_pending_comments(): void
    {
        $this->actingAs(User::factory()->moderator()->create());
        $article = Article::factory()->create();
        $first = Comment::factory()->for($article)->create(['body' => 'Публикуемый отзыв']);
        $second = Comment::factory()->for($article)->create(['body' => 'Отклоняемый отзыв']);
        $queue = route('moderation.index');
        $this->get(route('home'))->assertSee($queue);
        $this->get($queue)->assertOk()->assertSee($first->body)->assertSee($second->body)
            ->assertSee('Принять')->assertSee('Отклонить')->assertSee('name="_token"', false);
        $this->patch(route('moderation.approve', $first))->assertRedirect($queue);
        $this->assertTrue($first->fresh()->is_approved);
        $this->get($queue)->assertDontSee($first->body)->assertSee($second->body);
        $this->patch(route('moderation.reject', $second))->assertRedirect($queue);
        $this->assertFalse($second->fresh()->is_approved);
        $this->get($queue)->assertSee('Нет комментариев, ожидающих проверки.')
            ->assertDontSee($first->body)->assertDontSee($second->body);
        $this->patch(route('moderation.reject', $first))->assertStatus(409);
        $this->patch(route('moderation.approve', $second))->assertStatus(409);
        $this->get(route('articles.show', $article))->assertSee($first->body)->assertDontSee($second->body);
    }
}
