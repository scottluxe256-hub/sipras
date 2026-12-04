<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairCostRequest extends Model
{
    protected $table = 'pengajuan_biayas';

    protected $fillable = [
        'perintah_kerja_id',
        'pengaduan_id',
        'diajukan_oleh',
        'diverifikasi_oleh',
        'disetujui_oleh',
        'dicairkan_oleh',
        'vendor_id',
        'procurement_reference',
        'estimasi_biaya',
        'rincian_sparepart',
        'status_pengajuan',
        'foto_nota',
        'catatan',
        'diverifikasi_pada',
        'disetujui_pada',
        'dicairkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_biaya' => 'integer',
            'diverifikasi_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
            'dicairkan_pada' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'perintah_kerja_id');
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'pengaduan_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicairkan_oleh');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
