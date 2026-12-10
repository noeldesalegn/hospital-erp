<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'hire_date'                => 'date',
        'onboarding_docs_due_date' => 'date',
        'base_salary'              => 'decimal:2',
        'is_active'                => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function recalculateDossierStatus(): void
    {
        $mandatoryDocs = $this->documents()->where('is_mandatory', true)->get();

        if ($mandatoryDocs->isEmpty()) {
            $this->update(['dossier_status' => 'PARTIAL_GRACE_PERIOD']);
            return;
        }

        $verifiedCount = $mandatoryDocs->whereIn('status', ['VERIFIED', 'WAIVED'])->count();
        $missingCount  = $mandatoryDocs->whereIn('status', ['MISSING', 'EXPIRED'])->count();

        if ($verifiedCount === $mandatoryDocs->count()) {
            $status = 'COMPLETE';
        } elseif ($missingCount > 0 && $this->onboarding_docs_due_date && $this->onboarding_docs_due_date->isPast()) {
            $status = 'MISSING_CRITICAL';
        } else {
            $status = 'PARTIAL_GRACE_PERIOD';
        }

        $this->update(['dossier_status' => $status]);
    }

    public function getDossierCompletionPercentageAttribute(): int
    {
        $total = $this->documents->count();
        if ($total === 0) {
            return 0;
        }
        $completed = $this->documents->whereIn('status', ['VERIFIED', 'WAIVED'])->count();
        return (int) round(($completed / $total) * 100);
    }
    public function clearance()
    {
        return $this->hasOne(EmployeeClearance::class)->latestOfMany();
    }
    public function inventoryCheckouts()
    {
        return $this->hasMany(InventoryCheckout::class)->latest();
    }
}