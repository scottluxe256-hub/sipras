<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = ['name', 'contact_name', 'phone', 'email', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function procurementRecords(): HasMany
    {
        return $this->hasMany(ProcurementRecord::class);
    }

    public function repairCostRequests(): HasMany
    {
        return $this->hasMany(RepairCostRequest::class);
    }
}
