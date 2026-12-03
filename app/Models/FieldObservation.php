<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $field_id
 * @property CarbonImmutable $observed_on
 * @property CarbonImmutable|null $observed_at
 * @property string|null $scene_id
 * @property string $source
 * @property string $b04_red
 * @property string $b08_nir
 * @property string $ndvi
 * @property string|null $cloud_cover_pct
 * @property CarbonImmutable $fetched_at
 * @property CarbonImmutable $created_at
 */
final class FieldObservation extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'observed_on' => 'immutable_date',
            'observed_at' => 'immutable_datetime',
            'b04_red' => 'decimal:6',
            'b08_nir' => 'decimal:6',
            'ndvi' => 'decimal:4',
            'cloud_cover_pct' => 'decimal:2',
            'fetched_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'stac_cog_sentinel2' => 'Sentinel-2 L2A (Otomatis)',
            'gee_sentinel2' => 'Sentinel-2 L2A (Google Earth Engine)',
            'cdse_sentinel2' => 'Sentinel-2 L2A (Copernicus Data Space)',
            'stac_manual_band' => 'Sentinel-2 L2A STAC (Input Manual)',
            default => 'Input Manual / Uji',
        };
    }
}
