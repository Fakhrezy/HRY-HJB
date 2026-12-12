<?php

namespace Tests\Unit;

use App\Notifications\Channels\WhatsAppChannel;
use App\Support\Phone;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as Notify;
use RuntimeException;
use Tests\TestCase;

class WhatsAppChannelTest extends TestCase
{
    public function test_phone_is_normalized_to_62(): void
    {
        foreach (['081234567890', '+6281234567890', '6281234567890', '0812-3456-7890', '(0812) 3456.7890'] as $raw) {
            $this->assertSame('6281234567890', Phone::normalize($raw), $raw);
        }
    }

    private function notification(): Notification
    {
        return new class extends Notification
        {
            public function toWhatsApp($n): string
            {
                return 'Halo';
            }
        };
    }

    public function test_sends_normalized_target_with_token(): void
    {
        config(['services.whatsapp.token' => 'tok', 'services.whatsapp.url' => 'https://wa.test/send']);
        Http::fake(['wa.test/*' => Http::response(['status' => true])]);

        (new WhatsAppChannel)->send(Notify::route('whatsapp', '0812 3456 7890'), $this->notification());

        Http::assertSent(fn (Request $r) => $r->url() === 'https://wa.test/send' && $r->header('Authorization') === ['tok']
            && $r['target'] === '6281234567890' && $r['message'] === 'Halo');
    }

    public function test_provider_failure_throws_so_queue_retries(): void
    {
        config(['services.whatsapp.token' => 'tok']);
        Http::fake(['*' => Http::response(['status' => false, 'reason' => 'invalid token'])]);

        $this->expectException(RuntimeException::class);
        (new WhatsAppChannel)->send(Notify::route('whatsapp', '081234567890'), $this->notification());
    }

    public function test_without_token_or_phone_nothing_is_sent(): void
    {
        config(['services.whatsapp.token' => null]);
        Http::fake();

        (new WhatsAppChannel)->send(Notify::route('whatsapp', '081234567890'), $this->notification());
        config(['services.whatsapp.token' => 'tok']);
        (new WhatsAppChannel)->send(Notify::route('mail', 'a@b.c'), $this->notification());

        Http::assertNothingSent();
    }
}
