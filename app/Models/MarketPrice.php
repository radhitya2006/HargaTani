<?php

namespace App\Models;

use App\Services\PihpsBaliPrices;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable $observed_on
 * @property int $price_per_kg
 * @property string $region
 * @property string $commodity
 * @property \DateTimeInterface $imported_at
 */
final class MarketPrice extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'observed_on' => 'immutable_date',
            'price_per_kg' => 'integer',
            'imported_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  $commodity
     * @param  string|list<string>  $region
     */
    #[Scope]
    protected function pihpsBali(Builder $query, string|array $commodity, string|array $region = 'bali'): void
    {
        $query->whereIn('commodity', (array) $commodity)
            ->whereIn('region', (array) $region)
            ->where('province', PihpsBaliPrices::PROVINCE)
            ->where('market_type', PihpsBaliPrices::MARKET_TYPE);
    }
}
