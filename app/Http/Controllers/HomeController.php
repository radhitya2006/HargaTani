<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\Product;
use App\Models\TeamMember;
use App\Services\AgricultureNews;
use App\Support\MarketPriceSeries;
use App\Support\PriceCommodities;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(AgricultureNews $news): View
    {
        $news->refreshIfDue();
        $marketCards = [];
        foreach (PriceCommodities::featured() as $slug => $item) {
            $marketCards[$slug] = $item + MarketPriceSeries::forCommodity($slug, PriceCommodities::PERIODS[0]);
        }

        return view('welcome', [
            'marketCards' => $marketCards,
            'teamMembers' => TeamMember::query()->orderBy('slot')->get()->keyBy('slot'),
            'latestNews' => NewsArticle::query()->activeSources()->where('published_at', '<=', now())->latest('published_at')->limit(9)->get(),
            'featuredProducts' => Product::query()->published()->with('farmer:id,name')->latest('id')->limit(3)->get(),
        ]);
    }
}
