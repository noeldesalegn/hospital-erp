<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'punch_time'         => 'datetime',
        'check_out_time'     => 'datetime',
        'worked_hours'       => 'decimal:2',
        'overtime_hours'     => 'decimal:2',
        'is_manual_override' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }
}