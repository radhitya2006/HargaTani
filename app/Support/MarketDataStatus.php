<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class MarketDataStatus
{
    /** @return array{code: string, label: string, expected: string} */
    public static function forDate(?string $date, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now('Asia/Makassar');
        $expected = $now->startOfDay();
        // PIHPS describes publication around 13:00 WIB / 14:00 WITA on weekdays.
        if ($now->isWeekday() && $now->hour < 14) {
            $expected = $expected->subDay();
        }
        while ($expected->isWeekend()) {
            $expected = $expected->subDay();
        }
        $code = match (true) {
            $date === null => 'missing',
            $date < $now->subDays(7)->toDateString() => 'stale',
            $date < $expected->toDateString() => 'pending',
            $now->isWeekday() && $now->hour < 14 && $date < $now->toDateString() => 'waiting',
            default => 'current',
        };

        return ['code' => $code, 'expected' => $expected->toDateString(), 'label' => match ($code) {
            'missing' => 'Belum tersedia', 'stale' => 'Data lebih dari 7 hari',
            'pending' => 'Pengamatan terbaru belum tersedia', 'waiting' => 'Menunggu rilis hari ini',
            default => 'Pengamatan terbaru',
        }];
    }
}
