<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'no_hp',
        'jabatan',
        'status',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected $hidden = ['password', 'remember_token'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string ...$kodes): bool
    {
        return $this->role !== null && in_array($this->role->kode_role, $kodes, true);
    }

    public function hasPermission(string $kode): bool
    {
        return $this->permissions()->where('kode_permission', $kode)->exists();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions', 'role_id', 'permission_id', 'role_id', 'id');
    }

    public function wajibPajak(): HasOne
    {
        return $this->hasOne(WajibPajak::class);
    }

    public function taxpayersCreated(): HasMany
    {
        return $this->hasMany(WajibPajak::class, 'dibuat_oleh');
    }

    public function taxpayersVerified(): HasMany
    {
        return $this->hasMany(WajibPajak::class, 'diverifikasi_oleh');
    }

    public function taxObjectsCreated(): HasMany
    {
        return $this->hasMany(ObjekPajak::class, 'dibuat_oleh');
    }

    public function taxObjectsVerified(): HasMany
    {
        return $this->hasMany(ObjekPajak::class, 'diverifikasi_oleh');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
