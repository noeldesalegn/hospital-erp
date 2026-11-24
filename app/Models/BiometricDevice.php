<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_online'      => 'boolean',
        'last_synced_at' => 'datetime',
    ];
}