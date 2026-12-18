<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ModeratorSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_roles_and_a_moderator_without_duplicates(): void
    {
        $existing = User::factory()->create(['role_id' => null]);
        config([
            'auth.moderator.email' => 'moderator-test@example.com',
            'auth.moderator.password' => 'ModeratorTest123!',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(ModeratorSeeder::class);

        $this->assertDatabaseCount('roles', 2);
        $this->assertSame(Role::READER, $existing->fresh()->role->slug);
        $moderator = User::where('email', 'moderator-test@example.com')->sole();
        $this->assertTrue($moderator->hasRole(Role::MODERATOR));
        $this->assertTrue(Hash::check('ModeratorTest123!', $moderator->password));
        $this->assertTrue($moderator->role->users()->whereKey($moderator->id)->exists());

        $this->seed(RoleSeeder::class);
        $this->seed(ModeratorSeeder::class);
        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_registration_always_assigns_reader_role(): void
    {
        $this->seed(RoleSeeder::class);
        $moderatorRole = Role::where('slug', Role::MODERATOR)->sole();

        $this->post(route('signin.registration'), [
            'name' => 'Читатель',
            'email' => 'reader@example.com',
            'password' => 'ReaderPassword123',
            'role_id' => $moderatorRole->id,
        ])->assertRedirect(route('login'));

        $this->assertTrue(User::where('email', 'reader@example.com')->sole()->hasRole(Role::READER));
    }

    public function test_reader_can_read_and_create_comments_but_cannot_manage_content(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create();

        $this->get(route('home'))->assertOk()
            ->assertDontSee('Создать новость')->assertDontSee('Создать статью');
        $this->get(route('articles.show', $article))->assertOk()
            ->assertSee('Добавить комментарий')->assertDontSee('Редактировать');
        $this->get(route('articles.comments.create', $article))->assertOk();
        $this->post(route('articles.comments.store', $article), [
            'author' => 'Читатель',
            'body' => 'Комментарий читателя.',
        ])->assertRedirect(route('articles.show', $article) . '#comments');
        $this->assertDatabaseHas('comments', ['article_id' => $article->id, 'body' => 'Комментарий читателя.']);

        $this->get(route('articles.create'))->assertForbidden()
            ->assertSee('Создание новостей доступно только модератору.');
        $this->postJson(route('articles.store'), [])->assertForbidden()
            ->assertJsonPath('message', 'Создание новостей доступно только модератору.');
        $this->get(route('articles.edit', $article))->assertForbidden();
        $this->put(route('articles.update', $article), [])->assertForbidden();
        $this->delete(route('articles.destroy', $article))->assertForbidden();
        $this->get(route('articles.comments.edit', [$article, $comment]))->assertForbidden()
            ->assertSee('У вас нет прав модератора.');
        $this->put(route('articles.comments.update', [$article, $comment]), [])->assertForbidden();
        $this->delete(route('articles.comments.destroy', [$article, $comment]))->assertForbidden();
        $this->assertModelExists($article);
        $this->assertModelExists($comment);
    }

    public function test_gate_before_grants_moderator_access(): void
    {
        $moderator = User::factory()->moderator()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create();

        $this->assertTrue(Gate::forUser($moderator)->allows('moderate'));
        $this->assertTrue(Gate::forUser($moderator)->allows('create', Article::class));
        $this->assertTrue(Gate::forUser($moderator)->allows('update', $article));
        $this->assertTrue(Gate::forUser($moderator)->allows('delete', $comment));

        $this->actingAs($moderator, 'web');
        $this->get(route('home'))->assertOk()->assertSee('Создать новость');
        $this->get(route('articles.create'))->assertOk();
        $this->get(route('articles.edit', $article))->assertOk();
        $this->get(route('articles.comments.edit', [$article, $comment]))->assertOk();
    }
}
