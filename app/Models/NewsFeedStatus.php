<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class NewsFeedStatus extends Model
{
    protected $primaryKey = 'source';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_at' => 'immutable_datetime', 'succeeded_at' => 'immutable_datetime'];
    }
}
