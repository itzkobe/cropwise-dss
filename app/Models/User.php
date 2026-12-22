<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const STATUSES = ['active' => 'Active', 'pending' => 'Pending approval', 'review' => 'Review needed', 'suspended' => 'Suspended'];
    public const ID_TYPES = [
        'philsys'    => 'PhilSys National ID',
        'passport'   => 'Passport',
        'drivers'    => "Driver's License",
        'umid'       => 'UMID',
        'sss'        => 'SSS ID',
        'voters'     => "Voter's ID",
        'postal'     => 'Postal ID',
        'prc'        => 'PRC ID',
        'senior'     => 'Senior Citizen ID',
        'rsbsa'      => 'RSBSA / Farmer ID',
    ];
    public const ID_STATUSES = ['not_submitted' => 'Not submitted', 'pending' => 'Awaiting verification', 'verified' => 'Verified', 'rejected' => 'Rejected'];
    public const ID_TONES = ['not_submitted' => 'gray', 'pending' => 'blue', 'verified' => 'green', 'rejected' => 'red'];
    public const TONES = ['active' => 'green', 'pending' => 'blue', 'review' => 'amber', 'suspended' => 'red'];

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed', 'email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'module_access' => 'array', 'government_id_reviewed_at' => 'datetime'];

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }

    public function scopeFarmers(Builder $query): Builder
    {
        return $query->where('role', 'farmer');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::TONES[$this->status] ?? 'gray';
    }

    public function getIdStatusLabelAttribute(): string
    {
        return self::ID_STATUSES[$this->government_id_status] ?? 'Not submitted';
    }

    public function getIdStatusToneAttribute(): string
    {
        return self::ID_TONES[$this->government_id_status] ?? 'gray';
    }

    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }

    /** Area-weighted soil health score (0-100), using each plot's soil condition (from its test when there is one). */
    public function soilIndex(): int
    {
        $plots = $this->plots()->with('soilTests')->get();
        $area = (float) $plots->sum('area');
        if (! $area) {
            return 0;
        }
        $score = ['Good' => 85, 'Moderate' => 68, 'Depleted' => 45];

        return (int) round($plots->sum(fn ($p) => ($score[$p->soilCondition()['condition']] ?? 60) * (float) $p->area) / $area);
    }
}
