<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekonsiliasiKas extends Model
{
    protected $table = 'rekonsiliasi_kas';

    protected $fillable = [
        'kasir_id',
        'tanggal',
        'nomor_shift',
        'total_tunai_sistem',
        'total_tunai_aktual',
        'total_nontunai_sistem',
        'total_nontunai_aktual',
        'total_selisih',
        'status',
        'catatan',
        'tanggal_buka',
        'tanggal_tutup',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_tunai_sistem' => 'decimal:2',
            'total_tunai_aktual' => 'decimal:2',
            'total_nontunai_sistem' => 'decimal:2',
            'total_nontunai_aktual' => 'decimal:2',
            'total_selisih' => 'decimal:2',
            'tanggal_buka' => 'datetime',
            'tanggal_tutup' => 'datetime',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(RekonsiliasiKasDetail::class, 'rekonsiliasi_id');
    }
}
