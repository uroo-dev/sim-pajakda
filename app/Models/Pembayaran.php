<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'billing_id',
        'metode_pembayaran_id',
        'kasir_id',
        'nomor_transaksi',
        'nomor_sts',
        'jumlah_pokok',
        'jumlah_denda',
        'jumlah_bayar',
        'referensi_transaksi',
        'path_bukti_bayar',
        'tanggal_bayar',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pokok' => 'decimal:2',
            'jumlah_denda' => 'decimal:2',
            'jumlah_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pembayaran $pembayaran) {
            if ((float) $pembayaran->jumlah_pokok < 0
                || (float) $pembayaran->jumlah_denda < 0
                || (float) $pembayaran->jumlah_bayar <= 0
                || abs((float) $pembayaran->jumlah_bayar - ((float) $pembayaran->jumlah_pokok + (float) $pembayaran->jumlah_denda)) > 0.01) {
                throw new \InvalidArgumentException('Nominal pembayaran tidak konsisten.');
            }

            if ($pembayaran->status === 'BERHASIL'
                && static::where('billing_id', $pembayaran->billing_id)
                    ->where('status', 'BERHASIL')
                    ->exists()) {
                throw new \InvalidArgumentException('Billing sudah memiliki pembayaran berhasil.');
            }
        });

        static::updating(function (Pembayaran $pembayaran) {
            if ($pembayaran->status === 'BERHASIL'
                && static::whereKeyNot($pembayaran->id)
                    ->where('billing_id', $pembayaran->billing_id)
                    ->where('status', 'BERHASIL')
                    ->exists()) {
                throw new \InvalidArgumentException('Billing sudah memiliki pembayaran berhasil.');
            }
        });
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function metodePembayaran(): BelongsTo
    {
        return $this->belongsTo(MetodePembayaran::class);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pengajuanPembatalans(): HasMany
    {
        return $this->hasMany(PengajuanPembatalan::class);
    }

    public function rekonsiliasiDetail(): HasOne
    {
        return $this->hasOne(RekonsiliasiKasDetail::class);
    }
}
