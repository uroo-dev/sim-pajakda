<?php

namespace Database\Seeders;

use App\Models\LampiranObjekPajak;
use App\Models\LampiranPendataanObjek;
use App\Models\LampiranWajibPajak;
use App\Models\ObjekPajak;
use App\Models\PendataanObjek;
use App\Models\WajibPajak;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh lampiran dokumen untuk wajib pajak, objek pajak, dan
 * pendataan objek. Semua baris bersifat metadata (path file contoh).
 */
class LampiranSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = DB::table('users')->where('email', 'admin@sim-pajakda.test')->value('id')
            ?? DB::table('users')->value('id');
        $petugasId = DB::table('users')->where('email', 'pendataan@sim-pajakda.test')->value('id')
            ?? $adminId;

        if (! $adminId) {
            return;
        }

        $this->seedLampiranWajibPajak($adminId);
        $this->seedLampiranObjekPajak($adminId);
        $this->seedLampiranPendataan($petugasId);
    }

    /** Lampiran identitas/legalitas wajib pajak. */
    private function seedLampiranWajibPajak(int $uploadedBy): void
    {
        $daftar = [
            ['nama_wp' => 'Budi Santoso', 'jenis_lampiran' => 'KTP', 'nama_file' => 'ktp-budi-santoso.pdf'],
            ['nama_wp' => 'Budi Santoso', 'jenis_lampiran' => 'NPWP', 'nama_file' => 'npwp-budi-santoso.pdf'],
            ['nama_wp' => 'PT Maju Jaya', 'jenis_lampiran' => 'AKTA', 'nama_file' => 'akta-pt-maju-jaya.pdf'],
            ['nama_wp' => 'PT Maju Jaya', 'jenis_lampiran' => 'NIB', 'nama_file' => 'nib-pt-maju-jaya.pdf'],
        ];

        foreach ($daftar as $row) {
            $wajibPajak = WajibPajak::where('nama_wp', $row['nama_wp'])->first();
            if (! $wajibPajak) {
                continue;
            }

            LampiranWajibPajak::firstOrCreate(
                [
                    'wajib_pajak_id' => $wajibPajak->id,
                    'jenis_lampiran' => $row['jenis_lampiran'],
                    'nama_file' => $row['nama_file'],
                ],
                [
                    'uploaded_by' => $uploadedBy,
                    'path_file' => 'lampiran/wajib-pajak/'.$row['nama_file'],
                    'mime_type' => 'application/pdf',
                    'ukuran_file' => 245_760,
                ]
            );
        }
    }

    /** Lampiran objek pajak (izin/foto objek). */
    private function seedLampiranObjekPajak(int $uploadedBy): void
    {
        $objekList = ObjekPajak::orderBy('id')->take(3)->get();

        foreach ($objekList as $index => $objekPajak) {
            $namaFile = sprintf('lampiran-objek-%d.pdf', $objekPajak->id);

            LampiranObjekPajak::firstOrCreate(
                [
                    'objek_pajak_id' => $objekPajak->id,
                    'jenis_lampiran' => 'IZIN',
                    'nama_file' => $namaFile,
                ],
                [
                    'uploaded_by' => $uploadedBy,
                    'path_file' => 'lampiran/objek-pajak/'.$namaFile,
                    'mime_type' => 'application/pdf',
                    'ukuran_file' => 180_000 + ($index * 10_000),
                ]
            );
        }
    }

    /** Lampiran bukti survei pendataan objek. */
    private function seedLampiranPendataan(int $uploadedBy): void
    {
        foreach (PendataanObjek::orderBy('id')->get() as $pendataan) {
            $namaFile = sprintf('survei-pendataan-%d.pdf', $pendataan->id);

            LampiranPendataanObjek::firstOrCreate(
                [
                    'pendataan_objek_id' => $pendataan->id,
                    'jenis_lampiran' => 'FOTO',
                    'nama_file' => $namaFile,
                ],
                [
                    'uploaded_by' => $uploadedBy,
                    'path_file' => 'lampiran/pendataan/'.$namaFile,
                    'mime_type' => 'application/pdf',
                    'ukuran_file' => 320_000,
                ]
            );
        }
    }
}
