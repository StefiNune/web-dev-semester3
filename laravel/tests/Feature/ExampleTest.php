<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Добро пожаловать')
            ->assertSee('Акобян Нуне Акобовна')
            ->assertSee('251-321');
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
