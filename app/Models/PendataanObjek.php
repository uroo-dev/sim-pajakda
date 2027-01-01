<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PendataanObjek extends Model
{
    protected $table = 'pendataan_objeks';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'jenis_pajak_id',
        'periode_pajak_id',
        'petugas_id',
        'diverifikasi_oleh',
        'nomor_pendataan',
        'tanggal_pendataan',
        'dasar_pengenaan',
        'detail_perhitungan',
        'hasil_survei',
        'latitude',
        'longitude',
        'status',
        'tanggal_pengiriman',
        'tanggal_verifikasi',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pendataan' => 'date',
            'dasar_pengenaan' => 'decimal:2',
            'detail_perhitungan' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'tanggal_pengiriman' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
        ];
    }

    public function wajibPajak(): BelongsTo
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function objekPajak(): BelongsTo
    {
        return $this->belongsTo(ObjekPajak::class);
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
    }

    public function periodePajak(): BelongsTo
    {
        return $this->belongsTo(PeriodePajak::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranPendataanObjek::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPendataanObjek::class);
    }

    public function ketetapan(): HasOne
    {
        return $this->hasOne(KetetapanPajak::class);
    }
}
