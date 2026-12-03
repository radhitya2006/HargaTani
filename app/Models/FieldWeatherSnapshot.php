<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $field_id
 * @property string $bmkg_adm4
 * @property string|null $location_label
 * @property string|null $temperature_c
 * @property int|null $humidity_pct
 * @property string|null $wind_speed_kmh
 * @property int|null $cloud_cover_pct
 * @property string|null $precipitation_mm
 * @property string|null $weather_desc
 * @property array<int, array<string, mixed>>|null $forecast_summary
 * @property CarbonImmutable|null $analysis_at
 * @property CarbonImmutable|null $forecast_for
 * @property CarbonImmutable $fetched_at
 * @property string $source_url
 */
final class FieldWeatherSnapshot extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'temperature_c' => 'decimal:2',
            'humidity_pct' => 'integer',
            'wind_speed_kmh' => 'decimal:2',
            'cloud_cover_pct' => 'integer',
            'precipitation_mm' => 'decimal:2',
            'forecast_summary' => 'array',
            'analysis_at' => 'immutable_datetime',
            'forecast_for' => 'immutable_datetime',
            'fetched_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
