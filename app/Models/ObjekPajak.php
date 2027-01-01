<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObjekPajak extends Model
{
    use SoftDeletes;

    protected $table = 'objek_pajaks';

    protected $fillable = [
        'wajib_pajak_id',
        'jenis_pajak_id',
        'kelurahan_id',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'nopd',
        'nama_objek',
        'alamat_objek',
        'no_izin',
        'latitude',
        'longitude',
        'atribut_tambahan',
        'tanggal_mulai',
        'tanggal_berhenti',
        'status',
        'tanggal_pendaftaran',
        'tanggal_verifikasi',
        'alasan_penolakan',
        'alasan_nonaktif',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'atribut_tambahan' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_berhenti' => 'date',
            'tanggal_pendaftaran' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
        ];
    }

    public function wajibPajak(): BelongsTo
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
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
        return $this->hasMany(LampiranObjekPajak::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusObjekPajak::class);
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

    public function getKecamatanAttribute(): ?Kecamatan
    {
        return $this->kelurahan?->kecamatan;
    }
}
