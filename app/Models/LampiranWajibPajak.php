<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranWajibPajak extends Model
{
    protected $table = 'lampiran_wajib_pajaks';

    protected $fillable = [
        'wajib_pajak_id',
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

    public function wajibPajak(): BelongsTo
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
