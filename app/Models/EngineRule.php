<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EngineRule extends Model
{
    protected $guarded = [];
    protected $casts = ['enabled' => 'boolean'];

    /** ['family' => true, 'legume' => true, 'depth' => false] */
    public static function map(): array
    {
        return static::query()->pluck('enabled', 'slug')->map(fn ($v) => (bool) $v)->all();
    }
}
