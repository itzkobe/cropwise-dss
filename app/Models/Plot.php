<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plot extends Model
{
    /** Fallback map centre (lat, lng) when a farmer has not pinned any plot yet. */
    public const DEFAULT_CENTER = [8.4542, 124.6319];

    protected $guarded = [];
    protected $casts = ['area' => 'float', 'latitude' => 'float', 'longitude' => 'float'];

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
