<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('home')
            ->assertSee('Добро пожаловать')
            ->assertSee('Акобян Нуне Акобовна')
            ->assertSee('251-321')
            ->assertViewHas('articles', fn ($articles) => count($articles) === 6);

        foreach ($response->viewData('articles') as $index => $article) {
            $response->assertSee($article['name'])
                ->assertSee($article['date'])
                ->assertSee(asset($article['preview_image']))
                ->assertSee(route('galery', ['article' => $index + 1]));
        }

        $response->assertSee('It is a long established fact');
    }

    public function test_gallery_displays_the_full_image_of_each_article(): void
    {
        $articles = json_decode(file_get_contents(public_path('articles.json')), true);

        foreach ($articles as $index => $article) {
            $this->get(route('galery', ['article' => $index + 1]))
                ->assertOk()
                ->assertViewIs('galery')
                ->assertViewHas('article', $article)
                ->assertSee(asset($article['full_image']))
                ->assertSee($article['name']);
        }
    }

    public function test_gallery_returns_404_for_missing_article(): void
    {
        $this->get('/galery/0')->assertNotFound();
        $this->get('/galery/999')->assertNotFound();
        $this->get('/galery/invalid')->assertNotFound();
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
