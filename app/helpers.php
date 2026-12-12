<?php

if (! function_exists('setting')) {
    /** Nilai pengaturan toko (tabel settings, di-cache); null/kosong → $default. */
    function setting(string $key, mixed $default = null): mixed
    {
        $value = App\Models\Setting::cached()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }
}

if (! function_exists('admin_notifiable')) {
    /** Penerima notifikasi admin: ADMIN_EMAIL + nomor WA dari Pengaturan (cadangan: WHATSAPP_ADMIN_PHONE). */
    function admin_notifiable(): Illuminate\Notifications\AnonymousNotifiable
    {
        return Illuminate\Support\Facades\Notification::route('mail', config('app.admin_email'))
            ->route('whatsapp', setting('admin_whatsapp', config('services.whatsapp.admin_phone')));
    }
}

if (! function_exists('rupiah')) {
    /** Format angka rupiah seperti di prototipe: 389000 → "Rp 389.000". */
    function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format((float) round($amount), 0, ',', '.');
    }
}
