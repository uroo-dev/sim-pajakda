<?php

namespace Database\Seeders;

use App\Models\JenisPajak;
use App\Models\ObjekPajak;
use App\Models\RiwayatStatusObjekPajak;
use App\Models\WajibPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data uji Objek Pajak untuk 9 jenis pajak daerah.
 * Memakai WP aktif yang sudah dibuat WajibPajakSeeder (idempotent).
 */
class ObjekPajakSeeder extends Seeder
{
    public function run(): void
    {
        $wpList = WajibPajak::where('status', 'AKTIF')->orderBy('id')->get();
        if ($wpList->isEmpty()) {
            $this->command?->warn('Belum ada WP AKTIF. Jalankan WajibPajakSeeder dulu.');

            return;
        }

        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id');
        $kelurahanId = DB::table('kelurahans')->orderBy('id')->value('id');
        if (! $kelurahanId) {
            $this->command?->warn('Kelurahan belum ada. Jalankan WilayahSeeder dulu.');

            return;
        }

        // Objek sudah beroperasi sejak awal tahun sebelumnya agar riwayat transaksi
        // (SPTPD, billing, pembayaran) tahun lalu tetap valid.
        $tahunMulai = now()->subYear()->startOfYear();
        $tahunBerjalan = (int) now()->format('Y');

        // Atribut contoh per jenis pajak (disimpan di kolom atribut_tambahan).
        $seed = [
            'PBJT-MAKMIN' => [
                'nama' => 'RM Sederhana Budi',
                'no_izin' => 'IZIN-MAKMIN-001',
                'atribut' => ['nama_usaha' => 'RM Sederhana Budi', 'kapasitas_kursi' => 40, 'jenis_usaha' => 'Rumah Makan'],
            ],
            'PBJT-HOTEL' => [
                'nama' => 'Hotel Maju Jaya',
                'no_izin' => 'IZIN-HOTEL-001',
                'atribut' => ['nama_usaha' => 'Hotel Maju Jaya', 'jumlah_kamar' => 25, 'kelas_hotel' => 'Melati'],
            ],
            'PBJT-HIBURAN' => [
                'nama' => 'Karaoke Sejahtera',
                'no_izin' => 'IZIN-HIBURAN-001',
                'atribut' => ['nama_usaha' => 'Karaoke Sejahtera', 'kapasitas_kursi' => 60, 'jenis_hiburan' => 'Karaoke'],
            ],
            'PBJT-PARKIR' => [
                'nama' => 'Parkir Pasar Sukamaju',
                'no_izin' => 'IZIN-PARKIR-001',
                'atribut' => ['nama_usaha' => 'Parkir Pasar Sukamaju', 'kapasitas_kendaraan' => 80],
            ],
            'PBJT-LISTRIK' => [
                'nama' => 'Gardu Listrik Swakelola',
                'no_izin' => 'IZIN-LISTRIK-001',
                'atribut' => ['nama_usaha' => 'Gardu Listrik Swakelola', 'kapasitas_daya' => '50 kVA'],
            ],
            'REKLAME' => [
                'nama' => 'Reklame Warung Maju Jaya',
                'no_izin' => 'IZIN-REKLAME-001',
                'atribut' => [
                    'jenis_reklame' => 'Billboard',
                    'panjang' => 4, 'lebar' => 2, 'jumlah_muka' => 1,
                    'lokasi' => 'Jl. Sudirman No. 100', 'masa_pasang_bulan' => 12,
                ],
            ],
            'AIR-TANAH' => [
                'nama' => 'Sumur Bor Hotel Maju Jaya',
                'no_izin' => 'IZIN-AIRTANAH-001',
                'atribut' => ['sumber' => 'Sumur Bor', 'debit_m3' => 30, 'peruntukan' => 'Komersial'],
            ],
            'MBLB' => [
                'nama' => 'Galian Pasir Sejahtera',
                'no_izin' => 'IZIN-MBLB-001',
                'atribut' => ['jenis_bahan' => 'Pasir', 'volume_m3' => 100, 'lokasi_galian' => 'Desa Mekarjaya'],
            ],
            'WALET' => [
                'nama' => 'Gedung Sarang Walet Sejahtera',
                'no_izin' => 'IZIN-WALET-001',
                'atribut' => ['kapasitas_sarang' => 500, 'lokasi_bangunan' => 'Mekarjaya Indah'],
            ],
        ];

        foreach ($seed as $kode => $row) {
            $jenisPajak = JenisPajak::where('kode_pajak', $kode)->first();
            if (! $jenisPajak) {
                $this->command?->warn("Jenis pajak {$kode} belum ada.");

                continue;
            }

            $exists = ObjekPajak::where('nama_objek', $row['nama'])
                ->where('jenis_pajak_id', $jenisPajak->id)
                ->first();
            if ($exists) {
                continue;
            }

            $wp = $wpList->firstWhere('jenis_wp', 'BADAN') ?? $wpList->first();

            $objekPajak = ObjekPajak::create([
                'wajib_pajak_id' => $wp->id,
                'jenis_pajak_id' => $jenisPajak->id,
                'kelurahan_id' => $kelurahanId,
                'dibuat_oleh' => $admin,
                'diverifikasi_oleh' => $admin,
                'nopd' => $this->nopd($tahunBerjalan),
                'nama_objek' => $row['nama'],
                'alamat_objek' => 'Jl. Contoh No. '.$jenisPajak->id,
                'no_izin' => $row['no_izin'],
                'atribut_tambahan' => $row['atribut'],
                'tanggal_mulai' => $tahunMulai->toDateString(),
                'status' => 'AKTIF',
                'tanggal_pendaftaran' => $tahunMulai->copy()->subDays(10),
                'tanggal_verifikasi' => $tahunMulai->copy()->subDays(8),
            ]);

            $this->catatRiwayatStatus($objekPajak, $admin);
        }
    }

    /** Catat jejak status objek pajak agar tabel riwayat status terisi. */
    private function catatRiwayatStatus(ObjekPajak $objekPajak, ?int $admin): void
    {
        $tahapan = [
            [null, 'DRAFT', 'Pendaftaran objek pajak dibuat.'],
            ['DRAFT', 'MENUNGGU_VERIFIKASI', 'Objek pajak diajukan untuk verifikasi.'],
            ['MENUNGGU_VERIFIKASI', 'AKTIF', 'Objek pajak diverifikasi dan diaktifkan.'],
        ];

        foreach ($tahapan as [$sebelum, $baru, $alasan]) {
            RiwayatStatusObjekPajak::firstOrCreate(
                [
                    'objek_pajak_id' => $objekPajak->id,
                    'status_baru' => $baru,
                ],
                [
                    'diubah_oleh' => $admin ?? $objekPajak->dibuat_oleh,
                    'status_sebelumnya' => $sebelum,
                    'alasan' => $alasan,
                ]
            );
        }
    }

    /** NOPD format: N.26.0000001 (N + 2 digit tahun + 7 digit urut). */
    private function nopd(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq('NOPD', $tahun);

        return sprintf('N.%s.%07d', substr((string) $tahun, -2), $seq);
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
