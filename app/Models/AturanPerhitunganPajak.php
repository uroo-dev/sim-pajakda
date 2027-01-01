<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanPerhitunganPajak extends Model
{
    protected $table = 'aturan_perhitungan_pajaks';

    protected $fillable = [
        'jenis_pajak_id',
        'kode_aturan',
        'nama_aturan',
        'konfigurasi_rumus',
        'versi',
        'tanggal_mulai',
        'tanggal_akhir',
        'status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'konfigurasi_rumus' => 'array',
            'versi' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_akhir' => 'date',
            'status' => 'boolean',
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

    public function sptpds(): HasMany
    {
        return $this->hasMany(Sptpd::class, 'aturan_perhitungan_id');
    }
}
