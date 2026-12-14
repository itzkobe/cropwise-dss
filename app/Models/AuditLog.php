<?php

namespace App\Models;

use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    /** Record an event for the signed-in user (or an explicit actor). */
    public static function record(string $event, string $status = 'Success', ?string $actor = null, ?int $userId = null): self
    {
        return static::create([
            'user_id' => $userId ?? Auth::id(),
            'actor'   => $actor ?? (Auth::user()?->name ?? 'System'),
            'event'   => $event,
            'status'  => $status,
        ]);
    }

    public function getWhenAttribute(): string
    {
        $t = $this->created_at;

        return $t->isToday() ? 'Today, ' . $t->format('H:i') : ($t->isYesterday() ? 'Yesterday, ' . $t->format('H:i') : $t->format('M j, H:i'));
    }
}
