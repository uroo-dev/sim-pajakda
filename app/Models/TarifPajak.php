<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifPajak extends Model
{
    protected $table = 'tarif_pajaks';

    protected $fillable = [
        'jenis_pajak_id',
        'jenis_tarif',
        'tarif',
        'satuan',
        'tanggal_mulai',
        'tanggal_akhir',
        'keterangan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'decimal:4',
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
