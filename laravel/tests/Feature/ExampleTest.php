<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_articles_from_the_database(): void
    {
        $older = Article::factory()->create([
            'name' => 'Первая новость',
            'date' => '2025-01-01',
        ]);
        $newer = Article::factory()->create([
            'name' => 'Вторая новость',
            'date' => '2025-02-01',
            'short_desc' => null,
            'description' => 'Полное описание новой статьи.',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('home')
            ->assertSee('Добро пожаловать')
            ->assertSee('Акобян Нуне Акобовна')
            ->assertSee('251-321')
            ->assertSeeInOrder([$newer->name, $older->name])
            ->assertSee('Полное описание новой статьи.');

        foreach ([$older, $newer] as $article) {
            $response->assertSee($article->date->format('d.m.Y'))
                ->assertSee(asset($article->preview_image))
                ->assertSee(route('galery', ['article' => $article]));
        }
    }

    public function test_empty_database_shows_a_friendly_message(): void
    {
        $this->get('/')->assertOk()->assertSee('Пока нет опубликованных статей.');
    }

    public function test_gallery_displays_the_full_image_of_each_article(): void
    {
        $articles = Article::factory()->count(3)->create();

        foreach ($articles as $article) {
            $this->get(route('galery', ['article' => $article]))
                ->assertOk()
                ->assertViewIs('galery')
                ->assertViewHas('article', fn ($model) => $model->is($article))
                ->assertSee(asset($article->full_image))
                ->assertSee($article->name)
                ->assertSee($article->description);
        }
    }

    public function test_gallery_returns_404_for_missing_article(): void
    {
        $this->get('/galery/0')->assertNotFound();
        $this->get('/galery/999')->assertNotFound();
        $this->get('/galery/invalid')->assertNotFound();
    }

    public function test_database_seeder_creates_articles_with_existing_images(): void
    {
        $this->seed();
        $this->assertDatabaseCount('articles', 10);

        foreach (Article::all() as $article) {
            $this->assertNotEmpty($article->name);
            $this->assertNotEmpty($article->description);
            $this->assertFileExists(public_path($article->preview_image));
            $this->assertFileExists(public_path($article->full_image));
        }

        $this->seed();
        $this->assertDatabaseCount('articles', 10);
    }

    public function test_about_page_uses_the_shared_layout(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertViewIs('about')
            ->assertSee('О нас')
            ->assertSee(route('contacts'))
            ->assertSee('Группа 251-321');
    }

    public function test_contacts_are_passed_to_the_view(): void
    {
        $response = $this->get(route('contacts'));

        $response->assertOk()
            ->assertViewIs('contacts')
            ->assertViewHas('contacts', fn ($contacts) => count($contacts) === 3);

        foreach ($response->viewData('contacts') as $contact) {
            $response->assertSee($contact['label'])->assertSee($contact['value']);
        }
    }
}
