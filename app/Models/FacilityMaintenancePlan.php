<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityMaintenancePlan extends Model
{
    protected $fillable = [
        'facility_id',
        'assigned_technician_id',
        'created_by',
        'interval_days',
        'next_due_at',
        'reminder_sent_at',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'next_due_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FacilityMaintenanceLog::class, 'maintenance_plan_id');
    }
}
