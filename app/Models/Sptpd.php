<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sptpd extends Model
{
    protected $table = 'sptpds';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'jenis_pajak_id',
        'periode_pajak_id',
        'aturan_perhitungan_id',
        'nomor_sptpd',
        'jenis_laporan',
        'sptpd_sebelumnya_id',
        'nomor_revisi',
        'dasar_pengenaan',
        'jenis_tarif_snapshot',
        'tarif_snapshot',
        'pajak_terutang',
        'perhitungan_snapshot',
        'tanggal_jatuh_tempo',
        'dilaporkan_oleh',
        'dilaporkan_via',
        'tanggal_lapor',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'nomor_revisi' => 'integer',
            'dasar_pengenaan' => 'decimal:2',
            'tarif_snapshot' => 'decimal:4',
            'pajak_terutang' => 'decimal:2',
            'perhitungan_snapshot' => 'array',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_lapor' => 'datetime',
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

    public function aturanPerhitungan(): BelongsTo
    {
        return $this->belongsTo(AturanPerhitunganPajak::class, 'aturan_perhitungan_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilaporkan_oleh');
    }

    public function sptpdSebelumnya(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sptpd_sebelumnya_id');
    }

    public function pembetulan(): HasMany
    {
        return $this->hasMany(self::class, 'sptpd_sebelumnya_id');
    }

    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(PemeriksaanSptpd::class);
    }

    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }
}
