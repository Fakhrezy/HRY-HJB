<?php

namespace Tests\Feature;

use App\Models\Voucher;
use Database\Seeders\VoucherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_hureeya10_once_and_codes_are_uppercased(): void
    {
        $this->seed(VoucherSeeder::class);
        $this->seed(VoucherSeeder::class);

        $v = Voucher::sole();
        $this->assertSame(['HUREEYA10', 'percent', 10, 'all'], [$v->code, $v->type, $v->value, $v->audience]);

        $this->assertSame('PROMO5', Voucher::create(['code' => ' promo5 ', 'type' => 'fixed', 'value' => 5000])->code);
    }
}
