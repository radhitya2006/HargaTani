<?php

namespace App\Models;

use App\Support\HarvestCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $field_id
 * @property CarbonImmutable $occurred_on
 * @property string $category
 * @property string $notes
 * @property int $cost_rupiah
 * @property string|null $photo_path
 */
final class FieldJournalEntry extends Model
{
    public const CATEGORIES = ['pengamatan' => 'Pengamatan tanaman', ...HarvestCalculator::COST_ITEMS];

    protected static function booted(): void
    {
        self::deleted(function (self $entry): void {
            if ($entry->photo_path) {
                Storage::disk('local')->delete($entry->photo_path);
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_on' => 'immutable_date', 'cost_rupiah' => 'integer'];
    }

    /** @return BelongsTo<Field, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }
}
