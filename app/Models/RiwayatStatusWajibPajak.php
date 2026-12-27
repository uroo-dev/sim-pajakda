<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusWajibPajak extends Model
{
    protected $table = 'riwayat_status_wajib_pajaks';

    protected $fillable = [
        'wajib_pajak_id',
        'diubah_oleh',
        'status_sebelumnya',
        'status_baru',
        'alasan'
    ];

    public const UPDATED_AT = null;

    public function wajibPajak(): BelongsTo
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
