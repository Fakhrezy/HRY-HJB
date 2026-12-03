<?php

namespace Tests\Unit;

use App\Models\Voucher;
use App\Support\CartTotals;
use Tests\TestCase;

class CartTotalsTest extends TestCase
{
    public function test_prototype_case(): void
    {
        // 389.000 + 3 × 129.000 = 776.000; HUREEYA10 = 77.600; ongkir 18.000 → 716.400
        $t = CartTotals::calculate(389000 + 3 * 129000, new Voucher(['type' => 'percent', 'value' => 10]), 18000);

        $this->assertSame([776000, 77600, 18000, 716400], [$t->subtotal, $t->discount, $t->shipping, $t->total]);
    }

    public function test_percent_is_floored_and_fixed_never_exceeds_subtotal(): void
    {
        $this->assertSame(33, CartTotals::calculate(333, new Voucher(['type' => 'percent', 'value' => 10]))->discount);
        $this->assertSame(50000, CartTotals::calculate(50000, new Voucher(['type' => 'fixed', 'value' => 75000]))->discount);
        $this->assertSame(0, CartTotals::calculate(50000, new Voucher(['type' => 'fixed', 'value' => 75000]))->total);
    }

    public function test_without_voucher(): void
    {
        $t = CartTotals::calculate(100000, null, 18000);

        $this->assertSame([0, 118000], [$t->discount, $t->total]);
    }
}
