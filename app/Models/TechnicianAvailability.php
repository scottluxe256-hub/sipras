<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianAvailability extends Model
{
    protected $fillable = [
        'technician_id',
        'weekday',
        'available_from',
        'available_until',
        'is_available',
        'daily_capacity',
    ];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'is_available' => 'boolean', 'daily_capacity' => 'integer'];
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
