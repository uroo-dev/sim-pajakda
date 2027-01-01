<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanJatuhTempo extends Model
{
    protected $table = 'aturan_jatuh_tempos';

    protected $fillable = [
        'jenis_pajak_id',
        'tipe_aturan',
        'jumlah_hari',
        'tanggal_jatuh_tempo',
        'pergeseran_bulan',
        'tanggal_mulai',
        'tanggal_akhir',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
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
}
