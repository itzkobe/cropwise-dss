<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoilTest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tested_on' => 'date',
        'ph' => 'float', 'organic_matter_pct' => 'float', 'total_nitrogen_pct' => 'float',
        'available_phosphorus_ppm' => 'float', 'exchangeable_potassium_cmol' => 'float',
        'calcium_cmol' => 'float', 'magnesium_cmol' => 'float', 'sulfur_ppm' => 'float',
        'zinc_ppm' => 'float', 'boron_ppm' => 'float',
    ];

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /** 'low', 'medium', 'high', or null when the value was not measured (or cannot be rated). */
    public function rating(string $key): ?string
    {
        $value = match ($key) {
            'n' => $this->total_nitrogen_pct,
            'p' => $this->phosphorus_method === 'bray1' ? $this->available_phosphorus_ppm : null,
            'k' => $this->exchangeable_potassium_cmol,
            'om' => $this->organic_matter_pct,
            default => null,
        };
        if ($value === null) {
            return null;
        }
        $cut = config("cropwise.soil_thresholds.$key");

        return $value < $cut['low'] ? 'low' : ($value < $cut['medium'] ? 'medium' : 'high');
    }

    /** Ratings for the three nutrients the planner uses. */
    public function ratings(): array
    {
        return ['n' => $this->rating('n'), 'p' => $this->rating('p'), 'k' => $this->rating('k')];
    }
}
