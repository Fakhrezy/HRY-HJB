<?php

namespace App\Support;

/** Nomor HP Indonesia: validasi + simpan dalam format 62xxx agar 08xxx / +628xxx terdeteksi sama. */
class Phone
{
    public const RULE = 'regex:/^(\+?62|0)8\d{7,12}$/';

    /** Hapus spasi, titik, tanda hubung, dan kurung sebelum divalidasi. */
    public static function clean(?string $phone): string
    {
        return preg_replace('/[\s.\-()]/', '', (string) $phone);
    }

    public static function normalize(string $phone): string
    {
        return preg_replace('/^(\+?62|0)/', '62', self::clean($phone));
    }
}
