<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityAuditLog extends Model
{
    protected $guarded = ['id'];

    /**
     * Record a high-priority compliance or security event.
     */
    public static function record(string $category, string $title, string $details): void
    {
        $user = auth()->user();

        self::create([
            'actor_id'       => $user?->id,
            'actor_name'     => $user?->name ?? 'System Automated Task',
            'actor_role'     => $user?->role ?? 'SYSTEM',
            'event_category' => $category,
            'action_title'   => $title,
            'details'        => $details,
            'ip_address'     => request()?->ip() ?? '127.0.0.1',
        ]);
    }
}