<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranPendataanObjek extends Model
{
    protected $table = 'lampiran_pendataan_objeks';

    protected $fillable = [
        'pendataan_objek_id',
        'uploaded_by',
        'jenis_lampiran',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file'
    ];

    protected function casts(): array
    {
        return [
            'ukuran_file' => 'integer'
        ];
    }

    public function pendataanObjek(): BelongsTo
    {
        return $this->belongsTo(PendataanObjek::class);
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
