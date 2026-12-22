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
        $comment = Comment::factory()->for($article)->create(['is_approved' => true]);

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
            ->assertSee('Управлять комментарием могут только автор и модератор.');
        $this->put(route('articles.comments.update', [$article, $comment]), [])->assertForbidden();
        $this->delete(route('articles.comments.destroy', [$article, $comment]))->assertForbidden();
        $this->assertModelExists($article);
        $this->assertModelExists($comment);
    }

    public function test_reader_can_manage_only_own_comments_even_when_names_match(): void
    {
        $reader = User::factory()->create(['name' => 'Анна']);
        $other = User::factory()->create(['name' => 'Анна']);
        $article = Article::factory()->create();
        $this->actingAs($reader, 'web');
        $this->post(route('articles.comments.store', $article), [
            'user_id' => $other->id,
            'author' => 'Подмена',
            'body' => 'Первый текст',
        ])->assertRedirect();

        $comment = $reader->comments()->sole();
        $this->assertTrue($comment->user->is($reader));
        $this->assertSame($reader->name, $comment->author);
        $comment->forceFill(['is_approved' => true])->save();
        $edit = route('articles.comments.edit', [$article, $comment]);
        $url = route('articles.comments.show', [$article, $comment]);
        $this->get($url)->assertSee($edit)->assertSee('Удалить');
        $this->get($edit)->assertOk()->assertDontSee('name="author"', false);
        $this->put($url, ['body' => 'Новый текст', 'user_id' => $other->id])->assertRedirect();
        $this->assertSame('Новый текст', $comment->refresh()->body);
        $this->assertNull($comment->is_approved);
        $this->get($url)->assertNotFound();
        $comment->forceFill(['is_approved' => true])->save();
        $this->assertTrue($comment->user->is($reader));

        // Sanctum хранит пользователя до конца запроса. Начинаем отдельную сессию.
        auth()->forgetGuards();
        $this->actingAs($other, 'web');
        $this->get($url)->assertOk()->assertDontSee($edit)->assertDontSee('Удалить');
        $this->get($edit)->assertForbidden();
        $this->put($url, ['body' => 'Подмена'])->assertForbidden();
        $this->delete($url)->assertForbidden();
        auth()->forgetGuards();
        $this->actingAs($reader, 'web')->delete($url)->assertRedirect();
        $this->assertModelMissing($comment);
    }

    public function test_unlinked_comment_remains_under_moderator_control(): void
    {
        $comment = Comment::factory()->create();
        $comment->user->delete();
        $this->assertNull($comment->refresh()->user_id);
        $reader = User::factory()->create(['name' => $comment->author]);
        $this->assertFalse($reader->can('update', $comment));
        $this->assertFalse($reader->can('delete', $comment));
        $this->assertTrue(User::factory()->moderator()->create()->can('update', $comment));
    }

    public function test_gate_before_grants_moderator_access(): void
    {
        $moderator = User::factory()->moderator()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->for($article)->create(['is_approved' => true]);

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
