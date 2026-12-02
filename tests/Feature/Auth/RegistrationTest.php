<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Nomor WhatsApp');
    }

    public function test_new_customers_can_register(): void
    {
        $response = $this->post('/daftar', [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
            'phone' => '0812-3456-7890',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin', // harus diabaikan
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $user = User::sole();
        $this->assertSame(['test@example.com', '6281234567890', 'customer'], [$user->email, $user->phone, $user->fresh()->role]);
    }

    public function test_registration_errors_are_in_indonesian(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post('/daftar', ['email' => 'ada@example.com', 'phone' => '123', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors([
                'name' => 'Nama lengkap wajib diisi.',
                'email' => 'Email sudah terdaftar.',
                'phone' => 'Nomor telepon tidak valid. Contoh: 081234567890.',
            ]);
        $this->assertGuest();
    }
}
