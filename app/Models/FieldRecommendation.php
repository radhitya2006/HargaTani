<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $field_id
 * @property int|null $field_observation_id
 * @property int|null $field_weather_snapshot_id
 * @property string $condition_level
 * @property string $summary
 * @property list<string> $possible_factors
 * @property list<string> $recommended_actions
 * @property string $confidence_level
 * @property string|null $confidence_note
 * @property bool $field_inspection_needed
 * @property string|null $inspection_reason
 * @property string $trigger_reason
 * @property array<string, mixed> $context_snapshot
 * @property bool $ai_generated
 * @property CarbonImmutable $generated_at
 */
final class FieldRecommendation extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'possible_factors' => 'array',
            'recommended_actions' => 'array',
            'field_inspection_needed' => 'boolean',
            'context_snapshot' => 'array',
            'ai_generated' => 'boolean',
            'generated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    public function conditionLabel(): string
    {
        return match ($this->condition_level) {
            'baik' => 'Baik / Sehat',
            'perlu_pantauan' => 'Perlu Pantauan',
            'waspada' => 'Waspada',
            default => ucfirst($this->condition_level),
        };
    }

    public function confidenceLabel(): string
    {
        return match ($this->confidence_level) {
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            default => 'Rendah',
        };
    }

    public function triggerLabel(): string
    {
        return match ($this->trigger_reason) {
            'new_observation' => 'Observasi satelit baru',
            'significant_ndvi_change' => 'Perubahan NDVI signifikan',
            'relevant_weather_change' => 'Perubahan cuaca relevan',
            default => 'Permintaan analisis manual',
        };
    }
}
