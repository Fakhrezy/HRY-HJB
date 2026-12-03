<?php

namespace App\Support;

use App\Models\Voucher;

/** Rumus total (design §3.2, FR-22). Voucher yang masuk sini harus sudah lolos Voucher::problem(). */
final class CartTotals
{
    public readonly int $total;

    public function __construct(
        public readonly int $subtotal,
        public readonly int $discount = 0,
        public readonly int $shipping = 0,
    ) {
        $this->total = $subtotal - $discount + $shipping;
    }

    public static function calculate(int $subtotal, ?Voucher $voucher = null, int $shipping = 0): self
    {
        $discount = match ($voucher?->type) {
            'percent' => intdiv($subtotal * $voucher->value, 100),
            'fixed' => min($voucher->value, $subtotal),
            default => 0,
        };

        return new self($subtotal, $discount, $shipping);
    }
}
