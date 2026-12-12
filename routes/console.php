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
