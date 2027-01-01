<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\Kelurahan;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use App\Models\TarifPajak;
use App\Models\User;
use App\Models\WajibPajak;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlurPajakDaerahTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        return User::whereHas('role', fn ($q) => $q->where('kode_role', $role))->firstOrFail();
    }

    private function api(User $user, string $method, string $uri, array $data = [])
    {
        Sanctum::actingAs($user, ['*']);

        return $this->json($method, '/api/v1'.$uri, $data);
    }

    private function objek(string $kodePajak): ObjekPajak
    {
        return ObjekPajak::whereHas('jenisPajak', fn ($q) => $q->where('kode_pajak', $kodePajak))
            ->where('status', 'AKTIF')
            ->firstOrFail();
    }

    public function test_skenario_self_assessment_sampai_lunas(): void
    {
        $op = $this->objek('PBJT-MAKMIN');

        // 1. Lapor SPTPD (SELF) → billing langsung terbit tanpa penetapan.
        $res = $this->api($this->user('SUPER_ADMIN'), 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 12,
            'dasar_pengenaan' => 1_000_000,
        ]);
        $res->assertStatus(201);

        $sptpd = Sptpd::latest('id')->firstOrFail();
        $this->assertSame('DILAPORKAN', $sptpd->status);
        $this->assertEquals(100_000, (float) $sptpd->pajak_terutang);

        $billing = Billing::where('sptpd_id', $sptpd->id)->firstOrFail();
        $this->assertSame('BELUM_BAYAR', $billing->status);
        $this->assertSame(15, strlen($billing->kode_billing));

        // Tidak boleh ada SPTPD ganda untuk OP + masa pajak yang sama.
        $this->api($this->user('SUPER_ADMIN'), 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 12,
            'dasar_pengenaan' => 500_000,
        ])->assertStatus(422);

        // 2. Kasir catat pembayaran → LUNAS.
        $res = $this->api($this->user('KASIR'), 'POST', '/pembayaran', [
            'kode_billing' => $billing->kode_billing,
            'kode_metode' => 'TUNAI',
            'jumlah_bayar' => 100_000,
        ]);
        $res->assertStatus(201);
        $this->assertSame('LUNAS', $billing->fresh()->status);
        $this->assertSame(1, Pembayaran::where('billing_id', $billing->id)->count());
    }

    public function test_skenario_official_reklame_wajib_penetapan(): void
    {
        $op = $this->objek('REKLAME');

        // SPTD tidak boleh untuk jenis OFFICIAL.
        $this->api($this->user('SUPER_ADMIN'), 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'dasar_pengenaan' => 1_000_000,
        ])->assertStatus(422);

        // 1. Petugas pendataan membuat draft.
        $res = $this->api($this->user('PETUGAS_PENDATAAN'), 'POST', '/pendataan', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'dasar_pengenaan' => 2_000_000,
            'hasil_survei' => 'Reklame terpasang 12 bulan.',
        ]);
        $res->assertStatus(201);
        $pendataanId = $res->json('data.id');

        // Belum boleh terbit billing sebelum ditetapkan.
        $this->assertSame(0, Billing::whereHas('ketetapanPajak', fn ($q) => $q->where('pendataan_objek_id', $pendataanId))->count());

        // 2. Kirim ke antrean penetapan.
        $this->api($this->user('PETUGAS_PENDATAAN'), 'POST', "/pendataan/{$pendataanId}/kirim")
            ->assertStatus(200);

        // 3. Verifikator melihat antrean lalu menetapkan SKPD.
        $this->api($this->user('VERIFIKATOR'), 'GET', '/ketetapan/antrean')->assertStatus(200);

        $res = $this->api($this->user('VERIFIKATOR'), 'POST', '/ketetapan/tetapkan', [
            'pendataan_objek_id' => $pendataanId,
        ]);
        $res->assertStatus(201);

        $ketetapan = KetetapanPajak::latest('id')->firstOrFail();
        $this->assertSame('SKPD', $ketetapan->jenis_ketetapan);
        $this->assertSame('DITETAPKAN', $ketetapan->status);
        $this->assertEquals(500_000, (float) $ketetapan->pajak_pokok); // 2.000.000 x 25%

        $billing = Billing::where('ketetapan_pajak_id', $ketetapan->id)->firstOrFail();
        $this->assertEquals(500_000, (float) $billing->jumlah_total);

        // 4. Bayar → LUNAS.
        $this->api($this->user('KASIR'), 'POST', '/pembayaran', [
            'billing_id' => $billing->id,
            'kode_metode' => 'QRIS',
            'jumlah_bayar' => 500_000,
        ])->assertStatus(201);
        $this->assertSame('LUNAS', $billing->fresh()->status);
    }

    public function test_skenario_terlambat_denda_otomatis_dan_pembatalan_berizin(): void
    {
        $op = $this->objek('PBJT-MAKMIN');

        $this->api($this->user('SUPER_ADMIN'), 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 11,
            'dasar_pengenaan' => 1_000_000, // pajak 100.000
        ])->assertStatus(201);

        $billing = Billing::latest('id')->firstOrFail();

        // Buat billing lewat jatuh tempo 45 hari → 2 bulan x 2% = 4% = 4.000.
        $billing->update(['tanggal_jatuh_tempo' => today()->subDays(45)]);

        $this->api($this->user('KASIR'), 'POST', '/pembayaran', [
            'billing_id' => $billing->id,
            'kode_metode' => 'TUNAI',
            'jumlah_bayar' => 100_000,
        ])->assertStatus(422);

        $res = $this->api($this->user('KASIR'), 'POST', '/pembayaran', [
            'billing_id' => $billing->id,
            'kode_metode' => 'TUNAI',
            'jumlah_bayar' => 104_000,
        ]);
        $res->assertStatus(201);
        $this->assertSame('LUNAS', $billing->fresh()->status);
        $this->assertDatabaseHas('riwayat_dendas', ['billing_id' => $billing->id, 'nominal_denda' => 4_000]);

        // Pembatalan pembayaran: kasir ajukan, pimpinan setujui.
        $pembayaran = Pembayaran::where('billing_id', $billing->id)->firstOrFail();

        $res = $this->api($this->user('KASIR'), 'POST', '/pembatalan', [
            'tipe' => 'PEMBAYARAN',
            'id' => $pembayaran->id,
            'alasan' => 'Salah input nominal pembayaran.',
        ]);
        $res->assertStatus(201);
        $pengajuanId = $res->json('data.id');

        // Kasir tidak boleh menyetujui sendiri.
        $this->api($this->user('KASIR'), 'POST', "/pembatalan/{$pengajuanId}/setujui")
            ->assertStatus(403);

        $this->api($this->user('PIMPINAN'), 'POST', "/pembatalan/{$pengajuanId}/setujui", [
            'catatan_persetujuan' => 'Disetujui pimpinan.',
        ])->assertStatus(200);

        $this->assertSame('DIBATALKAN', $pembayaran->fresh()->status);
        $this->assertSame('BELUM_BAYAR', $billing->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['aktivitas' => 'PEMBATALAN_DISETUJUI']);
    }

    public function test_skenario_perubahan_tarif_tidak_mengubah_dokumen_lama(): void
    {
        $op = $this->objek('PBJT-MAKMIN');
        $admin = $this->user('SUPER_ADMIN');

        // Dokumen lama dengan tarif 10%.
        $this->api($admin, 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 10,
            'dasar_pengenaan' => 1_000_000,
        ])->assertStatus(201);
        $lama = Sptpd::latest('id')->firstOrFail();
        $this->assertEquals(100_000, (float) $lama->pajak_terutang);

        // Ubah tarif master menjadi 15% mulai hari ini.
        $jenis = JenisPajak::where('kode_pajak', 'PBJT-MAKMIN')->firstOrFail();
        TarifPajak::create([
            'jenis_pajak_id' => $jenis->id,
            'jenis_tarif' => 'PERSENTASE',
            'tarif' => 15,
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_akhir' => null,
        ]);

        // Dokumen baru memakai tarif baru.
        $this->api($admin, 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 9,
            'dasar_pengenaan' => 1_000_000,
        ])->assertStatus(201);
        $baru = Sptpd::latest('id')->firstOrFail();
        $this->assertEquals(150_000, (float) $baru->pajak_terutang);

        // Dokumen lama tidak berubah (snapshot tarif & nominal).
        $this->assertEquals(100_000, (float) $lama->fresh()->pajak_terutang);
        $this->assertEquals(10, (float) $lama->fresh()->tarif_snapshot);
    }

    public function test_dashboard_laporan_dan_pengingat_wa(): void
    {
        $op = $this->objek('PBJT-MAKMIN');

        $this->api($this->user('SUPER_ADMIN'), 'POST', '/sptpd', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 12,
            'dasar_pengenaan' => 1_000_000,
        ])->assertStatus(201);

        // Dashboard pimpinan.
        $this->api($this->user('PIMPINAN'), 'GET', '/dashboard?tahun='.now()->year.'&bulan=12')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Laporan JSON & CSV.
        $this->api($this->user('PIMPINAN'), 'GET', '/laporan/tunggakan')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $csv = $this->api($this->user('PIMPINAN'), 'GET', '/laporan/penerimaan?format=csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));

        // Pengingat WA: OP SELF lain belum lapor → dapat tautan wa.me.
        $belum = $this->api($this->user('VERIFIKATOR'), 'GET', '/pengingat/belum-lapor?tahun='.now()->year.'&bulan=12');
        $belum->assertStatus(200);
        $item = collect($belum->json('data'))->firstWhere('objek_pajak_id', '!=', $op->id);
        $this->assertNotNull($item);

        $kirim = $this->api($this->user('VERIFIKATOR'), 'POST', '/pengingat/kirim', [
            'objek_pajak_id' => $item['objek_pajak_id'],
            'periode_pajak_id' => $item['periode_pajak_id'],
        ]);
        $kirim->assertStatus(201);
        $this->assertStringContainsString('https://wa.me/62', $kirim->json('data.wa_url'));
    }

    public function test_pembetulan_ketetapan_membuat_dokumen_baru_dan_membatalkan_billing_lama(): void
    {
        $op = $this->objek('REKLAME');

        $res = $this->api($this->user('PETUGAS_PENDATAAN'), 'POST', '/pendataan', [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'dasar_pengenaan' => 2_000_000,
            'hasil_survei' => 'Reklame terpasang 12 bulan.',
        ]);
        $res->assertStatus(201);
        $pendataanId = $res->json('data.id');

        $this->api($this->user('PETUGAS_PENDATAAN'), 'POST', "/pendataan/{$pendataanId}/kirim")->assertStatus(200);

        $this->api($this->user('VERIFIKATOR'), 'POST', '/ketetapan/tetapkan', [
            'pendataan_objek_id' => $pendataanId,
        ])->assertStatus(201);

        $lama = KetetapanPajak::latest('id')->firstOrFail();
        $billingLama = Billing::where('ketetapan_pajak_id', $lama->id)->firstOrFail();

        // Pembetulan: dasar pengenaan naik menjadi 3.000.000 → pokok 750.000 (tarif 25%).
        $res = $this->api($this->user('VERIFIKATOR'), 'POST', "/ketetapan/{$lama->id}/pembetulan", [
            'dasar_pengenaan' => 3_000_000,
            'alasan' => 'Hasil pemeriksaan ulang lapangan.',
        ]);
        $res->assertStatus(201);

        $baru = KetetapanPajak::latest('id')->firstOrFail();
        $this->assertSame('DIPERBAIKI', $lama->fresh()->status);
        $this->assertSame($lama->id, $baru->ketetapan_sebelumnya_id);
        $this->assertNull($baru->pendataan_objek_id);
        $this->assertSame('DITETAPKAN', $baru->status);
        $this->assertEquals(750_000, (float) $baru->pajak_pokok);

        // Billing lama dibatalkan, billing baru terbit dari ketetapan pembetulan.
        $this->assertSame('DIBATALKAN', $billingLama->fresh()->status);
        $billingBaru = Billing::where('ketetapan_pajak_id', $baru->id)->firstOrFail();
        $this->assertEquals(750_000, (float) $billingBaru->jumlah_total);
        $this->assertSame('BELUM_BAYAR', $billingBaru->status);

        // Tidak boleh dibetulkan dua kali.
        $this->api($this->user('VERIFIKATOR'), 'POST', "/ketetapan/{$lama->id}/pembetulan", [
            'dasar_pengenaan' => 4_000_000,
            'alasan' => 'Coba lagi.',
        ])->assertStatus(422);

        // Ketetapan pembetulan masih berstatus DITETAPKAN → masih boleh dibetulkan lagi
        // (rantai pembetulan), dengan billing sebelumnya ikut dibatalkan.
        $this->api($this->user('VERIFIKATOR'), 'POST', "/ketetapan/{$baru->id}/pembetulan", [
            'dasar_pengenaan' => 4_000_000,
            'alasan' => 'Pembetulan kedua.',
        ])->assertStatus(201);

        $this->assertDatabaseHas('audit_logs', ['aktivitas' => 'SKPD_DIPERBAIKI']);
        $this->assertDatabaseHas('audit_logs', ['aktivitas' => 'BILLING_DIBATALKAN_PEMBETULAN']);
    }

    public function test_pendaftaran_wp_dan_op_verifikasi_menerbitkan_nomor(): void
    {
        $petugas = $this->user('PETUGAS_PENDAFTARAN');
        $kelurahan = Kelurahan::firstOrFail();

        $res = $this->api($petugas, 'POST', '/wajib-pajak', [
            'jenis_wp' => 'ORANG_PRIBADI',
            'kelurahan_id' => $kelurahan->id,
            'nama_wp' => 'Wajib Pajak Uji Baru',
            'alamat' => 'Jl. Uji No. 1',
            'no_hp' => '081299990001',
            'nik' => '3201019900000001',
        ]);
        $res->assertStatus(201);
        $wpId = $res->json('data.id');

        $this->api($petugas, 'POST', "/wajib-pajak/{$wpId}/submit")->assertStatus(200);
        $this->api($petugas, 'POST', "/wajib-pajak/{$wpId}/verify")->assertStatus(200);

        $wp = WajibPajak::findOrFail($wpId);
        $this->assertSame('AKTIF', $wp->status);
        $this->assertStringStartsWith('P.', $wp->npwpd);

        $jenis = JenisPajak::where('kode_pajak', 'PBJT-PARKIR')->firstOrFail();

        $res = $this->api($petugas, 'POST', '/objek-pajak', [
            'wajib_pajak_id' => $wp->id,
            'jenis_pajak_id' => $jenis->id,
            'kelurahan_id' => $kelurahan->id,
            'nama_objek' => 'Parkir Uji Baru',
            'alamat_objek' => 'Jl. Uji No. 1',
            'atribut_tambahan' => ['kapasitas_kendaraan' => 30],
        ]);
        $res->assertStatus(201);
        $opId = $res->json('data.id');

        $this->api($petugas, 'POST', "/objek-pajak/{$opId}/submit")->assertStatus(200);
        $this->api($petugas, 'POST', "/objek-pajak/{$opId}/verify")->assertStatus(200);

        $op = ObjekPajak::findOrFail($opId);
        $this->assertSame('AKTIF', $op->status);
        $this->assertStringStartsWith('N.', $op->nopd);
    }
}
