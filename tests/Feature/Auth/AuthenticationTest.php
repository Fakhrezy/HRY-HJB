<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/masuk');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_errors_are_in_indonesian(): void
    {
        $this->from('/masuk')->post('/masuk', ['email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Format email tidak valid.', 'password' => 'Kata sandi wajib diisi.']);

        $this->post('/masuk', [])->assertSessionHasErrors(['email' => 'Email wajib diisi.']);

        $user = User::factory()->create();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->followingRedirects()->from('/masuk')->post('/masuk', ['email' => 'bukan-email'])
            ->assertSee('Format email tidak valid.')->assertSee('aria-invalid="true"', false);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
