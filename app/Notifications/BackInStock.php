<?php

namespace App\Notifications;

use App\Models\ProductVariant;
use App\Notifications\Channels\WhatsAppChannel;

/** WA saja ke peminat "Kabari saya" (design §3.10). */
class BackInStock extends ShopNotification
{
    public function __construct(public ProductVariant $variant)
    {
        parent::__construct();
    }

    public function via(object $notifiable): array
    {
        return [WhatsAppChannel::class];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $v = $this->variant;

        return "Kabar baik! {$v->product->name} {$v->color}/{$v->size} sudah tersedia lagi di Hureeya Hijab. ✨\n".route('product.show', $v->product);
    }
}
