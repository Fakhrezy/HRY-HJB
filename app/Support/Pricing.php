<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;

/** Satu-satunya tempat menghitung harga satuan (design §3.1). Jangan menghitung harga di view. */
class Pricing
{
    public static function unitPrice(Product $product, ?User $user = null): int
    {
        $price = (int) $product->price;

        if ($user?->isApprovedReseller() && $level = $user->resellerLevel) {
            return (int) round($price * (1 - $level->discount_percent / 100));
        }

        return $price;
    }
}
