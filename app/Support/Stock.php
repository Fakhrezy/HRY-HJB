<?php

namespace App\Support;

use App\Exceptions\InsufficientStock;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Satu-satunya jalan mengubah stok varian (design §3.7). */
class Stock
{
    public const REASONS = [
        'restock', 'return', 'sale_web', 'order_released', 'sale_whatsapp', 'sale_shopee',
        'sale_tiktok', 'sale_marketplace_other', 'sale_offline', 'damaged', 'opname',
    ];

    public static function move(
        ProductVariant $variant,
        int $qty,
        string $reason,
        ?int $orderId = null,
        ?string $note = null,
        ?User $user = null,
        ?string $batch = null,
    ): StockMovement {
        if (! in_array($reason, self::REASONS, true)) {
            throw new InvalidArgumentException("Alasan stok tidak dikenal: {$reason}");
        }

        return DB::transaction(function () use ($variant, $qty, $reason, $orderId, $note, $user, $batch) {
            $locked = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $new = $locked->stock + $qty;

            if ($new < 0) {
                throw new InsufficientStock($locked, $locked->stock);
            }

            $locked->forceFill(['stock' => $new])->save();
            $variant->setRawAttributes($locked->getAttributes(), true);

            // TODO Fase 5: dispatch NotifyRestock saat stok 0 → > 0 (afterCommit)
            return StockMovement::create([
                'product_variant_id' => $locked->id,
                'qty' => $qty,
                'stock_after' => $new,
                'reason' => $reason,
                'order_id' => $orderId,
                'note' => $note,
                'user_id' => $user?->id,
                'batch' => $batch,
            ]);
        });
    }

    public static function opname(ProductVariant $variant, int $physicalCount, ?string $note = null, ?User $user = null): StockMovement
    {
        return DB::transaction(function () use ($variant, $physicalCount, $note, $user) {
            $current = ProductVariant::whereKey($variant->id)->lockForUpdate()->value('stock');

            return self::move($variant, $physicalCount - $current, 'opname', note: $note, user: $user);
        });
    }
}
