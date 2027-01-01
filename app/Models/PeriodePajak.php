<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePajak extends Model
{
    protected $table = 'periode_pajaks';

    protected $fillable = [
        'jenis_pajak_id',
        'kode_periode',
        'tanggal_mulai',
        'tanggal_akhir',
        'tanggal_jatuh_tempo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_akhir' => 'date',
            'tanggal_jatuh_tempo' => 'date',
        ];
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
    }

    public function sptpds(): HasMany
    {
        return $this->hasMany(Sptpd::class);
    }

    public function pendataanObjeks(): HasMany
    {
        return $this->hasMany(PendataanObjek::class);
    }

    public function ketetapanPajaks(): HasMany
    {
        return $this->hasMany(KetetapanPajak::class);
    }

    public function pengingatPelaporans(): HasMany
    {
        return $this->hasMany(PengingatPelaporan::class);
    }
}
