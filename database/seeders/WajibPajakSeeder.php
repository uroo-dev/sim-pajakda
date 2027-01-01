<?php

namespace Database\Seeders;

use App\Models\RiwayatStatusWajibPajak;
use App\Models\WajibPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class WajibPajakSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');
        $kelurahanIds = DB::table('kelurahans')->orderBy('id')->pluck('id');

        if ($kelurahanIds->isEmpty()) {
            $this->command?->warn('Kelurahan belum ada. Jalankan WilayahSeeder dulu.');

            return;
        }

        $data = [
            [
                'jenis_wp' => 'ORANG_PRIBADI',
                'nama_wp' => 'Budi Santoso',
                'nik' => '3201010101010001',
                'alamat' => 'Jl. Sukamaju No. 1',
                'no_hp' => '081234560001',
                'email' => 'budi@example.test',
                'status' => 'AKTIF',
                'ber_npwpd' => true,
                'didaftarkan_via' => 'PETUGAS',
                'tanggal_pendaftaran' => now()->subMonths(4),
                'tanggal_verifikasi' => now()->subMonths(4)->addDays(2),
                'tanggal_aktivasi' => now()->subMonths(3),
            ],
            [
                'jenis_wp' => 'ORANG_PRIBADI',
                'nama_wp' => 'Siti Aminah',
                'nik' => '3201010101010002',
                'alamat' => 'Jl. Cendana No. 5',
                'no_hp' => '081234560002',
                'email' => 'siti@example.test',
                'status' => 'MENUNGGU_VERIFIKASI',
                'didaftarkan_via' => 'PORTAL',
                'tanggal_pendaftaran' => now()->subDays(10),
            ],
            [
                'jenis_wp' => 'ORANG_PRIBADI',
                'nama_wp' => 'Andi Wijaya',
                'nik' => '3201010101010003',
                'alamat' => 'Jl. Mekarjaya No. 10',
                'no_hp' => '081234560003',
                'email' => 'andi@example.test',
                'status' => 'DRAFT',
                'didaftarkan_via' => 'PORTAL',
                'tanggal_pendaftaran' => now()->subDays(5),
            ],
            [
                'jenis_wp' => 'BADAN',
                'nama_wp' => 'PT Maju Jaya',
                'nama_penanggung_jawab' => 'Dewi Lestari',
                'nib' => '1234567890123',
                'npwp' => '01.234.567.8-901.000',
                'alamat' => 'Jl. Sudirman No. 100',
                'no_hp' => '02187654321',
                'email' => 'info@majujaya.test',
                'status' => 'AKTIF',
                'ber_npwpd' => true,
                'didaftarkan_via' => 'PETUGAS',
                'tanggal_pendaftaran' => now()->subMonths(3),
                'tanggal_verifikasi' => now()->subMonths(3)->addDays(2),
                'tanggal_aktivasi' => now()->subMonths(2),
            ],
            [
                'jenis_wp' => 'BADAN',
                'nama_wp' => 'CV Sejahtera',
                'nama_penanggung_jawab' => 'Rudi Hartono',
                'nib' => '1234567890124',
                'alamat' => 'Jl. Merdeka No. 5',
                'no_hp' => '02187654322',
                'email' => 'info@sejahtera.test',
                'status' => 'DRAFT',
                'didaftarkan_via' => 'PETUGAS',
                'tanggal_pendaftaran' => now()->subDays(3),
            ],
        ];

        foreach ($data as $index => $row) {
            $nik = $row['nik'] ?? null;
            $berNpwpd = ! empty($row['ber_npwpd']);
            unset($row['nik'], $row['ber_npwpd']);

            // Idempotent check: by nama_wp + no_hp
            $existing = WajibPajak::where('nama_wp', $row['nama_wp'])->where('no_hp', $row['no_hp'])->first();
            if ($existing) {
                continue;
            }

            if ($berNpwpd) {
                $row['npwpd'] = $this->npwpd();
            }

            $row['nik_hash'] = $nik ? hash('sha256', config('app.key').'::'.$nik) : null;
            $row['nik_encrypted'] = $nik ? Crypt::encryptString($nik) : null;
            $row['kelurahan_id'] = $kelurahanIds[$index % $kelurahanIds->count()];
            $row['dibuat_oleh'] = $admin;
            $row['diverifikasi_oleh'] = $row['status'] === 'AKTIF' ? $admin : null;

            $wp = WajibPajak::create($row);

            $this->catatRiwayatStatus($wp, $admin);
        }
    }

    /** Catat jejak status pendaftaran WP agar tabel riwayat status terisi. */
    private function catatRiwayatStatus(WajibPajak $wp, ?int $admin): void
    {
        $tahapan = match ($wp->status) {
            'AKTIF' => [
                [null, 'DRAFT', 'Pendaftaran dibuat.'],
                ['DRAFT', 'MENUNGGU_VERIFIKASI', 'Berkas diajukan untuk verifikasi.'],
                ['MENUNGGU_VERIFIKASI', 'AKTIF', 'Pendaftaran diverifikasi dan diaktifkan.'],
            ],
            'MENUNGGU_VERIFIKASI' => [
                [null, 'DRAFT', 'Pendaftaran dibuat.'],
                ['DRAFT', 'MENUNGGU_VERIFIKASI', 'Berkas diajukan untuk verifikasi.'],
            ],
            default => [
                [null, $wp->status, 'Pendaftaran dibuat.'],
            ],
        };

        foreach ($tahapan as [$sebelum, $baru, $alasan]) {
            RiwayatStatusWajibPajak::firstOrCreate(
                [
                    'wajib_pajak_id' => $wp->id,
                    'status_baru' => $baru,
                ],
                [
                    'diubah_oleh' => $admin ?? $wp->dibuat_oleh,
                    'status_sebelumnya' => $sebelum,
                    'alasan' => $alasan,
                ]
            );
        }
    }

    /** NPWPD format: P.26.0000001. */
    private function npwpd(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq('NPWPD', $tahun);

        return sprintf('P.%s.%07d', substr((string) $tahun, -2), $seq);
    }

    /** Nomor urut berikutnya untuk jenis dokumen + tahun tertentu. */
    private function nextSeq(string $jenisDokumen, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->format('Y');

        return DB::transaction(function () use ($jenisDokumen, $tahun): int {
            DB::table('nomor_dokumens')->insertOrIgnore([
                'jenis_dokumen' => $jenisDokumen,
                'tahun' => $tahun,
                'prefix' => $jenisDokumen,
                'nomor_terakhir' => 0,
                'panjang_nomor' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('nomor_dokumens')
                ->where('jenis_dokumen', $jenisDokumen)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            $next = ((int) $row->nomor_terakhir) + 1;

            DB::table('nomor_dokumens')
                ->where('id', $row->id)
                ->update(['nomor_terakhir' => $next, 'updated_at' => now()]);

            return $next;
        }, 3);
    }
}
