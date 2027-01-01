<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanPembatalan extends Model
{
    protected $table = 'pengajuan_pembatalans';

    protected $fillable = [
        'billing_id',
        'pembayaran_id',
        'diajukan_oleh',
        'disetujui_oleh',
        'alasan',
        'status',
        'tanggal_pengajuan',
        'tanggal_persetujuan',
        'catatan_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_persetujuan' => 'datetime',
        ];
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
