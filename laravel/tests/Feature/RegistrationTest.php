<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_contains_the_form_and_csrf_field(): void
    {
        $this->get(route('signin'))
            ->assertOk()
            ->assertViewIs('auth.signin')
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee(route('signin.registration'));
    }

    public function test_registration_saves_hashed_password_and_redirects_to_login(): void
    {
        $this->post(route('signin.registration'), [
            'name' => 'Анна',
            'email' => 'Anna@example.com',
            'password' => 'ExamplePassword123',
        ])->assertRedirect(route('login'));

        $user = User::sole();
        $this->assertSame('anna@example.com', $user->email);
        $this->assertTrue(Hash::check('ExamplePassword123', $user->password));
        $this->assertNotSame('ExamplePassword123', $user->password);
        $this->assertGuest('web');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);

        $this->post(route('signin.registration'), [
            'name' => 'Анна',
            'email' => 'ANNA@example.com',
            'password' => 'ExamplePassword123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_form_redirects_with_errors(): void
    {
        $this->from(route('signin'))
            ->post(route('signin.registration'), [
                'name' => '',
                'email' => 'invalid',
                'password' => 'short',
            ])
            ->assertRedirect(route('signin'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_empty_json_request_returns_validation_errors(): void
    {
        $this->postJson(route('signin.registration'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_validation_rejects_non_string_fields(): void
    {
        $this->postJson(route('signin.registration'), [
            'name' => ['Анна'],
            'email' => ['anna@example.com'],
            'password' => ['ExamplePassword123'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_page_has_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('name="_token"', false);
    }

    public function test_successful_login_creates_token_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['password' => Hash::make('ExamplePassword123')]);
        $otherToken = $user->createToken('other-session')->accessToken;

        $this->withSession(['_token' => 'old-csrf-token'])
            ->post(route('login.authenticate'), [
                'email' => $user->email,
                'password' => 'ExamplePassword123',
            ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user, 'web');
        $tokenId = session('auth_token_id');
        $this->assertNotNull($tokenId);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenId,
            'tokenable_id' => $user->id,
            'name' => 'web-session',
        ]);
        $this->get(route('articles.create'))->assertForbidden();

        $csrfBeforeLogout = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionMissing('auth_token_id');

        $this->assertGuest('web');
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
        $this->assertModelExists($otherToken);
        $this->assertNotSame($csrfBeforeLogout, session()->token());
    }

    public function test_invalid_login_does_not_create_token(): void
    {
        $user = User::factory()->create(['password' => Hash::make('ExamplePassword123')]);

        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_can_read_but_cannot_manage_articles_or_comments(): void
    {
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create();

        $this->get(route('home'))->assertOk()->assertDontSee('+ Создать статью');
        $this->get(route('articles.show', $article))->assertOk();
        $this->get(route('articles.create'))->assertRedirect(route('login'));
        $this->post(route('articles.store'), [])->assertRedirect(route('login'));
        $this->get(route('articles.edit', $article))->assertRedirect(route('login'));
        $this->put(route('articles.update', $article), [])->assertRedirect(route('login'));
        $this->delete(route('articles.destroy', $article))->assertRedirect(route('login'));
        $this->get(route('articles.comments.create', $article))->assertRedirect(route('login'));
        $this->post(route('articles.comments.store', $article), [])->assertRedirect(route('login'));
        $this->get(route('articles.comments.edit', [$article, $comment]))->assertRedirect(route('login'));
        $this->put(route('articles.comments.update', [$article, $comment]), [])->assertRedirect(route('login'));
        $this->delete(route('articles.comments.destroy', [$article, $comment]))->assertRedirect(route('login'));
        $this->postJson(route('articles.store'), [])->assertUnauthorized();
        $this->assertModelExists($article);
        $this->assertModelExists($comment);
    }

    public function test_sanctum_token_authenticates_api_requests(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_authenticated_user_cannot_open_guest_forms(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->get(route('login'))->assertRedirect(route('home'));
        $this->get(route('signin'))->assertRedirect(route('home'));
    }
}
