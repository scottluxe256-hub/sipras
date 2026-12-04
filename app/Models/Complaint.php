<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use SoftDeletes;

    protected $table = 'pengaduans';

    protected $fillable = [
        'user_id',
        'kategori_id',
        'sarana_id',
        'nomor',
        'judul',
        'lokasi',
        'deskripsi',
        'foto',
        'foto_setelah',
        'latitude',
        'longitude',
        'location_accuracy_meters',
        'location_status',
        'status',
        'prioritas',
        'response',
        'handled_by',
        'technician_id',
        'duplicate_of',
        'sla_deadline',
        'sla_breached_at',
        'sla_escalated_at',
        'sla_reminded_at',
        'completion_confirmed_at',
        'reopened_at',
        'reopened_count',
        'completed_at',
    ];

    public function slaHours(): int
    {
        return (int) (config('services.sipras.sla_hours.'.((string) $this->prioritas)) ?? 72);
    }

    public function getNomorAttribute(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^SP-[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i', $value)) {
            return $value;
        }

        return sprintf('SP-%s-%06d', $this->created_at?->format('Ym') ?? now()->format('Ym'), $this->getKey());
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class, 'pengaduan_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of');
    }

    public function duplicates(): HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of');
    }

    protected function casts(): array
    {
        return [
            'sla_deadline' => 'datetime',
            'sla_breached_at' => 'datetime',
            'sla_escalated_at' => 'datetime',
            'sla_reminded_at' => 'datetime',
            'completed_at' => 'datetime',
            'completion_confirmed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'reopened_count' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'kategori_id');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class, 'sarana_id');
    }

    public function updates()
    {
        return $this->hasMany(ComplaintUpdate::class, 'pengaduan_id');
    }

    public function workOrder()
    {
        return $this->hasOne(WorkOrder::class, 'pengaduan_id');
    }

    public function costRequests(): HasMany
    {
        return $this->hasMany(RepairCostRequest::class, 'pengaduan_id');
    }

    public function rating()
    {
        return $this->hasOne(Rating::class, 'pengaduan_id');
    }

    public function isSlaOverdue(): bool
    {
        return $this->sla_deadline !== null
            && $this->sla_deadline->isPast()
            && in_array($this->status, ['diverifikasi', 'diproses'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu' => 'Diajukan',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    public function priorityLabel(): string
    {
        return ucfirst((string) $this->prioritas ?? 'sedang');
    }

    public function locationStatusLabel(): string
    {
        return match ($this->location_status) {
            'inside' => 'Di dalam area sekolah',
            'outside' => 'Di luar area sekolah — perlu ditinjau',
            'uncertain' => 'Lokasi dekat batas — perlu ditinjau',
            default => 'Belum diverifikasi',
        };
    }
}
