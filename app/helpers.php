<?php

if (! function_exists('admin_notifiable')) {
    /** Penerima notifikasi admin: ADMIN_EMAIL + WHATSAPP_ADMIN_PHONE dari .env. */
    function admin_notifiable(): Illuminate\Notifications\AnonymousNotifiable
    {
        return Illuminate\Support\Facades\Notification::route('mail', config('app.admin_email'))
            ->route('whatsapp', config('services.whatsapp.admin_phone'));
    }
}

if (! function_exists('rupiah')) {
    /** Format angka rupiah seperti di prototipe: 389000 → "Rp 389.000". */
    function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format((float) round($amount), 0, ',', '.');
    }
}
