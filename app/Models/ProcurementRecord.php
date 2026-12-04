<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementRecord extends Model
{
    protected $fillable = [
        'vendor_id',
        'work_order_id',
        'repair_cost_request_id',
        'recorded_by',
        'reference',
        'description',
        'amount',
        'purchased_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'purchased_at' => 'date'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function repairCostRequest(): BelongsTo
    {
        return $this->belongsTo(RepairCostRequest::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
