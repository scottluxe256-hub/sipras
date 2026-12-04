<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnualBudget extends Model
{
    protected $fillable = ['year', 'amount', 'note', 'updated_by'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'amount' => 'integer'];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
