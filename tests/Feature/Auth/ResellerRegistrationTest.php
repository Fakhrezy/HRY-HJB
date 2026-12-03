<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResellerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Siti Mitra',
            'email' => 'siti@example.com',
            'phone' => '+62 812 3456 7890',
            'address' => 'Jl. Melati 1, Rajeg, Tangerang 15540',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ];
    }

    public function test_form_renders(): void
    {
        $this->get('/daftar-reseller')->assertOk()->assertSee('Daftar sebagai Reseller')->assertSee('Syarat &amp; Ketentuan', false);
    }

    public function test_reseller_is_created_pending_and_not_logged_in(): void
    {
        $this->post('/daftar-reseller', $this->payload(['reseller_status' => 'approved', 'role' => 'admin']))
            ->assertRedirect('/daftar-reseller');

        $this->assertGuest();
        $user = User::sole();
        $this->assertSame(['reseller', 'pending', '6281234567890', 'Jl. Melati 1, Rajeg, Tangerang 15540'],
            [$user->role, $user->reseller_status, $user->phone, $user->address]);
        $this->assertNull($user->reseller_level_id);

        $this->get('/daftar-reseller')->assertSee('Pendaftaran diterima.')->assertDontSee('name="terms"', false);
    }

    public function test_prototype_validation_messages(): void
    {
        $this->post('/daftar-reseller', $this->payload(['address' => '', 'password' => 'pendek', 'password_confirmation' => 'beda', 'terms' => null]))
            ->assertSessionHasErrors([
                'address' => 'Alamat wajib diisi.',
                'password' => 'Kata sandi minimal 8 karakter.',
                'terms' => 'Anda harus menyetujui Syarat & Ketentuan.',
            ]);
        $this->assertDatabaseCount('users', 0);
    }
}
