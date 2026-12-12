<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan jika webhook Midtrans tidak datang (design §3.3). Butuh cron cPanel: * * * * * php artisan schedule:run
Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('orders:remind-payment')->everyFifteenMinutes()->withoutOverlapping();

// Shared hosting tanpa supervisor: proses antrean (notifikasi) tiap menit, berhenti saat kosong.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
