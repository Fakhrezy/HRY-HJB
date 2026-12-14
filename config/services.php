<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Pembayaran: Midtrans Snap. Sandbox selama MIDTRANS_IS_PRODUCTION=false.
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        // Untuk cek signature_key notifikasi. Kosong = pakai server_key (akun sebelum 28 Okt 2026).
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    // Ongkir: Komerce (RajaOngkir) Shipping Cost API. Kode penyedia hanya di App\Support\ShippingRates.
    'rajaongkir' => [
        'url' => env('RAJAONGKIR_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'key' => env('RAJAONGKIR_KEY'),
    ],

    // WhatsApp: Fonnte. Token kosong = pesan hanya ditulis ke log (lokal). Kode penyedia hanya di WhatsAppChannel.
    'whatsapp' => [
        'url' => env('WHATSAPP_URL', 'https://api.fonnte.com/send'),
        'token' => env('WHATSAPP_TOKEN'),
        'admin_phone' => env('WHATSAPP_ADMIN_PHONE'),
    ],

];
