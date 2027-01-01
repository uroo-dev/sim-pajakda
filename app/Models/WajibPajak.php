<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class WajibPajak extends Model
{
    use SoftDeletes;

    protected $table = 'wajib_pajaks';

    protected $fillable = [
        'user_id',
        'kelurahan_id',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'npwpd',
        'jenis_wp',
        'nik_encrypted',
        'nik_hash',
        'nib',
        'npwp',
        'nama_wp',
        'nama_penanggung_jawab',
        'alamat',
        'kode_pos',
        'no_hp',
        'email',
        'status',
        'didaftarkan_via',
        'tanggal_pendaftaran',
        'tanggal_verifikasi',
        'tanggal_aktivasi',
        'alasan_penolakan',
        'alasan_nonaktif',
    ];

    protected $hidden = ['nik_encrypted', 'nik_hash'];

    protected function casts(): array
    {
        return [
            'tanggal_pendaftaran' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
            'tanggal_aktivasi' => 'date',
        ];
    }

    // --- Relations ---

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function lampirans(): HasMany
    {
        return $this->hasMany(LampiranWajibPajak::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusWajibPajak::class);
    }

    // --- Accessors ---

    public function getNikMaskedAttribute(): string
    {
        $nik = $this->dekripsiNik($this->nik_encrypted);
        if (! $nik) {
            return '—';
        }

        return substr($nik, 0, 4).'********'.substr($nik, -4);
    }

    public function getNikDecryptedAttribute(): ?string
    {
        return $this->dekripsiNik($this->nik_encrypted);
    }

    /** Dekripsi NIK tersimpan; null bila kosong atau gagal didekripsi. */
    private function dekripsiNik(?string $encrypted): ?string
    {
        if (! $encrypted) {
            return null;
        }
        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'DRAFT' => 'Draft',
            'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
            'AKTIF' => 'Aktif',
            'DITOLAK' => 'Ditolak',
            'NONAKTIF' => 'Nonaktif',
            default => $this->status,
        };
    }
}
