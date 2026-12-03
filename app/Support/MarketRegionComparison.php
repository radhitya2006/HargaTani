<?php

namespace App\Support;

use App\Models\MarketPrice;
use App\Services\PihpsBaliPrices;
use Carbon\CarbonImmutable;

final class MarketRegionComparison
{
    /**
     * @param  list<int>  $periods
     * @return list<array{period: int|null, start: string, end: string, items: list<array{region_name: string, text: string, observed_on: string}>, missing: list<string>}>
     */
    public static function forCommodity(string $commodity, array $periods, ?string $date, bool $highest): array
    {
        $today = CarbonImmutable::today('Asia/Makassar');
        $regions = PihpsBaliPrices::DISTRICTS;
        $query = MarketPrice::query()->pihpsBali($commodity, array_keys($regions))
            ->where('price_per_kg', '>', 0)
            ->where('observed_on', '<=', $today->toDateString());

        if ($date !== null) {
            $query->where('observed_on', $date);
        } elseif ($periods === []) {
            // A single observation date keeps the district comparison like for like.
            $query->where('observed_on', (clone $query)->selectRaw('max(observed_on)'));
        } else {
            $query->where('observed_on', '>=', $today->subDays(max($periods) - 1)->toDateString());
        }
        $rows = $query->orderByDesc('observed_on')->orderBy('region')->get(['region', 'observed_on', 'price_per_kg']);
        $results = [];

        foreach ($date !== null || $periods === [] ? [null] : $periods as $days) {
            $end = $days !== null ? $today->toDateString() : ($date ?? $rows->first()?->observed_on->toDateString());
            if ($end === null) {
                return [];
            }
            $start = $days !== null ? $today->subDays($days - 1)->toDateString() : $end;
            $observations = $rows->filter(fn (MarketPrice $row): bool => $row->observed_on->toDateString() >= $start);
            $best = $highest ? $observations->max('price_per_kg') : $observations->min('price_per_kg');
            $items = [];
            foreach ($observations->filter(fn (MarketPrice $row): bool => $row->price_per_kg === $best)->unique('region') as $winner) {
                $items[] = [
                    'region_name' => $regions[$winner->region]['name'],
                    'text' => MarketTrend::rupiah($winner->price_per_kg).' per kg',
                    'observed_on' => $winner->observed_on->toDateString(),
                ];
            }
            $missing = array_diff_key($regions, $observations->keyBy('region')->all());
            $results[] = [
                'period' => $days, 'start' => $start, 'end' => $end,
                'items' => $items, 'missing' => array_column($missing, 'name'),
            ];
        }

        return $results;
    }
}
