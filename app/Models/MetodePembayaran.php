<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodePembayaran extends Model
{
    protected $table = 'metode_pembayarans';

    protected $fillable = [
        'kode_metode',
        'nama_metode',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function rekonsiliasiKasDetails(): HasMany
    {
        return $this->hasMany(RekonsiliasiKasDetail::class);
    }
}
