<?php

namespace App\Support;

use App\Models\MarketPrice;
use App\Services\PihpsBaliPrices;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MarketMonitoring
{
    /** @return list<array<string, mixed>> */
    public static function rows(string $region, string $date): array
    {
        $ranked = MarketPrice::query()->pihpsBali(array_keys(PriceCommodities::ALL), $region)
            ->where('observed_on', '<=', $date)->where('price_per_kg', '>', 0)
            ->select(['commodity', 'observed_on', 'price_per_kg', 'imported_at'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY commodity ORDER BY observed_on DESC) AS observation_rank');
        $observations = DB::query()->fromSub($ranked, 'observations')->where('observation_rank', '<=', 2)
            ->orderBy('observation_rank')->get()->groupBy('commodity');
        $rows = [];
        $statusTime = $date < CarbonImmutable::today('Asia/Makassar')->toDateString()
            ? CarbonImmutable::parse($date.' 23:59:59', 'Asia/Makassar') : null;
        foreach (PriceCommodities::ALL as $slug => $item) {
            $latest = $observations->get($slug)?->get(0);
            $previous = $observations->get($slug)?->get(1);
            $price = $latest ? (int) $latest->price_per_kg : null;
            $change = $latest && $previous ? $price - (int) $previous->price_per_kg : null;
            $observed = $latest ? substr($latest->observed_on, 0, 10) : null;
            $rows[] = $item + [
                'commodity' => $slug, 'price' => $price, 'change' => $change,
                'percent' => $change !== null ? round($change * 100 / (int) $previous->price_per_kg, 2) : null,
                'observed_on' => $observed, 'previous_on' => $previous ? substr($previous->observed_on, 0, 10) : null,
                'status' => MarketDataStatus::forDate($observed, $statusTime),
            ];
        }

        return $rows;
    }

    public static function latestDate(): ?string
    {
        $date = MarketPrice::query()->pihpsBali(array_keys(PriceCommodities::ALL), array_keys(PihpsBaliPrices::DISTRICTS))
            ->where('observed_on', '<=', CarbonImmutable::today('Asia/Makassar')->toDateString())
            ->where('price_per_kg', '>', 0)->max('observed_on');

        return is_string($date) ? substr($date, 0, 10) : null;
    }

    /** @return list<array<string, mixed>> */
    public static function comparison(string $date): array
    {
        $observations = MarketPrice::query()->pihpsBali(array_keys(PriceCommodities::ALL), array_keys(PihpsBaliPrices::DISTRICTS))
            ->where('observed_on', $date)->where('price_per_kg', '>', 0)->get()->groupBy('commodity');
        $rows = [];
        foreach (PriceCommodities::ALL as $slug => $item) {
            $prices = $observations->get($slug)?->pluck('price_per_kg', 'region')->all() ?? [];
            $rows[] = $item + ['commodity' => $slug, 'prices' => $prices, 'minimum' => $prices ? min($prices) : null,
                'maximum' => $prices ? max($prices) : null, 'coverage' => count($prices)];
        }

        return $rows;
    }
}
