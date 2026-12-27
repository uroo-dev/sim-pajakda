<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WajibPajak extends Model
{
    use SoftDeletes;
    protected $table = 'wajib_pajaks';

    protected $fillable = [
        'user_id',
        'kelurahan_id',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'npwpd',
        'jenis_wp',
        'nik_encrypted',
        'nik_hash',
        'nib',
        'npwp',
        'nama_wp',
        'nama_penanggung_jawab',
        'alamat',
        'kode_pos',
        'no_hp',
        'email',
        'status',
        'tanggal_pendaftaran',
        'tanggal_verifikasi',
        'tanggal_aktivasi',
        'alasan_penolakan',
        'alasan_nonaktif'
    ];
    protected function casts(): array
    {
        return [
            'nik_encrypted' => 'encrypted',
            'tanggal_pendaftaran' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
            'tanggal_aktivasi' => 'date'
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranWajibPajak::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusWajibPajak::class);
    }

    public function objekPajaks(): HasMany
    {
        return $this->hasMany(ObjekPajak::class);
    }

    public function sptpds(): HasMany
    {
        return $this->hasMany(Sptpd::class);
    }

    public function pendataanObjeks(): HasMany
    {
        return $this->hasMany(PendataanObjek::class);
    }

    public function ketetapanPajaks(): HasMany
    {
        return $this->hasMany(KetetapanPajak::class);
    }

    public function stpds(): HasMany
    {
        return $this->hasMany(Stpd::class);
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    public function pengingatPelaporans(): HasMany
    {
        return $this->hasMany(PengingatPelaporan::class);
    }
}
