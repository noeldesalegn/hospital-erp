<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryCheckout extends Model
{
    protected $fillable = [
        'item_name',
        'item_code',
        'employee_id',
        'department_id',
        'quantity',
        'accountability_status',
        'taken_date',
        'returned_date',
        'notes',
        'issued_by',
    ];

    protected $casts = [
        'taken_date'    => 'date',
        'returned_date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}