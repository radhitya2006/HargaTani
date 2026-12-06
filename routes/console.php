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
        ->dailyAt('14:15')
        ->timezone('Asia/Makassar');

    // Recheck even complete observations: PIHPS can revise a previously published price.
    Schedule::call(fn (): bool => Artisan::call('pihps:sync', ['--daerah' => $region]) === 0)
        ->name('pihps:sync:susulan:'.$region)
        ->dailyAt('16:15')
        ->weekdays()
        ->timezone('Asia/Makassar');
}

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn (): bool => Artisan::call('news:sync') === 0)
    ->name('news:sync')->everyFiveMinutes()->withoutOverlapping(4);
