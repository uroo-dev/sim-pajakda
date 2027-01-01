<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatDenda extends Model
{
    protected $table = 'riwayat_dendas';

    protected $fillable = [
        'billing_id',
        'aturan_denda_id',
        'bulan_keterlambatan',
        'dasar_perhitungan',
        'persentase_snapshot',
        'nominal_denda',
        'tanggal_perhitungan',
    ];

    protected function casts(): array
    {
        return [
            'dasar_perhitungan' => 'decimal:2',
            'persentase_snapshot' => 'decimal:4',
            'nominal_denda' => 'decimal:2',
            'tanggal_perhitungan' => 'datetime',
        ];
    }

    public const UPDATED_AT = null;

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function aturanDenda(): BelongsTo
    {
        return $this->belongsTo(AturanDenda::class);
    }
}
