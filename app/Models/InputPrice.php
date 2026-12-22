<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InputPrice extends Model
{
    protected $guarded = [];

    protected $casts = ['price_per_kg' => 'float', 'effective_on' => 'date'];

    /** ['n' => 45.0|null, 'p' => ..., 'k' => ...] in ₱ per kg of nutrient. */
    public static function priceMap(): array
    {
        return static::query()->pluck('price_per_kg', 'key')
            ->map(fn ($v) => $v === null ? null : (float) $v)->all();
    }
}
