<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatPelaporan extends Model
{
    protected $table = 'pengingat_pelaporans';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'periode_pajak_id',
        'dikirim_oleh',
        'nomor_hp',
        'pesan',
        'status',
        'tanggal_dihubungi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dihubungi' => 'datetime',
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

    public function periodePajak(): BelongsTo
    {
        return $this->belongsTo(PeriodePajak::class);
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }
}
