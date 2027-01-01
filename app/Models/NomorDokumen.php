<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NomorDokumen extends Model
{
    protected $table = 'nomor_dokumens';

    protected $fillable = [
        'jenis_dokumen',
        'tahun',
        'prefix',
        'nomor_terakhir',
        'panjang_nomor',
        'format_nomor',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
            'panjang_nomor' => 'integer',
        ];
    }

    // Untuk reservasi nomor yang aman terhadap request bersamaan, gunakan DB::transaction()
    // dan lockForUpdate() pada record berdasarkan jenis_dokumen + tahun.
}
