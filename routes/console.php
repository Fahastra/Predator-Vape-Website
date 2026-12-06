<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pemindaian kedaluwarsa otomatis setiap hari pukul 08:00 WIB (Horizon 6 Bulan / 180 Hari)
Schedule::command('inventory:check-expiring-batches')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
