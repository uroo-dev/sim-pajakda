<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KetetapanPajak extends Model
{
    protected $table = 'ketetapan_pajaks';

    protected $fillable = [
        'wajib_pajak_id',
        'objek_pajak_id',
        'jenis_pajak_id',
        'periode_pajak_id',
        'pendataan_objek_id',
        'pemeriksaan_sptpd_id',
        'nomor_ketetapan',
        'jenis_ketetapan',
        'dasar_pengenaan',
        'jenis_tarif_snapshot',
        'tarif_snapshot',
        'pajak_pokok',
        'total_ketetapan',
        'perhitungan_snapshot',
        'tanggal_ketetapan',
        'tanggal_jatuh_tempo',
        'ketetapan_sebelumnya_id',
        'ditetapkan_oleh',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'status',
        'dikunci_pada',
        'path_dokumen',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'dasar_pengenaan' => 'decimal:2',
            'tarif_snapshot' => 'decimal:4',
            'pajak_pokok' => 'decimal:2',
            'total_ketetapan' => 'decimal:2',
            'perhitungan_snapshot' => 'array',
            'tanggal_ketetapan' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'dikunci_pada' => 'datetime',
        ];
    }

    public function wajibPajak(): BelongsTo
    {
        return $this->belongsTo(WajibPajak::class);
    }

    public function objekPajak(): BelongsTo
    {
        return $this->belongsTo(ObjekPajak::class);
    }

    public function jenisPajak(): BelongsTo
    {
        return $this->belongsTo(JenisPajak::class);
    }

    public function periodePajak(): BelongsTo
    {
        return $this->belongsTo(PeriodePajak::class);
    }

    public function pendataanObjek(): BelongsTo
    {
        return $this->belongsTo(PendataanObjek::class);
    }

    public function pemeriksaanSptpd(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanSptpd::class);
    }

    public function penetap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function ketetapanSebelumnya(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ketetapan_sebelumnya_id');
    }

    public function pembetulan(): HasMany
    {
        return $this->hasMany(self::class, 'ketetapan_sebelumnya_id');
    }

    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }

    public function stpds(): HasMany
    {
        return $this->hasMany(Stpd::class, 'ketetapan_pajak_id');
    }
}
