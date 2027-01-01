<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PemeriksaanSptpd extends Model
{
    protected $table = 'pemeriksaan_sptpds';

    protected $fillable = [
        'sptpd_id',
        'verifikator_id',
        'hasil_pemeriksaan',
        'pajak_seharusnya',
        'selisih',
        'catatan',
        'tanggal_pemeriksaan',
    ];

    protected function casts(): array
    {
        return [
            'pajak_seharusnya' => 'decimal:2',
            'selisih' => 'decimal:2',
            'tanggal_pemeriksaan' => 'datetime',
        ];
    }

    public function sptpd(): BelongsTo
    {
        return $this->belongsTo(Sptpd::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    public function ketetapan(): HasOne
    {
        return $this->hasOne(KetetapanPajak::class);
    }

    public function stpds(): HasMany
    {
        return $this->hasMany(Stpd::class);
    }
}
