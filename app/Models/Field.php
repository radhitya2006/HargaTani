<?php

namespace App\Models;

use App\Support\FieldCrops;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $crop_type
 * @property CarbonImmutable $planted_on
 * @property string $district
 * @property string $bmkg_adm4
 * @property array{type: string, coordinates: list<list<list<float>>>} $polygon_geojson
 * @property string $centroid_lat
 * @property string $centroid_lng
 * @property string $area_hectares
 * @property string|null $notes
 * @property bool $recommendation_stale
 * @property string|null $recommendation_stale_reason
 */
#[Fillable(['name', 'crop_type', 'planted_on', 'district', 'bmkg_adm4', 'notes'])]
final class Field extends Model
{
    protected static function booted(): void
    {
        self::deleting(function (self $field): void {
            $field->journalEntries()->eachById(fn (FieldJournalEntry $entry) => $entry->delete());
        });
    }

    /** @return HasMany<FieldJournalEntry, $this> */
    public function journalEntries(): HasMany
    {
        return $this->hasMany(FieldJournalEntry::class);
    }

    /** @return HasMany<FieldTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(FieldTask::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'planted_on' => 'immutable_date',
            'polygon_geojson' => 'array',
            'centroid_lat' => 'decimal:7',
            'centroid_lng' => 'decimal:7',
            'area_hectares' => 'decimal:4',
            'recommendation_stale' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<FieldObservation, $this> */
    public function observations(): HasMany
    {
        return $this->hasMany(FieldObservation::class);
    }

    /** @return HasOne<FieldObservation, $this> */
    public function latestObservation(): HasOne
    {
        return $this->hasOne(FieldObservation::class)->latestOfMany('observed_on');
    }

    /** @return HasMany<FieldWeatherSnapshot, $this> */
    public function weatherSnapshots(): HasMany
    {
        return $this->hasMany(FieldWeatherSnapshot::class);
    }

    /** @return HasOne<FieldWeatherSnapshot, $this> */
    public function latestWeather(): HasOne
    {
        return $this->hasOne(FieldWeatherSnapshot::class)->latestOfMany('fetched_at');
    }

    /** @return HasMany<FieldRecommendation, $this> */
    public function recommendations(): HasMany
    {
        return $this->hasMany(FieldRecommendation::class);
    }

    /** @return HasOne<FieldRecommendation, $this> */
    public function latestRecommendation(): HasOne
    {
        return $this->hasOne(FieldRecommendation::class)->latestOfMany('generated_at');
    }

    public function cropLabel(): string
    {
        return FieldCrops::label($this->crop_type);
    }

    public function ageDays(?CarbonImmutable $asOf = null): int
    {
        $reference = $asOf ?? CarbonImmutable::today('Asia/Makassar');

        return max(0, (int) $this->planted_on->diffInDays($reference, false));
    }
}
