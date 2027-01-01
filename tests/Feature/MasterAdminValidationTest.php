<?php

namespace Tests\Feature;

use App\Models\AturanDenda;
use App\Models\JenisPajak;
use App\Models\Kecamatan;
use App\Models\TargetPajak;
use App\Models\TarifPajak;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterAdminValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'SUPER_ADMIN'))->firstOrFail());
    }

    public function test_tariff_api_rejects_an_overlapping_effective_period(): void
    {
        $existing = TarifPajak::query()->firstOrFail();

        $this->postJson('/api/v1/tarif-pajak', [
            'jenis_pajak_id' => $existing->jenis_pajak_id,
            'jenis_tarif' => $existing->jenis_tarif,
            'tarif' => 12,
            'tanggal_mulai' => today()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_mulai');
    }

    public function test_target_api_normalizes_year_and_month_for_store_and_update(): void
    {
        $jenisPajak = JenisPajak::query()->firstOrFail();

        $this->postJson('/api/v1/target-pajak', [
            'jenis_pajak_id' => $jenisPajak->id,
            'tahun' => 2097,
            'bulan' => 4,
            'target' => 1500000,
        ])->assertCreated()
            ->assertJsonPath('data.kode_periode', '2097-04');

        $target = TargetPajak::query()
            ->where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', '2097-04')
            ->firstOrFail();

        $this->putJson('/api/v1/target-pajak/'.$target->id, [
            'jenis_pajak_id' => $jenisPajak->id,
            'tahun' => 2097,
            'bulan' => 4,
            'target' => 2000000,
        ])->assertOk()
            ->assertJsonPath('data.target', 2000000);

        $this->assertSame('2097-04', $target->fresh()->kode_periode);
        $this->assertSame(2000000.0, (float) $target->fresh()->target);
    }

    public function test_area_web_request_reports_validation_errors_for_required_fields(): void
    {
        $this->post(route('master.kecamatan.store'), [])
            ->assertSessionHasErrors(['kode_kecamatan', 'nama_kecamatan']);
    }

    public function test_area_api_update_allows_its_existing_unique_code(): void
    {
        $kecamatan = Kecamatan::query()->firstOrFail();

        $this->putJson('/api/v1/wilayah/kecamatan/'.$kecamatan->id, [
            'kode_kecamatan' => $kecamatan->kode_kecamatan,
            'nama_kecamatan' => 'Nama Kecamatan Diubah',
        ])->assertOk();

        $this->assertSame('Nama Kecamatan Diubah', $kecamatan->fresh()->nama_kecamatan);
    }

    public function test_denda_rules_reject_maximum_percentage_below_monthly_percentage(): void
    {
        $jenisPajak = JenisPajak::query()->firstOrFail();
        $date = '2098-01-01';

        $this->postJson('/api/v1/aturan-denda', [
            'jenis_pajak_id' => $jenisPajak->id,
            'persentase_per_bulan' => 5,
            'batas_maksimal_persentase' => 4,
            'tanggal_mulai' => $date,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('batas_maksimal_persentase');

        $this->assertFalse(AturanDenda::query()->where('jenis_pajak_id', $jenisPajak->id)->whereDate('tanggal_mulai', $date)->exists());
    }

    public function test_admin_is_the_only_role_allowed_to_write_master_data(): void
    {
        $petugas = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'PETUGAS_PENDAFTARAN'))->firstOrFail();
        $this->actingAs($petugas);

        $this->post(route('master.kecamatan.store'), [
            'kode_kecamatan' => 'TEST-X',
            'nama_kecamatan' => 'Kecamatan Test',
        ])->assertForbidden();
    }
}
