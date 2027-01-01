<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\PendataanObjek;
use App\Models\Sptpd;
use App\Models\User;
use App\Models\WajibPajak;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebNavigasiPajakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $admin = User::whereHas('role', fn ($query) => $query->where('kode_role', 'SUPER_ADMIN'))->firstOrFail();
        $this->actingAs($admin);
    }

    public function test_menu_dashboard_dan_laporan_web_terhubung(): void
    {
        $this->get(route('profile'))->assertOk();
        $this->get(route('wajib-pajak.index'))->assertOk();
        $this->get(route('master.jenis-pajak.index'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('audit-logs.index'))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee('Selamat datang')->assertSee(route('laporan.index'));
        $this->get(route('objek-pajak.index'))->assertOk()->assertSee('Objek pajak');
        $this->get(route('sptpd.index'))->assertOk();
        $this->get(route('sptpd.create'))->assertOk();
        $this->get(route('pendataan.index'))->assertOk();
        $this->get(route('pendataan.create'))->assertOk();
        $this->get(route('ketetapan.index'))->assertOk();
        $this->get(route('ketetapan.antrean'))->assertOk();
        $this->get(route('billing.index'))->assertOk();
        $this->get(route('billing.cari'))->assertOk();
        $this->get(route('pembayaran.index'))->assertOk();
        $this->get(route('pembayaran.create'))->assertOk();
        $this->get(route('pembatalan.index'))->assertOk();
        $this->get(route('rekonsiliasi.index'))->assertOk();
        $this->get(route('pengingat.index'))->assertOk();
        $this->get(route('pengingat.belum-lapor'))->assertOk();

        foreach (['penerimaan', 'tunggakan', 'sptpd', 'ketetapan', 'data-induk', 'rekonsiliasi'] as $report) {
            $this->get(route('laporan.'.($report === 'data-induk' ? 'data-induk' : $report)))->assertOk();
        }

        $this->get(route('laporan.penerimaan', ['format' => 'csv']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_alur_self_dari_lapor_sampai_pembayaran_melalui_tautan_web(): void
    {
        $op = ObjekPajak::whereHas('jenisPajak', fn ($query) => $query->where('kode_pajak', 'PBJT-MAKMIN'))
            ->where('status', 'AKTIF')->firstOrFail();

        $response = $this->post(route('sptpd.store'), [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 12,
            'dasar_pengenaan' => 1_000_000,
            'jenis_laporan' => 'NORMAL',
        ]);
        $response->assertRedirect();

        $billing = Billing::where('sptpd_id', Sptpd::latest('id')->value('id'))->firstOrFail();
        $this->get(route('billing.show', $billing))->assertOk()->assertSee($billing->kode_billing);

        $response = $this->post(route('pembayaran.store'), [
            'kode_billing' => $billing->kode_billing,
            'kode_metode' => 'TUNAI',
            'jumlah_bayar' => $billing->jumlah_total,
        ]);
        $response->assertRedirect();
        $this->assertSame('LUNAS', $billing->fresh()->status);

        $pembayaran = Pembayaran::where('billing_id', $billing->id)->firstOrFail();
        $this->get(route('pembayaran.show', $pembayaran))->assertOk()->assertSee($pembayaran->nomor_sts);
        $this->get(route('pdf.sptpd', $billing->sptpd_id))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('pdf.billing', $billing))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('pdf.pembayaran', $pembayaran))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_wajib_pajak_bayar_tagihan_sendiri_dari_halaman_billing(): void
    {
        $op = ObjekPajak::whereHas('jenisPajak', fn ($query) => $query->where('kode_pajak', 'PBJT-MAKMIN'))
            ->where('status', 'AKTIF')->firstOrFail();
        $response = $this->post(route('sptpd.store'), [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'bulan' => 11,
            'dasar_pengenaan' => 800_000,
            'jenis_laporan' => 'NORMAL',
        ]);
        $response->assertRedirect();
        $sptpd = Sptpd::latest('id')->firstOrFail();
        $billing = Billing::where('sptpd_id', $sptpd->id)->firstOrFail();

        $user = User::whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $op->wajibPajak->update(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get(route('billing.show', $billing))->assertOk()->assertSee('Bayar mandiri');
        $response = $this->post(route('pembayaran.simulasi'), ['kode_billing' => $billing->kode_billing]);
        $response->assertRedirect();
        $this->assertSame('LUNAS', $billing->fresh()->status);
        $this->assertDatabaseHas('pembayarans', ['billing_id' => $billing->id, 'status' => 'BERHASIL']);
    }

    public function test_alur_official_dari_pendataan_ke_ketetapan_dan_billing(): void
    {
        $op = ObjekPajak::whereHas('jenisPajak', fn ($query) => $query->where('kode_pajak', 'REKLAME'))
            ->where('status', 'AKTIF')->firstOrFail();

        $response = $this->post(route('pendataan.store'), [
            'objek_pajak_id' => $op->id,
            'tahun' => now()->year,
            'dasar_pengenaan' => 2_000_000,
            'hasil_survei' => 'Pendataan melalui formulir web.',
        ]);
        $response->assertRedirect();

        $pendataan = PendataanObjek::latest('id')->firstOrFail();
        $this->post(route('pendataan.kirim', $pendataan))->assertRedirect();
        $this->assertSame('MENUNGGU_PENETAPAN', $pendataan->fresh()->status);

        $response = $this->post(route('ketetapan.tetapkan'), ['pendataan_objek_id' => $pendataan->id]);
        $response->assertRedirect();

        $ketetapan = KetetapanPajak::where('pendataan_objek_id', $pendataan->id)->firstOrFail();
        $billing = Billing::where('ketetapan_pajak_id', $ketetapan->id)->firstOrFail();
        $this->get(route('ketetapan.show', $ketetapan))->assertOk()->assertSee($ketetapan->nomor_ketetapan);
        $this->get(route('billing.show', $billing))->assertOk()->assertSee($billing->kode_billing);
        $this->get(route('pdf.ketetapan', $ketetapan))->assertOk()->assertHeader('content-type', 'application/pdf');

        $response = $this->post(route('ketetapan.pembetulan', $ketetapan), [
            'dasar_pengenaan' => 3_000_000,
            'alasan' => 'Pembetulan dari halaman detail.',
        ]);
        $response->assertRedirect();
        $this->assertSame('DIPERBAIKI', $ketetapan->fresh()->status);
        $this->assertSame('DIBATALKAN', $billing->fresh()->status);
    }

    public function test_alur_objek_pajak_dari_pendaftaran_sampai_nopd_web(): void
    {
        $petugas = User::whereHas('role', fn ($query) => $query->where('kode_role', 'PETUGAS_PENDAFTARAN'))->firstOrFail();
        $this->actingAs($petugas);
        $wp = WajibPajak::where('status', 'AKTIF')->firstOrFail();
        $jenis = JenisPajak::where('kode_pajak', 'PBJT-PARKIR')->firstOrFail();

        $this->get(route('wajib-pajak.show', $wp))->assertOk()->assertSee($wp->nama_wp);
        $response = $this->post(route('objek-pajak.store'), [
            'wajib_pajak_id' => $wp->id,
            'jenis_pajak_id' => $jenis->id,
            'kelurahan_id' => $wp->kelurahan_id,
            'nama_objek' => 'Parkir dari alur web',
            'alamat_objek' => 'Jalan Uji Nomor 10',
            'atribut_tambahan' => '{"kapasitas_kendaraan":30}',
        ]);
        $response->assertRedirect();

        $op = ObjekPajak::where('nama_objek', 'Parkir dari alur web')->firstOrFail();
        $this->get(route('objek-pajak.show', $op))->assertOk()->assertSee('Ajukan verifikasi');
        $this->post(route('objek-pajak.submit', $op))->assertRedirect();
        $this->post(route('objek-pajak.verify', $op))->assertRedirect();
        $this->assertSame('AKTIF', $op->fresh()->status);
        $this->assertNotEmpty($op->fresh()->nopd);
        $this->get(route('objek-pajak.show', $op->fresh()))->assertOk()->assertSee('Lapor SPTPD');
    }

    public function test_akun_nonaktif_ditolak_dari_halaman_web(): void
    {
        $user = auth()->user();
        $user->update(['status' => 'NONAKTIF']);
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_akun_nonaktif_ditolak_dari_api_token(): void
    {
        $user = auth()->user();
        $user->update(['status' => 'NONAKTIF']);
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/auth/me')->assertForbidden()->assertJsonPath('success', false);
    }

    public function test_wajib_pajak_hanya_dapat_membuka_dokumen_miliknya(): void
    {
        $user = User::whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $milikSendiri = WajibPajak::where('status', 'AKTIF')->firstOrFail();
        $milikSendiri->update(['user_id' => $user->id]);
        $user->load('wajibPajak');
        $opMilikLain = ObjekPajak::where('wajib_pajak_id', '!=', $milikSendiri->id)->firstOrFail();
        $milikLain = WajibPajak::findOrFail($opMilikLain->wajib_pajak_id);

        $this->actingAs($user)
            ->get(route('wajib-pajak.show', $milikLain))
            ->assertNotFound();
        $this->get(route('objek-pajak.show', $opMilikLain))->assertNotFound();
        $this->get(route('pdf.kartu-nopd', $opMilikLain))->assertNotFound();
    }

    public function test_link_kartu_wp_dan_op_menghasilkan_pdf(): void
    {
        $wp = WajibPajak::whereNotNull('npwpd')->firstOrFail();
        $op = ObjekPajak::whereNotNull('nopd')->firstOrFail();

        $this->get(route('pdf.kartu-npwpd', $wp))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('pdf.kartu-nopd', $op))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
