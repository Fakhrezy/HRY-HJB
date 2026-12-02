<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/lupa-sandi');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-sandi', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_same_message_and_mail_is_indonesian(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $sent = 'Jika email terdaftar, tautan reset kata sandi sudah kami kirim. Periksa juga folder spam.';

        $this->post('/lupa-sandi', ['email' => 'tidak-ada@example.com'])->assertSessionHas('status', $sent)->assertSessionHasNoErrors();
        $this->post('/lupa-sandi', ['email' => $user->email])->assertSessionHas('status', $sent);
        // Permintaan kedua (throttled oleh broker) tetap pesan yang sama.
        $this->post('/lupa-sandi', ['email' => $user->email])->assertSessionHas('status', $sent)->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertSame('Reset Kata Sandi', $mail->subject);
            $this->assertStringContainsString('/reset-sandi/', $mail->actionUrl);

            return true;
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-sandi', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-sandi/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/lupa-sandi', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-sandi', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
