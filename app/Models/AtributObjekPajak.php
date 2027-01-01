<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtributObjekPajak extends Model
{
    protected $table = 'atribut_objek_pajaks';

    protected $fillable = [
        'jenis_pajak_id',
        'kode_atribut',
        'nama_atribut',
        'tipe_data',
        'satuan',
        'wajib_diisi',
        'aturan_validasi',
        'urutan',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'wajib_diisi' => 'boolean',
            'aturan_validasi' => 'array',
            'urutan' => 'integer',
            'status' => 'boolean'
        ];
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
    }
}
