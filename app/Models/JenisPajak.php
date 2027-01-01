<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPajak extends Model
{
    protected $table = 'jenis_pajaks';

    protected $fillable = [
        'kode_pajak',
        'nama_pajak',
        'metode_penetapan',
        'dasar_pengenaan',
        'periode',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function tarifPajaks(): HasMany
    {
        return $this->hasMany(TarifPajak::class);
    }

    public function aturanPerhitunganPajaks(): HasMany
    {
        return $this->hasMany(AturanPerhitunganPajak::class);
    }

    public function aturanJatuhTempos(): HasMany
    {
        return $this->hasMany(AturanJatuhTempo::class);
    }

    public function aturanDendas(): HasMany
    {
        return $this->hasMany(AturanDenda::class);
    }

    public function periodePajaks(): HasMany
    {
        return $this->hasMany(PeriodePajak::class);
    }

    public function targetPajaks(): HasMany
    {
        return $this->hasMany(TargetPajak::class);
    }

    public function objekPajaks(): HasMany
    {
        return $this->hasMany(ObjekPajak::class);
    }

    public function atributObjekPajaks(): HasMany
    {
        return $this->hasMany(AtributObjekPajak::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
