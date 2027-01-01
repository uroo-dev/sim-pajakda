<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\PendataanObjek;
use App\Models\Sptpd;
use App\Models\WajibPajak;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh jejak audit untuk aktivitas master dan transaksi.
 * Sengaja tidak memakai aktivitas yang diuji alur (mis. PEMBATALAN_DISETUJUI,
 * SKPD_DIPERBAIKI, BILLING_DIBATALKAN_PEMBETULAN) agar asersi test tetap
 * mencerminkan aksi yang benar-benar dilakukan.
 */
class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = DB::table('users')->where('email', 'admin@sim-pajakda.test')->first();
        $kasir = DB::table('users')->where('email', 'kasir@sim-pajakda.test')->first();
        $verifikator = DB::table('users')->where('email', 'verifikator@sim-pajakda.test')->first();

        $this->catat('WP_CREATE', 'wajib_pajaks', WajibPajak::orderBy('id')->first(), $admin, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('OP_CREATE', 'objek_pajaks', ObjekPajak::orderBy('id')->first(), $admin, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('PENDATAAN_CREATE', 'pendataan_objeks', PendataanObjek::orderBy('id')->first(), $admin, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('SPTPD_LAPOR', 'sptpds', Sptpd::orderBy('id')->first(), $admin, [
            'status' => 'DILAPORKAN',
        ]);
        $this->catat('SPTPD_DIPERIKSA', 'pemeriksaan_sptpds', Sptpd::orderBy('id')->first(), $verifikator, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('SKPD_DITETAPKAN', 'ketetapan_pajaks', KetetapanPajak::orderBy('id')->first(), $verifikator, [
            'status' => 'DITETAPKAN',
        ]);
        $this->catat('BILLING_HITUNG_DENDA', 'billings', Billing::where('jumlah_denda', '>', 0)->orderBy('id')->first(), $kasir, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('PEMBAYARAN_DICATAT', 'pembayarans', Pembayaran::where('status', 'BERHASIL')->orderBy('id')->first(), $kasir, [
            'status' => 'BERHASIL',
        ]);
        $this->catat('PEMBATALAN_DIAJUKAN', 'pengajuan_pembatalans', null, $kasir, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('PEMBATALAN_DITOLAK', 'pengajuan_pembatalans', null, $verifikator, [
            'sumber' => 'Seeder',
        ]);
        $this->catat('REKONSILIASI_TUTUP', 'rekonsiliasi_kas', null, $kasir, [
            'status' => 'DITUTUP',
        ]);
    }

    /** Catat satu audit log bila belum ada (idempotent). */
    private function catat(
        string $aktivitas,
        string $namaTabel,
        ?object $record,
        ?object $pelaku,
        array $dataSesudah,
    ): void {
        $pelakuId = $pelaku->id ?? null;
        $recordId = $record->id ?? null;

        $existing = AuditLog::where('aktivitas', $aktivitas)
            ->where('nama_tabel', $namaTabel)
            ->where('record_id', $recordId)
            ->where('user_id', $pelakuId)
            ->first();

        if ($existing) {
            return;
        }

        AuditLog::create([
            'user_id' => $pelakuId,
            'nama_user' => $pelaku->name ?? null,
            'aktivitas' => $aktivitas,
            'nama_tabel' => $namaTabel,
            'record_id' => $recordId,
            'data_sebelum' => null,
            'data_sesudah' => $dataSesudah,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Seeder SIM Pajak Daerah',
            'created_at' => Carbon::now(),
        ]);
    }
}
