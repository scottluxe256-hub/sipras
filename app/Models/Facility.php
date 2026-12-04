<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Facility extends Model
{
    protected $table = 'saranas';

    protected $fillable = [
        'kategori_id',
        'nama',
        'kode',
        'lokasi',
        'kondisi',
        'jumlah',
        'foto',
        'deskripsi',
        'status',
        'qr_code_path',
        'acquisition_date',
        'warranty_expires_at',
        'acquisition_cost',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'warranty_expires_at' => 'date',
            'acquisition_cost' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'kategori_id');
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'sarana_id');
    }

    public function maintenancePlan(): HasOne
    {
        return $this->hasOne(FacilityMaintenancePlan::class, 'facility_id');
    }
}
