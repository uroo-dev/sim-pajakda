<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusObjekPajak extends Model
{
    protected $table = 'riwayat_status_objek_pajaks';

    protected $fillable = [
        'objek_pajak_id',
        'diubah_oleh',
        'status_sebelumnya',
        'status_baru',
        'alasan'
    ];

    public const UPDATED_AT = null;

    public function objekPajak(): BelongsTo
    {
        return $this->belongsTo(ObjekPajak::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
