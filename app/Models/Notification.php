<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifikasis';

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    protected $fillable = [
        'user_id',
        'complaint_id',
        'judul',
        'pesan',
        'dibaca_pada',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }
}
