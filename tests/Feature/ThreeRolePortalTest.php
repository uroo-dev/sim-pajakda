<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\Pembayaran;
use App\Models\Sptpd;
use App\Models\User;
use App\Models\WajibPajak;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ThreeRolePortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_taxpayer_can_only_report_self_tax_on_an_owned_object_and_receives_billing(): void
    {
        $taxpayer = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $object = ObjekPajak::query()
            ->where('status', 'AKTIF')
            ->whereHas('jenisPajak', fn ($query) => $query->where('metode_penetapan', 'SELF'))
            ->firstOrFail();
        $wajibPajak = $object->wajibPajak;
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $wajibPajak->update(['user_id' => $taxpayer->id]);
        Sanctum::actingAs($taxpayer);

        $this->postJson('/api/v1/sptpd', [
            'objek_pajak_id' => $object->id,
            'tahun' => 2099,
            'bulan' => 12,
            'dasar_pengenaan' => 1_000_000,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'DILAPORKAN');

        $sptpd = Sptpd::query()->where('objek_pajak_id', $object->id)->latest('id')->firstOrFail();
        $this->assertSame('DILAPORKAN', $sptpd->status);
        $this->assertTrue(Billing::query()->where('sptpd_id', $sptpd->id)->where('status', 'BELUM_BAYAR')->exists());

        $this->postJson('/api/v1/sptpd', [
            'objek_pajak_id' => $object->id,
            'tahun' => 2099,
            'bulan' => 12,
            'dasar_pengenaan' => 1_000_000,
        ])->assertUnprocessable();
    }

    public function test_taxpayer_cannot_report_for_a_period_before_the_object_start_date(): void
    {
        $taxpayer = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $object = ObjekPajak::query()
            ->where('status', 'AKTIF')
            ->whereHas('jenisPajak', fn ($query) => $query->where('metode_penetapan', 'SELF'))
            ->firstOrFail();
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $object->wajibPajak->update(['user_id' => $taxpayer->id]);
        $object->update(['tanggal_mulai' => '2099-12-15']);
        Sanctum::actingAs($taxpayer);
        $reportedCount = Sptpd::query()->where('objek_pajak_id', $object->id)->count();

        $this->postJson('/api/v1/sptpd', [
            'objek_pajak_id' => $object->id,
            'tahun' => 2099,
            'bulan' => 11,
            'dasar_pengenaan' => 100000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('objek_pajak_id');

        $this->assertSame($reportedCount, Sptpd::query()->where('objek_pajak_id', $object->id)->count());
    }

    public function test_taxpayer_without_linked_taxpayer_record_gets_forbidden_for_portal_lists(): void
    {
        $taxpayer = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $this->actingAs($taxpayer);
        $this->get(route('portal.dashboard'))->assertOk();

        foreach ([
            'portal.objek-pajak.index',
            'portal.sptpd.index',
            'portal.ketetapan.index',
            'portal.billing.index',
            'portal.pembayaran.index',
        ] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        Sanctum::actingAs($taxpayer->fresh());
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.objek_aktif', 0)
            ->assertJsonPath('data.sptpd_dilaporkan', 0)
            ->assertJsonPath('data.billing_belum_bayar', 0)
            ->assertJsonPath('data.pembayaran_berhasil', 0);

        foreach (['objek-pajak', 'sptpd', 'ketetapan', 'billing', 'pembayaran'] as $resource) {
            $this->getJson('/api/v1/'.$resource)->assertForbidden();
        }
    }

    public function test_taxpayer_cannot_read_or_download_another_taxpayers_records(): void
    {
        $taxpayer = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $ownedWajibPajak = WajibPajak::query()->where('status', 'AKTIF')->firstOrFail();
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $ownedWajibPajak->update(['user_id' => $taxpayer->id]);
        $otherObjekPajak = ObjekPajak::query()->where('wajib_pajak_id', '!=', $ownedWajibPajak->id)->firstOrFail();
        $otherSptpd = Sptpd::query()->where('wajib_pajak_id', '!=', $ownedWajibPajak->id)->firstOrFail();
        $otherKetetapan = KetetapanPajak::query()->where('wajib_pajak_id', '!=', $ownedWajibPajak->id)->firstOrFail();
        $otherBilling = Billing::query()->where('wajib_pajak_id', '!=', $ownedWajibPajak->id)->firstOrFail();
        $otherPembayaran = Pembayaran::query()->whereHas('billing', fn ($query) => $query->where('wajib_pajak_id', '!=', $ownedWajibPajak->id))->firstOrFail();

        $this->actingAs($taxpayer);
        foreach ([
            route('portal.objek-pajak.show', $otherObjekPajak),
            route('portal.sptpd.show', $otherSptpd),
            route('portal.ketetapan.show', $otherKetetapan),
            route('portal.billing.show', $otherBilling),
            route('portal.pembayaran.show', $otherPembayaran),
        ] as $url) {
            $this->get($url)->assertNotFound();
        }

        Sanctum::actingAs($taxpayer->fresh());
        $this->getJson('/api/v1/objek-pajak/'.$otherObjekPajak->id)->assertNotFound();
        $this->getJson('/api/v1/sptpd/'.$otherSptpd->id)->assertNotFound();
        $this->getJson('/api/v1/ketetapan/'.$otherKetetapan->id)->assertNotFound();
        $this->getJson('/api/v1/billing/'.$otherBilling->id)->assertNotFound();
        $this->getJson('/api/v1/pembayaran/'.$otherPembayaran->id)->assertNotFound();

        $this->get(route('pdf.kartu-npwpd', $otherBilling->wajib_pajak_id))->assertNotFound();
        $this->get(route('pdf.kartu-nopd', $otherObjekPajak))->assertNotFound();
        $this->get(route('pdf.sptpd', $otherSptpd))->assertNotFound();
        $this->get(route('pdf.ketetapan', $otherKetetapan))->assertNotFound();
        $this->get(route('pdf.billing', $otherBilling))->assertNotFound();
        $this->get(route('pdf.pembayaran', $otherPembayaran))->assertNotFound();
    }

    public function test_taxpayer_cannot_report_on_another_taxpayer_object_or_official_tax(): void
    {
        $taxpayer = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'WAJIB_PAJAK'))->firstOrFail();
        $wajibPajak = WajibPajak::query()->where('status', 'AKTIF')->firstOrFail();
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $wajibPajak->update(['user_id' => $taxpayer->id]);
        Sanctum::actingAs($taxpayer);
        $otherObject = ObjekPajak::query()->where('status', 'AKTIF')->where('wajib_pajak_id', '!=', $wajibPajak->id)->firstOrFail();

        $this->postJson('/api/v1/sptpd', [
            'objek_pajak_id' => $otherObject->id,
            'tahun' => 2098,
            'bulan' => 11,
            'dasar_pengenaan' => 1_000_000,
        ])->assertNotFound();

        $officialObject = ObjekPajak::query()
            ->where('status', 'AKTIF')
            ->whereHas('jenisPajak', fn ($query) => $query->where('metode_penetapan', 'OFFICIAL'))
            ->firstOrFail();
        $wajibPajak = $officialObject->wajibPajak;
        WajibPajak::query()->where('user_id', $taxpayer->id)->update(['user_id' => null]);
        $wajibPajak->update(['user_id' => $taxpayer->id]);
        Sanctum::actingAs($taxpayer->fresh());

        $this->postJson('/api/v1/sptpd', [
            'objek_pajak_id' => $officialObject->id,
            'tahun' => 2098,
            'dasar_pengenaan' => 1_000_000,
        ])->assertUnprocessable();
    }
}
