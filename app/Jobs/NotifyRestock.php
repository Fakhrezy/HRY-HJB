<?php

namespace App\Jobs;

use App\Models\ProductVariant;
use App\Models\RestockRequest;
use App\Notifications\BackInStock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/** Kabari peminat "Kabari saya" saat varian tersedia lagi; satu kali per permintaan (design §3.10). */
class NotifyRestock implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public ProductVariant $variant) {}

    public function handle(): void
    {
        $variant = $this->variant->fresh('product');
        // Stok sudah habis lagi sebelum job jalan: permintaan tetap aktif untuk restock berikutnya.
        if (! $variant || $variant->stock <= 0 || ! $variant->product->is_active) {
            return;
        }

        RestockRequest::where('product_variant_id', $variant->id)->whereNull('notified_at')->each(function (RestockRequest $req) use ($variant) {
            // Tandai dulu secara atomik agar job yang berjalan bersamaan tidak mengirim dua kali.
            if (RestockRequest::whereKey($req->id)->whereNull('notified_at')->update(['notified_at' => now()])) {
                Notification::route('whatsapp', $req->phone)->notify(new BackInStock($variant));
            }
        });
    }
}
