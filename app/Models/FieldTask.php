<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $field_id
 * @property int|null $field_recommendation_id
 * @property int|null $action_index
 * @property string $title
 * @property string|null $reason
 * @property CarbonImmutable|null $due_on
 * @property CarbonImmutable|null $completed_at
 */
final class FieldTask extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['due_on' => 'immutable_date', 'completed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    /** @return BelongsTo<FieldRecommendation, $this> */
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(FieldRecommendation::class, 'field_recommendation_id');
    }
}
