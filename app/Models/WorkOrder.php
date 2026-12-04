<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    public const DEFAULT_CHECKLIST = [
        'Periksa kerusakan',
        'Siapkan alat dan bahan',
        'Lakukan perbaikan',
        'Uji fungsi hasil perbaikan',
        'Bersihkan area kerja',
        'Dokumentasikan hasil perbaikan',
    ];

    protected $table = 'perintah_kerjas';

    protected $fillable = [
        'pengaduan_id',
        'teknisi_id',
        'ditugaskan_oleh',
        'tgl_penanganan',
        'rincian_tindakan',
        'kebutuhan_sparepart',
        'status_kerja',
    ];

    protected function casts(): array
    {
        return [
            'tgl_penanganan' => 'date',
        ];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'pengaduan_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_oleh');
    }

    public function costRequests(): HasMany
    {
        return $this->hasMany(RepairCostRequest::class, 'perintah_kerja_id');
    }

    public function sparePartUsages(): HasMany
    {
        return $this->hasMany(WorkOrderSparePart::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(WorkOrderChecklist::class, 'perintah_kerja_id')->orderBy('sort_order');
    }

    public function ensureChecklist(): void
    {
        if ($this->checklistItems()->exists()) {
            return;
        }

        foreach (self::DEFAULT_CHECKLIST as $index => $item) {
            $this->checklistItems()->create([
                'item' => $item,
                'sort_order' => $index,
            ]);
        }
    }

    protected static function booted(): void
    {
        static::created(function (WorkOrder $workOrder): void {
            $workOrder->ensureChecklist();
        });
    }
}
