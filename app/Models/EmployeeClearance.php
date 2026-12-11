<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeClearance extends Model
{
    protected $fillable = [
        'clearance_no',
        'employee_id',
        'separation_type',
        'last_working_day',
        'reason_notes',
        'dept_head_status',
        'dept_head_remarks',
        'store_inventory_status',
        'store_inventory_remarks',
        'STORE_MANAGER_it_status',
        'STORE_MANAGER_it_remarks',
        'finance_status',
        'finance_remarks',
        'hr_status',
        'hr_remarks',
        'unpaid_salary_days',
        'unused_leave_days',
        'deductions_etb',
        'is_finalized',
        'issued_by',
    ];

    protected $casts = [
        'last_working_day' => 'date',
        'is_finalized'     => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}