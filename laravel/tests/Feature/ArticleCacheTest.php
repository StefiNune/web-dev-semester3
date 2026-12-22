<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use App\Support\ArticleCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ArticleCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'database']);
        Mail::fake();
        $this->actingAs(User::factory()->moderator()->create());
    }

    private function data(): array
    {
        return [
            'name' => 'Новая публикация',
            'date' => '2026-12-01',
            'preview_image' => 'preview.jpg',
            'description' => 'Текст новости',
        ];
    }

    public function test_pages_are_cached_separately_and_publication_forgets_all_pages_only(): void
    {
        $articles = Article::factory()->count(11)->create(['date' => '2025-01-01']);
        $article = $articles->first();
        $this->get(route('articles.show', $article))->assertOk();

        foreach ([1, 2, 3] as $page) {
            $this->get(route('home', ['page' => $page]))->assertOk();
            $this->assertSame($page, Cache::get(ArticleCache::pageKey($page))->currentPage());
        }
        $this->get('/articles?page=2')->assertSee('/articles?page=3');
        $this->get('/?page=99')->assertOk();
        $this->assertFalse(Cache::has(ArticleCache::pageKey(99)));

        $this->post(route('articles.store'), $this->data())->assertRedirect();
        foreach ([1, 2, 3] as $page) {
            $this->assertFalse(Cache::has(ArticleCache::pageKey($page)));
        }
        $this->assertTrue(Cache::has(ArticleCache::detailKey($article->id)));
        $this->get('/')->assertSee('Новая публикация');
        $this->get('/?page=3')->assertViewHas('articles', fn ($list) => $list->count() === 2);
    }

    public function test_page_expires_but_detail_remains_until_update_or_deletion(): void
    {
        $article = Article::factory()->create();
        $url = route('articles.show', $article);
        $this->get('/')->assertOk();
        $this->get($url)->assertOk();
        $this->travel(11)->minutes();
        $this->assertFalse(Cache::has(ArticleCache::pageKey(1)));
        $this->assertTrue(Cache::has(ArticleCache::detailKey($article->id)));

        $this->get('/')->assertOk();
        $this->put($url, $this->data())->assertRedirect();
        $this->assertFalse(Cache::has(ArticleCache::pageKey(1)));
        $this->assertFalse(Cache::has(ArticleCache::detailKey($article->id)));
        $this->get(route('galery', $article))->assertSee('Новая публикация');
        $this->get('/')->assertSee('Новая публикация');
        $this->delete($url)->assertRedirect();
        $this->assertFalse(Cache::has(ArticleCache::pageKey(1)));
        $this->get($url)->assertNotFound();
    }

    public function test_public_comments_and_counts_follow_moderation_edits_and_deletion(): void
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create(['body' => 'Отзыв читателя']);
        $url = route('articles.show', $article);
        $approve = route('moderation.approve', $comment);
        $edit = route('articles.comments.update', [$article, $comment]);

        $this->get('/')->assertSee('Комментарии: 0');
        $this->get($url)->assertDontSee($comment->body);
        $this->patch($approve)->assertRedirect();
        $this->get($url)->assertSee($comment->body);
        $this->get('/')->assertSee('Комментарии: 1');
        $this->put($edit, ['body' => 'Исправленный отзыв'])->assertRedirect();
        $this->get($url)->assertDontSee($comment->body)->assertDontSee('Исправленный отзыв');
        $this->get('/')->assertSee('Комментарии: 0');
        $this->patch($approve)->assertRedirect();
        $this->get($url)->assertSee('Исправленный отзыв');
        $this->get('/')->assertSee('Комментарии: 1');
        $this->delete($edit)->assertRedirect();
        $this->get($url)->assertDontSee('Исправленный отзыв');
        $this->get('/')->assertSee('Комментарии: 0');
    }
}
