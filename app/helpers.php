<?php

if (! function_exists('rupiah')) {
    /** Format angka rupiah seperti di prototipe: 389000 → "Rp 389.000". */
    function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format((float) round($amount), 0, ',', '.');
    }
}
