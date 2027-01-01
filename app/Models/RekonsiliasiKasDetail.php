<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekonsiliasiKasDetail extends Model
{
    protected $table = 'rekonsiliasi_kas_details';

    protected $fillable = [
        'rekonsiliasi_id',
        'pembayaran_id',
        'metode_pembayaran_id',
        'jumlah_sistem',
        'jumlah_aktual',
        'selisih',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_sistem' => 'decimal:2',
            'jumlah_aktual' => 'decimal:2',
            'selisih' => 'decimal:2',
        ];
    }

    public function rekonsiliasiKas(): BelongsTo
    {
        return $this->belongsTo(RekonsiliasiKas::class, 'rekonsiliasi_id');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function metodePembayaran(): BelongsTo
    {
        return $this->belongsTo(MetodePembayaran::class);
    }
}
