<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property array<string, mixed> $inputs
 * @property array<string, mixed> $result
 * @property array<string, mixed>|null $reference
 * @property Carbon $created_at
 */
#[Fillable(['title', 'inputs', 'result', 'reference'])]
final class SavedCalculation extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['inputs' => 'array', 'result' => 'array', 'reference' => 'array'];
    }
}
