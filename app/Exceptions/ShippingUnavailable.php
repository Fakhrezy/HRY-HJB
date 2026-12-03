<?php

namespace App\Exceptions;

use RuntimeException;

/** API ongkir gagal/belum dikonfigurasi. Tidak ada tarif tebakan (design §3.9). */
class ShippingUnavailable extends RuntimeException
{
    public function __construct(string $reason = '')
    {
        parent::__construct('Ongkir sedang tidak bisa dihitung, coba lagi.'.($reason ? " ({$reason})" : ''));
    }
}
