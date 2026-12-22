<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentCrudTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->moderator()->create(), 'web');
    }

    public function test_factory_creates_comment_with_article_relationship(): void
    {
        $comment = Comment::factory()->create();

        $this->assertInstanceOf(Article::class, $comment->article);
        $this->assertTrue($comment->article->comments()->whereKey($comment->id)->exists());
        $this->assertNotEmpty($comment->author);
        $this->assertNotEmpty($comment->body);
    }

    public function test_comments_are_displayed_for_their_article_only(): void
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create(['is_approved' => true, 'body' => 'Комментарий к этой статье']);
        Comment::factory()->create(['body' => 'Комментарий к другой статье']);

        $this->get(route('articles.show', $article))
            ->assertOk()
            ->assertSee($comment->body)
            ->assertDontSee('Комментарий к другой статье');

        $this->get(route('articles.comments.index', $article))
            ->assertOk()
            ->assertViewIs('comments.index')
            ->assertSee($comment->body);

        $this->get(route('articles.comments.show', [$article, $comment]))
            ->assertOk()
            ->assertViewIs('comments.show')
            ->assertSee($comment->author)
            ->assertSee($comment->body);
    }

    public function test_create_and_store_comment(): void
    {
        $article = Article::factory()->create();
        $other = Article::factory()->create();

        $this->get(route('articles.comments.create', $article))
            ->assertOk()
            ->assertSee('Добавить комментарий')
            ->assertSee('name="_token"', false);

        $this->post(route('articles.comments.store', $article), [
            'author' => 'Анна',
            'body' => 'Интересная статья!',
            'article_id' => $other->id,
        ])->assertRedirect(route('articles.show', $article) . '#comments')
            ->assertSessionHas('status', 'Комментарий ожидает модерации.');

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'author' => auth()->user()->name,
            'user_id' => auth()->id(),
            'body' => 'Интересная статья!',
        ]);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_edit_update_and_delete_comment(): void
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create(['is_approved' => true]);

        $this->get(route('articles.comments.edit', [$article, $comment]))
            ->assertOk()
            ->assertSee($comment->author)
            ->assertSee('name="_method" value="PUT"', false);

        $this->put(route('articles.comments.update', [$article, $comment]), [
            'author' => 'Мария',
            'body' => 'Обновлённый комментарий.',
        ])->assertRedirect(route('articles.show', $article) . '#comments');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'author' => $comment->author,
            'user_id' => $comment->user_id,
            'body' => 'Обновлённый комментарий.',
            'article_id' => $article->id,
        ]);

        $this->delete(route('articles.comments.destroy', [$article, $comment]))
            ->assertRedirect(route('articles.show', $article) . '#comments');

        $this->assertModelMissing($comment);
        $this->assertModelExists($article);
    }

    public function test_invalid_comment_is_rejected_on_creation_and_update(): void
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create(['is_approved' => true]);
        $invalid = ['author' => '', 'body' => str_repeat('x', 2001)];

        $this->from(route('articles.comments.create', $article))
            ->post(route('articles.comments.store', $article), $invalid)
            ->assertRedirect(route('articles.comments.create', $article))
            ->assertSessionHasErrors(['body']);

        $this->from(route('articles.comments.edit', [$article, $comment]))
            ->put(route('articles.comments.update', [$article, $comment]), $invalid)
            ->assertRedirect(route('articles.comments.edit', [$article, $comment]))
            ->assertSessionHasErrors(['body']);

        $this->assertSame($comment->body, $comment->fresh()->body);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_comment_cannot_be_accessed_through_another_article(): void
    {
        $article = Article::factory()->create();
        $otherComment = Comment::factory()->create();

        $this->get(route('articles.comments.show', [$article, $otherComment]))->assertNotFound();
        $this->get(route('articles.comments.edit', [$article, $otherComment]))->assertNotFound();
        $this->put(route('articles.comments.update', [$article, $otherComment]), [
            'author' => 'Другой автор',
            'body' => 'Изменение',
        ])->assertNotFound();
        $this->delete(route('articles.comments.destroy', [$article, $otherComment]))->assertNotFound();

        $this->assertModelExists($otherComment);
    }

    public function test_deleting_article_cascades_to_its_comments(): void
    {
        $article = Article::factory()->create();
        $comments = Comment::factory()->for($article)->count(3)->create();
        $otherComment = Comment::factory()->create();

        $this->delete(route('articles.destroy', $article))->assertRedirect(route('home'));

        $this->assertModelMissing($article);
        foreach ($comments as $comment) {
            $this->assertModelMissing($comment);
        }

        $this->assertModelExists($otherComment);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_seeder_creates_comments_for_articles_without_duplicates_on_retry(): void
    {
        $this->seed();
        $this->assertDatabaseCount('articles', 10);
        $this->assertDatabaseCount('comments', 20);

        foreach (Article::all() as $article) {
            $this->assertSame(2, $article->comments()->count());
        }

        $this->seed();
        $this->assertDatabaseCount('comments', 20);
    }
}
