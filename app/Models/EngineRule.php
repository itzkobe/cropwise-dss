<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EngineRule extends Model
{
    /** The planner only reads these three rules. They can be switched off but not deleted or renamed. */
    public const BUILT_IN = ['family', 'legume', 'depth'];

    protected $guarded = [];
    protected $casts = ['enabled' => 'boolean'];

    /** ['family' => true, 'legume' => true, 'depth' => false] */
    public static function map(): array
    {
        return static::query()->pluck('enabled', 'slug')->map(fn ($v) => (bool) $v)->all();
    }
}
