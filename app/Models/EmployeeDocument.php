<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'issue_date'   => 'date',
        'expiry_date'  => 'date',
        'due_date'     => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}