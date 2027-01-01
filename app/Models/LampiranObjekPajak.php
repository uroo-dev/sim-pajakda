<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranObjekPajak extends Model
{
    protected $table = 'lampiran_objek_pajaks';

    protected $fillable = [
        'objek_pajak_id',
        'uploaded_by',
        'jenis_lampiran',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_file' => 'integer',
        ];
    }

    public function objekPajak(): BelongsTo
    {
        return $this->belongsTo(ObjekPajak::class);
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
