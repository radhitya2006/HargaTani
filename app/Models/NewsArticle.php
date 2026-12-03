<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable $published_at
 * @property CarbonImmutable $fetched_at
 * @property CarbonImmutable|null $analyzed_at
 * @property list<string> $commodities
 * @property array<string, mixed>|null $analysis
 */
final class NewsArticle extends Model
{
    protected $guarded = ['id'];

    /** @param Builder<self> $query */
    #[Scope]
    protected function activeSources(Builder $query): void
    {
        $query->whereIn('source', array_keys(config('news.sources')));
    }

    public function fallbackImage(): string
    {
        $file = match (true) {
            in_array('beras', $this->commodities, true) => 'rice.webp',
            in_array('bawang-merah', $this->commodities, true) => 'shallot.webp',
            in_array('bawang-putih', $this->commodities, true) => 'garlic.webp',
            in_array('cabai', $this->commodities, true) => 'garden.webp',
            default => 'auth.webp',
        };

        return asset('images/remake/'.$file);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['commodities' => 'array', 'analysis' => 'array', 'published_at' => 'immutable_datetime', 'fetched_at' => 'immutable_datetime', 'analyzed_at' => 'immutable_datetime'];
    }
}
