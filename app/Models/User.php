<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'status',
    'must_change_password',
    'nis',
    'nisn',
    'nip',
    'class',
    'major',
    'phone',
    'position',
    'profile_photo_path',
    'google_avatar_url',
    'notify_email_enabled',
])]
#[Hidden(['password', 'remember_token', 'google_avatar_url', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_OPTIONS = [
        'admin' => 'Super Admin',
        'admin_pengaduan' => 'Admin Pengaduan',
        'kasek' => 'Kepala Sekolah',
        'wakasek' => 'Wakasek Sarpras',
        'bendahara' => 'Bendahara Sekolah',
        'guru' => 'Guru',
        'user' => 'Siswa',
        'teknisi' => 'Teknisi',
    ];

    protected $table = 'users';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'string',
            'must_change_password' => 'boolean',
            'notify_email_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'user_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'teknisi_id');
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'technician_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'user_id');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(TechnicianAvailability::class, 'technician_id');
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->isComplaintAdmin();
    }

    public function isComplaintAdmin(): bool
    {
        return $this->role === 'admin_pengaduan';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isTechnician(): bool
    {
        return $this->role === 'teknisi';
    }

    public function isTreasurer(): bool
    {
        return $this->role === 'bendahara';
    }

    public function isSchoolLeader(): bool
    {
        return in_array($this->role, ['wakasek', 'kasek'], true);
    }

    public function isManagement(): bool
    {
        return $this->isTreasurer() || $this->isSchoolLeader();
    }

    public function isUser(): bool
    {
        return in_array($this->role, ['user', 'siswa'], true);
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, ['nonaktif', 'inactive'], true);
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        if (str_starts_with($this->profile_photo_path, 'http')) {
            return $this->profile_photo_path;
        }

        $baseUrl = rtrim(
            config('filesystems.disks.public.url') ?: 'https://psrslaejrnmvqcfvkmhd.supabase.co/storage/v1/object/public/sipras',
            '/'
        );

        return $baseUrl.'/'.ltrim($this->profile_photo_path, '/');
    }

    public function displayRole(): string
    {
        return self::ROLE_OPTIONS[$this->role]
            ?? match ($this->role) {
                'super_admin' => self::ROLE_OPTIONS['admin'],
                'siswa' => self::ROLE_OPTIONS['user'],
                default => ucfirst((string) $this->role),
            };
    }
}
