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
        'jumlah_bayar',
        'referensi_transaksi',
        'path_bukti_bayar',
        'tanggal_bayar',
        'status'
    ];
    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime'
        ];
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
