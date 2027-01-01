<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusPendataanObjek extends Model
{
    protected $table = 'riwayat_status_pendataan_objeks';

    protected $fillable = [
        'pendataan_objek_id',
        'diubah_oleh',
        'status_sebelumnya',
        'status_baru',
        'catatan'
    ];

    public const UPDATED_AT = null;

    public function pendataanObjek(): BelongsTo
    {
        return $this->belongsTo(PendataanObjek::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
