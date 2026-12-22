<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends Model
{
    /** Fallback map centre (lat, lng) when a farmer has not pinned any plot yet. */
    public const DEFAULT_CENTER = [8.4542, 124.6319];

    protected $guarded = [];
    protected $casts = ['area' => 'float', 'latitude' => 'float', 'longitude' => 'float', 'boundary' => 'array'];

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Hectares inside the drawn outline, or null when the plot has no outline. */
    public function mappedArea(): ?float
    {
        $points = $this->boundary ?? [];
        if (count($points) < 3) {
            return null;
        }

        $sum = 0.0;
        foreach ($points as $i => [$lat, $lng]) {
            [$nextLat, $nextLng] = $points[($i + 1) % count($points)];
            $sum += deg2rad($nextLng - $lng) * (2 + sin(deg2rad($lat)) + sin(deg2rad($nextLat)));
        }

        return abs($sum * 6378137 ** 2 / 2) / 10000;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Newest test first. */
    public function soilTests(): HasMany
    {
        return $this->hasMany(SoilTest::class)->orderByDesc('tested_on')->orderByDesc('id');
    }

    /**
     * The soil condition used for planning. The newest soil test decides it when it has rated values.
     * Otherwise the manual estimate is used and flagged as an estimate.
     *
     * @return array{condition: string, source: string, ratings: ?array, test: ?SoilTest}
     */
    public function soilCondition(): array
    {
        $test = $this->relationLoaded('soilTests') ? $this->soilTests->first() : $this->soilTests()->first();
        $ratings = $test?->ratings();

        if (! $test || ! array_filter($ratings)) {
            return ['condition' => $this->soil ?: 'Moderate', 'source' => 'estimate', 'ratings' => null, 'test' => $test];
        }

        $low = collect($ratings)->filter(fn ($r) => $r === 'low')->count();

        return [
            'condition' => $low === 0 ? 'Good' : ($low === 1 ? 'Moderate' : 'Depleted'),
            'source' => 'test',
            'ratings' => $ratings,
            'test' => $test,
        ];
    }
}
