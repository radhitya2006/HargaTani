<?php

namespace App\Http\Controllers;

use App\Services\PihpsBaliPrices;
use App\Support\MarketDataStatus;
use App\Support\MarketPriceEstimate;
use App\Support\MarketPriceSeries;
use App\Support\MarketTrend;
use App\Support\PriceCommodities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MarketPriceController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $filters = $request->query();
        $commodity = $filters['komoditas'] ?? null;
        $region = $filters['daerah'] ?? 'bali';
        if (! is_string($region) || ! isset(PihpsBaliPrices::REGIONS[$region])) {
            $region = 'bali';
        }
        $period = $filters['periode'] ?? null;
        $days = in_array($period, array_map(strval(...), PriceCommodities::PERIODS), true)
            ? (int) $period : PriceCommodities::PERIODS[0];
        if ($commodity === 'cabai-merah') {
            return redirect()->route('prices.index', ['komoditas' => 'cabai-merah-besar', 'periode' => $days] + ($region === 'bali' ? [] : ['daerah' => $region]));
        }
        if (! is_string($commodity) || ! isset(PriceCommodities::ALL[$commodity])) {
            $commodity = PriceCommodities::DEFAULT;
        }

        $series = MarketPriceSeries::forCommodity($commodity, $days, $region);
        $prices = array_column($series['observations'], 'price');

        return view('prices.index', $series + [
            'region' => $region, 'regions' => PihpsBaliPrices::REGIONS,
            'dataStatus' => MarketDataStatus::forDate($series['latest'] ? $series['latest']['date']->toDateString() : null),
            'commodities' => PriceCommodities::ALL, 'commodity' => $commodity,
            'periods' => PriceCommodities::PERIODS, 'days' => $days,
            'minimum' => $prices ? min($prices) : null, 'maximum' => $prices ? max($prices) : null,
            'estimate' => MarketPriceEstimate::forCommodity($commodity, $region),
            'aiTrend' => $request->user() ? MarketTrend::forCommodity($commodity, $days, $region) : null,
            'sourceUrl' => PihpsBaliPrices::SOURCE_URL,
        ]);
    }
}
