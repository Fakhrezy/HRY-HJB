<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

/** Voucher contoh dari prototipe: HUREEYA10 = diskon 10% dari subtotal. */
class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        Voucher::updateOrCreate(['code' => 'HUREEYA10'], ['type' => 'percent', 'value' => 10, 'audience' => 'all', 'is_active' => true]);
    }
}
