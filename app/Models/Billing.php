<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Billing extends Model
{
    protected $table = 'billings';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'sptpd_id',
        'ketetapan_pajak_id',
        'stpd_id',
        'kode_billing',
        'jumlah_pokok',
        'jumlah_denda',
        'jumlah_total',
        'tanggal_terbit',
        'tanggal_jatuh_tempo',
        'masa_berlaku',
        'status',
        'dibuat_oleh'
    ];
    protected function casts(): array
    {
        return [
            'jumlah_pokok' => 'decimal:2',
            'jumlah_denda' => 'decimal:2',
            'jumlah_total' => 'decimal:2',
            'tanggal_terbit' => 'datetime',
            'tanggal_jatuh_tempo' => 'date',
            'masa_berlaku' => 'datetime'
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

    public function sptpd(): BelongsTo
    {
        return $this->belongsTo(Sptpd::class);
    }

    public function ketetapanPajak(): BelongsTo
    {
        return $this->belongsTo(KetetapanPajak::class);
    }

    public function stpd(): BelongsTo
    {
        return $this->belongsTo(Stpd::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function riwayatDendas(): HasMany
    {
        return $this->hasMany(RiwayatDenda::class);
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function pengajuanPembatalans(): HasMany
    {
        return $this->hasMany(PengajuanPembatalan::class);
    }

    public function isTerlambat(): bool
    {
        return $this->status === 'BELUM_BAYAR' && $this->tanggal_jatuh_tempo?->lt(today()) === true;
    }
}
