<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanDenda extends Model
{
    protected $table = 'aturan_dendas';

    protected $fillable = [
        'jenis_pajak_id',
        'persentase_per_bulan',
        'batas_maksimal_persentase',
        'batas_maksimal_nominal',
        'masa_tenggang_hari',
        'tanggal_mulai',
        'tanggal_akhir',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'persentase_per_bulan' => 'decimal:4',
            'batas_maksimal_persentase' => 'decimal:4',
            'batas_maksimal_nominal' => 'decimal:2',
            'tanggal_mulai' => 'date',
            'tanggal_akhir' => 'date',
        ];
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function riwayatDendas(): HasMany
    {
        return $this->hasMany(RiwayatDenda::class);
    }
}
