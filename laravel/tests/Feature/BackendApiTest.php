<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BackendApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_errors_are_json_even_without_accept_header(): void
    {
        $this->get('/api/user')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->post('/api/signin')->assertUnprocessable()->assertJsonValidationErrors(['email', 'name', 'password']);
        $this->get('/api/articles/999')->assertNotFound()->assertExactJson(['message' => 'Ресурс не найден.']);
    }

    public function test_reader_can_sign_in_but_not_publish_and_logout_revokes_only_current_token(): void
    {
        $data = ['email' => 'reader@example.test', 'password' => 'LocalExample123'];
        $this->postJson('/api/signin', $data + ['name' => 'Читатель'])
            ->assertCreated()->assertJsonMissingPath('user.password');
        $other = User::sole()->createToken('second');
        $token = $this->postJson('/api/login', $data)->assertOk()->json('token');
        // Новый запрос должен аутентифицироваться по токену, без состояния предыдущего входа.
        auth()->forgetGuards();
        $this->withToken($token)->postJson('/api/articles', [])->assertForbidden();
        $this->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertModelExists($other->accessToken);
        auth()->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_public_api_returns_only_approved_comments_and_correct_pagination_links(): void
    {
        $article = Article::factory()->create();
        Comment::factory()->for($article)->create(['body' => 'Ожидает проверки']);
        Comment::factory()->for($article)->create(['body' => 'Одобрено', 'is_approved' => true]);
        $this->get('/')->assertOk();
        $this->get('/api/articles')->assertOk()->assertJsonPath('path', url('/api/articles'))
            ->assertJsonPath('data.0.comments_count', 1);
        $this->get('/api/articles/'.$article->id)->assertOk()
            ->assertJsonCount(1, 'article.approved_comments')
            ->assertJsonPath('article.approved_comments.0.body', 'Одобрено');
    }

    public function test_moderator_can_publish_patch_and_delete(): void
    {
        Mail::fake();
        $token = User::factory()->moderator()->create()->createToken('test')->plainTextToken;
        $data = ['name' => 'Тест API', 'date' => '2026-01-15', 'preview_image' => 'preview.jpg', 'description' => 'Новость'];
        $response = $this->withToken($token)->postJson('/api/articles', $data)->assertCreated();
        $url = '/api/articles/'.$response->json('article.id');
        $response->assertHeader('Location', url($url));
        $this->patchJson($url, ['name' => 'Новый заголовок'])->assertOk()
            ->assertJsonPath('article.date', $data['date'])->assertJsonPath('article.name', 'Новый заголовок');
        $this->deleteJson($url)->assertOk();
        $this->getJson($url)->assertNotFound();
    }
}
