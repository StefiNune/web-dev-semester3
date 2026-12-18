<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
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

    public function test_valid_data_returns_json_without_exposing_the_password(): void
    {
        $this->post(route('signin.registration'), [
            'name' => 'Анна',
            'email' => 'anna@example.com',
            'password' => 'ExamplePassword123',
            'unexpected' => 'ignore',
        ])->assertOk()
            ->assertExactJson([
                'name' => 'Анна',
                'email' => 'anna@example.com',
                'password' => '********',
            ])
            ->assertDontSee('ExamplePassword123');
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
}
