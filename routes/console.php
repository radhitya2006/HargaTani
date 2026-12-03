<?php

use App\Services\PihpsBaliPrices;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Keep the sync in the scheduler process to avoid a Command Prompt flash on Windows.
foreach (array_keys(PihpsBaliPrices::REGIONS) as $region) {
    Schedule::call(fn (): bool => Artisan::call('pihps:sync', ['--daerah' => $region]) === 0)
        ->name('pihps:sync:'.$region)
        ->weekdays()
        ->dailyAt('12:00')
        ->timezone('Asia/Makassar');

    Schedule::call(fn (): bool => Artisan::call('pihps:sync', ['--daerah' => $region, '--if-missing-today' => true]) === 0)
        ->name('pihps:sync:susulan:'.$region)
        ->cron('0 14,16 * * *')
        ->weekdays()
        ->timezone('Asia/Makassar');
}

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
