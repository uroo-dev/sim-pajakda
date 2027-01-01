<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Stpd extends Model
{
    protected $table = 'stpds';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'periode_pajak_id',
        'pemeriksaan_sptpd_id',
        'ketetapan_pajak_id',
        'billing_asal_id',
        'nomor_stpd',
        'jenis_tagihan',
        'dasar_tagihan',
        'jumlah_kekurangan',
        'jumlah_denda',
        'total_tagihan',
        'tanggal_terbit',
        'tanggal_jatuh_tempo',
        'diterbitkan_oleh',
        'status',
        'path_dokumen',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kekurangan' => 'decimal:2',
            'jumlah_denda' => 'decimal:2',
            'total_tagihan' => 'decimal:2',
            'tanggal_terbit' => 'date',
            'tanggal_jatuh_tempo' => 'date',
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

    public function periodePajak(): BelongsTo
    {
        return $this->belongsTo(PeriodePajak::class);
    }

    public function pemeriksaanSptpd(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanSptpd::class);
    }

    public function ketetapanPajak(): BelongsTo
    {
        return $this->belongsTo(KetetapanPajak::class);
    }

    public function billingAsal(): BelongsTo
    {
        return $this->belongsTo(Billing::class, 'billing_asal_id');
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }
}
